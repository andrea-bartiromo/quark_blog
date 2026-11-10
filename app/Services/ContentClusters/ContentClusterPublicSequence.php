<?php

namespace App\Services\ContentClusters;

use App\Models\Article;
use App\Models\ContentCluster;
use Illuminate\Support\Collection;

/**
 * Single source of truth for the publicly traversable guided steps of a
 * Percorso, plus its independently eligible further reading.
 *
 * Editorial order is authoritative only for memberships whose role is step:
 * the sequence stops at the first step that does not satisfy
 * Article::published(). Further reading never blocks that prefix and is
 * individually filtered through the same Article::published() policy.
 */
class ContentClusterPublicSequence
{
    /**
     * @param  Collection<int, ContentCluster>  $clusters
     * @return Collection<int, array{articles:Collection<int,Article>,further_reading:Collection<int,Article>,has_hidden_remainder:bool}>
     */
    public function resolvePage(\Illuminate\Database\Eloquent\Collection $clusters): Collection
    {
        if ($clusters->isEmpty()) {
            return collect();
        }

        $clusters->loadMissing([
            'articles' => fn ($query) => $query->select([
                'articles.id',
                'articles.title',
                'articles.slug',
                'articles.status',
                'articles.published_at',
                'articles.read_minutes',
                'articles.excerpt',
                'articles.category',
                'articles.cover_image',
            ]),
        ]);

        $memberIds = $clusters
            ->flatMap(fn (ContentCluster $cluster) => $cluster->articles->pluck('id'))
            ->unique()
            ->values();

        $publishedIds = $memberIds->isEmpty()
            ? collect()
            : Article::query()->published()->whereIn('id', $memberIds)->pluck('id');

        return $clusters->mapWithKeys(fn (ContentCluster $cluster) => [
            $cluster->id => $this->resolveFromOrder($cluster->articles->values(), $publishedIds),
        ]);
    }

    /**
     * @return array{articles:Collection<int,Article>,further_reading:Collection<int,Article>,has_hidden_remainder:bool}
     */
    public function resolve(ContentCluster $cluster): array
    {
        $ordered = $cluster->articles()->get();

        if ($ordered->isEmpty()) {
            return $this->emptyResult();
        }

        $publishedIds = Article::query()
            ->published()
            ->whereIn('id', $ordered->pluck('id'))
            ->pluck('id');

        return $this->fromOrdered($ordered, $publishedIds);
    }

    /**
     * @param  Collection<int, int|string>  $publishedArticleIds
     * @return array{articles:Collection<int,Article>,further_reading:Collection<int,Article>,has_hidden_remainder:bool}
     */
    public function resolveLoaded(ContentCluster $cluster, Collection $publishedArticleIds): array
    {
        $ordered = $cluster->relationLoaded('articles')
            ? $cluster->articles
                ->sortBy(fn (Article $article) => [$article->pivot?->position ?? PHP_INT_MAX, $article->id])
                ->values()
            : $cluster->articles()->get();

        if ($ordered->isEmpty()) {
            return $this->emptyResult();
        }

        return $this->fromOrdered($ordered, $publishedArticleIds);
    }

    /**
     * @param  Collection<int, Article>  $orderedArticles
     * @param  Collection<int, int|string>  $publishedArticleIds
     * @return array{articles:Collection<int,Article>,further_reading:Collection<int,Article>,has_hidden_remainder:bool}
     */
    public function resolveFromOrder(Collection $orderedArticles, Collection $publishedArticleIds): array
    {
        if ($orderedArticles->isEmpty()) {
            return $this->emptyResult();
        }

        return $this->fromOrdered($orderedArticles, $publishedArticleIds);
    }

    /**
     * @param  Collection<int, Article>  $ordered
     * @param  Collection<int, int|string>  $publishedArticleIds
     * @return array{articles:Collection<int,Article>,further_reading:Collection<int,Article>,has_hidden_remainder:bool}
     */
    private function fromOrdered(Collection $ordered, Collection $publishedArticleIds): array
    {
        $publishedIds = $publishedArticleIds
            ->mapWithKeys(fn ($id) => [(int) $id => true]);

        $steps = $ordered->filter(fn (Article $article) => $this->isStep($article))->values();
        $furtherReading = $ordered
            ->filter(fn (Article $article) => ($article->pivot?->role ?? null) === ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING)
            ->filter(fn (Article $article) => $publishedIds->has((int) $article->id))
            ->values();

        $public = collect();
        $hasHiddenRemainder = false;

        foreach ($steps as $article) {
            if (! $publishedIds->has((int) $article->id)) {
                $hasHiddenRemainder = true;
                break;
            }

            $public->push($article);
        }

        return [
            'articles' => $public->values(),
            'further_reading' => $furtherReading,
            'has_hidden_remainder' => $hasHiddenRemainder,
        ];
    }

    private function isStep(Article $article): bool
    {
        return ($article->pivot?->role ?? ContentCluster::MEMBERSHIP_ROLE_STEP) === ContentCluster::MEMBERSHIP_ROLE_STEP;
    }

    /** @return array{articles:Collection<int,Article>,further_reading:Collection<int,Article>,has_hidden_remainder:bool} */
    private function emptyResult(): array
    {
        return [
            'articles' => collect(),
            'further_reading' => collect(),
            'has_hidden_remainder' => false,
        ];
    }
}
