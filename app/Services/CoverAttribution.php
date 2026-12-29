<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Media;

class CoverAttribution
{
    private const FIELDS = [
        'credit' => 'cover_credit',
        'source' => 'cover_source',
        'source_url' => 'cover_source_url',
        'license' => 'cover_license',
    ];

    public function hasDocumentedInput(array $data): bool
    {
        return filled($data['cover_image'] ?? null) && collect(self::FIELDS)
            ->contains(fn (string $field) => filled($data[$field] ?? null));
    }

    /** Run inside the same transaction as the article save. */
    public function fill(array $data, ?Article $article = null, bool $uploaded = false, bool $persistMedia = true): array
    {
        $cover = array_key_exists('cover_image', $data) ? $data['cover_image'] : $article?->cover_image;
        if (blank($cover)) {
            return $data;
        }

        $sameCover = $article?->cover_image === $cover;
        $media = Media::where('disk_name', $cover)->when($persistMedia, fn ($query) => $query->lockForUpdate())->first();

        foreach (self::FIELDS as $mediaField => $articleField) {
            $value = $data[$articleField] ?? null;
            if (blank($value) && $sameCover) {
                $value = $article->{$articleField};
            }

            if (blank($value) && filled($media?->{$mediaField})) {
                $value = $media->{$mediaField};
            }

            if (filled($value)) {
                $data[$articleField] = $value;
            }

            // An unchanged value from a different cover is not evidence about the new file.
            $carriedFromDifferentCover = $article !== null && ! $sameCover && ! $uploaded
                && $article->{$articleField} === $value;

            if ($persistMedia && $media && blank($media->{$mediaField}) && filled($value) && ! $carriedFromDifferentCover) {
                $media->{$mediaField} = $value;
            }
        }

        if ($media?->isDirty()) {
            $media->save();
        }

        return $data;
    }
}
