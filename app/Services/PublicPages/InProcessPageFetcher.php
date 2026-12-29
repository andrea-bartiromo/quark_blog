<?php

namespace App\Services\PublicPages;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cantiere 22/23 (programma 100-cantieri Kairus). Un GET in-process
 * verso una rotta di QUESTA stessa applicazione — stesso meccanismo di
 * `Illuminate\Foundation\Testing\Concerns\MakesHttpRequests::call()`
 * (`HttpKernel::handle()` + `terminate()`), mai una vera chiamata di
 * rete in uscita. Estratto come classe dedicata perché sia
 * `PublicPageSeoAudit` (Cantiere 22) sia gli audit successivi che
 * verificano più pagine reali (Cantiere 23) hanno bisogno esattamente
 * dello stesso meccanismo — mai una sua duplicazione.
 *
 * Il marcatore di audit resta negli attributi interni della richiesta.
 */
class InProcessPageFetcher
{
    public const AUDIT_ATTRIBUTE = 'kairus.internal-audit';

    public function fetch(string $url): Response
    {
        $kernel = app(HttpKernel::class);
        $outerRequest = app('request');
        $session = session();
        $sessionId = $session->getId();
        $request = Request::create($url, 'GET');
        $request->attributes->set(self::AUDIT_ATTRIBUTE, true);

        try {
            // Gli altri sistemi di analytics riconoscono anche il marcatore storico.
            $request->headers->set('X-Kairus-Internal-Audit', '1');
            $response = $kernel->handle($request);
            $kernel->terminate($request, $response);

            return $response;
        } finally {
            $session->setId($sessionId);
            app()->instance('request', $outerRequest);
            Facade::clearResolvedInstance('request');
        }
    }
}
