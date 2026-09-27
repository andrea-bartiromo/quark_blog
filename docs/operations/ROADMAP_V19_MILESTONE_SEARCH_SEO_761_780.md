# Roadmap v19 — Milestone: ricerca, sitemap, SEO editoriale (761–780)

Stato: audit strettamente read-only, fotografia del 27 settembre 2026.
Base analizzata: `main` `3d83e3d` (dopo il Blocco 3). Nessun modello, migrazione,
contenuto o configurazione modificati. Nessuna PR aperta (780: CI non
verificabile).

## Limite trasversale nuovo, valido per l'intero blocco

Questo ambiente non ha **alcun database popolato**: `database/database.sqlite`
(il file di default per `DB_CONNECTION=sqlite` con `DB_DATABASE` non
impostato) non esiste; `database/testing.sqlite` esiste ma è vuoto (0 byte).
Verificato tentando `Article::count()` via `php artisan tinker`: errore
`Database file at path [database/database.sqlite] does not exist`.

Questo blocca l'esecuzione utile di ogni comando di audit già esistente e
pertinente a questo blocco (`pages:seo-integrity-audit`,
`pages:redirect-canonical-audit`, `pages:not-found-registry`,
`content:internal-link-audit`, `content:link-reachability-audit`): eseguirli
ora produrrebbe solo "zero risultati" per assenza di contenuto, non un audit
reale — un output che assomiglierebbe a un esito pulito senza esserlo.
**Non sono stati eseguiti per questo motivo, per non simulare un risultato.**
Restano gli strumenti corretti da usare non appena è disponibile un database
con contenuto reale (produzione, snapshot anonimizzato, o dati di sviluppo
reali). Questo limite si applica identico ai prompt 763, 772, 773, 774, 775,
776, 777, 778 di questo blocco.

## 761 — Query che alimentano la ricerca pubblica

Mappato per lettura di codice (non esecuzione):

- **`SearchController`** usa esclusivamente `ArticleSearchService`, la cui
  query base è `Article::published()->with('author')` — nessun draft o
  scheduled può comparire, per costruzione dello scope.
- **`TrovaEntitySearchService`** (categorie/percorsi/concetti) esiste nel
  codice, con filtri corretti (`Category::publiclyVisible()`,
  `ContentCluster::publiclyVisible()`, `Concept::active()` + solo concetti
  con almeno un articolo pubblicato) — **ma il suo stesso docblock dichiara
  esplicitamente "Nessun consumer pubblico chiama ancora questo servizio
  (SearchController non lo referenzia)"**, confermato: `SearchController.php`
  non lo importa né lo inietta. È una capacità pronta ma non esposta, non
  una superficie pubblica live.
- Campi esposti da `ArticleSearchService`: non ispezionati riga per riga in
  questo blocco oltre alla base della query; filtri aggiuntivi osservati:
  intervallo date su `published_at`.

## 762 — Campione di query per il benchmark

Campione proposto (non eseguito, vedi limite trasversale):

- Termini esatti: 3-5 titoli/slug noti da `docs/KAIRUS_100_CANTIERI_TRACKING.md`
  o dai brief esistenti.
- Sinonimi: varianti lessicali degli stessi temi (es. "Percorso" / "hub
  editoriale").
- Typo lievi: una lettera scambiata/omessa sui termini sopra.
- Query senza risultati: termini plausibili ma certamente non coperti (es.
  nomi delle categorie non ancora pubbliche, 749).
- Query ambigue: termini corti che potrebbero matchare sia articoli sia
  categorie sia Percorsi.

## 763 — Benchmark ricerca sul campione

**Non eseguibile da qui** (nessun database popolato). Nessun risultato
simulato.

## 764 — Query pubblica ed esposizione di contenuto non pubblico

Risposta diretta dalla lettura del codice, non da un'esecuzione: **no, per
costruzione**. `ArticleSearchService` parte da `Article::published()`, non
da un filtro applicato dopo il recupero — un articolo draft/scheduled non
entra mai nel result set, non deve essere escluso a valle. Stessa garanzia
strutturale già confermata per le categorie nel Blocco 3 (746, 750).

## 765 — Query vuote, molto lunghe, con caratteri speciali, con markup

Non ispezionato il tokenizer (`SearchTokenizer`) in profondità in questo
blocco; osservato solo che `TrovaEntitySearchService::search()` restituisce
esplicitamente collection vuote quando `$tokens === []` (nessuna eccezione).
Comportamento di `ArticleSearchService` sugli stessi input non verificato qui
— area da riprendere con test mirati quando la CI torna disponibile.

## 766 — Generazione sitemap: quali modelli vi entrano

Da `SeoController::sitemap()`:

- **Articoli**: `Article::published()->get(['slug', 'category'])`.
- **Categorie**: `Category::query()->publiclyVisible()->ordered()->get(...)`.
- **Percorsi** (`ContentCluster`): `ContentCluster::query()->publiclyVisible()
  ->whereHas('articles', fn ($query) => $query->published())->ordered()
  ->get(['slug'])` — un Percorso senza almeno un articolo pubblico non entra
  in sitemap anche se `publiclyVisible()` è vero.
- Pagine statiche (Metodologia, autore, redazione): non verificato se
  incluse in questo blocco — da controllare insieme al prompt 727 quando
  l'accesso HTTP sarà disponibile (Blocco 2).
- Risorse non pubbliche: per costruzione delle query sopra, nessuna risulta
  inclusa.

## 767 — Sitemap vs. pagine pubbliche raggiungibili

**Non verificabile end-to-end da qui**: richiede sia un database popolato
(766, per generare la sitemap reale) sia l'accesso HTTP a produzione o a un
ambiente equivalente (Blocco 2, bloccato). Il confronto teorico basato sulle
query (766) non mostra divergenze evidenti fra le query sitemap e le query
delle rispettive pagine pubbliche, ma questo non sostituisce un crawl reale.

## 768 — Canonical su home, articolo, categoria, Percorso, ricerca, paginazione

Non ispezionato sistematicamente in questo blocco (richiederebbe leggere ogni
vista/controller coinvolto); il comando `pages:seo-integrity-audit` esiste
già esattamente per questo scopo ma non è eseguibile senza dati (limite
trasversale). Nessuna correzione proposta senza prima un esito osservato.

## 769–770 — Open Graph/Twitter card, JSON-LD

Non ispezionati in dettaglio in questo blocco per lo stesso motivo (764/767):
il comando `pages:seo-audit` copre esplicitamente "title/description/JSON-LD
per ogni tipo di pagina pubblica" — è lo strumento corretto, da eseguire
quando c'è contenuto reale da leggere.

## 771 — Meta robots, noindex, canonical sulle pagine ricerca

Osservato nel Blocco 3 (755) un unico meta `noindex,nofollow` condizionato a
`$previewMode` nella vista categoria; non verificato se un pattern analogo
esiste sulla vista ricerca. Da riprendere.

## 772 — 404 interni da crawl locale o audit esistente

Il comando `pages:not-found-registry` ("Elenca i path pubblici che hanno
risposto 404 al traffico reale, aggregati per path") è esattamente lo
strumento per questo prompt — **ma la sua fonte è traffico reale
storicizzato**, che in questo ambiente senza database non esiste. Non
producibile da qui.

## 773 — Caso Horizon Europe 404 nell'articolo sulle batterie al sodio

**Non verificabile da qui**: richiede sia il contenuto reale dell'articolo
(assente, 766/limite trasversale) sia, per natura del finding (un link
esterno), l'accesso in uscita verso il sito esterno citato — non testato,
ma verosimilmente soggetto alla stessa policy di rete già osservata bloccare
`kairus.it` nel Blocco 2. Nessuna sostituzione della fonte proposta senza
prima riconfermare il difetto con evidenza attuale, come richiesto dal
prompt stesso.

## 774–777 — 403 esterni, anchor ambigui, articoli senza incoming link, coda suggerimenti

Tutti richiedono contenuto reale (corpo articoli) non disponibile in questo
ambiente. `content:internal-link-audit` e `content:link-reachability-audit`
sono gli strumenti corretti, già esistenti, non eseguibili qui per lo stesso
limite trasversale.

## 778 — Primo cluster prioritario da query/impressioni

Non eseguibile: nessun dato di Search Console o impression è disponibile in
questo ambiente. Il mandato stesso avverte esplicitamente di non trasformare
numeri piccoli (59 impression, 1 clic, esempio citato nel prompt) in
conclusioni forti — a maggior ragione quando il dato non è nemmeno
osservabile da qui.

## 779 — Report SEO mensile essenziale

Non producibile con numeri reali (nessun dato disponibile). Struttura
proposta per quando i dati torneranno disponibili: copertura sitemap
(766/767), errori (768/772), query emergenti (778, richiede Search Console),
pagine da rivedere (773/774/775), azioni manuali richieste, e una sezione
esplicita "dati non ancora sufficienti" per ogni voce non coperta.

## 780 — PR draft per test di regressione ricerca/sitemap

**CI non verificabile (Blocco 1): nessuna PR aperta.** Se aperta in futuro,
il perimetro corretto sarebbe: test che `ArticleSearchService`/sitemap non
espongono mai draft/scheduled (764/766), niente ranking, niente redesign,
niente contenuto — coerente con quanto già richiesto dal prompt.

## Sintesi

Le uniche conclusioni verificate in questo blocco sono strutturali (764, 766,
parte di 761): la ricerca pubblica live e la sitemap sono entrambe costruite
su scope di visibilità corretti, per lettura diretta del codice. Il resto del
blocco (763, 767–779) è bloccato da un limite nuovo e trasversale: questo
ambiente non ha alcun database popolato, oltre a non avere accesso di rete
(Blocco 2) né CI (Blocco 1). I comandi CLI read-only richiesti da questi
prompt esistono già tutti nel repository — il lavoro mancante non è scrivere
nuovi strumenti, è eseguirli con dati reali in un ambiente che li abbia.
