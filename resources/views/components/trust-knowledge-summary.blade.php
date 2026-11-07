{{-- Internal, editor-only trust preview: editorial prose remains escaped; only safe
     http/https references are listed separately and receive local keyboard links. --}}
@props([
    'consenso',
    'incertezza',
    'cosaManca' => null,
    'editorialNotes' => [],
])

@php
    $presenter = \App\Support\TrustKnowledgeSourcePresenter::class;
    $sections = [
        'consenso' => $presenter::splitRecognizedSourcesSection($consenso),
        'incertezza' => $presenter::splitRecognizedSourcesSection($incertezza),
        'cosaManca' => $cosaManca ? $presenter::splitRecognizedSourcesSection($cosaManca) : null,
    ];
    $sourceSections = collect($sections)->pluck('source_section')->filter()->values();
    $sourceLabels = $presenter::labelsFromStructuredSources($sourceSections->all());
    $sources = collect($presenter::sources([$consenso, $incertezza, $cosaManca]))
        ->map(fn (array $source) => [
            ...$source,
            'label' => $sourceLabels[$source['url']] ?? $source['label'],
        ])
        ->all();
@endphp

<div class="trust-knowledge-summary">
  <section class="premium-static-section premium-copy-card trust-knowledge-summary__card trust-knowledge-summary__card--consenso" aria-labelledby="trust-consensus-title">
    <div class="trust-knowledge-summary__heading">
      <span class="trust-knowledge-summary__icon" aria-hidden="true">✓</span>
      <div>
        <p class="trust-knowledge-summary__eyebrow">Consenso</p>
        <h2 id="trust-consensus-title">Cosa sappiamo</h2>
      </div>
    </div>
    @if(filled($editorialNotes['consenso'] ?? null))
      <p class="trust-knowledge-summary__editorial-note"><span>Proposta editoriale da revisionare</span>{{ $editorialNotes['consenso'] }}</p>
    @endif
    <p class="trust-knowledge-summary__prose">{!! $presenter::prose($sections['consenso']['body'], $sources) !!}</p>
  </section>

  <section class="premium-static-section premium-copy-card trust-knowledge-summary__card trust-knowledge-summary__card--uncertainty" aria-labelledby="trust-uncertainty-title">
    <div class="trust-knowledge-summary__heading">
      <span class="trust-knowledge-summary__icon" aria-hidden="true">?</span>
      <div>
        <p class="trust-knowledge-summary__eyebrow">Incertezza</p>
        <h2 id="trust-uncertainty-title">Cosa resta discusso</h2>
      </div>
    </div>
    @if(filled($editorialNotes['incertezza'] ?? null))
      <p class="trust-knowledge-summary__editorial-note"><span>Proposta editoriale da revisionare</span>{{ $editorialNotes['incertezza'] }}</p>
    @endif
    <p class="trust-knowledge-summary__prose">{!! $presenter::prose($sections['incertezza']['body'], $sources) !!}</p>
  </section>

  @if($cosaManca)
  <section class="premium-static-section premium-copy-card trust-knowledge-summary__card trust-knowledge-summary__card--missing" aria-labelledby="trust-missing-title">
    <div class="trust-knowledge-summary__heading">
      <span class="trust-knowledge-summary__icon" aria-hidden="true">→</span>
      <div>
        <p class="trust-knowledge-summary__eyebrow">Limiti</p>
        <h2 id="trust-missing-title">Cosa manca</h2>
      </div>
    </div>
    @if(filled($editorialNotes['cosaManca'] ?? null))
      <p class="trust-knowledge-summary__editorial-note"><span>Proposta editoriale da revisionare</span>{{ $editorialNotes['cosaManca'] }}</p>
    @endif
    <p class="trust-knowledge-summary__prose">{!! $presenter::prose($sections['cosaManca']['body'], $sources) !!}</p>
  </section>
  @endif

  @if($sources)
  <section class="premium-static-section premium-copy-card trust-knowledge-summary__sources" aria-labelledby="trust-sources-title">
    <div class="trust-knowledge-summary__heading">
      <span class="trust-knowledge-summary__icon" aria-hidden="true">↗</span>
      <div>
        <p class="trust-knowledge-summary__eyebrow">Riferimenti</p>
        <h2 id="trust-sources-title">Fonti e riferimenti</h2>
      </div>
    </div>
    <p class="trust-knowledge-summary__sources-intro">Quando presenti, i richiami numerati nel testo portano a questa lista. Il formato attuale conserva gli URL citati, quindi il dominio è usato come fallback trasparente quando non sono disponibili titolo e autore o ente.</p>
    <ol>
      @foreach($sources as $index => $source)
      <li id="trust-source-{{ $index + 1 }}">
        <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['label'] }} <span class="sr-only">(si apre in una nuova scheda)</span></a>
        <span>{{ $source['url'] }}</span>
      </li>
      @endforeach
    </ol>
  </section>
  @endif
</div>

<style>
  .trust-knowledge-summary {
    display: grid;
    gap: 1.25rem;
  }

  .trust-knowledge-summary__card,
  .trust-knowledge-summary__sources {
    border-left: 4px solid var(--color-primary, #0f766e);
    box-shadow: 0 12px 28px rgb(15 23 42 / .06);
  }

  .trust-knowledge-summary__card--uncertainty {
    border-left-color: #b45309;
  }

  .trust-knowledge-summary__card--missing {
    border-left-color: #7c3aed;
  }

  .trust-knowledge-summary__sources {
    border-left-color: #0f3d5e;
  }

  .trust-knowledge-summary__heading {
    display: flex;
    align-items: flex-start;
    gap: .85rem;
    margin-bottom: .85rem;
  }

  .trust-knowledge-summary__icon {
    align-items: center;
    background: color-mix(in srgb, var(--color-primary, #0f766e) 12%, white);
    border-radius: 999px;
    color: var(--color-primary, #0f766e);
    display: inline-flex;
    flex: 0 0 2rem;
    font-weight: 800;
    height: 2rem;
    justify-content: center;
    line-height: 1;
  }

  .trust-knowledge-summary__card--uncertainty .trust-knowledge-summary__icon {
    background: #fff7ed;
    color: #9a3412;
  }

  .trust-knowledge-summary__card--missing .trust-knowledge-summary__icon {
    background: #f5f3ff;
    color: #6d28d9;
  }

  .trust-knowledge-summary__sources .trust-knowledge-summary__icon {
    background: #eff6ff;
    color: #0f3d5e;
  }

  .trust-knowledge-summary__eyebrow {
    color: var(--text-muted, #475569);
    font-size: .78rem;
    font-weight: 800;
    letter-spacing: .09em;
    line-height: 1.2;
    margin: .15rem 0 .25rem;
    text-transform: uppercase;
  }

  .trust-knowledge-summary__heading h2 {
    margin: 0;
  }

  .trust-knowledge-summary__editorial-note {
    background: #f8fafc;
    border-left: 2px solid #cbd5e1;
    color: var(--text-muted, #475569);
    font-size: .94rem;
    line-height: 1.65;
    margin: 0 0 .9rem;
    padding: .65rem .8rem;
  }

  .trust-knowledge-summary__editorial-note span {
    color: var(--color-primary, #0f766e);
    display: block;
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .06em;
    margin-bottom: .25rem;
    text-transform: uppercase;
  }

  .trust-knowledge-summary__prose {
    line-height: 1.75;
    margin-bottom: 0;
  }

  .trust-knowledge-summary__reference,
  .trust-knowledge-summary__sources a {
    color: var(--color-primary, #0f766e);
    font-weight: 700;
    text-decoration-thickness: .12em;
    text-underline-offset: .16em;
  }

  .trust-knowledge-summary__reference:focus-visible,
  .trust-knowledge-summary__sources a:focus-visible {
    outline: 3px solid #f59e0b;
    outline-offset: 3px;
  }

  .trust-knowledge-summary__sources-intro {
    color: var(--text-muted, #475569);
    line-height: 1.65;
  }

  .trust-knowledge-summary__sources ol {
    margin: 1rem 0 0;
    padding-left: 1.5rem;
  }

  .trust-knowledge-summary__sources li + li {
    margin-top: .85rem;
  }

  .trust-knowledge-summary__sources li > span {
    display: block;
    color: var(--text-muted, #475569);
    font-size: .9em;
    overflow-wrap: anywhere;
  }
</style>
