<?php

namespace App\Services;

use App\Models\SeasonalTheme;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Throwable;

class SeasonalThemeResolver
{
    public const TIMEZONE = 'Europe/Rome';

    private const REQUEST_RESOLVED_ATTRIBUTE = '_kairus.seasonal_theme.resolved';

    public const PREVIEW_SESSION_KEY = 'kairus.seasonal_theme.preview_id';

    private const REQUEST_VALUE_ATTRIBUTE = '_kairus.seasonal_theme.value';

    /** @var array<string, array{label: string, class: string, stylesheet: string, editorial_band: bool}> */
    private const CATALOG = [
        'christmas' => [
            'label' => 'Natale sobrio',
            'class' => 'seasonal-theme--christmas',
            'stylesheet' => 'css/seasonal-theme-christmas.css',
            'editorial_band' => true,
        ],
    ];

    /** @return array<string, string> */
    public function themes(): array
    {
        return collect(self::CATALOG)->mapWithKeys(
            fn (array $theme, string $key) => [$key => $theme['label']]
        )->all();
    }

    /** @return array{theme: SeasonalTheme, class: string, stylesheet: string, editorial_band: bool, preview: bool}|null */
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

        try {
            if ($preview = $this->preview($request)) {
                $result = $this->presentation($preview, true);
            } else {
                // Database timestamps use UTC; only form input/output use Europe/Rome.
                $result = ($theme = $this->activeTheme(($now ?? now())->utc()))
                    ? $this->presentation($theme, false)
                    : null;
            }
        } catch (QueryException $exception) {
            // A missing migration or a temporarily unavailable database must
            // never make otherwise static public/error pages unavailable.
            // Do not catch arbitrary failures: syntax, model, view and
            // presentation errors still surface normally.
            if (! $this->canFallbackFrom($exception)) {
                throw $exception;
            }

            $result = null;
        }

        // The fallback is deliberately memoized too: head and layout share a
        // single failed attempt for this request, with no persistent cache
        // that could outlive a manual disable or a scheduled boundary.
        if ($memoize) {
            $request->attributes->set(self::REQUEST_RESOLVED_ATTRIBUTE, true);
            $request->attributes->set(self::REQUEST_VALUE_ATTRIBUTE, $result);
        }

        return $result;
    }

    /** @return array{theme: SeasonalTheme, class: string, stylesheet: string, editorial_band: bool, preview: bool} */
    private function presentation(SeasonalTheme $theme, bool $preview): array
    {
        $definition = self::CATALOG[$theme->theme];

        return [
            'theme' => $theme,
            'class' => $definition['class'],
            'stylesheet' => $definition['stylesheet'],
            'editorial_band' => $definition['editorial_band'],
            'preview' => $preview,
        ];
    }

    protected function activeTheme(CarbonInterface $now): ?SeasonalTheme
    {
        return SeasonalTheme::query()
            ->where('enabled', true)
            ->whereNull('manual_disabled_at')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now)
            ->orderByDesc('priority')
            ->orderByDesc('starts_at')
            ->orderBy('id')
            ->first();
    }

    private function preview(Request $request): ?SeasonalTheme
    {
        $user = $request->user();

        if (! $user?->isEditor()) {
            return null;
        }

        $id = $request->query('seasonal_theme_preview')
            ?? $request->session()->get(self::PREVIEW_SESSION_KEY);

        if (! $id) {
            return null;
        }

        return SeasonalTheme::query()
            ->whereKey($id)
            ->whereIn('theme', array_keys(self::CATALOG))
            ->first();
    }

    private function canFallbackFrom(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        if (
            str_contains($message, 'seasonal_themes')
            && (
                str_contains($message, 'no such table')
                || str_contains($message, "doesn't exist")
            )
        ) {
            return true;
        }

        foreach ($this->exceptionChain($exception) as $throwable) {
            $code = (int) $throwable->getCode();
            $message = strtolower($throwable->getMessage());

            if (in_array($code, [1049, 2002, 2003, 2006, 2013], true)) {
                return true;
            }

            if (
                str_contains($message, 'connection refused')
                || str_contains($message, 'server has gone away')
                || str_contains($message, 'lost connection')
                || str_contains($message, 'could not find driver')
            ) {
                return true;
            }
        }

        return false;
    }

    /** @return iterable<int, Throwable> */
    private function exceptionChain(Throwable $exception): iterable
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            yield $current;
        }
    }
}
