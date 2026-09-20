<?php

namespace App\Http\Requests\Admin;

use App\Models\ArticleMaintenanceTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateArticleMaintenanceTaskRequest extends FormRequest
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
            'status' => ['required', Rule::in(array_keys(ArticleMaintenanceTask::statusOptions()))],
            'priority' => ['required', Rule::in(array_keys(ArticleMaintenanceTask::priorityOptions()))],
            'assigned_to' => 'nullable|exists:users,id',
            'note' => 'nullable|string|max:1000',
        ];
    }
}
