<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ArticleMaintenanceTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 77 (programma "100 cantieri Kairus"): coda con owner/priorità
 * sui candidati del Cantiere 76. Cantiere 87: transizioni di stato con
 * audit trail (via ActivityLog, riuso del log attività generico già
 * usato altrove nel pannello admin).
 */
class EditorialMaintenanceQueueControllerTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    private function publishArticle(string $slug, int $monthsAgo): Article
    {
        $author = User::factory()->create();

        return Article::create([
            'user_id' => $author->id,
            'title' => 'Articolo '.$slug,
            'slug' => $slug,
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => 'published',
            'published_at' => now()->subMonths($monthsAgo),
        ]);
    }

    public function test_visiting_the_queue_syncs_new_candidates_and_lists_them(): void
    {
        $article = $this->publishArticle('vecchio', 30);

        $response = $this->actingAs($this->editor())->get(route('admin.editorial-maintenance-queue'));

        $response->assertOk();
        $response->assertSee($article->title);
        $this->assertSame(1, ArticleMaintenanceTask::count());
    }

    public function test_a_resolved_task_does_not_appear_in_the_queue(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        ArticleMaintenanceTask::create([
            'article_id' => $article->id,
            'tier' => '24+',
            'status' => ArticleMaintenanceTask::STATUS_DISMISSED,
            'resolved_at' => now(),
        ]);

        $response = $this->actingAs($this->editor())->get(route('admin.editorial-maintenance-queue'));

        $response->assertOk();
        $response->assertDontSee($article->title);
    }

    public function test_an_unauthenticated_visitor_is_redirected_to_login(): void
    {
        $this->get(route('admin.editorial-maintenance-queue'))->assertRedirect(route('login'));
    }

    public function test_updating_assigns_owner_and_priority(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+']);
        $assignee = User::factory()->create(['role' => 'editor']);

        $response = $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_PENDING,
            'priority' => ArticleMaintenanceTask::PRIORITY_HIGH,
            'assigned_to' => $assignee->id,
            'note' => 'Verificare le stime più recenti.',
        ]);

        $response->assertRedirect(route('admin.editorial-maintenance-queue'));
        $fresh = $task->fresh();
        $this->assertSame(ArticleMaintenanceTask::PRIORITY_HIGH, $fresh->priority);
        $this->assertSame($assignee->id, $fresh->assigned_to);
        $this->assertSame('Verificare le stime più recenti.', $fresh->note);
        $this->assertNull($fresh->resolved_at);
    }

    public function test_marking_a_task_done_stamps_resolved_at(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+']);

        $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_DONE,
            'priority' => ArticleMaintenanceTask::PRIORITY_MEDIUM,
        ]);

        $fresh = $task->fresh();
        $this->assertSame(ArticleMaintenanceTask::STATUS_DONE, $fresh->status);
        $this->assertNotNull($fresh->resolved_at);
    }

    /**
     * Cantiere 90 (Codex #651, P2, verificato reale): una riga risolta
     * che conservasse il proprio queue_rank poteva collidere con un'altra
     * riga attiva se il rank veniva riassegnato mentre era nascosta dalla
     * coda unificata — corretto azzerando queue_rank ogni volta che lo
     * stato smette di essere "pending".
     */
    public function test_marking_a_task_done_clears_its_queue_rank(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'queue_rank' => 3]);

        $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_DONE,
            'priority' => ArticleMaintenanceTask::PRIORITY_MEDIUM,
        ]);

        $this->assertNull($task->fresh()->queue_rank);
    }

    public function test_updating_priority_without_a_status_change_preserves_the_queue_rank(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'queue_rank' => 2]);

        $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_PENDING,
            'priority' => ArticleMaintenanceTask::PRIORITY_HIGH,
        ]);

        $this->assertSame(2, $task->fresh()->queue_rank);
    }

    public function test_reopening_a_task_clears_resolved_at(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create([
            'article_id' => $article->id,
            'tier' => '24+',
            'status' => ArticleMaintenanceTask::STATUS_DONE,
            'resolved_at' => now(),
        ]);

        $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_PENDING,
            'priority' => ArticleMaintenanceTask::PRIORITY_MEDIUM,
        ]);

        $this->assertNull($task->fresh()->resolved_at);
    }

    public function test_an_invalid_priority_is_rejected(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+']);

        $response = $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_PENDING,
            'priority' => 'urgentissima',
        ]);

        $response->assertSessionHasErrors('priority');
        $this->assertSame(ArticleMaintenanceTask::PRIORITY_MEDIUM, $task->fresh()->priority);
    }

    public function test_marking_a_task_done_records_an_activity_log_entry(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+']);

        $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_DONE,
            'priority' => ArticleMaintenanceTask::PRIORITY_MEDIUM,
        ]);

        $log = ActivityLog::where('subject_type', 'article_maintenance_task')->where('subject_id', $task->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('Candidato manutenzione risolto', $log->action);
        $this->assertSame($article->title, $log->subject_title);
    }

    public function test_dismissing_a_task_records_an_activity_log_entry(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+']);

        $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_DISMISSED,
            'priority' => ArticleMaintenanceTask::PRIORITY_MEDIUM,
        ]);

        $log = ActivityLog::where('subject_type', 'article_maintenance_task')->where('subject_id', $task->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('Candidato manutenzione ignorato', $log->action);
    }

    public function test_reopening_a_task_records_an_activity_log_entry(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create([
            'article_id' => $article->id,
            'tier' => '24+',
            'status' => ArticleMaintenanceTask::STATUS_DONE,
            'resolved_at' => now(),
        ]);

        $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_PENDING,
            'priority' => ArticleMaintenanceTask::PRIORITY_MEDIUM,
        ]);

        $log = ActivityLog::where('subject_type', 'article_maintenance_task')->where('subject_id', $task->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('Candidato manutenzione riaperto', $log->action);
    }

    public function test_updating_priority_or_assignee_without_a_status_change_does_not_record_an_activity_log_entry(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+']);
        $assignee = User::factory()->create(['role' => 'editor']);

        $this->actingAs($this->editor())->patch(route('admin.editorial-maintenance-queue.update', $task), [
            'status' => ArticleMaintenanceTask::STATUS_PENDING,
            'priority' => ArticleMaintenanceTask::PRIORITY_HIGH,
            'assigned_to' => $assignee->id,
        ]);

        $this->assertSame(0, ActivityLog::where('subject_type', 'article_maintenance_task')->count());
    }
}
