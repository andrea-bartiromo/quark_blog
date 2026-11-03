<?php

namespace App\Services\SearchConsole;

use App\Models\SearchConsolePage;
use App\Models\SearchConsoleQuery;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SearchConsoleFreshnessService
{
    /** @return array{available:bool, last_imported_at:?string, days_since_last_import:?int} */
    public function summary(): array
    {
        $lastImportedAt = $this->aggregateRows()->max('imported_at');

        if ($lastImportedAt === null) {
            return ['available' => false, 'last_imported_at' => null, 'days_since_last_import' => null];
        }

        $lastImportedAt = Carbon::parse($lastImportedAt);

        return [
            'available' => true,
            'last_imported_at' => $lastImportedAt->toISOString(),
            'days_since_last_import' => (int) $lastImportedAt->diffInDays(now()),
        ];
    }

    /** @return array<int, array{import_batch:string, period_start:string, period_end:string, imported_at:string, row_count:int}> */
    public function importHistory(): array
    {
        return $this->aggregateRows()
            ->selectRaw('import_batch, period_start, period_end, max(imported_at) as imported_at, count(*) as row_count')
            ->groupBy('import_batch', 'period_start', 'period_end')
            ->orderByDesc('imported_at')
            ->get()
            ->map(fn ($row) => [
                'import_batch' => $row->import_batch,
                'period_start' => (string) $row->period_start,
                'period_end' => (string) $row->period_end,
                'imported_at' => Carbon::parse($row->imported_at)->toISOString(),
                'row_count' => (int) $row->row_count,
            ])->all();
    }

    /** @return Collection<int, array{period_start:string,period_end:string}> */
    public function availablePeriods(): Collection
    {
        return $this->periods(SearchConsoleQuery::query()->where('device', SearchConsoleQuery::DEVICE_ALL));
    }

    /** Periodi visibili al solo report read-only, anche se manca il totale aggregato. */
    public function availablePeriodsIncludingDevices(): Collection
    {
        // I dati page-only sono una fonte separata: aggiungono un periodo
        // selezionabile, ma non vengono mai usati per ricostruire la
        // baseline Query.
        return collect($this->periods(SearchConsoleQuery::query())->all())
            ->concat($this->periods(SearchConsolePage::query())->all())
            ->unique(fn (array $period) => $period['period_start'].'|'.$period['period_end'])
            ->sortByDesc('period_start')
            ->values();
    }

    private function aggregateRows()
    {
        return SearchConsoleQuery::query()->where('device', SearchConsoleQuery::DEVICE_ALL);
    }

    private function periods($query): Collection
    {
        return $query->selectRaw('period_start, period_end')
            ->distinct()
            ->orderByDesc('period_start')
            ->get()
            ->map(fn ($row) => ['period_start' => $row->period_start, 'period_end' => $row->period_end]);
    }
}
