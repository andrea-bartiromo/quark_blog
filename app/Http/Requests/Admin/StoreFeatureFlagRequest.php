<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeatureFlagRequest extends FormRequest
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
            // Minuscolo/cifre/trattini, primo carattere una lettera: deve
            // restare un identificatore sicuro da scrivere in codice PHP
            // (FeatureFlag::enabled('...')) senza escaping.
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9\-]*$/', Rule::unique('feature_flags', 'key')],
            'label' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'enabled' => ['nullable', 'boolean'],
        ];
    }
}
