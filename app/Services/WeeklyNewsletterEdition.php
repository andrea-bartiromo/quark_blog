<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleView;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class WeeklyNewsletterEdition
{
    /** Select public content once, with deterministic ordering and explicit fallbacks. */
    public function build(): array
    {
        $views = ArticleView::query()
            ->select('article_id')
            ->selectRaw('COUNT(*) AS weekly_views')
            ->where('viewed_at', '>=', now()->subDays(7))
            ->where('viewed_at', '<=', now())
            ->groupBy('article_id');

        $top = Article::published()
            ->reorder()
            ->joinSub($views, 'newsletter_views', function ($join) {
                $join->on('articles.id', '=', 'newsletter_views.article_id');
            })
            ->select('articles.*')
            ->orderByDesc('newsletter_views.weekly_views')
            ->orderByDesc('articles.published_at')
            ->orderByDesc('articles.id')
            ->limit(3)
            ->get();

        $reasons = array_fill_keys($top->modelKeys(), 'weekly_views');

        if ($top->count() < 3) {
            $fallback = Article::published()
                ->reorder()
                ->whereNotIn('id', $top->modelKeys())
                ->orderByDesc('views')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(3 - $top->count())
                ->get();

            foreach ($fallback as $article) {
                $reasons[$article->id] = 'lifetime_fallback';
            }

            $top = $top->merge($fallback);
        }

        $latest = Article::published()
            ->reorder()
            ->whereNotIn('id', $top->modelKeys())
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(2)
            ->get();

        foreach ($latest as $article) {
            $reasons[$article->id] = 'latest';
        }

        $categories = Category::options(false);

        return [
            'version' => 1,
            'week' => now()->startOfWeek()->format('Y-m-d'),
            'articles' => $top->merge($latest)->map(fn (Article $article) => [
                'id' => (int) $article->id,
                'slug' => (string) $article->slug,
                'title' => (string) $article->title,
                'excerpt' => (string) $article->excerpt,
                'category' => (string) $article->category,
                'category_label' => (string) ($categories[$article->category] ?? $article->category),
                'cover_image' => (string) $article->cover_image,
                'selection_reason' => $reasons[$article->id],
            ])->values()->all(),
        ];
    }

    public function fingerprint(array $edition): string
    {
        return hash('sha256', json_encode($edition, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    public function isValid(?array $edition, ?string $week = null): bool
    {
        if (($edition['version'] ?? null) !== 1
            || ($edition['week'] ?? null) !== ($week ?? now()->startOfWeek()->format('Y-m-d'))
            || ! is_array($edition['articles'] ?? null)
            || ! array_is_list($edition['articles'])
            || count($edition['articles']) < 1
            || count($edition['articles']) > 5) {
            return false;
        }

        $ids = [];

        foreach ($edition['articles'] as $article) {
            if (! is_array($article) || ! is_int($article['id'] ?? null) || $article['id'] < 1) {
                return false;
            }

            foreach (['slug', 'title', 'excerpt', 'category', 'category_label', 'cover_image', 'selection_reason'] as $field) {
                if (! is_string($article[$field] ?? null)) {
                    return false;
                }
            }

            if (trim($article['title']) === '' || trim($article['slug']) === '' || in_array($article['id'], $ids, true)) {
                return false;
            }

            $ids[] = $article['id'];
        }

        return true;
    }

    public function articlesArePublic(Collection $articles): bool
    {
        return $articles->isNotEmpty()
            && Article::published()->whereIn('id', $articles->modelKeys())->count() === $articles->count();
    }

    /** Hydrate frozen presentation fields without writing article models. */
    public function articles(array $edition, ?string $week = null): Collection
    {
        return $this->isValid($edition, $week) ? Article::hydrate($edition['articles']) : new Collection;
    }
}
