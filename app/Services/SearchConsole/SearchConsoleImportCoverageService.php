<?php

namespace App\Services\SearchConsole;

use App\Models\SearchConsoleImportCoverage;
use App\Models\SearchConsoleQuery;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cantiere 1 (programma "Kairus Organic Discovery"). Registra la copertura
 * *effettiva* dei dati Search Console importati — property, periodo, tipo
 * di report, righe importate, query assegnate/non assegnate a un
 * articolo, pagine osservate, origine — cosi' la redazione vede subito
 * cosa e' stato importato senza dover leggere search_console_queries riga
 * per riga.
 *
 * Ogni import sostituisce l'intero segmento periodo+device anche nella
 * tabella query. La coverage usa quindi la stessa semantica: prima elimina
 * tutte le coverage del segmento, poi registra il solo report realmente
 * presente. Non possono restare metadati di un report_type rimpiazzato.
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
     * }  $data
     */
    public function record(array $data): SearchConsoleImportCoverage
    {
        $importedAt = Carbon::now();
        $device = $data['device'] ?? SearchConsoleQuery::DEVICE_ALL;

        // SearchConsoleCsvImporter sostituisce tutte le query del segmento
        // periodo+device. Eliminiamo la coverage omonima prima dell'upsert:
        // property e report_type precedenti non devono descrivere righe che
        // non esistono più. Gli altri dispositivi restano intatti.
        SearchConsoleImportCoverage::query()
            ->whereDate('period_start', $data['period_start']->toDateString())
            ->whereDate('period_end', $data['period_end']->toDateString())
            ->where('device', $device)
            ->delete();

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
            ->where('device', $data['device'])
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
