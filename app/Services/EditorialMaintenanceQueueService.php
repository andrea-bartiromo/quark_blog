<?php

namespace App\Services;

use App\Models\ArticleMaintenanceTask;
use Illuminate\Database\QueryException;

/**
 * Cantiere 77 (programma "100 cantieri Kairus"). Ponte tra
 * EvergreenSeasonalAuditService (Cantiere 76, sola lettura — non crea mai
 * righe) e la coda con owner/priorità: syncNewCandidates() crea una riga
 * ArticleMaintenanceTask SOLO per gli articoli candidati che non ne hanno
 * ancora una (di qualunque stato — anche già risolta/ignorata: vedi il
 * vincolo unique su article_id, mai una riapertura automatica).
 *
 * Chiamato in modo lazy dal controller admin a ogni caricamento della
 * pagina coda (idempotente, sola INSERT sui soli candidati nuovi) —
 * nessuno scheduler dedicato, stesso principio "niente infrastruttura
 * in più del necessario" già seguito nel resto del dominio.
 */
class EditorialMaintenanceQueueService
{
    public function __construct(private readonly EvergreenSeasonalAuditService $auditService) {}

    public function syncNewCandidates(): int
    {
        $existingArticleIds = ArticleMaintenanceTask::query()->pluck('article_id')->all();

        $created = 0;

        foreach ($this->auditService->audit()['candidates'] as $candidate) {
            if (in_array($candidate['id'], $existingArticleIds, true)) {
                continue;
            }

            try {
                ArticleMaintenanceTask::create([
                    'article_id' => $candidate['id'],
                    'tier' => $candidate['tier'],
                ]);

                $created++;
            } catch (QueryException $raceOnUniqueConstraint) {
                // Due editor che aprono la coda nello stesso istante possono
                // leggere lo stesso $existingArticleIds prima che l'uno o
                // l'altro abbia inserito — un'altra richiesta ha già creato
                // la riga per questo articolo tra la lettura sopra e questa
                // INSERT (Codex P2, PR #644). Stesso esito finale
                // (idempotente): la riga esiste comunque, non è un errore
                // da propagare come 500 alla pagina della coda. Stesso
                // pattern già in uso in SearchZeroResultDiagnosticsService.
                continue;
            }
        }

        return $created;
    }
}
