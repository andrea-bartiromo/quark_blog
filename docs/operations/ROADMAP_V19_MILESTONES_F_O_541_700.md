# Roadmap v19 — dossier operativo 541–700

Stato: pianificazione e audit **read-only**. Nessun deploy, migrazione, workflow,
segreto, media, dato di produzione o contenuto editoriale reale viene modificato.
**CI/test non eseguiti per indisponibilità quota GitHub Actions; verifica obbligatoria
al ripristino.** Gli stati `verified` e `passed` non sono attribuiti senza evidenza.

## F — Categorie, hub e Command Center (541–560)

| Area | Contratto/gate |
|---|---|
| Lifecycle categoria | Stati draft → scheduled → published, istante UTC, rollback a scheduled/draft; visibilità unica per web, sitemap e ricerca |
| Mente e comportamento / Scienza e metodo | **Rinviate per gate di readiness non raggiunti**; date e stato programmato invariati, nessuna esposizione pubblica |
| Pacchetto categoria | descrizione, intento ricerca, quattro articoli coerenti, fonti, cover licenziata, Percorso, owner e criterio rinvio |
| SEO/media future | title/description/canonical pronti ma non pubblici; cover, alt, licenza, dimensioni e fallback verificati prima dell'attivazione |
| Command Center | vista personale read-only: programmati, qualità, Inbox, manutenzione, priorità e debiti; nessun ticket automatico |
| Coda/Inbox | `queue_rank`, priorità, anzianità, owner e deduplicazione spiegabili; chiusura/ignorato non generano riordini opachi |
| Attivazione | preflight, backup autorizzato, preview, smoke, sitemap e rollback; decisione umana obbligatoria |

Test futuri: transizioni, confine temporale, esclusione menu/ricerca/sitemap/feed,
autorizzazione staff e assenza Percorsi vuoti. Qualsiasi modifica a lifecycle, UI o dati
resta una PR funzionale draft con rollback.

## G — Lettura, link, ricerca e continuità (561–580)

- Articoli isolati: distinguere incoming link nel corpo, discovery e percorsi attivi;
  suggerimenti link restano task umani con sorgente, destinazione, anchor, contesto,
  motivazione e revisore.
- Anchor/redirect/programmazione: classificare ambiguità, redirect storici e
  destinazioni temporali borderline; nessuna sostituzione o modifica URL automatica.
- Continua da qui: pertinenza editoriale, non-ripetizione, solo destinazioni pubbliche e
  controllo umano.
- Ricerca: benchmark deterministico di query, sinonimi, risultati attesi, zero-result
  accettabili e click; nessun embedding, API esterna o chatbot.
- Contratto dati: ricerca esclusivamente su campi pubblici, mai bozze, note redazionali o
  contenuti programmati.
- SEO: report per superficie con impression/click/CTR/posizione e campioni dichiarati;
  cannibalizzazione soltanto con evidenze e decisione tracciabile.
- Checklist pre-pubblicazione: fonti, cover, alt, SEO, struttura, link e coerenza, senza
  certificare l'accuratezza scientifica.

Implementazioni future: service/command read-only, test esclusione record non pubblici,
feature test ricerca, browser/a11y del vuoto e rollback per singola superficie.

## H — Turing, Speciali e Museo dell'Universo (581–600)

| Iniziativa | Gate non negoziabili |
|---|---|
| Turing | corpus e capitoli completi, fonti classificate, licenze visual, timeline accessibile senza JS, mobile/WCAG/performance, owner e rollback |
| Speciali | hero, indice, capitoli, fonti, crediti, note metodologiche e fallback senza JavaScript |
| Museo | esperienza editoriale 2D/scroll; fenomeni osservati, modelli consolidati e ipotesi separati; nessun simulatore/WebGL obbligatorio |
| Soggetti speculativi | etichettatura esplicita, fonti, distinzione teoria/finzione e nessun visual presentato come osservazione |
| Visual | licenza/attribuzione NASA-ESA-ESO o originale verificata, descrizione lunga, tastiera, contrasto, riduzione movimento e fallback statico |
| GO/NO-GO | corpus, fonti, licenze, design, accessibilità, performance, costo manutenzione e owner |

Turing e Museo rimangono non pubblici. Nessuna beta o prototipo visuale viene attivato
finché i gate non risultano osservabilmente soddisfatti.

## I — Affidabilità, manutenzione e piano 2028 (601–620)

- Backup off-host: copie, retention, cifratura, RPO/RTO e owner da confermare; nessun
  provider o segreto modificato.
- Restore isolato: database, media, configurazione, checksum e distruzione dell'ambiente
  prova; vietata la prova su produzione.
- Migrazioni: inventario, preview SQL, lock e rollback; ogni migration resta gated da
  sandbox + CI MariaDB.
- Feature flag: key, owner, ragione, scadenza, audit e rimozione; nessuna flag pubblica
  senza rollback.
- Osservabilità/privacy: baseline 404/500/asset/redirect, log minimi e minimizzazione di
  sessioni, analytics, newsletter e report; assenza di dati reali va dichiarata.
- Evergreen: candidati per fonte datata/link rotto/variazione normativa/segnale lettura,
  mai verdetti automatici.
- Piano 2028: massimo un P1 principale a trimestre, manutenzione P0 continua e un solo
  esperimento P2; cluster Scienza e metodo, Spazio e Salute subordinati a fonti/capacità.

## L — Piattaforma assistita 2028 (621–640)

Il ciclo editoriale resta manuale nei punti idea, ricerca, review, media, pronto,
programmato e manutenzione. Newsletter/social sono bozze con approvazione e ledger:
nessun invio automatico. Contratti futuri mappano articolo, Concept, Percorso, fonti,
media, revisione e categoria senza API pubbliche.

Salvataggi/ripresa/modalità studio: local-first, senza account e senza profilazione;
reset ed export semplici, fallback accessibile. Media: deduplicazione, licenze,
conversione, varianti, staging equivalente e mai sovrascrittura della root pubblica.
Health check post-release, incident media e test plan restano runbook: non autorizzano
un rilascio.

## M — Portafoglio 2028–2030 e decisioni gated (641–660)

Calendario interno per Scienza e metodo, Spazio e Salute; manutenzione evergreen
prioritizzata da evidenze; pilot “Una domanda, tre prove” con quattro articoli solo dopo
review fonti. Hub Salute, newsletter di percorso, scuola/docenti, archivio vivo,
community e dossier 2030 richiedono consenso, privacy, fonti, moderazione, capacità e
owner. Account lettore, PWA offline, API pubblica, ricerca semantica/chatbot e
monetizzazione restano esclusivamente gate: evidenza domanda, privacy/sicurezza, costi,
supporto e rollback.

## N — Riesame e ownership (661–680)

Registro GO/NO-GO comune: iniziativa, evidenza, owner, costi, rischio, data, decisione,
rollback e riesame. La matrice P0/P1/P2 deve contenere capacità e dipendenze; i conflitti
di calendario impongono rinvio, non automazione. Audit richiesti: iniziative rinviate,
promesse editoriali, terminologia, ownership, runbook duplicati, naming/retention e
sostenibilità del singolo editor. Review Trust/Turing/Museo/newsletter/community non
presumono lanci: possono solo continuare, correggere o rinviare.

## O — Chiusura 501–700 (681–700)

### Stato dei prompt

| Intervallo | Esito |
|---|---|
| 501–520 | audit P0 e baseline consolidati su main |
| 521–540 | inventario sistema editoriale/documento read-only |
| 541–560 | readiness categorie e Command Center pianificati |
| 561–580 | lettura/link/ricerca pianificati |
| 581–600 | Turing/Speciali/Museo gated e pianificati |
| 601–620 | affidabilità/manutenzione/piano 2028 pianificati |
| 621–640 | piattaforma assistita contrattualizzata |
| 641–660 | portafoglio 2028–2030 e gate definiti |
| 661–680 | riesame, ownership e decisioni standardizzati |
| 681–700 | debiti, passaggio consegne e ripresa CI definiti |

### Debiti non eseguiti

1. CI: ripristinare job con step/log visibili; rieseguire test mirati, suite complete e
   seconda run verde.
2. Visual: screenshot baseline e post-modifica desktop 1440px/mobile 390px; browser,
   CWV e test manuale tastiera/screen reader.
3. SEO: canonical, sitemap, robots, structured data, 404/redirect e fonti esterne,
   separando errore confermato da anti-bot.
4. Media: integrità, licenze, crediti, alt, responsive variants e recovery senza
   cancellazioni.
5. Produzione: SHA, health e release registry richiedono probe read-only autorizzato.
6. Categorie: date e stato programmato invariati fino alla readiness.
7. Turing/Museo: corpus, fonti, licenze, WCAG, visual, capacity e owner.
8. 2028–2030: capacità, budget, evidenze di domanda e decisioni GO/NO-GO.

### Piano di ripresa CI e certificazione

1. PR documentale minima; confermare quota, job, step e log.
2. Rieseguire PHP 8.4/SQLite, MariaDB 11.4, Windows media safety, browser Chromium,
   backup/restore e deploy-safety in runner effimeri.
3. Registrare SHA, comandi, sistema, esiti e artifact; nessun PASS retroattivo.
4. Seconda run verde; quindi rivedere le sole PR funzionali draft nell'ordine P0/P1.
5. Dopo un deploy autorizzato: registry, HTTP, robots, sitemap, canonical, OG, JSON-LD,
   media e audit editoriali; solo allora registrare `verified`.

### Passaggio di consegne

Pronto: contratti, audit, runbook, acceptance e rollback per 501–700.
Draft/da verificare: ogni codice UI, routing, dati, migration, workflow, flag, media,
privacy o superficie pubblica.
Decisioni umane: readiness categorie, fonti/licenze, Trust, Turing, Museo, consenso,
owner operativo, host/staging e piano 2028–2030.
Prossima priorità: ripristinare e documentare la verificabilità CI; in assenza di essa,
mantenere il piano come backlog gated e non aprire modifiche funzionali.
