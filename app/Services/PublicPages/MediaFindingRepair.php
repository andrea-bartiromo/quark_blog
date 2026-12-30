<?php

namespace App\Services\PublicPages;

use App\Http\Requests\Admin\UpdateMediaRequest;
use App\Models\Article;
use App\Models\Media;
use App\Services\MediaLibraryHealthAudit;
use App\Support\MediaServedRoot;
use Illuminate\Support\Facades\Validator;

final class MediaFindingRepair
{
    private const FIELDS = [
        'alt_text' => 'cover_alt',
        'credit' => 'cover_credit',
        'source' => 'cover_source',
        'source_url' => 'cover_source_url',
        'license' => 'cover_license',
    ];

    public function __construct(private readonly MediaLibraryHealthAudit $audit) {}

    public function inspect(array $ids, bool $lock = false): array
    {
        $media = Media::query()->images()->whereIn('id', $ids)->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $articles = Article::query()->select(['id', 'title', 'cover_image', ...array_values(self::FIELDS)])
            ->whereIn('cover_image', $media->pluck('disk_name'))
            ->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->groupBy('cover_image');
        $rules = (new UpdateMediaRequest)->rules();
        $root = realpath(MediaServedRoot::path());
        $findings = [];

        foreach ($media as $item) {
            $name = $item->disk_name;
            $matches = $articles->get($name, collect());
            $article = $matches->count() === 1 ? $matches->first() : null;
            $current = $item->only(array_keys(self::FIELDS));
            $documented = $article?->only(array_values(self::FIELDS)) ?? [];
            $missing = ! $this->audit->hasCompleteAttribution($item);
            $conflicts = [];
            $changes = [];

            $path = $root !== false && MediaServedRoot::contains($name)
                ? realpath($root.DIRECTORY_SEPARATOR.$name) : false;
            $sameFile = $path !== false && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_readable($path);

            foreach (self::FIELDS as $field => $attribute) {
                $value = $documented[$attribute] ?? null;
                if ($field !== 'alt_text' && filled($current[$field]) && filled($value)
                    && trim($current[$field]) !== trim($value)) {
                    $conflicts[] = $field;
                }
                if ($field !== 'license' && blank($current[$field]) && filled($value)
                    && Validator::make([$field => $value], [$field => $rules[$field]])->passes()) {
                    $changes[$field] = $value;
                }
            }

            // Compare only fields from the unique cover and require an
            // attribution that will satisfy the same check as the audit.
            $completeAfter = $this->audit->hasCompleteAttribution(new Media(array_replace($current, $changes)));
            $digest = $sameFile && $changes !== [] && $conflicts === [] && $completeAfter
                ? @hash_file('sha256', $path) : null;
            if (! $digest) {
                $changes = [];
            }

            if (! $missing && $conflicts === [] && $changes === []) {
                continue;
            }

            $findings[$item->id] = [
                'media' => $item,
                'article_id' => $article?->id,
                'article_title' => $article?->title,
                'article_ids' => $matches->pluck('id')->all(),
                'current' => $current,
                'documented' => $documented,
                'changes' => $changes,
                'conflicts' => $conflicts,
                'same_file' => $sameFile && $digest !== false,
                'file_digest' => $digest ?: null,
                'complete_after' => $completeAfter,
            ];
        }

        return $findings;
    }

    public function plan(array $ids, bool $lock = false): array
    {
        return array_filter($this->inspect($ids, $lock), fn (array $row) => $row['changes'] !== []);
    }

    public function sourceField(string $field): string
    {
        return self::FIELDS[$field];
    }

    public function fingerprint(array $plan): string
    {
        $rows = [];
        foreach ($plan as $id => $row) {
            $rows[$id] = [$row['media']->disk_name, $row['article_ids'], $row['current'], $row['documented'], $row['file_digest'], $row['changes']];
        }

        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }
}
