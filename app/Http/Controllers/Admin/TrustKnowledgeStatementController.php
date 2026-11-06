<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrustKnowledgeStatementRequest;
use App\Http\Requests\Admin\UpdateTrustKnowledgeStatementRequest;
use App\Models\Article;
use App\Models\Concept;
use App\Models\ContentCluster;
use App\Models\TrustKnowledgeStatement;
use App\Services\Trust\TrustPilotLaunchDecisionService;
use App\Services\Trust\TrustPilotPreviewMetricsService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Cantiere 38 (programma "100 cantieri Kairus"): CRUD interno del modello
 * "Cosa sappiamo davvero" — solo `/admin`, mai una route pubblica (si
 * legga il docblock di TrustKnowledgeStatement).
 *
 * Cantiere 39: validazione estratta in
 * Store/UpdateTrustKnowledgeStatementRequest — stessa convenzione già
 * stabilita nel resto del pannello admin (vedi StoreArticleRequest).
 *
 * Cantiere 40: preview() aggiunge un'anteprima di sola lettura, ANCORA
 * dentro il gruppo di rotte auth+editor — mai una route pubblica. Il
 * NO-GO B-45 (docs/TRUST_LAYER_COSA_SAPPIAMO_DAVVERO_PILOT.md) per "il
 * pilot manuale" resta in vigore; questo cantiere non tenta di
 * soddisfarne le condizioni mancanti (owner assegnato, contenuto reale
 * approvato). Gate di pubblicazione, componente accessibile e decisione
 * GO/NO-GO restano esplicitamente ai cantieri successivi (41-44).
 *
 * Cantiere 43: preview() registra un evento di visualizzazione
 * anonimo/aggregato (TrustPilotPreviewMetricsService::recordView()) —
 * rehearsal privacy-first della metrica B-44 "Visualizzazioni aggregate",
 * mai un identificativo di visitatore/sessione/utente. index() mostra il
 * conteggio aggregato per riga.
 *
 * Cantiere 44, review Codex (P2): un'approvazione editoriale
 * (TrustPilotLaunchDecisionService::approveContent()) registra solo
 * l'ID della voce, non un'istantanea del suo contenuto — senza questo
 * accorgimento, modificare domanda/consenso/incertezza DOPO
 * l'approvazione avrebbe lasciato la voce "approvata" per un testo che
 * nessuno ha mai rivisto in quella forma, permettendo un GO basato su
 * contenuto non realmente verificato. update() revoca quindi
 * un'approvazione preesistente quando la voce viene DAVVERO modificata
 * (`wasChanged()` dopo il salvataggio, non solo "il form è stato
 * riinviato" — un editor che apre e salva senza cambiare nulla non deve
 * perdere un'approvazione valida), qualunque sia il campo cambiato — più
 * semplice e più sicuro che distinguere quali campi "contano davvero".
 *
 * Cantiere 44, review Codex (P2), secondo giro: update() e
 * approve()/unapprove() (TrustPilotLaunchDecisionController) acquisiscono
 * lo stesso lock di riga (`lockForUpdate()` dentro `DB::transaction()`)
 * sulla TrustKnowledgeStatement coinvolta — senza serializzarli, due
 * editor concorrenti potevano interlacciare "leggi non approvata" →
 * "approva il contenuto vecchio" → "salva la modifica senza revocare"
 * (la modifica aveva già letto "non approvata" prima dell'approvazione
 * concorrente), lasciando approvato un contenuto mai rivisto in quella
 * forma. Stesso principio già in uso da
 * FeatureFlagService::toggle()/rollback() (Cantiere 99).
 */
class TrustKnowledgeStatementController extends Controller
{
    public function __construct(
        private readonly TrustPilotPreviewMetricsService $previewMetrics,
        private readonly TrustPilotLaunchDecisionService $decisions,
    ) {}

    public function index(): View
    {
        $statements = TrustKnowledgeStatement::query()
            ->with(['concept:id,name', 'contentCluster:id,name'])
            ->orderByDesc('updated_at')
            ->paginate(25);

        return view('admin.trust-knowledge.index', [
            'statements' => $statements,
            'previewMetrics' => $this->previewMetrics->aggregateViewsForMany(collect($statements->items())),
        ]);
    }

    public function create(): View
    {
        return view('admin.trust-knowledge.form', [
            'statement' => null,
            'concepts' => $this->conceptOptions(null),
            'clusters' => $this->clusterOptions(null),
        ]);
    }

    public function store(StoreTrustKnowledgeStatementRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        TrustKnowledgeStatement::create($data);

        return redirect()->route('admin.trust-knowledge.index')->with('success', 'Voce creata.');
    }

    public function edit(TrustKnowledgeStatement $trustKnowledgeStatement): View
    {
        return view('admin.trust-knowledge.form', [
            'statement' => $trustKnowledgeStatement,
            'concepts' => $this->conceptOptions($trustKnowledgeStatement->concept_id),
            'clusters' => $this->clusterOptions($trustKnowledgeStatement->content_cluster_id),
        ]);
    }

    public function update(UpdateTrustKnowledgeStatementRequest $request, TrustKnowledgeStatement $trustKnowledgeStatement)
    {
        DB::transaction(function () use ($request, $trustKnowledgeStatement) {
            $locked = TrustKnowledgeStatement::query()->whereKey($trustKnowledgeStatement->id)->lockForUpdate()->firstOrFail();
            $wasApproved = $this->decisions->isContentApproved($locked);

            $locked->update($request->validated());

            if ($wasApproved && $locked->wasChanged()) {
                $this->decisions->unapproveContent(
                    $locked,
                    $request->user(),
                    'Revocata automaticamente: il contenuto è stato modificato dopo l\'approvazione.'
                );
            }
        });

        return redirect()->route('admin.trust-knowledge.index')->with('success', 'Voce aggiornata.');
    }

    public function destroy(TrustKnowledgeStatement $trustKnowledgeStatement)
    {
        $trustKnowledgeStatement->delete();

        return redirect()->route('admin.trust-knowledge.index')->with('success', 'Voce eliminata.');
    }

    public function preview(TrustKnowledgeStatement $trustKnowledgeStatement): View
    {
        $trustKnowledgeStatement->loadMissing(['concept:id,name', 'contentCluster:id,name']);
        $this->previewMetrics->recordView($trustKnowledgeStatement);

        // Approfondimenti esplicitamente richiesti per la preview interna:
        // non inventiamo relazioni nel CMS, né esponiamo bozze/programmate.
        // La preview li mostra solo quando i due articoli già pubblici
        // esistono; il titolo reale resta l'etichetta accessibile del link.
        $deepDives = Article::query()
            ->published()
            ->whereIn('id', [13, 14])
            ->reorder()
            ->orderByRaw('CASE id WHEN 13 THEN 0 WHEN 14 THEN 1 ELSE 2 END')
            ->get(['id', 'title', 'slug']);

        return view('admin.trust-knowledge.preview', [
            'statement' => $trustKnowledgeStatement,
            'deepDives' => $deepDives,
        ]);
    }

    /**
     * Cantiere 39, Codex (PR #596): le opzioni offerte nel form devono
     * combaciare con quello che StoreTrustKnowledgeStatementRequest
     * accetta davvero (solo Concept/Percorso attivi), altrimenti un
     * editor può selezionare un'opzione dal form e ricevere un errore di
     * validazione — frequente in pratica, dato che un Concept nasce
     * "bozza" per default. Un collegamento già esistente ma nel frattempo
     * archiviato resta comunque nell'elenco (mai far sparire dal form un
     * valore già salvato), marcato come tale nella vista.
     */
    private function conceptOptions(?int $currentId)
    {
        return Concept::query()
            ->where(function ($query) use ($currentId) {
                $query->where('status', Concept::STATUS_ACTIVE);
                if ($currentId !== null) {
                    $query->orWhere('id', $currentId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    private function clusterOptions(?int $currentId)
    {
        return ContentCluster::query()
            ->where(function ($query) use ($currentId) {
                $query->where('is_active', true);
                if ($currentId !== null) {
                    $query->orWhere('id', $currentId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
    }
}
