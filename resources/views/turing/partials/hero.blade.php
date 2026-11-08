<section class="turing-hero turing-hero--dossier" style="{{ $bg($heroBackgroundImage) }}">
  <div class="container container--wide">
    <div class="turing-hero__grid">
      <div>
        <p class="turing-kicker">{{ $hero['kicker'] ?? 'Kairus Special Project' }}</p>
        <h1>{{ $hero['title'] ?? 'Alan Turing' }}</h1>
        <p class="turing-lead">{{ $hero['lead'] ?? 'Una mente che attraversa guerra, matematica, computer e intelligenza artificiale. Turing non è solo una biografia: è una chiave per capire il nostro presente digitale.' }}</p>
        <div class="turing-actions">
          <a href="{{ \App\Support\TuringPreviewLink::chapter('enigma', $previewMode ?? false) }}">{{ $hero['primary_label'] ?? 'Esplora Enigma' }}</a>
          <a href="{{ \App\Support\TuringPreviewLink::chapter('ai', $previewMode ?? false) }}">{{ $hero['secondary_label'] ?? 'Vai all’IA moderna' }}</a>
        </div>
      </div>

      <figure class="turing-portrait-card" aria-label="Ritratto editoriale di Alan Turing">
        <div class="turing-portrait-card__image">
          <picture>
            <source srcset="{{ asset('assets/img/turing/portraits/alan-turing-portrait.webp') }}" type="image/webp">
            <img class="turing-portrait-card__photo"
                 src="{{ asset('assets/img/turing/portraits/alan-turing-portrait.png') }}"
                 alt="Ricostruzione editoriale generata con IA di Alan Mathison Turing; non è una fotografia storica."
                 width="1122"
                 height="1402"
                 loading="eager"
                 decoding="async">
          </picture>
          <span class="turing-portrait-years">{{ $hero['portrait_years'] ?? '1912 / 1954' }}</span>
        </div>
        <figcaption>
          <strong>{{ $hero['portrait_title'] ?? 'Alan Mathison Turing' }}</strong>
          <span>{{ $hero['portrait_text'] ?? '1912–1954 · Matematico, logico, pioniere dell’informatica' }}</span>
          <span>Ricostruzione editoriale generata con IA per Kairus · non è una fotografia storica.</span>
        </figcaption>
      </figure>
    </div>
  </div>
</section>
