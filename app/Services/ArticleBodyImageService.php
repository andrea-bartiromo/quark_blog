<?php

namespace App\Services;

use App\Models\Media;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Aggiunge loading="lazy" (e decoding="async") alle immagini nel corpo di
 * un articolo, quando l'HTML salvato non specifica gia' un attributo
 * loading — l'editor TinyMCE non lo imposta mai automaticamente. La cover
 * dell'articolo (fuori da questo corpo, vedi articles/partials/hero.blade.php)
 * resta sempre eager: e' quasi sempre l'elemento LCP della pagina. Ogni
 * immagine nel corpo, per costruzione, appare sempre più in basso nella
 * pagina rispetto alla cover — non e' mai a rischio di essere l'elemento
 * LCP, quindi il lazy loading qui non compromette mai le Core Web Vitals.
 *
 * S2-B: nello stesso passaggio, aggiunge anche width/height (dimensioni
 * intrinseche reali) alle immagini locali che ne sono prive — il CSS
 * dell'articolo (.article-premium__body img{width:100%}) non riserva mai
 * spazio verticale senza di esse, quindi ogni immagine del corpo priva di
 * width/height e' oggi un candidato CLS reale al caricamento. Nessuna
 * immagine esterna viene MAI scaricata per questo: solo immagini il cui
 * src risolve a un file realmente presente sotto public/assets/img/ (lo
 * stesso unico root pubblico locale usato ovunque nel sistema media, vedi
 * ResponsiveImageVariantService) vengono lette, e solo con getimagesize()
 * in lettura — nessun costo GD, nessuna scrittura. Un'immagine esterna, un
 * src assente/malformato o un file locale non leggibile lasciano
 * l'immagine esattamente come nell'HTML originale: mai un errore, mai un
 * fallimento del rendering.
 *
 * Non scrive nulla sul contenuto salvato: opera solo sulla stringa HTML
 * passata in ingresso e restituisce una nuova stringa, da usare
 * esclusivamente in fase di rendering — stesso principio, stesso pattern
 * DOM (mai una regex su HTML) di TableOfContentsService::build(), con cui
 * questo servizio condivide la pipeline di rendering del corpo articolo.
 *
 * Cantiere 97 (100 cantieri Kairus): applyMediaAttribution(), un secondo
 * metodo pubblico indipendente (stesso parsing DOM condiviso via
 * parseFragment(), ma un passaggio separato — nomi diversi per
 * responsabilita' diverse, mai un terzo comportamento nascosto dentro
 * applyLazyLoading()), mostra credito/licenza delle immagini del corpo
 * che provengono dalla Libreria media E hanno un credito compilato.
 */
class ArticleBodyImageService
{
    /**
     * Prefisso di percorso pubblico sotto cui vive OGNI immagine locale
     * gestita da questa applicazione (Libreria media, copertine, categorie,
     * varianti responsive — vedi ResponsiveImageVariantService e
     * ImageService). Un src che non ricade sotto questo prefisso, una volta
     * normalizzato a percorso, non e' mai trattato come locale: e' la
     * stessa distinzione "interno vs esterno" richiesta esplicitamente
     * dalla missione S2-B, applicata nel modo piu' conservativo possibile
     * (un falso negativo — un'immagine locale non riconosciuta come tale —
     * lascia semplicemente l'HTML invariato; un falso positivo, che
     * proverebbe a leggere un file fuori da questo root, non e' invece mai
     * possibile per costruzione).
     */
    private const LOCAL_IMAGE_PATH_PREFIX = '/assets/img/';

    /**
     * Trovato in review (Codex, P2, terza occorrenza sullo stesso
     * meccanismo — vedi resolveAttributionInsertionPoint()). Le due
     * versioni precedenti mantenevano un BLOCKLIST di tag "solo
     * fraseggio" (prima solo quelli della toolbar TinyMCE odierna, poi
     * l'elenco WHATWG completo) e consideravano sicuro qualunque genitore
     * NON in quell'elenco — ma un tag sconosciuto/personalizzato (es. un
     * web component, o un tag non riconosciuto pubblicato via HTML
     * incollato nel body editor/admin, mai sanificato) superava quel
     * controllo come "sicuro" anche se ESSO STESSO viveva dentro un <p>:
     * per le regole di parsing HTML reali, un tag sconosciuto non
     * interrompe la "scope" del <p> — un browser che ri-analizza l'HTML
     * chiude comunque anticipatamente il <p> quando incontra il
     * <figure> risultante, indipendentemente da quanti livelli di tag
     * sconosciuti stiano in mezzo.
     *
     * Invertito l'approccio: ora un ALLOWLIST dei soli contenitori
     * REALMENTE noti per accettare flow content (quindi sicuri per un
     * <figure> diretto) — qualunque altro tag, noto o sconosciuto, non
     * interrompe piu' la risalita e viene scavalcato esattamente come
     * <p>/<u>/<span> (vedi il ciclo in resolveAttributionInsertionPoint()):
     * il default per l'ignoto e' "non sicuro, continua a risalire", mai
     * "sicuro per assenza dal blocklist" — stesso principio "nel dubbio
     * non toccare" gia' in uso in tutto questo servizio, applicato alla
     * direzione piu' prudente.
     */
    private const FLOW_CONTENT_CONTAINER_TAGS = [
        'div', 'body', 'article', 'aside', 'section', 'header', 'footer',
        'main', 'nav', 'blockquote', 'li', 'dd', 'td', 'th', 'figcaption',
    ];

    /**
     * Genitori "solo fraseggio" attraverso cui e' sicuro risalire e che si
     * possono scartare (mai riattaccati, vedi wrapWithAttribution()) senza
     * ALCUNA perdita semantica o funzionale osservabile — puro formato del
     * testo (grassetto, corsivo, sottolineato, ...) o un <p> che avvolge
     * solo l'immagine. Un genitore NON in nessuno dei due elenchi (questo
     * o FLOW_CONTENT_CONTAINER_TAGS) — incluso <a> (perderebbe un link
     * reale), <h1>-<h6>/<dt> (perderebbero struttura semantica, es. una
     * voce dell'indice generato da TableOfContentsService), <picture>
     * (i suoi <source> sono fratelli obbligatori), un tag
     * sconosciuto/personalizzato — interrompe SEMPRE la risalita: mai
     * promosso, mai scartato, l'immagine resta invariata. Trovato in
     * review (Codex, P2): una prima versione di questo ciclo trattava
     * QUALUNQUE genitore non in FLOW_CONTENT_CONTAINER_TAGS come
     * "promuovibile" per il solo fatto di avere l'immagine come unico
     * contenuto — promuoveva quindi anche attraverso <a>/<h1>-<h6>,
     * scartandoli silenziosamente (link perso, voce indice persa).
     */
    private const PROMOTABLE_WRAPPER_TAGS = [
        'p', 'abbr', 'b', 'bdi', 'bdo', 'cite', 'code', 'data', 'dfn', 'em',
        'i', 'kbd', 'mark', 'q', 'ruby', 's', 'samp', 'small', 'span',
        'strong', 'sub', 'sup', 'time', 'u', 'var', 'wbr',
    ];

    public function applyLazyLoading(string $html): string
    {
        $parsed = $this->parseFragment($html);

        if ($parsed === null) {
            return $html;
        }

        [$dom, $root, $xpath] = $parsed;

        $images = $xpath->query('.//img', $root);

        if ($images === false || $images->length === 0) {
            return $html;
        }

        foreach ($images as $image) {
            /** @var DOMElement $image */
            if (! $image->hasAttribute('loading')) {
                $image->setAttribute('loading', 'lazy');
            }

            if (! $image->hasAttribute('decoding')) {
                $image->setAttribute('decoding', 'async');
            }

            $this->applyIntrinsicSize($image);
        }

        return $this->innerHtml($dom, $root);
    }

    /**
     * Cantiere 97 (100 cantieri Kairus). Per ogni immagine locale del corpo
     * il cui file corrisponde (per disk_name, stesso confronto per
     * uguaglianza esatta gia' usato da MediaUsageService per le coperture —
     * mai un "contiene" sul nome file) a un record della Libreria media CON
     * credito compilato, avvolge l'immagine in <figure>+<figcaption> col
     * credito (e la licenza, se compilata) — stesso testo "Credito:"/
     * "Licenza:" gia' usato dal pannello "Informazioni sull'immagine" della
     * cover (articles/partials/body.blade.php), ma inline, senza il
     * pannello a comparsa: qui puo' comparire piu' volte nello stesso
     * articolo, non ha senso richiedere un click per ciascuna.
     *
     * Una sola query batch (non una per immagine) per tutte le disk_name
     * presenti nel frammento. Nessuna immagine SENZA credito compilato
     * viene toccata: mantiene esattamente l'HTML esistente per il caso
     * comune (la stragrande maggioranza delle immagini incollate nel corpo
     * non proviene dalla Libreria media, o vi proviene senza credito
     * compilato).
     */
    public function applyMediaAttribution(string $html): string
    {
        $parsed = $this->parseFragment($html);

        if ($parsed === null) {
            return $html;
        }

        [$dom, $root, $xpath] = $parsed;

        $images = $xpath->query('.//img', $root);

        if ($images === false || $images->length === 0) {
            return $html;
        }

        $imagesWithDiskName = [];
        $diskNames = [];

        foreach ($images as $image) {
            /** @var DOMElement $image */
            $diskName = $this->resolveLocalDiskName($image->getAttribute('src'));

            if ($diskName === null) {
                continue;
            }

            $imagesWithDiskName[] = [$image, $diskName];
            $diskNames[$diskName] = true;
        }

        if ($diskNames === []) {
            return $html;
        }

        $mediaByDiskName = Media::query()
            ->whereIn('disk_name', array_keys($diskNames))
            ->whereNotNull('credit')
            ->where('credit', '!=', '')
            ->get(['disk_name', 'credit', 'license'])
            ->keyBy('disk_name');

        if ($mediaByDiskName->isEmpty()) {
            return $html;
        }

        foreach ($imagesWithDiskName as [$image, $diskName]) {
            $media = $mediaByDiskName->get($diskName);

            if ($media === null) {
                continue;
            }

            $this->wrapWithAttribution($dom, $image, $media);
        }

        return $this->innerHtml($dom, $root);
    }

    /**
     * @return array{0: DOMDocument, 1: DOMElement, 2: DOMXPath}|null
     */
    private function parseFragment(string $html): ?array
    {
        $trimmed = trim($html);

        if ($trimmed === '') {
            return null;
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="__abi_root__">'.$trimmed.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $root = $xpath->query('//div[@id="__abi_root__"]')->item(0);

        // Trovato in review (Codex): un tag di chiusura senza apertura nel
        // frammento originale (es. "...</div>..." — accettato quando
        // l'articolo fu salvato, perche' i browser lo tollerano) puo'
        // essere interpretato dal parser HTML come chiusura ANTICIPATA di
        // questo wrapper sintetico: tutto cio' che segue nel frammento
        // finisce fuori da $root, come fratello successivo nel documento,
        // non piu' come suo discendente — innerHtml() lo perderebbe in
        // silenzio, troncando l'articolo pubblicato (testo E immagini
        // successive). Se il wrapper non e' rimasto l'unico nodo di primo
        // livello del documento sintetico, il parsing e' compromesso:
        // meglio restituire l'HTML originale invariato (nessuna modifica
        // applicata quella volta) che rischiare di troncare un articolo
        // pubblicato.
        if (! $root instanceof DOMElement || $root->nextSibling !== null) {
            return null;
        }

        return [$dom, $root, $xpath];
    }

    /**
     * Avvolge l'immagine in <figure class="kairus-inline-media"> con una
     * <figcaption> di credito/licenza, riusando i nodi DOM esistenti
     * (nessuna ricostruzione da stringa: l'immagine e i suoi attributi
     * restano esattamente quelli gia' presenti, incluso qualunque
     * width/height/loading gia' applicato da applyLazyLoading()).
     */
    private function wrapWithAttribution(DOMDocument $dom, DOMElement $image, Media $media): void
    {
        $target = $this->resolveAttributionInsertionPoint($image);

        if ($target === null) {
            return;
        }

        [$container, $nodeToReplace] = $target;

        $figure = $dom->createElement('figure');
        $figure->setAttribute('class', 'kairus-inline-media');

        // Trovato in review (Codex, P2, quarta occorrenza): quando
        // $nodeToReplace e' un wrapper promosso (non l'<img> stesso, vedi
        // resolveAttributionInsertionPoint()), appendere solo $image
        // scartava l'intero wrapper — classi, stile, attributi data-*,
        // direzione/lingua — anche se quel wrapper (un PROMOTABLE_WRAPPER_TAGS,
        // sempre valido come flow content dentro <figure>) poteva restare
        // intatto. $nodeToReplace e' $image stesso quando non c'e' stata
        // promozione: appendere sempre $nodeToReplace copre entrambi i casi
        // senza perdere markup.
        $container->replaceChild($figure, $nodeToReplace);
        $figure->appendChild($nodeToReplace);

        $figcaption = $dom->createElement('figcaption');
        $figcaption->setAttribute('class', 'kairus-inline-media__credit');

        $creditText = $dom->createTextNode('Credito: '.$media->credit);
        $figcaption->appendChild($creditText);

        if (filled($media->license)) {
            $figcaption->appendChild($dom->createTextNode(' · Licenza: '.$media->license));
        }

        $figure->appendChild($figcaption);
    }

    /**
     * Trovato in review (Codex, P2, terza occorrenza): <figure> e' flow
     * content, non ammesso dentro un genitore che accetta solo phrasing
     * content (<p>, <span>, <a>, <u>, ...). Se l'immagine vive in uno di
     * questi genitori, sostituire SOLO l'<img> con un <figure> al suo
     * posto produce HTML non valido: un browser che ri-analizza l'HTML
     * serializzato chiude anticipatamente il primo <p> ancora "in scope"
     * quando incontra il tag <figure>, indipendentemente da quanti
     * livelli di elementi intermedi (noti o sconosciuti) separano
     * l'immagine da quel <p> — spostando fuori qualunque testo/elemento
     * successivo, un cambiamento visibile di layout su articoli
     * esistenti, non solo un dettaglio di validazione.
     *
     * Risale l'albero un livello alla volta, con TRE esiti possibili a
     * ogni livello:
     *  1. il genitore E' un contenitore flow content noto
     *     (FLOW_CONTENT_CONTAINER_TAGS, es. un <div> generico): sicuro,
     *     ci si ferma e si avvolge/promuove fin li'.
     *  2. il genitore E' un wrapper "solo fraseggio" scartabile senza
     *     perdita (PROMOTABLE_WRAPPER_TAGS: puro formato testo, o <p>) E
     *     il nodo che si sta promuovendo (l'immagine, o un wrapper gia'
     *     promosso) e' il suo UNICO contenuto significativo (whitespace
     *     escluso, incluso lo spazio unificatore U+00A0/&nbsp; che PHP
     *     trim() da solo non riconosce): si continua a risalire,
     *     portando dietro quel genitore come prossimo nodo da
     *     sostituire.
     *  3. qualunque altro caso — genitore ne' l'uno ne' l'altro (<a>,
     *     <h1>-<h6>, <dt>, <picture>, un tag sconosciuto/personalizzato:
     *     mai assunto scartabile per assenza da un elenco, vedi il
     *     commento su PROMOTABLE_WRAPPER_TAGS), oppure un wrapper
     *     scartabile ma con contenuto condiviso (es. testo attorno
     *     all'immagine nello stesso <p>) — interrompe la risalita:
     *     l'immagine resta invariata, stesso principio "nel dubbio non
     *     toccare" gia' in uso in tutto questo servizio.
     *
     * @return array{0: DOMElement, 1: DOMElement}|null
     */
    private function resolveAttributionInsertionPoint(DOMElement $image): ?array
    {
        $current = $image;
        $parent = $image->parentNode;

        while ($parent instanceof DOMElement) {
            $tag = strtolower($parent->tagName);

            // Trovato in review (Codex, P2, sesta occorrenza): un <figure>
            // esistente (tipicamente incollato dall'editor con la sua
            // <figcaption> originale) non e' un contenitore generico come
            // <div>/<section> — trattarlo cosi' annida una SECONDA <figure>
            // (kairus-inline-media) dentro la prima, raddoppiando margine
            // e didascalia. Mai avvolgere in questo caso: il credito va
            // perso per quella singola immagine piuttosto che produrre
            // <figure><figure>...</figure><figcaption>...</figcaption></figure>.
            if ($tag === 'figure') {
                return null;
            }

            if (in_array($tag, self::FLOW_CONTENT_CONTAINER_TAGS, true)) {
                // Trovato in review (Codex, P2, settima occorrenza): il
                // controllo sopra ferma la risalita al primo <figure>
                // DIRETTO, ma qui la risalita si ferma anche al primo
                // contenitore allowlisted qualunque (es. <div>), senza mai
                // controllare SE quel contenitore vive a sua volta dentro
                // un <figure> piu' esterno — <figure><div><img></div>
                // <figcaption>...</figcaption></figure> superava il
                // controllo diretto (il genitore immediato e' <div>, non
                // <figure>) e produceva comunque una figure annidata. Stesso
                // problema per un'immagine dentro <figcaption> (anch'esso
                // allowlisted): il suo genitore e' quasi sempre un <figure>.
                // Risalita esplicita di TUTTI gli antenati residui, non solo
                // il primo, prima di accettare il contenitore come sicuro.
                if ($this->hasFigureAncestor($parent)) {
                    return null;
                }

                return [$parent, $current];
            }

            if (! in_array($tag, self::PROMOTABLE_WRAPPER_TAGS, true)) {
                return null;
            }

            if (! $this->isOnlyMeaningfulChild($parent, $current)) {
                return null;
            }

            $current = $parent;
            $parent = $parent->parentNode;
        }

        return null;
    }

    /**
     * Vero se $node ha un <figure> tra i propri antenati (padre, nonno,
     * ...), a qualunque profondita' — non solo il padre diretto. Usato da
     * resolveAttributionInsertionPoint() per decidere se un contenitore
     * altrimenti sicuro (es. <div>) vive comunque dentro un <figure> gia'
     * esistente piu' esterno.
     */
    private function hasFigureAncestor(DOMElement $node): bool
    {
        $ancestor = $node->parentNode;

        while ($ancestor instanceof DOMElement) {
            if (strtolower($ancestor->tagName) === 'figure') {
                return true;
            }

            $ancestor = $ancestor->parentNode;
        }

        return false;
    }

    /**
     * Vero se $node e' l'unico figlio di $parent che non sia un nodo di
     * testo composto solo da spazi/a-capo/U+00A0 (spazio unificatore,
     * &nbsp; nell'HTML salvato — comune come padding attorno a
     * un'immagine incollata dall'editor, ma invisibile e non
     * significativo esattamente come uno spazio normale). Trovato in
     * review (Codex, P2): PHP trim() rimuove solo whitespace ASCII, MAI
     * U+00A0 — senza questa normalizzazione un'immagine seguita da un
     * solo &nbsp; veniva considerata "condivide il genitore con altro
     * contenuto" e non riceveva mai il credito, anche quando
     * quell'unico carattere non e' contenuto visibile per il lettore.
     */
    private function isOnlyMeaningfulChild(DOMElement $parent, \DOMNode $node): bool
    {
        foreach ($parent->childNodes as $child) {
            if ($child === $node) {
                continue;
            }

            if ($child instanceof \DOMText && $this->isInsignificantWhitespace($child->textContent)) {
                continue;
            }

            return false;
        }

        return true;
    }

    private function isInsignificantWhitespace(string $text): bool
    {
        return trim(str_replace("\u{00A0}", ' ', $text)) === '';
    }

    /**
     * Come resolveLocalImagePath(), ma restituisce il disk_name (percorso
     * RELATIVO a /assets/img/, es. "articles/covers/foto.jpg" — Media.disk_name
     * puo' includere sottocartelle, non e' mai solo il nome file: stesso
     * valore costruito da public_path('assets/img/'.$media->disk_name) in
     * MediaController, mai un basename()) invece del path assoluto —
     * confronto per uguaglianza esatta, stesso approccio gia' in uso da
     * MediaUsageService per le coperture. A differenza di
     * resolveLocalImagePath(), NON verifica is_file(): una disk_name che
     * non corrisponde a nessun record Media (o che punta a un file gia'
     * cancellato dalla Libreria) semplicemente non produce alcun match
     * nella query batch a valle — comportamento identico a un'immagine
     * locale qualunque, mai un errore; verificare l'esistenza del file qui
     * sarebbe una lettura disco superflua, la query batch e' gia' l'unica
     * fonte di verita' su cosa esiste davvero in Libreria.
     */
    private function resolveLocalDiskName(string $src): ?string
    {
        $path = $this->normalizeLocalPath($src);

        return $path !== null
            ? ltrim(substr($path, strlen(self::LOCAL_IMAGE_PATH_PREFIX)), '/')
            : null;
    }

    /**
     * Normalizza e valida un src di <img> a percorso pubblico locale
     * (es. "/assets/img/foo.webp"), condiviso da resolveLocalImagePath()
     * (che poi verifica anche is_file()) e resolveLocalDiskName() (che si
     * ferma qui). Stessa unica logica di validazione host/prefisso/
     * traversal per entrambi — nessuna duplicazione che potrebbe divergere
     * nel tempo.
     */
    private function normalizeLocalPath(string $src): ?string
    {
        $src = trim($src);

        if ($src === '') {
            return null;
        }

        $host = parse_url($src, PHP_URL_HOST);
        $path = parse_url($src, PHP_URL_PATH);

        if ($path === null || $path === false || $path === '') {
            return null;
        }

        if ($host !== null) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

            if ($appHost === null || $appHost === false || strcasecmp($host, (string) $appHost) !== 0) {
                return null;
            }
        }

        $path = rawurldecode($path);

        if (! str_starts_with($path, self::LOCAL_IMAGE_PATH_PREFIX) || str_contains($path, '..')) {
            return null;
        }

        return $path;
    }

    /**
     * Aggiunge width/height reali all'immagine SE E SOLO SE:
     *  - non ha gia' ne' width ne' height (mai sovrascrivere un valore
     *    scelto deliberatamente da chi ha scritto l'articolo);
     *  - il suo src risolve, in modo verificabile e senza ambiguita', a un
     *    file sotto public/assets/img/ realmente presente e leggibile come
     *    immagine.
     *
     * Qualunque altro caso (src esterno, assente, malformato, file
     * mancante, file illeggibile) lascia l'elemento invariato: questo
     * metodo non solleva mai un'eccezione e non ha alcun effetto collaterale
     * osservabile oltre all'eventuale aggiunta dei due attributi.
     */
    private function applyIntrinsicSize(DOMElement $image): void
    {
        if ($image->hasAttribute('width') || $image->hasAttribute('height')) {
            return;
        }

        $absolutePath = $this->resolveLocalImagePath($image->getAttribute('src'));

        if ($absolutePath === null) {
            return;
        }

        $info = @getimagesize($absolutePath);

        if ($info === false || ! isset($info[0], $info[1]) || $info[0] <= 0 || $info[1] <= 0) {
            return;
        }

        $image->setAttribute('width', (string) $info[0]);
        $image->setAttribute('height', (string) $info[1]);
    }

    /**
     * Risolve un src di <img> all'assoluto percorso filesystem locale
     * corrispondente, solo quando punta in modo inequivocabile sotto
     * public/assets/img/ — lo stesso, unico root pubblico locale usato da
     * tutta la pipeline media (vedi LOCAL_IMAGE_PATH_PREFIX). Restituisce
     * null per qualunque src esterno, assente, vuoto o altrimenti non
     * risolvibile con certezza: nessun tentativo di rete, nessuna euristica
     * indulgente.
     */
    private function resolveLocalImagePath(string $src): ?string
    {
        $path = $this->normalizeLocalPath($src);

        if ($path === null) {
            return null;
        }

        $absolute = public_path(ltrim($path, '/'));

        return is_file($absolute) ? $absolute : null;
    }

    private function innerHtml(DOMDocument $dom, \DOMNode $root): string
    {
        $html = '';

        foreach ($root->childNodes as $child) {
            $html .= $dom->saveHTML($child);
        }

        return $html;
    }
}
