<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ArticleSlugRedirect;
use App\Models\NotFoundHit;
use App\Models\PublicLinkRepair;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLinkRepairTest extends TestCase
{
    use RefreshDatabase;

    private function article(User $owner, string $slug, string $body = '<p>Articolo di prova.</p>'): Article
    {
        return Article::create([
            'user_id' => $owner->id, 'title' => $slug, 'slug' => $slug,
            'category' => 'fisica', 'body' => $body,
            'status' => Article::STATUS_PUBLISHED, 'published_at' => now()->subDay(),
        ]);
    }

    private function document(Article $target, string $slug): void
    {
        ArticleRevision::create([
            'article_id' => $target->id, 'slug' => $slug, 'title' => $target->title,
            'body' => $target->body, 'category' => $target->category, 'status' => $target->status,
            'published_at' => $target->published_at, 'created_at' => now(),
        ]);
    }

    private function hit(string $path, ?string $referrer = null): NotFoundHit
    {
        return NotFoundHit::create([
            'path_hash' => hash('sha256', $path), 'path' => $path, 'hits' => 3,
            'last_referer' => $referrer, 'first_seen_at' => now()->subDay(), 'last_seen_at' => now(),
        ]);
    }

    public function test_editor_previews_repairs_rechecks_stale_rows_and_can_repeat_the_same_batch(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create(['role' => 'editor']);
        $target = $this->article($editor, 'nuovo');
        $source = $this->article($editor, 'sorgente', '<p><a href="/articolo/vecchio-link">Risorsa</a></p>');
        $fresh = $this->hit('/articolo/vecchio-link', route('articolo', $source->slug));
        $this->document($target, 'vecchio-link');
        $this->document($target, 'vecchio-segnalibro');
        $this->document($target, 'vecchio-cambiato');
        $this->hit('/articolo/vecchio-segnalibro');
        $this->hit('/articolo/vecchio-cambiato');
        $this->hit('/articolo/nuovo-forse');
        $this->hit('/.env');
        $this->hit('/articolo/nuovo');
        $sourceDate = $source->published_at->toDateTimeString();

        $this->actingAs($editor)->get(route('admin.public-health'))
            ->assertOk()
            ->assertSee('Risolvi problema')
            ->assertSee('Collegamento presente nell’HTML pubblico')
            ->assertDontSee('/.env');

        $this->get(route('admin.public-health.not-found'))->assertOk()
            ->assertSee('Richiesta tecnica')->assertSee('Rientrato')->assertSee('/articolo/nuovo-forse');

        $preview = $this->get(route('admin.public-health.link-repair.preview'))
            ->assertOk()->assertSee('Azioni applicabili · 3')->assertDontSee('/articolo/nuovo-forse');
        $batch = $preview->viewData('batch');
        $this->article($editor, 'vecchio-cambiato');

        $apply = route('admin.public-health.link-repair.apply');
        $history = route('admin.public-health.link-repair.history', ['batch' => $batch]);
        $this->post($apply, ['batch' => $batch])->assertRedirect($history);
        $this->post($apply, ['batch' => $batch])->assertRedirect($history);
        $this->get($history)->assertOk()->assertSee('Saltato')->assertSee('destinazione HTTP 200');

        $this->assertSame(3, PublicLinkRepair::count());
        $this->assertSame(2, PublicLinkRepair::where('outcome', 'verified')->count());
        $this->assertSame(1, PublicLinkRepair::where('outcome', 'skipped')->count());
        $this->assertSame(3, $fresh->fresh()->hits);
        $this->assertTrue($source->fresh()->isPublished());
        $this->assertSame($sourceDate, $source->fresh()->published_at->toDateTimeString());
        $this->assertSame(1, ArticleSlugRedirect::count());
        $this->get('/articolo/vecchio-segnalibro')->assertStatus(301)->assertRedirect(route('articolo', $target->slug));
        $this->get('/articolo/sorgente')->assertOk()->assertSee('href="/articolo/nuovo"', false);
        $this->assertDatabaseMissing('article_slug_redirects', ['old_slug' => 'nuovo-forse']);
    }

    public function test_author_cannot_preview_or_apply_editor_repairs(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'author']));
        $this->get(route('admin.public-health.link-repair.preview'))->assertRedirect(route('redazione.dashboard'));
        $this->post(route('admin.public-health.link-repair.apply'), ['batch' => fake()->uuid()])
            ->assertRedirect(route('redazione.dashboard'));
        $this->assertSame(0, PublicLinkRepair::count());
    }
}
