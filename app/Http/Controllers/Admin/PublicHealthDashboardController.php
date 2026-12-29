<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditFindingStatus;
use App\Models\NotFoundHit;
use App\Services\PublicPages\AuditFindingStatusService;
use App\Services\PublicPages\MediaFindingRepair;
use App\Services\PublicPages\NotFoundTrafficPeriods;
use App\Services\PublicPages\PublicHealthBaselineService;
use App\Services\PublicPages\PublicHealthDashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicHealthDashboardController extends Controller
{
    public function __construct(
        private readonly PublicHealthDashboardService $dashboard,
        private readonly AuditFindingStatusService $findingStatuses,
        private readonly PublicHealthBaselineService $baselines,
        private readonly MediaFindingRepair $mediaRepair,
    ) {}

    public function index(): View
    {
        $snapshot = $this->dashboard->snapshot();

        $trends = collect(PublicHealthDashboardService::REAL_DOMAIN_KEYS)->reject(fn (string $key) => $key === 'not_found')
            ->mapWithKeys(fn (string $key) => [
                $key => $this->baselines->trendFor($key, $snapshot['domains'][$key]),
            ]);

        return view('admin.public-health-dashboard', [
            'analysisRouteOverride' => 'admin.public-health',
            'snapshot' => $snapshot,
            'statusOptions' => AuditFindingStatus::statusOptions(),
            'trends' => $trends,
            'repairableMedia' => array_keys($this->mediaRepair->plan($this->openMediaIds($snapshot))),
        ]);
    }

    public function notFoundRegistry(NotFoundTrafficPeriods $traffic): View
    {
        $hits = NotFoundHit::query()->latest('last_seen_at')->orderByDesc('id')->paginate(25);
        $rows = $hits->map(fn (NotFoundHit $hit) => $this->dashboard->notFoundRow($hit));
        $statuses = $this->findingStatuses->statusesFor($rows->pluck('finding_key')->all());

        return view('admin.public-health-not-found', [
            'analysisRouteOverride' => 'admin.public-health',
            'hits' => $hits,
            'rows' => $rows->keyBy('id'),
            'statuses' => $statuses,
            'statusOptions' => AuditFindingStatus::statusOptions(),
            'periods' => $traffic->compare(),
        ]);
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

            return count($plan);
        });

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
