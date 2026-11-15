@extends('layouts.app')
@php
  $pageNumber = $articles->currentPage();
  $pageSeoSuffix = $pageNumber > 1 ? ' — Pagina '.$pageNumber : '';
  $pageDescriptionSuffix = $pageNumber > 1 ? ' Pagina '.$pageNumber.'.' : '';
@endphp
@php
  $categorySeoTitle = $slug === 'intelligenza-artificiale'
      ? 'Intelligenza artificiale: guide e applicazioni | Kairus'.$pageSeoSuffix
      : $categoryLabel.$pageSeoSuffix.' — '.config('laboratorio.name');

  $categorySeoDescription = $slug === 'intelligenza-artificiale'
      ? 'LLM, IA generativa, diagnosi medica e robotica: guide chiare per capire come funziona l’intelligenza artificiale e dove viene applicata.'.$pageDescriptionSuffix
      : 'Tutti gli articoli di Kairus su '.$categoryLabel.': scienza, tecnologia e innovazione spiegate in modo moderno.'.$pageDescriptionSuffix;
@endphp
@section('title', $categorySeoTitle)
@section('description', $categorySeoDescription)

{{--
    Canonical auto-referenziale per pagina: stessa logica di notizie.blade.php
    (pagina 1 senza query string, pagina N>1 su se stessa, mai su pagina 1;
    costruito da route(), non da request()->fullUrl()).
--}}
@section('canonical', $articles->currentPage() > 1
    ? route('categoria', ['slug' => $slug, 'page' => $articles->currentPage()])
    : route('categoria', $slug))

@section('head')
{{-- Cantiere 11: difesa in profondità — la rotta di anteprima è già
     staff-only (auth+editor), ma un noindex esplicito replica qui la
     stessa garanzia già data a ogni vista admin (layouts/admin.blade.php)
     nel caso, remoto, in cui il layout pubblico venga mai servito senza
     quel gate. --}}
@if($previewMode ?? false)<meta name="robots" content="noindex,nofollow">@endif
@if($previousPageUrl)<link rel="prev" href="{{ $previousPageUrl }}">@endif
@if($nextPageUrl)<link rel="next" href="{{ $nextPageUrl }}">@endif
@include('collections.partials.structured-data', ['collectionName' => $categoryLabel])
@endsection

@section('content')
{{--
    Cantiere F — Archives Visual Adoption (Prompt 144-150). Due varianti
    di hero mutuamente esclusive: con immagine di sfondo
    (.category-premium-hero, stessa struttura overlay+testo sovrapposto
    dell'hero articolo — x-kairus.page-header non ha slot per
    un'immagine di sfondo, stessa motivazione già documentata nel
    Cantiere E) e senza (.public-hero--light, superficie piatta, adottata
    con x-kairus.page-header senza perdita di contenuto come in
    notizie.blade.php). Per coerenza tra le due varianti (lo stesso slug
    categoria può passare dall'una all'altra semplicemente aggiungendo/
    rimuovendo un'immagine in redazione) si mantiene lo stesso trattamento
    "solo token" su entrambe, invece di far dipendere la scelta del
    componente da un dato mutevole.
--}}
@if($previewMode ?? false)
{{--
    Cantiere 11 (programma 100-cantieri Kairus): banner di sola anteprima,
    visibile solo quando Admin\CategoryController::preview() passa
    previewMode=true — mai sulla pagina pubblica reale (ArticleController::
    category() non imposta mai questa variabile). Stile inline, non in
    public-premium.css/editorial-system.css: quei fogli sono caricati su
    OGNI pagina pubblica, e questo banner non deve mai pesare lì.
--}}
<div style="background:#fef3c7;color:#78350f;padding:.85rem 1rem;text-align:center;font-weight:700;font-size:.88rem;">
  Anteprima amministrativa — questa pagina categoria non è ancora pubblica.
</div>
@endif

<div class="public-shell">
  <div class="container container--wide">

    @if($categoryImage)
    <section class="category-premium-hero kairus-tone-navy">
      <x-responsive-image
          :diskName="'categories/'.$categoryImage"
          :alt="$categoryLabel"
          loading="eager"
          fetchpriority="high"
          :sizes="'(max-width: 900px) 100vw, 1240px'"
          :onerrorSrc="asset('assets/img/hero-placeholder.svg')"
      />

      <div class="category-premium-hero__content">
        <span class="public-hero__kicker">Kairus Category</span>

        <h1 class="kairus-category-hero__title">{{ $categoryLabel }}</h1>

        @if($categoryDescription)
        <p>{{ $categoryDescription }}</p>
        @endif

        <div class="public-hero__meta">
          <span>{{ $articles->total() }} articoli</span>
          <span>·</span>
          <span>Aggiornamento continuo</span>
        </div>
      </div>
    </section>
    @else
    {{--
        $categoryDescription non è usata in questo ramo (invariato:
        anche nel markup legacy questa variante mostrava solo il testo
        generico, mai la descrizione reale — quella compariva SOLO nel
        ramo con immagine, sopra). Non è un'incoerenza introdotta qui:
        per non alterare comportamenti esistenti fuori dal perimetro
        "adozione visiva" di questo cantiere, il ramo resta quello che era.
    --}}
    <x-kairus.page-header
        eyebrow="Kairus Category"
        :title="$categoryLabel"
        :lead="'Approfondimenti, analisi e storie dedicate al mondo '.strtolower($categoryLabel).'.'"
    >
      <x-slot:meta>
        <span>{{ $articles->total() }} articoli</span>
      </x-slot:meta>
    </x-kairus.page-header>
    @endif

    {{--
        Cantiere 1/2 (programma 100-cantieri Kairus): chip "Argomenti" sotto
        l'header, componente condiviso con notizie.blade.php
        (x-topic-chips, componente condiviso — non sotto components/kairus/
        perché riusa .public-pill-row del tema "public", non i token del
        design system Kairus, vedi il commento nel componente stesso).
        $categoryOptions qui è Category::publicOptions()
        passato esplicitamente da ArticleController::category() (mai la
        lista che include bozza/programmata/disattivata usata sopra solo
        per il controllo 404).
    --}}
    <x-topic-chips :options="$categoryOptions" :current="$slug" />

    <section class="public-feature-band">
      <span class="public-hero__kicker">Editorial Focus</span>
      <h2>Dentro {{ $categoryLabel }}</h2>
      {{--
          Cantiere 49 (programma "100 cantieri Kairus"): quando un editore
          ha scritto una nota di curatela per questa categoria
          (Category::curator_note, admin/categories-edit.blade.php), sostituisce
          il paragrafo generico identico per ogni categoria — mai
          generata automaticamente, solo resa se presente. Nessuna
          categoria esistente cambia aspetto finché nessuno la compila.
      --}}
      @if($categoryModel?->curator_note)
        <p>{{ $categoryModel->curator_note }}</p>
      @else
        <p>
          Kairus seleziona notizie, ricerca, scenari e innovazioni per raccontare
          il presente e il futuro di {{ strtolower($categoryLabel) }} con un linguaggio chiaro,
          visivo e accessibile.
        </p>
      @endif

      @if($category === 'intelligenza-artificiale')
        <a href="{{ route('turing') }}">Esplora la Turing Experience →</a>
      @endif
    </section>

    {{--
        Cantiere 50 (programma "100 cantieri Kairus"): articolo "in
        evidenza" scelto manualmente da un editore per QUESTA categoria
        (Category::featured_article_id, admin/categories-edit.blade.php) —
        asse ortogonale ad Article::featured (hero homepage sito-wide,
        Cantiere 36). $featuredArticle arriva già filtrato per idoneità
        da Category::featuredArticleForDisplay(): se null (nessuna
        selezione, o l'articolo scelto non è più pubblicato/non è più di
        questa categoria) questo blocco semplicemente non compare — zero
        regressioni per ogni categoria esistente. Resta anche nella
        griglia sottostante, mai escluso: stesso trattamento già in uso
        per ContentCluster::pillar_article_id (Percorsi).
    --}}
    @if($featuredArticle)
    <section class="public-feature-band" aria-labelledby="category-featured-title">
      <span class="public-hero__kicker">In evidenza</span>
      <h2 id="category-featured-title">{{ $featuredArticle->title }}</h2>
      @if($featuredArticle->excerpt)
        <p>{{ Str::limit($featuredArticle->excerpt, 200) }}</p>
      @endif
      <a href="{{ route('articolo', $featuredArticle->slug) }}">Leggi l'articolo →</a>
    </section>
    @endif

    <div class="public-premium-layout kairus-sidebar-layout">
      <section>

        <div class="public-section-head">
          <div>
            <span>Latest stories</span>
            <h2>Ultimi articoli</h2>
          </div>
        </div>

        <ul class="public-card-grid kairus-archive-grid">
          @forelse($articles as $article)
          <li>
            <x-kairus.article-card
                :href="route('articolo', $article->slug)"
                :title="$article->title"
                :excerpt="Str::limit($article->excerpt, 118)"
                :category-label="$categoryLabel"
            >
              <x-slot:image>
                <x-responsive-image
                    :diskName="$article->cover_image ?: null"
                    :src="asset('assets/img/placeholder-1.svg')"
                    :onerrorSrc="asset('assets/img/placeholder-1.svg')"
                    :alt="$article->title"
                    :sizes="'(max-width: 900px) 100vw, 33vw'"
                />
              </x-slot:image>
              <x-slot:meta>
                <x-kairus.article-meta
                    :author="Str::before($article->author->name, ' ')"
                    :read-minutes="$article->read_minutes"
                    density="compact"
                />
              </x-slot:meta>
            </x-kairus.article-card>
          </li>
          {{--
              Cantiere 1 (programma 100-cantieri Kairus): newsletter CTA
              dopo la terza card, solo quando esistono altre card dopo
              (mai su una pagina da 1-3 articoli, dove non c'è nulla da
              "interrompere"). grid-column:1/-1 (editorial-system.css) la
              fa occupare l'intera riga della griglia.

              Cantiere 3: role="presentation" su questo <li> — non è un
              articolo come gli altri <li> del <ul>, ed è l'unico modo per
              non far annunciare a chi naviga con screen reader un elenco
              di "N articoli" che in realtà ne contiene N-1 più un modulo
              di iscrizione. Il contenuto resta comunque raggiungibile:
              newsletter-cta.blade.php è un <section> con nome accessibile
              proprio (landmark "region"), non un elemento nascosto.
          --}}
          @if($loop->iteration === 3 && ! $loop->last)
          <li class="kairus-category-newsletter-slot" role="presentation">
            @include('categories.partials.newsletter-cta')
          </li>
          @endif
          @empty
          {{-- Nessuna categoria hardcoded qui: la stessa vista serve ogni
               slug, quindi il messaggio resta generico e onesto (nessun
               contenuto "in arrivo" inventato) per qualunque categoria con
               zero articoli pubblicati — non solo Fisica appena creata. --}}
          <x-kairus.empty-state
              title="Nessun articolo pubblicato ancora"
              :message="'Kairus sta preparando i primi contenuti per '.$categoryLabel.'. Torna presto per scoprirli.'"
              icon="notice"
          />
          @endforelse
        </div>

        @if($articles->hasPages())
        <div class="kairus-category-pagination">
          {{ $articles->links('components.pagination', ['firstPageUrl' => $firstPageUrl, 'showNumbers' => false, 'showDisabled' => false]) }}
        </div>
        @endif

      </section>

      <aside>
        <div class="public-sidebar-card">
          @include('components.sidebar')
        </div>
      </aside>
    </div>

  </div>

  @include('categories.partials.continue-exploring')
</div>
@endsection
