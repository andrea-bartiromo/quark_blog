<?php

namespace App\Services\Trust;

use App\Models\TrustKnowledgeStatement;

/**
 * Cantiere 42 (programma "100 cantieri Kairus", dipende dai Cantieri 40-41).
 * Aggiornato dal Cantiere 44 (decisione umana GO ricevuta il 2026-09-20 via
 * AskUserQuestion): le prime due condizioni erano "sempre non
 * determinabili" perché nessun meccanismo di assegnazione owner/
 * approvazione esisteva ancora — ora che TrustPilotLaunchDecisionService
 * lo fornisce (append-only, audit trail), tornano davvero determinabili.
 *
 * Calcola e mostra SOLO lo stato delle tre condizioni del NO-GO B-45
 * (docs/TRUST_LAYER_COSA_SAPPIAMO_DAVVERO_PILOT.md) — non le imposta
 * direttamente: delega la scrittura a TrustPilotLaunchDecisionService,
 * l'unico punto che scrive un evento owner/approvazione/decisione
 * (Cantiere 44, docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md passo 6).
 *
 * Le tre condizioni, nell'ordine in cui compaiono nel documento sorgente:
 * 1. Owner editoriale assegnato — determinato da
 *    TrustPilotLaunchDecisionService::currentOwner() (l'evento
 *    "owner_assigned" più recente, se esiste).
 * 2. Contenuto sorgente reale approvato — determinato da
 *    TrustPilotLaunchDecisionService::approvedStatementIds(): almeno una
 *    TrustKnowledgeStatement con un evento "content_approved" non
 *    successivamente revocato.
 * 3. Gate Trust Layer (componente Fonti pubblico) — già soddisfatto
 *    altrove su main (Addendum Cantiere 38): verificato qui controllando
 *    che il componente esista davvero nel codebase, non un booleano fisso.
 */
class TrustPilotGateReadinessService
{
    public const STATE_MET = 'met';

    public const STATE_NOT_MET = 'not_met';

    public const STATE_NOT_DETERMINABLE = 'not_determinable';

    public function __construct(private readonly TrustPilotLaunchDecisionService $decisions) {}

    /** @return array<int, array{key: string, label: string, state: string, detail: string}> */
    public function assess(): array
    {
        $owner = $this->decisions->currentOwner();
        $approvedCount = $this->decisions->approvedStatementIds()->count();
        $realContentCount = TrustKnowledgeStatement::query()->count();

        return [
            [
                'key' => 'owner_assegnato',
                'label' => 'Owner editoriale assegnato',
                'state' => $owner !== null ? self::STATE_MET : self::STATE_NOT_MET,
                'detail' => $owner !== null
                    ? "Owner editoriale assegnato: {$owner->name} (registrato tramite admin.trust-knowledge.decision, Cantiere 44)."
                    : 'Nessun owner editoriale è stato ancora assegnato tramite admin.trust-knowledge.decision (Cantiere 44).',
            ],
            [
                'key' => 'contenuto_approvato',
                'label' => 'Contenuto sorgente reale approvato',
                'state' => $approvedCount > 0 ? self::STATE_MET : self::STATE_NOT_MET,
                'detail' => $approvedCount > 0
                    ? "{$approvedCount} voce/i \"Cosa sappiamo davvero\" approvata/e editorialmente tramite admin.trust-knowledge.decision (su {$realContentCount} totali)."
                    : ($realContentCount > 0
                        ? "{$realContentCount} voce/i \"Cosa sappiamo davvero\" presente/i, ma nessuna approvata editorialmente tramite admin.trust-knowledge.decision (Cantiere 44)."
                        : 'Nessuna voce "Cosa sappiamo davvero" esiste ancora in alcun ambiente: condizione certamente non soddisfatta.'),
            ],
            [
                'key' => 'componente_fonti_mergiato',
                'label' => 'Componente Fonti pubblico disponibile',
                'state' => $this->primarySourcesComponentExists() ? self::STATE_MET : self::STATE_NOT_MET,
                'detail' => $this->primarySourcesComponentExists()
                    ? 'resources/views/components/article/primary-sources.blade.php esiste nel codebase: il componente Fonti pubblico è disponibile (Addendum Cantiere 38).'
                    : 'resources/views/components/article/primary-sources.blade.php non trovato nel codebase.',
            ],
        ];
    }

    public function allConditionsMet(): bool
    {
        return collect($this->assess())->every(fn (array $condition) => $condition['state'] === self::STATE_MET);
    }

    private function primarySourcesComponentExists(): bool
    {
        return is_file(resource_path('views/components/article/primary-sources.blade.php'));
    }
}
