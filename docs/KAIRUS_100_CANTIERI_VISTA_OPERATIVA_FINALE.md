# Programma "100 cantieri Kairus" — vista operativa finale, runbook, roadmap successiva

Cantiere 100 (ultimo del programma, dipendenza dichiarata: "tutti" —
vedi `docs/KAIRUS_100_CANTIERI_TRACKING.md` riga 100). Questo documento
non introduce alcuna funzionalità nuova: è la sintesi operativa di cosa il
programma ha costruito, come operarlo il giorno dopo la chiusura del
programma, e cosa resta aperto — stesso principio già seguito dal
Cantiere 45 ("consolida ciò che esiste già, non duplica").

Stato finale del programma, chiuso da questo stesso documento: 86
cantieri `merged` (compreso questo, il Cantiere 100), 10
`covered-by-existing` (funzionalità richiesta già coperta da codice di un
cantiere precedente, verificato per ispezione diretta), 4 `blocked` (79,
80, 81, 83 — mancanza di contenuto editoriale reale, non di codice), 0
`pending`. Fonte di verità riga per riga: `docs/KAIRUS_100_CANTIERI_TRACKING.md`.

## 1. Vista operativa per area

Ogni area elenca dove si opera (route admin con nome Laravel, o comando
Artisan) — non ripete il "perché", già nella riga di tracking
corrispondente e nei documenti citati.

### A. Pagine categoria pubbliche (Cantieri 1-14)

Flusso UX di categoria (più letti, "continua a esplorare", chip
Argomenti, CTA newsletter contestuale), isolamento delle categorie non
pubbliche, e verifica automatica prima dell'attivazione:
`admin.categories` per il pannello, comando
`category:publication-readiness` per la fotografia di sola lettura delle
categorie non ancora pubbliche a rischio di apertura incompleta
(sostituisce l'uso operativo della checklist manuale del Cantiere 12).

### B. Affidabilità del rilascio (Cantieri 15-20, 71-75, 98)

Punto di ingresso unico: `deploy:readiness-report`, che aggrega tutte le
verifiche `deploy:verify-*` più `deploy:asset-drift` e, dal Cantiere 98,
`deploy:migration-plan` (anteprima di sola lettura dell'SQL delle
migrazioni in sospeso). Runbook operativi dedicati già esistenti,
richiamati qui e non duplicati: `docs/CPANEL_FRONT_CONTROLLER_RUNBOOK.md`
(Cantiere 15), `docs/ROLLBACK_RUNBOOK.md` (Cantiere 75),
`docs/BACKUP_V2_OPERATIONS.md` (Cantieri 19, 71-74), `docs/DEPLOYMENT.md`
(procedura di rilascio generale). Vista in admin: `admin.release-registry`
(cronologia release).

### C. Salute pubblica e audit tecnico del sito (Cantieri 21-37)

Cruscotto unico: `admin.public-health` (Dashboard "Salute pubblica",
Cantiere 30) — aggrega sei audit tecnici reali (canonical/SEO/OG,
redirect/canonical, 404, link interni rotti, media mancanti/alt/peso,
WCAG interno) con severità e presa in carico (Cantiere 31). Confronto
"vs mese scorso" per dominio (Cantiere 35): letto in sola lettura da
`PublicHealthBaselineService` dentro `admin.public-health` stesso, ma
la REGISTRAZIONE della baseline mensile non avviene mai lì — è compito
esclusivo del comando schedulato `public-health:record-monthly-baseline`
(`routes/console.php`); su un ambiente nuovo o dopo un'esecuzione
schedulata mancata, il trend resta vuoto finché quel comando non gira.
I link
ESTERNI vengono solo contati qui (`checkExternal: false`), MAI
verificati con una richiesta HTTP reale — per la reachability effettiva
serve `content:link-reachability-audit --check-external` da riga di
comando (lento, dipende da siti di terzi, mai automatico). Dominio
distinto dalla salute EDITORIALE dei contenuti
(`EditorialOperationsDashboardService`), mai mescolato qui. Report
carenze editoriali, heading Fonti duplicati incluso
(`duplicate_sources_heading`): `admin.editorial-quality`
(`EditorialQualityChecker`, Cantiere 32/36).
Pubblicazioni programmate nei prossimi 30 giorni:
`admin.scheduled-publications-report` (Cantiere 37). Certificazione
articoli in evidenza homepage (Cantiere 36, CLI-only, sola lettura):
`articles:featured-certification-audit` — la checklist UI esiste solo
dentro il form di modifica di un articolo già marcato "in evidenza", non
in `admin.public-health` né `admin.editorial-quality`; questo comando
fotografa tutti gli articoli in evidenza in un colpo solo.

### D. Trust Layer pilot "Cosa sappiamo davvero" (Cantieri 38-45)

Interamente dietro `auth`+`editor`, MAI una route pubblica (invariante
verificata strutturalmente da `TrustEditorialProtocolDriftTest`). Punto
di ingresso: `admin.trust-knowledge.index` (elenco voci). Passo 5
(readiness, sola lettura): `admin.trust-knowledge.gate-readiness`. Passo
6 (l'UNICO punto che scrive owner/approvazione/GO-NO-GO, audit trail
append-only): `admin.trust-knowledge.decision`. Protocollo editoriale
completo passo-per-passo: `docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md`. Il
NO-GO B-45 resta in vigore per default su un database fresco — nessuna
condizione si soddisfa da sola.

### E. Pacchetti editoriali non pubblici / hub categorie (Cantieri 46-55)

Comando generico (riusato identico per "Mente e comportamento" e
"Scienza e metodo", da cui gli status `covered-by-existing` delle righe
51-52): `content-clusters:provision-non-public-package` per creare un
pacchetto vuoto non pubblico pronto per contenuto futuro,
`content-clusters:publication-readiness` per fotografare i Percorsi non
ancora pubblici a rischio di apertura incompleta. Vista Command Center:
`admin.content-clusters.index` (Cantiere 54); vista categorie dedicata:
`admin.categories.command-center`. Report CTR/navigazione hub categoria
(Cantiere 53), pagina admin dedicata separata dalle due precedenti:
`admin.category-hub-ctr-benchmark`.

### F. Speciale Turing (Cantieri 56-70)

Prototipo e contenuti restano non pubblici finché
`config('turing.chapters_public')` non passa a `true` (default `false`,
verificato strutturalmente — da cui `covered-by-existing` sulle righe 57,
60, 62 dove la protezione richiesta esisteva già). Pannello admin:
`admin.turing`; report completezza: `admin.turing.completeness-report`;
checklist beta interna: `admin.turing.internal-beta-readiness`. Piano di
rilascio (preflight + rollback, Cantiere 70):
`docs/06_Turing_Release/Piano_Rilascio_Preflight_Rollback_v1.0.md` —
`docs/TURING_EDITORIAL_ASSETS.md` è solo la tabella di provenienza degli
asset, non il piano di rilascio.

### G. Percorsi editoriali (Cantieri 76-83)

82 e 84-90 mergeati (suggerimenti link interni con conferma umana —
Cantiere 82, nessuna pagina admin dedicata: l'UI vive dentro il form di
modifica articolo, `admin.articles.edit`, che invoca gli endpoint
`admin.articles.link-suggestions.analyze`,
`admin.articles.link-suggestions.insert` e
`admin.articles.link-suggestions.ignore` per analizzare/inserire/ignorare
un suggerimento; radar fonti (Cantiere 84;
CLI-only per design, `content-sources:radar` — deliberatamente escluso
da `admin.editorial-operations`, nessuna pagina admin di drill-down),
bozze comunicazione — Cantiere 85, la superficie scrivibile reale è
`admin.content-distribution-drafts.index` (creazione/modifica/transizione/
eliminazione di bozze newsletter/social); `admin.editorial-operations` si
limita a linkarla, mai a scriverci; vista editoriale unica, transizioni
con audit trail, inbox interna). **79-81, 83 restano `blocked`**: readiness audit
(`content-clusters:publication-readiness`, `docs/PERCORSI_METODO_SCIENTIFICO_READINESS.md`)
ha dato verdetto NEEDS CONTENT — nessun `ContentCluster` per "Metodo
scientifico" esiste nemmeno in bozza. Il blocco è editoriale, non
tecnico: il meccanismo di readiness/gate è lo stesso già provato per
"Fisica fondamentale" (`docs/PERCORSI_FISICA_FONDAMENTALE_READINESS.md`).

### H. Ciclo editoriale interno (Cantieri 76-90)

Audit stagionale articoli evergreen (Cantiere 76, CLI-only, sola
lettura): `article:evergreen-seasonal-audit` — report completo per fasce
di età, diverso dalla coda sottostante perché quest'ultima esclude i
candidati già risolti o scartati. Coda manutenzione editoriale con
owner/priorità/stato/note: `admin.editorial-maintenance-queue`
(Cantiere 77). Riordino manuale
della coda priorità (solo su/giù, non editing dei campi):
`admin.editorial-priority-queue`. Inbox interna issue
editoriali/tecniche: `admin.internal-issue-reports.index`. Vista
editoriale unica del ciclo contenuto (Cantiere 86, sola lettura):
`admin.editorial-operations`. Le transizioni di stato (Cantiere 87) si
SCRIVONO altrove — `EditorialMaintenanceQueueController::update()` su
`admin.editorial-maintenance-queue`, già citata sopra — e il relativo
audit trail (`ActivityLog`) si legge su `admin.activity`; il cruscotto
Operazioni editoriali resta un riepilogo, mai il punto di scrittura.
Pannello Revisione
(`admin.review`, approva/rifiuta) resta la sola approvazione/rifiuto di
un articolo, non il ciclo editoriale completo. Rilevatore concetti
sbilanciati (`ContentGraphOperationalSummaryService`) e punteggio
interno spiegabile (`CatalogHealthScoreService`): entrambi integrati
nello stesso cruscotto `admin.editorial-operations` già citato sopra,
non nella Dashboard Salute pubblica (area C, dominio tecnico distinto).

### I. Contratti dati e integrità referenziale (Cantieri 91-92)

Nessuna route admin dedicata: garanzie a livello di modello/migration
(vincoli FK, cancellazione sicura), verificate da suite di test
strutturali (`tests/Unit`/`tests/Feature` sui modelli coinvolti), non da
un pannello operativo.

### J. Esperienza lettore locale (Cantieri 93-95)

Salvataggi locali (`localStorage`, nessun account), ripresa di lettura,
modalità studio — interamente lato client, nessuna superficie admin:
verificabili solo manualmente nel browser o via
`tests/browser/*.spec.js` (Playwright, non eseguibile in questo sandbox,
limite già documentato riga per riga).

### K. Media (Cantieri 96-97)

Deduplicazione (hash, mai cancellazione automatica):
`media:duplicate-audit --json`. Licenze/crediti/attribuzione inline nel
corpo articolo: `ArticleBodyImageService` (Cantiere 97), nessun comando
dedicato. Varianti responsive: generate da `ResponsiveImageVariantService`
al caricamento in Libreria media (`admin.media`) o nel form
articolo/categoria/profilo — non lo stesso servizio delle
licenze/crediti; questo copre SOLO i nuovi upload. Per i media già
esistenti prima dell'introduzione delle varianti responsive, il
backfill non è automatico: `media:generate-responsive` (sola analisi
per default, `--execute` per scrivere davvero le varianti) — vedi
`docs/RESPONSIVE_IMAGE_BACKFILL.md` per la procedura completa.
Fallback runtime (`onerror`): implementato nei
componenti Blade condivisi (`responsive-image.blade.php` e affini),
verificabile solo visivamente o via `tests/browser/*.spec.js`
(Playwright, stesso limite non eseguibile in questo sandbox già
documentato altrove in questo documento) — nessun pannello admin lo
verifica.

### L. Feature flag interne (Cantiere 99)

`admin.feature-flags.index` — creazione, toggle, **rollback** (ripristina
lo stato PRIMA dell'ultimo cambiamento, non di tutti i cambiamenti) e
audit trail append-only (`FeatureFlagActivityLog`) — ma solo per tutta
la vita del flag: `destroy()` elimina il flag con FK
`cascadeOnDelete()` su `feature_flag_activity_logs`, quindi cancellare
un flag cancella anche l'intera sua cronologia, a differenza dell'audit
trail Trust (Cantiere 44, area D) che sopravvive deliberatamente
all'eliminazione della voce collegata. `FeatureFlag::enabled('chiave')`
è il punto d'ingresso per il codice applicativo che deve leggere un flag.

### M. Programmi correlati ma esterni ai "100 cantieri Kairus"

Il programma "Kairus Organic Discovery" (baseline Search Console,
opportunità di ricerca, cannibalizzazione, autorevolezza tematica,
report operativo) è un programma sorella con la propria tracking doc
(`docs/KAIRUS_ORGANIC_DISCOVERY_TRACKING.md`) — citato qui solo perché
condivide l'area Analisi del pannello admin
(`admin.search-opportunities`, `admin.editorial-opportunity-decisions`,
`admin.organic-discovery-operational-report`,
`admin.search-console-baseline-report`,
`admin.topical-authority` per l'autorevolezza tematica — pagina
dedicata, non compresa nel report operativo che precede il Cantiere 8),
non perché faccia parte di questo programma.

## 2. Runbook operativo di primo livello

Procedure minime per chi opera il sito il giorno dopo la chiusura di
questo programma. Ogni voce rimanda al runbook completo dove esiste già
— questo documento non li duplica.

1. **Prima di ogni rilascio**: `php artisan deploy:readiness-report` —
   il testo del report è solo l'etichetta del check più l'output grezzo
   del comando figlio, mai un link a un runbook aggiunto dal report
   stesso. Alcuni comandi figli citano già un documento nel proprio
   output in caso di fallimento (front controller →
   `docs/CPANEL_FRONT_CONTROLLER_RUNBOOK.md`; backup →
   `docs/DEPLOYMENT.md`/`docs/BACKUP_V2_OPERATIONS.md`); altri (storage
   persistente, comandi schedulati, drift degli asset, anteprima
   migrazioni) non ne citano alcuno — per quei fallimenti il solo output
   grezzo è la fonte di verità, senza un runbook dedicato a cui
   rimandare.
2. **Rollback di un rilascio**: `docs/ROLLBACK_RUNBOOK.md` (migration,
   media, cache, front controller — Cantiere 75).
3. **Un comportamento nuovo si rivela rischioso in produzione**: se è
   dietro un feature flag (`admin.feature-flags.index`), disattivarlo o
   eseguire `rollback` prima di qualunque altra azione — più veloce di un
   rollback di rilascio e non richiede un nuovo deploy.
4. **Sospetto di backup mancante o corrotto**: `php artisan deploy:verify-database-backup`
   (sola lettura), poi `docs/BACKUP_V2_OPERATIONS.md` — ma senza
   aspettarsi una procedura di restore pronta all'uso: il job CI
   "MariaDB 11.4 real dump restore" (Cantiere 73) prova solo che un
   restore reale riesce contro una fixture deterministica non
   produttiva, mai contro il backup sospetto reale, e RESTORE_RUNBOOK
   resta esplicitamente `UNKNOWN / TO CONFIRM` nello stesso documento —
   nessun comando `artisan backup:restore*` esiste, per una decisione
   deliberata (un restore reale richiederebbe guardrail espliciti mai
   ancora approvati). Un sospetto di backup corrotto in produzione resta
   quindi un'escalation umana con un runbook di restore ancora da
   scrivere, non un comando da eseguire.
5. **Attivare una categoria o un Percorso**: eseguire
   `category:publication-readiness` o `content-clusters:publication-readiness`
   PRIMA di attivare — un verdetto NEEDS CONTENT è un blocco editoriale,
   mai da bypassare tecnicamente (righe 79-81, 83 di questo stesso
   programma ne sono la prova diretta).
6. **Decisione GO/NO-GO sul pilot Trust**: solo tramite
   `admin.trust-knowledge.decision` (mai un aggiornamento diretto in
   database) — NO-GO non richiede precondizioni, GO viene rifiutato lato
   server se `TrustPilotGateReadinessService::allConditionsMet()` è falso,
   qualunque cosa mostri il form.
7. **Un job CI fallisce in pochi secondi con log 404**: sintomo già
   osservato ripetutamente durante questo programma (Cantieri 89-99) —
   interruzione infrastrutturale a livello di repository, non del
   codice. Verificare `mcp__github__get_job_logs` (o equivalente) prima
   di assumere una regressione reale; procedere con la verifica locale
   (Pint + suite pertinenti + revert-verification) come fonte di verità.

## 3. Roadmap successiva

### 3.1 Bloccati da contenuto editoriale, non da codice

- **79** (Bozza Percorso "Metodo scientifico"), **80** (Gate
  attivazione), **81** (Continuità contestuale
  articolo-concetto-Percorso), **83** (Audit accessibilità/UX) restano
  `blocked`. Sblocco: un editore deve produrre contenuto reale per
  "Metodo scientifico" (`docs/PERCORSI_METODO_SCIENTIFICO_READINESS.md`);
  81 e 83 dipendono a cascata da 79/80 e non hanno readiness propria.
  Nessuna azione tecnica pendente.

### 3.2 Deliberatamente fuori scope, con una propria scoping decision futura

- **Route pubblica reale per il pilot Trust "Cosa sappiamo davvero"**:
  il Cantiere 44 ha costruito la REGISTRAZIONE della decisione GO/NO-GO,
  mai la pubblicazione. Una route pubblica condizionata a una decisione
  GO già registrata resta un cantiere futuro distinto — richiede la
  stessa escalation esplicita già usata per i Cantieri 38, 40, 42 e 44
  prima di toccare codice gate-adiacente.
- **Attivazione pubblica di "Mente e comportamento"/"Scienza e
  metodo"/Turing**: tre situazioni diverse, non la stessa. Per "Mente e
  comportamento"/"Scienza e metodo" il meccanismo di provisioning esiste
  già generico e testato (`content-clusters:provision-non-public-package`)
  ma NON crea nulla di default — resta un dry-run finché un editore non
  lo esegue esplicitamente con `--apply`; se nessuno l'ha ancora fatto,
  il pacchetto semplicemente non esiste ancora. Turing invece esiste già
  DAVVERO (`TuringSeeder`, `is_active=true`) — il suo contenuto è
  comunque non pubblico tramite un meccanismo diverso e separato,
  `config('turing.chapters_public')` (default `false`, area F). In
  nessuno dei tre casi l'attivazione pubblica è un cantiere tecnico da
  costruire: resta una decisione editoriale, con readiness verificabile
  a comando dove il pacchetto esiste già.

### 3.3 Suggerimenti per iniziative successive (non impegnativi, non scoping decision)

- Il programma sorella "Kairus Organic Discovery" (area M) ha una
  propria tracking doc indipendente e può proseguire senza dipendere da
  questo programma.
- I 10 cantieri `covered-by-existing` (righe 4, 5, 7, 8, 32, 51, 52, 57,
  60, 62) sono la prova che buona parte dell'infrastruttura costruita in
  questo programma è già generica/riusabile — un'ispezione diretta prima
  di ogni nuovo cantiere resta la pratica raccomandata, come da regola
  permanente del programma (vedi intestazione di
  `docs/KAIRUS_100_CANTIERI_TRACKING.md`).
- Nessun debito tecnico noto è stato lasciato deliberatamente aperto da
  nessuno dei cantieri `merged`: ogni finding di review reale (Codex) è
  stato verificato contro il codice reale e corretto prima del merge, con
  revert-verification dedicata dove sincronamente esercitabile — i pochi
  limiti non testabili (vera concorrenza multi-richiesta, test browser
  Playwright non eseguibili in questo sandbox) sono documentati
  esplicitamente riga per riga in `docs/KAIRUS_100_CANTIERI_TRACKING.md`,
  mai aggirati con un test fittizio.

## 4. Come questo documento resta vero nel tempo

Le affermazioni verificabili di questo documento (nomi di route, nomi di
comandi Artisan) sono coperte da
`tests/Feature/Kairus100CantieriVistaOperativaDriftTest.php` — se una
route o un comando citati qui vengono rinominati o rimossi, quel test
fallisce, segnalando che questo documento va aggiornato insieme al
codice (stesso principio già stabilito dal Cantiere 45 per il protocollo
editoriale Trust).
