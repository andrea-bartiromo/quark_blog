<?php

namespace App\Http\Middleware;

use App\Services\SeasonalThemeResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventSeasonalThemePreviewCaching
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->isEditorPreview($request)) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function isEditorPreview(Request $request): bool
    {
        return $request->user()?->isEditor()
            && (
                $request->query('seasonal_theme_preview')
                || ($request->hasSession() && $request->session()->has(SeasonalThemeResolver::PREVIEW_SESSION_KEY))
            );
    }
}
