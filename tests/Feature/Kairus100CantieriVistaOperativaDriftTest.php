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
            'admin.activity',
            'admin.articles.edit',
            'admin.articles.link-suggestions.analyze',
            'admin.articles.link-suggestions.ignore',
            'admin.articles.link-suggestions.insert',
            'admin.categories',
            'admin.categories.command-center',
            'admin.category-hub-ctr-benchmark',
            'admin.content-clusters.index',
            'admin.content-distribution-drafts.index',
            'admin.editorial-maintenance-queue',
            'admin.editorial-operations',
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
            'admin.topical-authority',
            'admin.trust-knowledge.index',
            'admin.turing',
            'admin.turing.completeness-report',
            'admin.turing.internal-beta-readiness',
        ] as $routeName) {
            // Review Codex (P2): un confronto per sottostringa fa risultare
            // "verificata" una route più corta (es. 'admin.turing') per il solo
            // fatto che il documento cita una route più lunga che la contiene
            // come prefisso (es. 'admin.turing.completeness-report') — la
            // route corta potrebbe sparire dalla prosa senza che il test se ne
            // accorga. Ogni route nel documento è sempre citata tra backtick
            // (verificato per tutte le voci di questo elenco), quindi si
            // richiede il confine esatto dei backtick invece di una semplice
            // sottostringa.
            $this->assertMatchesRegularExpression(
                '/`'.preg_quote($routeName, '/').'`/',
                $doc,
                "La vista operativa dovrebbe citare la route '{$routeName}' come token esatto tra backtick."
            );
            $this->assertTrue(
                Route::has($routeName),
                "La route '{$routeName}' citata dalla vista operativa non è registrata."
            );
        }
    }

    public function test_every_artisan_command_the_document_cites_actually_exists(): void
    {
        $registered = array_keys(Artisan::all());
        $cited = $this->citedArtisanCommandTokens();

        foreach ([
            'article:evergreen-seasonal-audit',
            'articles:featured-certification-audit',
            'category:publication-readiness',
            'content-clusters:provision-non-public-package',
            'content-clusters:publication-readiness',
            'content-sources:radar',
            'content:link-reachability-audit',
            'deploy:asset-drift',
            'deploy:migration-plan',
            'deploy:readiness-report',
            'deploy:verify-database-backup',
            'media:duplicate-audit',
            'media:generate-responsive',
            'public-health:record-monthly-baseline',
        ] as $command) {
            // Review Codex (P2, due round): il confine per caratteri ammessi
            // (round 14) restava indovinabile — un suffisso con un carattere
            // non incluso nella classe (es. "media:generate-responsive.old",
            // "." non escluso) soddisfaceva comunque l'asserzione. Fix
            // definitivo: estrae ogni token citato tra backtick nel
            // documento (`citedArtisanCommandTokens()`), normalizza
            // l'eventuale prefisso "php artisan " e i flag finali (es.
            // "--json"), e richiede un'uguaglianza ESATTA con il comando —
            // nessuna classe di caratteri da indovinare.
            $this->assertContains(
                $command,
                $cited,
                "La vista operativa dovrebbe citare il comando '{$command}' come token esatto."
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
        $cited = $this->citedDocumentPathTokens();

        foreach ([
            'docs/06_Turing_Release/Piano_Rilascio_Preflight_Rollback_v1.0.md',
            'docs/BACKUP_V2_OPERATIONS.md',
            'docs/CPANEL_FRONT_CONTROLLER_RUNBOOK.md',
            'docs/DEPLOYMENT.md',
            'docs/KAIRUS_100_CANTIERI_TRACKING.md',
            'docs/KAIRUS_ORGANIC_DISCOVERY_TRACKING.md',
            'docs/PERCORSI_FISICA_FONDAMENTALE_READINESS.md',
            'docs/PERCORSI_METODO_SCIENTIFICO_READINESS.md',
            'docs/RESPONSIVE_IMAGE_BACKFILL.md',
            'docs/ROLLBACK_RUNBOOK.md',
            'docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md',
            'docs/TURING_EDITORIAL_ASSETS.md',
        ] as $path) {
            // Review Codex (P2): stesso fix di sopra applicato ai percorsi —
            // un confine per caratteri ammessi resta indovinabile (es. "~"
            // non escluso lascia passare "docs/ROLLBACK_RUNBOOK.md~").
            // Uguaglianza ESATTA contro ogni token citato tra backtick nel
            // documento (`citedDocumentPathTokens()`).
            $this->assertContains(
                $path,
                $cited,
                "La vista operativa dovrebbe citare '{$path}' come token esatto."
            );
            $this->assertFileExists(
                base_path($path),
                "Il documento '{$path}' citato dalla vista operativa non esiste."
            );
        }
    }

    /**
     * Tripwire di stato. Review Codex (P1): la versione iniziale di
     * questo test pretendeva la riga 100 già "merged" nello stesso
     * commit che introduce il test — impossibile, perché lo SHA dello
     * squash è noto solo DOPO il merge di questa stessa PR, quindi la
     * suite falliva deliberatamente per un commit, violando "verde prima
     * del merge". Corretto: le invarianti indipendenti dalla riga 100
     * (10 covered-by-existing, 4 blocked, somma sempre 100) restano
     * sempre verificate; l'invariante forte di "programma chiuso" (86
     * merged, 0 pending, riga 100 = merged) si applica SOLO quando la
     * riga 100 risulta già "merged" — nel frattempo il test verifica il
     * ramo complementare (85 merged, 1 pending, riga 100 = pending).
     * Verde in ogni caso, prima e dopo il commit di follow-up che
     * aggiorna la riga 100 subito dopo il merge di questa PR.
     */
    public function test_the_program_is_closed_and_status_counts_stay_consistent(): void
    {
        $tracking = file_get_contents(base_path('docs/KAIRUS_100_CANTIERI_TRACKING.md'));
        $this->assertIsString($tracking);

        preg_match_all('/^\| (\d+) \| [^|]+ \| ([a-z-]+) \|/m', $tracking, $matches);
        $statusByRow = array_combine($matches[1], $matches[2]);
        $counts = array_count_values($statusByRow);

        $doc = $this->document();

        // assertMatchesRegularExpression invece di assertStringContainsString:
        // il testo del documento va a capo per leggibilità (Markdown a riga
        // fissa), quindi tra il numero e l'etichetta può comparire un "\n"
        // invece di uno spazio — un confronto su stringa letterale fallirebbe
        // per un dettaglio di impaginazione, non per un disallineamento reale.
        $this->assertMatchesRegularExpression('/10\s+`covered-by-existing`/', $doc);
        $this->assertSame(10, $counts['covered-by-existing'] ?? 0);

        $this->assertMatchesRegularExpression('/4\s+`blocked`/', $doc);
        $this->assertSame(4, $counts['blocked'] ?? 0);

        $this->assertSame(100, array_sum($counts));

        if (($statusByRow['100'] ?? null) === 'merged') {
            $this->assertMatchesRegularExpression('/86\s+cantieri/', $doc);
            $this->assertSame(86, $counts['merged'] ?? 0);
            $this->assertSame(0, $counts['pending'] ?? 0);
        } else {
            $this->assertSame('pending', $statusByRow['100'] ?? null);
            $this->assertSame(85, $counts['merged'] ?? 0);
            $this->assertSame(1, $counts['pending'] ?? 0);
        }
    }

    private function document(): string
    {
        $content = file_get_contents(base_path('docs/KAIRUS_100_CANTIERI_VISTA_OPERATIVA_FINALE.md'));
        $this->assertIsString($content);

        return $content;
    }

    /**
     * Ogni span tra backtick del documento, normalizzato a comando Artisan:
     * rimosso l'eventuale prefisso "php artisan " e troncato al primo
     * spazio (per scartare flag finali come "--json"). Un comando citato
     * qui è quindi un'uguaglianza esatta, mai una sottostringa — a
     * differenza di un confine per classe di caratteri (provato e scartato
     * in un round di review precedente: un carattere dimenticato
     * nell'elenco degli esclusi, come "." o "~", lascia comunque passare
     * un suffisso inesistente).
     *
     * @return list<string>
     */
    private function citedArtisanCommandTokens(): array
    {
        preg_match_all('/`([^`]+)`/', $this->document(), $matches);

        return collect($matches[1])
            ->map(function (string $span): string {
                $span = preg_replace('/^php artisan\s+/', '', trim($span));

                return preg_split('/\s+/', $span)[0];
            })
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Ogni span tra backtick del documento, così com'è — a differenza dei
     * comandi Artisan, un percorso citato qui non ha mai un prefisso o dei
     * flag da rimuovere, quindi lo span stesso è già il token da
     * confrontare per uguaglianza esatta.
     *
     * @return list<string>
     */
    private function citedDocumentPathTokens(): array
    {
        preg_match_all('/`([^`]+)`/', $this->document(), $matches);

        return array_values(array_unique(array_map('trim', $matches[1])));
    }
}
