<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Carbon;

/**
 * Cantiere 76 (programma "100 cantieri Kairus"). Scope confermato
 * dall'utente (2026-09-20, via AskUserQuestion): Kairus è un magazine di
 * divulgazione scientifica, nessuna distinzione automatica per tipo di
 * contenuto (notizia/evergreen/normativo/...) — il modello Article non ha
 * un campo del genere e non ne viene aggiunto uno qui. L'intero corpus
 * pubblicato è trattato come evergreen, in linea con la policy di
 * freshness approvata in docs/SOCIAL_NEWSLETTER_OPERATIONAL_BOUNDARY.md
 * ("evergreen: nuova evidenza sostanziale, può restare valido per anni").
 *
 * Questo servizio NON dichiara mai un articolo "scaduto": quel giudizio
 * richiede una revisione editoriale umana (nuova evidenza sostanziale,
 * non rilevabile automaticamente). Si limita a raggruppare per anzianità
 * dalla pubblicazione i candidati a una revisione stagionale periodica —
 * un input grezzo per la coda con owner/priorità del Cantiere 77, non un
 * gate di pubblicazione e non un verdetto.
 *
 * published_at, non updated_at: stesso principio già documentato altrove
 * nel dominio (es. articolo.blade.php, article:published_time) —
 * updated_at viene toccato anche da $article->increment('views') e dal
 * salvataggio del flusso di verifica editoriale senza alcuna modifica
 * reale al contenuto, quindi non è un segnale editoriale affidabile.
 */
class EvergreenSeasonalAuditService
{
    public const TIER_24_PLUS = '24+';

    public const TIER_12_24 = '12-24';

    public const TIER_6_12 = '6-12';

    /**
     * Sotto i 6 mesi un articolo è considerato troppo recente per una
     * revisione stagionale: nessuna soglia di staleness viene applicata,
     * è solo il limite inferiore della finestra di candidatura.
     */
    private const MIN_MONTHS_SINCE_PUBLICATION = 6;

    /**
     * @return array{
     *     analyzed: int,
     *     candidates: list<array{id: int, title: string, slug: string, category: string, published_at: string, months_since_publication: int, tier: string}>,
     *     tier_counts: array{"24+": int, "12-24": int, "6-12": int}
     * }
     */
    public function audit(?Carbon $now = null): array
    {
        $now = $now ?? Carbon::now();

        // reorder(), non orderBy(): Article::scopePublished() applica già
        // un proprio orderByDesc('published_at') (convenzione "più recenti
        // prima" usata ovunque nel sito) — concatenare un secondo orderBy
        // sulla STESSA colonna lo avrebbe solo aggiunto in coda, senza
        // effetto (il primo criterio determina già un ordine totale, dato
        // che published_at è univoco per riga in pratica). reorder()
        // sostituisce l'ordinamento invece di accodarlo.
        // reorder(), non orderBy(): Article::scopePublished() applica già
        // un proprio orderByDesc('published_at') (convenzione "più recenti
        // prima" usata ovunque nel sito) — concatenare un secondo orderBy
        // sulla STESSA colonna lo avrebbe solo aggiunto in coda, senza
        // effetto (il primo criterio determina già un ordine totale, dato
        // che published_at è univoco per riga in pratica). reorder()
        // sostituisce l'ordinamento invece di accodarlo.
        $articles = Article::published()->reorder('published_at', 'asc')->get(['id', 'title', 'slug', 'category', 'published_at']);

        $candidates = [];
        $tierCounts = [
            self::TIER_24_PLUS => 0,
            self::TIER_12_24 => 0,
            self::TIER_6_12 => 0,
        ];

        foreach ($articles as $article) {
            $months = (int) $article->published_at->diffInMonths($now);

            if ($months < self::MIN_MONTHS_SINCE_PUBLICATION) {
                continue;
            }

            $tier = $this->tierFor($months);

            $candidates[] = [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'category' => $article->category,
                'published_at' => $article->published_at->toIso8601String(),
                'months_since_publication' => $months,
                'tier' => $tier,
            ];

            $tierCounts[$tier]++;
        }

        // Finding Codex (P2, PR #643): ordinare per months_since_publication
        // (mese troncato) creava parità tra articoli pubblicati nello
        // stesso mese, senza spareggio sulla data reale — l'ordinamento
        // "dal più vecchio" andava rispettato entro il singolo mese, non
        // solo tra fasce diverse. Corretto ordinando la query per
        // published_at crescente (dal più vecchio): $candidates è già in
        // ordine cronologico esatto (il più vecchio per primo), nessun
        // riordino aggiuntivo qui, mai una parità.

        return [
            'analyzed' => $articles->count(),
            'candidates' => $candidates,
            'tier_counts' => $tierCounts,
        ];
    }

    private function tierFor(int $months): string
    {
        if ($months >= 24) {
            return self::TIER_24_PLUS;
        }

        if ($months >= 12) {
            return self::TIER_12_24;
        }

        return self::TIER_6_12;
    }
}
