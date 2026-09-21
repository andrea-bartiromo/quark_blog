{{--
    Cantiere E — Article Visual Adoption (Prompt 108-113). L'hero resta la
    sua struttura legacy (immagine di sfondo assoluta + overlay, testo
    sovrapposto): x-kairus.page-header è una superficie piatta a colore
    pieno, senza slot per un'immagine di sfondo — adottarla qui vorrebbe
    dire eliminare la cover, mai chiesto. x-kairus.image-frame inquadra
    un'immagine in un rapporto fisso con didascalia SOTTO, pensato per
    contenuto in flusso (Percorsi, corpo articolo) — non per testo
    sovrapposto a un'immagine a piena larghezza. Nessuno dei due
    componenti si adatta senza perdere contenuto o capovolgere il layout:
    qui solo rifinitura via token (.kairus-tone-navy per il contesto
    scuro, riuso dello stesso sistema di toni di page-header/section-heading;
    .kairus-article-hero__title per il bilanciamento del titolo).

    x-kairus.article-meta copre autore/data/tempo di lettura ma non ha uno
    slot per le visualizzazioni (dato reale, da preservare integralmente):
    adottato per i tre campi che copre, con le visualizzazioni aggiunte
    come elemento fratello nello stesso stile.

    Trust Layer — riconciliazione Kairus (#517). "Aggiornato il" usa il
    prop updatedAt del componente, già previsto da Missione 06 ma mai
    invocato da nessuna vista prima d'ora: $lastEditorialUpdate è null a
    meno che ArticleRevisionTransparencyService trovi una revisione
    post-pubblicazione con contenuto realmente diverso — il componente
    omette l'intero <li> quando il valore è null, mai una data
    indovinata. Mai il vecchio container .article-premium__meta.
--}}
<header class="article-premium__hero kairus-tone-navy">
  {{--
      Cantiere 97 (100 cantieri Kairus). :onerrorSrc — stesso placeholder già
      usato dal null-coalesce lato server in articolo.blade.php
      ($cover = ... ?? 'hero-placeholder.svg', che copre solo cover_image
      NULL/vuoto): senza questo prop, un cover_image valorizzato ma il cui
      file è mancante/danneggiato su disco renderebbe un'immagine rotta
      sulla superficie a più traffico del sito, senza alcun fallback lato
      client — a differenza di categoria.blade.php (hero categoria), che
      lo ha già.
  --}}
  <x-responsive-image
      id="article-hero-cover"
      :diskName="$article->cover_image ?: null"
      :src="$cover"
      :alt="$article->cover_alt ?: $article->title"
      loading="eager"
      fetchpriority="high"
      :sizes="'(max-width: 900px) 100vw, 1240px'"
      :onerrorSrc="asset('assets/img/hero-placeholder.svg')"
      :markLoadFailure="true"
  />
  <div class="article-premium__overlay"></div>
  {{--
      Cantiere 97 (100 cantieri Kairus). Trovato in review (Codex, P2,
      nona occorrenza): quando l'hero cade sul placeholder (:onerrorSrc
      sopra), il pannello "Informazioni sull'immagine" in
      articles/partials/body.blade.php (<details id="cover-info-panel">,
      un contenitore SEPARATO da questo — sempre visibile, non dentro il
      dialog) restava invariato: continuava ad attribuire il placeholder
      al fotografo/licenza della copertina originale. Un listener nativo
      sull'evento 'error' (coesiste senza conflitti con l'attributo
      onerror gia' emesso da x-responsive-image, stesso evento) nasconde
      quel pannello se presente — nessuna modifica al componente
      condiviso responsive-image.blade.php, usato altrove per immagini
      che non hanno alcun pannello simile da nascondere.

      Trovato in review (Codex, P2, decima occorrenza): il lookup di
      #cover-info-panel veniva risolto SUBITO, ma questo script viene
      eseguito mentre il browser sta ancora analizzando l'hero —
      articolo.blade.php include body.blade.php (dove vive quel pannello)
      solo piu' avanti nello stesso documento. Il lookup risolveva sempre
      null, e la condizione impediva la registrazione stessa del
      listener. Il lookup del pannello e' ora DENTRO il callback
      dell'evento 'error', non prima.

      Trovato in review (Codex, P2, undicesima occorrenza): spostare il
      lookup dentro il callback riduce ma non elimina la corsa — questa
      <img> e' eager e ad alta priorita': un fallimento rapido (file
      mancante, risposta quasi immediata da un server sullo stesso
      dominio) puo' scattare PRIMA che il parser HTML abbia finito di
      analizzare il resto del documento (dove vive il pannello), non solo
      prima di questo script. Un solo evento non basta: un secondo
      tentativo di riconciliazione scatta su DOMContentLoaded (garantito
      DOPO che l'intero documento, pannello incluso, e' stato
      analizzato) solo se il documento non era ancora pronto quando
      questo script e' stato eseguito — copre entrambi gli ordini
      possibili (errore prima o dopo il parsing completo) senza ipotesi
      sulla velocita' relativa dei due.

      Trovato in review (Codex, P2, tredicesima occorrenza): un
      fallimento sufficientemente rapido puo' scattare PRIMA ancora che
      questo script registri il listener 'error' qui sotto — quell'evento
      e' gia' passato, nessun listener lo avrebbe intercettato. Un primo
      tentativo con img.complete + naturalWidth === 0 (round 12) si e'
      rivelato inaffidabile: l'onerror di x-responsive-image (sopra)
      sostituisce gia' this.src col placeholder PRIMA che questo script
      possa controllare naturalWidth — una volta che il placeholder ha
      finito di caricare, naturalWidth torna "riuscito" (e' un'immagine
      valida), cancellando l'unico segnale su cui il round 12 si basava.
      x-responsive-image imposta ora this.dataset.loadFailed='1' PRIMA
      dello swap: un marker persistente sull'elemento stesso, leggibile
      in qualunque momento successivo indipendentemente da cosa accada
      poi a src/complete/naturalWidth — reconcile() legge quel marker
      invece di dedurlo da uno stato che lo swap stesso invalida.

      Trovato in sweep di regressione (PublicTrustLayerTest, non Codex —
      fuori dal diff della PR di questo cantiere, quindi mai nello scope
      delle sue review): #cover-info-panel in body.blade.php esiste solo
      dentro lo stesso @if di qui sotto (almeno un campo di attribuzione
      compilato) — senza quella guardia anche qui, questo script veniva
      emesso SEMPRE, anche per articoli senza alcun dato di attribuzione,
      lasciando la stringa "cover-info-panel" nell'HTML di ogni articolo
      e rompendo l'asserzione "nessun blocco crediti cover quando non ce
      n'e' uno" di quel test. Uno script che riconcilia un pannello mai
      renderizzato in quel caso è comunque morto, non solo innocuo.
  --}}
  @if($article->cover_caption || $article->cover_credit || $article->cover_source || $article->cover_license)
  <script>
  (function () {
      var img = document.getElementById('article-hero-cover');
      if (!img) {
          return;
      }

      function reconcile() {
          if (img.dataset.loadFailed !== '1') {
              return;
          }
          var info = document.getElementById('cover-info-panel');
          if (info) {
              info.hidden = true;
          }
      }

      img.addEventListener('error', reconcile);
      reconcile();

      if (document.readyState === 'loading') {
          document.addEventListener('DOMContentLoaded', reconcile);
      }
  })();
  </script>
  @endif

  {{--
      Cantiere 97 (100 cantieri Kairus). Trovato in review (Codex, P2):
      quando cover_image punta a un file mancante/danneggiato su disco,
      l'hero sopra si corregge da solo lato client (:onerrorSrc) ma
      questo pulsante ("Visualizza immagine completa") apriva comunque
      un dialog con la stessa immagine rotta, anche se lo sfondo appare
      già sistemato. Stesso identico meccanismo onerror dell'hero,
      passato al componente (mai una verifica is_file() lato server: il
      resto dell'app tratta deliberatamente cover_image come riferimento
      fidato — vedi structured-data.blade.php, dove un file assente
      omette solo width/height calcolati, mai l'intera funzionalità;
      verificarlo qui avrebbe nascosto il pulsante anche nei fixture di
      test esistenti, che referenziano di proposito nomi file mai creati
      su disco).
  --}}
  <x-media.image-viewer
      :src="$cover"
      :alt="$article->cover_alt ?: $article->title"
      :title="$article->title"
      :caption="$article->cover_caption"
      :credit="$article->cover_credit"
      :source="$article->cover_source"
      :sourceUrl="$article->cover_source_url"
      :license="$article->cover_license"
      :onerrorSrc="asset('assets/img/hero-placeholder.svg')"
  />

  <div class="article-premium__content">
    {{-- Un articolo già pubblicato può avere una categoria bozza o
         programmata nel futuro (assegnabile in anticipo, vedi
         Category::options() vs publicOptions()): il kicker non deve mai
         linkare una pagina categoria che risponderebbe 404
         (ArticleController::category()) — vedi $categoryPubliclyVisible,
         passato dal controller. --}}
    @if($categoryPubliclyVisible)
    <a href="{{ route('categoria', $article->category) }}" class="public-hero__kicker kairus-focusable" style="text-decoration:none;">
      {{ $categoryLabel }}
    </a>
    @else
    <span class="public-hero__kicker">{{ $categoryLabel }}</span>
    @endif

    <h1 class="kairus-article-hero__title">{{ $article->title }}</h1>

    @if($article->excerpt)
    <p class="article-premium__excerpt">
      {{ $article->excerpt }}
    </p>
    @endif

    <div class="kairus-article-hero__meta">
      <x-kairus.article-meta
          :author="$article->author->name"
          :published-at="$article->published_at"
          :updated-at="$lastEditorialUpdate"
          :read-minutes="$article->read_minutes"
      />
      <span class="kairus-article-meta__item kairus-article-hero__views">{{ number_format($article->views, 0, ',', '.') }} visualizzazioni</span>
    </div>
  </div>
</header>
