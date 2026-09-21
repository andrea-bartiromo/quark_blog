<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Cantiere 100 (ultimo del programma "100 cantieri Kairus", dipendenza
 * dichiarata "tutti" — vedi docs/KAIRUS_100_CANTIERI_TRACKING.md riga
 * 100). docs/KAIRUS_100_CANTIERI_VISTA_OPERATIVA_FINALE.md è la sintesi
 * operativa del programma: un documento del genere che nessuno tiene
 * sincronizzato con il codice reale è peggio di nessun documento — stesso
 * principio "drift test" già usato da TrustEditorialProtocolDriftTest
 * (Cantiere 45) per il protocollo editoriale Trust, qui esteso a ogni
 * route admin, comando Artisan e documento citati dalla vista operativa
 * finale.
 */
class Kairus100CantieriVistaOperativaDriftTest extends TestCase
{
    public function test_every_admin_route_the_document_cites_actually_resolves(): void
    {
        $doc = $this->document();

        foreach ([
            'admin.categories',
            'admin.categories.command-center',
            'admin.content-clusters.index',
            'admin.editorial-opportunity-decisions',
            'admin.editorial-priority-queue',
            'admin.editorial-quality',
            'admin.feature-flags.index',
            'admin.internal-issue-reports.index',
            'admin.media',
            'admin.organic-discovery-operational-report',
            'admin.public-health',
            'admin.release-registry',
            'admin.review',
            'admin.scheduled-publications-report',
            'admin.search-console-baseline-report',
            'admin.search-opportunities',
            'admin.trust-knowledge.decision',
            'admin.trust-knowledge.gate-readiness',
            'admin.trust-knowledge.index',
            'admin.turing',
            'admin.turing.completeness-report',
            'admin.turing.internal-beta-readiness',
        ] as $routeName) {
            $this->assertStringContainsString(
                $routeName,
                $doc,
                "La vista operativa dovrebbe citare la route '{$routeName}'."
            );
            $this->assertTrue(
                Route::has($routeName),
                "La route '{$routeName}' citata dalla vista operativa non è registrata."
            );
        }
    }

    public function test_every_artisan_command_the_document_cites_actually_exists(): void
    {
        $doc = $this->document();
        $registered = array_keys(Artisan::all());

        foreach ([
            'category:publication-readiness',
            'content-clusters:provision-non-public-package',
            'content-clusters:publication-readiness',
            'deploy:asset-drift',
            'deploy:migration-plan',
            'deploy:readiness-report',
            'deploy:verify-database-backup',
            'media:duplicate-audit',
        ] as $command) {
            $this->assertStringContainsString(
                $command,
                $doc,
                "La vista operativa dovrebbe citare il comando '{$command}'."
            );
            $this->assertContains(
                $command,
                $registered,
                "Il comando '{$command}' citato dalla vista operativa non è registrato in Artisan."
            );
        }
    }

    public function test_every_document_the_final_view_cites_actually_exists(): void
    {
        $doc = $this->document();

        foreach ([
            'docs/BACKUP_V2_OPERATIONS.md',
            'docs/CPANEL_FRONT_CONTROLLER_RUNBOOK.md',
            'docs/DEPLOYMENT.md',
            'docs/KAIRUS_100_CANTIERI_TRACKING.md',
            'docs/KAIRUS_ORGANIC_DISCOVERY_TRACKING.md',
            'docs/PERCORSI_FISICA_FONDAMENTALE_READINESS.md',
            'docs/PERCORSI_METODO_SCIENTIFICO_READINESS.md',
            'docs/ROLLBACK_RUNBOOK.md',
            'docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md',
            'docs/TURING_EDITORIAL_ASSETS.md',
        ] as $path) {
            $this->assertStringContainsString(
                $path,
                $doc,
                "La vista operativa dovrebbe citare '{$path}'."
            );
            $this->assertFileExists(
                base_path($path),
                "Il documento '{$path}' citato dalla vista operativa non esiste."
            );
        }
    }

    /**
     * Tripwire di stato: il programma è chiuso (questo è il Cantiere
     * 100, l'ultimo per design — riga 100 del tracking doc deve essere
     * "merged", mai più "pending"), i 4 blocchi editoriali (79, 80, 81,
     * 83) restano tali finché nessuno produce il contenuto mancante, e
     * la somma di ogni stato copre sempre e solo le 100 righe del
     * programma. Se il tracking doc cambia senza rispettare queste
     * invarianti, il test lo segnala invece di lasciare la vista
     * operativa silenziosamente disallineata.
     */
    public function test_the_program_is_closed_and_status_counts_stay_consistent(): void
    {
        $tracking = file_get_contents(base_path('docs/KAIRUS_100_CANTIERI_TRACKING.md'));
        $this->assertIsString($tracking);

        preg_match_all('/^\| (\d+) \| [^|]+ \| ([a-z-]+) \|/m', $tracking, $matches);
        $statusByRow = array_combine($matches[1], $matches[2]);
        $counts = array_count_values($statusByRow);

        $this->assertSame(
            'merged',
            $statusByRow['100'] ?? null,
            'Il Cantiere 100 (ultimo del programma) deve risultare "merged": il programma è chiuso da questo stesso documento.'
        );

        $doc = $this->document();

        $this->assertStringContainsString('86 cantieri', $doc);
        $this->assertSame(86, $counts['merged'] ?? 0);

        $this->assertStringContainsString('10 `covered-by-existing`', $doc);
        $this->assertSame(10, $counts['covered-by-existing'] ?? 0);

        $this->assertStringContainsString('4 `blocked`', $doc);
        $this->assertSame(4, $counts['blocked'] ?? 0);

        $this->assertSame(0, $counts['pending'] ?? 0);
        $this->assertSame(100, array_sum($counts));
    }

    private function document(): string
    {
        $content = file_get_contents(base_path('docs/KAIRUS_100_CANTIERI_VISTA_OPERATIVA_FINALE.md'));
        $this->assertIsString($content);

        return $content;
    }
}
