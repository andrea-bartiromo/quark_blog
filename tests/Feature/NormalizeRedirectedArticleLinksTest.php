<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Models\User;
use App\Services\InternalLinking\InternalLinkAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NormalizeRedirectedArticleLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://kairus.test']);
    }

    private function article(array $overrides = []): Article
    {
        return Article::create(array_merge([
            'user_id' => User::factory()->create(['role' => 'editor'])->id,
            'title' => 'Articolo di prova',
            'slug' => 'articolo-'.uniqid(),
            'body' => '<p>Corpo di prova.</p>',
            'category' => 'spazio',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ], $overrides));
    }

    private function redirect(string $oldSlug, string $currentSlug = 'slug-corrente'): Article
    {
        $target = $this->article(['slug' => $currentSlug]);

        ArticleSlugRedirect::create([
            'old_slug' => $oldSlug,
            'article_id' => $target->id,
        ]);

        return $target;
    }

    public function test_dry_run_reports_redirects_without_changing_the_body(): void
    {
        $this->redirect('slug-vecchio');
        $source = $this->article(['body' => '<p><a href="/articolo/slug-vecchio">Leggi qui</a></p>']);

        $exitCode = Artisan::call('content:normalize-redirected-article-links', ['--json' => true]);
        $result = json_decode(Artisan::output(), true);

        $this->assertSame(0, $exitCode);
        $this->assertTrue($result['dry_run']);
        $this->assertSame(1, $result['summary']['candidate_articles']);
        $this->assertSame(1, $result['summary']['candidate_hrefs']);
        $this->assertSame(0, $result['summary']['updated_hrefs']);
        $this->assertSame('slug-vecchio', $result['candidates'][0]['replacements'][0]['old_slug']);
        $this->assertSame('slug-corrente', $result['candidates'][0]['replacements'][0]['current_slug']);
        $this->assertSame('<p><a href="/articolo/slug-vecchio">Leggi qui</a></p>', $source->fresh()->body);
    }

    public function test_apply_replaces_only_the_redirected_slug_and_preserves_anchor_and_markup(): void
    {
        $this->redirect('slug-vecchio');
        $source = $this->article([
            'body' => '<p><strong>Prima:</strong> <a class="cta" data-note="x" href="/articolo/slug-vecchio">Anchor invariata</a> <em>dopo</em>.</p>',
        ]);

        $this->artisan('content:normalize-redirected-article-links', ['--apply' => true])
            ->expectsOutputToContain('Href aggiornati: 1')
            ->assertExitCode(0);

        $fresh = $source->fresh();
        $body = $fresh->body;

        $this->assertSame($source->title, $fresh->title);
        $this->assertSame($source->slug, $fresh->slug);
        $this->assertSame($source->status, $fresh->status);
        $this->assertStringContainsString('<a class="cta" data-note="x" href="/articolo/slug-corrente">Anchor invariata</a>', $body);
        $this->assertStringContainsString('<strong>Prima:</strong>', $body);
        $this->assertStringContainsString('<em>dopo</em>', $body);
        $this->assertStringNotContainsString('/articolo/slug-vecchio', $body);
    }

    public function test_external_and_unsafe_hrefs_are_never_changed(): void
    {
        $this->redirect('slug-vecchio');
        $source = $this->article([
            'body' => '<p><a href="https://example.test/articolo/slug-vecchio">esterno</a> <a href="javascript:/articolo/slug-vecchio">non sicuro</a></p>',
        ]);

        $this->artisan('content:normalize-redirected-article-links', ['--apply' => true])->assertExitCode(0);

        $this->assertSame($source->body, $source->fresh()->body);
    }

    public function test_canonical_links_are_unchanged_and_query_and_fragment_are_preserved(): void
    {
        $this->redirect('slug-vecchio');
        $source = $this->article([
            'body' => '<p><a href="/articolo/slug-corrente">gia canonico</a> <a href="https://kairus.test/articolo/slug-vecchio?utm=mail#punto">vecchio</a></p>',
        ]);

        $this->artisan('content:normalize-redirected-article-links', ['--apply' => true])->assertExitCode(0);

        $body = $source->fresh()->body;

        $this->assertStringContainsString('href="/articolo/slug-corrente"', $body);
        $this->assertStringContainsString('href="https://kairus.test/articolo/slug-corrente?utm=mail#punto"', $body);
    }

    public function test_article_option_limits_the_scope(): void
    {
        $this->redirect('slug-vecchio');
        $first = $this->article(['body' => '<p><a href="/articolo/slug-vecchio">primo</a></p>']);
        $second = $this->article(['body' => '<p><a href="/articolo/slug-vecchio">secondo</a></p>']);

        $this->artisan('content:normalize-redirected-article-links', [
            '--apply' => true,
            '--article' => $first->id,
        ])->assertExitCode(0);

        $this->assertStringContainsString('/articolo/slug-corrente', $first->fresh()->body);
        $this->assertStringContainsString('/articolo/slug-vecchio', $second->fresh()->body);
    }

    public function test_redirect_without_an_existing_target_is_skipped(): void
    {
        $target = $this->redirect('slug-vecchio');
        $source = $this->article(['body' => '<p><a href="/articolo/slug-vecchio">vecchio</a></p>']);

        DB::statement('PRAGMA foreign_keys = OFF');
        DB::table('articles')->where('id', $target->id)->delete();
        DB::statement('PRAGMA foreign_keys = ON');

        $this->artisan('content:normalize-redirected-article-links', ['--apply' => true])->assertExitCode(0);

        $this->assertSame('<p><a href="/articolo/slug-vecchio">vecchio</a></p>', $source->fresh()->body);
    }

    public function test_second_apply_is_idempotent(): void
    {
        $this->redirect('slug-vecchio');
        $source = $this->article(['body' => '<p><a href="/articolo/slug-vecchio">vecchio</a></p>']);

        $this->artisan('content:normalize-redirected-article-links', ['--apply' => true])->assertExitCode(0);
        $bodyAfterFirstApply = $source->fresh()->body;

        $exitCode = Artisan::call('content:normalize-redirected-article-links', ['--apply' => true, '--json' => true]);
        $result = json_decode(Artisan::output(), true);

        $this->assertSame(0, $exitCode);
        $this->assertSame(0, $result['summary']['candidate_articles']);
        $this->assertSame(0, $result['summary']['updated_hrefs']);
        $this->assertSame($bodyAfterFirstApply, $source->fresh()->body);
    }

    public function test_a_normalized_link_is_no_longer_reported_as_redirected_by_the_read_only_audit(): void
    {
        $this->redirect('slug-vecchio');
        $source = $this->article(['body' => '<p><a href="/articolo/slug-vecchio">vecchio</a></p>']);

        $this->artisan('content:normalize-redirected-article-links', ['--apply' => true])->assertExitCode(0);

        $report = app(InternalLinkAuditService::class)->audit(articleId: $source->id);

        $this->assertSame(0, $report->redirectedLinks);
        $this->assertSame('valid', $report->rows[0]->outgoingLinks[0]['classification']);
    }
}
