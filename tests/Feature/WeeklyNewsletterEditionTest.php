<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleView;
use App\Models\User;
use App\Services\WeeklyNewsletterEdition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class WeeklyNewsletterEditionTest extends TestCase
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

    public function test_weekly_views_rank_old_articles_ahead_of_newer_or_lifetime_popular_articles(): void
    {
        $old = $this->article('Letto questa settimana', 1, now()->subMonth());
        $popular = $this->article('Popolare storico', 9000, now()->subDays(2));
        $new = $this->article('Appena pubblicato', 0, now()->subHour());
        $this->views($old, 3, now()->subDay());
        $this->views($popular, 1, now()->subDay());

        $edition = app(WeeklyNewsletterEdition::class)->build();
        $this->assertSame([$old->id, $popular->id, $new->id], array_column($edition['articles'], 'id'));
        $this->assertSame(['weekly_views', 'weekly_views', 'lifetime_fallback'], array_column($edition['articles'], 'selection_reason'));
    }

    public function test_fallback_uses_lifetime_views_not_the_scope_publication_order(): void
    {
        $older = $this->article('Storico', 1000, now()->subMonth());
        $newer = $this->article('Recente', 1, now()->subHour());

        $edition = app(WeeklyNewsletterEdition::class)->build();

        $this->assertSame([$older->id, $newer->id], array_column($edition['articles'], 'id'));
    }

    public function test_only_views_in_the_past_seven_days_count_and_ties_are_deterministic(): void
    {
        $first = $this->article('Primo', 0, now()->subMonth());
        $second = $this->article('Secondo', 0, now()->subMonth());
        $this->views($first, 1, now()->subDay());
        $this->views($second, 1, now()->subDay());
        $this->views($first, 5, now()->subDays(8));
        $this->views($first, 5, now()->addDay());

        $edition = app(WeeklyNewsletterEdition::class)->build();

        $this->assertSame([$second->id, $first->id], array_column($edition['articles'], 'id'));
    }

    public function test_recent_slots_do_not_duplicate_top_articles_or_expose_nonpublic_content(): void
    {
        $public = [];
        for ($index = 0; $index < 6; $index++) {
            $public[] = $this->article('Pubblico '.$index, $index, now()->subDays(10 - $index));
        }
        $draft = $this->article('Bozza', 99999, now()->subDay());
        $draft->updateQuietly(['status' => 'draft']);
        $future = $this->article('Futuro', 99999, now()->addDay());
        $this->views($draft, 10, now());
        $this->views($future, 10, now());

        $edition = app(WeeklyNewsletterEdition::class)->build();
        $ids = array_column($edition['articles'], 'id');

        $this->assertCount(5, $ids);
        $this->assertCount(5, array_unique($ids));
        $this->assertNotContains($draft->id, $ids);
        $this->assertNotContains($future->id, $ids);
        $this->assertSame(['latest', 'latest'], array_slice(array_column($edition['articles'], 'selection_reason'), 3));
    }

    public function test_fingerprint_changes_when_approved_presentation_changes(): void
    {
        $article = $this->article('Titolo', 1, now()->subDay());
        $service = app(WeeklyNewsletterEdition::class);
        $before = $service->build();
        $this->assertSame($service->fingerprint($before), $service->fingerprint($service->build()));
        $article->updateQuietly(['excerpt' => 'Estratto aggiornato']);

        $this->assertNotSame($service->fingerprint($before), $service->fingerprint($service->build()));
    }

    public function test_empty_or_malformed_editions_are_rejected(): void
    {
        $service = app(WeeklyNewsletterEdition::class);
        $this->assertFalse($service->isValid(null));
        $this->assertFalse($service->isValid($service->build()));
        $this->article('Titolo', 1, now()->subDay());
        $edition = $service->build();
        $this->assertTrue($service->isValid($edition));
        $edition['articles'][0]['id'] = '1';
        $this->assertFalse($service->isValid($edition));
    }

    private function article(string $title, int $views, $publishedAt): Article
    {
        return Article::withoutEvents(fn () => Article::create([
            'user_id' => User::factory()->create()->id,
            'title' => $title,
            'slug' => 'edizione-'.Str::random(12),
            'body' => 'Corpo.',
            'excerpt' => 'Sommario.',
            'category' => 'fisica',
            'views' => $views,
            'status' => 'published',
            'published_at' => $publishedAt,
        ]));
    }

    private function views(Article $article, int $count, $viewedAt): void
    {
        for ($index = 0; $index < $count; $index++) {
            ArticleView::create(['article_id' => $article->id, 'viewed_at' => $viewedAt]);
        }
    }
}
