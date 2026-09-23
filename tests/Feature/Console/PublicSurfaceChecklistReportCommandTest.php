<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSurfaceChecklistReportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reports_the_priority_public_surfaces_and_viewports(): void
    {
        $this->artisan('pages:checklist')
            ->expectsOutputToContain('Checklist superfici pubbliche')
            ->expectsOutputToContain('Home')
            ->expectsOutputToContain('Metodologia')
            ->expectsOutputToContain('Viewport desktop: 1440px')
            ->expectsOutputToContain('Viewport mobile: 390px')
            ->assertExitCode(0);
    }

    public function test_it_accepts_the_revision_sha_under_verification(): void
    {
        $this->artisan('pages:checklist', ['--sha' => 'ba00137'])
            ->expectsOutputToContain('Revisione verificata: ba00137')
            ->assertExitCode(0);
    }

    public function test_it_produces_json_successfully(): void
    {
        $this->artisan('pages:checklist', ['--json' => true, '--sha' => 'ba00137'])
            ->assertExitCode(0);
    }
}
