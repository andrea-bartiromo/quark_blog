<?php

namespace App\Services\PublicPages;

use App\Http\Requests\Admin\UpdateMediaRequest;
use App\Models\Article;
use App\Models\Media;
use Illuminate\Support\Facades\Validator;

final class MediaFindingRepair
{
    private const FIELDS = [
        'alt_text' => 'cover_alt',
        'credit' => 'cover_credit',
        'source' => 'cover_source',
        'source_url' => 'cover_source_url',
    ];

    public function plan(array $ids, bool $lock = false): array
    {
        $query = Media::query()->whereIn('id', $ids)->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }

        $media = $query->get();
        $articlesQuery = Article::query()->whereIn('cover_image', $media->pluck('disk_name'))
            ->orderBy('id');
        if ($lock) {
            $articlesQuery->lockForUpdate();
        }
        $articles = $articlesQuery->get()->groupBy('cover_image');
        $rules = (new UpdateMediaRequest)->rules();
        $root = realpath(public_path('assets/img'));
        $plan = [];

        foreach ($media as $item) {
            $name = $item->disk_name;
            $matches = $articles->get($name);
            if ($root === false || blank($name) || $matches?->count() !== 1) {
                continue;
            }

            $path = realpath($root.DIRECTORY_SEPARATOR.$name);
            if ($path === false || !str_starts_with($path, $root.DIRECTORY_SEPARATOR)
                || !is_readable($path) || !is_file($path)) {
                continue;
            }

            $article = $matches->first();
            $changes = [];
            foreach (self::FIELDS as $field => $attribute) {
                $value = $article->getAttribute($attribute);
                if (blank($item->getAttribute($field)) && filled($value)
                    && Validator::make([$field => $value], [$field => $rules[$field]])->passes()) {
                    $changes[$field] = $value;
                }
            }

            if ($changes !== []) {
                $plan[$item->id] = [
                    'media' => $item,
                    'article_id' => $article->id,
                    'article_title' => $article->title,
                    'changes' => $changes,
                ];
            }
        }

        return $plan;
    }

    public function fingerprint(array $plan): string
    {
        $rows = [];
        foreach ($plan as $id => $row) {
            $rows[$id] = [
                $row['media']->disk_name,
                $row['media']->getRawOriginal(),
                $row['article_id'],
                $row['changes'],
            ];
        }

        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }
}
