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
     * Trovato in review (Codex, P2, seconda occorrenza sullo stesso
     * meccanismo): la prima versione di questa lista copriva solo i tag
     * usati dalla toolbar TinyMCE configurata OGGI (p, span, a, em,
     * strong, b, i, small, mark, sub, sup) — ma il body di editor/admin
     * (a differenza di quello di 'author', sanificato da
     * ArticleBodySanitizer con un allowlist ristretto) non e' mai
     * sanificato: qualunque tag HTML standard puo' comparire, inclusi
     * <u>/<s> (gia' nella toolbar admin, vedi
     * admin/article-form.blade.php) ma anche altri mai usati dalla
     * toolbar attuale se incollati o aggiunti da un plugin futuro. Un
     * elenco basato sui tag "usati oggi" e' strutturalmente destinato a
     * restare incompleto.
     *
     * Qui l'unione di DUE categorie distinte dello standard HTML
     * (WHATWG), entrambe rilevanti per la stessa domanda ("posso
     * inserire un <figure>, elemento flow, come figlio diretto di
     * questo genitore?"):
     *  - il contenuto "phrasing" (a, span, em, strong, u, s, mark, ...):
     *    questi elementi accettano SOLO fraseggio come figli, mai flow;
     *  - alcuni elementi che SONO flow content ma il cui modello di
     *    contenuto ammette comunque solo fraseggio come figli — non
     *    "phrasing" essi stessi, ma la stessa domanda si applica:
     *    <p>, <h1>-<h6>, <dt>. Omessa la prima versione di questa lista
     *    proprio perche' considerava solo "phrasing content", perdendo
     *    <p> (la causa esatta della regressione ai test che verificano
     *    la promozione dell'intero <p> — vedi resolveAttributionInsertionPoint()).
     *
     * <picture> e' incluso per un motivo diverso, non di validazione: i
     * suoi <source> devono restare fratelli diretti dell'<img>, spostare
     * solo l'<img> in un <figure> li separerebbe. Esclusi da questo
     * elenco: <img> stesso (e' l'elemento che si sta spostando, non un
     * suo genitore) e <area> (valido solo dentro <map>, irrilevante qui).
     */
    private const PHRASING_ONLY_PARENT_TAGS = [
        // Contenuto "phrasing" (WHATWG): accetta solo fraseggio come figli.
        'a', 'abbr', 'audio', 'b', 'bdi', 'bdo', 'br', 'button', 'canvas', 'cite',
        'code', 'data', 'datalist', 'del', 'dfn', 'em', 'embed', 'i', 'iframe',
        'input', 'ins', 'kbd', 'label', 'map', 'mark', 'math', 'meter', 'noscript',
        'object', 'output', 'picture', 'progress', 'q', 'ruby', 's', 'samp',
        'script', 'select', 'slot', 'small', 'span', 'strong', 'sub', 'sup', 'svg',
        'template', 'textarea', 'time', 'u', 'var', 'video', 'wbr',
        // Flow content il cui modello ammette comunque solo fraseggio come figli.
        'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'dt',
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

        $container->replaceChild($figure, $nodeToReplace);
        $figure->appendChild($image);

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
     * Trovato in review (Codex, P2): <figure> e' flow content, non
     * ammesso dentro un genitore che accetta solo phrasing content
     * (<p>, <span>, <a>, <em>, <strong>, ..., e <picture>, che ha un
     * proprio modello di contenuto con <source> come fratelli
     * obbligatori dell'<img>). Se l'immagine vive in uno di questi
     * genitori, sostituire SOLO l'<img> con un <figure> al suo posto
     * produce HTML non valido: il browser chiude anticipatamente il
     * genitore, spostando fuori qualunque testo/elemento successivo
     * nello stesso genitore — un cambiamento visibile di layout su
     * articoli esistenti, non solo un dettaglio di validazione.
     *
     * Sicuro in due soli casi:
     *  - il genitore NON e' un elemento "solo fraseggio" (es. un <div>
     *    generico attorno all'immagine): si avvolge l'immagine sul
     *    posto, comportamento invariato rispetto alla prima versione.
     *  - il genitore E' un <p> il cui UNICO contenuto significativo
     *    (ignorando nodi di solo whitespace) e' proprio questa
     *    immagine — il caso comune per un'immagine incollata da
     *    TinyMCE nel proprio paragrafo isolato: si sostituisce l'intero
     *    <p> con il <figure>, mai solo l'<img> al suo interno, cosi'
     *    il figure finisce comunque a un livello di blocco valido.
     *
     * Qualunque altro caso (testo condiviso nello stesso <p>, genitore
     * <span>/<a>/<picture>/altro fraseggio, nessun genitore utilizzabile)
     * lascia l'immagine invariata — stesso principio "nel dubbio non
     * toccare" gia' in uso in tutto questo servizio.
     *
     * @return array{0: DOMElement, 1: DOMElement}|null
     */
    private function resolveAttributionInsertionPoint(DOMElement $image): ?array
    {
        $parent = $image->parentNode;

        if (! $parent instanceof DOMElement) {
            return null;
        }

        if (! in_array(strtolower($parent->tagName), self::PHRASING_ONLY_PARENT_TAGS, true)) {
            return [$parent, $image];
        }

        if (strtolower($parent->tagName) !== 'p' || ! $this->isOnlyMeaningfulChild($parent, $image)) {
            return null;
        }

        $grandParent = $parent->parentNode;

        if (! $grandParent instanceof DOMElement) {
            return null;
        }

        return [$grandParent, $parent];
    }

    /**
     * Vero se $image e' l'unico figlio di $parent che non sia un nodo di
     * testo composto solo da whitespace (spazi/a-capo tra i tag, normali
     * nell'HTML salvato, mai contenuto significativo).
     */
    private function isOnlyMeaningfulChild(DOMElement $parent, DOMElement $image): bool
    {
        foreach ($parent->childNodes as $child) {
            if ($child === $image) {
                continue;
            }

            if ($child instanceof \DOMText && trim($child->textContent) === '') {
                continue;
            }

            return false;
        }

        return true;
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
