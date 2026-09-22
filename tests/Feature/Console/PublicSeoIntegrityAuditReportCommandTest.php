<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSeoIntegrityAuditReportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reports_crawler_documents_and_severities(): void
    {
        $this->artisan('pages:seo-integrity-audit')
            ->expectsOutputToContain('robots')
            ->expectsOutputToContain('sitemap_index')
            ->assertExitCode(0);
    }

    public function test_it_produces_json_successfully(): void
    {
        $this->artisan('pages:seo-integrity-audit', ['--json' => true])
            ->assertExitCode(0);
    }
}
