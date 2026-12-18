<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use DOMDocument;
use DOMXPath;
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
        $article = $this->publishArticle(73, self::DENOMINATOR_BODY);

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

    public function test_one_sensor_exercise_only_appears_between_the_target_article_sections(): void
    {
        $body = '<h2>Perché alcuni quartieri sono molto più caldi di altri</h2><p>Ultimo paragrafo della sezione.</p>'
            .'<h2>Come possiamo rendere le città più fresche</h2><p>Alberi e ombra.</p>';
        $marker = 'id="one-sensor-exercise-title"';
        $article = $this->publishArticle(40, $body);

        $response = $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertSeeInOrder([
                'Ultimo paragrafo della sezione.',
                $marker,
                'La piazza pavimentata vicino alla fermata',
                'La strada tra i palazzi',
                'Il parco alberato',
                '<h2 id="come-possiamo-rendere-le-citta-piu-fresche">',
            ], false)
            ->assertSee('https://www.epa.gov/heatislands/measuring-heat-islands', false)
            ->assertSee('WMO_2023_1292_en.pdf#page=42', false)
            ->assertDontSee('href="#one-sensor-exercise-title"', false);
        $this->assertSame(1, substr_count($response->getContent(), $marker));
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new DOMXPath($document);
        $controls = $xpath->query('//input[@type="radio" and @name="one-sensor-location"]');

        $this->assertCount(3, $controls);
        foreach (['piazza', 'strada', 'parco'] as $index => $choice) {
            $control = $controls->item($index);
            $resultId = 'one-sensor-risultato-'.$choice;
            $this->assertSame('one-sensor-'.$choice, $control->getAttribute('id'));
            $this->assertFalse($control->hasAttribute('checked'));
            $this->assertSame($resultId, $control->getAttribute('aria-controls'));
            $this->assertCount(1, $xpath->query('//section[@id="'.$resultId.'" and @tabindex="0"]'));
        }
        $this->assertCount(1, $xpath->query('//section[@aria-labelledby="one-sensor-exercise-title"]/details[not(@open)]'));
        $this->assertSame($body, $article->fresh()->body);

        $other = $this->publishArticle(41, $body);
        $this->get(route('articolo', $other->slug))->assertOk()->assertDontSee($marker, false);

        $article->updateQuietly(['body' => str_replace('Come possiamo rendere', 'Come rendere', $body)]);
        $this->get(route('articolo', $article->slug))->assertOk()->assertDontSee($marker, false);
    }

    public function test_zero_axis_exercise_appears_only_between_the_expected_headings(): void
    {
        $body = '<h2>Da dove parte l’asse?</h2><p>Cambia la scala e osserva le colonne.</p>'
            .'<h2>Leggi le unità e il denominatore</h2><p>Questi sono i dati di partenza.</p>';
        $marker = 'id="zero-axis-title"';
        $article = $this->publishArticle(69, $body);

        $response = $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertSeeInOrder([
                'Cambia la scala e osserva le colonne.',
                $marker,
                'id="zero-axis-from-zero"',
                'id="zero-axis-from-48"',
                'id="leggi-le-unita-e-il-denominatore"',
            ], false)
            ->assertSee('/css/article-data-exercise.css?', false)
            ->assertSee('https://service-manual.ons.gov.uk/data-visualisation/guidance/axes-and-gridlines', false)
            ->assertDontSee('href="#zero-axis-title"', false);

        $this->assertSame(1, substr_count($response->getContent(), $marker));
        $this->assertSame($body, $article->fresh()->body);

        $other = $this->publishArticle($article->id + 1, $body);
        $this->get(route('articolo', $other->slug))->assertOk()->assertDontSee($marker, false);

        $article->updateQuietly(['body' => str_replace('Leggi le unità', 'Esamina le unità', $body)]);
        $this->get(route('articolo', $article->slug))->assertOk()->assertDontSee($marker, false);
    }

    public function test_mean_median_exercise_only_appears_at_the_expected_article_anchor(): void
    {
        $body = <<<'HTML'
            <h2>Come fanno due attese così diverse ad avere la stessa media?</h2>
            <p>Guarda i punti su una scala comune.</p>
            <h2>Che cosa ci dice la mediana?</h2>
            <p>Metti le cinque attese di ogni caffetteria in ordine.</p>
            HTML;
        $marker = 'id="mean-median-title"';
        $article = $this->publishArticle(70, $body);

        $response = $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertSeeInOrder([
                'Guarda i punti su una scala comune.',
                $marker,
                'Confronta media e mediana',
                '5–34 min',
                'Metti le cinque attese di ogni caffetteria in ordine.',
            ], false)
            ->assertSee('/css/article-data-exercise.css?', false)
            ->assertDontSee('href="#mean-median-title"', false);

        $this->assertSame(1, substr_count($response->getContent(), $marker));
        $this->assertSame($body, $article->fresh()->body);

        $other = $this->publishArticle(71, $body);
        $this->get(route('articolo', $other->slug))->assertOk()->assertDontSee($marker, false);

        $article->updateQuietly(['body' => str_replace('Che cosa ci dice la mediana?', 'La mediana', $body)]);
        $this->get(route('articolo', $article->slug))->assertOk()->assertDontSee($marker, false);
    }

    public function test_electricity_bill_has_a_readable_example_and_loads_its_script_only_at_the_target_anchor(): void
    {
        $body = <<<'HTML'
            <h2>Dall’apparecchio alla bolletta simulata</h2>
            <p>Quale riga cambia quando accendi la stufa?</p>
            <h2>Tre righe, tre domande diverse</h2>
            <p>Qui distinguiamo le voci di spesa.</p>
            HTML;
        $marker = 'id="electricity-bill-title"';
        $script = '/js/electricity-bill-exercise.js?';
        $article = $this->publishArticle(71, $body);

        $response = $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertSeeInOrder([
                'Quale riga cambia quando accendi la stufa?',
                $marker,
                '121 kWh × 0,25 €/kWh',
                '44,25 €',
                'Qui distinguiamo le voci di spesa.',
            ], false)
            ->assertSee($script, false)
            ->assertDontSee('href="#electricity-bill-title"', false);

        $this->assertSame(1, substr_count($response->getContent(), $marker));
        $this->assertSame(1, substr_count($response->getContent(), $script));
        $this->assertSame($body, $article->fresh()->body);

        $other = $this->publishArticle(72, $body);
        $this->get(route('articolo', $other->slug))->assertOk()
            ->assertDontSee($marker, false)
            ->assertDontSee($script, false);

        $article->updateQuietly(['body' => str_replace('Tre righe, tre domande diverse', 'Le voci di spesa', $body)]);
        $this->get(route('articolo', $article->slug))->assertOk()
            ->assertDontSee($marker, false)
            ->assertDontSee($script, false);
    }

    public function test_tree_cover_scales_appear_only_between_the_expected_headings(): void
    {
        $body = <<<'HTML'
            <h2>Tre scale per lo stesso indicatore</h2>
            <p>Quale scala descrive il tuo quartiere?</p>
            <h2>Perché la media della città può nascondere le differenze</h2>
            <p>Il perimetro cambia il denominatore.</p>
            HTML;
        $marker = 'id="tree-scale-title"';
        $article = $this->publishArticle(72, $body);

        $response = $this->get(route('articolo', $article->slug))
            ->assertOk()
            ->assertSeeInOrder([
                'Quale scala descrive il tuo quartiere?',
                $marker,
                'Quartiere · 8% di copertura',
                'Città · 24% di copertura',
                'Regione · 35% di copertura',
                'Il perimetro cambia il denominatore.',
            ], false)
            ->assertSee('/css/article-data-exercise.css?', false)
            ->assertDontSee('href="#tree-scale-title"', false);

        $this->assertSame(1, substr_count($response->getContent(), $marker));
        $this->assertSame($body, $article->fresh()->body);
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new DOMXPath($document);
        $this->assertCount(3, $xpath->query('//input[@type="radio" and @name="tree-scale-territory"]'));
        $this->assertCount(1, $xpath->query('//input[@id="tree-scale-quartiere" and @checked]'));

        $other = $this->publishArticle(73, $body);
        $this->get(route('articolo', $other->slug))->assertOk()->assertDontSee($marker, false);

        $article->updateQuietly(['body' => str_replace('Perché la media', 'Come la media', $body)]);
        $this->get(route('articolo', $article->slug))->assertOk()->assertDontSee($marker, false);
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
