<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeDilationSimulatorPlacementTest extends TestCase
{
    use RefreshDatabase;

    private const SIMULATOR = 'id="time-dilation-title"';

    private const SPEED_ANCHOR = 'quanto-bisogna-andare-veloci-perche-il-tempo-rallenti-davvero';

    private const NEXT_ANCHOR = 'ma-allora-ognuno-vede-rallentare-lorologio-dellaltro';

    private const BODY = <<<'HTML'
        <h2>Quanto bisogna andare veloci perché il tempo rallenti davvero?</h2>
        <p>Esempi di velocità relative al 50%, 90% e 99% di c.</p>
        <h2>Ma allora ognuno vede rallentare l'orologio dell'altro?</h2>
        <p>Esempio sui sistemi di riferimento.</p>
        <h2>Fonti</h2>
        <p>Rimando agli orologi atomici.</p>
        HTML;

    public function test_simulator_appears_once_between_the_speed_examples_and_the_next_heading(): void
    {
        config(['participation.time_dilation_simulator.enabled' => true]);

        $response = $this->get(route('articolo', $this->publishArticle(35)->slug));

        $response->assertOk()
            ->assertSeeInOrder([
                '<h2 id="'.self::SPEED_ANCHOR.'">',
                'Esempi di velocità relative',
                self::SIMULATOR,
                '<h2 id="'.self::NEXT_ANCHOR.'">',
                'Rimando agli orologi atomici.',
            ], false)
            ->assertSee('href="#'.self::SPEED_ANCHOR.'"', false)
            ->assertSee('href="#'.self::NEXT_ANCHOR.'"', false)
            ->assertDontSee('href="#time-dilation-title"', false)
            ->assertSee('/css/time-dilation-simulator.css?', false)
            ->assertSee('/js/time-dilation-simulator.js?', false);

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, self::SIMULATOR));
        $this->assertMatchesRegularExpression(
            '/<section class="time-dilation-simulator"[^>]*>.*?<\/section>\s*<h2 id="'.self::NEXT_ANCHOR.'">/s',
            $html,
        );
    }

    public function test_simulator_keeps_its_previous_position_when_the_anchor_is_missing(): void
    {
        config(['participation.time_dilation_simulator.enabled' => true]);
        $article = $this->publishArticle(35, '<h2>Fonti</h2><p>Rimando agli orologi atomici.</p>');

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk()->assertSeeInOrder(['Rimando agli orologi atomici.', self::SIMULATOR], false);
        $this->assertSame(1, substr_count($response->getContent(), self::SIMULATOR));
    }

    public function test_simulator_and_assets_are_absent_with_the_flag_disabled(): void
    {
        config(['participation.time_dilation_simulator.enabled' => false]);

        $this->get(route('articolo', $this->publishArticle(35)->slug))
            ->assertOk()
            ->assertDontSee(self::SIMULATOR, false)
            ->assertDontSee('time-dilation-simulator.css', false)
            ->assertDontSee('time-dilation-simulator.js', false);
    }

    public function test_simulator_and_assets_are_absent_on_other_articles_even_with_the_flag_enabled(): void
    {
        config(['participation.time_dilation_simulator.enabled' => true]);

        $this->get(route('articolo', $this->publishArticle(36)->slug))
            ->assertOk()
            ->assertDontSee(self::SIMULATOR, false)
            ->assertDontSee('time-dilation-simulator.css', false)
            ->assertDontSee('time-dilation-simulator.js', false);
    }

    private function publishArticle(int $id, string $body = self::BODY): Article
    {
        $article = new Article([
            'user_id' => User::factory()->create(['role' => 'author'])->id,
            'title' => 'Dilatazione temporale di prova',
            'slug' => 'dilatazione-temporale-di-prova-'.$id,
            'excerpt' => 'Sommario di prova',
            'body' => $body,
            'category' => 'fisica',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $article->id = $id;
        $article->save();

        return $article;
    }
}
