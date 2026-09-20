<?php

namespace App\Http\Requests\Admin;

use App\Models\InternalIssueReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInternalIssueReportRequest extends FormRequest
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
            'status' => ['required', Rule::in(array_keys(InternalIssueReport::statusOptions()))],
            'priority' => ['required', Rule::in(array_keys(InternalIssueReport::priorityOptions()))],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereIn('role', ['editor', 'admin']),
            ],
        ];
    }
}
