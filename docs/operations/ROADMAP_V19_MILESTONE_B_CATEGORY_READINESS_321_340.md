# Roadmap v19 — Milestone B: categorie programmabili e readiness (321–340)

Stato: pianificazione e audit read-only. Mente e comportamento e Scienza e
metodo restano programmate, non pubbliche. Il rinvio è dovuto a **gate di
readiness non raggiunti**: non viene anticipata la visibilità in navigazione,
ricerca o sitemap.

## Regola comune

Le future modifiche a lifecycle, query, sitemap, canonical, admin o
programmazione sono funzionali: richiedono PR draft, test pertinenti, CI
ripristinata e rollback. Nessuna assegnazione, introduzione, cover, badge,
colore, Percorso, query o contenuto editoriale viene creato o mutato ora.

| Prompt | Risultato/read-only e file candidati | Test, gate e rollback |
|---|---|---|
| 321–323 | Matrice lifecycle draft/programmata/pubblicata; audit di sitemap, ricerca, nav, canonical e noindex per preview. File futuri: query scope, controller SEO/sitemap, view admin | feature test zero esposizione e canonical/noindex; CI e host ufficiale; rollback query/view |
| 324–325 | Contratto di readiness per ciascuna categoria: quattro articoli, introduzione, SEO, Percorso, link, owner e data riesame | validazione di completezza; gate editoriale misurabile; nessuna apertura automatica |
| 326–327 | Audit campi mancanti: stato, quattro articoli, introduzione, SEO, Percorso, link, badge, colore e cover | comando CLI/staff-only e fixture; findings senza scritture né dati fittizi |
| 328–329 | Mappa candidati esistenti verso le due categorie, senza assegnarli | report per SHA, test di non-mutazione; review editoriale prima di ogni associazione |
| 330–331 | Brief interni dei quattro articoli mancanti: domanda, fonti, limiti, media, link e owner | schema staff-only; gate fonti/revisione; rollback elimina solo il draft |
| 332–333 | Struttura introduttiva non pubblica: scopo, confini, domande, fonti e limiti | test rendering draft/sanitizzazione; nessun title/canonical/URL nuovo |
| 334 | Percorsi collegati come contratto editoriale, non attivi | test di non-esposizione; gate corpus e owner |
| 335 | Query, sinonimi e landing da misurare dopo lancio, senza telemetria nuova | benchmark interno e privacy/minimizzazione; no causalità automatica |
| 336–338 | Specifica test contro fuga in sitemap/ricerca e apertura prima della data | feature test data, stato e cache; CI, timezone e rollback feature flag |
| 339 | Runbook attivazione/rollback: backup verificato, readiness, preview, audit, monitoraggio e annullamento | esecuzione solo staging autorizzato; nessun deploy |
| 340 | Registro formale: entrambe rinviate fino a gate misurabili | decision record con date e owner; stato programmato invariato |

## Acceptance e dipendenze

Una categoria può diventare idonea solo quando tutti gli elementi del contratto
sono dimostrabili e i test di non-visibilità/attivazione sono verdi. Le
dipendenze umane sono: scelta/approvazione articoli, fonti, introduzione, asset
con licenza, owner e data. Le dipendenze tecniche sono CI, staging equivalente,
host canonico e audit sitemap/ricerca.

**Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.** Nessun controllo viene dichiarato passato.
Nessun deploy, migrazione o pubblicazione automatica.
