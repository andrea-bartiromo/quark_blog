<?php

namespace Tests\Feature;

use App\Models\SearchConsoleImportCoverage;
use App\Models\SearchConsolePage;
use App\Models\SearchConsoleQuery;
use App\Models\User;
use App\Services\SearchConsole\SearchConsoleBaselineReportService;
use App\Services\SearchConsole\SearchConsoleCsvImporter;
use App\Services\SearchConsole\SearchConsoleFreshnessService;
use App\Services\SearchConsole\SearchOpportunityScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SearchConsolePageBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_the_native_italian_pages_export_without_a_query_column(): void
    {
        $start = Carbon::parse('2026-07-31');
        $end = Carbon::parse('2026-10-26');

        $result = $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/articolo/energia,12,120,10%,4.5\n"),
            $start,
            $end,
            'https://kairus.test',
        );

        $this->assertSame(1, $result->imported);
        $this->assertSame(SearchConsoleImportCoverage::REPORT_TYPE_PAGE_ONLY, $result->reportType);
        $this->assertDatabaseHas('search_console_pages', [
            'property' => 'https://kairus.test',
            'page_url' => 'https://kairus.test/articolo/energia',
            'device' => 'all',
            'report_type' => 'page_only',
        ]);
        $this->assertDatabaseHas('search_console_import_coverage', [
            'property' => 'https://kairus.test',
            'device' => 'all',
            'report_type' => 'page_only',
            'row_count' => 1,
        ]);
        $this->assertSame(0, SearchConsoleQuery::count());
    }

    public function test_page_only_reimport_replaces_only_its_property_period_device_segment(): void
    {
        $start = Carbon::parse('2026-07-31');
        $end = Carbon::parse('2026-10-26');

        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/all,4,40,10%,3\n"),
            $start,
            $end,
            'https://kairus.test',
        );
        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/old,1,10,10%,5\n"),
            $start,
            $end,
            'https://kairus.test',
            'mobile',
        );
        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/desktop,3,30,10%,6\n"),
            $start,
            $end,
            'https://kairus.test',
            'desktop',
        );
        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/tablet,2,20,10%,7\n"),
            $start,
            $end,
            'https://kairus.test',
            'tablet',
        );
        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/new,2,20,10%,4\n"),
            $start,
            $end,
            'https://kairus.test',
            'mobile',
        );

        $this->assertDatabaseMissing('search_console_pages', [
            'page_url' => 'https://kairus.test/old',
            'device' => 'mobile',
        ]);
        $this->assertDatabaseHas('search_console_pages', [
            'page_url' => 'https://kairus.test/new',
            'device' => 'mobile',
        ]);
        $this->assertDatabaseHas('search_console_pages', [
            'page_url' => 'https://kairus.test/all',
            'device' => 'all',
        ]);
        $this->assertDatabaseHas('search_console_pages', [
            'page_url' => 'https://kairus.test/desktop',
            'device' => 'desktop',
        ]);
        $this->assertDatabaseHas('search_console_pages', [
            'page_url' => 'https://kairus.test/tablet',
            'device' => 'tablet',
        ]);
        $this->assertSame(1, SearchConsoleImportCoverage::where('device', 'mobile')
            ->where('report_type', 'page_only')->count());
    }

    public function test_page_only_and_query_segments_never_delete_each_other(): void
    {
        $start = Carbon::parse('2026-07-31');
        $end = Carbon::parse('2026-10-26');

        $this->importer()->import(
            $this->csv("query,page,clicks,impressions,ctr,position\nenergia,https://kairus.test/articolo/energia,3,30,10%,5\n"),
            $start,
            $end,
            'https://kairus.test',
        );
        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/articolo/energia,12,120,10%,4\n"),
            $start,
            $end,
            'https://kairus.test',
        );

        $this->assertDatabaseHas('search_console_queries', ['query' => 'energia', 'device' => 'all']);
        $this->assertDatabaseHas('search_console_pages', ['page_url' => 'https://kairus.test/articolo/energia']);
        $this->assertDatabaseHas('search_console_import_coverage', ['report_type' => 'query_page']);
        $this->assertDatabaseHas('search_console_import_coverage', ['report_type' => 'page_only']);
    }

    public function test_rejects_pages_exports_missing_a_required_metric(): void
    {
        $result = $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR\nhttps://kairus.test/a,1,10,10%\n"),
            Carbon::parse('2026-07-31'),
            Carbon::parse('2026-10-26'),
        );

        $this->assertSame(0, $result->imported);

        $unknownHeaders = $this->importer()->import(
            $this->csv("URL,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/a,1,10,10%,4\n"),
            Carbon::parse('2026-07-31'),
            Carbon::parse('2026-10-26'),
        );

        $this->assertSame(0, $unknownHeaders->imported);
        $this->assertSame(0, SearchConsolePage::count());
    }

    public function test_query_baseline_ignores_page_only_and_page_baseline_keeps_devices_separate(): void
    {
        $start = Carbon::parse('2026-07-31');
        $end = Carbon::parse('2026-10-26');

        $this->importer()->import(
            $this->csv("Query più frequenti,Clic,Impressioni,CTR,Posizione\nenergia,2,20,10%,5\n"),
            $start,
            $end,
            'https://kairus.test',
        );
        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/a,10,100,10%,4\nhttps://kairus.test/b,5,50,10%,8\n"),
            $start,
            $end,
            'https://kairus.test',
        );
        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/mobile,90,900,10%,2\n"),
            $start,
            $end,
            'https://kairus.test',
            'mobile',
        );

        $report = app(SearchConsoleBaselineReportService::class)->report($start, $end);

        $this->assertSame(2, $report['totals']['clicks']);
        $this->assertTrue($report['page_baseline']['has_data']);
        $this->assertSame(15, $report['page_baseline']['totals']['clicks']);
        $this->assertSame(150, $report['page_baseline']['totals']['impressions']);
        $this->assertEqualsWithDelta(0.1, $report['page_baseline']['totals']['ctr'], 0.0001);
        $this->assertEqualsWithDelta(5.3333, $report['page_baseline']['totals']['position'], 0.001);

        $mobile = collect($report['page_baseline']['device_breakdown'])->firstWhere('device', 'mobile');
        $this->assertSame(900, $mobile['impressions']);
        $this->assertSame(15, $report['page_baseline']['totals']['clicks']);
    }

    public function test_page_only_period_is_selectable_and_does_not_create_opportunities(): void
    {
        $start = Carbon::parse('2026-07-31');
        $end = Carbon::parse('2026-10-26');

        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/a,10,100,10%,4\n"),
            $start,
            $end,
            'https://kairus.test',
        );

        $periods = app(SearchConsoleFreshnessService::class)->availablePeriodsIncludingDevices();

        $this->assertTrue($periods->contains(
            fn (array $period) => Carbon::parse($period['period_start'])->toDateString() === '2026-07-31'
                && Carbon::parse($period['period_end'])->toDateString() === '2026-10-26'
        ));
        $this->assertCount(0, app(SearchOpportunityScoringService::class)->forPeriod($start, $end));
    }

    public function test_baseline_view_renders_the_page_only_section_without_mutating_data(): void
    {
        $start = Carbon::parse('2026-07-31');
        $end = Carbon::parse('2026-10-26');
        $this->importer()->import(
            $this->csv("Pagine principali,Clic,Impressioni,CTR,Posizione\nhttps://kairus.test/a,10,100,10%,4\n"),
            $start,
            $end,
            'https://kairus.test',
        );
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)
            ->get(route('admin.search-console-baseline-report'))
            ->assertOk()
            ->assertSeeText('Baseline pagine da export nativo Search Console')
            ->assertSee('rel="noopener noreferrer"', false);

        $this->assertSame(1, SearchConsolePage::count());
    }

    public function test_page_only_migration_rollback_is_blocked_when_rows_exist(): void
    {
        SearchConsolePage::create([
            'property' => 'https://kairus.test',
            'page_url' => 'https://kairus.test/a',
            'clicks' => 1,
            'impressions' => 10,
            'ctr' => 0.1,
            'position' => 4,
            'period_start' => '2026-07-31',
            'period_end' => '2026-10-26',
            'device' => 'all',
            'report_type' => 'page_only',
            'import_batch' => 'page-only-test',
            'imported_at' => now(),
        ]);

        $migration = require base_path('database/migrations/2026_11_02_190000_create_search_console_pages_table.php');

        $this->expectException(LogicException::class);
        $migration->down();
    }

    private function importer(): SearchConsoleCsvImporter
    {
        return app(SearchConsoleCsvImporter::class);
    }

    private function csv(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'search-console-page-');
        file_put_contents($path, $contents);

        return $path;
    }
}
