<?php

namespace Tests\Unit;

use App\Support\TrustKnowledgeSourcePresenter;
use Tests\TestCase;

class TrustKnowledgeSourcePresenterTest extends TestCase
{
    public function test_it_extracts_only_safe_http_references_once(): void
    {
        $sources = TrustKnowledgeSourcePresenter::sources([
            'Vedi https://example.org/report. e https://example.org/report.',
            'Non usare javascript:alert(1), data:text/html,nope o ftp://example.org/file.',
        ]);

        $this->assertSame([[
            'url' => 'https://example.org/report',
            'label' => 'Fonte esterna: example.org',
        ]], $sources);
    }

    public function test_it_renders_only_escaped_prose_and_local_reference_links(): void
    {
        $sources = TrustKnowledgeSourcePresenter::sources(['<script>alert(1)</script> https://example.org/report']);

        $html = TrustKnowledgeSourcePresenter::prose(
            '<img src=x onerror=alert(1)> https://example.org/report',
            $sources
        );

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img ', $html);
        $this->assertStringContainsString('href="#trust-source-1"', $html);
        $this->assertStringNotContainsString('href="https://example.org/report"', $html);
    }

    public function test_it_moves_only_a_structured_sources_section_to_the_dedicated_list(): void
    {
        $text = "Una risposta documentata.\n\nFonti:\nTuring, 1950 — https://example.org/turing\nDiscussione successiva — https://example.org/commento";

        $split = TrustKnowledgeSourcePresenter::splitRecognizedSourcesSection($text);

        $this->assertSame('Una risposta documentata.', $split['body']);
        $this->assertSame("Turing, 1950 — https://example.org/turing\nDiscussione successiva — https://example.org/commento", $split['source_section']);
    }

    public function test_it_uses_a_structured_bibliography_label_for_its_unique_source(): void
    {
        $labels = TrustKnowledgeSourcePresenter::labelsFromStructuredSources([
            "Turing, 1950 — https://example.org/turing\nhttps://example.org/without-label",
        ]);

        $this->assertSame([
            'https://example.org/turing' => 'Turing, 1950',
        ], $labels);
    }

    public function test_it_keeps_unstructured_mentions_of_sources_in_the_editorial_text(): void
    {
        $text = 'Le fonti citate sono discusse nel testo: https://example.org/report';

        $split = TrustKnowledgeSourcePresenter::splitRecognizedSourcesSection($text);

        $this->assertSame($text, $split['body']);
        $this->assertNull($split['source_section']);
    }
}
