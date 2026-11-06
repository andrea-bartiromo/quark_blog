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
}
