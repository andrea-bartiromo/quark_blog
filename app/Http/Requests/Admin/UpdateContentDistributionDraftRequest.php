<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContentDistributionDraftRequest extends FormRequest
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
            'copy_text' => ['nullable', 'string', 'max:5000'],
            'cover_image' => ['nullable', 'string', 'max:255'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
        ];
    }
}
