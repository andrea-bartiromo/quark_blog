<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\ImportSearchConsoleCsvRequest;
use App\Models\SearchConsoleImportCoverage;
use App\Models\SearchConsoleQuery;
use App\Services\SearchConsole\SearchConsoleBaselineReportService;
use App\Services\SearchConsole\SearchConsoleCsvImporter;
use App\Services\SearchConsole\SearchOpportunityScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SearchConsoleDeviceBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_validation_accepts_only_the_four_contract_values(): void
    {
        foreach (SearchConsoleQuery::devices() as $device) {
            $this->assertTrue(Validator::make(['device' => $device], [
                'device' => ['required', 'in:'.implode(',', SearchConsoleQuery::devices())],
            ])->passes());
        }

        $this->assertFalse(Validator::make(['device' => 'watch'], [
            'device' => ['required', 'in:'.implode(',', SearchConsoleQuery::devices())],
        ])->passes());
    }

    public function test_mobile_import_replaces_only_mobile_rows_and_preserves_all(): void
    {
        $periodStart = Carbon::parse('2026-10-01');
        $periodEnd = Carbon::parse('2026-10-28');
        $this->row('all query', 'all', $periodStart, $periodEnd);

        $this->row('old mobile', 'mobile', $periodStart, $periodEnd);
        $csv = $this->csv("Query più frequenti,Clic,Impressioni,CTR,Posizione\nmobile query,5,100,5%,7\n");

        app(SearchConsoleCsvImporter::class)->import($csv, $periodStart, $periodEnd, null, 'mobile');

        $this->assertDatabaseHas('search_console_queries', ['query' => 'all query', 'device' => 'all']);
        $this->assertDatabaseMissing('search_console_queries', ['query' => 'old mobile', 'device' => 'mobile']);
        $this->assertDatabaseHas('search_console_queries', ['query' => 'mobile query', 'device' => 'mobile']);
    }

    public function test_desktop_import_is_isolated_from_mobile_and_coverage_is_per_device(): void
    {
        $start = Carbon::parse('2026-10-01');
        $end = Carbon::parse('2026-10-28');
        $csv = $this->csv("Query più frequenti,Clic,Impressioni,CTR,Posizione\nquery,5,100,5%,7\n");

        app(SearchConsoleCsvImporter::class)->import($csv, $start, $end, null, 'mobile');
        app(SearchConsoleCsvImporter::class)->import($csv, $start, $end, null, 'desktop');

        $this->assertSame(1, SearchConsoleQuery::where('device', 'mobile')->count());
        $this->assertSame(1, SearchConsoleQuery::where('device', 'desktop')->count());
        $this->assertSame(2, SearchConsoleImportCoverage::whereDate('period_start', $start)->count());
    }

    public function test_aggregate_report_ignores_segmented_rows_and_does_not_reconstruct_missing_total(): void
    {
        $start = Carbon::parse('2026-10-01');
        $end = Carbon::parse('2026-10-28');
        $this->row('aggregate', 'all', $start, $end, 3, 30);
        $this->row('mobile only', 'mobile', $start, $end, 90, 900);

        $report = app(SearchConsoleBaselineReportService::class)->report($start, $end);

        $this->assertTrue($report['has_data']);
        $this->assertSame(3, $report['totals']['clicks']);
        $this->assertSame(30, $report['totals']['impressions']);
        $this->assertSame('mobile', $report['device_breakdown'][1]['device']);

        SearchConsoleQuery::where('device', 'all')->delete();
        $report = app(SearchConsoleBaselineReportService::class)->report($start, $end);

        $this->assertFalse($report['has_data']);
        $this->assertSame(0, $report['totals']['clicks']);
        $this->assertSame(900, collect($report['device_breakdown'])->firstWhere('device', 'mobile')['impressions']);
    }

    public function test_scoring_ignores_segmented_rows_by_default(): void
    {
        $start = Carbon::parse('2026-10-01');
        $end = Carbon::parse('2026-10-28');
        $this->row('mobile opportunity', 'mobile', $start, $end, 0, 1000, 0.0, 4.0);

        $this->assertCount(0, app(SearchOpportunityScoringService::class)->forPeriod($start, $end));
    }

    private function row(string $query, string $device, Carbon $start, Carbon $end, int $clicks = 1, int $impressions = 10, float $ctr = 0.1, float $position = 5.0): SearchConsoleQuery
    {
        return SearchConsoleQuery::create([
            'query' => $query,
            'page_url' => '',
            'clicks' => $clicks,
            'impressions' => $impressions,
            'ctr' => $ctr,
            'position' => $position,
            'period_start' => $start,
            'period_end' => $end,
            'device' => $device,
            'import_batch' => 'test-'.$device.'-'.uniqid(),
            'imported_at' => now(),
        ]);
    }

    private function csv(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'search-console-');
        file_put_contents($path, $contents);

        return $path;
    }
}
