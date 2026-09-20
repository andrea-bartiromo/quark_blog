<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\ArticleMaintenanceTask;
use App\Models\InternalIssueReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 90 (programma "100 cantieri Kairus"): "Coda priorità
 * modificabile dall'editor".
 */
class EditorialPriorityQueueControllerTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    private function article(string $slug): Article
    {
        return Article::withoutEvents(fn () => Article::create([
            'user_id' => $this->editor()->id,
            'title' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'body' => '<p>Corpo.</p>',
            'category' => 'priority-queue-controller-test',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]));
    }

    public function test_an_unauthenticated_visitor_is_redirected_to_login(): void
    {
        $this->get(route('admin.editorial-priority-queue'))->assertRedirect(route('login'));
    }

    public function test_the_index_lists_items_from_both_queues(): void
    {
        $article = $this->article('coda-priorita-controller-index');
        ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+']);
        InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Segnalazione controller test', 'status' => InternalIssueReport::STATUS_OPEN]);

        $response = $this->actingAs($this->editor())->get(route('admin.editorial-priority-queue'));

        $response->assertOk();
        $response->assertSee($article->title);
        $response->assertSee('Segnalazione controller test');
    }

    public function test_moving_an_item_up_persists_the_new_order(): void
    {
        $article = $this->article('coda-priorita-controller-move-up');
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'priority' => ArticleMaintenanceTask::PRIORITY_HIGH, 'created_at' => now()->subDays(2)]);
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Da anticipare via HTTP', 'status' => InternalIssueReport::STATUS_OPEN, 'priority' => InternalIssueReport::PRIORITY_LOW, 'created_at' => now()->subDay()]);

        $response = $this->actingAs($this->editor())->patch(route('admin.editorial-priority-queue.move-up', ['type' => 'inbox', 'id' => $report->id]));

        $response->assertRedirect(route('admin.editorial-priority-queue'));
        $this->assertSame(1, $report->fresh()->queue_rank);
        $this->assertSame(2, $task->fresh()->queue_rank);
    }

    public function test_moving_a_non_existent_item_returns_a_404(): void
    {
        $response = $this->actingAs($this->editor())->patch(route('admin.editorial-priority-queue.move-up', ['type' => 'inbox', 'id' => 999999]));

        $response->assertNotFound();
    }

    public function test_an_invalid_type_is_rejected(): void
    {
        $response = $this->actingAs($this->editor())->patch(route('admin.editorial-priority-queue.move-up', ['type' => 'not-a-real-type', 'id' => 1]));

        $response->assertSessionHasErrors('type');
    }
}
