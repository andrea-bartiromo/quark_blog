<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 95 (programma "100 cantieri Kairus"): "Modalità studio
 * accessibile". Il comportamento client-side (toggle, persistenza in
 * localStorage, applicazione anti-FOUC prima del primo paint) è
 * verificato dal test browser dedicato — qui si prova solo che il
 * markup server-side sia presente e nello stato iniziale corretto (il
 * server non può mai sapere cosa c'è nel localStorage del visitatore).
 */
class StudyModeToggleTest extends TestCase
{
    use RefreshDatabase;

    private function article(): Article
    {
        return Article::withoutEvents(fn () => Article::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Articolo modalità studio',
            'slug' => 'articolo-modalita-studio-test',
            'excerpt' => 'Sommario di prova.',
            'body' => '<p>Corpo dell\'articolo.</p>',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'read_minutes' => 3,
        ]));
    }

    public function test_the_toggle_button_is_present_and_inactive_by_default(): void
    {
        $article = $this->article();

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        // Frammento letterale del tag <button> del pannello (mai una
        // semplice assertSee('data-study-mode-toggle'): quella stringa
        // compare anche dentro study-mode-script.blade.php, quindi da
        // sola non proverebbe che il pulsante porti davvero l'attributo.
        $response->assertSee(
            'class="kairus-focusable btn-save-for-later"'."\n".
            '          aria-pressed="false"'."\n".
            '          data-study-mode-toggle',
            false
        );
        $response->assertSee('Modalità studio');
    }

    public function test_the_anti_fouc_script_is_present_in_the_page_head(): void
    {
        $article = $this->article();

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('kairus:study-mode:v1', false);
        $response->assertSee('kairus-study-mode', false);
    }

    public function test_the_toggle_is_also_present_on_a_non_article_public_page(): void
    {
        // La preferenza è di sito, non per-articolo: lo script anti-FOUC
        // deve essere applicabile su OGNI pagina pubblica (layout
        // condiviso), anche se il pulsante per attivarla vive solo nella
        // pagina articolo.
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('kairus:study-mode:v1', false);
    }
}
