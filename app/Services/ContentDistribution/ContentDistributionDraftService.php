<?php

namespace App\Services\ContentDistribution;

use App\Models\Article;
use App\Models\ContentDistributionDraft;
use App\Models\ContentDistributionDraftActivityLog;
use App\Models\User;
use App\Services\SocialDistribution\UtmLinkGenerator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cantiere 85 (programma "100 cantieri Kairus"). Crea e fa avanzare le
 * bozze di distribuzione — mai uno stato "published", mai una chiamata
 * provider (si legga il docblock del modello e della migration).
 */
class ContentDistributionDraftService
{
    public function __construct(
        private readonly UtmLinkGenerator $utmLinkGenerator,
    ) {}

    /**
     * @param  array{copy_text?: ?string, campaign?: ?string, cover_image?: ?string, cover_alt?: ?string, scheduled_at?: ?string}  $attributes
     */
    public function createDraft(Article $article, string $channel, array $attributes, User $author): ContentDistributionDraft
    {
        if (! array_key_exists($channel, ContentDistributionDraft::channelOptions())) {
            throw new InvalidArgumentException("Canale non supportato: {$channel}.");
        }

        // "da contenuti approvati": il ciclo editoriale di questo progetto
        // non ha un flag di approvazione distinto dalla pubblicazione
        // stessa (Article::STATUS_*: draft/review/scheduled/published) —
        // un articolo non ancora pubblicato non è mai stato approvato per
        // la distribuzione. Stesso vincolo già imposto da
        // UtmLinkGenerator/SocialDistributionController (Article::published()).
        if ($article->status !== Article::STATUS_PUBLISHED) {
            throw new InvalidArgumentException('Solo un articolo pubblicato può avere una bozza di distribuzione.');
        }

        // Nessun link UTM per il canale newsletter: dominio distinto, non
        // porta mai parametri UTM in questo progetto (si legga il
        // docblock di UtmLinkGenerator).
        $utmLink = $channel === ContentDistributionDraft::CHANNEL_NEWSLETTER
            ? null
            : $this->utmLinkGenerator->forArticle($article, $channel, $attributes['campaign'] ?? null);

        $draft = ContentDistributionDraft::create([
            'article_id' => $article->id,
            'channel' => $channel,
            'copy_text' => $attributes['copy_text'] ?? null,
            'utm_link' => $utmLink,
            'cover_image' => $attributes['cover_image'] ?? null,
            'cover_alt' => $attributes['cover_alt'] ?? null,
            'scheduled_at' => $attributes['scheduled_at'] ?? null,
            'status' => ContentDistributionDraft::STATUS_DRAFT,
            'created_by' => $author->id,
        ]);

        ContentDistributionDraftActivityLog::record(
            $draft,
            ContentDistributionDraftActivityLog::ACTION_CREATED,
            null,
            ContentDistributionDraft::STATUS_DRAFT,
            $author->id,
        );

        return $draft;
    }

    /**
     * Modifica il contenuto (testo/copertina/data) senza toccare lo stato:
     * la transizione di stato passa sempre da transition(), mai da qui,
     * così l'audit trail resta un log accurato di CHI ha fatto avanzare la
     * bozza, non offuscato da modifiche di contenuto nello stesso metodo.
     *
     * @param  array{copy_text?: ?string, cover_image?: ?string, cover_alt?: ?string, scheduled_at?: ?string}  $attributes
     */
    public function updateContent(ContentDistributionDraft $draft, array $attributes): ContentDistributionDraft
    {
        $draft->update(Arr::only($attributes, ['copy_text', 'cover_image', 'cover_alt', 'scheduled_at']));

        return $draft->refresh();
    }

    /**
     * Un passo alla volta lungo ContentDistributionDraft::STATUS_ORDER,
     * mai a ritroso, mai saltando uno stato. Idempotente: richiedere lo
     * stato già corrente è un no-op che non scrive un secondo log — un
     * doppio submit dello stesso form non deve sporcare l'audit trail.
     *
     * lockForUpdate() dentro una transazione (Codex #646, P1): senza,
     * due richieste concorrenti sulla stessa bozza leggono entrambe lo
     * stato "vecchio" dall'istanza che ricevono, superano entrambe il
     * controllo di idempotenza/sequenza e scrivono entrambe una riga di
     * log per la stessa transizione — con reviewer diversi, reviewed_by
     * riflette solo l'ultima scrittura mentre lo storico ne registra due.
     * Stesso pattern già in uso da SearchOpportunityDecisionService.
     */
    public function transition(ContentDistributionDraft $draft, string $toStatus, User $actor): ContentDistributionDraft
    {
        if (! in_array($toStatus, ContentDistributionDraft::STATUS_ORDER, true)) {
            throw new InvalidArgumentException("Stato non valido: {$toStatus}.");
        }

        return DB::transaction(function () use ($draft, $toStatus, $actor) {
            $locked = ContentDistributionDraft::query()
                ->whereKey($draft->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === $toStatus) {
                return $locked;
            }

            $currentIndex = array_search($locked->status, ContentDistributionDraft::STATUS_ORDER, true);
            $targetIndex = array_search($toStatus, ContentDistributionDraft::STATUS_ORDER, true);

            if ($currentIndex === false || $targetIndex !== $currentIndex + 1) {
                throw new InvalidArgumentException("Transizione non consentita da \"{$locked->status}\" a \"{$toStatus}\".");
            }

            $fromStatus = $locked->status;

            $locked->status = $toStatus;

            if ($toStatus === ContentDistributionDraft::STATUS_REVIEWED) {
                $locked->reviewed_by = $actor->id;
            }

            $locked->save();

            ContentDistributionDraftActivityLog::record(
                $locked,
                ContentDistributionDraftActivityLog::ACTION_STATUS_CHANGED,
                $fromStatus,
                $toStatus,
                $actor->id,
            );

            return $locked;
        });
    }
}
