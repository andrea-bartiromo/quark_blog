<?php

namespace Tests\Feature\PublicPages;

use App\Services\PublicPages\PublicSeoIntegrityAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSeoIntegrityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_each_crawler_document_with_a_public_url(): void
    {
        $results = collect(app(PublicSeoIntegrityAudit::class)->audit())->keyBy('key');

        foreach (['robots', 'sitemap_index', 'sitemap', 'news_sitemap'] as $key) {
            $this->assertArrayHasKey($key, $results);
            $this->assertNotNull($results[$key]['url']);
        }
    }

    public function test_it_assigns_a_severity_only_from_the_allowed_scale(): void
    {
        foreach (app(PublicSeoIntegrityAudit::class)->audit() as $result) {
            $this->assertContains($result['severity'], [null, 'P0', 'P1', 'P2']);
        }
    }

    public function test_it_reports_canonical_audit_results_for_the_home_page(): void
    {
        $results = collect(app(PublicSeoIntegrityAudit::class)->audit())->keyBy('key');

        $this->assertTrue($results['home']['checked']);
        $this->assertSame(route('home'), $results['home']['url']);
    }
}
