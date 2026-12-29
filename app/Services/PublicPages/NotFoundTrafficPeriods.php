<?php

namespace App\Services\PublicPages;

use Illuminate\Support\Facades\DB;

class NotFoundTrafficPeriods
{
    public function compare(): array
    {
        $today = now('Europe/Rome')->startOfDay();
        $firstRecordedDay = DB::table('not_found_daily_hits')->min('day');

        return collect([7, 14])->map(function (int $days) use ($today, $firstRecordedDay): array {
            $start = $today->copy()->subDays($days)->toDateString();
            $end = $today->copy()->subDays($days - 6)->toDateString();
            // The first recorded day may only have partial coverage.
            $metrics = $firstRecordedDay !== null && $firstRecordedDay < $start
                ? DB::table('not_found_daily_hits')->whereBetween('day', [$start, $end])
                    ->selectRaw('COUNT(DISTINCT path_hash) AS urls, COALESCE(SUM(hits), 0) AS requests')->first()
                : null;

            return ['start' => $start, 'end' => $end, 'metrics' => $metrics];
        })->all();
    }
}
