# Kairus Editorial Design System V1

> **Stato: direzione visiva approvata; consolidamento tecnico da completare.**
> Andrea Bartiromo ha approvato le regole e la tavola visiva il 9 novembre 2026.
> L'approvazione riguarda la direzione editoriale, non il rendering delle pagine
> reali, la conformità di accessibilità o le prestazioni. Nessuna migrazione,
> modifica pubblica, merge o deploy viene autorizzato da questa registrazione.

## Decisione editoriale del 9 novembre 2026

Owner della decisione: **Andrea Bartiromo**. Evidenza: approvazione esplicita
in conversazione delle regole proposte e della successiva tavola visiva
(«mi piace molto. andiamo avanti»).

La tavola è un esempio di componenti, non una nuova homepage, una cattura
del sito o una prova del rendering Blade. Non viene distribuita con questa PR.

| Ambito | Direzione approvata | Limite dell'approvazione |
| --- | --- | --- |
| Identità | Conservare logo e riconoscibilità di Kairus | Nessun rifacimento del marchio |
| Tipografia | Fraunces per titoli editoriali; Plus Jakarta Sans per corpo e interfaccia | Scala H1–H3, corsivo, pesi e fallback reali da verificare |
| Azioni e navigazione | Teal come colore principale; azione secondaria più discreta nella stessa famiglia | Nessuna sostituzione globale delle CTA storiche |
| Arancio | Richiamo occasionale, senza competere con l'azione principale | Abbinamenti e contrasto da verificare nel contesto |
| Ambra | Note che richiedono attenzione o verifica, sempre con etichetta testuale | Non significa errore, certezza o stato affidato al solo colore |
| Salvia | Superfici leggere per Percorsi e contesto editoriale | Evitare alternanze puramente decorative |
| Navy | Sezioni di approfondimento con testo chiaro | Contrasto e focus da verificare sulla superficie reale |
| Card | Poche varianti condivise, titoli completi e leggibili | Scelta delle varianti per superficie ancora da dettagliare |
| Immagini | Distinguere fotografia, illustrazione e ricostruzione IA; alt, crediti, licenze e disclosure espliciti | Ratio, crop, template e fallback da verificare sugli asset reali |

I valori cromatici mostrati nella tavola sono campioni illustrativi della
direzione scelta, non una nuova mappatura automatica dei token.
La larghezza massima di 1200 px e le misure di lettura esistenti restano
la base proposta di consolidamento; la tavola non ne verifica il comportamento
sulle pagine reali.

**Restano aperti:** dettagli responsive e tipografici, scelta delle varianti
per superficie e verifiche tecniche di errori, disabilitato, tastiera/focus,
movimento ridotto, media reali e prestazioni. I contratti sono approvati nelle
sezioni seguenti; l'ordine del backlog di gennaio resta proposto.
La PR resta documentale e draft. Dicembre prepara le regole e il backlog;
l'eventuale applicazione successiva richiede un cantiere separato.

### Titoli e ruoli delle card — approvazione del 9 novembre 2026

Andrea Bartiromo ha approvato la tavola successiva di titoli e card
(«okok perfetto»). Si approvano i ruoli e la direzione della gerarchia,
non la resa dei componenti Blade o un'esatta scala in pixel.

| Variante esistente | Ruolo approvato | Contenuto |
| --- | --- | --- |
| In evidenza (`featured`) | Storia principale di una sezione | Titolo ampio e completo, sommario e metadati essenziali |
| Standard (`standard`) | Griglie di categoria e articoli recenti | Titolo completo anche lungo, sommario e metadati pertinenti |
| Compatta (`compact`) | Spazi secondari e letture collegate | Ridurre gli elementi; il sommario può essere omesso, senza sacrificare leggibilità o tagliare il titolo |
| Elenco (`list`) | Ricerca e archivi | Gerarchia di titolo, categoria e spaziatura; evitare colonne di testo compresse |

Regola comune approvata: **titoli sempre completi; la compattezza riduce
gli elementi, non la leggibilità**. Le esatte dimensioni H1–H3, i pesi,
il corsivo e i breakpoint restano da definire e verificare.
La tavola usa esempi senza immagini e non certifica ritagli, media reali,
focus, tastiera, prestazioni o resa a 390/768/1440 px.
Non introduce nuove varianti oltre alle quattro già esistenti.

### Contratto immagini e interazioni — approvazione del 9 novembre 2026

Andrea Bartiromo conferma esplicitamente queste regole in conversazione
(«confermo»). Sono requisiti per le modifiche future, non attestazioni di
conformità del sito attuale.

| Area | Regola approvata | Verifica nella PR della superficie |
| --- | --- | --- |
| Copertine | Preferire il 16:9 e conservare l'originale; ogni ritaglio deve preservare soggetti e significato | Confronto dell'asset reale e della resa desktop/mobile |
| Avatar e ritratti | Quadrato per gli avatar, proporzioni naturali per gli altri ritratti; nessuna deformazione | Volto o soggetto riconoscibile nei tagli previsti |
| Figure scientifiche | Mostrare intere le informazioni necessarie, con testo leggibile, spiegazione e fonte | Nessun asse, legenda o dato essenziale perso |
| Alt | Descrivere l'informazione visiva utile nel contesto; non attribuire misure o risultati non rappresentati | Descrizione pertinente, senza ripetizioni inutili |
| Didascalie | Aggiungere contesto quando utile; distinguere illustrazione e dato misurato | Informazioni visibili e coerenti con il contenuto |
| Provenienza | Autore/ente, fonte e condizioni d'uso verificati, senza attribuzioni o autorizzazioni presunte | Campi mancanti da chiarire, mai compilati per supposizione |
| IA | Dichiarare esplicitamente illustrazioni e ricostruzioni IA; non presentarle come fotografie autentiche | Disclosure nel contesto pubblico previsto |
| Formati e caricamento | Riutilizzare il sistema responsive esistente, ottimizzare senza conversioni indiscriminate e riservare lo spazio dell'immagine | Qualità, dimensioni, fallback pertinenti e priorità di caricamento |
| Focus e tastiera | Controlli utilizzabili senza mouse e focus visibile; informazioni essenziali disponibili senza hover | Percorso Tab e attivazione coerente con il controllo |
| Errori | Messaggio testuale vicino al campo con indicazione della correzione | Collegamento al campo e comportamento del form verificati |
| Disabilitato | Stato non affidato al solo colore e spiegazione quando necessaria | Semantica e comportamento del controllo verificati |
| Movimento | Rispettare la preferenza di movimento ridotto; animazioni non necessarie alla comprensione | Prova con la preferenza attiva |
| Rilascio | Verifiche mirate prima di ogni modifica pubblica, con rollback separato | Test pertinenti, CI richiesta e decisione di rilascio |

Esempi esaminati nella conversazione:
- copertina articolo #40: WebP 1672×941, 350272 byte; composizione città/campagna
  vista sull'originale. Il confronto deve restare leggibile nei ritagli.
  Non è stata verificata la resa effettiva di tutte le varianti.
- avatar autore, media #108: WebP 800×800, 19334 byte; alt e provenienza IA
  presenti nei metadati estratti, licenza vuota da chiarire.
  Non è un ritratto fotografico; nessuna approvazione dei diritti o del
  rendering viene dedotta dai soli metadati.
- figura scientifica: nessun esempio reale verificato in questa fase.

Le proposte di alt e didascalia della copertina #40 non sono state salvate
nel CMS. Nessun media o metadato viene modificato da questa PR.

### Backlog di gennaio — ordine proposto, da pianificare

Owner editoriale delle decisioni: Andrea Bartiromo. L'esecutore tecnico
sarà assegnato all'apertura del singolo cantiere; nessuna data o capacità
di implementazione è qui impegnata. Un solo intervento funzionale per volta.

| Ordine | Lavoro proposto | Dipendenze | Esito richiesto |
| --- | --- | --- | --- |
| Preparazione | Chiudere la revisione documentale della #716 e definire i dettagli tipografici/responsive mancanti | Documento aggiornato e decisioni approvate | Specifiche verificabili, senza refactor globale |
| Prima superficie | Articolo: titoli, leggibilità, immagini e trasparenza | CI disponibile, campione reale, scope limitato e rollback | Una PR dedicata; conservare contenuto, URL, SEO e flussi |
| Passo successivo | Card in ricerca/categoria/notizie | Esito della prima superficie e scelta della variante per contesto | Titoli lunghi leggibili e stati vuoti/filtri funzionanti |
| Passo successivo | Percorsi e Home, soltanto per gap dimostrati | Verifica delle adozioni esistenti e capacità residua | Nessuna nuova homepage o modifica dell'ordine editoriale |
| Separato | Form e pagine di servizio | Contratto errori/focus e comportamento esistente dei form | Preservare invio, consenso, CSRF e validazione |
| Sospeso | Pilot Trust e speciale Turing | Rispettivi gate e decisione separata di ripresa | Non si riaprono per effetto del lavoro sul Design System |

L'ordine è una proposta organizzativa. Finding storiche come card autore
compressa o marcatori Home vanno confermate prima di entrare in una PR;
eventuali problemi urgenti confermati hanno precedenza sul consolidamento.

## Registro dell'analisi

| Voce | Evidenza |
| --- | --- |
| Checkout analizzato | `main` — `5fd6f6cc6655fea8b9024da6287b0f8ef7047a5b` |
| Evidenze attuali | layout `head.blade.php`, CSS e script di build, dieci componenti Blade e inventario locale delle loro invocazioni nelle viste |
| Baseline storica | `docs/audits/2026-11-visual-inventory.md`, raccolta del 5 novembre sul commit `580dc6f9…`: non descrive automaticamente `main` odierno |
| Proposte | ruoli token, gerarchia, varianti, contratto immagini e piano di adozione: richiedono decisione visuale e verifica per superficie |
| Limite della ricognizione | l'inventario statico conferma invocazioni in più superfici, ma non sostituisce prova visuale, interattiva o di rete; il grep locale va rieseguito prima di ogni nuova adozione |

## Caricamento e sorgenti CSS: stato verificato

Il layout pubblico carica, in questo ordine:

1. `public/css/public-base.css`;
2. eventuale `@yield('home_css')`;
3. `public/css/public-surface.css`;
4. foglio del tema stagionale soltanto quando risolto;
5. `public/css/editorial-system.css`.

Tutti sono serviti tramite `VersionedAsset::url()`. L'ordine sopra è
un'evidenza del template, non una prescrizione per modifiche future.

`scripts/build-public-css.mjs` genera due bundle e chiarisce quali file
sono sorgenti, quindi i bundle non sono punti di modifica:

| Bundle servito | Sorgenti verificate | Stato |
| --- | --- | --- |
| `public-base.css` | `style.css`, `frontend-hardening.css` | generato |
| `public-surface.css` | `public-premium.css`, `public-unified.css`, `premium-fixes.css` | generato |
| `editorial-system.css` | file autonomo di token e classi `.kairus-*` | caricato per ultimo |

Non sono state modificate le sorgenti o i bundle da questo documento.

## Catalogo, adozione e confini

Il catalogo contiene dieci componenti effettivamente presenti in
`resources/views/components/kairus/`: `page-header`,
`section-heading`, `article-meta`, `image-frame`, `article-card`,
`path-card`, `path-step`, `trust-panel`, `empty-state` e
`form-shell`.

L'inventario statico locale del checkout analizzato conferma l'adozione di
**tutti e dieci** i componenti. È una fotografia dei file Blade, non una
prova di resa o di accessibilità runtime.

| Componente | Utilizzi verificati |
| --- | --- |
| `page-header` | `categoria.blade.php`, `notizie.blade.php`, `ricerca.blade.php` |
| `section-heading` | indice Percorsi e partial Home: latest articles, newsletter band, paths discovery |
| `article-meta` | hero/articoli correlati e partial Home |
| `image-frame` | `home/partials/hero-trending.blade.php` |
| `article-card` | categoria, notizie, ricerca, correlati e Home |
| `path-card` | indice Percorsi e Home paths discovery |
| `path-step` | `content-clusters/show.blade.php` |
| `trust-panel` | `articles/partials/body.blade.php` |
| `empty-state` | categoria, notizie, ricerca, indice Percorsi e Home latest articles |
| `form-shell` | `ricerca.blade.php` |

Prima di un nuovo cantiere va rieseguito il controllo locale:

```powershell
Get-ChildItem .\resources\views -Recurse -Filter *.blade.php |
  Where-Object { $_.FullName -notmatch '\\components\\kairus\\' } |
  Select-String -SimpleMatch '<x-kairus.'
```

I commenti nei CSS e in alcuni componenti che descrivono “nessuna pagina”
sono baseline del cantiere foundations, superata dall'inventario sopra;
questa PR non li modifica perché è solo documentale.

## Token esistenti e token `--kairus-`

Il sito ha token e valori storici nei CSS sorgente; il sistema editoriale
aggiunge token prefissati `--kairus-`. La convivenza non equivale a
un'equivalenza semantica automatica: nessun token storico va rinominato,
sostituito o mappato senza prova sulla superficie interessata.

| Famiglia | Evidenza attuale | Proposta v1 | Verifica prima dell'adozione |
| --- | --- | --- | --- |
| Colori | token e valori storici nelle sorgenti dei due bundle; `--kairus-` definisce warm, sage, navy, ink, line, teal e amber | assegnare ruoli editoriali, non una conversione globale | contrasto nel contesto reale, hover/focus e testo su navy |
| Tipografia | Google Fonts carica Fraunces e Plus Jakarta Sans; token editoriali le riusano | Fraunces per display editoriale; Plus Jakarta Sans per corpo e interfaccia | titoli lunghi a 390/768/1440, fallback e pesi realmente caricati |
| Spaziature | scale storiche coesistono con `--kairus-space-3xs…2xl` | usare la scala editoriale solo nei componenti adottati | ritmo verticale e nessun cambio non richiesto nelle superfici vicine |
| Raggi e ombre | valori storici coesistono con `--kairus-radius-*` e `--kairus-shadow-*` | scegliere varianti card per ruolo, non uniformare tutto | confronto visivo, focus e contenuti densi |
| Larghezze | `--kairus-shell-width: 1200px`; misure lead/body/wide | mantenere 1200 px come massima condivisa proposta e riusare le misure definite | griglie, titoli e immagini su viewport reale |
| Breakpoint e movimento | sistema editoriale: 1024, 768, 480 px; `prefers-reduced-motion` gestito nel foglio editoriale | riuso locale, senza refactor dei breakpoint del sito | tastiera, focus, transizioni e riduzione movimento su componenti adottati |

## Principi visivi

- **Un solo accento alla volta.** Teal e ambra sono discreti: accompagnano il
  contenuto, non competono con l'arancio delle call-to-action già in uso sul
  sito (`--accent:#f97316` in `style.css`). Nessun componente introduce un
  terzo accento.
- **Tipografia coerente col brand esistente.** Fraunces per i titoli
  editoriali, Plus Jakarta Sans per corpo e interfaccia — le stesse due
  famiglie già caricate globalmente da `head.blade.php`. Il sistema non
  carica alcun font proprio.
- **Niente inventato.** Ogni componente mostra solo ciò che il chiamante
  passa esplicitamente: nessun dato fittizio, nessuna percentuale calcolata,
  nessuna certificazione o fonte presunta.
- **Un solo link per card.** Le superfici cliccabili (`article-card`,
  `path-card`, `path-step`) sono un unico `<a>`: mai un link annidato dentro
  un altro.
- **Leggibilità prima di tutto.** Titoli e testo non vengono mai troncati
  con `line-clamp`/`text-overflow`; le larghezze di lettura (`--kairus-
  measure-*`) tengono le righe a una lunghezza confortevole senza tagliare
  nulla.

## Token

Definiti in `:root` di `public/css/editorial-system.css`, tutti prefissati
`--kairus-`.

| Categoria | Token | Uso |
|---|---|---|
| Superfici | `--kairus-surface-warm` `--kairus-surface-sage` `--kairus-surface-navy` `--kairus-surface-raised` `--kairus-surface-sunk` | Sfondi di sezione, card, incavi |
| Inchiostro | `--kairus-ink` `--kairus-ink-soft` `--kairus-ink-faint` `--kairus-ink-on-navy` `--kairus-ink-on-navy-soft` | Testo primario/secondario/terziario, varianti per sfondo navy |
| Linee | `--kairus-line` `--kairus-line-strong` `--kairus-line-on-navy` | Separatori, bordi |
| Accenti | `--kairus-teal` `--kairus-teal-deep` `--kairus-teal-soft` `--kairus-amber` `--kairus-amber-soft` | Eyebrow, stati, evidenze discrete |
| Tipografia | `--kairus-font-display` `--kairus-font-body` `--kairus-font-interface` + scala `--kairus-text-xs`…`--kairus-text-3xl` | Ruoli e dimensioni |
| Spaziature | `--kairus-space-3xs`…`--kairus-space-2xl` | Gap e padding, responsive (si riducono sotto 1024/768/480px) |
| Raggi | `--kairus-radius-sm` `--kairus-radius-md` `--kairus-radius-lg` `--kairus-radius-pill` | Angoli di card, badge, pillole |
| Ombre | `--kairus-shadow-sm` `--kairus-shadow-md` `--kairus-shadow-lg` | Elevazione discreta, mai drammatica |
| Larghezze di lettura | `--kairus-measure-lead` `--kairus-measure-body` `--kairus-measure-wide` | Misure massime di paragrafi/lead |
| Focus e stati | `--kairus-focus-ring` `--kairus-focus-ring-on-navy` `--kairus-disabled-opacity` `--kairus-transition-fast` `--kairus-transition-base` | Accessibilità e micro-interazioni |

## Componenti

Ogni componente vive in `resources/views/components/kairus/` ed è
richiamabile con la sintassi `<x-kairus.nome-componente>`.

### `<x-kairus.page-header>`

Intestazione di pagina, un solo `<h1>`.

| Prop | Tipo | Obbligatorio |
|---|---|---|
| `eyebrow` | string | no |
| `title` | string | **sì** |
| `lead` | string | no |
| `tone` | `light` \| `sage` \| `navy` | no (default `light`) |
| `compact` | bool | no (default `false`) |

Slot: `meta` (facoltativo).

```blade
<x-kairus.page-header
    eyebrow="Fisica"
    title="Onde gravitazionali osservate di nuovo"
    lead="Un segnale durato 0,2 secondi, catturato da due rilevatori indipendenti."
    tone="sage"
>
    <x-slot:meta>
        <x-kairus.article-meta author="Redazione" :published-at="$article->published_at" :read-minutes="6" />
    </x-slot:meta>
</x-kairus.page-header>
```

### `<x-kairus.section-heading>`

Titolo di sezione, `h2` di default.

| Prop | Tipo | Obbligatorio |
|---|---|---|
| `eyebrow` | string | no |
| `title` | string | **sì** |
| `description` | string | no |
| `align` | `start` \| `between` | no (default `start`) |
| `headingLevel` | int 1–6 | no (default `2`) |

Slot: `action` (facoltativo — nessuna CTA automatica).

```blade
<x-kairus.section-heading
    eyebrow="Percorsi"
    title="Continua da qui"
    align="between"
>
    <x-slot:action>
        <a href="{{ route('percorsi.index') }}">Tutti i percorsi</a>
    </x-slot:action>
</x-kairus.section-heading>
```

### `<x-kairus.article-meta>`

Metadati articolo, presentation-only.

| Prop | Tipo | Note |
|---|---|---|
| `author` | string | omesso se assente |
| `publishedAt` | `\DateTimeInterface` | atteso già come Carbon (es. `$article->published_at`), non una stringa da riparsare |
| `updatedAt` | `\DateTimeInterface` | idem |
| `readMinutes` | int | omesso se assente |
| `categoryLabel` | string | omesso se assente |
| `density` | `standard` \| `compact` | default `standard` |

Nessuna prop è obbligatoria: senza alcun dato il componente non renderizza
nulla (nessun contenitore vuoto).

```blade
<x-kairus.article-meta
    author="Maria Conti"
    :published-at="$article->published_at"
    :updated-at="$article->updated_at"
    :read-minutes="$article->read_minutes"
    :category-label="$categoryLabel"
/>
```

### `<x-kairus.image-frame>`

Cornice per un'immagine reale fornita dal chiamante (tipicamente
`<x-responsive-image>`), mai duplicata.

| Prop | Tipo | Note |
|---|---|---|
| `ratio` | `hero` \| `landscape` \| `card` \| `square` | default `card` |
| `caption` | string | facoltativo |
| `credit` | string | facoltativo |

Slot di default: l'immagine stessa.

```blade
<x-kairus.image-frame ratio="hero" caption="Il rilevatore LIGO a Hanford." credit="NASA/JPL">
    <x-responsive-image :disk-name="$article->cover_image" :alt="$article->cover_alt" sizes="100vw" fetchpriority="high" loading="eager" />
</x-kairus.image-frame>
```

### `<x-kairus.article-card>`

Card articolo, quattro varianti: `featured`, `standard` (default),
`compact`, `list`.

| Prop | Tipo | Obbligatorio |
|---|---|---|
| `href` | string | **sì** |
| `title` | string | **sì** |
| `excerpt` | string | no (omesso nelle varianti `compact`/`list`) |
| `categoryLabel` | string | no |
| `variant` | vedi sopra | no |

Slot: `image`, `meta` (entrambi facoltativi). Lo slot `meta` non deve
contenere un altro elemento interattivo — l'intera card è già un `<a>`.

```blade
<x-kairus.article-card
    :href="route('articolo', $article->slug)"
    :title="$article->title"
    :excerpt="$article->excerpt"
    :category-label="$categoryLabel"
    variant="featured"
>
    <x-slot:image>
        <x-responsive-image :disk-name="$article->cover_image" :alt="$article->cover_alt" sizes="(min-width: 769px) 55vw, 100vw" />
    </x-slot:image>
    <x-slot:meta>
        <x-kairus.article-meta :published-at="$article->published_at" :read-minutes="$article->read_minutes" density="compact" />
    </x-slot:meta>
</x-kairus.article-card>
```

### `<x-kairus.path-card>`

Card Percorso.

| Prop | Tipo | Note |
|---|---|---|
| `href` | string | **sì** |
| `title` | string | **sì** |
| `description` | string | no (omessa in `compact`) |
| `articleCount` | int | no — mai una stima, il conteggio reale |
| `variant` | `featured` \| `standard` \| `compact` | default `standard` |
| `progress` | string | **puramente descrittivo** (es. "Aggiornato di recente") — mai una percentuale calcolata da questo componente |
| `cta` | string | testo esplicito passato dal chiamante, nessuna CTA generata automaticamente |

Slot: `image` (facoltativo), `fallback` (usato solo se `image` è assente).

```blade
<x-kairus.path-card
    :href="route('percorsi.show', $path->slug)"
    :title="$path->name"
    :description="$path->short_description"
    :article-count="$path->published_articles_count"
    cta="Inizia il percorso"
/>
```

### `<x-kairus.path-step>`

Passo di un Percorso in sequenza.

| Prop | Tipo | Note |
|---|---|---|
| `number` | string\|int | **sì** — puramente leggibile, decorativo per lo screen reader |
| `label` | string | **sì** |
| `categoryLabel` | string | no |
| `title` | string | **sì** |
| `description` | string | no |
| `href` | string | **sì** |
| `state` | `available` \| `current` \| `upcoming` | default `available` — sempre accompagnato da un'etichetta testuale, mai comunicato dal solo colore |

Slot: `image` (facoltativo).

```blade
<x-kairus.path-step
    number="2"
    label="Tappa 2 di 5"
    :category-label="$categoryLabel"
    title="Come si formano i buchi neri"
    description="Dal collasso stellare all'orizzonte degli eventi."
    :href="route('articolo', $step->slug)"
    state="current"
/>
```

### `<x-kairus.trust-panel>`

Pannello di trasparenza editoriale, a slot puri.

Slot: `sources`, `updated`, `corrections`, `author` — tutti facoltativi.
Renderizza solo gli slot passati; senza alcuno slot non produce output.

```blade
<x-kairus.trust-panel>
    <x-slot:sources>{{ $article->primary_sources }}</x-slot:sources>
    <x-slot:updated>Aggiornato il {{ $lastEditorialUpdate?->translatedFormat('d M Y') }}</x-slot:updated>
    <x-slot:author>{{ $article->user->name }}</x-slot:author>
</x-kairus.trust-panel>
```

### `<x-kairus.empty-state>`

Stato vuoto per ricerche senza risultati, conferme, pagine di errore.

| Prop | Tipo | Note |
|---|---|---|
| `title` | string | **sì** |
| `message` | string | no |
| `icon` | `search` \| `path` \| `notice` \| `error` | default `notice` — sempre decorativo, mai l'unico veicolo di significato |

Slot: `action` (facoltativo — nessun bottone senza di esso).

```blade
<x-kairus.empty-state
    title="Nessun articolo trovato"
    message="Prova a modificare i filtri di ricerca."
    icon="search"
>
    <x-slot:action>
        <a href="{{ route('notizie') }}">Torna a tutte le notizie</a>
    </x-slot:action>
</x-kairus.empty-state>
```

### `<x-kairus.form-shell>`

Guscio visivo per un form reale: non renderizza mai un proprio `<form>`.

| Prop | Tipo | Note |
|---|---|---|
| `title` | string | **sì** |
| `lead` | string | no |
| `status` | `default` \| `success` \| `error` | default `default` |

Slot: `form` (il `<form>` reale del chiamante, con la sua action/method/CSRF/
validazione), `aside` (facoltativo).

```blade
<x-kairus.form-shell title="Iscriviti alla newsletter" status="{{ $status }}">
    <x-slot:form>
        <form method="POST" action="{{ route('newsletter.subscribe') }}">
            @csrf
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
            <button type="submit">Iscrivimi</button>
        </form>
    </x-slot:form>
    <x-slot:aside>
        Un'email a settimana, disiscrizione in un clic.
    </x-slot:aside>
</x-kairus.form-shell>
```

## Volutamente fuori scope

- **Nessuna nuova adozione viene autorizzata da questo documento.** Le adozioni attuali sono inventariate sopra; qualsiasi estensione, variante o migrazione ulteriore resta da verificare e approvare separatamente.
- **Nessun meccanismo di progresso utente.** `path-card`/`path-step`
  accettano solo etichette testuali fornite dal chiamante — costruire un
  vero tracciamento del progresso di lettura è una decisione a parte, non
  presa qui.
- **Nessuna icona reale.** Le icone di `empty-state` sono forme geometriche
  CSS minime, non un set di icone SVG/font — una libreria di icone è una
  scelta successiva, deliberatamente non presa in questo cantiere.
- **Nessun dark mode.** I token sono un solo tema (chiaro, con variante
  `tone="navy"` per singole sezioni) — non un sistema di temi commutabili.
- **Nessuna astrazione lato JavaScript.** Zero JS in questo cantiere, per
  vincolo esplicito: le micro-interazioni (hover, focus) sono CSS puro.

## Dal piano storico al consolidamento

Il piano iniziale del cantiere foundations prevedeva l'introduzione dei
componenti su Home, Articolo, Percorsi e Discovery. L'inventario attuale
mostra che quelle superfici li usano già: non sono nuove migrazioni da
ripetere. La tabella finale descrive quindi verifiche e consolidamenti
futuri, da limitare ai gap dimostrati.

Per ogni superficie si verifica prima l'adozione esistente, poi si propone
solo la modifica necessaria in una PR separata e reversibile. Il riuso
parziale o la presenza di un componente non autorizzano una riscrittura.
Le dipendenze storiche da PR precedenti vanno controllate sul checkout
corrente e non diventano automaticamente nuovi blocchi.

## Invarianti

**SEO.** Zero: nessun canonical, structured data, meta tag o markup
esistente è toccato da questa PR documentale. Nel consolidamento,
ogni componente preserva il markup semantico che già esiste (un solo
`<h1>` per pagina, heading level configurabile su `section-heading`).

**Privacy.** Zero raccolta dati: nessun componente contiene un form
proprio, un tracker o un campo nascosto diverso da quelli di stato visivo
(`--kairus-disabled-opacity`, ecc.). `form-shell` non tocca mai consenso o
CSRF del form reale che avvolge.

**Continuità.** Questa PR non modifica CSS. Il caricamento verificato è descritto sopra: due bundle generati, CSS di pagina facoltativo, tema stagionale eventuale, poi `editorial-system.css`. Il prefisso `--kairus-`/`.kairus-` riduce il rischio di collisione, ma non è una prova assoluta: ogni adozione deve verificare selettori, cascata e screenshot della superficie.

**Prestazioni e accessibilità.** Le proprietà statiche del foglio editoriale
(es. nessun font caricato dal file, preferenza per movimento ridotto) sono
evidenze di implementazione, non una misurazione di pagina. Questa PR non
dichiara WCAG, CLS, LCP o budget di rete conformi: ogni adozione dovrà
produrre prove pertinenti.

## Specifiche ancora da definire dopo l'approvazione della direzione

| Area | Stato attuale e riferimenti | Proposta v1 | Decisione richiesta | Verifica prima dell'adozione |
| --- | --- | --- | --- | --- |
| Teal, arancio, ambra, salvia, navy | teal e amber sono nei token editoriali; l'arancio storico è già usato come accento/CTA; sage e navy sono superfici | assegnare un ruolo unico per contesto, senza sostituire colori globali | matrice dei ruoli e divieti d'uso | contrasto e significato non affidato al solo colore |
| Titoli | Fraunces e Plus Jakarta Sans sono già caricati; scala `--kairus-text-*` disponibile | Fraunces display, Plus Jakarta Sans corpo/UI | gerarchia H1–H3, corsivo e limiti dei titoli lunghi | 390, 768, 1440 px e fallback font |
| Card | esistono componenti article/path e stili storici eterogenei | ruoli delle quattro varianti approvati sopra | scegliere le varianti nelle singole superfici | contenuto lungo, link unico, focus, tastiera |
| Immagini | `image-frame` supporta ratio e didascalia/credito; campioni limitati descritti sopra | contratto immagini approvato sopra | dettagli di crop e template da verificare nel contesto | asset reale, ritaglio, alt significativo, fallback e diritti |
| Stati e movimento | focus e reduced-motion esistono nel CSS editoriale | contratto di interazione approvato sopra | dettagli per singolo controllo, senza claim di conformità | Tab, Invio, focus visibile, hover e reduced motion |

## Criteri di chiusura dicembre

La direzione visiva è approvata; il consolidamento v1 non è ancora concluso.
Per dichiararlo pronto servono tutte queste prove:

1. documento coerente con il checkout allora adottato;
2. direzione visiva approvata (registrata sopra) e specifiche residue definite;
3. lacune e baseline storiche separate dalle verifiche correnti;
4. backlog gennaio ordinato con proprietario e dipendenze;
5. prove per superficie adottata: rendering desktop/mobile, tastiera/focus,
   immagini e rollback.

## Consolidamento graduale e rollback

| Superficie/cantiere esistente | Dipendenze | Verifiche | Rollback |
| --- | --- | --- | --- |
| Home / refresh esistente | decisione card e titoli, inventario visivo aggiornato | contenuto e URL invariati; 390/768/1440 | ripristino della vista/partial precedente nella PR dedicata |
| Articolo | fonti, metadati, immagini e structured data esistenti | SEO/markup, fonti, focus, corpo lungo | revert della sola PR articolo |
| Percorsi | ordine editoriale, card e path-step | ordine, contenuto programmato/non pubblico, tastiera | revert della sola PR Percorsi |
| Discovery: ricerca/categoria/notizie | empty-state e article-card selezionati | stati zero risultati, filtri e paginazione | revert della sola PR discovery |
| Trust | roadmap P1 e gate Trust esistenti | fonti, disclosure, autorizzazioni e preview | rollback della sola superficie Trust |
| Servizi/form | action, CSRF, consenso e validazione esistenti | invio, errore, focus e privacy | revert del solo guscio visivo |

Nessuna nuova homepage, refactor massivo o migrazione globale è autorizzata
da questo piano. Le finding visuali di novembre restano storiche finché una
raccolta attuale e mirata non le conferma o smentisce.
