@php
    $analysisRoute = $analysisRouteOverride ?? request()->route()?->getName() ?? '';
    $analysisGuidance = config('analysis-guidance')[substr($analysisRoute, 6)] ?? null;
    $analysisActions = [
        'admin.editorial-operations' => ['admin.articles.calendar', 'Apri il calendario'],
        'admin.scheduled-publications-report' => ['admin.articles.calendar', 'Verifica gli slot nel calendario'],
        'admin.internal-link-audit' => ['admin.editorial-quality', 'Controlla la qualità editoriale'],
        'admin.article-discovery-audit' => ['admin.internal-link-audit', 'Controlla i collegamenti interni'],
        'admin.topical-authority' => ['admin.organic-discovery-readiness', 'Apri il controllo per articolo'],
        'admin.search-opportunities' => ['admin.search-opportunities.import-form', 'Importa i dati di ricerca'],
        'admin.search-console-baseline-report' => ['admin.search-opportunities.import-form', 'Importa i dati di ricerca'],
        'admin.search-console-coverage' => ['admin.search-console-coverage.import-form', 'Importa i dati di indicizzazione'],
    ];
    $analysisAction = $analysisActions[$analysisRoute] ?? null;
@endphp

@if(str_starts_with($analysisRoute, 'admin.') && $analysisGuidance)
    <details class="admin-card" style="margin-bottom:1rem;">
        <summary style="cursor:pointer;">Come interpretare i rilievi</summary>
        <p>{{ $analysisGuidance[0] }}</p>
        <p>{{ $analysisGuidance[1] }}</p>
        @if($analysisRoute !== 'admin.public-health')
            <p>La correzione in blocco non è disponibile in questa area. Apri il dettaglio del rilievo per vedere il passaggio applicabile.</p>
        @endif
        @if($analysisAction)
            <p><a href="{{ route($analysisAction[0]) }}">{{ $analysisAction[1] }}</a></p>
        @endif
    </details>
@endif
