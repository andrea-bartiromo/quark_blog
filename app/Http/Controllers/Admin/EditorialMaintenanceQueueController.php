<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateArticleMaintenanceTaskRequest;
use App\Models\ArticleMaintenanceTask;
use App\Models\User;
use App\Services\EditorialMaintenanceQueueService;

/**
 * Cantiere 77 (programma "100 cantieri Kairus"). Coda con owner/priorità
 * per i candidati alla revisione stagionale del Cantiere 76 — mai un
 * verdetto automatico: qui un editor assegna un responsabile, imposta la
 * priorità e segna un articolo come risolto/ignorato dopo averlo
 * effettivamente rivisto.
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

        $articleMaintenanceTask->update([
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'assigned_to' => $validated['assigned_to'] ?? null,
            'note' => $validated['note'] ?? null,
            'resolved_at' => $validated['status'] === ArticleMaintenanceTask::STATUS_PENDING ? null : now(),
        ]);

        return redirect()->route('admin.editorial-maintenance-queue')->with('success', 'Voce della coda aggiornata.');
    }

    private function assigneeOptions()
    {
        return User::whereIn('role', ['editor', 'admin'])->orderBy('name')->get();
    }
}
