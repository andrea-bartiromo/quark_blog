{{-- Internal, editor-only trust preview: editorial prose remains escaped; only safe
     http/https references are listed separately and receive local keyboard links. --}}
@props([
    'consenso',
    'incertezza',
    'cosaManca' => null,
])

@php
    $sources = \App\Support\TrustKnowledgeSourcePresenter::sources([$consenso, $incertezza, $cosaManca]);
@endphp

<div class="trust-knowledge-summary">
  <section class="premium-static-section premium-copy-card trust-knowledge-summary__card trust-knowledge-summary__card--consenso">
    <h2>Consenso</h2>
    <p>{!! \App\Support\TrustKnowledgeSourcePresenter::prose($consenso, $sources) !!}</p>
  </section>

  <section class="premium-static-section premium-copy-card trust-knowledge-summary__card trust-knowledge-summary__card--uncertainty">
    <h2>Incertezza</h2>
    <p>{!! \App\Support\TrustKnowledgeSourcePresenter::prose($incertezza, $sources) !!}</p>
  </section>

  @if($cosaManca)
  <section class="premium-static-section premium-copy-card trust-knowledge-summary__card trust-knowledge-summary__card--missing">
    <h2>Cosa manca</h2>
    <p>{!! \App\Support\TrustKnowledgeSourcePresenter::prose($cosaManca, $sources) !!}</p>
  </section>
  @endif

  @if($sources)
  <section class="premium-static-section premium-copy-card trust-knowledge-summary__sources" aria-labelledby="trust-sources-title">
    <h2 id="trust-sources-title">Fonti e riferimenti</h2>
    <p class="trust-knowledge-summary__sources-intro">I richiami nel testo portano a questa lista. I collegamenti esterni si aprono in una nuova scheda.</p>
    <ol>
      @foreach($sources as $index => $source)
      <li id="trust-source-{{ $index + 1 }}">
        <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['label'] }}</a>
        <span>{{ $source['url'] }}</span>
      </li>
      @endforeach
    </ol>
  </section>
  @endif
</div>

<style>
  .trust-knowledge-summary__card {
    border-left: 4px solid var(--color-primary, #0f766e);
  }

  .trust-knowledge-summary__card--uncertainty {
    border-left-color: #b45309;
  }

  .trust-knowledge-summary__card--missing {
    border-left-color: #7c3aed;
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
  }

  .trust-knowledge-summary__sources ol {
    margin: 1rem 0 0;
    padding-left: 1.5rem;
  }

  .trust-knowledge-summary__sources li + li {
    margin-top: .85rem;
  }

  .trust-knowledge-summary__sources span {
    display: block;
    color: var(--text-muted, #475569);
    font-size: .9em;
    overflow-wrap: anywhere;
  }
</style>
