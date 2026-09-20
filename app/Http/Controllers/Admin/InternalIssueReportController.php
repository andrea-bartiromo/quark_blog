<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInternalIssueReportRequest;
use App\Http\Requests\Admin\UpdateInternalIssueReportRequest;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\InternalIssueReport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cantiere 88 (programma "100 cantieri Kairus"): "Inbox interna issue
 * editoriali/tecniche" — si legga il docblock del modello
 * InternalIssueReport e della sua migration per il confine con
 * ArticleMaintenanceTask/Project. Transizioni di stato con lock
 * (Cantiere 87 stesso principio, applicato qui fin dall'inizio) e audit
 * trail via ActivityLog (stesso log generico già riusato in tutto il
 * pannello admin).
 */
class InternalIssueReportController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status');
        $statusFilter = is_string($statusFilter) && array_key_exists($statusFilter, InternalIssueReport::statusOptions())
            ? $statusFilter
            : null;

        $reports = InternalIssueReport::query()
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->with(['article:id,title,slug', 'assignee:id,name', 'reporter:id,name'])
            ->latest('created_at')
            ->get();

        return view('admin.internal-issue-reports.index', [
            'reports' => $reports,
            'statusFilter' => $statusFilter,
            'statusOptions' => InternalIssueReport::statusOptions(),
            'typeOptions' => InternalIssueReport::typeOptions(),
            'priorityOptions' => InternalIssueReport::priorityOptions(),
            'assigneeOptions' => $this->assigneeOptions(),
        ]);
    }

    public function create()
    {
        return view('admin.internal-issue-reports.create', [
            'typeOptions' => InternalIssueReport::typeOptions(),
            'priorityOptions' => InternalIssueReport::priorityOptions(),
        ]);
    }

    public function store(StoreInternalIssueReportRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $article = filled($validated['article_slug'] ?? null)
            ? Article::where('slug', $validated['article_slug'])->first()
            : null;

        $report = InternalIssueReport::create([
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'article_id' => $article?->id,
            'priority' => $validated['priority'] ?? InternalIssueReport::PRIORITY_MEDIUM,
            'status' => InternalIssueReport::STATUS_OPEN,
            'reported_by' => $request->user()->id,
        ]);

        ActivityLog::record(
            'Segnalazione interna aperta',
            'internal_issue_report',
            $report->id,
            $report->title,
        );

        return redirect()
            ->route('admin.internal-issue-reports.index')
            ->with('success', 'Segnalazione registrata.');
    }

    public function update(UpdateInternalIssueReportRequest $request, InternalIssueReport $internalIssueReport): RedirectResponse
    {
        $validated = $request->validated();

        // lockForUpdate() dentro una transazione fin dal primo giorno:
        // stessa corsa già trovata da Codex sulla coda di manutenzione
        // (Cantiere 87, PR #648) — qui applicata subito invece di
        // aspettare che si ripresenti identica.
        DB::transaction(function () use ($validated, $internalIssueReport) {
            $locked = InternalIssueReport::query()
                ->whereKey($internalIssueReport->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $locked->status;
            $isTerminal = in_array($validated['status'], [InternalIssueReport::STATUS_RESOLVED, InternalIssueReport::STATUS_DISMISSED], true);

            $locked->update([
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'assigned_to' => $validated['assigned_to'] ?? null,
                'resolved_at' => $isTerminal ? now() : null,
            ]);

            if ($validated['status'] !== $previousStatus) {
                ActivityLog::record(
                    $this->statusTransitionLabel($validated['status']),
                    'internal_issue_report',
                    $locked->id,
                    $locked->title,
                );
            }
        });

        return redirect()
            ->route('admin.internal-issue-reports.index')
            ->with('success', 'Segnalazione aggiornata.');
    }

    private function assigneeOptions()
    {
        return User::whereIn('role', ['editor', 'admin'])->orderBy('name')->get();
    }

    private function statusTransitionLabel(string $newStatus): string
    {
        return match ($newStatus) {
            InternalIssueReport::STATUS_IN_PROGRESS => 'Segnalazione presa in carico',
            InternalIssueReport::STATUS_RESOLVED => 'Segnalazione risolta',
            InternalIssueReport::STATUS_DISMISSED => 'Segnalazione ignorata',
            default => 'Segnalazione riaperta',
        };
    }
}
