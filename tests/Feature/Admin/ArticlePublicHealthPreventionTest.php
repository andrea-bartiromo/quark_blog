<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticlePublicHealthPreventionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $title, string $status, string $body = '<p>Corpo di prova.</p>'): array
    {
        return ['title' => $title, 'category' => 'energia', 'status' => $status, 'body' => $body];
    }

    public function test_editor_is_warned_for_a_scheduled_link_only_when_the_target_is_not_ready(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $this->travelTo(now()->setDate(2026, 12, 29)->setTime(12, 0));
        Article::create([
            ...$this->payload('Destinazione', Article::STATUS_SCHEDULED),
            'slug' => 'destinazione', 'user_id' => $editor->id,
            'published_at' => Article::scheduledAtFromEditorialInput('2026-12-30', '12:00'),
        ]);

        $route = route('admin.articles.store');
        $this->actingAs($editor)->post($route, [
            ...$this->payload('Sorgente prima', Article::STATUS_SCHEDULED, '<p><a href="/articolo/destinazione">Leggi</a></p>'),
            'published_date' => '2026-12-30', 'published_time' => '10:00',
        ])->assertRedirect(route('admin.articles'))
            ->assertSessionHas('warning', fn ($value) => str_contains($value, 'Sorgente prima')
                && str_contains($value, 'Destinazione') && str_contains($value, '30/12/2026 10:00')
                && str_contains($value, '30/12/2026 12:00'));

        $this->post($route, [
            ...$this->payload('Sorgente dopo', Article::STATUS_SCHEDULED, '<p><a href="/articolo/destinazione">Leggi</a></p>'),
            'published_date' => '2026-12-30', 'published_time' => '13:00',
        ])->assertRedirect(route('admin.articles'))->assertSessionHas('warning', '');

        $this->post($route, $this->payload('Bozza', Article::STATUS_DRAFT, '<p><a href="/articolo/destinazione">Leggi</a></p>'))
            ->assertRedirect(route('admin.articles'))->assertSessionHas('warning', '');
    }

    public function test_rename_keeps_a_direct_redirect_publication_date_and_conflicting_attribution(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create(['role' => 'editor']);
        $media = Media::create([
            'user_id' => $editor->id, 'filename' => 'test.webp', 'disk_name' => 'test.webp',
            'mime_type' => 'image/webp', 'size' => 100,
            'credit' => 'Credito archivio', 'source' => 'Archivio', 'license' => 'CC BY 4.0',
        ]);
        $article = Article::create([
            ...$this->payload('Titolo vecchio', Article::STATUS_PUBLISHED),
            'slug' => 'titolo-vecchio', 'user_id' => $editor->id, 'published_at' => now()->subDays(3),
            'cover_image' => $media->disk_name, 'cover_credit' => 'Credito articolo',
        ]);
        $date = $article->published_at->toDateTimeString();

        $payload = $this->payload('Titolo nuovo', Article::STATUS_PUBLISHED);
        $url = route('admin.articles.update', $article);
        $this->actingAs($editor)->put($url, $payload)->assertRedirect(route('admin.articles'))->assertSessionDoesntHaveErrors();
        $this->put($url, $payload)->assertRedirect(route('admin.articles'))->assertSessionDoesntHaveErrors();

        $article->refresh();
        $this->assertSame('titolo-nuovo', $article->slug);
        $this->assertSame($date, $article->published_at->toDateTimeString());
        $this->assertSame(Article::STATUS_PUBLISHED, $article->status);
        $this->assertSame('Credito articolo', $article->cover_credit);
        $this->assertSame('Credito archivio', $media->fresh()->credit);
        $this->assertSame('Archivio', $article->cover_source);
        $this->assertSame('CC BY 4.0', $article->cover_license);
        $this->assertSame(1, ArticleSlugRedirect::where('old_slug', 'titolo-vecchio')->count());
        $this->get('/articolo/titolo-vecchio')->assertStatus(301)->assertRedirect(route('articolo', 'titolo-nuovo'));
        $this->get('/articolo/titolo-nuovo')->assertOk();
    }
}
