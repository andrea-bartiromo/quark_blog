<?php

namespace App\Services\Analysis;

use App\Models\AnalysisCheckResult;
use App\Models\AnalysisCheckRun;
use App\Models\AuditFindingStatus;
use App\Models\Category;
use App\Models\ArticleSlugRedirect;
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

    public function __construct(private readonly PublicHealthDashboardService $publicHealth) {}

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

            $notFoundClassifications = $this->classifyNotFoundRows(
                $snapshot['domains']['not_found']['flagged'] ?? [],
                $snapshot['domains']['links']['flagged'] ?? [],
            );

            foreach (PublicHealthDashboardService::REAL_DOMAIN_KEYS as $domain) {
                foreach ($snapshot['domains'][$domain]['flagged'] ?? [] as $row) {
                    if ($domain === 'not_found') {
                        $row['classification'] = $notFoundClassifications[$row['finding_key']] ?? [
                            'state' => 'historical_unclassified',
                            'reason' => 'Nessuna prova locale di riferimento attuale, redirect o richiesta estranea.',
                        ];
                    }
                    $results[] = [
                        'finding_key' => $row['finding_key'],
                        'domain' => $domain,
                        'technical_state' => $domain === 'not_found'
                            ? 'inconclusive'
                            : AnalysisCheckResult::STATE_DETECTED,
                        'triage_status' => $row['status'] ?? AuditFindingStatus::STATUS_NEW,
                        'payload' => $row,
                    ];
                }

                $controls[$domain] = [
                    'status' => $domain === 'not_found' ? 'inconclusive' : 'completed',
                    'scope' => $this->domainScope($domain),
                    'limit' => $domain === 'not_found'
                        ? 'Registro storico: nessuna verifica HTTP viene eseguita in questa versione, quindi le richieste non sono considerate URL ancora rotti.'
                        : null,
                ];
            }

            $controls['performance'] = [
                'status' => 'excluded',
                'scope' => 'browser_audit_not_run',
                'limit' => 'Richiede lo script Node/browser dedicato; non è un audit PHP locale.',
            ];
            $controls['keyboard_navigation'] = [
                'status' => 'excluded',
                'scope' => 'browser_audit_not_run',
                'limit' => 'Richiede il test browser dedicato; non è eseguito dalla CLI.',
            ];
        } catch (Throwable $exception) {
            $controls['public_health'] = [
                'status' => 'failed',
                'scope' => 'public_health_snapshot',
                'limit' => $this->safeError($exception),
            ];
        }

        $previous = $this->latestCompletedRun();
        $comparison = $this->compare($controls, $results, $previous);
        $status = collect($controls)->contains(fn (array $control) => $control['status'] === 'failed')
            ? AnalysisCheckRun::STATUS_INCOMPLETE
            : AnalysisCheckRun::STATUS_COMPLETED;
        $observedAt = now();

        $results = $this->withObservationDates($results, $controls, $previous, $observedAt);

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
                'options' => ['external_http' => false, 'persistence' => 'diagnostic_only'],
                'controls' => $controls,
                'comparison' => $comparison,
                'status' => $status,
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);

            foreach ($results as $result) {
                $run->results()->create(Arr::only($result, [
                    'finding_key', 'domain', 'technical_state', 'payload',
                    'first_detected_at', 'last_detected_at',
                ]));
            }

            $report['run_id'] = $run->id;
        }

        return $report;
    }

    /** @return array<string,mixed>|null */
    public function latest(): ?array
    {
        $run = $this->latestCompletedRun();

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
                'first_detected_at' => $result->first_detected_at,
                'last_detected_at' => $result->last_detected_at,
            ])->all(),
        ];
    }

    /** @param array<string,array<string,mixed>> $controls @param list<array<string,mixed>> $results */
    private function compare(array $controls, array $results, ?AnalysisCheckRun $previous): array
    {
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

    /**
     * @param list<array<string,mixed>> $results
     * @param array<string,array<string,mixed>> $controls
     * @return list<array<string,mixed>>
     */
    private function withObservationDates(array $results, array $controls, ?AnalysisCheckRun $previous, mixed $observedAt): array
    {
        $previousByKey = $previous?->results->keyBy('finding_key') ?? collect();
        $previousControls = $previous?->controls ?? [];

        return array_map(function (array $result) use ($previousByKey, $previousControls, $controls, $observedAt): array {
            $prior = $previousByKey->get($result['finding_key']);
            $comparable = $prior !== null && $this->isComparableDomain($result['domain'], $controls, $previousControls);

            $result['first_detected_at'] = $comparable
                ? ($prior->first_detected_at ?? $prior->created_at)
                : $observedAt;
            $result['last_detected_at'] = $observedAt;

            return $result;
        }, $results);
    }

    /** @param array<string,array<string,mixed>> $current @param array<string,array<string,mixed>> $previous */
    private function isComparableDomain(string $domain, array $current, array $previous): bool
    {
        return ($current[$domain]['status'] ?? null) === 'completed'
            && ($previous[$domain]['status'] ?? null) === 'completed'
            && ($current[$domain]['scope'] ?? null) === ($previous[$domain]['scope'] ?? null);
    }

    private function latestCompletedRun(): ?AnalysisCheckRun
    {
        return AnalysisCheckRun::query()
            ->where('scope', self::SCOPE)
            ->where('status', AnalysisCheckRun::STATUS_COMPLETED)
            ->latest('completed_at')
            ->with('results')
            ->first();
    }

    /**
     * Classifies historic 404 rows with evidence already available locally.
     *
     * This never performs HTTP verification and therefore never turns an
     * historic path into a technically resolved finding.
     *
     * @param list<array<string,mixed>> $notFoundRows
     * @param list<array<string,mixed>> $linkRows
     * @return array<string,array{state:string,reason:string}>
     */
    private function classifyNotFoundRows(array $notFoundRows, array $linkRows): array
    {
        $redirectableSlugs = collect($notFoundRows)
            ->map(fn (array $row) => $this->articleSlugFromPath((string) ($row['path'] ?? '')))
            ->filter()
            ->unique()
            ->values();

        $categoryStates = $this->categoryStatesForPaths($notFoundRows);

        $redirects = ArticleSlugRedirect::query()
            ->whereIn('old_slug', $redirectableSlugs)
            ->pluck('old_slug')
            ->flip();

        $currentInternalPaths = collect($linkRows)
            ->map(fn (array $row) => parse_url((string) ($row['url'] ?? ''), PHP_URL_PATH))
            ->filter()
            ->map(fn (string $path) => '/'.ltrim($path, '/'))
            ->flip();

        return collect($notFoundRows)->mapWithKeys(function (array $row) use ($categoryStates, $redirects, $currentInternalPaths): array {
            $path = '/'.ltrim((string) ($row['path'] ?? ''), '/');
            $slug = $this->articleSlugFromPath($path);

            if (isset($categoryStates[$path])) {
                return [$row['finding_key'] => $categoryStates[$path]];
            }

            if ($this->isPublicStaticAsset($path)) {
                return [$row['finding_key'] => [
                    'state' => 'local_asset_present',
                    'reason' => 'La risorsa statica esiste nel document root locale; questo non verifica una risposta HTTP e il record resta storico.',
                ]];
            }

            if ($currentInternalPaths->has($path)) {
                return [$row['finding_key'] => [
                    'state' => 'currently_referenced',
                    'reason' => 'Lo stesso percorso compare nel controllo locale dei collegamenti interni.',
                ]];
            }

            if ($slug !== null && $redirects->has($slug)) {
                return [$row['finding_key'] => [
                    'state' => 'historical_redirect_available',
                    'reason' => 'Il vecchio slug è gestito localmente da un redirect; il record resta storico, non una nuova verifica HTTP.',
                ]];
            }

            if ($this->isStrayRequestPath($path)) {
                return [$row['finding_key'] => [
                    'state' => 'stray_request',
                    'reason' => 'Il percorso corrisponde a una firma esplicita di richiesta estranea; non viene ignorato automaticamente.',
                ]];
            }

            return [$row['finding_key'] => [
                'state' => 'historical_unclassified',
                'reason' => 'Registro storico senza prova locale di riferimento attuale o di richiesta estranea.',
            ]];
        })->all();
    }

    /**
     * @param list<array<string,mixed>> $rows
     * @return array<string,array{state:string,reason:string}>
     */
    private function categoryStatesForPaths(array $rows): array
    {
        $slugs = collect($rows)
            ->map(fn (array $row) => $this->categorySlugFromPath((string) ($row['path'] ?? '')))
            ->filter()
            ->unique()
            ->values();

        if ($slugs->isEmpty()) {
            return [];
        }

        return Category::query()
            ->whereIn('slug', $slugs)
            ->get(['slug', 'status', 'is_active', 'published_at'])
            ->mapWithKeys(function (Category $category): array {
                $path = '/categoria/'.$category->slug;

                if ($category->isPubliclyVisible()) {
                    return [$path => [
                        'state' => 'public_by_local_policy',
                        'reason' => 'La categoria è pubblicamente visibile secondo la policy locale; questo non verifica una risposta HTTP e il record resta storico.',
                    ]];
                }

                if ($category->status === Category::STATUS_SCHEDULED
                    && $category->is_active
                    && $category->published_at?->isFuture()) {
                    return [$path => [
                        'state' => 'expected_scheduled_category',
                        'reason' => 'Categoria programmata per il futuro: il 404 attuale è atteso e non richiede pubblicazione anticipata.',
                    ]];
                }

                return [$path => [
                    'state' => 'historical_unclassified',
                    'reason' => 'La categoria non è pubblicamente visibile; serve una decisione editoriale esplicita.',
                ]];
            })
            ->all();
    }

    private function categorySlugFromPath(string $path): ?string
    {
        if (preg_match('~^/categoria/([^/?#]+)$~', $path, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    private function isPublicStaticAsset(string $path): bool
    {
        if (! str_starts_with($path, '/assets/img/') || str_contains($path, '..')) {
            return false;
        }

        return is_file(public_path(ltrim($path, '/')));
    }

    private function articleSlugFromPath(string $path): ?string
    {
        if (preg_match('~^/articolo/([^/?#]+)$~', $path, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    private function isStrayRequestPath(string $path): bool
    {
        return in_array($path, ['/.env', '/.git/config', '/wp-login.php', '/xmlrpc.php'], true)
            || str_starts_with($path, '/wp-admin/');
    }

    private function domainScope(string $domain): string
    {
        return match ($domain) {
            'links' => 'local_links_only_limit_50_no_external_http',
            'not_found' => 'historical_registry_only_no_http_verification',
            default => 'public_health_local_'.$domain.'_v1',
        };
    }

    private function codeRevision(): ?string
    {
        $revision = trim((string) @file_get_contents(base_path('REVISION')));

        return preg_match('/^[a-f0-9]{40}$/i', $revision) === 1 ? $revision : null;
    }

    private function safeError(Throwable $exception): string
    {
        return 'Il controllo non è stato completato per un errore tecnico; i dettagli non sono inclusi nel report.';
    }
}
