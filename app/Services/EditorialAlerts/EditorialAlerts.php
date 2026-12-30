<?php

namespace App\Services\EditorialAlerts;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ConceptQuestion;
use App\Models\EditorialAlert;
use App\Models\Media;
use App\Models\NotFoundHit;
use App\Models\PublicLinkRepair;
use App\Models\User;
use App\Services\PublicPages\PublicHealthDashboardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EditorialAlerts
{
    public const BATCH_SIZE = 25;

    public function __construct(private readonly EditorialAlertChecks $checks) {}

    public function recordApproval(ConceptQuestion $question, bool $attempted): void
    {
        $trackedDraft = ! $attempted && $question->status === ConceptQuestion::STATUS_DRAFT
            && EditorialAlert::open()->where('kind', 'question')->where('subject_id', $question->id)->exists();
        $finding = $attempted || $trackedDraft ? $this->checks->question($question) : null;

        $this->sync('question', $question->id, $finding, manualSave: true);
    }

    public function recordArticle(Article $article, ?string $previousCover = null): void
    {
        $this->sync('scheduled', $article->id, $this->checks->scheduled($article), manualSave: true);

        $ids = Media::query()->whereIn('disk_name', array_filter([$previousCover, $article->cover_image]))->pluck('id')->all();
        $this->recordMedia($ids, manualSave: true);
    }

    public function recordMedia(array $ids, bool $manualSave = false, array $edits = []): void
    {
        if ($ids === []) {
            return;
        }

        $findings = $this->checks->mediaRows($ids);
        foreach ($ids as $id) {
            $this->sync('media', $id, $findings[$id] ?? null, $manualSave, $edits[$id] ?? []);
        }
    }

    public function record404(array $rows): void
    {
        $hits = NotFoundHit::whereKey(array_column($rows, 'id'))->get()->keyBy('id');
        foreach ($rows as $row) {
            $hit = $hits->get($row['id']);
            if ($hit !== null) {
                $this->sync('not_found', $hit->id, $this->checks->notFound($hit, $row));
            }
        }
    }

    public function verify404Repair(PublicLinkRepair $repair): void
    {
        if ($repair->outcome === 'verified') {
            $this->sync('not_found', $repair->hit_id, null);
        }
    }

    public function verifyRegisteredSlug(string $previousPath): void
    {
        $id = NotFoundHit::where('path_hash', hash('sha256', $previousPath))->value('id');
        if ($id !== null) {
            $this->sync('not_found', $id, null);
        }
    }

    public function scan(): void
    {
        $media = Media::query()->images()->where(fn ($query) => $query
            ->whereIn('disk_name', Article::query()->select('cover_image'))
            ->orWhereIn('id', EditorialAlert::open()->where('kind', 'media')->select('subject_id')));
        $media->select('id')->chunkById(100, fn ($rows) => $this->recordMedia($rows->modelKeys()));

        // Salute pubblica limits the 404 scan to the most recent entries.
        // Recheck older tracked subjects separately so prior findings stay actionable.
        $rows = app(PublicHealthDashboardService::class)->notFoundDomain()['flagged'];
        $this->record404($rows);
        EditorialAlert::open()->whereNotIn('kind', ['media'])
            ->where(fn ($query) => $query->where('kind', '!=', 'not_found')
                ->orWhereNotIn('subject_id', array_column($rows, 'id')))
            ->chunkById(100, fn ($alerts) => $alerts->each(fn ($alert) => $this->refresh($alert)));

        EditorialAlert::open()->where('kind', 'media')
            ->whereNotIn('subject_id', Media::query()->images()->select('id'))
            ->update(['resolved_at' => now()]);
    }

    public function refresh(EditorialAlert $alert): ?EditorialAlert
    {
        return $this->sync($alert->kind, $alert->subject_id, match ($alert->kind) {
            'media' => $this->checks->mediaRows([$alert->subject_id])[$alert->subject_id] ?? null,
            'question' => ($question = ConceptQuestion::find($alert->subject_id))
                && $question->status !== ConceptQuestion::STATUS_INACTIVE ? $this->checks->question($question) : null,
            'scheduled' => ($article = Article::find($alert->subject_id)) ? $this->checks->scheduled($article) : null,
            'not_found' => ($hit = NotFoundHit::find($alert->subject_id)) ? $this->checks->notFound($hit) : null,
        });
    }

    public function sync(string $kind, int $subjectId, ?array $finding, bool $manualSave = false, array $edits = []): ?EditorialAlert
    {
        $key = ['kind' => $kind, 'subject_id' => $subjectId];

        return DB::transaction(function () use ($key, $finding, $manualSave, $edits): ?EditorialAlert {
            $query = EditorialAlert::where($key);
            if ($finding === null) {
                $alert = $query->lockForUpdate()->first();
                if ($alert !== null && $alert->resolved_at === null) {
                    $alert->update(['resolved_at' => now()]);
                    if ($manualSave) {
                        $this->log($alert, 'Verificato dopo il salvataggio', ['changes' => $edits]);
                    }
                }

                return null;
            }

            $fingerprint = $this->fingerprint($finding);
            $payload = ['finding' => $finding, 'fingerprint' => $fingerprint, 'resolved_at' => null];
            if (! $query->exists()) {
                EditorialAlert::query()->insertOrIgnore([
                    ...$key, ...$payload, 'finding' => json_encode($finding, JSON_THROW_ON_ERROR),
                    'revision' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $alert = $query->lockForUpdate()->firstOrFail();
            if ($manualSave && $alert->resolved_at === null && $edits !== []) {
                $this->log($alert, 'Salvato · rilievo ancora aperto', ['changes' => $edits]);
            }
            if ($alert->fingerprint !== $fingerprint || $alert->resolved_at !== null) {
                DB::table('editorial_alert_receipts')->where('revision', $alert->revision)->delete();
                $payload['revision'] = (string) Str::uuid();
            }
            $alert->fill($payload)->save();

            return $alert;
        }, 3);
    }

    public function fingerprint(array $finding): string
    {
        return hash('sha256', json_encode([
            $finding['reason'], $finding['proof'], $finding['basis'], $finding['changes'],
        ], JSON_THROW_ON_ERROR));
    }

    public function acknowledge(User $user, array $revisions): void
    {
        $rows = EditorialAlert::open()->whereIn('revision', $revisions)->pluck('revision')
            ->map(fn (string $revision) => ['user_id' => $user->id, 'revision' => $revision])->all();
        if ($rows !== []) {
            DB::table('editorial_alert_receipts')->insertOrIgnore($rows);
        }
    }

    public function log(EditorialAlert $alert, string $outcome, array $details = []): void
    {
        ActivityLog::record('editorial_alert', $alert->kind, $alert->subject_id, Str::limit($alert->finding['title'], 240), [
            'outcome' => $outcome,
            'proof' => $alert->finding['proof'],
            'changes' => $alert->finding['changes'],
            'revision' => $alert->revision,
            ...$details,
        ]);
    }
}
