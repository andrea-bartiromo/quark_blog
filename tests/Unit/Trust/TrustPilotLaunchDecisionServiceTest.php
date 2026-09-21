<?php

namespace Tests\Unit\Trust;

use App\Models\TrustKnowledgeStatement;
use App\Models\TrustPilotLaunchDecision;
use App\Models\User;
use App\Services\Trust\TrustPilotGateReadinessService;
use App\Services\Trust\TrustPilotLaunchDecisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Cantiere 44 (programma "100 cantieri Kairus", dipende dai Cantieri
 * 42-43; decisione umana GO ricevuta il 2026-09-20 via AskUserQuestion).
 * L'UNICO servizio che scrive nel passo 6 del protocollo editoriale
 * Trust — ogni scrittura deve produrre una riga append-only in
 * trust_pilot_launch_decisions, mai un aggiornamento in-place.
 */
class TrustPilotLaunchDecisionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): TrustPilotLaunchDecisionService
    {
        return app(TrustPilotLaunchDecisionService::class);
    }

    private function readiness(): TrustPilotGateReadinessService
    {
        return app(TrustPilotGateReadinessService::class);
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

    public function test_assigning_an_owner_records_an_append_only_event(): void
    {
        $owner = $this->editor();
        $actor = $this->editor();

        $decision = $this->service()->assignOwner($owner, $actor, 'motivo di prova');

        $this->assertSame(TrustPilotLaunchDecision::ACTION_OWNER_ASSIGNED, $decision->action);
        $this->assertSame($owner->id, $decision->owner_id);
        $this->assertSame($actor->id, $decision->actor_id);
        $this->assertSame('motivo di prova', $decision->reason);
        $this->assertDatabaseCount('trust_pilot_launch_decisions', 1);
    }

    public function test_current_owner_returns_the_most_recently_assigned_owner(): void
    {
        $actor = $this->editor();
        $first = $this->editor();
        $second = $this->editor();

        $this->service()->assignOwner($first, $actor);
        $this->service()->assignOwner($second, $actor);

        $this->assertSame($second->id, $this->service()->currentOwner()->id);
    }

    public function test_current_owner_is_null_when_never_assigned(): void
    {
        $this->assertNull($this->service()->currentOwner());
    }

    public function test_approving_content_marks_it_approved(): void
    {
        $statement = $this->statement();
        $actor = $this->editor();

        $this->service()->approveContent($statement, $actor);

        $this->assertTrue($this->service()->isContentApproved($statement));
        $this->assertTrue($this->service()->approvedStatementIds()->contains($statement->id));
    }

    public function test_unapproving_content_reverses_a_prior_approval(): void
    {
        $statement = $this->statement();
        $actor = $this->editor();

        $this->service()->approveContent($statement, $actor);
        $this->service()->unapproveContent($statement, $actor);

        $this->assertFalse($this->service()->isContentApproved($statement));
    }

    public function test_approving_then_unapproving_then_approving_again_leaves_it_approved(): void
    {
        $statement = $this->statement();
        $actor = $this->editor();

        $this->service()->approveContent($statement, $actor);
        $this->service()->unapproveContent($statement, $actor);
        $this->service()->approveContent($statement, $actor);

        $this->assertTrue($this->service()->isContentApproved($statement));
    }

    public function test_approved_statement_ids_only_reflects_the_latest_event_per_statement(): void
    {
        $approved = $this->statement();
        $stillPending = $this->statement();
        $actor = $this->editor();

        $this->service()->approveContent($approved, $actor);

        $ids = $this->service()->approvedStatementIds();

        $this->assertTrue($ids->contains($approved->id));
        $this->assertFalse($ids->contains($stillPending->id));
    }

    public function test_recording_a_go_decision_fails_when_conditions_are_not_met(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service()->recordGoDecision($this->editor(), 'motivo', $this->readiness());
    }

    public function test_recording_a_go_decision_fails_leaves_no_trace_in_the_audit_log(): void
    {
        try {
            $this->service()->recordGoDecision($this->editor(), 'motivo', $this->readiness());
        } catch (InvalidArgumentException) {
            // atteso
        }

        $this->assertDatabaseCount('trust_pilot_launch_decisions', 0);
    }

    public function test_recording_a_go_decision_succeeds_once_all_conditions_are_met(): void
    {
        $statement = $this->statement();
        $actor = $this->editor();
        $this->service()->assignOwner($actor, $actor);
        $this->service()->approveContent($statement, $actor);

        $decision = $this->service()->recordGoDecision($actor, 'pronti per il pilot', $this->readiness());

        $this->assertSame(TrustPilotLaunchDecision::ACTION_GO, $decision->action);
        $this->assertSame('pronti per il pilot', $decision->reason);
    }

    public function test_recording_a_no_go_decision_never_requires_any_precondition(): void
    {
        $decision = $this->service()->recordNoGoDecision($this->editor(), 'non ancora pronti');

        $this->assertSame(TrustPilotLaunchDecision::ACTION_NO_GO, $decision->action);
    }

    public function test_latest_go_no_go_decision_reflects_the_most_recent_event(): void
    {
        $statement = $this->statement();
        $actor = $this->editor();
        $this->service()->assignOwner($actor, $actor);
        $this->service()->approveContent($statement, $actor);
        $this->service()->recordGoDecision($actor, 'motivo go', $this->readiness());
        $this->service()->recordNoGoDecision($actor, 'motivo no-go, cambio idea');

        $latest = $this->service()->latestGoNoGoDecision();

        $this->assertSame(TrustPilotLaunchDecision::ACTION_NO_GO, $latest['action']);
        $this->assertSame('motivo no-go, cambio idea', $latest['reason']);
    }

    public function test_latest_go_no_go_decision_is_null_when_never_recorded(): void
    {
        $this->assertNull($this->service()->latestGoNoGoDecision());
    }

    public function test_history_returns_every_event_most_recent_first(): void
    {
        $actor = $this->editor();
        $this->service()->assignOwner($actor, $actor);
        $this->service()->recordNoGoDecision($actor, 'ancora presto');

        $history = $this->service()->history();

        $this->assertCount(2, $history);
        $this->assertSame(TrustPilotLaunchDecision::ACTION_NO_GO, $history->first()->action);
    }

    /**
     * Review Codex (P2): trust_knowledge_statement_id usa nullOnDelete(),
     * non cascadeOnDelete() — eliminare una voce non deve far sparire la
     * cronologia di chi l'ha approvata o revocata.
     */
    public function test_deleting_a_statement_preserves_its_audit_trail_rows(): void
    {
        $statement = $this->statement();
        $actor = $this->editor();
        $this->service()->approveContent($statement, $actor, 'motivo');

        $statement->delete();

        $this->assertDatabaseCount('trust_pilot_launch_decisions', 1);
        $this->assertDatabaseHas('trust_pilot_launch_decisions', [
            'action' => TrustPilotLaunchDecision::ACTION_CONTENT_APPROVED,
            'trust_knowledge_statement_id' => null,
        ]);
    }
}
