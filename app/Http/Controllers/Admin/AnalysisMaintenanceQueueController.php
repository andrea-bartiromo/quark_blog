<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnalysisCheckRun;
use App\Models\Article;
use App\Models\ArticleMaintenanceTask;
use App\Models\AuditFindingStatus;
use App\Services\Analysis\AnalysisCheckService;
use Illuminate\View\View;

class AnalysisMaintenanceQueueController extends Controller
{
    public function __construct(private readonly AnalysisCheckService $checks) {}

    public function index(): View
    {
        $latest = AnalysisCheckRun::query()
            ->where('scope', AnalysisCheckService::SCOPE)
            ->where('status', AnalysisCheckRun::STATUS_COMPLETED)
            ->latest('completed_at')
            ->with('results')
            ->first();

        $triage = AuditFindingStatus::query()
            ->whereIn('finding_key', $latest ? $latest->results->pluck('finding_key')->all() : [])
            ->get()
            ->keyBy('finding_key');

        $technical = collect($latest?->results ?? [])
            ->filter(fn ($result) => $result->technical_state === 'detected')
            ->map(fn ($result) => [
                'finding_key' => $result->finding_key,
                'domain' => $result->domain,
                'payload' => $result->payload,
                'triage' => $triage->get($result->finding_key),
            ])
            ->values();

        $incomplete = collect($latest?->controls ?? [])
            ->filter(fn (array $control) => $control['status'] !== 'completed')
            ->all();

        return view('admin.analysis-maintenance-queue.index', [
            'latest' => $latest,
            'technical' => $technical,
            'editorialTasks' => ArticleMaintenanceTask::query()
                ->pending()
                ->with('article:id,title,slug')
                ->orderBy('created_at')
                ->get(),
            'scheduledArticles' => Article::query()
                ->where('status', Article::STATUS_SCHEDULED)
                ->orderBy('published_at')
                ->get(['id', 'title', 'slug', 'published_at']),
            'incomplete' => $incomplete,
        ]);
    }
}
