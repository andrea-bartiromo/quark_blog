<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SearchConsole\SearchConsoleBaselineReportService;
use App\Services\SearchConsole\SearchConsoleFreshnessService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchConsoleBaselineReportController extends Controller
{
    public function __construct(
        private readonly SearchConsoleFreshnessService $freshness,
        private readonly SearchConsoleBaselineReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        // Questo report è read-only: può mostrare i segmenti anche quando il
        // totale aggregato manca, ma non lo ricostruisce mai.
        $periods = $this->freshness->availablePeriodsIncludingDevices();

        $requestedIndex = (int) $request->input('periodo', 0);
        $selectedIndex = $periods->has($requestedIndex) ? $requestedIndex : 0;
        $selected = $periods->get($selectedIndex);

        $report = $selected
            ? $this->reportService->report(
                Carbon::parse($selected['period_start']),
                Carbon::parse($selected['period_end']),
            )
            : null;

        return view('admin.search-console-baseline-report.index', [
            'periods' => $periods,
            'selectedIndex' => $selected ? $selectedIndex : null,
            'report' => $report,
        ]);
    }
}
