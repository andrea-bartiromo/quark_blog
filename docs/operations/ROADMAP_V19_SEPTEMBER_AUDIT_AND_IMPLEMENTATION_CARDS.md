# Roadmap v19 — settembre: audit e schede pronte all'implementazione

Stato: preparazione read-only durante il blocco CI trasversale del 22 settembre
2026. Nessun file applicativo, migrazione, dato editoriale o configurazione di
produzione è stato modificato.

## Evidenze di repository

| Capacità già presente | Punto di ingresso | Limite rispetto alla Roadmap v19 |
|---|---|---|
| Inventario superfici pubbliche | `pages:inventory` / `PublicPageInventory` | Non certifica ancora esplicitamente viewport desktop/mobile. |
| Audit SEO per superficie | `pages:seo-audit` / `PublicPageSeoAudit` | Copre HTTP, title, description, canonical, robots informativo e presenza JSON-LD; non valida robots.txt, sitemap/index, severità o validità semantica JSON-LD. |
| Quality Gate | `content:quality-audit` / `EditorialQualityChecker` | Dichiara correttamente che valuta completezza, non accuratezza scientifica. |
| Audit accessibilità statico | `WcagInternalAudit` | Copre markup e rimanda i comportamenti da tastiera al browser test. |
| Lifecycle categorie | `CategoryPublicationReadinessAudit`, modello `Category` e migration 2026-09-11 | Già presente nel programma storico; va solo ricertificato quando CI tornerà disponibile. |
| Revisioni e rollback | `ArticleRevision`, `article-revision-history.md`, `ROLLBACK_RUNBOOK.md` | Mancano report consolidati richiesti dai prompt 7 e 9. |
| Registro finding | `AuditFindingStatus` / `AuditFindingStatusService` | Va ricertificato contro i campi richiesti dalla nuova roadmap. |

## Prompt 2 — checklist pubblica multi-viewport

**Tipo:** funzionale, preparato; non implementato durante il blocco CI.

- File candidati: `app/Console/Commands/PublicPageInventoryReport.php`,
  `app/Services/PublicPages/PublicPageInventory.php`,
  `tests/Feature/Console/PublicPageInventoryReportCommandTest.php`,
  `tests/browser/`.
- Modifica proposta: un comando read-only complementare che usa l'inventario
  esistente e dichiara, per home, archivio, articolo, Percorsi, categoria,
  ricerca, autore e Metodologia, checklist e viewport verificabili.
- Migrazioni: nessuna.
- Test: JSON stabile; assenza di scritture; copertura di ogni superficie;
  browser smoke sui viewport definiti.
- Rischio/rollback: nessun rischio dati; rollback = rimozione del solo comando.
- Gate CI: PHP 8.4, browser Chromium, Pint; nessun merge finché tutti sono
  riproducibili.

## Prompt 3 — audit robots/sitemap con severità

**Tipo:** funzionale, preparato.

- File candidati: `PublicPageSeoAudit.php`, nuovo servizio
  `PublicSeoInfrastructureAudit`, relativo comando e test console.
- Modifica proposta: estendere senza alterare l'audit esistente con un output
  per URL/risorsa, severità P0/P1/P2, `robots.txt`, sitemap e sitemap-index.
- Migrazioni: nessuna.
- Test: URL assoluti/relativi, sitemap vuota, URL non canonico, severità
  deterministica, sola lettura.
- Rischio: falsi positivi per URL noindex intenzionali; mitigazione con
  allowlist motivata e testata.
- Rollback: comando/servizio indipendente, nessuna modifica alle superfici.

## Prompt 4 — OG e JSON-LD validi

**Tipo:** funzionale, preparato.

- Stato: `pages:seo-audit` rileva la presenza JSON-LD, non la sua validità;
  non verifica Open Graph.
- File candidati: `PublicPageSeoAudit.php`, partial head e test SEO/structured
  data esistenti.
- Modifica proposta: audit separato e read-only di OG e parsing JSON-LD, senza
  valutare il contenuto editoriale.
- Migrazioni: nessuna.
- Test: JSON malformato, URL incoerente, campo OG obbligatorio mancante,
  markup assente e pagina legittimamente esclusa.
- Rollback: rimuovere il nuovo audit; nessun output pubblico cambia.

## Prompt 5 — separazione Quality Gate/scienza

**Tipo:** coperto dall'esistente, da ricertificare.

`EditorialQualityChecker` e il comando `content:quality-audit` dichiarano
esplicitamente che l'automazione verifica completezza e non accuratezza
scientifica. Alla ripresa CI servono soltanto test di non-regressione di questa
dichiarazione e del testo `--help`; nessuna modifica funzionale preventiva.

## Prompt 6 — certificazione Fonti programmati

**Tipo:** funzionale, preparato.

- Base esistente: `EditorialQualityChecker` verifica heading e fonti;
  `FeaturedArticleCertificationAudit` è il punto da ispezionare per le
  uscite.
- Modifica proposta: report read-only filtrato su `scheduled`, con heading,
  fonti primarie, link e struttura, senza riscritture.
- Migrazioni: nessuna.
- Test: articolo programmato completo/incompleto, corpo con fonti manuali,
  nessuna scrittura, JSON deterministico.
- Rischio: confondere presenza della fonte con affidabilità; l'output deve
  restare esplicitamente strutturale.

## Prompt 7 — audit revisioni editoriali

**Tipo:** funzionale, preparato.

- Base esistente: `ArticleRevision`, `ArticleRevisionService` e
  `docs/article-revision-history.md`.
- Modifica proposta: comando/report interno di campi minimi e sole lacune
  verificabili (autore, motivazione, data, riferimento articolo).
- Migrazioni: da decidere solo dopo audit dello schema; nessuna è autorizzata
  ora.
- Test: record completi/incompleti, autorizzazione staff, nessuna mutazione.
- Rollback: nessun dato creato dal report.

## Prompt 8 — smoke pubblico post-release

**Tipo:** funzionale, preparato.

- Base esistente: inventory, SEO audit, browser regression e controlli Deploy.
- Modifica proposta: orchestratore read-only separato che aggrega HTTP,
  asset CSS/JS essenziali, immagini, cache e pagina maintenance, senza
  scrivere analytics o cache.
- Migrazioni: nessuna.
- Test: asset mancanti, maintenance attesa/non attesa, cache header, immagine
  non raggiungibile, prova esplicita di assenza side effect.
- Rischio: richieste esterne/analytics; usare `InProcessPageFetcher` e
  disabilitare tracking come nel precedente audit SEO.

## Prompt 9 — rollback cPanel/Laravel

**Tipo:** coperto in gran parte, da ricertificare.

`ROLLBACK_RUNBOOK.md`, `CPANEL_FRONT_CONTROLLER_RUNBOOK.md` e i gate
Deploy storici già coprono front controller, `.htaccess`, asset e cache.
Alla ripresa CI va eseguito un audit di coerenza fra runbook e
`deploy.sh`; nessuna azione su hosting o deploy è autorizzata.

## Prompt 10 — registro issue residue

**Tipo:** funzionale, preparato.

- Base esistente: `AuditFindingStatus` e `AuditFindingStatusService`.
- Modifica proposta: verificare i campi richiesti (severità, prova, owner
  suggerito, riesame, stato) e aggiungere solo i campi mancanti, mantenendo
  il registro interno e non pubblico.
- Migrazioni: possibile soltanto se l'audit schema mostra un campo assente.
- Test: autorizzazione, ordinamento per severità/riesame, prova immutabile,
  nessuna route pubblica.
- Rollback: migration reversibile e nessuna cancellazione di finding esistenti.

## Decisioni e blocchi

1. **CI trasversale:** tutti i job falliscono prima di qualunque step e senza
   log; nessuna PR funzionale può essere aperta o unita.
2. **Sonda hosting:** non disponibile; le conclusioni sul deploy restano
   documentali/read-only.
3. **Decisioni editoriali:** nessuna richiesta per questo blocco; i prompt
   6 e 7 preparano struttura e non modificano contenuti.

## Prossima azione

Ripetere la CI solo alla prossima milestone. Se torna disponibile, implementare
le schede nell'ordine 2, 3, 4, 6, 7, 8, 10; ricertificare 5 e 9.
