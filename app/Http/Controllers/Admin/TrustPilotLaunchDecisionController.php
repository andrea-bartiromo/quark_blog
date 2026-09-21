<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignTrustPilotOwnerRequest;
use App\Http\Requests\Admin\RecordTrustPilotContentApprovalRequest;
use App\Http\Requests\Admin\RecordTrustPilotGoNoGoDecisionRequest;
use App\Models\TrustKnowledgeStatement;
use App\Models\User;
use App\Services\Trust\TrustPilotGateReadinessService;
use App\Services\Trust\TrustPilotLaunchDecisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cantiere 44 (programma "100 cantieri Kairus", dipende dai Cantieri
 * 42-43; decisione umana GO ricevuta il 2026-09-20 via AskUserQuestion —
 * vedi docs/KAIRUS_100_CANTIERI_TRACKING.md riga 44).
 *
 * L'UNICO controller di questo repository che scrive nel passo 6 del
 * protocollo editoriale Trust (docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md):
 * assegna un owner editoriale, approva/revoca un contenuto "Cosa sappiamo
 * davvero", registra la decisione GO/NO-GO verso il pilot pubblico reale
 * — sempre delegando a TrustPilotLaunchDecisionService (audit trail
 * append-only), mai una scrittura diretta qui.
 *
 * ANCORA dentro auth+editor come tutto il resto del pilot: questo
 * cantiere costruisce SOLO il meccanismo di REGISTRAZIONE della
 * decisione, non una route pubblica né la pubblicazione reale di alcun
 * contenuto (si leggano docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md passo 6 e
 * l'addendum Cantiere 44 in docs/TRUST_LAYER_COSA_SAPPIAMO_DAVVERO_PILOT.md).
 * Una eventuale route pubblica reale, condizionata a una decisione GO qui
 * registrata, resta un cantiere futuro distinto con una propria scoping
 * decision — esplicitamente NON in scope qui.
 *
 * Review Codex (P2): approve()/unapprove() acquisiscono lo stesso lock di
 * riga (`lockForUpdate()` dentro `DB::transaction()`) sulla
 * TrustKnowledgeStatement coinvolta usato da
 * TrustKnowledgeStatementController::update() — senza serializzarli, un
 * editor poteva modificare una voce nella finestra tra la lettura "non
 * approvata" e la scrittura di una approvazione concorrente, lasciando
 * approvato un contenuto mai rivisto in quella forma.
 */
class TrustPilotLaunchDecisionController extends Controller
{
    public function __construct(
        private readonly TrustPilotLaunchDecisionService $decisions,
        private readonly TrustPilotGateReadinessService $readiness,
    ) {}

    public function show()
    {
        return view('admin.trust-knowledge.decision', [
            'conditions' => $this->readiness->assess(),
            'allConditionsMet' => $this->readiness->allConditionsMet(),
            'currentOwner' => $this->decisions->currentOwner(),
            'approvedStatementIds' => $this->decisions->approvedStatementIds(),
            'statements' => TrustKnowledgeStatement::query()->orderBy('domanda')->get(),
            'latestDecision' => $this->decisions->latestGoNoGoDecision(),
            'history' => $this->decisions->history(),
            'editors' => User::whereIn('role', ['editor', 'admin'])->orderBy('name')->get(),
        ]);
    }

    public function assignOwner(AssignTrustPilotOwnerRequest $request): RedirectResponse
    {
        $owner = User::findOrFail($request->validated('owner_id'));

        $this->decisions->assignOwner($owner, $request->user(), $request->validated('reason'));

        return redirect()->route('admin.trust-knowledge.decision')->with('success', 'Owner editoriale assegnato.');
    }

    public function approve(TrustKnowledgeStatement $trustKnowledgeStatement, RecordTrustPilotContentApprovalRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($trustKnowledgeStatement, $request) {
            $locked = TrustKnowledgeStatement::query()->whereKey($trustKnowledgeStatement->id)->lockForUpdate()->firstOrFail();
            $this->decisions->approveContent($locked, $request->user(), $request->validated('reason'));
        });

        return redirect()->route('admin.trust-knowledge.decision')->with('success', 'Contenuto approvato.');
    }

    public function unapprove(TrustKnowledgeStatement $trustKnowledgeStatement, RecordTrustPilotContentApprovalRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($trustKnowledgeStatement, $request) {
            $locked = TrustKnowledgeStatement::query()->whereKey($trustKnowledgeStatement->id)->lockForUpdate()->firstOrFail();
            $this->decisions->unapproveContent($locked, $request->user(), $request->validated('reason'));
        });

        return redirect()->route('admin.trust-knowledge.decision')->with('success', 'Approvazione revocata.');
    }

    public function go(RecordTrustPilotGoNoGoDecisionRequest $request): RedirectResponse
    {
        try {
            $this->decisions->recordGoDecision($request->user(), $request->validated('reason'), $this->readiness);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.trust-knowledge.decision')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.trust-knowledge.decision')->with('success', 'Decisione GO registrata.');
    }

    public function noGo(RecordTrustPilotGoNoGoDecisionRequest $request): RedirectResponse
    {
        $this->decisions->recordNoGoDecision($request->user(), $request->validated('reason'));

        return redirect()->route('admin.trust-knowledge.decision')->with('success', 'Decisione NO-GO registrata.');
    }
}
