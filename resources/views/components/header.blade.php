{{-- Header Kairus --}}
<header class="site-header" role="banner">
  <div class="container">

    {{-- Logo --}}
    <a href="{{ route('home') }}" class="header-logo">
      <img
        src="{{ asset('assets/icons/symbol.svg') }}"
        width="28" height="28"
        alt=""
        class="header-logo__symbol"
        decoding="async"
      >
      Kairus<span class="dot">.</span>
    </a>

    {{-- Nav principale --}}
    <nav class="header-nav" aria-label="Navigazione principale">
      <a href="{{ route('notizie') }}"
         @class(['active' => request()->routeIs('notizie')])>Articoli</a>

      <a href="{{ route('turing') }}"
         @class(['active' => request()->is('turing*')])>
        Turing
      </a>

      @foreach($categoryOptions as $slug => $label)
        @if($loop->index < 3)
        <a href="{{ route('categoria', $slug) }}"
           @class(['active' => request()->is("categoria/{$slug}")])>
          {{ $label }}
        </a>
        @endif
      @endforeach
    </nav>

    {{-- Azioni --}}
    <div class="header-actions">
      <a href="{{ route('ricerca') }}" class="btn-search" aria-label="Cerca">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2">
          <circle cx="11" cy="11" r="8"/>
          <path d="m21 21-4.35-4.35"/>
        </svg>
      </a>
      {{--
          Cantiere 93: "Salvati" — badge conteggio nascosto di default
          (hidden). Il server non conosce il localStorage del visitatore,
          quindi non può renderizzare il numero: lo scopre e lo mostra
          partials/saved-articles-script.blade.php al caricamento della
          pagina, su ogni pagina in cui l'header compare.

          btn-saved-articles (oltre a btn-search, riusato per le stesse
          dimensioni 36x36): nascosto sotto 480px (public-unified.css) —
          un quarto elemento fisso in .header-actions, sommato al pulsante
          "Newsletter" già testuale, causava overflow orizzontale a 320px
          (CI Chromium public regression, PR #640). La funzionalità resta
          comunque raggiungibile da /articoli-salvati e dal pulsante
          "Salva per dopo" nella pagina articolo, mai solo da qui.
      --}}
      <a href="{{ route('articoli-salvati') }}" class="btn-search btn-saved-articles" aria-label="Articoli salvati">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2">
          <path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1Z"/>
        </svg>
        <span data-saved-articles-count hidden style="display:inline-block;min-width:1.1rem;padding:0 .3rem;margin-left:.2rem;border-radius:999px;background:#0d9488;color:#fff;font-size:.68rem;line-height:1.5;text-align:center;"></span>
      </a>
      <button type="button" class="btn-subscribe"
              onclick="if (window.kairusOpenNewsletterPopup) { window.kairusOpenNewsletterPopup(); } else { document.querySelector('.newsletter-popup').classList.add('visible'); }">
        ✉ Newsletter
      </button>
    </div>

  </div>
</header>
