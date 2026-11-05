<?php

use App\Console\Commands\FetchNewsAndGenerateDrafts;
use App\Http\Middleware\EditorMiddleware;
use App\Http\Middleware\ForceHttpsUrlScheme;
use App\Http\Middleware\LoginRateLimiter;
use App\Http\Middleware\LogLoginAttempts;
use App\Http\Middleware\PreventSeasonalThemePreviewCaching;
use App\Http\Middleware\RecordNotFoundHits;
use App\Http\Middleware\RedazioneMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require base_path('routes/content-clusters-admin.php');
            require base_path('routes/content-clusters-public.php');
            require base_path('routes/content-graph-admin.php');
        },
    )
    ->withCommands([
        // Application::configure() già chiama withCommands() una prima
        // volta di default (nessun argomento), che registra
        // app_path('Console/Commands') come directory da scoprire — è
        // per QUELLA chiamata implicita, non per questa, che ogni comando
        // sotto app/Console/Commands/ risultava comunque registrato anche
        // quando qui sotto ne compariva esplicitamente solo uno. Questa
        // seconda chiamata di withCommands() si limita ad AGGIUNGERE
        // (le due chiamate si sommano, non si sostituiscono — vedi
        // ApplicationBuilder::withCommands()), quindi la lista qui sotto
        // non è mai stata l'elenco completo dei comandi registrati, per
        // quanto sembrasse esserlo a chi legge solo questo file. Rendiamo
        // la directory esplicita anche qui: stesso comportamento a
        // runtime, ma questo file smette di dipendere in silenzio da una
        // chiamata implicita fatta altrove nel framework.
        app_path('Console/Commands'),
        FetchNewsAndGenerateDrafts::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'redazione' => RedazioneMiddleware::class,
            'editor' => EditorMiddleware::class,
            'login.limit' => LoginRateLimiter::class,
            'login.log' => LogLoginAttempts::class,
        ]);
        $middleware->prepend(ForceHttpsUrlScheme::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->append(PreventSeasonalThemePreviewCaching::class);
        $middleware->append(RecordNotFoundHits::class);
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $e, $request) {
            $code = $e->getStatusCode();

            $viewMap = [404 => 'errors.404', 403 => 'errors.403', 500 => 'errors.500'];
            if (isset($viewMap[$code]) && view()->exists($viewMap[$code])) {
                return response()->view($viewMap[$code], ['exception' => $e], $code);
            }
        });
    })->create();
