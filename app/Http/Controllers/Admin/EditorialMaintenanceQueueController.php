<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateArticleMaintenanceTaskRequest;
use App\Models\ActivityLog;
use App\Models\ArticleMaintenanceTask;
use App\Models\User;
use App\Services\EditorialMaintenanceQueueService;
use Illuminate\Support\Facades\DB;

/**
 * Cantiere 77 (programma "100 cantieri Kairus"). Coda con owner/priorità
 * per i candidati alla revisione stagionale del Cantiere 76 — mai un
 * verdetto automatico: qui un editor assegna un responsabile, imposta la
 * priorità e segna un articolo come risolto/ignorato dopo averlo
 * effettivamente rivisto.
 *
 * Cantiere 87 (programma "100 cantieri Kairus"): "transizioni di stato
 * con audit trail" — ispezione diretta ha confermato che esiste già un
 * log attività generico e riusato in tutto il pannello admin
 * (ActivityLog::record(), /admin/activity, già usato da
 * ArticleController/ReviewController/ProjectController/... per le loro
 * transizioni di stato), ma questa coda non vi scriveva mai. Solo le
 * transizioni di STATO effettive (pending→done/dismissed, riapertura)
 * vengono registrate qui, mai ogni modifica di priorità/responsabile/nota
 * — coerente col titolo del cantiere, e con l'unico segnale che un
 * editor cerca in un log attività: "chi ha deciso cosa, e quando", non
 * un diff di ogni campo. La creazione automatica dei candidati
 * (EditorialMaintenanceQueueService::syncNewCandidates(), lazy al
 * caricamento pagina) resta deliberatamente non loggata: non è una
 * decisione editoriale, e attribuirla all'editor che semplicemente ha
 * aperto la pagina sarebbe fuorviante.
 */
class EditorialMaintenanceQueueController extends Controller
{
    public function index(EditorialMaintenanceQueueService $queueService)
    {
        $queueService->syncNewCandidates();

        // Ordinamento per fascia poi anzianità in PHP, non SQL: FIELD()
        // (MariaDB) non esiste in SQLite, usato dai test — il dataset di
        // una coda di manutenzione resta comunque piccolo.
        $tierOrder = ['24+' => 0, '12-24' => 1, '6-12' => 2];

        $tasks = ArticleMaintenanceTask::query()
            ->pending()
            ->with(['article:id,title,slug,category,published_at', 'assignee:id,name'])
            ->orderBy('created_at')
            ->get()
            ->sortBy(fn (ArticleMaintenanceTask $task) => $tierOrder[$task->tier] ?? 99)
            ->values();

        return view('admin.editorial-maintenance-queue', [
            'tasks' => $tasks,
            'assigneeOptions' => $this->assigneeOptions(),
        ]);
    }

    public function update(UpdateArticleMaintenanceTaskRequest $request, ArticleMaintenanceTask $articleMaintenanceTask)
    {
        $validated = $request->validated();

        // lockForUpdate() dentro una transazione (Codex #648, P1): senza,
        // due editor che sottopongono lo stesso task in concorrenza
        // leggono entrambi lo status "vecchio" dall'istanza già risolta
        // dal route model binding — entrambi potrebbero decidere che una
        // transizione è avvenuta e scrivere due voci di log duplicate, o
        // una submission di sola priorità già superata potrebbe
        // silenziosamente riportare lo stato a un valore precedente senza
        // registrare la riapertura, perché il suo $previousStatus locale
        // era già superato. Stesso pattern già in uso da
        // ContentDistributionDraftService::transition() e
        // SearchOpportunityDecisionService.
        DB::transaction(function () use ($validated, $articleMaintenanceTask) {
            $locked = ArticleMaintenanceTask::query()
                ->whereKey($articleMaintenanceTask->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $locked->status;
            $isPending = $validated['status'] === ArticleMaintenanceTask::STATUS_PENDING;

            $locked->update([
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'assigned_to' => $validated['assigned_to'] ?? null,
                'note' => $validated['note'] ?? null,
                'resolved_at' => $isPending ? null : now(),
                // Cantiere 90 (Codex #651, P2, verificato reale): una riga
                // risolta/ignorata manteneva il proprio queue_rank mentre
                // era nascosta dalla coda unificata — se un'altra riga
                // veniva spostata nel frattempo, la materializzazione
                // poteva riassegnare quello stesso numero a una riga
                // ancora attiva, e una successiva riapertura produceva due
                // righe attive con lo stesso rank. Azzerato qui: solo le
                // righe pending possono avere un rank esplicito, una
                // riaperta rientra sempre nell'ordine naturale.
                'queue_rank' => $isPending ? $locked->queue_rank : null,
            ]);

            if ($validated['status'] !== $previousStatus) {
                ActivityLog::record(
                    $this->statusTransitionLabel($validated['status']),
                    'article_maintenance_task',
                    $locked->id,
                    $locked->article?->title,
                );
            }
        });

        return redirect()->route('admin.editorial-maintenance-queue')->with('success', 'Voce della coda aggiornata.');
    }

    private function assigneeOptions()
    {
        return User::whereIn('role', ['editor', 'admin'])->orderBy('name')->get();
    }

    private function statusTransitionLabel(string $newStatus): string
    {
        return match ($newStatus) {
            ArticleMaintenanceTask::STATUS_DONE => 'Candidato manutenzione risolto',
            ArticleMaintenanceTask::STATUS_DISMISSED => 'Candidato manutenzione ignorato',
            default => 'Candidato manutenzione riaperto',
        };
    }
}
