<?php

namespace Tests\Feature\EditorialOperations;

use App\Models\Article;
use App\Models\ArticleMaintenanceTask;
use App\Models\InternalIssueReport;
use App\Models\User;
use App\Services\EditorialOperations\EditorialPriorityQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 90 (programma "100 cantieri Kairus"): "Coda priorità
 * modificabile dall'editor". La coda di manutenzione (Cantiere 77) e
 * l'inbox interna (Cantiere 88) hanno già ciascuna una priorità propria —
 * qui si prova solo l'unione delle due in un unico ordine e la sua
 * modifica esplicita, mai le regole di dominio di ciascuna coda
 * (già coperte da EditorialMaintenanceQueueControllerTest e
 * InternalIssueReportControllerTest).
 */
class EditorialPriorityQueueServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): EditorialPriorityQueueService
    {
        return app(EditorialPriorityQueueService::class);
    }

    private function article(string $slug): Article
    {
        return Article::withoutEvents(fn () => Article::create([
            'user_id' => User::factory()->create()->id,
            'title' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'body' => '<p>Corpo.</p>',
            'category' => 'priority-queue-test',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]));
    }

    public function test_the_queue_merges_pending_maintenance_tasks_and_open_inbox_reports(): void
    {
        $article = $this->article('coda-priorita-manutenzione');
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'priority' => ArticleMaintenanceTask::PRIORITY_MEDIUM]);
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Bug coda priorità', 'status' => InternalIssueReport::STATUS_OPEN, 'priority' => InternalIssueReport::PRIORITY_MEDIUM]);

        $queue = $this->service()->queue();

        $this->assertCount(2, $queue);
        $this->assertTrue($queue->contains(fn (array $row) => $row['type'] === 'maintenance' && $row['id'] === $task->id));
        $this->assertTrue($queue->contains(fn (array $row) => $row['type'] === 'inbox' && $row['id'] === $report->id));
    }

    public function test_resolved_maintenance_tasks_and_closed_inbox_reports_never_appear(): void
    {
        $article = $this->article('coda-priorita-risolta');
        ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'status' => ArticleMaintenanceTask::STATUS_DONE, 'resolved_at' => now()]);
        InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Chiuso', 'status' => InternalIssueReport::STATUS_RESOLVED, 'resolved_at' => now()]);

        $this->assertCount(0, $this->service()->queue());
    }

    public function test_without_any_explicit_rank_the_queue_orders_by_priority_then_age(): void
    {
        $article = $this->article('coda-priorita-naturale');
        $low = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'priority' => ArticleMaintenanceTask::PRIORITY_LOW, 'created_at' => now()->subDays(5)]);
        $high = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Urgente', 'status' => InternalIssueReport::STATUS_OPEN, 'priority' => InternalIssueReport::PRIORITY_HIGH, 'created_at' => now()->subDay()]);
        $mediumOlder = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Media più vecchia', 'status' => InternalIssueReport::STATUS_OPEN, 'priority' => InternalIssueReport::PRIORITY_MEDIUM, 'created_at' => now()->subDays(3)]);
        $mediumNewer = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Media più recente', 'status' => InternalIssueReport::STATUS_OPEN, 'priority' => InternalIssueReport::PRIORITY_MEDIUM, 'created_at' => now()->subHours(2)]);

        $queue = $this->service()->queue();

        $this->assertSame(
            [
                ['inbox', $high->id],
                ['inbox', $mediumOlder->id],
                ['inbox', $mediumNewer->id],
                ['maintenance', $low->id],
            ],
            $queue->map(fn (array $row) => [$row['type'], $row['id']])->all()
        );
    }

    public function test_moving_an_inbox_item_up_can_overtake_a_maintenance_item(): void
    {
        $article = $this->article('coda-priorita-scambio');
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'priority' => ArticleMaintenanceTask::PRIORITY_HIGH, 'created_at' => now()->subDays(2)]);
        $report = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Da anticipare', 'status' => InternalIssueReport::STATUS_OPEN, 'priority' => InternalIssueReport::PRIORITY_LOW, 'created_at' => now()->subDay()]);

        // Ordine naturale: task (alta) prima di report (bassa).
        $before = $this->service()->queue();
        $this->assertSame(['maintenance', 'inbox'], $before->pluck('type')->all());

        $this->service()->moveUp('inbox', $report->id);

        $after = $this->service()->queue();
        $this->assertSame(['inbox', 'maintenance'], $after->pluck('type')->all());
        $this->assertSame(1, $report->fresh()->queue_rank);
        $this->assertSame(2, $task->fresh()->queue_rank);
    }

    /**
     * Codex #651 (P2, verificato reale): la vecchia implementazione
     * materializzava un rank su TUTTE le righe prima di verificare che lo
     * spostamento fosse davvero possibile — un no-op documentato
     * trasformava silenziosamente un'intera coda "naturale" in una coda
     * interamente rankata, facendo sì che un futuro elemento ad alta
     * priorità (rank null) finisse sempre in fondo invece di seguire
     * l'ordine naturale. Qui si prova che un no-op non scrive nulla.
     */
    public function test_moving_the_top_item_up_is_a_silent_no_op(): void
    {
        $article = $this->article('coda-priorita-top-noop');
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'priority' => ArticleMaintenanceTask::PRIORITY_HIGH]);

        $this->service()->moveUp('maintenance', $task->id);

        $this->assertSame(['maintenance'], $this->service()->queue()->pluck('type')->all());
        $this->assertNull($task->fresh()->queue_rank);
    }

    public function test_moving_the_bottom_item_down_is_a_silent_no_op(): void
    {
        $article = $this->article('coda-priorita-bottom-noop');
        $task = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'priority' => ArticleMaintenanceTask::PRIORITY_LOW]);

        $this->service()->moveDown('maintenance', $task->id);

        $this->assertSame(['maintenance'], $this->service()->queue()->pluck('type')->all());
        $this->assertNull($task->fresh()->queue_rank);
    }

    public function test_moving_an_item_down_swaps_it_with_its_lower_neighbor(): void
    {
        $article = $this->article('coda-priorita-giu');
        $first = ArticleMaintenanceTask::create(['article_id' => $article->id, 'tier' => '24+', 'priority' => ArticleMaintenanceTask::PRIORITY_HIGH, 'created_at' => now()->subDays(2)]);
        $second = InternalIssueReport::create(['type' => InternalIssueReport::TYPE_TECHNICAL, 'title' => 'Secondo', 'status' => InternalIssueReport::STATUS_OPEN, 'priority' => InternalIssueReport::PRIORITY_MEDIUM, 'created_at' => now()->subDay()]);

        $this->service()->moveDown('maintenance', $first->id);

        $queue = $this->service()->queue();
        $this->assertSame([['inbox', $second->id], ['maintenance', $first->id]], $queue->map(fn (array $row) => [$row['type'], $row['id']])->all());
    }
}
