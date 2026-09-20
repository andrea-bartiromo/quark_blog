@props([
    /* Sorgente e testo alternativo: unici dati davvero obbligatori. Il
       componente non conosce alcun modello (Article, Media, ...): riceve
       stringhe già risolte dal chiamante. */
    'src',
    'alt',

    /* Titolo accessibile del dialog. Se assente, si usa $alt: il dialog
       ha sempre un nome accessibile, senza richiedere un campo dedicato
       quando il chiamante non ne ha uno editoriale distinto. */
    'title' => null,

    /* Metadati editoriali, tutti opzionali: renderizzati solo se valorizzati. */
    'caption' => null,
    'credit' => null,
    'source' => null,
    'sourceUrl' => null,
    'license' => null,

    /* Dimensioni intrinseche note al chiamante. Se assenti e $src risolve a
       un file leggibile sul disco locale, vengono dedotte automaticamente
       (stessa tecnica già in uso in components/special/hotspot-diagram.blade.php
       per evitare layout shift): qui servono a evitare un salto interno al
       dialog mentre l'immagine carica, e a calcolare "adatta allo schermo"
       senza attendere il caricamento.  */
    'width' => null,
    'height' => null,

    /* Variante del trigger. Oggi è supportata solo 'badge' (icona discreta
       in un angolo, pensata per un contenitore già position:relative come
       .article-premium__hero): il prop esiste perché l'interfaccia resti
       stabile quando in futuro si aggiungerà una variante che avvolge un
       elemento del chiamante (es. una figure nel corpo di un articolo),
       senza dover cambiare il modo in cui il componente viene invocato. */
    'variant' => 'badge',

    /* Etichetta del trigger: testo accessibile e, in hover/focus, anche
       visivo (vedi CSS). */
    'triggerLabel' => 'Visualizza immagine completa',

    /* Zoom opzionale (pulsanti +/−/Adatta). Se disattivato, il dialog mostra
       comunque l'immagine per intero, senza ritaglio: lo zoom è un
       arricchimento, non una condizione per vedere l'immagine intera. */
    'enableZoom' => true,

    /* Override esplicito, utile nei test per un id deterministico. Se
       assente, generato qui: garantisce id/data-attribute univoci anche con
       più istanze del componente nella stessa pagina. */
    'id' => null,

    /* Cantiere 97 (100 cantieri Kairus). Fallback lato client se $src punta
       a un file mancante/danneggiato — stesso identico meccanismo, stesso
       nome prop di components/responsive-image.blade.php: se assente
       (default), nessun onerror emesso, comportamento invariato per
       qualunque chiamante esistente (ContentClusterPublicTest, uso
       standalone nei test del componente, ...). */
    'onerrorSrc' => null,
])

@php
    $viewerId = $id ?: 'media-viewer-' . \Illuminate\Support\Str::random(10);
    $titleId = $viewerId . '-title';

    $accessibleTitle = filled($title) ? $title : $alt;

    $hasSecondaryMeta = filled($caption) || filled($credit) || filled($source) || filled($license);

    $validSourceUrl = filled($sourceUrl) && filter_var($sourceUrl, FILTER_VALIDATE_URL)
        ? $sourceUrl
        : null;

    /* Deduzione dimensioni intrinseche da file locale, solo se il chiamante
       non le ha già fornite e $src risolve a un percorso su questo stesso
       filesystem (mai una richiesta di rete: niente getimagesize() su URL
       esterni, per non rallentare il render su una risorsa non nostra). */
    $intrinsicWidth = $width;
    $intrinsicHeight = $height;

    if (blank($intrinsicWidth) || blank($intrinsicHeight)) {
        $localPath = parse_url($src, PHP_URL_PATH);

        if ($localPath) {
            $resolvedPath = public_path(ltrim($localPath, '/'));

            if (is_file($resolvedPath)) {
                $dimensions = @getimagesize($resolvedPath);

                if ($dimensions) {
                    $intrinsicWidth = $intrinsicWidth ?: $dimensions[0];
                    $intrinsicHeight = $intrinsicHeight ?: $dimensions[1];
                }
            }
        }
    }
@endphp

@if($variant === 'badge')
<a
    href="{{ $src }}"
    id="{{ $viewerId }}-trigger"
    class="media-viewer__trigger media-viewer__trigger--badge"
    data-media-viewer-target="{{ $viewerId }}"
    aria-haspopup="dialog"
>
    <span class="media-viewer__trigger-icon" aria-hidden="true">
        <svg viewBox="0 0 20 20" fill="none" focusable="false">
            <path d="M7.5 3.5h-4v4M12.5 3.5h4v4M7.5 16.5h-4v-4M12.5 16.5h4v-4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>
    <span class="media-viewer__trigger-label">{{ $triggerLabel }}</span>
</a>
@if(filled($onerrorSrc))
{{--
    Cantiere 97 (100 cantieri Kairus). Trovato in review (Codex, P2, quarta
    occorrenza): l'onerror sull'<img> dell'hero/dialog corregge l'immagine
    visibile, ma questo <a href> — il fallback esplicito senza JavaScript
    documentato in media-viewer.js e verificato da
    MediaImageViewerTest::test_renders_a_link_trigger_pointing_directly_at_the_image()
    — restava puntato al file originale: se lo script esterno
    media-viewer.js non si carica (bloccato, errore di rete, ...) ma gli
    handler inline restano attivi, cliccare il badge naviga comunque verso
    il file rotto. Un probe Image() autonomo (nessuna dipendenza da
    media-viewer.js) aggiorna l'href solo se il caricamento fallisce
    davvero: mai una verifica is_file() lato server, che tratterebbe
    cover_image come non fidato — scartato in precedenza in questo stesso
    cantiere perche' in conflitto con la convenzione gia' testata altrove
    (ArticleStructuredDataTest, ArticleCoverImageViewerTest) e perche' il
    caso "JavaScript interamente disattivato" resta comunque irraggiungibile
    da qualunque script, inline o esterno: qui si copre solo il caso
    intermedio, reale e distinto, dello script esterno che non si carica.

    Trovato in review (Codex, P2, settima occorrenza): la prima versione
    avviava il probe SUBITO al caricamento della pagina, scaricando la
    copertina a piena risoluzione anche per chi non apre mai il dialog —
    l'hero visibile puo' usare una variante srcset piu' piccola, e
    l'<img> del dialog e' deliberatamente lazy: un download aggiuntivo e
    non richiesto, che pesa soprattutto su mobile e puo' competere con la
    richiesta LCP. Il probe parte ora solo al primo segnale di interazione
    col trigger (hover/focus/touch), non piu' incondizionatamente.

    Trovato in review (Codex, P2, ottava occorrenza): avviare il probe su
    hover/focus/touch non garantisce che finisca PRIMA del click che lo
    segue — un tap mobile o un'attivazione da tastiera immediata puo'
    seguire l'href originale (ancora rotto) mentre la richiesta e'
    ancora in corso, esattamente lo scenario che questo meccanismo dovrebbe
    coprire. L'handler click ora blocca la navigazione (preventDefault)
    finche' il probe non si e' risolto, poi naviga PROGRAMMATICAMENTE —
    ma solo se il dialog non e' gia' stato aperto nel frattempo da
    media-viewer.js (controllo su dialog.hidden): se lo script esterno
    funziona, il suo handler delegato su document intercetta lo stesso
    click, apre il dialog, e la nostra navigazione forzata verrebbe
    altrimenti a dirottare la pagina fuori da un dialog gia' aperto.
--}}
<script>
(function () {
    var trigger = document.getElementById({{ Js::from($viewerId.'-trigger') }});
    if (!trigger) {
        return;
    }

    var dialog = document.getElementById({{ Js::from($viewerId) }});
    var probed = false;
    var resolved = false;

    function probeOnce(onSettled) {
        if (probed) {
            if (resolved && onSettled) {
                onSettled();
            }
            return;
        }
        probed = true;

        var probe = new Image();

        function settle() {
            resolved = true;
            if (onSettled) {
                onSettled();
            }
        }

        probe.onerror = function () {
            trigger.href = {{ Js::from($onerrorSrc) }};
            settle();
        };
        probe.onload = settle;
        probe.src = {{ Js::from($src) }};
    }

    trigger.addEventListener('pointerenter', function () { probeOnce(); }, {once: true});
    trigger.addEventListener('focus', function () { probeOnce(); }, {once: true});
    trigger.addEventListener('touchstart', function () { probeOnce(); }, {once: true, passive: true});

    trigger.addEventListener('click', function (event) {
        if (resolved) {
            return;
        }

        event.preventDefault();
        probeOnce(function () {
            if (dialog && !dialog.hidden) {
                return;
            }
            window.location.href = trigger.href;
        });
    });
})();
</script>
@endif
@endif

<div
    class="media-viewer"
    id="{{ $viewerId }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $titleId }}"
    hidden
>
    <div class="media-viewer__overlay" data-media-viewer-overlay></div>

    <div class="media-viewer__box">
        <button type="button" class="media-viewer__close" data-media-viewer-close aria-label="Chiudi">
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
                <path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
        </button>

        <div class="media-viewer__stage">
            @if($enableZoom)
            <div class="media-viewer__zoom" role="group" aria-label="Zoom immagine">
                <button type="button" data-media-viewer-zoom-out aria-label="Riduci">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><path d="M3 8h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </button>
                <button type="button" data-media-viewer-zoom-fit aria-label="Adatta allo schermo">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><rect x="2.5" y="2.5" width="11" height="11" rx="1.5" stroke="currentColor" stroke-width="1.3"/></svg>
                </button>
                <button type="button" data-media-viewer-zoom-in aria-label="Ingrandisci">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><path d="M8 3v10M3 8h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </button>
            </div>
            @endif

            <div class="media-viewer__frame" data-media-viewer-frame>
                <img
                    src="{{ $src }}"
                    alt="{{ $alt }}"
                    data-media-viewer-image
                    @if($intrinsicWidth) width="{{ $intrinsicWidth }}" @endif
                    @if($intrinsicHeight) height="{{ $intrinsicHeight }}" @endif
                    loading="lazy"
                    decoding="async"
                    {{--
                        Cantiere 97 (100 cantieri Kairus). Trovato in review (Codex,
                        P2, quinta occorrenza): lo swap onerror sostituisce solo
                        l'<img> con il placeholder generico, ma il blocco
                        .media-viewer__facts sotto (didascalia/credito/fonte/
                        licenza) restava quello della copertina originale —
                        attribuendo il placeholder a un fotografo/licenza reali,
                        inesatto. Nasconde quel blocco (se presente) nello stesso
                        handler inline, senza alcuna dipendenza da media-viewer.js:
                        il titolo (h2, derivato da $title/$alt) resta invece,
                        perche' descrive il soggetto della pagina, non attribuisce
                        il file specifico.
                    --}}
                    @if(filled($onerrorSrc)) onerror="this.onerror=null;this.src='{{ $onerrorSrc }}';var mvRoot=this.closest('.media-viewer');var mvFacts=mvRoot?mvRoot.querySelector('.media-viewer__facts'):null;if(mvFacts){mvFacts.hidden=true;}" @endif
                >
            </div>
        </div>

        <div class="media-viewer__meta">
            <h2 id="{{ $titleId }}" class="media-viewer__title">{{ $accessibleTitle }}</h2>

            @if($hasSecondaryMeta)
            <div class="media-viewer__facts">
                @if($caption)
                <p class="media-viewer__caption">{{ $caption }}</p>
                @endif

                @if($credit || $source || $license)
                <dl class="media-viewer__dl">
                    @if($credit)
                    <div class="media-viewer__fact">
                        <dt>Credito</dt>
                        <dd>{{ $credit }}</dd>
                    </div>
                    @endif

                    @if($source)
                    <div class="media-viewer__fact">
                        <dt>Fonte</dt>
                        <dd>
                            @if($validSourceUrl)
                            <a href="{{ $validSourceUrl }}" target="_blank" rel="noopener noreferrer">{{ $source }}</a>
                            @else
                            {{ $source }}
                            @endif
                        </dd>
                    </div>
                    @endif

                    @if($license)
                    <div class="media-viewer__fact">
                        <dt>Licenza</dt>
                        <dd>{{ $license }}</dd>
                    </div>
                    @endif
                </dl>
                @endif
            </div>
            @endif
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script src="{{ \App\Support\VersionedAsset::url('js/media-viewer.js') }}" defer></script>
    @endpush
@endonce
