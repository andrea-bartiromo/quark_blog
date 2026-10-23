# Roadmap v19 — tracking operativo

> **Blocco infrastrutturale trasversale — CI (2026-09-22, riconfermato 2026-09-28).**
> Tutti i job GitHub Actions osservati sui push a `main` falliscono prima
> dell'avvio di qualsiasi step. Riconferma del 28/09, dopo il merge umano
> delle PR #680/#681/#682: le run si sono avviate (non più "bloccate" in
> apparenza, ora concludono `failure` in ~4 secondi), ma **billable time resta
> `0 ms` su ogni job** (verificato via API usage sulla run `36438319930` e
> altre sullo stesso push) e i check-run hanno `output.title/summary/text`
> vuoti — stesso pattern esatto delle riconferme precedenti: i job non
> vengono mai dispatchati a un runner. La conclusione "failure" non riflette
> quindi un fallimento reale dei test: è lo stesso blocco di quota/spesa
> Actions a livello di account, solo con un esito superficiale diverso
> (fallimento immediato invece di stallo). **Nessuna run CI ha mai
> effettivamente eseguito codice su questo repository dal 22/09.** Verifica
> obbligatoria al ripristino. Dettaglio completo:
> `docs/operations/ROADMAP_V19_MILESTONE_P0_CI_RECOVERY_701_720.md`.

Questo è il tracking del programma Roadmap v19. Il precedente
`KAIRUS_100_CANTIERI_TRACKING.md` resta l'archivio chiuso del programma
storico e non viene riscritto.

Regole: un branch e una PR per cantiere; nessun deploy, modifica a produzione
o contenuto editoriale reale. Le PR esclusivamente documentali e gli strumenti CLI di audit/checklist strettamente
read-only possono essere consolidati dopo revisione integrale del diff; le PR con
comportamento pubblico od operativo, test, migrazioni, workflow, segreti, media o
configurazioni di produzione restano draft fino alla verifica obbligatoria al
ripristino.

| Gruppo prompt | Stato | PR/commit | Verifica | Blocchi o decisioni | Prossima priorità |
|---|---|---|---|---|---|
| 1–120 | Audit, schede e checklist CLI read-only consolidati | #660–#666; #664 · `bd6eac4`; #665 · `6d15031` | Revisione integrale manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Branch protection: verifica riservata all’owner; debito P0 di verifica per #664/#665 | P0 121–160 |
| 161–180 | Contratto metriche e schede catalogo consolidati | #667 · `6a84990`; #668 · `b9c1c9e` | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Dati mancanti/privacy e decisioni editoriali restano gate espliciti | P1 Trust/design |
| 181–200 | Schede Trust/design consolidate | #669 · `c25cd86` | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Gate Trust, evidenze visuali e review editoriale necessari prima di codice pubblico | P2 affidabilità |
| 201–260 | Schede P2 editoriali/prodotto consolidate | #671 · `bb9499e` | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Routing/UI/dati restano in schede, senza implementazione | P2 281–300 |
| 261–280 | Schede P2 affidabilità consolidate | #670 · `ad7506f` | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Restore/media/migrazioni esclusivamente sandbox e con owner | P2 281–300 |
| 121–160 | Schede P0 certificazione/editoriali consolidate | #674 · `f599dbf` | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Gate CI, host/staging, fonti, licenze, privacy e readiness categorie espliciti | P0 301–320 |
| 281–300 | Schede P2 2028–2030/Museo consolidate | #673 · `5354dcc` | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Newsletter, privacy, corpus, licenze, owner e beta Turing sono gate espliciti | P0 301–320 |
| 301–320 | Audit di verificabilità consolidato | #675 · `e6f93b5` | Solo verifiche read-only; test/CI NON_VERIFICATI | Branch protection, produzione e scheduler sono owner-only/gated | P0 321–340 |
| 321–340 | Readiness categorie consolidata | #676 · `853d133` | Pianificazione read-only; test/CI NON_VERIFICATI | Gate readiness, editoriale, CI, staging e host espliciti | 341–500 preparazione |
| 341–500 | Schede C–L consolidate | `aea2fee` | Pianificazione/audit read-only; test/CI NON_VERIFICATI | CI, editoriale, privacy, licenze, corpus e owner sono gate espliciti | P0 501–520 |
| 501–520 | Audit P0 e baseline consolidati | #678 · `e489b097` | Solo verifiche statiche; test/CI NON_VERIFICATI | Produzione, branch protection, CI e test locali restano gated/owner-only | 521–700 dossier |
| 521–700 | Dossier read-only, gate e passaggio consegne pronti alla revisione | PR #679 draft | Pianificazione/audit read-only; test/CI NON_VERIFICATI | CI, host/produzione, fonti, licenze, privacy, capacity e readiness categorie | Revisione diff e consolidamento documentale |
| 701–720 (Blocco 1, ciclo 701–900) | Diagnosi CI riconfermata con evidenza billing (0 ms fatturati), mappa workflow, gate permessi/action mobili, prerequisiti verifica locale (PHP/SQLite disponibile, MariaDB non disponibile in questo ambiente), piano P0 a tre livelli | Commit diretto su `main` (solo documentazione read-only) | Verifiche statiche + prerequisiti ambiente; nessuna suite eseguita; test/CI NON_VERIFICATI | Stato consolidato: **CI bloccata esternamente**; nessun codice funzionale finché non cambia | Blocco 2 (721–740, smoke produzione read-only) |
| 721–740 (Blocco 2, ciclo 701–900) | **Bloccato**: nessun accesso in uscita verso `kairus.it` da questa sessione — evidenza: `curl` → `CONNECT tunnel failed, response 403`; stato del proxy dell'ambiente conferma `connect_rejected`, `"gateway answered 403 to CONNECT (policy denial or upstream failure)"` per `kairus.it:443`. Non è un problema del sito: è una restrizione di rete di questo ambiente. Nessun risultato di smoke produzione è stato simulato | — | Nessuna verifica possibile da qui | Serve un probe eseguito da un ambiente con accesso in uscita autorizzato verso il dominio pubblico, o un accesso equivalente (log/CDN/monitoring) fornito dal proprietario | Blocco 3 (741–760, categorie — audit locale, non richiede rete) |
| 741–760 (Blocco 3, ciclo 701–900) | Contratto di visibilità categorie verificato per lettura codice: policy unica (`Category::scopePubliclyVisible`/`isPubliclyVisible`) riusata in 29 file, confermata identica in menu/sitemap/ricerca, gate 404 esplicito su route pubblica per categorie non pubbliche, nessuna cache applicativa da invalidare. Criteri readiness e checklist "Mente e comportamento"/"Scienza e metodo" non duplicati (già in Milestone B e nelle schede categorie) | Commit diretto su `main` (solo documentazione read-only) | Verifica statica del codice; nessun test eseguito (CI non disponibile); test/CI NON_VERIFICATI | Nessuna PR aperta (757: CI non verificabile); precisazione: "Mente e comportamento"/"Scienza e metodo" sono ContentCluster, non Category, e non risultano provisionati in nessun seeder/config | Blocco 4 (761–780, ricerca/sitemap/SEO editoriale) |
| 761–780 (Blocco 4, ciclo 701–900) | Confermato per lettura codice: ricerca pubblica live (`ArticleSearchService`) e sitemap costruite su scope di visibilità corretti; `TrovaEntitySearchService` esiste ma non è agganciato a nessun consumer pubblico (dormiente). **Nuovo limite trasversale**: nessun database popolato in questo ambiente (`database/database.sqlite` assente, `testing.sqlite` vuoto) — blocca l'esecuzione utile di tutti i comandi CLI read-only già esistenti e pertinenti (`pages:seo-integrity-audit`, `pages:redirect-canonical-audit`, `pages:not-found-registry`, `content:internal-link-audit`, `content:link-reachability-audit`) | Commit diretto su `main` (solo documentazione read-only) | Verifica statica del codice dove possibile; nessun comando eseguito (dati assenti); test/CI NON_VERIFICATI | Maggioranza del blocco bloccata per assenza di dati, non per assenza di strumenti — gli strumenti esistono già tutti | Blocco 5 (781–800, baseline visuale) — verosimilmente bloccato allo stesso modo (richiede rendering reale) |
| 841–860 (Blocco 8, ciclo 701–900) | Brief editoriale pilot "Cosa sappiamo davvero": tre temi candidati valutati contro i criteri di esclusione del mandato, raccomandato "Il vuoto quantistico è davvero vuoto?" (unico dei tre senza sovrapposizione con un altro gate già bloccato — B si intreccia col Percorso "Metodo scientifico", C col corpus Turing del Blocco 9). Struttura editoriale, livello minimo fonti e checklist fact-check confermati già coperti dal modello `TrustKnowledgeStatement`/rubrica B-41 esistenti (nessuna duplicazione); checklist visual/grafici, CTA e criterio GO/NO-GO post-pubblicazione sono nuovi, proposti. Nessun `TrustKnowledgeStatement` creato, nessun contenuto editoriale reale scritto | Commit diretto su `main` (solo documentazione read-only) | Verifica statica del codice/documenti esistenti; nessuna esecuzione; test/CI NON_VERIFICATI | Scelta finale del tema, owner, fonti, immagine e data restano approvazioni editoriali umane esplicite (857); pilot pubblico resta NO-GO di default, invariato | Blocco 10 (881–900, chiusura ciclo) |
| 781–800 (Blocco 5) | **Rinviato**: richiede screenshot/rendering reale (browser + contenuto reale) — stessi limiti già registrati (nessun DB popolato, Blocco 4; nessun accesso rete a produzione, Blocco 2). Nessuna evidenza nuova da aggiungere | — | Nessuna | Stessi limiti dei Blocchi 2/4 | Rinviato a un ambiente con contenuto reale e rete |
| 801–820 (Blocco 6) | **Rinviato**: qualità catalogo richiede articoli reali — stesso limite "nessun DB popolato" (Blocco 4). Nessuna evidenza nuova da aggiungere | — | Nessuna | Stesso limite del Blocco 4 | Rinviato a un ambiente con contenuto reale |
| 821–840 (Blocco 7) | **Rinviato**: primo cluster/newsletter/partnership richiedono segnali reali (query, seconde letture, dati Search Console) — stesso limite "nessun DB popolato"/nessun dato analytics osservabile da qui | — | Nessuna | Stesso limite del Blocco 4 | Rinviato a un ambiente con dati reali |
| 861–880 (Blocco 9) | **Rinviato**: stato corpus Turing/Museo richiede contenuto reale — stesso limite "nessun DB popolato" (Blocco 4) | — | Nessuna | Stesso limite del Blocco 4 | Rinviato a un ambiente con contenuto reale |
| 881–900 (Blocco 10, chiusura ciclo 701–900) | Ciclo chiuso: nessuna PR draft aperta (CI non verificabile), coda priorità a 10 voci con separazione P0/P1/P2/gate-umano/fuori-perimetro, tre sintesi per owner/editore/tecnico, sintesi SEO e visuale/accessibilità esplicitamente senza dati reali, stato di chiusura dichiarato "CI ancora bloccata" (899), prompt 900 non applicabile | Commit diretto su `main` (solo documentazione read-only) | Verifica statica/documentale; nessuna esecuzione; test/CI NON_VERIFICATI | Ripristino quota GitHub Actions resta il singolo blocco che sblocca a cascata la maggior parte della coda priorità | Ciclo 701–900 concluso; prossimo ciclo da definire dal proprietario del progetto |
| 901–1200 (ciclo autonomo notturno) | Suite locale stabilizzata e confrontata (GITHUB_TOKEN presente/assente); mappatura dipendenze esterne (solo 2 punti HTTP reali nell'intera app, entrambi isolati); hook modello (10 file, nessun side effect non controllato oltre al già noto); contratti di visibilità/ricerca/JSON-LD riconfermati maturi e già ben testati (24 test dedicati su TrovaEntitySearchService, 15 file *StructuredDataTest*); route admin/redazione confermate dietro middleware auth; igiene repository verificata senza azioni distruttive. **Trovato e corretto un bypass reale**: `NewsletterTrackingController::click()` rivelava lo slug di articoli draft/scheduled nel redirect — [PR #682](https://github.com/andrea-bartiromo/quark_blog/pull/682). **Aggiornamento 28/09, pomeriggio**: il proprietario ha mergiato le tre PR (#682, poi #681, poi #680 — stesso ordine proposto). `main` sincronizzato in locale, nessun conflitto; suite locale completa sul `main` risultante: **5320 test, 5307 passati, 0 falliti, 13 skippati**; `pint --test`: `passed`. Le run CI innescate dal merge restano però nello stesso blocco di quota già noto (billable `0 ms` su ogni job, verificato via API su questi push) — la conclusione "failure" mostrata da GitHub non riflette un'esecuzione reale dei test | 3 PR **mergiate** (non da questa sessione); commit di tracking diretti su `main` (solo documentazione read-only) | Verifica statica + suite locale reale (SQLite in-memory) sul `main` post-merge; CI innescata dal merge ma ancora a 0 ms fatturati — non un'esecuzione reale; test/CI NON_VERIFICATI | CI GitHub Actions ancora non verificabile nella sostanza (stesso blocco di quota, ora visibile anche sui push a `main`); produzione e DB reale restano irraggiungibili da questa sessione — nessun audit "zero risultati" prodotto | Nessuna PR draft residua di questo ciclo; prossimo passo è il ripristino reale della quota Actions, poi due run verdi di conferma sul `main` post-merge |
| 1201–1500 (ciclo autonomo, Blocco 1 in profondità + audit mirati) | **Blocco 1** (correttezza #683/rilascio): verificato lo stato reale della PR #683 su GitHub; confermato il confronto esatto (`in_array` strict) del detector immune a falsi positivi ("Fonti consigliate" ecc.); mappati tutti i consumer di `ArticleManualSourcesDetector` — **trovato un secondo punto con lo stesso bug** (`EditorialQualityChecker::isSourcesHeadingLabel()`/`isDuplicateCheckSourcesHeadingLabel()`, stesso `trim()` limitato a `:`), impatto reale dimostrato (falso WARNING "Nessuna fonte identificabile" sullo stesso articolo del bug produzione). Deploy/release/backup/migration (`deploy.sh`) confermati invariati e corretti: fail-closed su migration pendenti, nessun backup SQLite illusorio su MariaDB, backup resta azione esplicita esterna. **Blocco 7** (newsletter/social): **trovato un rischio reale P0/P1** — `newsletter:send` è schedulato (`routes/console.php`, giovedì 9:00) e invia realmente la newsletter a tutti gli iscritti confermati con selezione articoli puramente algoritmica, **senza alcun gate di approvazione umana né feature flag** (a differenza della distribuzione social, correttamente dietro `social_distribution.enabled` e trigger solo admin, confermato nessuno scheduler). **Blocchi 2/3/4/6/8**: nessun CSV Search Console reale nel repository, nessun DB popolato, nessun accesso browser/produzione — audit su dati reali (opportunità SEO, articoli specifici, categorie, screenshot) strutturalmente non eseguibile da qui; registrato come gate, nessun risultato simulato | [PR #683](https://github.com/andrea-bartiromo/quark_blog/pull/683) **mergiata** (dal proprietario, solo primo commit); [PR #684](https://github.com/andrea-bartiromo/quark_blog/pull/684) draft, non mergiata (fix orfano del secondo commit, riaperto pulito da `main` dopo il merge parziale); **[PR #685](https://github.com/andrea-bartiromo/quark_blog/pull/685) draft, non mergiata** — correzione del rischio P0 newsletter richiesta esplicitamente dal proprietario il 30/09 (vedi debito #14): gate fail-closed a due livelli, scheduler automatico rimosso, azione admin rafforzata | Revert-verifica per tutti e tre i fix; suite locale completa sul `main` post-#683: 5330 test, poi 5336 test sul branch #685 (5323 passati, 0 falliti, 13 skippati); test/CI NON_VERIFICATI | CI GitHub Actions non verificabile nella sostanza (invariato); nessun CSV/DB/rete/browser reale disponibile per i Blocchi 2/3/4/6/8; nessun invio newsletter reale eseguito in nessuna fase (solo `Mail::shouldReceive`/`Bus::fake()`) | P1: merge PR #684 e #685 al ritorno CI, in quest'ordine (nessuna dipendenza reciproca, file disgiunti). Owner: decidere quando impostare `NEWSLETTER_WEEKLY_SEND_ENABLED=true` in produzione dopo il deploy di #685 (resta `false` di default). Blocchi 2-4/6/8 riprendibili solo con CSV Search Console reale, DB popolato o accesso produzione |

## Controlli non eseguiti — riesecuzione prioritaria P0

1. PR #664 (consolidata come CLI read-only): `php artisan test --filter=PublicSurfaceChecklist` e
   `php artisan test --filter=PublicSurfaceChecklistReportCommand`.
2. PR #665 (consolidata come CLI read-only): `php artisan test --filter=PublicSeoIntegrityAudit` e
   `php artisan test --filter=PublicSeoIntegrityAuditReportCommand`.
3. Suite CI generali: PHP 8.4/SQLite, MariaDB 11.4, Windows media safety,
   browser Chromium e workflow di sicurezza deploy/backup.
4. Seconda run CI verde di conferma prima di qualsiasi merge funzionale.
5. Prompt 501–700: baseline CWV/screenshot, smoke produzione, WCAG, SEO, media, categorie e gate Turing/Museo da rieseguire o chiudere con evidenza.
6. **Aggiornato (28/09)**: `./vendor/bin/pint --test` falliva su `main` (`e469a5d`)
   su 28 file applicativi/di test (fixer di stile, non logica). Corretto in
   [PR #680](https://github.com/andrea-bartiromo/quark_blog/pull/680) (draft,
   non mergiata): solo le correzioni automatiche di `pint` sugli stessi 28 file,
   nessuna modifica di logica. `php -l` pulito su tutti i file; `pint --test`
   dopo la correzione: `passed`. Suite di test locale (`php artisan test`,
   SQLite in-memory) eseguita per intero su `main` e sul branch della PR:
   risultato identico in entrambi i casi (5319 test, 5304 passati, 2 falliti
   pre-esistenti e non correlati — `ProjectModelTest`/`ProjectTaskControllerTest`,
   riconfermati falliti anche su `main` non modificato — 13 skippati). CI
   GitHub Actions resta non verificabile da questa sessione (stesso blocco di
   quota, invariato); nessuna run CI osservata per questa PR al momento
   dell'apertura. **Aggiornamento 28/09 pomeriggio: mergiata dal proprietario
   — vedi punto 10 per l'esito CI osservato sul push a `main`.**
7. **Nuovo (28/09)**: diagnosticati e corretti i 2 fallimenti pre-esistenti
   citati al punto 6 (`ProjectModelTest::test_a_development_task_can_store_github_sync_fields`,
   `ProjectTaskControllerTest::test_task_form_shows_readable_github_sync_state`).
   Causa: `ProjectTask::booted()` (`saved`) invoca `ProjectTaskGithubSyncService`
   per ogni task Sviluppo con `github_branch` impostato; la guardia del
   servizio si disattiva perché `GITHUB_TOKEN` è presente nel process env di
   questa sessione (integrazione GitHub del sandbox, non nel `.env`
   dell'app), facendo partire chiamate reali verso `api.github.com` per
   branch fittizi inesistenti — il servizio azzera correttamente i campi PR
   quando rileva che il branch non esiste, sovrascrivendo i valori della
   fixture. Problema di ambiente/fixture, non regressione applicativa: il
   test gemello nello stesso file aveva già l'isolamento corretto dallo
   stesso commit di origine (2026-08-26), questi due no. Corretto in
   [PR #681](https://github.com/andrea-bartiromo/quark_blog/pull/681)
   (draft, non mergiata), distinta dalla #680: solo `Http::fake()` aggiunto
   a inizio dei due test, nessuna modifica a servizio/modello/config/
   factory/schema. Verificato: entrambi i test passano con `GITHUB_TOKEN`
   presente; suite locale completa 5319 test/5306 passati/0 falliti/13
   skippati (prima: 5304/2). CI GitHub Actions resta non verificabile;
   nessuna run osservata per questa PR al momento dell'apertura.
   **Aggiornamento 28/09 pomeriggio: mergiata dal proprietario — vedi punto
   10 per l'esito CI osservato sul push a `main`.**
8. **Registro esito ripristino CI** (prompt 713): quando un job osserverà per la
   prima volta `billable time > 0`, registrare qui: data/ora UTC, workflow, run id,
   esito, link — prima riga della sezione "Controlli non eseguiti" sopra.
9. **Nuovo (28/09, ciclo 901–1200)**: `NewsletterTrackingController::click()`
   risolveva l'articolo con `Article::query()->find()`, senza scope di
   visibilità — un `id` di un articolo draft/scheduled veniva comunque
   risolto e il suo slug finiva nell'header `Location` del redirect verso
   `/articolo/{slug}`, anche se quella pagina risponde poi 404
   (`ArticleController::show()` usa correttamente `published()`). Riprodotto
   con un test dedicato prima della correzione (redirect rivela lo slug
   invece di ricadere sul fallback già esistente verso `notizie`); revert
   verificato (il test fallisce senza la correzione, passa con essa).
   Corretto in [PR #682](https://github.com/andrea-bartiromo/quark_blog/pull/682)
   (**mergiata** dal proprietario il 28/09 pomeriggio): `Article::published()->find()`,
   stesso scope già usato da `ArticleController::show()`. Suite locale completa
   al momento della PR: 5320 test/5305 passati/2 falliti pre-esistenti e non
   correlati (gli stessi del punto 7)/13 skippati.
10. **Nuovo (28/09, pomeriggio)**: il proprietario ha mergiato #682, #681 e
    #680 (in quest'ordine) direttamente da GitHub. `main` locale
    sincronizzato senza conflitti (fast-forward). Suite locale completa sul
    `main` risultante: **5320 test, 5307 passati, 0 falliti, 13 skippati**;
    `pint --test`: `passed`. Le tre run CI innescate da questi push (workflow
    `Tests`, `Browser Tests`, `Content Clusters MariaDB`, `Communication
    Delivery MariaDB`, `Backup Restore`, ecc.) sono state osservate
    direttamente: `status: completed`, `conclusion: failure` in ~4 secondi,
    ma **billable time `0 ms` su ogni job** (verificato via
    `get_workflow_run_usage` sulla run `36438319930` e altre sullo stesso
    push) e `output.title/summary/text` vuoti sul check-run (verificato via
    `get_check_run` sul job `108981918181`, "PHP 8.4"). Stesso pattern
    esatto del blocco già registrato in cima a questo documento: i job non
    vengono mai dispatchati a un runner. **La CI non ha quindi mai
    effettivamente eseguito il codice mergiato — il merge non è stato
    verificato da CI, solo dalla suite locale di questa sessione.**
11. **Nuovo (29/09)**: bug segnalato dal proprietario, osservato live su
    `kairus.it/articolo/come-funziona-il-wi-fi-il-viaggio-invisibile-dei-dati-2`:
    heading manuale `<h3 id="fonti">Fonti.</h3>` nel body non riconosciuto
    da `ArticleManualSourcesDetector::isSourcesHeading()` (la normalizzazione
    finale, `rtrim($normalized, ':')`, gestiva solo i due punti, non il
    punto fermo né il punto e virgola) — il pannello automatico "Fonti
    primarie" veniva quindi renderizzato comunque, duplicando il blocco
    manuale. Corretto in [PR #683](https://github.com/andrea-bartiromo/quark_blog/pull/683)
    (**mergiata** dal proprietario il 29/09): `rtrim($normalized, ':')`
    sostituito da `preg_replace('/[\s.:;]+$/u', '', $normalized)`, stesso
    confronto esatto (`in_array` strict) sugli stessi tre valori riconosciuti.
    Revert verificato (7 nuovi casi di test unitari più un test feature
    end-to-end falliscono senza la correzione, passano con essa); riconfermato
    esplicitamente che senza sezione manuale il pannello automatico continua
    a comparire (test preesistente invariato). Nessuna modifica ai contenuti
    del database. Suite locale completa al momento della PR: 5328 test (+8),
    5315 passati, 0 falliti, 13 skippati.
12. **Nuovo (29/09, ciclo 1201–1500, item 1204)**: stesso identico bug
    trovato in `EditorialQualityChecker::isSourcesHeadingLabel()` e
    `isDuplicateCheckSourcesHeadingLabel()` — normalizzazioni locali separate
    dal detector pubblico (per scelta di design già documentata), ma con lo
    stesso `trim($normalized, " \t\n\r\0\x0B:：")` limitato ai due punti.
    **Impatto**: lo stesso articolo del bug produzione otterrebbe un WARNING
    "Nessuna fonte identificabile" nel pannello qualità editoriale invece di
    PASS (falso negativo); `duplicateSourcesHeadingCheck()` sottostimerebbe
    il conteggio di heading duplicate. **Evidenza**: 2 test dedicati,
    revert-verificati (falliscono senza la correzione, passano con essa);
    file completo 87/87; consumer correlati (audit command, controller,
    gate UI, performance) 27/27 invariati. **Priorità**: P1 (falso negativo
    editoriale, non un leak pubblico). **Owner suggerito**: tecnico (fix
    meccanico, nessuna decisione editoriale). **Prossimo passo**: merge di
    [PR #684](https://github.com/andrea-bartiromo/quark_blog/pull/684)
    (draft) al ritorno CI — nota: era originariamente un secondo commit sul
    branch di #683, pushato dopo che quella PR era già stata mergiata (solo
    primo commit); riaperto pulito come PR distinta, cherry-pick su `main`
    aggiornato, nessuna sovrapposizione. Suite locale completa su questa
    base: 5330 test, 5317 passati, 0 falliti, 13 skippati.
13. **Nuovo (29/09, ciclo 1201–1500, item 1381–1382)**: **rischio reale non
    corretto, solo registrato** — `newsletter:send`
    (`app/Console/Commands/SendWeeklyNewsletter.php`) è schedulato
    settimanalmente (`routes/console.php`, giovedì 9:00 Europe/Rome,
    `Schedule::command('newsletter:send')`, nessun flag `--dry-run`) e, se
    eseguito, seleziona algoritmicamente 3 articoli più letti + 2 più
    recenti e dispaccia `SendNewsletterJob` per **ogni** iscritto confermato
    — **nessun gate di approvazione umana, nessun feature flag di
    sicurezza**, a differenza della distribuzione social (dietro
    `social_distribution.enabled`, falso di default, e triggerata solo da
    un'azione admin — confermato nessuno `Schedule::command` equivalente per
    il social). **Impatto**: se il cron di sistema sul host di produzione
    invoca `schedule:run` (non verificabile da qui, nessun accesso host —
    stesso limite già noto), la newsletter parte automaticamente senza
    revisione editoriale del contenuto selezionato né conferma di invio.
    **Evidenza**: lettura diretta di `routes/console.php:19-23` e
    `SendWeeklyNewsletter.php` (nessun controllo di approvazione nel comando
    né nel job `SendNewsletterJob`). **Priorità**: P0/P1 (rischio di invio
    reale non presidiato, ma condizionato a un fattore non verificabile da
    qui — il cron host). **Owner suggerito**: proprietario del progetto
    (decisione prodotto: se/come introdurre un gate di approvazione,
    ricalcando il pattern già in uso per il social). **Aggiornamento
    (30/09)**: proprietario ha richiesto esplicitamente la correzione P0
    (vedi punto 14) — corretto in [PR #685](https://github.com/andrea-bartiromo/quark_blog/pull/685)
    (draft, non mergiata).
14. **Nuovo (30/09)**: correzione del rischio P0 del punto 13 — [PR #685](https://github.com/andrea-bartiromo/quark_blog/pull/685)
    (draft, non mergiata), separata da [#684](https://github.com/andrea-bartiromo/quark_blog/pull/684).

    **Comportamento precedente**: `newsletter:send` schedulato ogni
    giovedì 9:00 (`routes/console.php`), invio reale a tutti gli iscritti
    confermati senza alcun controllo; azione admin "Invia ora"
    (`NewsletterPreviewController::send()`) con solo un dialog JS
    (`confirm()`), nessuna validazione server-side.

    **Comportamento nuovo**: gate a due livelli indipendenti, nessuno
    soddisfacibile dallo scheduler da solo. (1) `config/newsletter.php`,
    nuova chiave `weekly_send.enabled` (`env('NEWSLETTER_WEEKLY_SEND_ENABLED', false)`,
    fail-closed, stesso pattern già in uso per
    `reconfirmation.automation_enabled` nello stesso file). (2)
    `newsletter:send` richiede una nuova opzione `--confirm` esplicita per
    ogni invio reale, oltre alla config abilitata; `--dry-run` resta
    invariato e sempre disponibile. (3) **Schedulazione automatica
    rimossa** da `routes/console.php` — nessun invio settimanale
    automatico in nessuna condizione. (4) Azione admin rafforzata: stessa
    config fail-closed + checkbox di conferma esplicita validata
    server-side (`required|accepted`), dialog JS mantenuto come attrito
    aggiuntivo non sostitutivo.

    **Evidenza**: mappatura completa di comando/scheduler/job/protezioni
    esistenti prima della modifica (claim `Cache::add()` anti-doppio-invio
    invariata, verificata con test di concorrenza multi-processo
    preesistente). Revert-verifica: 7 test nuovi/aggiornati falliscono sul
    codice non corretto (job dispatchati senza gate, `--confirm`
    inesistente, scheduler ancora presente, admin priva di validazione),
    15/15 passano con la correzione. Nessuna regressione su
    disiscrizione/consenso/idempotenza/tracking: 77 test correlati, 75
    passati, 2 skippati (richiedono pcntl/MariaDB reale, preesistente).
    Suite locale completa: 5336 test, 5323 passati, 0 falliti, 13
    skippati. `pint --test`: `passed`. Nessun invio reale eseguito, nemmeno
    di test (solo `Mail::shouldReceive`/`Bus::fake()`); nessuna modifica a
    iscritti/consensi/contenuti/dati di produzione.

    **Priorità**: P0, risolta lato codice (in draft, non ancora in
    produzione). **Owner**: tecnico per il merge/deploy; proprietario per
    decidere quando abilitare `NEWSLETTER_WEEKLY_SEND_ENABLED=true` in
    produzione (resta `false` di default anche dopo il merge, finché
    qualcuno non la imposta esplicitamente).

    **Rollback**: revert del singolo commit (8 file, +311/-26) — il
    comportamento precedente torna immediatamente; nessuna migrazione,
    nessun dato toccato.

    **Procedura temporanea per l'owner, fino al deploy**: il codice in
    produzione resta quello vecchio finché questa PR non è mergiata e
    deployata — lo scheduler lato server è invariato da questa sessione
    (nessun deploy eseguito, come da vincolo). Se serve valutare il
    contenuto della prossima newsletter nel frattempo, usare
    `newsletter:send --dry-run` (nessun invio); se serve bloccare
    l'invio schedulato prima del prossimo giovedì e prima che questa PR
    sia deployata, l'unica azione disponibile da qui è la richiesta
    esplicita di deploy anticipato — nessuna azione automatica è stata
    né sarà presa da questa sessione senza approvazione.


14. **P0 urgente — evidenza di produzione (22 ottobre 2026, Europe/Rome)**:
    il comando `newsletter:send` risultava schedulato ogni giovedì alle
    08:00; alle 09:00 il log ha registrato `Newsletter aggiunte alla queue: 14`
    e l'owner ha ricevuto una newsletter reale. Questo conferma che il rischio
    #13 non era ipotetico: il flusso automatico era attivo in produzione e
    contraddiceva la policy Kairus di approvazione umana esplicita.
    La PR #685 resta **draft**, non mergiata e non deployata; rende lo
    scheduler incapace di inviare, aggiunge il doppio gate fail-closed
    `NEWSLETTER_WEEKLY_SEND_ENABLED=true` + conferma esplicita e conserva
    consenso, disiscrizione, idempotenza e tracking. **Rollback**: revert dell'intera PR; nessuna migrazione o dato reale è coinvolto.
    **Procedura temporanea fino al deploy esplicito**: la mitigazione corretta
    è merge e deploy della PR #685 prima del prossimo giovedì. Fino al deploy,
    non avviare alcun invio manuale reale: è consentito esclusivamente
    `newsletter:send --dry-run` per la revisione della bozza. Se il deploy non
    fosse possibile prima della prossima esecuzione, un'eventuale pausa dello
    scheduler richiede una decisione esplicita dell'owner, l'inventario dei job
    impattati e un piano di riattivazione; `schedule:run` non deve essere
    sospeso automaticamente perché esegue anche altri job.


15. **Ripresa CI — evidenza osservata il 22 ottobre 2026 (PR #685)**:
    GitHub Actions non è più nel precedente stato di fallimento pre-step a
    0 ms: sul commit `fb7871bc8bc3a400bd0819c8ef8df099c6488bb5` sono
    completati con esito **success** `Deploy Safety` (run 1293),
    `Content Clusters MariaDB` (run 1417) e `Backup Restore` (run
    1332). `Browser Tests` (run 1797) e `Tests` (run 2436) erano ancora
    **in corso** al momento della rilevazione. Stato corretto:
    **ripristino CI in osservazione, non ancora certificato**. Non sono
    soddisfatte né la suite completa osservata né le due run verdi richieste
    prima di un merge funzionale o di un deploy. Prossimo controllo: attendere
    gli esiti e i log di queste due run, quindi registrare una prima run
    completa; la PR #685 resta draft.

Nessun elemento di questa lista è dichiarato superato senza un esito osservabile.

## Aggiornamento post rilascio 22 ottobre 2026

Questa sezione aggiorna e prevale sulle note precedenti che descrivono le PR #685 e #686 come non mergiate o non deployate.

- **PR #685 newsletter**: mergiata su `main` nel commit `477c7d3920a00d800faae2c295526be02d8a7061`. Deploy completato in produzione insieme al rilascio finale. Verifica post deploy: `newsletter:send` non è più nello scheduler; resta soltanto `newsletter:reconfirmation-process`. `newsletter.weekly_send.enabled` restituisce `false`, quindi l'invio reale resta fail-closed. L'ultimo aggiornamento di `storage/logs/newsletter.log` è delle 09:00 del 22 ottobre, precedente al deploy; nessuna nuova accodatura è stata osservata dopo il rilascio.
- **PR #686 Percorsi pubblici**: mergiata con squash nel commit `b7fbbf491ca7532964ebbb4ebe70cc5d11b7a3f8`, ora `main` e produzione. Verifica locale: `ContentClusterPublicTest` 7 test superati, 79 assertion; Pint e `git diff --check` puliti. Verifica pubblica post deploy: `/percorsi/spazio` mostra 8 articoli pubblicati e `/percorsi/scienza-della-vita-quotidiana` ne mostra 4; gli articoli scheduled non sono esposti.
- **Produzione**: release verificata al commit `b7fbbf49`; cache applicativa svuotata durante il deploy. Gli asset locali non tracciati sono rimasti invariati.
- **CI**: stato ancora non certificato come completamente ripristinato. Le precedenti evidenze di job verdi parziali non sostituiscono due run complete verdi su `main`.
- **PR #684 Fonti**: resta draft e non mergeabile; richiede rebase su `main`, riesecuzione dei test mirati e Pint prima della decisione di merge.
- **Prossima milestone**: novembre 2026, baseline misurabile. Servono export Search Console per pagina e dispositivo, CWV lab, audit WCAG, audit media/link e screenshot desktop/mobile. I controlli SEO e di linking già eseguiti sono evidenze parziali, non sostituiscono la baseline formale.
- **Allineamento terminologico**: la roadmap usa anche il termine "categorie" per iniziative oggi modellate come Content Cluster. Prima di pianificare nuove superfici pubbliche, distinguere esplicitamente Category e ContentCluster nel tracking e nei gate di readiness.

## Aggiornamento release e CI 23 ottobre 2026

Questa sezione prevale sulle note precedenti che descrivono CI, PR #684 o PR #688 come non verificate, draft o non deployate.

- **Produzione**: release attiva verificata sul server al commit `f142fbb4b3fdd07e7093ae799f911c71992cdff9`; working tree tracciato pulito.
- **PR #684 Fonti**: mergiata e deployata nel commit `f142fbb4`. Verifica in produzione su articolo #36: livello `ready`, `sources_present=pass`, `duplicate_sources_heading=pass`.
- **PR #688 GitHub sync**: mergiata e deployata nel commit `586a5867`. Configurazione verificata: token fine-grained presente, `services.github.checks_enabled=false`; sync manuale su 37 task senza nuove righe di errore, 401, 403 o chiamate Checks API.
- **PR #685 newsletter**: resta attiva in produzione. `newsletter:send` è assente dallo scheduler; `newsletter.weekly_send.enabled=false`; rimane solo `newsletter:reconfirmation-process`.
- **PR #686 Percorsi**: resta attiva in produzione; i Percorsi pubblici mantengono l’esclusione dei contenuti scheduled.
- **CI**: ripristino osservato e certificato sulle PR #684 e #688: test PHP, Browser Tests, compatibilità MariaDB, Backup Restore, Deploy Safety, Content Clusters e controlli Windows sono risultati verdi. La precedente nota di blocco CI non descrive più lo stato corrente.
- **Prossima milestone**: novembre 2026, baseline misurabile: export Search Console per pagina e dispositivo, CWV lab, audit WCAG, audit media/link e screenshot desktop/mobile. Nessuna nuova superficie pubblica prima della baseline.
