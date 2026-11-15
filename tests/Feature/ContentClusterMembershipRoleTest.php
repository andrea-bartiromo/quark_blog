<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ContentCluster;
use App\Models\User;
use App\Services\ArticlePathNavigation;
use App\Services\ContentClusterHealth;
use App\Services\ContentClusters\ContentClusterLifecycleReconciler;
use App\Services\ContentClusters\ContentClusterPublicSequence;
use App\Services\ContentClusters\ContentClusterShowPageData;
use App\Services\ContentClusters\PercorsoPrefixForecastService;
use App\Services\ContentClusters\PercorsoPublicationReadinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ContentClusterMembershipRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-10 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function paginationFixture(int $count = 8): array
    {
        $cluster = $this->cluster();
        $step = $this->article('Pagination guided step', Article::STATUS_PUBLISHED, now()->subDay(), 3);
        $cluster->articles()->attach($step->id, ['position' => 10, 'is_primary' => false]);

        $readings = collect();
        for ($index = 1; $index <= $count; $index++) {
            $article = $this->article('Pagination reading '.$index);
            $cluster->articles()->attach($article->id, [
                'position' => 100 + $index,
                'is_primary' => false,
                'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
            ]);
            $readings->push($article);
        }

        $hidden = $this->article('Pagination hidden scheduled article', Article::STATUS_SCHEDULED, now()->addDay());
        $cluster->articles()->attach($hidden->id, [
            'position' => 99,
            'is_primary' => false,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);

        return [$cluster, $step, $readings, $hidden];
    }

    public function test_further_reading_pagination_keeps_steps_and_metadata_unchanged(): void
    {
        [$cluster, $step, $readings, $hidden] = $this->paginationFixture();
        $url = route('percorsi.show', $cluster->slug);

        $first = $this->get($url)->assertOk();
        $first->assertViewHas('furtherReading', fn ($items) => $items->pluck('id')->all() === $readings->take(6)->pluck('id')->all());
        $first->assertViewHas('furtherReadingPagination', fn ($pager) => $pager->total() === 8 && $pager->lastPage() === 2);
        $first->assertSee('approfondimenti=2#further-reading-title', false);

        $second = $this->get($url.'?approfondimenti=2')->assertOk();
        $second->assertViewHas('furtherReading', fn ($items) => $items->pluck('id')->all() === $readings->slice(6)->pluck('id')->all());
        $second->assertSee('approfondimenti=1#further-reading-title', false);

        foreach ([$first, $second] as $response) {
            $response->assertViewHas('articles', fn ($items) => $items->pluck('id')->all() === [$step->id]);
            $response->assertViewHas('canonical', $url);
            $response->assertViewHas('structuredData', fn ($data) => $data['mainEntity']['numberOfItems'] === 1);
            $response->assertSee('3 min di lettura');
            $response->assertDontSee($hidden->title);
            $response->assertDontSee($hidden->slug);
        }
    }

    public function test_further_reading_pagination_normalizes_invalid_and_excessive_pages(): void
    {
        [$cluster, $step, $readings] = $this->paginationFixture();
        $url = route('percorsi.show', $cluster->slug);

        foreach (['0', '-2', 'invalid'] as $page) {
            $this->get($url.'?approfondimenti='.$page)
                ->assertOk()
                ->assertViewHas('furtherReadingPagination', fn ($pager) => $pager->currentPage() === 1);
        }

        $this->get($url.'?approfondimenti=999')
            ->assertOk()
            ->assertViewHas('furtherReadingPagination', fn ($pager) => $pager->currentPage() === 2)
            ->assertViewHas('furtherReading', fn ($items) => $items->count() === 2);
    }

    public function test_further_reading_pagination_controls_are_absent_with_six_items(): void
    {
        [$cluster] = $this->paginationFixture(6);

        $this->get(route('percorsi.show', $cluster->slug))
            ->assertOk()
            ->assertViewHas('furtherReading', fn ($items) => $items->count() === 6)
            ->assertDontSee('aria-label="Paginazione approfondimenti"', false);
    }

    public function test_legacy_memberships_default_to_guided_steps(): void
    {
        $cluster = $this->cluster();
        $article = $this->article('Legacy step');

        $cluster->articles()->attach($article->id, ['position' => 10, 'is_primary' => false]);

        $this->assertDatabaseHas('article_content_cluster', [
            'article_id' => $article->id,
            'content_cluster_id' => $cluster->id,
            'role' => ContentCluster::MEMBERSHIP_ROLE_STEP,
        ]);
    }

    public function test_a_future_further_reading_does_not_block_published_steps_or_leak_publicly(): void
    {
        $cluster = $this->cluster();
        $step = $this->article('Published step');
        $futureFurtherReading = $this->article('Future further reading', Article::STATUS_SCHEDULED, now()->addDay());

        $cluster->articles()->attach($step->id, ['position' => 10, 'is_primary' => false]);
        $cluster->articles()->attach($futureFurtherReading->id, [
            'position' => 20,
            'is_primary' => false,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);

        $sequence = app(ContentClusterPublicSequence::class)->resolve($cluster);

        $this->assertSame([$step->id], $sequence['articles']->pluck('id')->all());
        $this->assertFalse($sequence['has_hidden_remainder']);
        $this->assertTrue($sequence['further_reading']->isEmpty());
    }

    public function test_a_future_step_still_blocks_later_steps(): void
    {
        $cluster = $this->cluster();
        $first = $this->article('First published step');
        $future = $this->article('Future step', Article::STATUS_SCHEDULED, now()->addDay());
        $later = $this->article('Published but beyond future step');

        $cluster->articles()->attach($first->id, ['position' => 10, 'is_primary' => false]);
        $cluster->articles()->attach($future->id, ['position' => 20, 'is_primary' => false]);
        $cluster->articles()->attach($later->id, ['position' => 30, 'is_primary' => false]);

        $sequence = app(ContentClusterPublicSequence::class)->resolve($cluster);

        $this->assertSame([$first->id], $sequence['articles']->pluck('id')->all());
        $this->assertTrue($sequence['has_hidden_remainder']);
    }

    public function test_public_further_reading_is_separate_from_structured_step_list_and_reading_time(): void
    {
        $cluster = $this->cluster();
        $step = $this->article('Guided step', Article::STATUS_PUBLISHED, now()->subDay(), 3);
        $furtherReading = $this->article('Public further reading', Article::STATUS_PUBLISHED, now()->subHours(2), 9);

        $cluster->articles()->attach($step->id, ['position' => 10, 'is_primary' => false]);
        $cluster->articles()->attach($furtherReading->id, [
            'position' => 20,
            'is_primary' => false,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
            'transition_text' => 'Ignored transition.',
        ]);

        $data = app(ContentClusterShowPageData::class)->build($cluster);

        $this->assertSame([$step->id], $data['articles']->pluck('id')->all());
        $this->assertSame([$furtherReading->id], $data['furtherReading']->pluck('id')->all());
        $this->assertSame(1, $data['structuredData']['mainEntity']['numberOfItems']);
        $this->assertSame($step->title, $data['structuredData']['mainEntity']['itemListElement'][0]['name']);

        $html = view('content-clusters.show', $data + ['errors' => new ViewErrorBag])->render();
        $this->assertStringContainsString('Per approfondire', $html);
        $this->assertStringNotContainsString('Tappa 2', $html);
        $this->assertStringContainsString('3 min di lettura', $html);
        $this->assertStringNotContainsString('12 min di lettura', $html);
        $this->assertStringContainsString($furtherReading->title, $html);
    }

    public function test_a_path_with_only_scheduled_further_reading_exposes_no_article_data(): void
    {
        $cluster = $this->cluster();
        $scheduledFurtherReading = $this->article('Not yet public further reading', Article::STATUS_SCHEDULED, now()->addDay());

        $cluster->articles()->attach($scheduledFurtherReading->id, [
            'position' => 10,
            'is_primary' => false,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);

        $data = app(ContentClusterShowPageData::class)->build($cluster);

        $this->assertTrue($data['articles']->isEmpty());
        $this->assertTrue($data['furtherReading']->isEmpty());

        $html = view('content-clusters.show', $data + ['errors' => new ViewErrorBag])->render();
        $this->assertStringNotContainsString($scheduledFurtherReading->title, $html);
        $this->assertStringNotContainsString($scheduledFurtherReading->slug, $html);
    }

    public function test_navigation_skips_further_reading_and_finds_another_eligible_step_path(): void
    {
        $article = $this->article('Article with distinct roles');
        $furtherCluster = $this->cluster('Further cluster');
        $stepCluster = $this->cluster('Step cluster');

        $furtherCluster->articles()->attach($article->id, [
            'position' => 10,
            'is_primary' => true,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);
        $stepCluster->articles()->attach($article->id, [
            'position' => 10,
            'is_primary' => false,
            'role' => ContentCluster::MEMBERSHIP_ROLE_STEP,
        ]);

        $navigation = app(ArticlePathNavigation::class)->forArticle($article);

        $this->assertNotNull($navigation);
        $this->assertSame($stepCluster->id, $navigation['cluster']->id);
        $this->assertSame(1, $navigation['current_index']);
        $this->assertSame(1, $navigation['total']);
    }

    public function test_further_reading_does_not_count_as_guided_coverage_or_a_forecast_step(): void
    {
        $cluster = $this->cluster();
        $step = $this->article('Guided coverage step');
        $futureFurtherReading = $this->article('Future optional reading', Article::STATUS_SCHEDULED, now()->addDay());

        $cluster->articles()->attach($step->id, ['position' => 10, 'is_primary' => false]);
        $cluster->articles()->attach($futureFurtherReading->id, [
            'position' => 20,
            'is_primary' => true,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
            'transition_text' => 'Never used as a transition.',
        ]);

        $health = app(ContentClusterHealth::class)->evaluate($cluster->fresh()->load('articles'));

        $this->assertSame(1, $health['article_count_total']);
        $this->assertSame(2, $health['associated_article_count']);
        $this->assertContains('PRIMARY_GAPS', $health['findings']);
        $this->assertSame(1, app(ContentClusterHealth::class)->orphanCounts()['scheduled_uncovered']);

        $readiness = app(PercorsoPublicationReadinessService::class)->evaluate($cluster->fresh()->load('articles'));
        $this->assertFalse(collect($readiness['findings'])->contains('code', 'TRANSITION_TEXT_GAPS'));

        $forecast = app(PercorsoPrefixForecastService::class)->forecast($cluster->fresh()->load('articles'));
        $this->assertSame(1, $forecast['current_prefix_length']);
        $this->assertSame([], $forecast['forecast_steps']);
        $this->assertNull($forecast['blocked_by']);
    }

    public function test_further_reading_is_independent_from_primary_and_lifecycle_completion(): void
    {
        $cluster = $this->cluster();
        $step = $this->article('Complete step');
        $futureFurtherReading = $this->article('Planned additional reading', Article::STATUS_SCHEDULED, now()->addDay());

        $cluster->articles()->attach($step->id, ['position' => 10, 'is_primary' => false]);
        $cluster->articles()->attach($futureFurtherReading->id, [
            'position' => 20,
            'is_primary' => true,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);

        $result = app(ContentClusterLifecycleReconciler::class)->reconcile($cluster);

        $this->assertTrue($result->changed);
        $this->assertSame(ContentCluster::LIFECYCLE_COMPLETE, $cluster->fresh()->lifecycle_status);
        $this->assertDatabaseHas('article_content_cluster', [
            'article_id' => $futureFurtherReading->id,
            'content_cluster_id' => $cluster->id,
            'is_primary' => true,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);
    }

    public function test_an_overdue_scheduled_step_stays_hidden_until_it_is_published(): void
    {
        $cluster = $this->cluster();
        $first = $this->article('First public step');
        $overdueScheduled = $this->article('Overdue scheduled step', Article::STATUS_SCHEDULED, now()->subMinute());

        $cluster->articles()->attach($first->id, ['position' => 10, 'is_primary' => false]);
        $cluster->articles()->attach($overdueScheduled->id, ['position' => 20, 'is_primary' => false]);

        $sequence = app(ContentClusterPublicSequence::class)->resolve($cluster);
        $reconciliation = app(ContentClusterLifecycleReconciler::class)->reconcile($cluster);

        $this->assertSame([$first->id], $sequence['articles']->pluck('id')->all());
        $this->assertTrue($sequence['has_hidden_remainder']);
        $this->assertFalse($reconciliation->changed);
        $this->assertSame('hidden_remainder', $reconciliation->reason);
        $this->assertSame(ContentCluster::LIFECYCLE_UPDATING, $cluster->fresh()->lifecycle_status);
    }

    public function test_an_unassociated_future_step_cannot_keep_an_updating_path_open(): void
    {
        $cluster = $this->cluster();
        $configured = $this->article('Configured public step');
        $plannedButUnassociated = $this->article('Planned central step', Article::STATUS_SCHEDULED, now()->addMonth());

        $cluster->articles()->attach($configured->id, ['position' => 10, 'is_primary' => false]);

        $reconciliation = app(ContentClusterLifecycleReconciler::class)->reconcile($cluster);

        $this->assertNotNull($plannedButUnassociated);
        $this->assertTrue($reconciliation->changed);
        $this->assertSame('continuous_public_prefix_covers_all_steps', $reconciliation->reason);
        $this->assertSame(ContentCluster::LIFECYCLE_COMPLETE, $cluster->fresh()->lifecycle_status);
    }

    private function cluster(?string $name = null): ContentCluster
    {
        return ContentCluster::factory()->create([
            'name' => $name ?? 'Percorso test',
            'slug' => str($name ?? 'Percorso test')->slug(),
            'is_active' => true,
            'lifecycle_status' => ContentCluster::LIFECYCLE_UPDATING,
        ]);
    }

    private function article(
        string $title,
        string $status = Article::STATUS_PUBLISHED,
        mixed $publishedAt = null,
        int $readMinutes = 4,
    ): Article {
        $user = User::factory()->create();

        return Article::create([
            'user_id' => $user->id,
            'title' => $title,
            'slug' => str($title)->slug().'-'.str()->random(6),
            'body' => 'Corpo del test.',
            'excerpt' => 'Estratto del test.',
            'category' => 'fisica',
            'status' => $status,
            'read_minutes' => $readMinutes,
            'published_at' => $publishedAt ?? now()->subDay(),
        ]);
    }
}
