<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditFindingStatus;
use App\Models\NotFoundHit;
use App\Models\PublicLinkRepair;
use App\Services\EditorialAlerts\EditorialAlerts;
use App\Services\PublicPages\AuditFindingStatusService;
use App\Services\PublicPages\MediaFindingRepair;
use App\Services\PublicPages\NotFoundEvidence;
use App\Services\PublicPages\NotFoundTrafficPeriods;
use App\Services\PublicPages\PublicHealthBaselineService;
use App\Services\PublicPages\PublicHealthDashboardService;
use App\Services\PublicPages\PublicLinkRepairService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicHealthDashboardController extends Controller
{
    public function __construct(
        private readonly PublicHealthDashboardService $dashboard,
        private readonly AuditFindingStatusService $findingStatuses,
        private readonly PublicHealthBaselineService $baselines,
        private readonly MediaFindingRepair $mediaRepair,
        private readonly PublicLinkRepairService $linkRepair,
        private readonly NotFoundEvidence $notFoundEvidence,
    ) {}

    public function index(): View
    {
        $snapshot = $this->dashboard->snapshot();
        app(EditorialAlerts::class)->record404($snapshot['domains']['not_found']['flagged']);
        app(EditorialAlerts::class)->recordMedia(array_column($snapshot['domains']['media']['flagged'], 'id'));

        $trends = collect(PublicHealthDashboardService::REAL_DOMAIN_KEYS)->reject(fn (string $key) => $key === 'not_found')
            ->mapWithKeys(fn (string $key) => [
                $key => $this->baselines->trendFor($key, $snapshot['domains'][$key]),
            ]);

        return view('admin.public-health-dashboard', [
            'analysisRouteOverride' => 'admin.public-health',
            'snapshot' => $snapshot,
            'statusOptions' => AuditFindingStatus::statusOptions(),
            'trends' => $trends,
            'repairableLinks' => $this->linkPlans($snapshot['domains']['not_found']['flagged']),
            'repairableMedia' => array_keys($this->mediaRepair->plan($this->openMediaIds($snapshot))),
        ]);
    }

    public function notFoundRegistry(Request $request, NotFoundTrafficPeriods $traffic): View
    {
        $validated = $request->validate(['hit' => ['nullable', 'integer', 'min:1']]);
        $hits = NotFoundHit::query()->when(isset($validated['hit']), fn ($query) => $query->whereKey($validated['hit']))
            ->latest('last_seen_at')->orderByDesc('id')->paginate(25)->withQueryString();
        $sources = $this->notFoundEvidence->articleSourcesFor($hits->pluck('path')->all());
        $rows = $hits->map(fn (NotFoundHit $hit) => $this->dashboard->notFoundRow($hit, $sources[$hit->path] ?? []));
        app(EditorialAlerts::class)->record404($rows->all());
        $statuses = $this->findingStatuses->statusesFor($rows->pluck('finding_key')->all());

        return view('admin.public-health-not-found', [
            'analysisRouteOverride' => 'admin.public-health',
            'hits' => $hits,
            'rows' => $rows->keyBy('id'),
            'statuses' => $statuses,
            'statusOptions' => AuditFindingStatus::statusOptions(),
            'periods' => $traffic->compare(),
            'repairableLinks' => $this->linkPlans($rows->map(fn (array $row) => [
                ...$row, 'status' => $statuses[$row['finding_key']] ?? AuditFindingStatus::STATUS_NEW,
            ])->all()),
        ]);
    }

    public function previewLinkRepair(Request $request): View
    {
        $validated = $request->validate(['hit' => ['nullable', 'integer', 'min:1']]);
        $hitId = isset($validated['hit']) ? (int) $validated['hit'] : null;
        if ($hitId !== null) {
            $hit = NotFoundHit::findOrFail($hitId);
            $sources = $this->notFoundEvidence->articleSourcesFor([$hit->path]);
            $row = $this->dashboard->notFoundRow($hit, $sources[$hit->path] ?? []);
            $status = $this->findingStatuses->statusesFor([$row['finding_key']]);
            $rows = [[...$row, 'status' => $status[$row['finding_key']] ?? AuditFindingStatus::STATUS_NEW]];
        } else {
            $rows = $this->dashboard->snapshot()['domains']['not_found']['flagged'];
        }

        $plans = $this->linkPlans($rows);
        $batch = (string) Str::uuid();
        $request->session()->put('public-link-repair.preview', [
            'batch' => $batch,
            'actor' => $request->user()->id,
            'expires' => now()->addMinutes(15)->timestamp,
            'plans' => $plans,
        ]);

        return view('admin.public-health-link-repair', [
            'analysisRouteOverride' => 'admin.public-health',
            'plans' => $plans,
            'batch' => $batch,
        ]);
    }

    public function applyLinkRepair(Request $request): RedirectResponse
    {
        $validated = $request->validate(['batch' => ['required', 'uuid']]);
        $batch = $validated['batch'];
        $preview = $request->session()->get('public-link-repair.preview');
        $journal = PublicLinkRepair::where('batch', $batch)->where('user_id', $request->user()->id);

        if (($preview['batch'] ?? null) !== $batch || ($preview['actor'] ?? null) !== $request->user()->id
            || $preview['expires'] < now()->timestamp || $preview['plans'] === []) {
            if ($journal->exists()) {
                return redirect()->route('admin.public-health.link-repair.history', ['batch' => $batch]);
            }

            throw ValidationException::withMessages(['batch' => 'Anteprima scaduta o vuota. Apri una nuova anteprima.']);
        }

        foreach ($preview['plans'] as $plan) {
            $this->linkRepair->apply($batch, $plan, $request->user());
        }

        $journal->get()->each(fn ($repair) => app(EditorialAlerts::class)->verify404Repair($repair));

        return redirect()->route('admin.public-health.link-repair.history', ['batch' => $batch]);
    }

    public function linkRepairHistory(Request $request): View
    {
        $validated = $request->validate(['batch' => ['nullable', 'uuid']]);
        $repairs = PublicLinkRepair::query()->with('user')->latest('id')
            ->when(isset($validated['batch']), fn ($query) => $query->where('batch', $validated['batch']))
            ->paginate(25)->withQueryString();

        return view('admin.public-health-link-repair-history', [
            'analysisRouteOverride' => 'admin.public-health',
            'repairs' => $repairs,
            'batch' => $validated['batch'] ?? null,
        ]);
    }

    private function linkPlans(array $rows): array
    {
        $candidates = collect($rows)->filter(fn (array $row) => isset($row['revision_id'])
            && $row['status'] !== AuditFindingStatus::STATUS_DISMISSED)->keyBy('id');
        $hits = NotFoundHit::whereKey($candidates->keys()->all())->get();

        return $hits->mapWithKeys(function (NotFoundHit $hit) use ($candidates): array {
            $plan = $this->linkRepair->plan($hit, $candidates[$hit->id]);
            if ($plan === null) {
                return [];
            }

            unset($plan['body']);

            return [$hit->id => $plan];
        })->all();
    }

    public function previewMediaRepair(Request $request): View
    {
        abort_unless($request->user()?->isEditor() === true, 403);
        $validated = $request->validate(['media' => ['nullable', 'integer', 'min:1']]);
        $mediaId = isset($validated['media']) ? (int) $validated['media'] : null;
        $plan = $this->mediaRepair->plan($this->openMediaIds($this->dashboard->snapshot(), $mediaId));

        return view('admin.public-health-media-repair', [
            'plan' => $plan,
            'mediaId' => $mediaId,
            'fingerprint' => $this->mediaRepair->fingerprint($plan),
        ]);
    }

    public function applyMediaRepair(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isEditor() === true, 403);
        $validated = $request->validate([
            'media' => ['nullable', 'integer', 'min:1'],
            'fingerprint' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
        ]);
        $mediaId = isset($validated['media']) ? (int) $validated['media'] : null;
        $ids = $this->openMediaIds($this->dashboard->snapshot(), $mediaId);

        $count = DB::transaction(function () use ($ids, $validated): int {
            $plan = $this->mediaRepair->plan($ids, lock: true);
            if ($plan === [] || ! hash_equals($this->mediaRepair->fingerprint($plan), $validated['fingerprint'])) {
                throw ValidationException::withMessages([
                    'fingerprint' => 'I dati sono cambiati. Torna a Salute pubblica e riapri l’anteprima.',
                ]);
            }

            foreach ($plan as $row) {
                if (! $row['media']->update($row['changes'])) {
                    throw new \RuntimeException('Aggiornamento della scheda media non riuscito.');
                }
            }

            app(EditorialAlerts::class)->recordMedia(array_keys($plan), manualSave: true);

            return count($plan);
        }, 3);

        return redirect()->route('admin.public-health')
            ->with('success', "Schede media aggiornate: {$count}. Controllo Media ricalcolato.");
    }

    private function openMediaIds(array $snapshot, ?int $mediaId = null): array
    {
        return collect($snapshot['domains']['media']['flagged'])
            ->filter(fn (array $row) => $row['status'] !== AuditFindingStatus::STATUS_DISMISSED
                && ($mediaId === null || (int) $row['id'] === $mediaId))
            ->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->all();
    }

    public function updateFindingStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'in:'.implode(',', PublicHealthDashboardService::REAL_DOMAIN_KEYS)],
            'finding_key' => ['required', 'string', 'max:600'],
            'status' => ['required', 'string', 'in:'.implode(',', array_keys(AuditFindingStatus::statusOptions()))],
        ]);

        $this->findingStatuses->setStatus(
            $validated['domain'],
            $validated['finding_key'],
            $validated['status'],
            $request->user(),
        );

        return back()->with('status', 'Stato aggiornato.');
    }
}
