<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cantiere 44, review Codex (P2): il form propone solo editor/admin
 * (stesso elenco di User::whereIn('role', ['editor','admin']) usato dal
 * controller per popolarlo), ma senza vincolare anche la validazione un
 * editor autenticato poteva postare qualunque owner_id esistente — un
 * autore, o qualunque altro ruolo — e TrustPilotGateReadinessService
 * avrebbe dichiarato la condizione "owner assegnato" soddisfatta senza
 * che lo fosse davvero. La regola deve vincolare lo stesso insieme di
 * ruoli che la vista offre, non solo l'esistenza dell'utente.
 */
class AssignTrustPilotOwnerRequest extends FormRequest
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
            'owner_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', ['editor', 'admin'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
