<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 93 (programma "100 cantieri Kairus"): "Salva per dopo" —
 * ispezione diretta ha confermato che nessuna feature preesistente
 * copriva un salvataggio locale, senza account, di un articolo (le uniche
 * localStorage esistenti erano: bozze editor dietro login, dismiss
 * popup/CTA newsletter, preferenza UI sidebar admin). Il salvataggio vero
 * e proprio vive interamente in JavaScript
 * (partials/saved-articles-script.blade.php, partials/saved-articles-list-script.blade.php)
 * e non è testabile da PHPUnit: questi test coprono solo ciò che il server
 * effettivamente rende — la pagina "Articoli salvati" e il pulsante
 * "Salva per dopo" con i suoi data-attribute — cioè l'unica parte del
 * cantiere che PHPUnit può verificare senza un motore JS.
 */
class SavedArticlesPageTest extends TestCase
{
    use RefreshDatabase;

    private function publishArticle(array $overrides = []): Article
    {
        $author = User::factory()->create();

        return Article::create(array_merge([
            'user_id' => $author->id,
            'title' => 'Come funziona un buco nero',
            'slug' => 'come-funziona-un-buco-nero',
            'excerpt' => 'Un sommario di prova.',
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => 'published',
            'published_at' => now(),
        ], $overrides));
    }

    public function test_the_saved_articles_page_is_reachable_and_not_indexable(): void
    {
        $response = $this->get(route('articoli-salvati'))->assertOk();

        $response->assertSee('name="robots" content="noindex,follow"', false);
        $response->assertSee('Articoli salvati');
        $response->assertSee('data-saved-articles-list', false);
        $response->assertSee('data-saved-articles-empty', false);
        $response->assertSee('data-saved-articles-item-template', false);
    }

    public function test_the_saved_articles_page_renders_without_reading_any_database_state(): void
    {
        // La pagina non ha nulla da leggere lato server (i dati vivono nel
        // localStorage del visitatore): deve rispondere identicamente anche
        // senza alcun articolo pubblicato in database.
        $this->assertSame(0, Article::count());

        $this->get(route('articoli-salvati'))->assertOk();
    }

    public function test_the_article_page_renders_the_save_for_later_button_with_its_data(): void
    {
        $article = $this->publishArticle();

        $response = $this->get(route('articolo', $article->slug))->assertOk();

        $response->assertSee('data-save-for-later="'.$article->slug.'"', false);
        $response->assertSee('data-save-title="'.$article->title.'"', false);
        $response->assertSee('data-save-category="spazio"', false);
        $response->assertSee('data-save-url="'.route('articolo', $article->slug).'"', false);
        $response->assertSee('aria-pressed="false"', false);
    }

    public function test_the_header_exposes_a_link_to_the_saved_articles_page_with_a_hidden_badge(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('href="'.route('articoli-salvati').'"', false);
        $response->assertSee('data-saved-articles-count', false);
    }

    public function test_the_shared_local_storage_script_is_included_globally(): void
    {
        // Incluso in layouts/app.blade.php: deve comparire sia sulla home
        // (nessun pulsante "Salva per dopo" presente) sia sulla pagina
        // articolo, perché il badge nell'header vive su ogni pagina.
        $this->get(route('home'))->assertOk()
            ->assertSee('window.KairusSavedArticles', false);

        $article = $this->publishArticle();
        $this->get(route('articolo', $article->slug))->assertOk()
            ->assertSee('window.KairusSavedArticles', false);
    }
}
