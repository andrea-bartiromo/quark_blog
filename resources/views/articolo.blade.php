@extends('layouts.app')

@php
    $dataExercise = config('article-data-exercises.'.$article->id);
@endphp

@section('title', $article->metaTitle().' — '.config('laboratorio.name'))
@section('description', $article->metaDescription())
@section('og_type', 'article')
@section('robots', $article->metaRobots())
@section('canonical', $article->metaCanonicalUrl())
@section('og_title', $article->metaOgTitle())
@section('og_description', $article->metaOgDescription())
@section('og_image', $article->metaOgImage())
@section('twitter_title', $article->metaTwitterTitle())
@section('twitter_description', $article->metaTwitterDescription())
@section('twitter_image', $article->metaTwitterImage())

@section('head')
<link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/media-lightbox-trigger.css') }}">
<meta name="media-viewer-dialog-stylesheet" content="{{ \App\Support\VersionedAsset::url('css/media-lightbox.css') }}">
<noscript><link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/media-lightbox.css') }}"></noscript>
@if($microwaveParticipationEnabled ?? false)
<link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/microwave-participation-pilot.css') }}">
@endif
@if($timeDilationSimulatorEnabled ?? false)
<link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/time-dilation-simulator.css') }}">
@endif
@if($dataExercise !== null)
<link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/article-data-exercise.css') }}">
@endif
@if($pathNavigation)
<meta name="path-continuation-stylesheet" content="{{ \App\Support\VersionedAsset::url('css/content-clusters-article.css') }}">
<noscript><link rel="stylesheet" href="{{ \App\Support\VersionedAsset::url('css/content-clusters-article.css') }}"></noscript>
@endif
<meta property="article:published_time" content="{{ $article->published_at->toIso8601String() }}">
{{--
    article:modified_time volutamente assente: stessa motivazione già
    documentata per lastmod (sitemap) e dateModified (JSON-LD NewsArticle,
    articles/partials/structured-data.blade.php) — updated_at non è un
    segnale editoriale affidabile, viene toccato anche da
    $article->increment('views') e dal salvataggio del flusso di verifica
    editoriale senza alcuna modifica al contenuto. Prima di questa modifica
    il tag lo pubblicava comunque, incoerente con le altre due superfici.
--}}
<meta property="article:author" content="{{ $article->author->name }}">
<meta property="article:section" content="{{ $categoryOptions[$article->category] ?? $article->category }}">
@include('articles.partials.structured-data')

<style>
.reading-progress {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 9999;
    width: 0;
    height: 3px;
    background: linear-gradient(90deg, #0d9488, #67e8f9);
    transition: width 0.08s linear;
}

.article-premium__layout > .article-premium__aside {
    position: static !important;
    top: auto !important;
    right: auto !important;
    bottom: auto !important;
    left: auto !important;
    align-self: start !important;
    transform: none !important;
}

.article-premium__aside > .toc-panel--desktop,
.article-premium__aside > .toc-panel {
    position: static !important;
    top: auto !important;
    right: auto !important;
    bottom: auto !important;
    left: auto !important;
    inset: auto !important;
    width: auto !important;
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    overflow: visible !important;
    transform: none !important;
}

.article-premium__aside > .toc-panel--desktop .toc-nav,
.article-premium__aside > .toc-panel .toc-nav {
    position: static !important;
    top: auto !important;
    right: auto !important;
    bottom: auto !important;
    left: auto !important;
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    overflow: visible !important;
    transform: none !important;
}
</style>
@endsection

@section('content')
<div class="reading-progress" id="reading-progress"></div>

@php
    $categoryLabel = $categoryOptions[$article->category] ?? $article->category;
    $cover = asset('assets/img/'.($article->cover_image ?? 'hero-placeholder.svg'));
    $bodyParts = explode('---', (string) $article->body);
    $mainBody = $bodyParts[0] ?? (string) $article->body;
    $sources = isset($bodyParts[1]) ? trim($bodyParts[1]) : null;
    $isHtml = strip_tags($mainBody) !== $mainBody;
    $relatedItems = collect($related ?? []);
    $tableOfContents = app(\App\Services\TableOfContentsService::class);
    $toc = $isHtml ? $tableOfContents->build($mainBody) : ['html' => $mainBody, 'items' => []];
    $articleBodyImageService = app(\App\Services\ArticleBodyImageService::class);
    $mainBodyWithTocIds = $isHtml ? $articleBodyImageService->applyLazyLoading($toc['html']) : $toc['html'];
    // Cantiere 97 (100 cantieri Kairus) — secondo passaggio DOM separato,
    // vedi ArticleBodyImageService::applyMediaAttribution(): mostra
    // credito/licenza per le immagini del corpo provenienti dalla Libreria
    // media che hanno un credito compilato.
    $mainBodyWithTocIds = $isHtml ? $articleBodyImageService->applyMediaAttribution($mainBodyWithTocIds) : $mainBodyWithTocIds;
    $tocItems = $toc['items'];

    // Cantiere E (Prompt 119) — Tabelle responsive senza distruggerne la
    // struttura: nessuna tabella <table> più larga della colonna deve
    // rendere l'intera pagina scorrevole in orizzontale, né perdere dati.
    // Un wrapper con overflow-x proprio (.kairus-table-scroll, in
    // editorial-system.css) risolve senza toccare gli attributi/il
    // contenuto della tabella stessa — semplice preg_replace, non una
    // trasformazione DOM come ArticleBodyImageService (qui non serve
    // leggere/scrivere attributi, solo avvolgere il tag) e senza alcun
    // rischio dell'edge-case di parsing HTML già documentato lì.
    if ($isHtml && str_contains($mainBodyWithTocIds, '<table')) {
        $mainBodyWithTocIds = preg_replace(
            '/(<table\b[^>]*>.*?<\/table>)/is',
            '<div class="kairus-table-scroll">$1</div>',
            $mainBodyWithTocIds
        );
    }

    // Pilot #1: l'HTML viene inserito davanti all'h2 editoriale specifico,
    // senza alterare article.body. Se l'ancora non esiste, non appare nulla.
    if (($microwaveParticipationEnabled ?? false) && $isHtml) {
        $mainBodyWithTocIds = app(\App\Services\MicrowaveParticipationPilot::class)->insertBeforeAnchor(
            $mainBodyWithTocIds,
            view('components.article.microwave-participation-pilot')->render(),
        );
    }

    if ($dataExercise !== null && $isHtml) {
        $headings = collect($tocItems)->flatMap(fn (array $item) => [$item, ...$item['children']])->all();
        $sectionIndex = array_search($dataExercise['after_section'], array_column($headings, 'text'), true);
        $nextSection = $sectionIndex === false ? null : ($headings[$sectionIndex + 1] ?? null);

        if (($nextSection['text'] ?? null) === $dataExercise['before_section']) {
            $mainBodyWithTocIds = $tableOfContents->insertBeforeHeading(
                $mainBodyWithTocIds,
                $nextSection['id'],
                view($dataExercise['view'] ?? 'components.article.data-exercise', ['exercise' => $dataExercise])->render(),
            ) ?? $mainBodyWithTocIds;
        }
    }

    $timeDilationSimulatorInBody = false;
    if (($timeDilationSimulatorEnabled ?? false) && $isHtml) {
        $bodyWithSimulator = $tableOfContents->insertBeforeHeading(
            $mainBodyWithTocIds,
            'ma-allora-ognuno-vede-rallentare-lorologio-dellaltro',
            view('components.article.time-dilation-simulator')->render(),
        );
        if ($bodyWithSimulator !== null) {
            $mainBodyWithTocIds = $bodyWithSimulator;
            $timeDilationSimulatorInBody = true;
        }
    }
@endphp

<div class="public-shell">
    <article class="article-premium" data-interactive-article="{{ $article->id }}">
        @include('articles.partials.breadcrumb')
        @include('articles.partials.hero')
        @include('articles.partials.reading-progress-banner')
        <div class="article-premium__layout kairus-sidebar-layout">
            <main>
                @include('articles.partials.toc', ['tocVariant' => 'toc-panel--mobile'])
                {{--
                    Cantiere 95 — variante mobile del toggle "Modalità
                    studio", prima del corpo articolo: stesso motivo del
                    toc-panel--mobile appena sopra, vedi
                    articles/partials/study-mode-toggle.blade.php.
                --}}
                @include('articles.partials.study-mode-toggle', ['studyModeVariant' => 'study-mode-toggle--mobile'])
                @include('articles.partials.body')
                {{-- Manual references remain intact; only non-duplicate dedicated items follow. --}}
                <x-article.primary-sources
                    :sources="$primarySources"
                    :supplementary="$hasManualSourcesSection"
                />
                @include('articles.partials.path-continuation')
                @include('articles.partials.continue-reading')
                @include('articles.partials.newsletter-band')
                @include('articles.partials.related-articles')
            </main>
            <aside class="article-premium__aside" style="position:static !important;top:auto !important;right:auto !important;bottom:auto !important;left:auto !important;align-self:start !important;transform:none !important;">
                @include('articles.partials.toc', ['tocVariant' => 'toc-panel--desktop'])
                @include('articles.partials.author-card')
                @include('articles.partials.save-for-later')
                @include('articles.partials.study-mode-toggle', ['studyModeVariant' => 'study-mode-toggle--desktop'])
                @include('articles.partials.share-card')
                @include('components.sidebar')
            </aside>
        </div>
    </article>
</div>
@endsection

@push('scripts')
    @unless($previewMode ?? false)
        <script defer src="{{ \App\Support\VersionedAsset::url('js/article-interactive-analytics.js') }}"></script>
    @endunless
    @include('articles.partials.scripts')
    @include('partials.content-clusters-analytics')
    @include('partials.reading-progress-script')
    @include('partials.study-mode-script')
    @if($microwaveParticipationEnabled ?? false)
        @include('articles.partials.microwave-participation-pilot-script')
    @endif
    @if($timeDilationSimulatorEnabled ?? false)
        <script defer src="{{ \App\Support\VersionedAsset::url('js/time-dilation-simulator.js') }}"></script>
    @endif
@endpush
