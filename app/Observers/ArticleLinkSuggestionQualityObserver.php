<?php

namespace App\Observers;

use App\Models\ArticleLinkSuggestion;

class ArticleLinkSuggestionQualityObserver
{
    /**
     * Termini editoriali molto generici osservati in produzione mentre
     * contribuivano da soli a suggerimenti da 45/100. Sono volutamente
     * separati dalle stopword linguistiche del tokenizer: qui valutiamo la
     * QUALITA' della proposta gia' calcolata, non modifichiamo il vocabolario
     * globale del motore.
     */
    private const LOW_INFORMATION_TERMS = [
        'aggiornata',
        'aggiornato',
        'attraversare',
        'considerate',
        'considerati',
        'cominciasse',
        'fondamentale',
        'fondamentali',
        'immaginare',
        'immaginiamo',
        'permettendo',
        'profonde',
        'profondi',
        'riferimento',
        'riferimenti',
        'risolvere',
        'sembrare',
        'sembravano',
        'sorprendente',
        'sorprendenti',
        'straordinaria',
        'straordinarie',
        'straordinario',
        'straordinari',
        'trasformare',
        'trasformarsi',
        'utilizziamo',
    ];

    /**
     * Quality Gate V2. Il motore a monte ordina e quota gia' i termini con
     * document-frequency (specifici prima dei generici) e salva nel motivo
     * solo quelli che hanno effettivamente contribuito al punteggio. Il test
     * reale sul corpus Kairus ha mostrato pero' che un termine raro non e'
     * necessariamente informativo: parole editoriali casualmente rare
     * possono ancora produrre terne da 45/100.
     *
     * Per una proposta PURAMENTE lessicale richiediamo quindi una densita'
     * minima di evidenza: tutti e tre gli slot lessicali disponibili devono
     * contenere termini informativi. Non alziamo la soglia globale e non
     * tocchiamo i segnali forti: un title match resta sempre sufficiente e
     * un concetto specifico resta un segnale forte. I concetti esplicitamente
     * marcati nel registro come ampi richiedono invece la stessa densita'
     * lessicale: il loro riconoscimento non puo' aggirare il gate da solo.
     */
    private const MIN_INFORMATIVE_LEXICAL_TERMS = 3;

    public function saved(ArticleLinkSuggestion $suggestion): void
    {
        if ($suggestion->status !== ArticleLinkSuggestion::STATUS_PROPOSED) {
            return;
        }

        $reason = mb_strtolower((string) $suggestion->reason, 'UTF-8');

        if ($reason === '' || str_contains($reason, 'titolo dell\'articolo collegato compare nel testo')) {
            return;
        }

        $conceptsRequireContext = $this->matchedConceptsRequireContext($reason);

        if (! $conceptsRequireContext && $this->matchedConcepts($reason) !== []) {
            return;
        }

        $terms = $this->matchedTerms($reason);

        if ($terms === [] && ! $conceptsRequireContext) {
            return;
        }

        $informativeTerms = collect($terms)
            ->reject(fn (string $term) => in_array($term, self::LOW_INFORMATION_TERMS, true))
            ->values();

        if ($informativeTerms->count() >= self::MIN_INFORMATIVE_LEXICAL_TERMS) {
            return;
        }

        $suggestion->updateQuietly([
            'status' => ArticleLinkSuggestion::STATUS_SUPERSEDED,
        ]);
    }

    /** @return array<int, string> */
    private function matchedConcepts(string $reason): array
    {
        if (preg_match('/concetto scientifico riconosciuto:\s*([^;]+)/u', $reason, $matches) !== 1) {
            return [];
        }

        return collect(explode(',', $matches[1]))
            ->map(fn (string $concept) => trim($concept))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function matchedConceptsRequireContext(string $reason): bool
    {
        $concepts = $this->matchedConcepts($reason);

        if ($concepts === []) {
            return false;
        }

        $broadConcepts = collect(config('scientific_concepts.concepts', []))
            ->filter(fn (array $concept) => ($concept['requires_contextual_evidence'] ?? false) === true)
            ->mapWithKeys(fn (array $concept) => [mb_strtolower((string) $concept['canonical'], 'UTF-8') => true]);

        return collect($concepts)->every(fn (string $concept) => $broadConcepts->has($concept));
    }

    /** @return array<int, string> */
    private function matchedTerms(string $reason): array
    {
        if (preg_match('/termini in comune:\s*([^;]+)/u', $reason, $matches) !== 1) {
            return [];
        }

        return collect(explode(',', $matches[1]))
            ->map(fn (string $term) => trim($term))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
