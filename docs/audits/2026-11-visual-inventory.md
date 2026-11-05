# Inventario visuale novembre 2026

Raccolta locale: 5 novembre 2026, 08:10 UTC.
Commit fotografato: 580dc6f9eb05e19c0a56247ceea3eeffda90b552.
Branch fotografata: codex/ia-category-seo.
Non costituisce attestazione dello stato attuale di main o produzione.

## Copertura

Sei superfici: home, ricerca, articolo, autore, categoria, notizie.
Viewport: 390x844, 768x1024, 1440x900.
Diciotto screenshot full-page, tutti HTTP 200.
Risorse esterne consentite.
Manifest e screenshot originali conservati nella raccolta locale
kairus-visual-novembre-20261105-091012.

Il runner ha completato screenshot e manifest, ma non ha restituito
il controllo durante la chiusura. Interrotto manualmente dopo la
raccolta; archivio creato successivamente e verificato.

## Risorse condivise

- Layout pubblico: layouts/app e layouts/partials/head.
- CSS comuni rilevati nel head: public-base.css, public-surface.css,
  editorial-system.css; presenti punti di estensione per pagina.
- Font esterni Google Fonts: Plus Jakarta Sans e Fraunces,
  con display=swap e preconnect.
- Ventiquattro file CSS tracciati nel perimetro censito.
  Il numero non equivale ai file caricati da ciascuna pagina.
- Nessun file font locale tracciato nel perimetro censito.
- Componenti condivisi: header, footer, category-bar, topic-chips,
  responsive-image, sidebar, pagination, newsletter e cookie-bar.
- Componenti editoriali: article-card, article-meta, image-frame,
  page-header, path-card, path-step, section-heading e trust-panel.
- Componenti speciali e Turing presenti: inventario statico;
  superfici speciali non incluse nei diciotto screenshot.

## Risorse e composizione per superficie

| Superficie | Elementi principali | Adattamento osservato |
| --- | --- | --- |
| Home | Hero, ultime pubblicazioni, Percorsi, newsletter, speciale, categorie | Hero e griglia cambiano composizione tra mobile e desktop |
| Ricerca | Ricerca, risultato, sidebar | Sidebar sotto i risultati nelle viewport strette |
| Articolo | Hero, corpo, fonti, percorso, autore, newsletter, correlati | Pannelli riordinati tra mobile e desktop |
| Autore | Profilo, statistiche, elenco articoli, sidebar | Elenco mobile problematico a 390 px |
| Categoria | Introduzione, chip, focus editoriale, griglia, discovery | Griglia mobile singola; composizione desktop distinta |
| Notizie | Introduzione, filtri, archivio, paginazione, sidebar | Griglia mobile singola e desktop multipla |

Articolo: media-lightbox-trigger.css direttamente richiamato;
media-lightbox.css e content-clusters-article.css dichiarati per
caricamento dedicato, con fallback noscript.
La mappa completa delle richieste CSS effettive richiede verifica di rete.

## Finding confermate nella raccolta locale

### VIS-01 - P1 - Elenco autore compresso a 390 px

La miniatura resta affiancata al testo e occupa circa meta della card.
Titoli e descrizioni hanno una colonna molto stretta, con numerose
interruzioni di riga. La leggibilita peggiora rispetto a 768 e 1440 px.

Decisione: FIX CANDIDATO separato.
Verificare il breakpoint e la geometria della card; ricontrollare
390, 768 e 1440 px prima di approvare una correzione.
La precedente finding della baseline visuale resta aperta.

### VIS-02 - P2 - Marcatori elenco nelle griglie Home

Punti elenco visibili accanto alle card delle ultime pubblicazioni
e dei Percorsi nella Home desktop.

Decisione: FIX CANDIDATO separato.
Verificare markup e regole list-style applicate ai contenitori.
Preservare la semantica degli elenchi.

## Osservazioni da verificare

- Navigazione categorie e carousel mostrano contenuti parzialmente
  fuori area: verificare scroll, controlli e tastiera prima di
  classificare un overflow come difetto.
- Cookie banner visibile nello screenshot Home mobile:
  presenza prevista; interazioni non esercitate.
- Nessuna nuova anomalia strutturale grave rilevata nella revisione
  degli screenshot di ricerca, articolo, categoria e notizie.
  Questo non certifica assenza di overflow, accessibilita o interazioni.

## Limiti

Contenuti Browser Test e placeholder appartengono alle fixture locali.
La raccolta non dimostra la qualita o disponibilita dei media reali.
Il profilo autore della fixture non verifica la foto di Andrea.
Non verificati: focus, tastiera, menu aperti, carousel interattivi,
invio form, errori, preferenze cookie e selezione di rete delle
varianti responsive.

Stato: raccolta e inventario statico completati;
finding classificate, verifiche interattive ancora aperte.
Nessuna modifica a CSS, template o asset applicata.