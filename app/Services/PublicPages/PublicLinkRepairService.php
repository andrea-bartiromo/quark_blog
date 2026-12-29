<?php

namespace App\Services\PublicPages;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Models\AuditFindingStatus;
use App\Models\NotFoundHit;
use App\Models\PublicLinkRepair;
use App\Models\User;
use App\Services\ArticleLinkInsertionService;
use App\Services\ArticleRevisionService;
use App\Services\ArticleSlugLocks;
use App\Services\LinkHealth\ArticleLinkExtractor;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PublicLinkRepairService
{
    public function __construct(
        private readonly NotFoundEvidence $evidence,
        private readonly ArticleLinkInsertionService $links,
        private readonly ArticleLinkExtractor $extractor,
        private readonly ArticleRevisionService $revisions,
    ) {}

    public function plan(NotFoundHit $hit, array $row, bool $lock = false): ?array
    {
        if ($row['classification'] !== NotFoundEvidence::VERIFIED
            || $row['http_status'] !== 404 || empty($row['revision_id'])) {
            return null;
        }

        $slug = $this->evidence->articleSlug($hit->path);
        $sourceId = $row['source_article'];
        $articles = Article::published()->whereKey(array_values(array_unique(array_filter([$row['target_article'], $sourceId]))))
            ->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('id');
        $target = $articles->get($row['target_article']);
        if ($slug === null || $target === null) {
            return null;
        }

        if ($lock && $row['source'] === null) {
            app(ArticleSlugLocks::class)->acquire($target->getConnection(), $slug);
        }

        // Una lettura con lock vede le scritture confermate mentre il piano
        // attendeva gli articoli o lo slug, anche in REPEATABLE READ.
        $occupied = Article::where('slug', $slug)->when($lock, fn ($query) => $query->lockForUpdate());
        $aliases = ArticleSlugRedirect::whereIn('old_slug', [$slug, $target->slug])
            ->when($lock, fn ($query) => $query->lockForUpdate());

        if ($occupied->value('id') !== null || $aliases->value('id') !== null) {
            return null;
        }

        $targetPath = route('articolo', $target->slug, false);
        if ($this->evidence->probe($targetPath)?->getStatusCode() !== 200) {
            return null;
        }

        $source = $articles->get($sourceId);
        $kind = $row['source'] === null ? 'redirect' : 'link';
        $before = $row['href'];
        $after = null;
        $body = null;

        if ($kind === 'link') {
            if ($source === null || $source->id === $target->id) {
                return null;
            }

            $result = $this->links->normalizeRedirectedArticleLinks($source->body, [$slug => $target->slug]);
            if (array_sum(array_column($result['replacements'], 'count')) !== 1) {
                return null;
            }
            $oldLinks = array_column($this->extractor->extract($source->body), 'url');
            $newLinks = array_column($this->extractor->extract($result['body']), 'url');
            $index = array_search($before, $oldLinks, true);
            if ($index === false || ! isset($newLinks[$index]) || $newLinks[$index] === $before) {
                return null;
            }
            $after = $newLinks[$index];
            $body = $result['body'];
        }

        $plan = [
            'hit_id' => $hit->id,
            'kind' => $kind,
            'path' => $hit->path,
            'slug' => $slug,
            'target_id' => $target->id,
            'target' => $targetPath,
            'source_id' => $source?->id,
            'source' => $row['source'],
            'before' => $before,
            'after' => $after,
            'proof' => $row['proof'],
            'revision_id' => $row['revision_id'],
            'source_version' => $source ? hash('sha256', $source->body) : null,
        ];

        return [
            ...$plan,
            'fingerprint' => hash('sha256', json_encode($plan, JSON_THROW_ON_ERROR)),
            'body' => $body,
        ];
    }

    public function apply(string $batch, array $preview, User $actor): void
    {
        abort_unless($actor->fresh()?->isEditor() === true, 403);

        try {
            DB::transaction(function () use ($batch, $preview, $actor): void {
                $hit = NotFoundHit::query()->lockForUpdate()->find($preview['hit_id']);
                if (PublicLinkRepair::where('batch', $batch)->where('hit_id', $preview['hit_id'])->exists()) {
                    return;
                }

                abort_unless($actor->fresh()?->isEditor() === true, 403);
                $status = $hit ? AuditFindingStatus::where('finding_key', 'not_found|'.$hit->path_hash)
                    ->lockForUpdate()->value('status') : null;
                if ($hit === null || $status === AuditFindingStatus::STATUS_DISMISSED) {
                    $this->log($batch, $preview, $actor, 'skipped', 'Rilievo assente o ignorato.');

                    return;
                }

                $sources = $preview['source'] === null ? [] : [$preview['source']];
                $row = $this->evidence->inspect($hit, $sources);
                $plan = $this->plan($hit, $row, lock: true);
                if ($plan === null || ! hash_equals($preview['fingerprint'], $plan['fingerprint'])) {
                    $this->log($batch, $preview, $actor, 'skipped', 'Prova, collegamento o destinazione cambiati dopo l’anteprima.');

                    return;
                }

                if ($plan['kind'] === 'redirect') {
                    ArticleSlugRedirect::create(['old_slug' => $plan['slug'], 'article_id' => $plan['target_id']]);
                    $response = $this->evidence->probe($plan['path']);
                    $expected = route('articolo', $plan['slug'], false);
                    $result = $response?->getStatusCode() === 301
                        && $this->evidence->localPath($response->headers->get('Location')) === $plan['target']
                        && $this->evidence->probe($plan['target'])?->getStatusCode() === 200;
                    $description = $result ? "HTTP 301 da {$expected}, destinazione HTTP 200." : 'Il redirect diretto e la destinazione richiedono un nuovo controllo.';
                } else {
                    $source = Article::published()->findOrFail($plan['source_id']);
                    $this->revisions->recordIfChanged($source, ['body' => $plan['body']], $actor);
                    // Aggiorna solo il riferimento. Stato e data non partecipano alla scrittura.
                    Article::whereKey($source->id)->update(['body' => $plan['body']]);

                    $response = $this->evidence->probe($plan['source'], allowMissing: false);
                    $hrefs = array_column($this->extractor->extract((string) $response?->getContent()), 'url');
                    $destination = $this->evidence->localPath($plan['after'], $plan['source']);
                    $result = $response?->getStatusCode() === 200 && in_array($plan['after'], $hrefs, true)
                        && ! in_array($plan['before'], $hrefs, true)
                        && $this->evidence->probe($destination)?->getStatusCode() === 200;
                    $description = $result ? 'Pagina sorgente HTTP 200, riferimento sostituito e destinazione HTTP 200.'
                        : 'Il riferimento salvato richiede un nuovo controllo sul sito pubblico.';
                }

                $this->log($batch, $preview, $actor, $result ? 'verified' : 'pending', $description);
            }, 3);
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            PublicLinkRepair::query()->firstOrCreate(
                ['batch' => $batch, 'hit_id' => $preview['hit_id']],
                ['user_id' => $actor->id, 'outcome' => 'skipped',
                    'details' => [...$preview, 'result' => 'Scrittura annullata. Ricontrolla il rilievo prima di riprovare.'],
                    'created_at' => now()],
            );
        }
    }

    private function log(string $batch, array $preview, User $actor, string $outcome, string $result): void
    {
        PublicLinkRepair::create([
            'batch' => $batch,
            'hit_id' => $preview['hit_id'],
            'user_id' => $actor->id,
            'outcome' => $outcome,
            'details' => [...$preview, 'result' => $result],
            'created_at' => now(),
        ]);
    }
}
