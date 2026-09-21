<?php

namespace App\Services\Trust;

use App\Models\TrustKnowledgeStatement;
use App\Models\TrustPilotLaunchDecision;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cantiere 44 (programma "100 cantieri Kairus", dipende dai Cantieri
 * 42-43; decisione umana GO ricevuta il 2026-09-20 via AskUserQuestion).
 *
 * L'UNICO servizio che scrive nel passo 6 del protocollo editoriale Trust
 * (docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md): assegna un owner, approva o
 * revoca un contenuto, registra la decisione GO/NO-GO — sempre tramite
 * TrustPilotLaunchDecision::record() (audit trail append-only), mai un
 * aggiornamento in-place. "Assegnare owner" e "approvare" qui significano
 * "registrare un nuovo evento", non "sovrascrivere uno stato": lo stato
 * corrente si ricava sempre dall'evento più recente (stesso principio già
 * in uso da FeatureFlagService/FeatureFlagActivityLog, Cantiere 99).
 *
 * GO è consentito SOLO quando TrustPilotGateReadinessService::assess()
 * conferma tutte e tre le condizioni del NO-GO B-45 soddisfatte —
 * verificato QUI, lato server, non lasciato al solo form disabilitato
 * nella vista (un form disabilitato non è una garanzia). NO-GO resta
 * sempre possibile, senza precondizioni: fermare il pilot non richiede
 * mai le stesse garanzie richieste per avviarlo.
 *
 * Questo servizio non introduce alcuna route pubblica né pubblica alcun
 * contenuto: registra solo la decisione. Una eventuale route pubblica
 * reale resta un cantiere futuro distinto, con una propria scoping
 * decision (si legga il docblock del controller).
 *
 * Nota tecnica: TrustPilotGateReadinessService dipende da QUESTO servizio
 * (per calcolare le prime due condizioni), quindi non può essere
 * iniettato qui nel costruttore — sarebbe una dipendenza circolare che il
 * container rifiuterebbe di risolvere. recordGoDecision() lo riceve
 * invece come parametro esplicito, passato dal chiamante (il
 * controller, che lo ha già per la propria show()).
 */
class TrustPilotLaunchDecisionService
{
    public function assignOwner(User $owner, User $actor, ?string $reason = null): TrustPilotLaunchDecision
    {
        return TrustPilotLaunchDecision::record(
            TrustPilotLaunchDecision::ACTION_OWNER_ASSIGNED,
            $owner->id,
            null,
            $reason,
            $actor->id,
        );
    }

    public function approveContent(TrustKnowledgeStatement $statement, User $actor, ?string $reason = null): TrustPilotLaunchDecision
    {
        return TrustPilotLaunchDecision::record(
            TrustPilotLaunchDecision::ACTION_CONTENT_APPROVED,
            null,
            $statement->id,
            $reason,
            $actor->id,
        );
    }

    public function unapproveContent(TrustKnowledgeStatement $statement, User $actor, ?string $reason = null): TrustPilotLaunchDecision
    {
        return TrustPilotLaunchDecision::record(
            TrustPilotLaunchDecision::ACTION_CONTENT_UNAPPROVED,
            null,
            $statement->id,
            $reason,
            $actor->id,
        );
    }

    /**
     * Review Codex (P2), terzo giro: la verifica di readiness e
     * l'inserimento dell'evento GO avvengono dentro la stessa
     * DB::transaction() che acquisisce lockForUpdate() su TUTTE le
     * TrustKnowledgeStatement — non solo una, perché allConditionsMet()
     * dipende dallo stato di approvazione dell'intera tabella, non di una
     * singola voce. Senza questo lock, un GO poteva intrecciarsi con
     * un'approvazione/revoca/modifica concorrente (che acquisisce lo
     * stesso lock per singola voce in
     * TrustKnowledgeStatementController::update() e
     * TrustPilotLaunchDecisionController::approve()/unapprove()):
     * allConditionsMet() leggeva "approvato" un istante prima che la
     * revoca concorrente committasse, registrando un GO per un contenuto
     * che, al momento dell'inserimento, non era già più approvato.
     * Lockare tutte le righe qui serializza recordGoDecision() contro
     * qualunque lock di riga già in uso da quelle scritture, in entrambi
     * gli ordini di acquisizione possibile.
     *
     * @throws InvalidArgumentException quando non tutte le condizioni del NO-GO B-45 sono soddisfatte
     */
    public function recordGoDecision(User $actor, string $reason, TrustPilotGateReadinessService $readiness): TrustPilotLaunchDecision
    {
        return DB::transaction(function () use ($actor, $reason, $readiness) {
            TrustKnowledgeStatement::query()->lockForUpdate()->get();

            if (! $readiness->allConditionsMet()) {
                throw new InvalidArgumentException('Non tutte le condizioni del NO-GO B-45 sono soddisfatte: la decisione GO non può essere registrata.');
            }

            return TrustPilotLaunchDecision::record(
                TrustPilotLaunchDecision::ACTION_GO,
                null,
                null,
                $reason,
                $actor->id,
            );
        });
    }

    public function recordNoGoDecision(User $actor, string $reason): TrustPilotLaunchDecision
    {
        return TrustPilotLaunchDecision::record(
            TrustPilotLaunchDecision::ACTION_NO_GO,
            null,
            null,
            $reason,
            $actor->id,
        );
    }

    public function currentOwner(): ?User
    {
        $latest = TrustPilotLaunchDecision::query()
            ->where('action', TrustPilotLaunchDecision::ACTION_OWNER_ASSIGNED)
            ->latest('created_at')
            ->latest('id')
            ->first();

        return $latest?->owner;
    }

    /**
     * ID delle TrustKnowledgeStatement attualmente approvate: per ciascun
     * contenuto vince l'evento (approvazione o revoca) più recente.
     *
     * @return Collection<int, int>
     */
    public function approvedStatementIds(): Collection
    {
        return TrustPilotLaunchDecision::query()
            ->whereIn('action', [
                TrustPilotLaunchDecision::ACTION_CONTENT_APPROVED,
                TrustPilotLaunchDecision::ACTION_CONTENT_UNAPPROVED,
            ])
            ->whereNotNull('trust_knowledge_statement_id')
            ->orderBy('trust_knowledge_statement_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->unique('trust_knowledge_statement_id')
            ->where('action', TrustPilotLaunchDecision::ACTION_CONTENT_APPROVED)
            ->pluck('trust_knowledge_statement_id')
            ->values();
    }

    public function isContentApproved(TrustKnowledgeStatement $statement): bool
    {
        return $this->approvedStatementIds()->contains($statement->id);
    }

    /**
     * @return array{action: string, reason: ?string, actor: ?User, at: Carbon}|null
     */
    public function latestGoNoGoDecision(): ?array
    {
        $latest = TrustPilotLaunchDecision::query()
            ->whereIn('action', [TrustPilotLaunchDecision::ACTION_GO, TrustPilotLaunchDecision::ACTION_NO_GO])
            ->latest('created_at')
            ->latest('id')
            ->first();

        if (! $latest) {
            return null;
        }

        return [
            'action' => $latest->action,
            'reason' => $latest->reason,
            'actor' => $latest->actor,
            'at' => $latest->created_at,
        ];
    }

    /**
     * @return Collection<int, TrustPilotLaunchDecision>
     */
    public function history(): Collection
    {
        return TrustPilotLaunchDecision::query()
            ->with(['owner', 'trustKnowledgeStatement', 'actor'])
            ->latest('created_at')
            ->latest('id')
            ->get();
    }
}
