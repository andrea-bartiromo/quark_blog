<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeasonalTheme;
use App\Services\SeasonalThemeResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SeasonalThemeController extends Controller
{
    public function __construct(private readonly SeasonalThemeResolver $resolver) {}

    public function index()
    {
        return view('admin.seasonal-themes.index', [
            'themes' => SeasonalTheme::query()->orderByDesc('priority')->orderByDesc('starts_at')->get(),
            'catalog' => $this->resolver->themes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        SeasonalTheme::create($this->validated($request));

        return redirect()->route('admin.seasonal-themes.index')->with('success', 'Tema stagionale salvato e lasciato disabilitato finché non attivato esplicitamente.');
    }

    public function update(Request $request, SeasonalTheme $seasonalTheme): RedirectResponse
    {
        $data = $this->validated($request);
        $data['manual_disabled_at'] = $request->boolean('clear_manual_disable') ? null : $seasonalTheme->manual_disabled_at;
        $data['manual_disabled_by'] = $request->boolean('clear_manual_disable') ? null : $seasonalTheme->manual_disabled_by;
        $seasonalTheme->update($data);

        return redirect()->route('admin.seasonal-themes.index')->with('success', 'Configurazione stagionale aggiornata.');
    }

    public function disable(Request $request, SeasonalTheme $seasonalTheme): RedirectResponse
    {
        $seasonalTheme->update([
            'manual_disabled_at' => now(),
            'manual_disabled_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.seasonal-themes.index')->with('success', 'Tema disabilitato manualmente in modo persistente.');
    }

    public function preview(SeasonalTheme $seasonalTheme): RedirectResponse
    {
        return redirect()->route('home', ['seasonal_theme_preview' => $seasonalTheme->id])
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'theme' => ['required', 'string', 'in:'.implode(',', array_keys($this->resolver->themes()))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'enabled' => ['nullable', 'boolean'],
        ]) + [
            'enabled' => $request->boolean('enabled'),
            'priority' => (int) $request->input('priority', 100),
        ];
    }
}
