<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\ArticleMaintenanceTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 77 (programma "100 cantieri Kairus"): coda con owner/priorità
 * sui candidati del Cantiere 76.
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
}
