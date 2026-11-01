<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Services\ArticleLinkInsertionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeRedirectedArticleLinks extends Command
{
    protected $signature = 'content:normalize-redirected-article-links
        {--apply : Applica le sostituzioni; senza questa opzione è un dry-run}
        {--article= : Limita l’operazione a un singolo articolo (ID)}
        {--json : Restituisce il risultato in formato JSON}';

    protected $description = 'Normalizza gli href /articolo/{vecchio-slug} risolti da redirect storici (dry-run per default)';

    public function handle(ArticleLinkInsertionService $linkService): int
    {
        $apply = (bool) $this->option('apply');
        $articleId = $this->option('article') !== null ? (int) $this->option('article') : null;
        $redirects = $this->redirects();

        $query = Article::query()->select(['id', 'title', 'slug', 'body']);

        if ($articleId !== null) {
            $query->whereKey($articleId);
        }

        $analyses = [];

        foreach ($query->orderBy('id')->cursor() as $article) {
            $normalization = $linkService->normalizeRedirectedArticleLinks((string) $article->body, $redirects);

            $analyses[] = [
                'article_id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'body' => (string) $article->body,
                'replacements' => $normalization['replacements'],
            ];
        }

        $summary = [
            'articles_analyzed' => count($analyses),
            'candidate_articles' => count(array_filter($analyses, fn (array $analysis) => $analysis['replacements'] !== [])),
            'candidate_hrefs' => array_sum(array_map(
                fn (array $analysis) => array_sum(array_column($analysis['replacements'], 'count')),
                $analyses
            )),
            'updated_hrefs' => 0,
        ];

        if ($apply && $summary['candidate_articles'] > 0) {
            $summary['updated_hrefs'] = DB::transaction(function () use ($analyses, $redirects, $linkService): int {
                $updatedHrefs = 0;

                foreach ($analyses as $analysis) {
                    if ($analysis['replacements'] === []) {
                        continue;
                    }

                    $article = Article::query()->lockForUpdate()->find($analysis['article_id']);

                    if ($article === null) {
                        continue;
                    }

                    $normalization = $linkService->normalizeRedirectedArticleLinks((string) $article->body, $redirects);

                    if ($normalization['body'] === $article->body) {
                        continue;
                    }

                    DB::table('articles')
                        ->where('id', $article->id)
                        ->update(['body' => $normalization['body']]);
                    $updatedHrefs += array_sum(array_column($normalization['replacements'], 'count'));
                }

                return $updatedHrefs;
            });
        }

        $candidates = array_values(array_filter(
            $analyses,
            fn (array $analysis) => $analysis['replacements'] !== []
        ));

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'dry_run' => ! $apply,
                'summary' => $summary,
                'candidates' => array_map(fn (array $analysis) => [
                    'article' => [
                        'id' => $analysis['article_id'],
                        'title' => $analysis['title'],
                        'slug' => $analysis['slug'],
                    ],
                    'replacements' => $analysis['replacements'],
                ], $candidates),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->line($apply ? 'Applicazione normalizzazione redirect interni.' : 'Dry-run normalizzazione redirect interni (nessuna scrittura).');

        foreach ($candidates as $candidate) {
            foreach ($candidate['replacements'] as $replacement) {
                $this->line(sprintf(
                    '#%d %s: %s → %s (%d href sostituibili)',
                    $candidate['article_id'],
                    $candidate['slug'],
                    $replacement['old_slug'],
                    $replacement['current_slug'],
                    $replacement['count'],
                ));
            }
        }

        $this->newLine();
        $this->line('Articoli analizzati: '.$summary['articles_analyzed']);
        $this->line('Articoli candidati: '.$summary['candidate_articles']);
        $this->line('Href candidati: '.$summary['candidate_hrefs']);
        $this->line('Href aggiornati: '.$summary['updated_hrefs']);

        return self::SUCCESS;
    }

    /**
     * @return array<string, string>
     */
    private function redirects(): array
    {
        return ArticleSlugRedirect::query()
            ->with('article:id,slug')
            ->get()
            ->filter(fn (ArticleSlugRedirect $redirect) => $redirect->article !== null
                && $redirect->old_slug !== $redirect->article->slug)
            ->mapWithKeys(fn (ArticleSlugRedirect $redirect) => [
                $redirect->old_slug => $redirect->article->slug,
            ])
            ->all();
    }
}
