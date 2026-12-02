<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\ContentCluster;
use App\Models\User;
use App\Services\Discovery\ArticleDiscoveryAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleDiscoveryAuditServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_articles_are_audited_and_generic_archive_is_a_real_path(): void
    {
        $published = $this->article('discovery-published', Article::STATUS_PUBLISHED);
        $this->article('discovery-draft', Article::STATUS_DRAFT);
        $this->article('discovery-scheduled', Article::STATUS_SCHEDULED);

        $rows = app(ArticleDiscoveryAuditService::class)->audit();
        $row = $rows->first();

        $this->assertSame([$published->id], $rows->pluck('article_id')->all());
        $this->assertSame(1, $row['archive_page_number']);
        $this->assertNotSame('ZERO_PATHS', $row['discovery_class']);
        $this->assertContains('NO_CATEGORY_PATH', $row['risks']);
        $this->assertContains('WEAK_DISCOVERY', $row['risks']);
        $this->assertSame([], $row['category_page_numbers']);
    }

    public function test_only_a_real_navigable_category_is_counted_as_category_path(): void
    {
        $category = Category::create(['name' => 'Discovery Category Test', 'slug' => 'discovery-category-test']);
        $article = $this->article('discovery-category-article', Article::STATUS_PUBLISHED, '<p>Body</p>', $category->slug);

        $row = app(ArticleDiscoveryAuditService::class)->audit()->firstWhere('article_id', $article->id);

        $this->assertSame(1, $row['category_page_numbers'][$category->slug]);
        $this->assertNotContains('NO_CATEGORY_PATH', $row['risks']);
    }

    /**
     * Codex review (PR #543): il fallback a config('laboratorio.categories')
     * copriva SOLO gli slug senza alcuna riga DB — 'energia' esiste anche
     * in config come default legacy, ma la sua riga DB (creata dalla
     * migration one-time) esiste proprio perché è stata resa bozza qui.
     * Un merge incondizionato del fallback l'avrebbe fatta ricomparire
     * come "navigabile", mascherando NO_CATEGORY_PATH per un articolo la
     * cui pagina categoria risponde in realtà 404.
     */
    public function test_a_config_legacy_category_hidden_in_db_is_not_counted_as_a_category_path(): void
    {
        Category::where('slug', 'energia')->first()->update(['status' => Category::STATUS_DRAFT]);
        $article = $this->article('discovery-hidden-legacy-category', Article::STATUS_PUBLISHED, '<p>Body</p>', 'energia');

        $row = app(ArticleDiscoveryAuditService::class)->audit()->firstWhere('article_id', $article->id);

        $this->assertSame([], $row['category_page_numbers']);
        $this->assertContains('NO_CATEGORY_PATH', $row['risks']);
    }

    public function test_public_percorso_prefix_and_real_body_incoming_link_are_counted_separately(): void
    {
        $target = $this->article('discovery-target', Article::STATUS_PUBLISHED);
        $this->article('discovery-source', Article::STATUS_PUBLISHED, '<p><a href="/articolo/discovery-target">Target</a></p>');
        $cluster = ContentCluster::create(['name' => 'Discovery Path Test', 'slug' => 'discovery-path-test', 'is_active' => true]);
        $cluster->articles()->attach($target->id, ['position' => 10, 'is_primary' => true]);

        $row = app(ArticleDiscoveryAuditService::class)->audit()->firstWhere('article_id', $target->id);

        $this->assertSame(1, $row['body_incoming_count']);
        $this->assertSame(1, $row['active_path_count']);
        $this->assertSame('MULTIPLE_PATHS', $row['discovery_class']);
        $this->assertContains('recommendations', $row['not_measured']);
        $this->assertNotContains('NO_BODY_INCOMING_LINKS', $row['risks']);
        $this->assertNotContains('WEAK_DISCOVERY', $row['risks']);
    }

    public function test_non_public_source_body_does_not_count_as_real_incoming_path(): void
    {
        $target = $this->article('discovery-public-target', Article::STATUS_PUBLISHED);
        $this->article('discovery-draft-source', Article::STATUS_DRAFT, '<p><a href="/articolo/discovery-public-target">Target</a></p>');
        $this->article('discovery-scheduled-source', Article::STATUS_SCHEDULED, '<p><a href="/articolo/discovery-public-target">Target</a></p>');

        $row = app(ArticleDiscoveryAuditService::class)->audit()->firstWhere('article_id', $target->id);

        $this->assertSame(0, $row['body_incoming_count']);
        $this->assertContains('NO_BODY_INCOMING_LINKS', $row['risks']);
    }

    public function test_public_further_readings_count_even_after_a_guided_sequence_gap(): void
    {
        $first = $this->article('discovery-first-step', Article::STATUS_PUBLISHED);
        $gap = $this->article('discovery-future-step', Article::STATUS_SCHEDULED);
        $hidden = $this->article('discovery-step-after-gap', Article::STATUS_PUBLISHED);
        $extra = $this->article('discovery-public-extra', Article::STATUS_PUBLISHED);
        $futureExtra = $this->article('discovery-future-extra', Article::STATUS_SCHEDULED);

        $cluster = ContentCluster::create([
            'name' => 'Discovery Complete Path',
            'slug' => 'discovery-complete-path',
            'is_active' => true,
            'lifecycle_status' => 'complete',
            'completion_mode' => 'editorial',
        ]);

        foreach ([$first, $gap, $hidden] as $position => $article) {
            $cluster->articles()->attach($article->id, [
                'position' => ($position + 1) * 10,
                'role' => 'step',
            ]);
        }

        foreach ([$extra, $futureExtra] as $position => $article) {
            $cluster->articles()->attach($article->id, [
                'position' => 100 + $position * 10,
                'role' => 'further_reading',
            ]);
        }

        $rows = app(ArticleDiscoveryAuditService::class)->audit()->keyBy('article_id');

        foreach ([$first, $extra] as $article) {
            $this->assertSame(1, $rows[$article->id]['active_path_count']);
            $this->assertNotContains('NO_ACTIVE_PATH', $rows[$article->id]['risks']);
        }

        $this->assertSame(0, $rows[$hidden->id]['active_path_count']);
        $this->assertContains('NO_ACTIVE_PATH', $rows[$hidden->id]['risks']);
        $this->assertFalse($rows->has($gap->id));
        $this->assertFalse($rows->has($futureExtra->id));
    }

    public function test_inactive_and_future_paths_do_not_count_for_steps_or_further_readings(): void
    {
        $step = $this->article('discovery-unreachable-step', Article::STATUS_PUBLISHED);
        $extra = $this->article('discovery-unreachable-extra', Article::STATUS_PUBLISHED);

        foreach ([
            ['slug' => 'discovery-inactive-path', 'is_active' => false, 'publish_at' => null],
            ['slug' => 'discovery-future-path', 'is_active' => true, 'publish_at' => now()->addDay()],
        ] as $attributes) {
            $cluster = ContentCluster::create(array_merge([
                'name' => $attributes['slug'],
            ], $attributes));

            $cluster->articles()->attach($step->id, [
                'position' => 10,
                'role' => 'step',
            ]);
            $cluster->articles()->attach($extra->id, [
                'position' => 100,
                'role' => 'further_reading',
            ]);
        }

        $rows = app(ArticleDiscoveryAuditService::class)->audit()->keyBy('article_id');

        foreach ([$step, $extra] as $article) {
            $this->assertSame(0, $rows[$article->id]['active_path_count']);
            $this->assertContains('NO_ACTIVE_PATH', $rows[$article->id]['risks']);
        }
    }

    private function article(string $slug, string $status, string $body = '<p>Body</p>', string $category = 'discovery-test'): Article
    {
        return Article::withoutEvents(fn () => Article::create([
            'user_id' => User::factory()->create()->id,
            'title' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'excerpt' => 'Excerpt',
            'body' => $body,
            'category' => $category,
            'status' => $status,
            'published_at' => match ($status) {
                Article::STATUS_PUBLISHED => now()->subMinute(),
                Article::STATUS_SCHEDULED => now()->addDay(),
                default => null,
            },
            'read_minutes' => 1,
        ]));
    }
}
