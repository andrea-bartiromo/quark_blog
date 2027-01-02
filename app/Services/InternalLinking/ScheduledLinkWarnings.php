<?php

namespace App\Services\InternalLinking;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Services\ArticleLinkInsertionService;

class ScheduledLinkWarnings
{
    public function __construct(
        private readonly ArticleLinkInsertionService $links,
        private readonly InternalLinkTemporalEligibility $eligibility,
    ) {}

    public function forArticle(Article $source): array
    {
        return array_column($this->findingsForArticle($source), 'message');
    }

    public function findingsForArticle(Article $source): array
    {
        if ($source->published_at === null || (! $source->isScheduled() && ! $source->isPublished())) {
            return [];
        }

        $slugs = collect($this->links->internalArticleLinkOccurrences($source->body))
            ->pluck('slug')->unique()->values();

        if ($slugs->isEmpty()) {
            return [];
        }

        $direct = Article::whereIn('slug', $slugs)->get()->keyBy('slug');
        $redirects = ArticleSlugRedirect::with('article')->whereIn('old_slug', $slugs->diff($direct->keys()))->get()->keyBy('old_slug');

        return $slugs->mapWithKeys(fn (string $slug) => [$slug => $direct->get($slug) ?? $redirects->get($slug)?->article])
            ->filter(fn (?Article $target) => $target && $target->id !== $source->id
                && $target->isScheduled() && $target->published_at !== null
                && ! $this->eligibility->isTargetSafeForSource($source, $target))
            ->map(function (Article $target, string $slug) use ($source): array {
                $sourceDate = $source->published_at->copy()->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i T');
                $targetDate = $target->published_at->copy()->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i T');
                $timing = $source->isPublished() ? 'è già pubblico' : 'uscirà';

                return [
                    'slug' => $slug,
                    'target_id' => $target->id,
                    'source_at' => $source->published_at->toIso8601String(),
                    'target_at' => $target->published_at->toIso8601String(),
                    'message' => "«{$source->title}» {$timing} il {$sourceDate}. Il link verso «{$target->title}» sarà disponibile dopo la pubblicazione prevista il {$targetDate} (Europe/Rome).",
                ];
            })->values()->all();
    }
}
