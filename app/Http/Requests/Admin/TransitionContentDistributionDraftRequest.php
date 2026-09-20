<?php

namespace App\Http\Requests\Admin;

use App\Models\ContentDistributionDraft;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionContentDistributionDraftRequest extends FormRequest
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
            'status' => ['required', Rule::in(ContentDistributionDraft::STATUS_ORDER)],
        ];
    }
}
