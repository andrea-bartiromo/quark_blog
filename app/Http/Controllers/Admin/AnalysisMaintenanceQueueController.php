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

        $results = collect($latest?->results ?? [])
            ->map(fn ($result) => [
                'finding_key' => $result->finding_key,
                'domain' => $result->domain,
                'payload' => $result->payload,
                'first_detected_at' => $result->first_detected_at,
                'last_detected_at' => $result->last_detected_at,
                'technical_state' => $result->technical_state,
                'triage' => $triage->get($result->finding_key),
            ]);

        $optionalImprovements = $results
            ->filter(fn (array $item) => $item['technical_state'] === 'detected'
                && ($item['payload']['severity'] ?? null) === 'MEDIUM')
            ->values();

        $technical = $results
            ->filter(fn (array $item) => $item['technical_state'] === 'detected'
                && ($item['payload']['severity'] ?? null) !== 'MEDIUM')
            ->values();

        $incomplete = collect($latest?->controls ?? [])
            ->filter(fn (array $control) => $control['status'] !== 'completed')
            ->all();

        $inconclusive = $results
            ->filter(fn (array $item) => $item['technical_state'] === 'inconclusive')
            ->values();

        return view('admin.analysis-maintenance-queue.index', [
            'latest' => $latest,
            'technical' => $technical,
            'optionalImprovements' => $optionalImprovements,
            'inconclusive' => $inconclusive,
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
