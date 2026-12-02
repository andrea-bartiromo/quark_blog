<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Public sources preserve manual bibliography and expose supplementary references. */
class ArticlePrimarySourcesPanelReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function author(): User
    {
        return User::factory()->create(['role' => 'author']);
    }

    private function publishedArticle(array $overrides = []): Article
    {
        return Article::create(array_merge([
            'user_id' => $this->author()->id,
            'title' => 'Articolo di prova',
            'slug' => 'articolo-di-prova-'.uniqid(),
            'excerpt' => 'Sommario di prova',
            'body' => '<p>Corpo articolo di prova.</p>',
            'category' => 'intelligenza-artificiale',
            'cover_image' => 'copertina.jpg',
            'status' => 'published',
            'published_at' => now(),
        ], $overrides));
    }

    public function test_primary_sources_panel_shows_when_body_has_no_manual_heading_and_no_legacy_delimiter(): void
    {
        $article = $this->publishedArticle([
            'body' => '<p>Corpo senza heading fonti né delimitatore.</p>',
            'primary_sources' => 'https://example.com/fonte-primaria',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('id="article-primary-sources-heading"', false);
        $response->assertSee('href="https://example.com/fonte-primaria"', false);
    }

    public function test_additional_sources_are_visible_beside_a_manual_fonti_heading(): void
    {
        $article = $this->publishedArticle([
            'body' => '<h2>Fonti</h2><p>Fonte manuale scritta direttamente nel corpo.</p>',
            'primary_sources' => 'https://example.com/fonte-primaria',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('Fonte manuale scritta direttamente nel corpo.');
        $response->assertSee('id="article-primary-sources-heading"', false);
        $response->assertSee('href="https://example.com/fonte-primaria"', false);
        $response->assertSee('Riferimenti aggiuntivi');
    }

    public function test_additional_sources_are_visible_when_manual_heading_has_trailing_punctuation(): void
    {
        $article = $this->publishedArticle([
            'body' => '<h3 id="fonti">Fonti.</h3><p>Fonte manuale scritta direttamente nel corpo.</p>',
            'primary_sources' => 'https://example.com/fonte-primaria',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('Fonte manuale scritta direttamente nel corpo.');
        $response->assertSee('id="article-primary-sources-heading"', false);
        $response->assertSee('href="https://example.com/fonte-primaria"', false);
        $response->assertSee('Riferimenti aggiuntivi');
    }

    public function test_primary_sources_panel_stays_suppressed_when_manual_heading_present_and_primary_sources_is_null(): void
    {
        $article = $this->publishedArticle([
            'body' => '<h2>Fonti primarie</h2><p>Fonte manuale scritta direttamente nel corpo.</p>',
            'primary_sources' => null,
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('Fonte manuale scritta direttamente nel corpo.');
        $response->assertDontSee('id="article-primary-sources-heading"', false);
    }

    public function test_legacy_delimiter_panel_and_primary_sources_panel_both_show_when_body_has_no_manual_heading(): void
    {
        $article = $this->publishedArticle([
            'body' => "<p>Corpo.</p>\n---\nFonte legacy dal corpo, nessuna heading.",
            'primary_sources' => 'https://example.com/fonte-primaria',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('Fonte legacy dal corpo, nessuna heading.');
        $response->assertSee('id="article-primary-sources-heading"', false);
        $response->assertSee('href="https://example.com/fonte-primaria"', false);
    }

    public function test_additional_sources_remain_visible_beside_escaped_legacy_sources(): void
    {
        $article = $this->publishedArticle([
            'body' => "<p>Corpo principale senza alcuna heading fonti.</p>\n---\n<h2>Fonti</h2>\nFonte legacy dopo il delimitatore.",
            'primary_sources' => 'https://example.com/fonte-primaria',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('Corpo principale senza alcuna heading fonti.');
        $response->assertSee('Fonte legacy dopo il delimitatore.');
        $response->assertSee('id="article-primary-sources-heading"', false);
        $response->assertSee('href="https://example.com/fonte-primaria"', false);
        $response->assertSee('Riferimenti aggiuntivi');
    }

    public function test_matching_links_are_not_repeated_and_notes_and_fields_are_preserved(): void
    {
        $body = '<p>Body.</p><h2>Fonti</h2><p><a href="https://example.org/a">Fonte A</a></p>';
        $raw = "Fonte A\nhttps://example.org/a\nNota editoriale da conservare\nhttps://example.org/b";
        $article = $this->publishedArticle(['body' => $body, 'primary_sources' => $raw]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('Riferimenti aggiuntivi');
        $response->assertSee('Nota editoriale da conservare');
        $this->assertSame(1, substr_count($response->getContent(), 'href="https://example.org/a"'));
        $response->assertSee('href="https://example.org/b"', false);
        $this->assertSame($body, $article->fresh()->body);
        $this->assertSame($raw, $article->fresh()->primary_sources);
    }

    public function test_no_supplementary_panel_is_shown_when_all_items_match_manual_sources(): void
    {
        $article = $this->publishedArticle([
            'body' => '<h2>Fonti</h2><p><a href="https://example.org/a">Fonte A</a></p>',
            'primary_sources' => "Fonte A\nhttps://example.org/a",
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertDontSee('id="article-primary-sources-heading"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'href="https://example.org/a"'));
    }
}
