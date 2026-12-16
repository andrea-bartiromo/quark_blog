<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleDataExercisePlacementTest extends TestCase
{
    use RefreshDatabase;

    private const DENOMINATOR_BODY = <<<'HTML'
        <h2>Leggere una notizia</h2>
        <h3>Una percentuale ha bisogno di un punto di partenza</h3>
        <p>Un valore assoluto richiede un contesto.</p>
        <h3 id="campione-editoriale">Chi è stato studiato e che cosa manca?</h3>
        <p>Esaminiamo il campione.</p>
        HTML;

    private const MISSING_BODY = <<<'HTML'
        <h2>Tre modi di leggere il martedì</h2>
        <p>Possiamo dire che martedì non ha piovuto?</p>
        <h2>Anche la media cambia</h2>
        <p>Il numero di giorni cambia la media.</p>
        HTML;

    public function test_denominator_exercise_uses_the_editorial_heading_id_and_stays_out_of_the_toc(): void
    {
        $article = $this->publishArticle(60, self::DENOMINATOR_BODY);

        $response = $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertSeeInOrder([
                'Un valore assoluto richiede un contesto.',
                'id="cambia-il-denominatore-title"',
                '<h3 id="campione-editoriale">',
            ], false)
            ->assertSee('href="#campione-editoriale"', false)
            ->assertDontSee('href="#cambia-il-denominatore-title"', false)
            ->assertDontSee('id="il-dato-mancante-title"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'id="cambia-il-denominatore-title"'));
    }

    public function test_missing_data_exercise_appears_before_the_section_about_the_average(): void
    {
        $article = $this->publishArticle(68, self::MISSING_BODY);

        $response = $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertSeeInOrder([
                'Possiamo dire che martedì non ha piovuto?',
                'id="il-dato-mancante-title"',
                '<h2 id="anche-la-media-cambia">',
            ], false)
            ->assertSee('45 mm stimati nei tre giorni')
            ->assertSee('/css/article-data-exercise.css?', false)
            ->assertDontSee('id="cambia-il-denominatore-title"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'id="il-dato-mancante-title"'));
    }

    public function test_another_article_with_the_same_headings_has_no_exercise_or_stylesheet(): void
    {
        $article = $this->publishArticle(69, self::DENOMINATOR_BODY);

        $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertDontSee('id="cambia-il-denominatore-title"', false)
            ->assertDontSee('article-data-exercise.css', false);
    }

    public function test_an_editorial_heading_change_does_not_move_the_exercise_into_another_section(): void
    {
        $article = $this->publishArticle(68, str_replace(
            'Tre modi di leggere il martedì',
            'La misurazione di martedì',
            self::MISSING_BODY,
        ));

        $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertDontSee('id="il-dato-mancante-title"', false);
    }

    private function publishArticle(int $id, string $body): Article
    {
        $article = new Article([
            'user_id' => User::factory()->create(['role' => 'author'])->id,
            'title' => 'Esercizio sui dati di prova',
            'slug' => 'esercizio-sui-dati-di-prova-'.$id,
            'excerpt' => 'Sommario di prova',
            'body' => $body,
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $article->id = $id;
        $article->save();

        return $article;
    }
}
