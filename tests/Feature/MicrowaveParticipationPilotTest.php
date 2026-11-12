<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Services\MicrowaveParticipationPilot;
use Tests\TestCase;

class MicrowaveParticipationPilotTest extends TestCase
{
    public function test_the_pilot_is_disabled_by_default_and_limited_to_article_32(): void
    {
        config()->set('participation.microwave_pilot.enabled', false);

        $pilot = app(MicrowaveParticipationPilot::class);

        $this->assertFalse($pilot->isEnabledFor($this->article(32)));
        $this->assertFalse($pilot->isEnabledFor($this->article(31)));
    }

    public function test_the_enabled_pilot_is_limited_to_its_configured_article(): void
    {
        config()->set('participation.microwave_pilot.enabled', true);

        $pilot = app(MicrowaveParticipationPilot::class);

        $this->assertTrue($pilot->isEnabledFor($this->article(32)));
        $this->assertFalse($pilot->isEnabledFor($this->article(31)));
    }

    public function test_it_inserts_the_pilot_at_the_semantic_heading_without_changing_other_markup(): void
    {
        $body = '<p>Introduzione.</p><h2>Da dove arrivano le microonde</h2><p>Corpo.</p>';
        $result = app(MicrowaveParticipationPilot::class)->insertBeforeAnchor(
            $body,
            '<section id="microwave-pilot">Pilot</section><div id="microwave-pilot-resume"></div>',
        );

        $this->assertStringContainsString('<p>Introduzione.</p>', $result);
        $this->assertStringContainsString('<p>Corpo.</p>', $result);
        $this->assertLessThan(
            strpos($result, '<h2>Da dove arrivano le microonde</h2>'),
            strpos($result, 'id="microwave-pilot"'),
        );
    }

    public function test_it_accepts_the_exact_production_heading_with_punctuation_and_attributes(): void
    {
        $body = '<p>Introduzione con accenti: perché è utile.</p><h2 class="article-heading" data-note="più dettagli">Da dove arrivano le microonde.</h2><p>Corpo.</p>';
        $result = app(MicrowaveParticipationPilot::class)->insertBeforeAnchor(
            $body,
            '<section id="microwave-pilot">Pilot</section>',
        );

        $this->assertStringContainsString('data-note="più dettagli"', $result);
        $this->assertStringContainsString('Da dove arrivano le microonde.</h2>', $result);
        $this->assertLessThan(
            strpos($result, 'Da dove arrivano le microonde.</h2>'),
            strpos($result, 'id="microwave-pilot"'),
        );
    }

    public function test_it_ignores_non_string_anchor_configuration_values(): void
    {
        config()->set('participation.microwave_pilot.anchor_headings', [
            32,
            false,
            ['Da dove arrivano le microonde.'],
            'Da dove arrivano le microonde.',
        ]);

        $body = '<h2 class="article-heading">Da dove arrivano le microonde.</h2>';
        $result = app(MicrowaveParticipationPilot::class)->insertBeforeAnchor(
            $body,
            '<section id="microwave-pilot">Pilot</section>',
        );

        $this->assertStringContainsString('id="microwave-pilot"', $result);
        $this->assertLessThan(
            strpos($result, 'Da dove arrivano le microonde.</h2>'),
            strpos($result, 'id="microwave-pilot"'),
        );
    }

    public function test_it_leaves_the_body_unchanged_when_the_anchor_is_missing(): void
    {
        $body = '<p>Introduzione.</p><h2>Un altro titolo</h2><p>Corpo.</p>';

        $this->assertSame(
            $body,
            app(MicrowaveParticipationPilot::class)->insertBeforeAnchor($body, '<section>Pilot</section>'),
        );
    }

    public function test_the_component_exposes_native_questions_and_textual_fallbacks(): void
    {
        $html = view('components.article.microwave-participation-pilot')->render();

        $this->assertStringContainsString('Secondo te cosa succede?', $html);
        $this->assertStringContainsString('Il timer suona. Ma il centro è davvero caldo?', $html);
        $this->assertStringContainsString('data-pilot-resume-note', $html);
        $this->assertSame(3, substr_count($html, '<fieldset>'));
        $this->assertSame(3, substr_count($html, '<noscript>'));
        $this->assertStringContainsString('Conferma risposta', $html);
        $this->assertStringContainsString('Risposta corretta: B.', $html);
        $this->assertStringContainsString('Risposta corretta: C.', $html);
        $this->assertStringContainsString('Risposta corretta: A.', $html);
        $this->assertStringContainsString('Ora entra nel forno: continua la lettura', $html);
    }

    private function article(int $id): Article
    {
        $article = new Article;
        $article->id = $id;

        return $article;
    }
}

