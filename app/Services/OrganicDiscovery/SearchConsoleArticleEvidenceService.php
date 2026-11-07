<?php

namespace App\Services\OrganicDiscovery;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Models\SearchConsoleImportCoverage;
use App\Models\SearchConsolePage;
use App\Models\SearchConsoleQuery;
use App\Services\SearchConsole\SearchConsoleImportCoverageService;
use Illuminate\Support\Collection;

/** Read-only evidence: no query/page inference and no metric aggregation. */
class SearchConsoleArticleEvidenceService
{
    public function __construct(private readonly SearchConsoleImportCoverageService $coverage) {}

    /**
     * @param  Collection<int, Article>  $articles Public articles already selected by the audit.
     * @return array{period:?array, by_article:Collection}
     */
    public function forArticles(Collection $articles): array
    {
        $property = $this->coverage->resolveProperty(null);
        // Query rows have no property column. Coverage supplies the verified
        // batch/period/device ownership; unscoped legacy rows are not evidence.
        $queries = SearchConsoleQuery::query()->where('device', SearchConsoleQuery::DEVICE_ALL)
            ->whereIn('import_batch', SearchConsoleImportCoverage::query()
                ->select('import_batch')
                ->where('property', $property)
                ->where('device', SearchConsoleQuery::DEVICE_ALL)
                ->whereIn('report_type', [
                    SearchConsoleImportCoverage::REPORT_TYPE_QUERY_ONLY,
                    SearchConsoleImportCoverage::REPORT_TYPE_QUERY_PAGE,
                ])
                ->whereRaw('DATE(search_console_import_coverage.period_start) = DATE(search_console_queries.period_start)')
                ->whereRaw('DATE(search_console_import_coverage.period_end) = DATE(search_console_queries.period_end)'));
        $pages = SearchConsolePage::query()
            ->where('device', SearchConsoleQuery::DEVICE_ALL)
            ->where('report_type', SearchConsolePage::REPORT_TYPE_PAGE_ONLY)
            ->where('property', $property);

        // Select one common latest interval. Never reuse older evidence when
        // a more recent aggregate export exists in either source.
        $period = collect([
            (clone $queries)->orderByDesc('period_end')->orderByDesc('period_start')->first(['period_start', 'period_end']),
            (clone $pages)->orderByDesc('period_end')->orderByDesc('period_start')->first(['period_start', 'period_end']),
        ])->filter()->map(fn ($row) => [
            'period_start' => $row->period_start->toDateString(),
            'period_end' => $row->period_end->toDateString(),
        ])->sortByDesc(fn (array $p) => $p['period_end'].'|'.$p['period_start'])->first();

        $evidence = collect();
        if ($period === null) {
            return ['period' => null, 'by_article' => $evidence];
        }

        $ids = $articles->pluck('id')->flip();
        foreach (['queries', 'pages'] as $name) {
            $$name = $$name->whereDate('period_start', $period['period_start'])
                ->whereDate('period_end', $period['period_end']);
        }

        foreach ($queries->whereNotNull('article_id')->distinct()->pluck('article_id') as $id) {
            if ($ids->has($id)) {
                $evidence->put($id, ['query_page']);
            }
        }

        $slugIds = $articles->pluck('id', 'slug');
        $redirectIds = ArticleSlugRedirect::query()->whereIn('article_id', $articles->pluck('id'))
            ->pluck('article_id', 'old_slug');
        foreach ($pages->distinct()->pluck('page_url') as $url) {
            $slug = $this->localArticleSlug($url);
            $id = $slug === null ? null : ($slugIds->get($slug) ?? $redirectIds->get($slug));
            if ($id !== null) {
                $evidence->put($id, array_values(array_unique([
                    ...$evidence->get($id, []), 'page_only',
                ])));
            }
        }

        return ['period' => $period, 'by_article' => $evidence];
    }

    private function localArticleSlug(string $url): ?string
    {
        $parts = parse_url($url);
        $site = parse_url((string) config('app.url'));
        if (! is_array($parts) || ! is_array($site)
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($site['host'])
            || strtolower($parts['host'] ?? '') !== strtolower($site['host'])
            || ($parts['port'] ?? null) !== ($site['port'] ?? null)
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || preg_match('#^/articolo/([^/]+)/?$#', $parts['path'] ?? '', $match) !== 1) {
            return null;
        }

        $slug = rawurldecode($match[1]);

        return str_contains($slug, '/') || str_contains($slug, '\\') ? null : $slug;
    }
}
