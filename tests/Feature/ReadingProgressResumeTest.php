<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 94 (programma "100 cantieri Kairus"): "Ripresa di lettura
 * locale accessibile/cancellabile" — ispezione diretta ha confermato che
 * la barra di progresso esistente (articolo.blade.php, #reading-progress)
 * è puramente visiva, senza alcuna persistenza. Il tracciamento/ripresa
 * vero e proprio vive interamente in JavaScript
 * (partials/reading-progress-script.blade.php) e non è testabile da
 * PHPUnit senza un motore JS: questi test coprono solo ciò che il server
 * effettivamente rende — il banner nascosto di default con i suoi
 * data-attribute, e la sua assenza sulle altre pagine pubbliche.
 */
class ReadingProgressResumeTest extends TestCase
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

    public function test_the_article_page_renders_a_hidden_reading_progress_banner_with_the_article_slug(): void
    {
        $article = $this->publishArticle();

        $response = $this->get(route('articolo', $article->slug))->assertOk();

        $response->assertSee('data-reading-progress-banner', false);
        $response->assertSee('data-article-slug="'.$article->slug.'"', false);
        $response->assertSee('data-reading-progress-resume', false);
        $response->assertSee('data-reading-progress-ignore', false);
        $response->assertSee('data-reading-progress-clear', false);

        // Nascosto di default lato server: solo JS decide se mostrarlo,
        // il server non può sapere cosa c'è nel localStorage del
        // visitatore.
        $response->assertSee('data-reading-progress-banner data-article-slug="'.$article->slug.'" role="region" aria-live="polite" aria-label="Ripresa lettura" hidden', false);
    }

    public function test_the_reading_progress_script_is_included_on_the_article_page(): void
    {
        $article = $this->publishArticle();

        $response = $this->get(route('articolo', $article->slug))->assertOk();

        $response->assertSee('kairus:reading-progress:v1', false);
    }

    public function test_the_reading_progress_script_is_not_included_on_the_home_page(): void
    {
        // Solo nella pagina articolo (a differenza dello script condiviso
        // del Cantiere 93, che è globale): niente scroll da tracciare
        // altrove.
        $response = $this->get(route('home'))->assertOk();

        $response->assertDontSee('kairus:reading-progress:v1', false);
    }

    public function test_the_home_page_has_no_reading_progress_banner(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertDontSee('data-reading-progress-banner', false);
    }
}
