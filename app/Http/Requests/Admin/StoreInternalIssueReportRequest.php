<?php

namespace App\Http\Requests\Admin;

use App\Models\InternalIssueReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInternalIssueReportRequest extends FormRequest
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
            'type' => ['required', Rule::in(array_keys(InternalIssueReport::typeOptions()))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'article_slug' => ['nullable', 'string', 'exists:articles,slug'],
            'priority' => ['nullable', Rule::in(array_keys(InternalIssueReport::priorityOptions()))],
        ];
    }
}
