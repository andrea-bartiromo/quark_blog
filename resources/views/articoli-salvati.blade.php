{{--
    Cantiere 93 (programma "100 cantieri Kairus"): pagina "Articoli
    salvati". Nessun dato arriva dal server — vive interamente nel
    localStorage del visitatore — quindi la shell qui sotto è statica e
    tutta la resa (elenco, stato vuoto, rimozione) è demandata a
    partials/saved-articles-list-script.blade.php in coda alla pagina.
    robots noindex,follow: stesso trattamento già in uso per /ricerca
    (ricerca.blade.php) — nessun valore SEO in una pagina il cui contenuto
    non è mai lo stesso per due visitatori.
--}}
@extends('layouts.app')
@section('title', 'Articoli salvati — Kairus')
@section('description', 'Gli articoli che hai salvato per dopo in questo browser di Kairus, senza bisogno di un account.')
@section('canonical', route('articoli-salvati'))
@section('robots', 'noindex,follow')

@section('content')
<div class="public-page public-page--saved-articles">
  <div class="container premium-static">

    <section class="public-hero public-hero--light public-hero--compact">
      <span class="public-hero__kicker">Salvati in questo browser</span>
      <h1>Articoli salvati</h1>
      <p>
        Gli articoli che hai messo da parte per leggerli con calma. Restano solo su questo
        dispositivo: nessun account, nessuna sincronizzazione tra browser diversi.
      </p>
    </section>

    <noscript>
      <p class="sr-only" role="status">Questa pagina richiede JavaScript attivo per mostrare gli articoli salvati in questo browser.</p>
    </noscript>

    <p data-saved-articles-empty hidden>
      Non hai ancora salvato nessun articolo. Apri un articolo e usa il pulsante
      "Salva per dopo".
    </p>

    <div class="saved-articles-controls" data-saved-articles-controls hidden>
      <button type="button" class="kairus-focusable btn-outline-plain" data-saved-articles-clear>
        Svuota tutti i salvati
      </button>
    </div>

    <ul class="saved-articles-list" data-saved-articles-list hidden aria-label="Articoli salvati"></ul>

    <p class="sr-only" role="status" aria-live="polite" data-saved-articles-status></p>

    <template data-saved-articles-item-template>
      <li class="saved-articles-list__item">
        <a data-field="link">
          <span data-field="category"></span>
          <strong data-field="title"></strong>
          <small data-field="saved-at"></small>
        </a>
        <button type="button" class="kairus-focusable saved-articles-list__remove" data-saved-articles-remove>
          Rimuovi
        </button>
      </li>
    </template>

  </div>
</div>
@endsection

@push('scripts')
  @include('partials.saved-articles-list-script')
@endpush
