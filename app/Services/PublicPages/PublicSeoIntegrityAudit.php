<?php

namespace App\Services\PublicPages;

/**
 * Audit read-only di integrità SEO per URL pubblici e documenti crawler.
 *
 * Compone l'audit delle pagine pubbliche esistente con robots.txt, sitemap
 * index, sitemap standard e News sitemap. Non modifica mai contenuti,
 * configurazione o stato applicativo.
 */
class PublicSeoIntegrityAudit
{
    public function __construct(
        private readonly PublicPageSeoAudit $pageAudit,
        private readonly InProcessPageFetcher $fetcher,
    ) {}

    /**
     * @return list<array{
     *     key: string,
     *     url: string|null,
     *     checked: bool,
     *     severity: 'P0'|'P1'|'P2'|null,
     *     findings: list<string>
     * }>
     */
    public function audit(): array
    {
        return [
            ...$this->pageResults(),
            $this->robotsResult(),
            $this->xmlResult('sitemap_index', '/sitemap-index.xml', 'sitemapindex', [
                '/sitemap.xml',
                '/news-sitemap.xml',
            ]),
            $this->xmlResult('sitemap', '/sitemap.xml', 'urlset'),
            $this->xmlResult('news_sitemap', '/news-sitemap.xml', 'urlset'),
        ];
    }

    /**
     * @return list<array{key: string, url: string|null, checked: bool, severity: 'P0'|'P1'|'P2'|null, findings: list<string>}>
     */
    private function pageResults(): array
    {
        return array_map(function (array $page): array {
            $findings = $page['findings'];
            $severity = null;

            if ($page['checked'] && $page['http_status'] !== 200) {
                $severity = 'P0';
            } elseif (collect($findings)->contains(fn (string $finding) => str_contains($finding, 'Canonical'))) {
                $severity = 'P0';
            } elseif ($findings !== []) {
                $severity = 'P1';
            } elseif (! $page['checked']) {
                $severity = 'P2';
                $findings[] = 'Nessun esempio pubblico disponibile: verifica rinviata.';
            }

            return [
                'key' => $page['key'],
                'url' => $page['sample_url'],
                'checked' => $page['checked'],
                'severity' => $severity,
                'findings' => $findings,
            ];
        }, $this->pageAudit->audit());
    }

    /**
     * @return array{key: string, url: string, checked: bool, severity: 'P0'|'P1'|null, findings: list<string>}
     */
    private function robotsResult(): array
    {
        $url = url('/robots.txt');
        $contents = @file_get_contents(public_path('robots.txt'));

        if ($contents === false) {
            return [
                'key' => 'robots',
                'url' => $url,
                'checked' => false,
                'severity' => 'P0',
                'findings' => ['robots.txt non presente nella public path.'],
            ];
        }

        $findings = [];
        if (! preg_match('/^User-agent:\s*\*/mi', $contents)) {
            $findings[] = 'robots.txt non dichiara una policy per User-agent: *.';
        }

        if (! preg_match('/^Sitemap:\s*'.preg_quote(url('/sitemap-index.xml'), '/').'\s*$/mi', $contents)) {
            $findings[] = 'robots.txt non punta al sitemap index dell’ambiente corrente.';
        }

        return [
            'key' => 'robots',
            'url' => $url,
            'checked' => true,
            'severity' => $findings === [] ? null : 'P1',
            'findings' => $findings,
        ];
    }

    /**
     * @param  list<string>  $expectedLocations
     * @return array{key: string, url: string, checked: bool, severity: 'P0'|'P1'|null, findings: list<string>}
     */
    private function xmlResult(string $key, string $path, string $expectedRoot, array $expectedLocations = []): array
    {
        $url = url($path);
        $response = $this->fetcher->fetch($url);

        if ($response->getStatusCode() !== 200) {
            return [
                'key' => $key,
                'url' => $url,
                'checked' => true,
                'severity' => 'P0',
                'findings' => ["Stato HTTP inatteso: {$response->getStatusCode()} (atteso 200)."],
            ];
        }

        $contents = (string) $response->getContent();
        $findings = [];

        if (! preg_match('/<'.$expectedRoot.'(?:\s|>)/', $contents)) {
            $findings[] = "Root XML <{$expectedRoot}> assente.";
        }

        foreach ($expectedLocations as $expectedLocation) {
            if (! str_contains($contents, url($expectedLocation))) {
                $findings[] = "URL atteso assente: {$expectedLocation}.";
            }
        }

        return [
            'key' => $key,
            'url' => $url,
            'checked' => true,
            'severity' => $findings === [] ? null : 'P1',
            'findings' => $findings,
        ];
    }
}
