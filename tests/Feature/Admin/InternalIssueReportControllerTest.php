<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\InternalIssueReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 88 (programma "100 cantieri Kairus"): "Inbox interna issue
 * editoriali/tecniche".
 */
class InternalIssueReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    private function publishedArticle(string $slug = 'articolo-di-prova'): Article
    {
        $author = User::factory()->create();

        return Article::create([
            'user_id' => $author->id,
            'title' => 'Articolo di prova',
            'slug' => $slug,
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_an_unauthenticated_visitor_is_redirected_to_login(): void
    {
        $this->get(route('admin.internal-issue-reports.index'))->assertRedirect(route('login'));
    }

    public function test_the_index_lists_existing_reports(): void
    {
        $report = InternalIssueReport::create([
            'type' => InternalIssueReport::TYPE_TECHNICAL,
            'title' => 'Il pulsante di upload non risponde',
            'status' => InternalIssueReport::STATUS_OPEN,
        ]);

        $response = $this->actingAs($this->editor())->get(route('admin.internal-issue-reports.index'));

        $response->assertOk();
        $response->assertSee($report->title);
    }

    public function test_the_index_can_be_filtered_by_status(): void
    {
        InternalIssueReport::create(['type' => InternalIssueReport::TYPE_EDITORIAL, 'title' => 'Verifica data pubblicazione', 'status' => InternalIssueReport::STATUS_OPEN]);
        InternalIssueReport::create(['type' => InternalIssueReport::TYPE_EDITORIAL, 'title' => 'Link fonte corretto', 'status' => InternalIssueReport::STATUS_RESOLVED, 'resolved_at' => now()]);

        $response = $this->actingAs($this->editor())->get(route('admin.internal-issue-reports.index', ['status' => InternalIssueReport::STATUS_RESOLVED]));

        $response->assertOk();
        $response->assertSee('Link fonte corretto');
        $response->assertDontSee('Verifica data pubblicazione');
    }

    public function test_storing_creates_an_open_report_and_records_an_activity_log_entry(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post(route('admin.internal-issue-reports.store'), [
            'type' => InternalIssueReport::TYPE_EDITORIAL,
            'title' => 'Data errata nel paragrafo 3',
            'description' => 'Il testo cita il 2020 invece del 2022.',
        ]);

        $response->assertRedirect(route('admin.internal-issue-reports.index'));
        $report = InternalIssueReport::first();
        $this->assertSame(InternalIssueReport::STATUS_OPEN, $report->status);
        $this->assertSame($editor->id, $report->reported_by);
        $this->assertNull($report->article_id);

        $log = ActivityLog::where('subject_type', 'internal_issue_report')->where('subject_id', $report->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('Segnalazione interna aperta', $log->action);
    }

    public function test_storing_with_an_article_slug_links_the_report_to_that_article(): void
    {
        $article = $this->publishedArticle();

        $this->actingAs($this->editor())->post(route('admin.internal-issue-reports.store'), [
            'type' => InternalIssueReport::TYPE_EDITORIAL,
            'title' => 'Link rotto nella sezione fonti',
            'article_slug' => $article->slug,
        ]);

        $this->assertSame($article->id, InternalIssueReport::first()->article_id);
    }

    public function test_storing_with_an_unknown_article_slug_is_rejected(): void
    {
        $response = $this->actingAs($this->editor())->post(route('admin.internal-issue-reports.store'), [
            'type' => InternalIssueReport::TYPE_TECHNICAL,
            'title' => 'Bug generico',
            'article_slug' => 'slug-che-non-esiste',
        ]);

        $response->assertSessionHasErrors('article_slug');
        $this->assertSame(0, InternalIssueReport::count());
    }

    public function test_marking_a_report_resolved_stamps_resolved_at_and_records_an_activity_log_entry(): void
    {
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Bug', 'status' => InternalIssueReport::STATUS_OPEN]);

        $this->actingAs($this->editor())->patch(route('admin.internal-issue-reports.update', $report), [
            'status' => InternalIssueReport::STATUS_RESOLVED,
            'priority' => InternalIssueReport::PRIORITY_MEDIUM,
        ]);

        $fresh = $report->fresh();
        $this->assertSame(InternalIssueReport::STATUS_RESOLVED, $fresh->status);
        $this->assertNotNull($fresh->resolved_at);

        $log = ActivityLog::where('subject_type', 'internal_issue_report')->where('subject_id', $report->id)->first();
        $this->assertSame('Segnalazione risolta', $log->action);
    }

    /**
     * Cantiere 90 (Codex #651, P2, verificato reale): una segnalazione
     * risolta che conservasse il proprio queue_rank poteva collidere con
     * un'altra riga attiva se il rank veniva riassegnato mentre era
     * nascosta dalla coda unificata — corretto azzerando queue_rank ogni
     * volta che lo stato diventa terminale.
     */
    public function test_marking_a_report_resolved_clears_its_queue_rank(): void
    {
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Bug', 'status' => InternalIssueReport::STATUS_OPEN, 'queue_rank' => 3]);

        $this->actingAs($this->editor())->patch(route('admin.internal-issue-reports.update', $report), [
            'status' => InternalIssueReport::STATUS_RESOLVED,
            'priority' => InternalIssueReport::PRIORITY_MEDIUM,
        ]);

        $this->assertNull($report->fresh()->queue_rank);
    }

    public function test_updating_priority_without_a_status_change_preserves_the_queue_rank(): void
    {
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Bug', 'status' => InternalIssueReport::STATUS_OPEN, 'queue_rank' => 2]);

        $this->actingAs($this->editor())->patch(route('admin.internal-issue-reports.update', $report), [
            'status' => InternalIssueReport::STATUS_OPEN,
            'priority' => InternalIssueReport::PRIORITY_HIGH,
        ]);

        $this->assertSame(2, $report->fresh()->queue_rank);
    }

    public function test_reopening_a_resolved_report_clears_resolved_at(): void
    {
        $report = InternalIssueReport::create([
            'type' => InternalIssueReport::TYPE_TECHNICAL,
            'title' => 'Bug',
            'status' => InternalIssueReport::STATUS_RESOLVED,
            'resolved_at' => now(),
        ]);

        $this->actingAs($this->editor())->patch(route('admin.internal-issue-reports.update', $report), [
            'status' => InternalIssueReport::STATUS_OPEN,
            'priority' => InternalIssueReport::PRIORITY_MEDIUM,
        ]);

        $this->assertNull($report->fresh()->resolved_at);
    }

    public function test_updating_priority_without_a_status_change_does_not_record_an_activity_log_entry(): void
    {
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Bug', 'status' => InternalIssueReport::STATUS_OPEN]);

        $this->actingAs($this->editor())->patch(route('admin.internal-issue-reports.update', $report), [
            'status' => InternalIssueReport::STATUS_OPEN,
            'priority' => InternalIssueReport::PRIORITY_HIGH,
        ]);

        $this->assertSame(InternalIssueReport::PRIORITY_HIGH, $report->fresh()->priority);
        $this->assertSame(0, ActivityLog::where('subject_type', 'internal_issue_report')->count());
    }

    public function test_assigning_an_owner_updates_the_report(): void
    {
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Bug', 'status' => InternalIssueReport::STATUS_OPEN]);
        $assignee = User::factory()->create(['role' => 'editor']);

        $this->actingAs($this->editor())->patch(route('admin.internal-issue-reports.update', $report), [
            'status' => InternalIssueReport::STATUS_IN_PROGRESS,
            'priority' => InternalIssueReport::PRIORITY_MEDIUM,
            'assigned_to' => $assignee->id,
        ]);

        $this->assertSame($assignee->id, $report->fresh()->assigned_to);
    }

    /**
     * Codex #649 (P2, verificato reale): assignedOptions() nella vista offre
     * solo editor/admin, ma la regola di validazione accettava qualunque
     * utente esistente (es. l'autore stesso) — la select avrebbe poi
     * mostrato "Nessuno" al prossimo caricamento perché quell'utente non
     * compare in assigneeOptions().
     */
    public function test_assigning_a_user_without_an_eligible_role_is_rejected(): void
    {
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Bug', 'status' => InternalIssueReport::STATUS_OPEN]);
        $ineligible = User::factory()->create(['role' => 'author']);

        $response = $this->actingAs($this->editor())->patch(route('admin.internal-issue-reports.update', $report), [
            'status' => InternalIssueReport::STATUS_OPEN,
            'priority' => InternalIssueReport::PRIORITY_MEDIUM,
            'assigned_to' => $ineligible->id,
        ]);

        $response->assertSessionHasErrors('assigned_to');
        $this->assertNull($report->fresh()->assigned_to);
    }

    /**
     * Codex #649 (P2, verificato reale): salvare solo priorità/responsabile
     * su una segnalazione già risolta sovrascriveva resolved_at con
     * l'istante corrente, anche senza alcuna transizione di stato reale.
     */
    public function test_updating_priority_on_an_already_resolved_report_preserves_its_original_resolved_at(): void
    {
        $originalResolvedAt = now()->subDays(3);
        $report = InternalIssueReport::create([
            'type' => InternalIssueReport::TYPE_TECHNICAL,
            'title' => 'Bug',
            'status' => InternalIssueReport::STATUS_RESOLVED,
            'resolved_at' => $originalResolvedAt,
        ]);

        $this->actingAs($this->editor())->patch(route('admin.internal-issue-reports.update', $report), [
            'status' => InternalIssueReport::STATUS_RESOLVED,
            'priority' => InternalIssueReport::PRIORITY_HIGH,
        ]);

        $this->assertSame($originalResolvedAt->toDateTimeString(), $report->fresh()->resolved_at->toDateTimeString());
    }
}
