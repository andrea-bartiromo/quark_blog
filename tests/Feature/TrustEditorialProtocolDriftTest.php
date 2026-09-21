<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\TrustKnowledgeStatementController;
use App\Http\Controllers\Admin\TrustPilotLaunchDecisionController;
use App\Models\TrustKnowledgeStatement;
use App\Models\TrustPilotLaunchDecision;
use App\Services\Trust\TrustPilotGateReadinessService;
use App\Services\Trust\TrustPilotLaunchDecisionService;
use App\Services\Trust\TrustPilotPreviewMetricsService;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Admin\TrustPilotPreviewMetricsControllerTest;
use Tests\TestCase;

/**
 * Cantiere 45 (programma "100 cantieri Kairus", documentazione pura —
 * si legga l'addendum Cantiere 45 in
 * docs/TRUST_LAYER_COSA_SAPPIAMO_DAVVERO_PILOT.md). Aggiornato dal
 * Cantiere 44 (decisione umana GO ricevuta il 2026-09-20 via
 * AskUserQuestion): il passo 6 ora esiste davvero, quindi le asserzioni
 * che verificavano la sua ASSENZA sono state sostituite da asserzioni
 * che verificano la sua PRESENZA — stesso principio "drift test", solo
 * lo stato atteso è cambiato insieme al codice reale, nella stessa PR.
 *
 * docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md consolida in un protocollo
 * operativo quanto già costruito nei Cantieri 38-44: un documento che
 * nessuno tiene sincronizzato con il codice reale è peggio di nessun
 * documento. Questo test verifica che ogni route e classe che il
 * protocollo cita esista davvero, e che il documento continui a
 * riaffermare esplicitamente che il gate B-45 resta NO-GO per default
 * (nessuna condizione si soddisfa da sola) e che nessuna route pubblica
 * esiste — stesso principio già in uso in ReleaseChecklistDriftTest per
 * deploy.sh/release-checklist.json.
 */
class TrustEditorialProtocolDriftTest extends TestCase
{
    public function test_every_route_the_protocol_cites_actually_resolves(): void
    {
        $protocol = $this->protocol();

        foreach ([
            'admin.trust-knowledge.create',
            'admin.trust-knowledge.store',
            'admin.trust-knowledge.edit',
            'admin.trust-knowledge.preview',
            'admin.trust-knowledge.gate-readiness',
            'admin.trust-knowledge.decision',
            'admin.trust-knowledge.decision.owner',
            'admin.trust-knowledge.decision.approve',
            'admin.trust-knowledge.decision.unapprove',
            'admin.trust-knowledge.decision.go',
            'admin.trust-knowledge.decision.no-go',
        ] as $routeName) {
            $this->assertStringContainsString(
                $routeName,
                $protocol,
                "Il protocollo dovrebbe citare la route '{$routeName}'."
            );
            $this->assertTrue(
                Route::has($routeName),
                "La route '{$routeName}' citata dal protocollo non è registrata."
            );
        }
    }

    public function test_every_class_the_protocol_cites_actually_exists(): void
    {
        $protocol = $this->protocol();

        foreach ([
            TrustKnowledgeStatement::class,
            TrustKnowledgeStatementController::class,
            TrustPilotPreviewMetricsService::class,
            TrustPilotGateReadinessService::class,
            TrustPilotLaunchDecisionController::class,
            TrustPilotLaunchDecisionService::class,
            TrustPilotLaunchDecision::class,
        ] as $class) {
            $this->assertStringContainsString(
                class_basename($class),
                $protocol,
                "Il protocollo dovrebbe citare la classe '{$class}'."
            );
            $this->assertTrue(
                class_exists($class),
                "La classe '{$class}' citata dal protocollo non esiste."
            );
        }
    }

    /**
     * Codex (PR #603): il protocollo cita esplicitamente questo test come
     * prova strutturale della garanzia privacy-first al passo 3 — se
     * rinominato o rimosso, il documento punterebbe a una verifica
     * inesistente senza che nessuna suite se ne accorga.
     */
    public function test_the_specific_test_method_the_protocol_cites_as_evidence_still_exists(): void
    {
        $protocol = $this->protocol();
        $class = TrustPilotPreviewMetricsControllerTest::class;
        $method = 'test_the_preview_views_table_has_no_visitor_identifying_column';

        $this->assertStringContainsString(
            class_basename($class).'::'.$method,
            $protocol,
            "Il protocollo dovrebbe citare '".class_basename($class)."::{$method}'."
        );
        $this->assertTrue(class_exists($class), "La classe '{$class}' citata dal protocollo non esiste.");
        $this->assertTrue(
            method_exists($class, $method),
            "Il metodo '{$method}' citato dal protocollo non esiste più su {$class}."
        );
    }

    public function test_every_file_the_protocol_cites_actually_exists_on_disk(): void
    {
        $protocol = $this->protocol();

        foreach ([
            'resources/views/components/trust-knowledge-summary.blade.php',
            'resources/views/components/article/primary-sources.blade.php',
        ] as $relativePath) {
            $this->assertStringContainsString(
                $relativePath,
                $protocol,
                "Il protocollo dovrebbe citare il percorso '{$relativePath}'."
            );
            $this->assertFileExists(
                base_path($relativePath),
                "Il file '{$relativePath}' citato dal protocollo non esiste."
            );
        }
    }

    /**
     * Tripwire, aggiornato dal Cantiere 44: il passo 6 ORA esiste
     * (route + classi verificate dai due test sopra), ma il protocollo
     * non deve mai lasciar intendere che questo equivalga a una
     * pubblicazione reale. Il gate B-45 resta NO-GO per default (nessuna
     * condizione si soddisfa da sola per effetto del solo codice) e
     * nessuna route PUBBLICA deve mai comparire.
     */
    public function test_the_protocol_still_states_the_gate_is_not_go_by_default_and_never_implies_a_public_route(): void
    {
        $protocol = $this->protocol();

        $this->assertStringContainsString('NO-GO', $protocol);

        // Il passo 6 esiste ora (Cantiere 44): la route di decisione deve
        // essere citata E registrata, non più assente.
        $this->assertStringContainsString('admin.trust-knowledge.decision', $protocol);
        $this->assertTrue(
            Route::has('admin.trust-knowledge.decision'),
            'Il protocollo cita admin.trust-knowledge.decision come costruita: la route deve esistere davvero.'
        );

        // Nessuna route pubblica deve mai comparire nel documento, né ora
        // né in futuro finché un cantiere dedicato non la introduce
        // esplicitamente con una propria scoping decision.
        $this->assertStringNotContainsString('Route::get(\'/cosa-sappiamo-davvero\'', $protocol);
        $this->assertStringContainsString('Nessuna route pubblica', $protocol);
    }

    /**
     * Tripwire complementare: la registrazione di una decisione GO non
     * deve mai essere descritta come sufficiente a pubblicare qualcosa —
     * il documento deve dichiararlo esplicitamente, non lasciarlo
     * sottinteso.
     */
    public function test_the_protocol_explicitly_states_recording_go_publishes_nothing(): void
    {
        $protocol = $this->protocol();

        $this->assertStringContainsString('non pubblica nulla', $protocol);
    }

    private function protocol(): string
    {
        $content = file_get_contents(base_path('docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md'));
        $this->assertIsString($content);

        return $content;
    }
}
