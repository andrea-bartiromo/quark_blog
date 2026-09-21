<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cantiere 44 (programma "100 cantieri Kairus"). A differenza delle altre
 * scritture del passo 6 (owner, approvazione — motivazione facoltativa,
 * stesso principio di ToggleFeatureFlagRequest), la motivazione qui è
 * OBBLIGATORIA: GO e NO-GO sono le due decisioni più consequenziali
 * dell'intero pilot Trust, e "sempre con audit trail, mai silenziosamente"
 * (docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md, passo 6) vale a maggior
 * ragione qui.
 */
class RecordTrustPilotGoNoGoDecisionRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
