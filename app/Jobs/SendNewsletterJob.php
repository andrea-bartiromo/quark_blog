<?php

namespace App\Jobs;

use App\Models\Article;
use App\Models\Newsletter;
use App\Services\WeeklyNewsletterEdition;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNewsletterJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Newsletter $subscriber;

    public ?array $edition = null;

    public bool $deleteWhenMissingModels = true;

    public function __construct(Newsletter $subscriber, public ?string $deliveryKey = null, ?array $edition = null)
    {
        $this->subscriber = $subscriber;
        $this->edition = $edition;
    }

    /**
     * Perché Cache::add() e non il ledger CommunicationDelivery: quel
     * ledger vincola subscriber_id a una foreign key NOT NULL su
     * comm_subscribers, popolata da `newsletter` (questa tabella, la
     * fonte reale dei destinatari qui) solo tramite una copia manuale
     * one-shot (communication:migrate-subscribers) — non c'è alcuna
     * sincronizzazione continua tra le due tabelle. Instradare la
     * consegna sul ledger avrebbe richiesto o inventare al volo righe
     * comm_subscribers per iscritti `newsletter` non ancora migrati
     * (una scrittura collaterale mai richiesta, fuori scope) o escludere
     * dall'invio chi non è stato migrato (una modifica reale ai
     * destinatari, esplicitamente vietata). Cache::add() resta quindi la
     * primitiva corretta finché i destinatari della newsletter restano
     * il modello `Newsletter`: è un'operazione atomica reale sia sul
     * driver 'database' (insertOrIgnore contro la PRIMARY KEY di
     * `cache`) sia su 'file' (flock esclusivo), non un check-then-act.
     */
    public function handle(): void
    {
        // Backstop fail-closed: il gate al comando/alla UI impedisce nuove
        // accodature, ma un worker può consumare un payload già presente.
        // Un job non deve quindi acquisire il diritto di inviare solo perché
        // era stato creato in passato: ricontrolla l'abilitazione al momento
        // della consegna e accetta esclusivamente la chiave della settimana
        // corrente generata dal comando approvato.
        if (! config('newsletter.weekly_send.enabled', false) || ! $this->hasCurrentWeeklyDeliveryKey()) {
            return;
        }

        if (! app(WeeklyNewsletterEdition::class)->isValid($this->edition)) {
            return;
        }

        $articles = $this->getArticles();

        if ($articles->isEmpty()) {
            return;
        }

        // Re-read consent and unsubscribe data: serialized models may be stale.
        $subscriber = Newsletter::query()
            ->whereKey($this->subscriber->getKey())
            ->where('confirmed', true)
            ->whereNotNull('unsubscribe_token')
            ->where('unsubscribe_token', '!=', '')
            ->first();

        if (! $subscriber) {
            return;
        }

        $this->subscriber = $subscriber;
        $intro = $this->generateIntro($articles);
        $html = $this->buildHtml($articles, $intro, $subscriber);
        $cacheKey = 'newsletter:delivery:'.$this->deliveryKey;

        if (! Cache::add($cacheKey, true, now()->addDays(14))) {
            return;
        }

        try {
            Mail::send([], [], function ($message) use ($html) {
                $unsubUrl = route('newsletter.unsubscribe', [
                    'token' => $this->subscriber->unsubscribe_token,
                ]);

                $trackingPixel = "<img src='".route('newsletter.open', $this->subscriber->id)."' width='1' height='1' style='display:none;'>";

                $fullHtml = $html."
                    {$trackingPixel}

                    <div style='border-top:1px solid #e5e7eb;margin-top:2rem;padding-top:1rem;text-align:center;'>
                        <p style='color:#9ca3af;font-size:.72rem;margin:0;line-height:1.6;'>
                            Hai ricevuto questa email perché sei iscritto a Kairus.<br>
                            <a href='{$unsubUrl}' style='color:#9ca3af;'>Disiscriviti</a>
                        </p>
                    </div>
                </div>";

                $message->to($this->subscriber->email)
                    ->subject('🧪 Kairus — I migliori articoli della settimana')
                    ->html($fullHtml);
            });
        } catch (\Throwable $e) {
            if ($cacheKey) {
                Cache::forget($cacheKey);
            }

            // Il log operativo non deve diventare una copia del payload del
            // provider: email, token, header e messaggi arbitrari possono
            // contenere dati personali o segreti. Manteniamo solo riferimenti
            // interni e una classe d'errore a vocabolario controllabile.
            Log::error('Invio newsletter legacy fallito.', [
                'subscriber_id' => $this->subscriber->id,
                'error_class' => class_basename($e),
            ]);

            throw $e;
        }
    }

    private function hasCurrentWeeklyDeliveryKey(): bool
    {
        if ($this->deliveryKey === null) {
            return false;
        }

        return $this->deliveryKey === now()->startOfWeek()->format('Y-m-d').':'.$this->subscriber->getKey();
    }

    private function getArticles()
    {
        $articles = app(WeeklyNewsletterEdition::class)->articles($this->edition ?? []);

        // If one approved article is no longer public, abort the edition;
        // never silently replace it with different content at delivery time.
        if (Article::published()->whereIn('id', $articles->modelKeys())->count() !== $articles->count()) {
            return $articles->take(0);
        }

        return $articles;
    }

    private function generateIntro($articles): string
    {
        return 'Abbiamo selezionato per te gli articoli più interessanti della settimana. Scopri cosa sta succedendo nel mondo della scienza.';
    }

    private function buildHtml($articles, string $intro = '', ?Newsletter $subscriber = null): string
    {
        $base = config('app.url');

        $articlesHtml = '';

        foreach ($articles as $art) {
            $url = $subscriber
                ? route('newsletter.click', [$subscriber->id, $art->id])
                : $base.'/articolo/'.$art->slug;

            $cat = e($art->category_label);
            $title = e($art->title);
            $excerpt = e($art->excerpt);
            $url = e($url);

            $articlesHtml .= "
                <div style='margin-bottom:20px;border:1px solid #eee;padding:15px;border-radius:10px;'>
                    <p style='font-size:12px;color:#0d9488;font-weight:bold;margin:0 0 8px;'>{$cat}</p>
                    <h3>{$title}</h3>
                    <p>{$excerpt}</p>
                    <a href='{$url}' style='color:#0d9488;font-weight:bold;'>Leggi</a>
                </div>
            ";
        }

        return "
        <div style='font-family:Arial;max-width:600px;margin:auto;'>
            <h1>Kairus</h1>
            <p>{$intro}</p>
            {$articlesHtml}
        ";
    }
}
