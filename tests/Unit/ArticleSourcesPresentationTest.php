<?php

namespace Tests\Unit;

use App\Services\ArticleSourcesPresentation;
use Tests\TestCase;

class ArticleSourcesPresentationTest extends TestCase
{
    public function test_same_source_link_and_label_are_not_repeated_but_notes_survive(): void
    {
        $body = '<p>Body.</p><h2>Fonti.</h2><p><a href="https://example.org/a">Fonte A</a></p>';
        $result = app(ArticleSourcesPresentation::class)->resolve(
            $body, "Fonte A\nhttps://example.org/a\nNota critica\nhttps://example.org/b"
        );

        $this->assertTrue($result['has_manual_section']);
        $this->assertSame(['Nota critica', 'https://example.org/b'], array_column($result['items'], 'text'));
        $this->assertSame(['https://example.org/a'], $result['body_link_urls']);
    }

    public function test_a_link_outside_the_sources_section_does_not_hide_a_dedicated_reference(): void
    {
        $body = '<p><a href="https://example.org/a">A</a></p><h2>Fonti</h2><p>Intervista.</p><h2>Altro</h2><a href="https://example.org/b">B</a>';
        $result = app(ArticleSourcesPresentation::class)->resolve($body, "https://example.org/a\nhttps://example.org/b");

        $this->assertCount(2, $result['items']);
        $this->assertSame([], $result['body_link_urls']);
    }

    public function test_different_urls_are_preserved_without_fuzzy_matching(): void
    {
        $body = '<h2>Fonti</h2><a href="https://example.org/a?version=1">A</a>';
        $result = app(ArticleSourcesPresentation::class)->resolve($body, 'https://example.org/a?version=2');

        $this->assertSame('https://example.org/a?version=2', $result['items'][0]['url']);
    }

    public function test_plain_url_text_is_not_treated_as_an_existing_clickable_reference(): void
    {
        $result = app(ArticleSourcesPresentation::class)->resolve(
            '<h2>Fonti</h2><p>https://example.org/a</p>', 'https://example.org/a'
        );

        $this->assertCount(1, $result['items']);
        $this->assertSame('link', $result['items'][0]['type']);
    }

    public function test_hidden_links_do_not_suppress_public_references(): void
    {
        $body = '<h2>Fonti</h2><div hidden><a href="https://example.org/a">A</a></div><template><a href="https://example.org/b">B</a></template>';
        $result = app(ArticleSourcesPresentation::class)->resolve($body, "https://example.org/a\nhttps://example.org/b");

        $this->assertCount(2, $result['items']);
        $this->assertSame([], $result['body_link_urls']);
    }

    public function test_legacy_escaped_markup_is_not_treated_as_a_clickable_source(): void
    {
        $body = '<p>Body.</p>---<h2>Fonti</h2><a href="https://example.org/a">A</a>';
        $result = app(ArticleSourcesPresentation::class)->resolve($body, 'https://example.org/a');

        $this->assertSame([], $result['body_link_urls']);
        $this->assertCount(1, $result['items']);
    }

    public function test_unicode_labels_and_html_entities_are_compared_as_visible_text(): void
    {
        $body = '<h2>Fonti</h2><p><a href="https://example.org/a?x=1&amp;y=2">Università — acqua &amp; città</a></p>';
        $result = app(ArticleSourcesPresentation::class)->resolve(
            $body, "Università — acqua & città\nhttps://example.org/a?x=1&y=2"
        );

        $this->assertSame([], $result['items']);
        $this->assertSame(['https://example.org/a?x=1&y=2'], $result['body_link_urls']);
    }

    public function test_existing_parser_contract_remains_unchanged_without_a_manual_heading(): void
    {
        $result = app(ArticleSourcesPresentation::class)->resolve('<p>Body.</p>', "10.1234/example\n<script>alert(1)</script>");

        $this->assertFalse($result['has_manual_section']);
        $this->assertSame('https://doi.org/10.1234/example', $result['items'][0]['url']);
        $this->assertSame('text', $result['items'][1]['type']);
    }

    public function test_bibliography_groups_notes_and_accessible_versions_into_citations(): void
    {
        $raw = "DOCUMENTAZIONE TECNICA\n\nTitolo A\nNota A\nhttps://example.org/a\n\nRICERCA E RASSEGNE\n\nTitolo B\nNota B\n10.1234/example\nVersione accessibile:\nhttps://example.org/b";
        $items = app(ArticleSourcesPresentation::class)->resolve('<p>Body.</p>', $raw)['items'];

        $this->assertCount(2, $items);
        $this->assertSame('citation', $items[0]['type']);
        $this->assertSame('DOCUMENTAZIONE TECNICA', $items[0]['group']);
        $this->assertSame('Nota A', $items[0]['note']);
        $this->assertSame('https://doi.org/10.1234/example', $items[1]['url']);
        $this->assertSame(['text' => 'Versione accessibile', 'url' => 'https://example.org/b'], $items[1]['alternate']);
    }

    public function test_ambiguous_bibliography_keeps_every_original_item(): void
    {
        $raw = "Titolo A\nNota A\nhttps://example.org/a\n\nTitolo B\nNota B\njavascript:example";

        $items = app(ArticleSourcesPresentation::class)->resolve('<p>Body.</p>', $raw)['items'];

        $this->assertCount(6, $items);
        $this->assertSame('link', $items[2]['type']);
        $this->assertSame('text', $items[5]['type']);
    }
}
