<?php

namespace App\Services\Analysis;

use App\Models\AnalysisCheckResult;
use App\Models\AnalysisCheckRun;
use App\Models\AuditFindingStatus;
use App\Services\PublicPages\AuditFindingStatusService;
use App\Services\PublicPages\PublicHealthDashboardService;
use Illuminate\Support\Arr;
use Throwable;

/**
 * Read-only aggregation of existing local public-health audits.
 *
 * It deliberately does not call admin controllers, schedule work, mutate
 * editorial records, or make external HTTP requests. Persisting a run writes
 * only diagnostic tables; human triage remains AuditFindingStatus.
 */
class AnalysisCheckService
{
    public const SCOPE = 'public_health_v1';

    public function __construct(
        private readonly PublicHealthDashboardService $publicHealth,
        private readonly AuditFindingStatusService $triage,
    ) {}

    /**
     * @return array{scope:string,code_revision:?string,controls:array<string,array<string,mixed>>,results:list<array<string,mixed>>,comparison:array<string,mixed>,status:string}
     */
    public function check(bool $persist = false): array
    {
        $startedAt = now();
        $controls = [];
        $results = [];

        try {
            $snapshot = $this->publicHealth->snapshot();

            foreach (PublicHealthDashboardService::REAL_DOMAIN_KEYS as $domain) {
                foreach ($snapshot['domains'][$domain]['flagged'] as $row) {
                    $triageStatus = $row['status'] ?? AuditFindingStatus::STATUS_NEW;
                    $technicalState = $domain === 'not_found'
                        ? 'inconclusive'
                        : AnalysisCheckResult::STATE_DETECTED;

                    $results[] = [
                        'finding_key' => $row['finding_key'],
                        'domain' => $domain,
                        'technical_state' => $technicalState,
                        'triage_status' => $triageStatus,
                        'triage_reason' => null,
                        'payload' => $row,
                    ];
                }

                $controls[$domain] = [
                    'status' => $domain === 'not_found' ? 'inconclusive' : 'completed',
                    'limit' => $domain === 'not_found'
                        ? 'Registro storico: nessuna verifica HTTP viene eseguita in questa versione.'
                        : null,
                ];
            }

            $controls['performance'] = [
                'status' => 'excluded',
                'limit' => 'Richiede lo script Node/browser dedicato; non è un audit PHP locale.',
            ];
            $controls['keyboard_navigation'] = [
                'status' => 'excluded',
                'limit' => 'Richiede il test browser dedicato; non è eseguito dalla CLI.',
            ];
        } catch (Throwable $exception) {
            $controls['public_health'] = [
                'status' => 'failed',
                'limit' => $this->safeError($exception),
            ];
        }

        $comparison = $this->compare($controls, $results);
        $status = collect($controls)->contains(fn (array $control) => $control['status'] === 'failed')
            ? AnalysisCheckRun::STATUS_INCOMPLETE
            : AnalysisCheckRun::STATUS_COMPLETED;

        $report = [
            'scope' => self::SCOPE,
            'code_revision' => $this->codeRevision(),
            'controls' => $controls,
            'results' => $results,
            'comparison' => $comparison,
            'status' => $status,
        ];

        if ($persist) {
            $run = AnalysisCheckRun::create([
                'scope' => self::SCOPE,
                'code_revision' => $report['code_revision'],
                'options' => ['external_http' => false],
                'controls' => $controls,
                'comparison' => $comparison,
                'status' => $status,
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);

            foreach ($results as $result) {
                $run->results()->create(Arr::only($result, [
                    'finding_key', 'domain', 'technical_state', 'payload',
                ]));
            }

            $report['run_id'] = $run->id;
        }

        return $report;
    }

    /** @return array<string,mixed> */
    public function latest(): ?array
    {
        $run = AnalysisCheckRun::query()
            ->where('scope', self::SCOPE)
            ->where('status', AnalysisCheckRun::STATUS_COMPLETED)
            ->latest('completed_at')
            ->with('results')
            ->first();

        if ($run === null) {
            return null;
        }

        return [
            'id' => $run->id,
            'completed_at' => $run->completed_at,
            'code_revision' => $run->code_revision,
            'controls' => $run->controls,
            'comparison' => $run->comparison,
            'results' => $run->results->map(fn (AnalysisCheckResult $result) => [
                'finding_key' => $result->finding_key,
                'domain' => $result->domain,
                'technical_state' => $result->technical_state,
                'payload' => $result->payload,
            ])->all(),
        ];
    }

    /** @param array<string,array<string,mixed>> $controls @param list<array<string,mixed>> $results */
    private function compare(array $controls, array $results): array
    {
        $previous = AnalysisCheckRun::query()
            ->where('scope', self::SCOPE)
            ->where('status', AnalysisCheckRun::STATUS_COMPLETED)
            ->latest('completed_at')
            ->with('results')
            ->first();

        if ($previous === null) {
            return ['comparable' => false, 'reason' => 'Nessuna esecuzione precedente completata.', 'new' => [], 'persistent' => [], 'resolved' => [], 'unverified' => []];
        }

        $previousControls = $previous->controls ?? [];
        $currentByKey = collect($results)->keyBy('finding_key');
        $previousByKey = $previous->results->keyBy('finding_key');
        $new = [];
        $persistent = [];
        $resolved = [];
        $unverified = [];

        foreach ($currentByKey as $key => $result) {
            $domain = $result['domain'];
            if (! $this->isComparableDomain($domain, $controls, $previousControls)) {
                $unverified[] = $key;

                continue;
            }

            if ($previousByKey->has($key)) {
                $persistent[] = $key;
            } else {
                $new[] = $key;
            }
        }

        foreach ($previousByKey as $key => $result) {
            $domain = $result->domain;
            if (! $this->isComparableDomain($domain, $controls, $previousControls)) {
                $unverified[] = $key;

                continue;
            }

            if (! $currentByKey->has($key)) {
                $resolved[] = $key;
            }
        }

        return [
            'comparable' => $unverified === [],
            'reason' => $unverified === [] ? null : 'Uno o più controlli non sono confrontabili; nessun finding di quei domini è risolto automaticamente.',
            'new' => array_values(array_unique($new)),
            'persistent' => array_values(array_unique($persistent)),
            'resolved' => array_values(array_unique($resolved)),
            'unverified' => array_values(array_unique($unverified)),
        ];
    }

    /** @param array<string,array<string,mixed>> $current @param array<string,array<string,mixed>> $previous */
    private function isComparableDomain(string $domain, array $current, array $previous): bool
    {
        return ($current[$domain]['status'] ?? null) === 'completed'
            && ($previous[$domain]['status'] ?? null) === 'completed';
    }

    private function codeRevision(): ?string
    {
        $revision = trim((string) @file_get_contents(base_path('REVISION')));

        return preg_match('/^[a-f0-9]{40}$/i', $revision) === 1 ? $revision : null;
    }

    private function safeError(Throwable $exception): string
    {
        return class_basename($exception).': '.$exception->getMessage();
    }
}
