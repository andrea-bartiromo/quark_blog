<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_still_redirected_to_login(): void
    {
        $this->get(route('admin.stats'))
            ->assertRedirect(route('login'));
    }

    public function test_author_is_still_redirected_to_the_editorial_dashboard(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($author)
            ->get(route('admin.stats'))
            ->assertRedirect(route('redazione.dashboard'));
    }

    public function test_editor_can_view_expected_statistics_when_approved_comments_exist(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo con statistiche',
            'slug' => 'articolo-con-statistiche',
            'excerpt' => 'Sommario',
            'body' => 'Corpo articolo.',
            'category' => 'energia',
            'status' => 'published',
            'views' => 1234,
            'read_minutes' => 5,
            'published_at' => now(),
        ]);

        Comment::create([
            'article_id' => $article->id,
            'name' => 'Lettore Uno',
            'email' => 'lettore1@example.com',
            'body' => 'Primo commento.',
            'status' => 'approved',
        ]);
        Comment::create([
            'article_id' => $article->id,
            'name' => 'Lettore Due',
            'email' => 'lettore2@example.com',
            'body' => 'Secondo commento.',
            'status' => 'approved',
        ]);
        Comment::create([
            'article_id' => $article->id,
            'name' => 'Lettore Tre',
            'email' => 'lettore3@example.com',
            'body' => 'Commento in moderazione.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($editor)->get(route('admin.stats'));

        $response->assertOk();
        $response->assertSeeTextInOrder([
            'Views totali',
            '1.234',
            'Articoli',
            '1',
            'Commenti',
            '2',
            'Top article',
            '1.234',
        ]);
        $response->assertSeeText('Articolo con statistiche');
        $response->assertSee(route('admin.articles.edit', $article), false);
    }

    public function test_lifetime_kpis_include_published_articles_and_approved_comments_outside_limited_rankings(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        foreach (range(1, 15) as $index) {
            Article::create([
                'user_id' => $editor->id,
                'title' => 'Articolo classifica '.$index,
                'slug' => 'articolo-classifica-'.$index,
                'excerpt' => 'Sommario',
                'body' => 'Corpo articolo.',
                'category' => 'energia',
                'status' => Article::STATUS_PUBLISHED,
                'views' => $index * 100,
                'read_minutes' => 5,
                'published_at' => now()->subMinutes(16 - $index),
            ]);
        }

        $outsideRanking = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo fuori classifica',
            'slug' => 'articolo-fuori-classifica',
            'excerpt' => 'Sommario',
            'body' => 'Corpo articolo.',
            'category' => 'energia',
            'status' => Article::STATUS_PUBLISHED,
            'views' => 42,
            'read_minutes' => 5,
            'published_at' => now()->subMinute(),
        ]);

        Comment::create([
            'article_id' => $outsideRanking->id,
            'name' => 'Lettore fuori classifica',
            'email' => 'lettore-fuori@example.com',
            'body' => 'Commento approvato.',
            'status' => 'approved',
        ]);

        $this->actingAs($editor)
            ->get(route('admin.stats'))
            ->assertOk()
            ->assertSeeTextInOrder([
                'Views totali',
                '12.042',
                'Articoli',
                '16',
                'Commenti',
                '1',
                'Top article',
                '1.500',
                'Articolo classifica 15',
            ]);
    }

    public function test_top_article_uses_views_not_the_scope_default_recent_order(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo storico con più views',
            'slug' => 'articolo-storico-piu-views',
            'excerpt' => 'Sommario',
            'body' => 'Corpo articolo.',
            'category' => 'energia',
            'status' => Article::STATUS_PUBLISHED,
            'views' => 199,
            'read_minutes' => 5,
            'published_at' => now()->subDays(2),
        ]);

        Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo recente con poche views',
            'slug' => 'articolo-recente-poche-views',
            'excerpt' => 'Sommario',
            'body' => 'Corpo articolo.',
            'category' => 'energia',
            'status' => Article::STATUS_PUBLISHED,
            'views' => 2,
            'read_minutes' => 5,
            'published_at' => now()->subMinute(),
        ]);

        $this->actingAs($editor)
            ->get(route('admin.stats'))
            ->assertOk()
            ->assertSeeTextInOrder([
                'Top article',
                '199',
                'Articolo storico con più views',
            ])
            ->assertDontSeeTextInOrder([
                'Top article',
                '2',
                'Articolo recente con poche views',
            ]);
    }
}
