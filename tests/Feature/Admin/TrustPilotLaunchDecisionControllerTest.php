<?php

namespace Tests\Feature\Admin;

use App\Models\TrustKnowledgeStatement;
use App\Models\TrustPilotLaunchDecision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 44 (programma "100 cantieri Kairus", dipende dai Cantieri
 * 42-43; decisione umana GO ricevuta il 2026-09-20 via AskUserQuestion —
 * vedi docs/KAIRUS_100_CANTIERI_TRACKING.md riga 44).
 *
 * L'UNICO controller che scrive nel passo 6 del protocollo editoriale
 * Trust. Resta dentro auth+editor come tutto il resto del pilot: nessun
 * test qui deve mai dimostrare una route pubblica raggiungibile.
 */
class TrustPilotLaunchDecisionControllerTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_guest_cannot_view_the_decision_page(): void
    {
        $this->get(route('admin.trust-knowledge.decision'))->assertRedirect(route('login'));
    }

    public function test_an_author_cannot_view_the_decision_page(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($author)->get(route('admin.trust-knowledge.decision'))
            ->assertRedirect(route('redazione.dashboard'));
    }

    public function test_editor_sees_the_decision_page(): void
    {
        $response = $this->actingAs($this->editor())->get(route('admin.trust-knowledge.decision'));

        $response->assertOk();
        $response->assertSee('Decisione GO/NO-GO pilot Trust');
    }

    public function test_guest_cannot_assign_an_owner(): void
    {
        $owner = $this->editor();

        $this->post(route('admin.trust-knowledge.decision.owner'), ['owner_id' => $owner->id])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('trust_pilot_launch_decisions', 0);
    }

    public function test_editor_can_assign_an_owner(): void
    {
        $owner = $this->editor();
        $actor = $this->editor();

        $this->actingAs($actor)
            ->post(route('admin.trust-knowledge.decision.owner'), ['owner_id' => $owner->id, 'reason' => 'assegnazione di prova'])
            ->assertRedirect(route('admin.trust-knowledge.decision'));

        $this->assertDatabaseHas('trust_pilot_launch_decisions', [
            'action' => TrustPilotLaunchDecision::ACTION_OWNER_ASSIGNED,
            'owner_id' => $owner->id,
            'actor_id' => $actor->id,
            'reason' => 'assegnazione di prova',
        ]);
    }

    public function test_assigning_a_nonexistent_owner_fails_validation(): void
    {
        $this->actingAs($this->editor())
            ->post(route('admin.trust-knowledge.decision.owner'), ['owner_id' => 999999])
            ->assertSessionHasErrors('owner_id');
    }

    /**
     * Review Codex (P2): il form propone solo editor/admin, ma senza
     * vincolare anche la validazione un editor poteva assegnare come
     * owner un utente di qualunque altro ruolo (es. author) — la regola
     * deve rifiutarlo esplicitamente, non solo l'interfaccia.
     */
    public function test_assigning_a_non_editorial_user_as_owner_fails_validation(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($this->editor())
            ->post(route('admin.trust-knowledge.decision.owner'), ['owner_id' => $author->id])
            ->assertSessionHasErrors('owner_id');

        $this->assertDatabaseCount('trust_pilot_launch_decisions', 0);
    }

    public function test_editor_can_approve_content(): void
    {
        $statement = $this->statement();

        $this->actingAs($this->editor())
            ->post(route('admin.trust-knowledge.decision.approve', $statement))
            ->assertRedirect(route('admin.trust-knowledge.decision'));

        $this->assertDatabaseHas('trust_pilot_launch_decisions', [
            'action' => TrustPilotLaunchDecision::ACTION_CONTENT_APPROVED,
            'trust_knowledge_statement_id' => $statement->id,
        ]);
    }

    public function test_editor_can_unapprove_previously_approved_content(): void
    {
        $statement = $this->statement();
        $editor = $this->editor();

        $this->actingAs($editor)->post(route('admin.trust-knowledge.decision.approve', $statement));
        $this->actingAs($editor)
            ->post(route('admin.trust-knowledge.decision.unapprove', $statement))
            ->assertRedirect(route('admin.trust-knowledge.decision'));

        $this->assertDatabaseHas('trust_pilot_launch_decisions', [
            'action' => TrustPilotLaunchDecision::ACTION_CONTENT_UNAPPROVED,
            'trust_knowledge_statement_id' => $statement->id,
        ]);
    }

    public function test_go_is_rejected_server_side_when_conditions_are_not_met(): void
    {
        $response = $this->actingAs($this->editor())
            ->post(route('admin.trust-knowledge.decision.go'), ['reason' => 'proviamo comunque']);

        $response->assertRedirect(route('admin.trust-knowledge.decision'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('trust_pilot_launch_decisions', [
            'action' => TrustPilotLaunchDecision::ACTION_GO,
        ]);
    }

    public function test_go_succeeds_once_owner_assigned_and_content_approved(): void
    {
        $statement = $this->statement();
        $editor = $this->editor();

        $this->actingAs($editor)->post(route('admin.trust-knowledge.decision.owner'), ['owner_id' => $editor->id]);
        $this->actingAs($editor)->post(route('admin.trust-knowledge.decision.approve', $statement));

        $response = $this->actingAs($editor)
            ->post(route('admin.trust-knowledge.decision.go'), ['reason' => 'tutte le condizioni soddisfatte']);

        $response->assertRedirect(route('admin.trust-knowledge.decision'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('trust_pilot_launch_decisions', [
            'action' => TrustPilotLaunchDecision::ACTION_GO,
            'reason' => 'tutte le condizioni soddisfatte',
        ]);
    }

    public function test_go_requires_a_reason(): void
    {
        $this->actingAs($this->editor())
            ->post(route('admin.trust-knowledge.decision.go'), ['reason' => ''])
            ->assertSessionHasErrors('reason');
    }

    public function test_no_go_never_requires_any_precondition(): void
    {
        $response = $this->actingAs($this->editor())
            ->post(route('admin.trust-knowledge.decision.no-go'), ['reason' => 'non ancora pronti']);

        $response->assertRedirect(route('admin.trust-knowledge.decision'));
        $this->assertDatabaseHas('trust_pilot_launch_decisions', [
            'action' => TrustPilotLaunchDecision::ACTION_NO_GO,
        ]);
    }

    public function test_no_go_requires_a_reason(): void
    {
        $this->actingAs($this->editor())
            ->post(route('admin.trust-knowledge.decision.no-go'), ['reason' => ''])
            ->assertSessionHasErrors('reason');
    }

    /**
     * Stesso principio di TrustKnowledgeStatementControllerTest::test_no_public_route_exposes_trust_knowledge_statements:
     * nessuna delle route del passo 6 deve essere raggiungibile fuori da
     * /admin.
     */
    public function test_no_public_route_exposes_the_decision_page_or_its_actions(): void
    {
        $statement = $this->statement();

        foreach ([
            '/cosa-sappiamo-davvero/decisione',
            '/cosa-sappiamo-davvero/decisione/owner',
            '/cosa-sappiamo-davvero/decisione/go',
            '/cosa-sappiamo-davvero/decisione/no-go',
            '/cosa-sappiamo-davvero/'.$statement->id.'/decisione/approva',
        ] as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
