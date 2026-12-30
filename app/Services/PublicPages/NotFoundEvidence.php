<?php

namespace App\Services\PublicPages;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ArticleSlugRedirect;
use App\Models\NotFoundHit;
use App\Services\LinkHealth\ArticleLinkExtractor;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class NotFoundEvidence
{
    public const VERIFIED = 'Verificato';

    public const REVIEW = 'Da verificare';

    public const RECOVERED = 'Rientrato';

    public function __construct(
        private readonly InProcessPageFetcher $fetcher,
        private readonly ArticleLinkExtractor $links,
        private readonly PublicPageInventory $inventory,
    ) {}

    /** @param list<string> $paths */
    public function articleSourcesFor(array $paths, int $articleLimit = 50): array
    {
        if ($paths === []) {
            return [];
        }

        $wanted = array_fill_keys($paths, true);
        $sources = [];
        foreach (Article::published()->limit($articleLimit)->get(['slug', 'body']) as $article) {
            $source = route('articolo', $article->slug, false);
            foreach ($this->links->extract($article->body) as $link) {
                $href = $this->localPath($link['url'], $source);
                $path = $href !== null ? parse_url($href, PHP_URL_PATH) : null;
                if (isset($wanted[$path]) && count($sources[$path] ?? []) < 3) {
                    $sources[$path][$source] = $source;
                }
            }
        }

        return $sources;
    }

    public function inspect(NotFoundHit $hit, array $candidateSources = []): array
    {
        $path = $hit->path;
        $slug = $this->articleSlug($path);
        $source = $this->localPath($hit->last_referer);
        $row = [
            'classification' => self::REVIEW,
            'proof' => 'Nessun collegamento pubblico attivo o storico dello slug verificato.',
            'source' => null,
            'source_article' => null,
            'href' => null,
            'http_status' => null,
            'checked_at' => null,
        ];

        $category = match (true) {
            preg_match('~^/(?:admin|redazione|__health|up)(?:/|$)~i', $path) === 1 => 'Controllo interno',
            preg_match('~^/(?:favicon\\.ico|apple-touch-icon[^/]*|robots\\.txt|ads\\.txt|manifest\\.webmanifest|\\.well-known/(?:security\\.txt|assetlinks\\.json))$~i', $path) === 1 => 'Endpoint facoltativo',
            preg_match('~(?:^|/)(?:\\.env[^/]*|\\.git|wp-admin|wp-login\\.php|xmlrpc\\.php|phpmyadmin)(?:/|$)~i', $path) === 1 => 'Richiesta tecnica',
            default => null,
        };

        if ($category !== null) {
            return [...$row, 'classification' => $category, 'proof' => 'Classificazione basata sul percorso richiesto.'];
        }

        $redirect = $slug !== null ? ArticleSlugRedirect::where('old_slug', $slug)->first() : null;
        $article = $slug !== null ? Article::where('slug', $slug)->first() : null;
        $expected = $redirect?->article;
        if ($article?->isScheduled() || ($article === null && $expected?->isScheduled())) {
            return [...$row, 'classification' => 'Articolo programmato', 'proof' => 'Destinazione programmata e ancora non pubblica.'];
        }

        $response = $this->probe($path);
        if ($response === null) {
            return $row;
        }

        $row['http_status'] = $response->getStatusCode();
        $row['checked_at'] = now();

        foreach (array_unique(array_filter([$source, ...$candidateSources])) as $source) {
            $sourceResponse = $this->probe($source, allowMissing: false);

            if ($sourceResponse?->getStatusCode() === 200) {
                foreach ($this->links->extract((string) $sourceResponse->getContent()) as $link) {
                    $href = $this->localPath($link['url'], $source);
                    if ($href === null || parse_url($href, PHP_URL_PATH) !== $path) {
                        continue;
                    }
                    $linkedResponse = $href === $path ? $response : $this->probe($href);
                    $sourceSlug = $this->articleSlug($source);
                    $row = [...$row,
                        'source' => $source,
                        'source_article' => $sourceSlug !== null ? Article::published()->where('slug', $sourceSlug)->value('id') : null,
                        'href' => $link['url'],
                        'http_status' => $linkedResponse?->getStatusCode(),
                        'proof' => 'Collegamento presente nell’HTML pubblico al momento del controllo.',
                    ];
                    break 2;
                }
            }
        }

        $historical = $slug !== null && ($article !== null || $redirect !== null || $row['http_status'] === 404)
            ? $this->publicRevisionForSlug($slug) : null;
        $occupant = $article ?? $expected;
        if ($occupant !== null && $historical && (int) $historical->article_id !== $occupant->id) {
            return [
                ...$row,
                'classification' => self::VERIFIED,
                'target_article' => $historical->article_id,
                'revision_id' => $historical->id,
                'collision_article' => $occupant->id,
                'proof' => "La revisione pubblica #{$historical->id} associa lo slug all’articolo #{$historical->article_id}. Il percorso è occupato dall’articolo #{$occupant->id}.",
            ];
        }

        if ($expected !== null && Article::published()->whereKey($expected->id)->exists()) {
            $row['target_article'] = $expected->id;
            $row['proof'] = ($row['source'] ? $row['proof'].' ' : '')."Registro redirect: lo slug appartiene all’articolo #{$expected->id}.";
            $target = route('articolo', $expected->slug);
            $row['classification'] = $response->getStatusCode() === 301
                && $response->headers->get('Location') === $target
                && $this->probe($this->localPath($target))?->getStatusCode() === 200
                ? self::RECOVERED
                : self::VERIFIED;

            return $row;
        }

        if ($redirect === null && $article === null && $historical && $row['http_status'] === 404) {
            $row['target_article'] = $historical->article_id;
            $row['revision_id'] = $historical->id;
            $row['classification'] = self::VERIFIED;
            $row['proof'] = ($row['source'] ? $row['proof'].' ' : '')."Revisione pubblica #{$historical->id}: lo slug apparteneva all’articolo #{$historical->article_id}.";

            return $row;
        }

        if ($row['http_status'] === 200 && ($row['source'] !== null || $article !== null)) {
            return [...$row, 'classification' => self::RECOVERED, 'proof' => $row['source'] !== null
                ? $row['proof'].' La destinazione risponde HTTP 200.'
                : 'Lo slug corrente dell’articolo risponde HTTP 200.'];
        }

        if ($row['http_status'] === 404 && $row['source'] !== null) {
            $row['classification'] = self::VERIFIED;
        }

        return $row;
    }

    private function publicRevisionForSlug(string $slug): ?ArticleRevision
    {
        $history = ArticleRevision::where('slug', $slug)
            ->where('status', Article::STATUS_PUBLISHED)
            ->whereColumn('published_at', '<=', 'created_at')
            ->latest('id')->get(['id', 'slug', 'article_id'])
            ->filter(fn (ArticleRevision $revision) => $revision->slug === $slug);

        $revision = $history->first();

        return $history->pluck('article_id')->unique()->count() === 1
            && Article::published()->whereKey($revision->article_id)->exists() ? $revision : null;
    }

    public function articleSlug(string $path): ?string
    {
        return preg_match('~^/articolo/([a-z0-9][a-z0-9-]*)/?$~D', (string) parse_url($path, PHP_URL_PATH), $parts)
            ? $parts[1] : null;
    }

    public function localPath(?string $url, string $source = '/'): ?string
    {
        if (blank($url) || str_contains($url, '\\')) {
            return null;
        }

        try {
            $base = new Uri(route('home'));
            $uri = UriResolver::resolve(UriResolver::resolve($base, new Uri($source)), new Uri($url));
        } catch (\InvalidArgumentException) {
            return null;
        }

        if (! in_array($uri->getScheme(), ['http', 'https'], true)
            || $uri->getHost() !== $base->getHost() || $uri->getPort() !== $base->getPort()
            || $uri->getUserInfo() !== '') {
            return null;
        }

        $path = $uri->getPath() ?: '/';

        return $uri->getQuery() === '' ? $path : $path.'?'.$uri->getQuery();
    }

    public function probe(?string $path, bool $allowMissing = true): ?Response
    {
        if ($path === null || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        $url = rtrim(route('home'), '/').$path;
        try {
            $route = Route::getRoutes()->match(Request::create($url));
            if (! in_array($route->getName(), $this->inventory->publicRouteNames(), true)) {
                return null;
            }
        } catch (HttpExceptionInterface $exception) {
            if (! $allowMissing || $exception->getStatusCode() !== 404) {
                return null;
            }
        }

        try {
            return $this->fetcher->fetch($url);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
