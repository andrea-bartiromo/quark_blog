<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Cantiere 41 (programma "100 cantieri Kairus", dipende dal Cantiere 39).
 *
 * x-kairus.trust-knowledge-summary estrae in un componente riusabile il
 * blocco consenso/incertezza/cosa_manca finora inline in
 * admin/trust-knowledge/preview.blade.php (Cantiere 40). Puramente di
 * presentazione (stringhe già pronte, non un TrustKnowledgeStatement), lo
 * si testa quindi in isolamento senza dover costruire un modello Eloquent —
 * stesso principio già in uso per x-article.primary-sources.
 */
class TrustKnowledgeSummaryComponentTest extends TestCase
{
    private function render(array $props): string
    {
        return Blade::render(
            '<x-trust-knowledge-summary :consenso="$consenso" :incertezza="$incertezza" :cosa-manca="$cosaManca ?? null" :editorial-notes="$editorialNotes ?? []" />',
            $props
        );
    }

    public function test_it_shows_consenso_and_incertezza_with_their_headings(): void
    {
        $html = $this->render([
            'consenso' => 'Un consumo moderato è considerato sicuro.',
            'incertezza' => 'Gli effetti a lungo termine restano dibattuti.',
        ]);

        $this->assertStringContainsString('Consenso', $html);
        $this->assertStringContainsString('Cosa sappiamo', $html);
        $this->assertStringContainsString('Un consumo moderato è considerato sicuro.', $html);
        $this->assertStringContainsString('Incertezza', $html);
        $this->assertStringContainsString('Cosa resta discusso', $html);
        $this->assertStringContainsString('Gli effetti a lungo termine restano dibattuti.', $html);
    }

    public function test_it_omits_the_cosa_manca_section_when_not_provided(): void
    {
        $html = $this->render([
            'consenso' => 'Consenso di prova.',
            'incertezza' => 'Incertezza di prova.',
        ]);

        $this->assertStringNotContainsString('Cosa manca', $html);
    }

    public function test_it_shows_the_cosa_manca_section_when_provided(): void
    {
        $html = $this->render([
            'consenso' => 'Consenso di prova.',
            'incertezza' => 'Incertezza di prova.',
            'cosaManca' => 'Non copre le popolazioni pediatriche.',
        ]);

        $this->assertStringContainsString('Limiti', $html);
        $this->assertStringContainsString('Cosa manca', $html);
        $this->assertStringContainsString('Non copre le popolazioni pediatriche.', $html);
    }

    public function test_it_preserves_line_breaks_in_every_prose_field(): void
    {
        $html = $this->render([
            'consenso' => "Prima riga.\nSeconda riga.",
            'incertezza' => "Punto uno.\nPunto due.",
            'cosaManca' => "Limite uno.\nLimite due.",
        ]);

        $this->assertMatchesRegularExpression('/Prima riga\\.<br\\s*\\/?>(?:\\s)*Seconda riga\\./', $html);
        $this->assertMatchesRegularExpression('/Punto uno\\.<br\\s*\\/?>(?:\\s)*Punto due\\./', $html);
        $this->assertMatchesRegularExpression('/Limite uno\\.<br\\s*\\/?>(?:\\s)*Limite due\\./', $html);
    }

    public function test_it_escapes_html_in_every_prose_field(): void
    {
        $html = $this->render([
            'consenso' => '<script>alert(1)</script>',
            'incertezza' => '<img src=x onerror=alert(1)>',
            'cosaManca' => '<b>non innocuo</b>',
        ]);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('<b>non innocuo</b>', $html);
    }

    public function test_it_renders_optional_editorial_notes_as_escaped_preview_copy(): void
    {
        $html = $this->render([
            'consenso' => 'Consenso di prova.',
            'incertezza' => 'Incertezza di prova.',
            'editorialNotes' => [
                'consenso' => '<strong>Nota proposta</strong>',
            ],
        ]);

        $this->assertStringContainsString('Proposta editoriale da revisionare', $html);
        $this->assertStringContainsString('&lt;strong&gt;Nota proposta&lt;/strong&gt;', $html);
        $this->assertStringNotContainsString('<strong>Nota proposta</strong>', $html);
    }

    public function test_it_keeps_the_source_list_separate_and_explains_the_metadata_fallback(): void
    {
        $html = $this->render([
            'consenso' => 'Vedi https://example.org/report.',
            'incertezza' => 'Discussione aperta.',
        ]);

        $this->assertStringContainsString('Fonti e riferimenti', $html);
        $this->assertStringContainsString('dominio è usato come fallback trasparente', $html);
        $this->assertStringContainsString('Fonte esterna: example.org', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function test_it_renders_a_structured_bibliography_only_in_the_dedicated_sources_card(): void
    {
        $html = $this->render([
            'consenso' => "Una risposta documentata.\n\nFonti:\nTuring, 1950 — https://example.org/turing",
            'incertezza' => 'Discussione aperta.',
        ]);

        $this->assertStringContainsString('Una risposta documentata.', $html);
        $this->assertSame(1, substr_count($html, 'Turing, 1950'));
        $this->assertStringContainsString('id="trust-source-1"', $html);
        $this->assertStringContainsString('href="https://example.org/turing"', $html);
        $this->assertStringNotContainsString('href="#trust-source-1"', $html);
    }

    public function test_it_keeps_unstructured_sources_language_inside_the_prose(): void
    {
        $html = $this->render([
            'consenso' => 'Le fonti citate sono discusse nel testo: https://example.org/report',
            'incertezza' => 'Discussione aperta.',
        ]);

        $this->assertStringContainsString('Le fonti citate sono discusse nel testo:', $html);
    }
}
