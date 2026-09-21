<?php

namespace Tests\Unit\Trust;

use App\Models\TrustKnowledgeStatement;
use App\Models\User;
use App\Services\Trust\TrustPilotGateReadinessService;
use App\Services\Trust\TrustPilotLaunchDecisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 42 (programma "100 cantieri Kairus", dipende dai Cantieri 40-41).
 * Aggiornato dal Cantiere 44 (decisione umana GO ricevuta il 2026-09-20 via
 * AskUserQuestion): le condizioni owner/contenuto ora sono davvero
 * determinabili, tramite TrustPilotLaunchDecisionService.
 *
 * Il servizio resta puramente di sola lettura: nessun test qui deve mai
 * dimostrare una scrittura riuscita SU QUESTO servizio (la scrittura vera
 * vive in TrustPilotLaunchDecisionServiceTest) — solo che la lettura
 * riflette onestamente lo stato reale registrato altrove.
 */
class TrustPilotGateReadinessServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): TrustPilotGateReadinessService
    {
        return app(TrustPilotGateReadinessService::class);
    }

    private function decisions(): TrustPilotLaunchDecisionService
    {
        return app(TrustPilotLaunchDecisionService::class);
    }

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    private function statement(): TrustKnowledgeStatement
    {
        return TrustKnowledgeStatement::create([
            'domanda' => 'Una domanda di prova?',
            'consenso' => 'Consenso di prova.',
            'incertezza' => 'Incertezza di prova.',
        ]);
    }

    public function test_owner_condition_is_not_met_when_no_owner_is_assigned(): void
    {
        $condition = collect($this->service()->assess())->firstWhere('key', 'owner_assegnato');

        $this->assertSame(TrustPilotGateReadinessService::STATE_NOT_MET, $condition['state']);
    }

    public function test_owner_condition_is_met_once_an_owner_is_assigned(): void
    {
        $owner = $this->editor();
        $this->decisions()->assignOwner($owner, $this->editor());

        $condition = collect($this->service()->assess())->firstWhere('key', 'owner_assegnato');

        $this->assertSame(TrustPilotGateReadinessService::STATE_MET, $condition['state']);
        $this->assertStringContainsString($owner->name, $condition['detail']);
    }

    public function test_content_condition_is_not_met_when_no_statement_exists(): void
    {
        $this->assertSame(0, TrustKnowledgeStatement::query()->count());

        $condition = collect($this->service()->assess())->firstWhere('key', 'contenuto_approvato');

        $this->assertSame(TrustPilotGateReadinessService::STATE_NOT_MET, $condition['state']);
    }

    public function test_content_condition_stays_not_met_when_a_statement_exists_but_is_not_approved(): void
    {
        $this->statement();

        $condition = collect($this->service()->assess())->firstWhere('key', 'contenuto_approvato');

        $this->assertSame(TrustPilotGateReadinessService::STATE_NOT_MET, $condition['state']);
        $this->assertStringContainsString('1 voce', $condition['detail']);
    }

    public function test_content_condition_is_met_once_a_statement_is_approved(): void
    {
        $statement = $this->statement();
        $this->decisions()->approveContent($statement, $this->editor());

        $condition = collect($this->service()->assess())->firstWhere('key', 'contenuto_approvato');

        $this->assertSame(TrustPilotGateReadinessService::STATE_MET, $condition['state']);
    }

    public function test_content_condition_returns_to_not_met_after_the_approval_is_revoked(): void
    {
        $statement = $this->statement();
        $actor = $this->editor();
        $this->decisions()->approveContent($statement, $actor);
        $this->decisions()->unapproveContent($statement, $actor);

        $condition = collect($this->service()->assess())->firstWhere('key', 'contenuto_approvato');

        $this->assertSame(TrustPilotGateReadinessService::STATE_NOT_MET, $condition['state']);
    }

    public function test_sources_component_condition_is_met_when_the_component_file_exists(): void
    {
        $condition = collect($this->service()->assess())->firstWhere('key', 'componente_fonti_mergiato');

        $this->assertSame(TrustPilotGateReadinessService::STATE_MET, $condition['state']);
    }

    public function test_all_conditions_met_is_false_without_owner_and_content(): void
    {
        $this->assertFalse($this->service()->allConditionsMet());
    }

    public function test_all_conditions_met_is_true_once_owner_assigned_and_content_approved(): void
    {
        $statement = $this->statement();
        $actor = $this->editor();
        $this->decisions()->assignOwner($actor, $actor);
        $this->decisions()->approveContent($statement, $actor);

        $this->assertTrue($this->service()->allConditionsMet());
    }

    public function test_the_service_never_writes_anything(): void
    {
        $this->service()->assess();
        $this->service()->allConditionsMet();

        $this->assertDatabaseCount('trust_knowledge_statements', 0);
        $this->assertDatabaseCount('trust_pilot_launch_decisions', 0);
    }
}
