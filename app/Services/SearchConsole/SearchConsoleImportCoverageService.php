<?php

namespace App\Services\SearchConsole;

use App\Models\SearchConsoleImportCoverage;
use App\Models\SearchConsoleQuery;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Registra la copertura effettiva degli import Search Console.
 *
 * Per compatibilità, una chiamata storica a record() continua a sostituire
 * tutte le coverage di periodo+device. Gli importer esplicitano invece i
 * report type che rimpiazzano: Query e Query+Pagina si sostituiscono tra
 * loro; page-only sostituisce soltanto page-only della stessa property.
 */
class SearchConsoleImportCoverageService
{
    public function resolveProperty(?string $property): string
    {
        $property = $property !== null ? trim($property) : '';

        if ($property !== '') {
            return $property;
        }

        $default = config('search-console.default_property');

        if (is_string($default) && trim($default) !== '') {
            return trim($default);
        }

        return (string) config('app.url');
    }

    /**
     * @param  array{
     *   property: string,
     *   period_start: CarbonInterface,
     *   period_end: CarbonInterface,
     *   report_type: string,
     *   device?: string,
     *   row_count: int,
     *   matched_count: int,
     *   unmatched_count: int,
     *   pages_observed_count: int,
     *   import_batch: string,
     *   origin?: string,
     *   superseded_report_types?: list<string>,
     *   scope_coverage_to_property?: bool,
     * }  $data
     */
    public function record(array $data): SearchConsoleImportCoverage
    {
        $importedAt = Carbon::now();
        $device = $data['device'] ?? SearchConsoleQuery::DEVICE_ALL;

        $staleCoverage = SearchConsoleImportCoverage::query()
            ->whereDate('period_start', $data['period_start']->toDateString())
            ->whereDate('period_end', $data['period_end']->toDateString())
            ->where('device', $device);

        if (isset($data['superseded_report_types'])) {
            $staleCoverage->whereIn('report_type', $data['superseded_report_types']);
        }

        if (($data['scope_coverage_to_property'] ?? false) === true) {
            $staleCoverage->where('property', $data['property']);
        }

        $staleCoverage->delete();

        SearchConsoleImportCoverage::query()->upsert([
            [
                'property' => $data['property'],
                'period_start' => $data['period_start']->toDateString(),
                'period_end' => $data['period_end']->toDateString(),
                'report_type' => $data['report_type'],
                'device' => $device,
                'row_count' => $data['row_count'],
                'matched_count' => $data['matched_count'],
                'unmatched_count' => $data['unmatched_count'],
                'pages_observed_count' => $data['pages_observed_count'],
                'origin' => $data['origin'] ?? SearchConsoleImportCoverage::ORIGIN_MANUAL_CSV,
                'import_batch' => $data['import_batch'],
                'imported_at' => $importedAt,
                'created_at' => $importedAt,
                'updated_at' => $importedAt,
            ],
        ], ['property', 'period_start', 'period_end', 'report_type', 'device'], [
            'row_count', 'matched_count', 'unmatched_count', 'pages_observed_count',
            'origin', 'import_batch', 'imported_at', 'updated_at',
        ]);

        return SearchConsoleImportCoverage::query()
            ->where('property', $data['property'])
            ->whereDate('period_start', $data['period_start']->toDateString())
            ->whereDate('period_end', $data['period_end']->toDateString())
            ->where('report_type', $data['report_type'])
            ->where('device', $device)
            ->firstOrFail();
    }

    /** @return Collection<int, SearchConsoleImportCoverage> */
    public function all(): Collection
    {
        return SearchConsoleImportCoverage::query()
            ->orderByDesc('period_start')
            ->orderBy('property')
            ->get();
    }
}
