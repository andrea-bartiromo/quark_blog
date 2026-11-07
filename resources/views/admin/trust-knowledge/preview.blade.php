{{-- Internal only: this view is reachable exclusively through the auth+editor
     preview route. It deliberately reuses the public layout to evaluate editorial
     readability without exposing a public Trust Knowledge page. --}}
@extends('layouts.app')
@section('title', '[Anteprima] '.$statement->domanda.' — '.config('laboratorio.name'))
@section('robots', 'noindex,nofollow')

@section('content')
<div class="trust-knowledge-preview">
  <div class="trust-knowledge-preview__notice">
    Anteprima amministrativa — la rubrica non è pubblica e non esiste una route pubblica per questa voce.
  </div>

  <div class="public-page">
    <div class="container premium-static trust-knowledge-preview__container">
      <section class="public-hero public-hero--light public-hero--compact trust-knowledge-preview__hero">
        <span class="public-hero__kicker">Cosa sappiamo davvero</span>
        <h1>{{ $statement->domanda }}</h1>
        <p class="trust-knowledge-preview__deck">Una lettura strutturata di ciò che è documentato, di ciò che resta discusso e dei limiti della risposta.</p>
      </section>

      @if($turingContext)
        <section class="trust-knowledge-preview__brief" aria-labelledby="trust-brief-title">
          <div>
            <p class="trust-knowledge-preview__section-label">La risposta in breve</p>
            <h2 id="trust-brief-title">Una risposta non è una prova</h2>
          </div>
          <p>{{ $turingContext['answer_brief'] }}</p>
        </section>

        <section class="trust-knowledge-preview__why" aria-labelledby="trust-why-title">
          <div class="trust-knowledge-preview__why-text">
            <div>
              <p class="trust-knowledge-preview__section-label">Perché questa domanda conta</p>
              <h2 id="trust-why-title">Un buon dialogo non risolve tutte le domande</h2>
            </div>
            <div class="trust-knowledge-preview__why-copy">
              <p class="trust-knowledge-preview__proposal-label">Proposta editoriale da revisionare</p>
              @foreach($turingContext['why_this_matters'] as $paragraph)
                <p>{{ $paragraph }}</p>
              @endforeach
            </div>
          </div>
          <figure class="trust-knowledge-preview__editorial-visual">
            <img
              src="{{ asset('assets/img/turing/turing-test.webp') }}"
              alt="Illustrazione editoriale Kairus dedicata al Test di Turing"
              width="1200"
              height="675"
              loading="lazy"
              decoding="async"
            >
            <figcaption>Illustrazione editoriale Kairus sul Test di Turing. Non è una fotografia storica né una ricostruzione documentaria.</figcaption>
          </figure>
        </section>

        <figure class="trust-knowledge-preview__imitation-game" aria-labelledby="imitation-game-title">
          <div class="trust-knowledge-preview__figure-heading">
            <p class="trust-knowledge-preview__section-label">Schema esplicativo</p>
            <h2 id="imitation-game-title">Uno scambio scritto, interlocutori nascosti</h2>
          </div>
          <div class="trust-knowledge-preview__imitation-diagram" aria-hidden="true">
            <div class="trust-knowledge-preview__diagram-person trust-knowledge-preview__diagram-person--judge">
              <span>?</span>
              <strong>Valutatore</strong>
              <small>legge e fa domande</small>
            </div>
            <div class="trust-knowledge-preview__diagram-messages">
              <span>domande scritte</span>
              <i></i><i></i><i></i>
              <span>risposte scritte</span>
            </div>
            <div class="trust-knowledge-preview__diagram-hidden">
              <div><strong>Interlocutore A</strong><small>nascosto</small></div>
              <div><strong>Interlocutore B</strong><small>nascosto</small></div>
            </div>
          </div>
          <div class="trust-knowledge-preview__reading-guide" aria-labelledby="trust-reading-guide-title">
            <h3 id="trust-reading-guide-title">Come leggere lo schema</h3>
            <div>
              <section>
                <p class="trust-knowledge-preview__reading-guide-label">Osserva</p>
                <p>La qualità con cui uno scambio scritto può rendere difficile distinguere i partecipanti.</p>
              </section>
              <section>
                <p class="trust-knowledge-preview__reading-guide-label">Non decide da solo</p>
                <p>Se quella prestazione equivalga a pensiero, comprensione o coscienza.</p>
              </section>
            </div>
          </div>
          <figcaption>Rappresentazione concettuale contemporanea: il valutatore riceve soltanto messaggi scritti e non vede gli interlocutori. Non è una fotografia né una ricostruzione storica del gioco dell’imitazione di Turing.</figcaption>
          <p class="sr-only">Equivalente testuale dello schema: un valutatore pone domande per iscritto a due interlocutori nascosti e riceve soltanto risposte scritte; il diagramma non afferma che questa procedura misuri pensiero, comprensione o coscienza.</p>
        </figure>

        <aside class="trust-knowledge-preview__misconception" aria-labelledby="trust-misconception-title">
          <span aria-hidden="true">!</span>
          <div>
            <p class="trust-knowledge-preview__section-label">Fraintendimento da evitare</p>
            <h2 id="trust-misconception-title">Prestazione, pensiero, comprensione e coscienza non sono sinonimi</h2>
            <p>{{ $turingContext['misconception'] }}</p>
          </div>
        </aside>
      @endif

      <x-trust-knowledge-summary
        :consenso="$statement->consenso"
        :incertezza="$statement->incertezza"
        :cosa-manca="$statement->cosa_manca"
        :editorial-notes="$turingContext['section_notes'] ?? []"
      />

      @if($turingContext && $deepDives->isNotEmpty())
      <section class="premium-static-section trust-knowledge-preview__deep-dives" aria-labelledby="trust-deep-dives-title">
        <div>
          <p class="trust-knowledge-preview__section-label">Approfondimenti</p>
          <h2 id="trust-deep-dives-title">Per orientarsi nel tema</h2>
        </div>
        <div class="trust-knowledge-preview__deep-dive-grid">
          @foreach($deepDives as $deepDive)
            <a class="trust-knowledge-preview__deep-dive" href="{{ route('articolo', $deepDive['article']->slug) }}">
              <span>{{ $deepDive['label'] }}</span>
              <strong>{{ $deepDive['article']->title }}</strong>
              <span aria-hidden="true">→</span>
            </a>
          @endforeach
        </div>
      </section>
      @endif

      <section class="premium-static-section trust-knowledge-preview__transparency" aria-labelledby="trust-transparency-title">
        <div>
          <p class="trust-knowledge-preview__section-label">Trasparenza editoriale</p>
          <h2 id="trust-transparency-title">Controllo e contesto</h2>
        </div>
        <div class="trust-knowledge-preview__transparency-grid">
          <div>
            <strong>Ultimo controllo</strong>
            @if($statement->hasBeenChecked())
              <p>{{ $statement->last_checked_at->format('d/m/Y') }}
                @if($statement->last_checked_by)
                  <span>· {{ $statement->last_checked_by }}</span>
                @endif
              </p>
            @else
              <p>Mai controllato</p>
            @endif
          </div>
          @if($statement->concept)
          <div>
            <strong>Concept collegato</strong>
            <p>{{ $statement->concept->name }}</p>
          </div>
          @endif
          @if($statement->contentCluster)
          <div>
            <strong>Percorso collegato</strong>
            <p>{{ $statement->contentCluster->name }}</p>
          </div>
          @endif
          <div>
            <strong>Hai trovato un errore?</strong>
            <p><a href="{{ route('contatti') }}#contact-message">Segnala un errore</a><br><span>Cita questa domanda: “{{ $statement->domanda }}”.</span></p>
          </div>
        </div>
      </section>
    </div>
  </div>
</div>

<style>
  .trust-knowledge-preview__notice {
    background: #fef3c7;
    color: #78350f;
    font-size: .88rem;
    font-weight: 700;
    padding: .85rem 1rem;
    text-align: center;
  }

  .trust-knowledge-preview__container {
    max-width: 72rem;
  }

  .trust-knowledge-preview__hero {
    margin-bottom: .75rem;
    padding-bottom: .5rem;
    padding-top: clamp(1.25rem, 2.5vw, 2.25rem);
  }

  .trust-knowledge-preview__hero h1 {
    margin-bottom: .5rem;
  }

  .trust-knowledge-preview__deck {
    color: var(--text-muted, #475569);
    font-size: 1rem;
    line-height: 1.55;
    margin: .55rem auto 0;
    max-width: 43rem;
  }

  .trust-knowledge-preview__section-label {
    color: var(--color-primary, #0f766e);
    font-size: .78rem;
    font-weight: 800;
    letter-spacing: .09em;
    margin: 0 0 .4rem;
    text-transform: uppercase;
  }

  .trust-knowledge-preview__brief {
    background: linear-gradient(135deg, #083344, #0f766e);
    border-radius: 1rem;
    color: #f8fafc;
    display: grid;
    gap: 1.2rem;
    grid-template-columns: minmax(12rem, .8fr) minmax(0, 1.6fr);
    margin: .75rem 0 1rem;
    padding: clamp(1.15rem, 2.25vw, 1.85rem);
  }

  .trust-knowledge-preview__brief .trust-knowledge-preview__section-label {
    color: #99f6e4;
  }

  .trust-knowledge-preview__brief h2,
  .trust-knowledge-preview__brief p {
    margin: 0;
  }

  .trust-knowledge-preview__brief p:last-child {
    font-size: 1.05rem;
    line-height: 1.75;
  }

  .trust-knowledge-preview__why,
  .trust-knowledge-preview__editorial-visual,
  .trust-knowledge-preview__imitation-game,
  .trust-knowledge-preview__misconception,
  .trust-knowledge-preview__deep-dives,
  .trust-knowledge-preview__transparency {
    margin: 1.25rem 0;
  }

  .trust-knowledge-preview__why {
    align-items: center;
    display: grid;
    gap: clamp(1.25rem, 3vw, 2.5rem);
    grid-template-columns: minmax(0, 1.15fr) minmax(16rem, .85fr);
    padding: clamp(1.15rem, 2.5vw, 1.75rem) 0;
  }

  .trust-knowledge-preview__why-text {
    display: grid;
    gap: 1rem;
  }

  .trust-knowledge-preview__why h2 {
    margin: 0;
  }

  .trust-knowledge-preview__why-copy {
    border-left: 2px solid #99f6e4;
    padding-left: 1rem;
  }

  .trust-knowledge-preview__why-copy p {
    line-height: 1.72;
    margin: 0 0 .8rem;
  }

  .trust-knowledge-preview__why-copy p:last-child {
    margin-bottom: 0;
  }

  .trust-knowledge-preview__proposal-label {
    color: var(--color-primary, #0f766e);
    font-size: .75rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
  }

  .trust-knowledge-preview__editorial-visual {
    margin: 0;
  }

  .trust-knowledge-preview__editorial-visual img {
    aspect-ratio: 16 / 9;
    border-radius: 1rem;
    display: block;
    height: auto;
    width: 100%;
  }

  .trust-knowledge-preview__editorial-visual figcaption {
    color: var(--text-muted, #475569);
    font-size: .9rem;
    line-height: 1.55;
    margin-top: .6rem;
  }

  .trust-knowledge-preview__imitation-game {
    background: #f8fafc;
    border: 1px solid #dbe5ea;
    border-radius: 1rem;
    padding: clamp(1.25rem, 3vw, 2rem);
  }

  .trust-knowledge-preview__figure-heading h2,
  .trust-knowledge-preview__deep-dives h2,
  .trust-knowledge-preview__transparency h2 {
    margin-top: 0;
  }

  .trust-knowledge-preview__imitation-diagram {
    align-items: center;
    display: grid;
    gap: 1rem;
    grid-template-columns: minmax(7rem, .8fr) minmax(8rem, 1fr) minmax(11rem, 1fr);
    margin: 1.5rem 0 1rem;
  }

  .trust-knowledge-preview__diagram-person,
  .trust-knowledge-preview__diagram-hidden > div {
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: .85rem;
    display: grid;
    gap: .2rem;
    padding: 1rem;
    text-align: center;
  }

  .trust-knowledge-preview__diagram-person--judge span {
    align-items: center;
    background: #0f766e;
    border-radius: 999px;
    color: #fff;
    display: inline-flex;
    font-size: 1.3rem;
    font-weight: 800;
    height: 2.4rem;
    justify-content: center;
    margin: 0 auto .35rem;
    width: 2.4rem;
  }

  .trust-knowledge-preview__imitation-diagram strong {
    color: #0f172a;
  }

  .trust-knowledge-preview__imitation-diagram small {
    color: #475569;
  }

  .trust-knowledge-preview__diagram-messages {
    align-items: center;
    color: #0f766e;
    display: grid;
    font-size: .78rem;
    font-weight: 700;
    gap: .35rem;
    grid-template-columns: 1fr;
    text-align: center;
  }

  .trust-knowledge-preview__diagram-messages i {
    border-top: 2px dashed #5eead4;
    display: block;
    position: relative;
  }

  .trust-knowledge-preview__diagram-messages i::after {
    border: solid #0f766e;
    border-width: 0 2px 2px 0;
    content: "";
    height: .4rem;
    position: absolute;
    right: 0;
    top: -.28rem;
    transform: rotate(-45deg);
    width: .4rem;
  }

  .trust-knowledge-preview__diagram-hidden {
    display: grid;
    gap: .75rem;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .trust-knowledge-preview__reading-guide {
    border-top: 1px solid #dbe5ea;
    margin-top: 1.15rem;
    padding-top: 1rem;
  }

  .trust-knowledge-preview__reading-guide h3 {
    font-size: 1rem;
    margin: 0 0 .75rem;
  }

  .trust-knowledge-preview__reading-guide > div {
    display: grid;
    gap: .75rem;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .trust-knowledge-preview__reading-guide section {
    background: #fff;
    border-radius: .65rem;
    padding: .85rem;
  }

  .trust-knowledge-preview__reading-guide section:last-child {
    background: #fff7ed;
  }

  .trust-knowledge-preview__reading-guide p {
    line-height: 1.55;
    margin: 0;
  }

  .trust-knowledge-preview__reading-guide-label {
    color: #0f766e;
    font-size: .75rem;
    font-weight: 800;
    letter-spacing: .07em;
    margin-bottom: .25rem !important;
    text-transform: uppercase;
  }

  .trust-knowledge-preview__reading-guide section:last-child .trust-knowledge-preview__reading-guide-label {
    color: #9a3412;
  }

  .trust-knowledge-preview__diagram-hidden > div {
    background: #ecfeff;
    border-style: dashed;
  }

  .trust-knowledge-preview__imitation-game figcaption {
    color: #475569;
    line-height: 1.6;
  }

  .trust-knowledge-preview__misconception {
    background: #fff7ed;
    border-left: 4px solid #ea580c;
    border-radius: .75rem;
    display: flex;
    gap: 1rem;
    padding: 1.25rem;
  }

  .trust-knowledge-preview__misconception > span {
    align-items: center;
    background: #ea580c;
    border-radius: 999px;
    color: #fff;
    display: inline-flex;
    flex: 0 0 2rem;
    font-weight: 900;
    height: 2rem;
    justify-content: center;
  }

  .trust-knowledge-preview__misconception h2,
  .trust-knowledge-preview__misconception p {
    margin: 0;
  }

  .trust-knowledge-preview__misconception h2 {
    font-size: 1.15rem;
    line-height: 1.35;
    margin-bottom: .5rem;
  }

  .trust-knowledge-preview__misconception p:last-child {
    line-height: 1.65;
  }

  .trust-knowledge-preview__deep-dives,
  .trust-knowledge-preview__transparency {
    background: #fff;
    border: 1px solid #dbe5ea;
    border-radius: 1rem;
    padding: clamp(1.25rem, 3vw, 2rem);
  }

  .trust-knowledge-preview__deep-dive-grid,
  .trust-knowledge-preview__transparency-grid {
    display: grid;
    gap: 1rem;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .trust-knowledge-preview__deep-dive {
    border: 1px solid #b7d8d2;
    border-radius: .8rem;
    color: inherit;
    display: grid;
    gap: .35rem;
    padding: 1rem;
    text-decoration: none;
  }

  .trust-knowledge-preview__deep-dive:hover {
    background: #f0fdfa;
  }

  .trust-knowledge-preview__deep-dive > span:first-child {
    color: var(--color-primary, #0f766e);
    font-size: .8rem;
    font-weight: 800;
  }

  .trust-knowledge-preview__deep-dive > span:last-child {
    color: var(--color-primary, #0f766e);
    font-size: 1.25rem;
  }

  .trust-knowledge-preview__deep-dive:focus-visible,
  .trust-knowledge-preview__transparency a:focus-visible {
    outline: 3px solid #f59e0b;
    outline-offset: 3px;
  }

  .trust-knowledge-preview__transparency-grid {
    grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
  }

  .trust-knowledge-preview__transparency-grid > div {
    border-top: 1px solid #e2e8f0;
    padding-top: .8rem;
  }

  .trust-knowledge-preview__transparency-grid p {
    color: #475569;
    line-height: 1.6;
    margin: .3rem 0 0;
  }

  .trust-knowledge-preview__transparency a {
    color: var(--color-primary, #0f766e);
    font-weight: 700;
  }

  @media (max-width: 700px) {
    .trust-knowledge-preview__brief,
    .trust-knowledge-preview__why,
    .trust-knowledge-preview__imitation-diagram,
    .trust-knowledge-preview__deep-dive-grid,
    .trust-knowledge-preview__reading-guide > div {
      grid-template-columns: 1fr;
    }

    .trust-knowledge-preview__why-copy {
      padding-left: .85rem;
    }

    .trust-knowledge-preview__editorial-visual {
      max-width: 34rem;
    }

    .trust-knowledge-preview__diagram-messages {
      grid-template-columns: 1fr 1fr;
    }

    .trust-knowledge-preview__diagram-messages i {
      display: none;
    }
  }

  @media (max-width: 420px) {
    .trust-knowledge-preview__diagram-hidden {
      grid-template-columns: 1fr;
    }

    .trust-knowledge-preview__misconception {
      align-items: flex-start;
    }
  }
</style>
@endsection
