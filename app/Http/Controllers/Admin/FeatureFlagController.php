<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RollbackFeatureFlagRequest;
use App\Http\Requests\Admin\StoreFeatureFlagRequest;
use App\Http\Requests\Admin\ToggleFeatureFlagRequest;
use App\Http\Requests\Admin\UpdateFeatureFlagRequest;
use App\Models\FeatureFlag;
use App\Services\FeatureFlagService;
use Illuminate\Http\RedirectResponse;

/**
 * Cantiere 99 (programma "100 cantieri Kairus"): "Feature flag interne
 * (audit trail + rollback)". Si legga il docblock del modello FeatureFlag
 * e della sua migration per lo scopo (interruttori per il codice
 * applicativo, mai una preferenza lettore).
 */
class FeatureFlagController extends Controller
{
    public function __construct(
        private readonly FeatureFlagService $service,
    ) {}

    public function index()
    {
        $flags = FeatureFlag::query()->orderBy('key')->get();

        return view('admin.feature-flags.index', [
            'flags' => $flags,
        ]);
    }

    public function create()
    {
        return view('admin.feature-flags.create');
    }

    public function store(StoreFeatureFlagRequest $request): RedirectResponse
    {
        $flag = $this->service->create($request->validated(), $request->user());

        return redirect()
            ->route('admin.feature-flags.show', $flag)
            ->with('success', 'Feature flag creato.');
    }

    public function show(FeatureFlag $featureFlag)
    {
        $featureFlag->load('activityLogs.actor:id,name');

        return view('admin.feature-flags.show', [
            'flag' => $featureFlag,
        ]);
    }

    public function update(UpdateFeatureFlagRequest $request, FeatureFlag $featureFlag): RedirectResponse
    {
        $this->service->update($featureFlag, $request->validated());

        return redirect()
            ->route('admin.feature-flags.show', $featureFlag)
            ->with('success', 'Feature flag aggiornato.');
    }

    public function toggle(ToggleFeatureFlagRequest $request, FeatureFlag $featureFlag): RedirectResponse
    {
        $validated = $request->validated();

        $this->service->toggle(
            $featureFlag,
            (bool) $validated['enabled'],
            $request->user(),
            $validated['reason'] ?? null,
        );

        return redirect()
            ->route('admin.feature-flags.show', $featureFlag)
            ->with('success', $validated['enabled'] ? 'Flag attivato.' : 'Flag disattivato.');
    }

    public function rollback(RollbackFeatureFlagRequest $request, FeatureFlag $featureFlag): RedirectResponse
    {
        // Fallimento di stato ("niente da annullare"), non un errore di
        // validazione del campo 'reason' — stesso principio già applicato
        // da ContentDistributionDraftController::destroy() per un vincolo
        // di stato analogo (redirect + flash 'error', non $errors bag).
        try {
            $this->service->rollback($featureFlag, $request->user(), $request->validated()['reason'] ?? null);
        } catch (\InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.feature-flags.show', $featureFlag)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.feature-flags.show', $featureFlag)
            ->with('success', 'Ultimo cambiamento annullato.');
    }

    public function destroy(FeatureFlag $featureFlag): RedirectResponse
    {
        $featureFlag->delete();

        return redirect()
            ->route('admin.feature-flags.index')
            ->with('success', 'Feature flag eliminato.');
    }
}
