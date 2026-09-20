<?php

namespace Tests\Unit;

use App\Models\Article;
use App\Models\ArticleMaintenanceTask;
use App\Models\User;
use App\Services\EditorialMaintenanceQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 77 (programma "100 cantieri Kairus"): EditorialMaintenanceQueueService
 * è solo il ponte tra EvergreenSeasonalAuditService (Cantiere 76, già
 * coperto in dettaglio) e la coda persistita — questi test verificano
 * solo la sincronizzazione idempotente, mai la logica di calcolo delle
 * fasce.
 */
class EditorialMaintenanceQueueServiceTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_creates_a_task_for_each_new_candidate(): void
    {
        $article = $this->publishArticle('vecchio', 30);

        $created = app(EditorialMaintenanceQueueService::class)->syncNewCandidates();

        $this->assertSame(1, $created);
        $this->assertSame(1, ArticleMaintenanceTask::count());
        $task = ArticleMaintenanceTask::first();
        $this->assertSame($article->id, $task->article_id);
        $this->assertSame('24+', $task->tier);
        $this->assertSame(ArticleMaintenanceTask::STATUS_PENDING, $task->status);
    }

    public function test_running_the_sync_twice_does_not_duplicate_tasks(): void
    {
        $this->publishArticle('vecchio', 30);
        $service = app(EditorialMaintenanceQueueService::class);

        $service->syncNewCandidates();
        $secondRun = $service->syncNewCandidates();

        $this->assertSame(0, $secondRun);
        $this->assertSame(1, ArticleMaintenanceTask::count());
    }

    public function test_a_resolved_task_is_never_recreated_by_a_later_sync(): void
    {
        $article = $this->publishArticle('vecchio', 30);
        ArticleMaintenanceTask::create([
            'article_id' => $article->id,
            'tier' => '24+',
            'status' => ArticleMaintenanceTask::STATUS_DONE,
            'resolved_at' => now(),
        ]);

        $created = app(EditorialMaintenanceQueueService::class)->syncNewCandidates();

        $this->assertSame(0, $created);
        $this->assertSame(1, ArticleMaintenanceTask::count());
        $this->assertSame(ArticleMaintenanceTask::STATUS_DONE, ArticleMaintenanceTask::first()->status);
    }

    public function test_an_article_not_yet_a_candidate_gets_no_task(): void
    {
        $this->publishArticle('recente', 2);

        $created = app(EditorialMaintenanceQueueService::class)->syncNewCandidates();

        $this->assertSame(0, $created);
        $this->assertSame(0, ArticleMaintenanceTask::count());
    }
}
