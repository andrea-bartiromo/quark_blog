<?php

namespace App\Services;

use App\Models\SeasonalTheme;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

class SeasonalThemeResolver
{
    public const TIMEZONE = 'Europe/Rome';

    private const REQUEST_RESOLVED_ATTRIBUTE = '_kairus.seasonal_theme.resolved';

    private const REQUEST_VALUE_ATTRIBUTE = '_kairus.seasonal_theme.value';

    /** @var array<string, array{label: string, class: string, stylesheet: string}> */
    private const CATALOG = [
        'christmas' => [
            'label' => 'Natale sobrio',
            'class' => 'seasonal-theme--christmas',
            'stylesheet' => 'css/seasonal-theme-christmas.css',
        ],
    ];

    /** @return array<string, string> */
    public function themes(): array
    {
        return collect(self::CATALOG)->mapWithKeys(
            fn (array $theme, string $key) => [$key => $theme['label']]
        )->all();
    }

    /** @return array{theme: SeasonalTheme, class: string, stylesheet: string}|null */
    public function forRequest(Request $request, ?CarbonInterface $now = null): ?array
    {
        $memoize = $now === null;

        // The layout resolves once and passes the result to head. This guard
        // keeps that invariant even if another public partial calls us: one
        // bounded lookup per HTTP request, never one lookup per component.
        // An explicit clock is intentionally not memoized for boundary tests.
        if ($memoize && $request->attributes->get(self::REQUEST_RESOLVED_ATTRIBUTE) === true) {
            return $request->attributes->get(self::REQUEST_VALUE_ATTRIBUTE);
        }

        if ($preview = $this->preview($request)) {
            $result = $this->presentation($preview);
        } else {
            // Database timestamps use UTC; only form input/output use Europe/Rome.
            $now = ($now ?? now())->utc();

            $theme = SeasonalTheme::query()
                ->where('enabled', true)
                ->whereNull('manual_disabled_at')
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>', $now)
                ->orderByDesc('priority')
                ->orderByDesc('starts_at')
                ->orderBy('id')
                ->first();

            $result = $theme ? $this->presentation($theme) : null;
        }

        if ($memoize) {
            $request->attributes->set(self::REQUEST_RESOLVED_ATTRIBUTE, true);
            $request->attributes->set(self::REQUEST_VALUE_ATTRIBUTE, $result);
        }

        return $result;
    }

    /** @return array{theme: SeasonalTheme, class: string, stylesheet: string} */
    private function presentation(SeasonalTheme $theme): array
    {
        $definition = self::CATALOG[$theme->theme];

        return [
            'theme' => $theme,
            'class' => $definition['class'],
            'stylesheet' => $definition['stylesheet'],
        ];
    }

    private function preview(Request $request): ?SeasonalTheme
    {
        $id = $request->query('seasonal_theme_preview');
        $user = $request->user();

        if (! $id || ! $user?->isEditor()) {
            return null;
        }

        return SeasonalTheme::query()
            ->whereKey($id)
            ->whereIn('theme', array_keys(self::CATALOG))
            ->first();
    }
}
