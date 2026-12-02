<?php

namespace App\Services;

use App\Models\Article;
use App\Services\EditorialQuality\EditorialQualityChecker;
use Illuminate\Support\Collection;

/** Read-only source radar aligned with the public presentation contract. */
class ContentSourcesRadarService
{
    public function __construct(
        private readonly ArticleSourcesPresentation $presentation,
        private readonly EditorialQualityChecker $qualityChecker,
    ) {}

    /**
     * @return array{
     *     total_published_articles: int,
     *     articles_with_sources: int,
     *     articles_without_sources: int,
     *     articles_with_only_text_sources: int,
     *     articles_with_body_only_sources: int,
     *     distinct_domains: int,
     *     top_domains: array<int, array{domain: string, article_count: int}>,
     * }
     */
    public function report(): array
    {
        $articles = Article::published()->get(['id', 'primary_sources', 'body']);

        $articlesWithSources = 0;
        $articlesWithoutSources = 0;
        $articlesWithOnlyTextSources = 0;
        $articlesWithBodyOnlySources = 0;

        /** @var Collection<string, int> $domainArticleCounts */
        $domainArticleCounts = collect();

        foreach ($articles as $article) {
            $presentation = $this->presentation->resolve($article->body, $article->primary_sources);
            $items = $presentation['items'];
            $hasManual = $presentation['has_manual_section'];
            $bodyUrls = $presentation['body_link_urls'];

            if ($hasManual && $items === [] && $bodyUrls === []) {
                $articlesWithSources++;
                $articlesWithBodyOnlySources++;

                continue;
            }

            if ($items !== [] || $bodyUrls !== []) {
                $articlesWithSources++;

                // Domini deduplicati PER ARTICOLO prima di contare: un
                // articolo che cita lo stesso dominio tre volte non deve
                // pesare tre volte quanto tre articoli che lo citano una
                // volta ciascuno — il radar misura quanti articoli
                // DISTINTI si appoggiano a un dominio, non il numero
                // grezzo di righe, altrimenti un solo articolo con
                // citazioni ripetute distorcerebbe la classifica.
                $domainsInThisArticle = collect($items)
                    ->filter(fn (array $item) => $item['type'] === 'link' && $item['url'] !== null)
                    ->pluck('url')
                    ->merge($bodyUrls)
                    ->map(fn (string $url) => $this->normalizedDomain($url))
                    ->filter()
                    ->unique();

                if ($hasManual && $items === []) {
                    $articlesWithBodyOnlySources++;
                }

                if (! $hasManual && $domainsInThisArticle->isEmpty()) {
                    $articlesWithOnlyTextSources++;
                }

                foreach ($domainsInThisArticle as $domain) {
                    $domainArticleCounts->put($domain, ($domainArticleCounts->get($domain, 0)) + 1);
                }

                continue;
            }

            // Priorità 3 (stessa di sourcesCheck()): primary_sources
            // vuoto, nessuna heading manuale — resta il caso legacy del
            // testo libero dopo "---" nel corpo.
            if ($this->qualityChecker->hasDelimitedSourcesSection((string) $article->body)) {
                $articlesWithSources++;
                $articlesWithBodyOnlySources++;

                continue;
            }

            $articlesWithoutSources++;
        }

        $topDomains = $domainArticleCounts
            ->sortDesc()
            ->take(20)
            ->map(fn (int $count, string $domain) => ['domain' => $domain, 'article_count' => $count])
            ->values()
            ->all();

        return [
            'total_published_articles' => $articles->count(),
            'articles_with_sources' => $articlesWithSources,
            'articles_without_sources' => $articlesWithoutSources,
            'articles_with_only_text_sources' => $articlesWithOnlyTextSources,
            'articles_with_body_only_sources' => $articlesWithBodyOnlySources,
            'distinct_domains' => $domainArticleCounts->count(),
            'top_domains' => $topDomains,
        ];
    }

    /**
     * Normalizza un host per il conteggio: minuscolo, senza il prefisso
     * "www." (altrimenti "www.nature.com" e "nature.com" verrebbero
     * contati come due domini distinti). Un URL malformato (già escluso
     * a monte da ArticlePrimarySourcesParser, ma qui per difesa) produce
     * host null, filtrato dal chiamante.
     */
    private function normalizedDomain(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = mb_strtolower($host, 'UTF-8');

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }
}
