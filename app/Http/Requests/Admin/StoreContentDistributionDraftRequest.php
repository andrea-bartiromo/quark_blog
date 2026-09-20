<?php

namespace App\Http\Requests\Admin;

use App\Models\ContentDistributionDraft;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContentDistributionDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'article_id' => ['required', 'integer', 'exists:articles,id'],
            'channel' => ['required', Rule::in(array_keys(ContentDistributionDraft::channelOptions()))],
            'copy_text' => ['nullable', 'string', 'max:5000'],
            'campaign' => ['nullable', 'string', 'max:100'],
            'cover_image' => ['nullable', 'string', 'max:255'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
        ];
    }
}
