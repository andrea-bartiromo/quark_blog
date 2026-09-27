# Roadmap v19 — Milestone P0: diagnosi ripristino capacità di verifica (701–720)

Stato: audit strettamente read-only, fotografia del 27 settembre 2026, 14:26 UTC.
Base analizzata: `main` `e469a5de578c08eeb74ac5ff85cecd7ca42e49ec` (2026-09-25T14:51:04+02:00).
Nessun workflow, deploy, migrazione, media, dato editoriale reale o configurazione di
produzione è stato modificato. Nessuna PR è stata aperta per questo blocco: è
esclusivamente documentazione read-only, ammessa in consolidamento diretto su `main`
dopo revisione integrale del diff.

Questo blocco **estende** l'audit già registrato in
`docs/operations/ROADMAP_V19_MILESTONE_D_BASELINE_501_520.md` (prompt 501) e nel
blocco infrastrutturale in testa a `docs/KAIRUS_ROADMAP_V19_TRACKING.md` — non lo
ripete. Dove i fatti coincidono (workflow mappati, action a tag mobile, assenza di
`secrets.*`), il documento rimanda a quella fonte invece di riscriverla; qui vengono
riportate solo evidenze nuove o più precise raccolte in questa sessione.

## 701 — Diagnosi read-only dell'indisponibilità GitHub Actions

Evidenza raccolta oggi (API GitHub, sola lettura, nessuna azione su quota/segreti):

- 10 workflow attivi (`state: active`), nessuno disabilitato.
- Ultimi run osservati (push su `main`, commit `e469a5d..e489b09`): tutti
  `status: completed`, `conclusion: failure`, con `run_duration_ms` fra 3 e 39
  secondi ma **billable time `0 ms` su tutti i job**, sia `UBUNTU` sia `WINDOWS`
  (verificato via `get_workflow_run_usage` sul run 36137338848, job "MariaDB 11.4
  production compatibility": `run_duration_ms: 39000`, `duration_ms: 0`).
- Il check-run corrispondente (job id 108078464537) restituisce `output.title`,
  `output.summary` e `output.text` tutti vuoti — nessuna annotazione, nessun log di
  step. Il recupero log via API fallisce con `HTTP 404` (non `BlobNotFound` come nel
  precedente audit del 22/09, ma stesso effetto: nessun contenuto disponibile).
- **Causa più probabile**: i job non vengono mai dispatchati a un runner (0 ms
  fatturati = nessun compute consumato), non un fallimento di codice o di test. Il
  pattern è coerente con un blocco di quota/spesa Actions a livello di
  account/organizzazione, non con un problema nei workflow stessi.
- Questo pattern è confermato continuo dal 22/09 (audit prompt 501) al 27/09 (oggi):
  almeno 5 giorni, su ogni singolo workflow, senza eccezioni osservate.
- Nessuna modifica a workflow, billing, segreti o impostazioni è stata effettuata.

## 702 — Mappa dei workflow

| Workflow | Trigger | Runner | Servizi | Verificabile staticamente | Richiede run reale |
|---|---|---|---|---|---|
| `tests.yml` | `push:main`, `pull_request` | ubuntu, ubuntu, windows (3 job) | MariaDB (1 job), SQLite (2 job) | Struttura step, comandi, permessi | Esito reale dei test |
| `deploy-safety.yml` | `workflow_dispatch`, `pull_request`, `push:main,fix/deployment-mariadb-safety` | ubuntu | MariaDB effimero | `deploy.sh` invocato solo su checkout locale del runner | Esecuzione reale di `deploy.sh` |
| `backup-restore.yml` | `workflow_dispatch`, `pull_request`, `push:main,feat/mariadb-backup-v2-core` | ubuntu | — | Comandi migrate/seed | Esito restore |
| `browser-tests.yml` | `push:main,test/frontend-playwright-harness`, `pull_request` | ubuntu | Node/npm, Playwright | Script npm, retention artifact (7gg) | Rendering reale Chromium |
| `communication-delivery-mariadb.yml` | `push:main`, `pull_request` (path-filtered) | ubuntu | MariaDB effimero | Path filter, migrazioni | Esito test comunicazioni |
| `content-clusters-mariadb.yml` | `push:main`, `pull_request` (path-filtered) | ubuntu | MariaDB effimero | Path filter, migrazioni + rollback | Esito test cluster |
| `issues.yml` | `issues: [labeled]` | reusable (`laravel/.github@main`) | — | Nessuna dipendenza esterna propria | N/A (automazione GitHub) |
| `pull-requests.yml` | `pull_request_target: [opened]` | reusable (`laravel/.github@main`) | — | `permissions: pull-requests: write` solo | N/A |
| `update-changelog.yml` | `release: [released]` | reusable (`laravel/.github@main`) | — | Nessuna dipendenza propria | N/A |

Dipendenze esterne non dichiarate individuate: nessuna chiamata di rete verso host
esterni nei job applicativi (verificato al prompt 706); i tre workflow "reusable"
dipendono dal repository `laravel/.github` a `@main` (ref mobile, non SHA).

## 703 — Confronto con i contratti di sicurezza già definiti

Discrepanze concrete individuate (nessuna nuova rispetto a prompt 501, confermate
ancora presenti):

- **Trigger eccessivo**: `pull_request_target` in `pull-requests.yml` (reusable
  Laravel). Rischio strutturalmente più alto di `pull_request` perché espone
  eventuali segreti del repository base a un evento originato da una fork; qui il
  workflow è quello upstream di Laravel (non un file proprio del progetto) e i
  permessi dichiarati sono `pull-requests: write` soltanto — nessun `contents`,
  nessun secret referenziato nel file locale.
- **Action a tag mobile**: confermate ancora `actions/checkout@v4`,
  `shivammathur/setup-php@v2`, `actions/setup-node@v4`, `actions/upload-artifact@v4`
  in tutti i workflow propri; i tre workflow reusable puntano `@main` (branch, non
  tag né SHA) — dettaglio completo al prompt 705.
- **Servizi non dichiarati**: nessuno trovato: MariaDB è sempre dichiarato come
  `services:` nel job che lo usa.
- **Comandi distruttivi**: `migrate:fresh --force`, `migrate:rollback --force`,
  `migrate --force` sono presenti ma sempre contro un database di servizio effimero
  con nome dedicato (`kairus_deploy_test` o equivalenti), mai contro credenziali di
  produzione (nessun riferimento a `secrets.*` in nessun workflow, verificato con
  grep esaustivo su tutti i file).
- **Artifact assenti**: `browser-tests.yml` carica artifact con
  `retention-days: 7`; nessun altro workflow produce artifact.

## 704 — Percorso teorico: un evento pull_request può raggiungere produzione?

Analisi statica, non una prova di sicurezza:

- Nessun workflow innescato da `pull_request` referenzia `secrets.*` (grep
  esaustivo, zero occorrenze in tutti i `.github/workflows/*.yml`).
- Nessun host esterno è contattato: l'unica occorrenza di un dominio reale
  (`APP_URL=https://kairus.it` in `deploy-safety.yml`) è un valore scritto in un
  `.env` costruito nel runner per dare forma "production-shaped" alla verifica
  locale di `deploy.sh` — non una richiesta di rete verso quell'host.
  `deploy.sh` viene invocato dentro il job stesso, contro il checkout del runner e
  contro il servizio MariaDB effimero del job, mai contro un host remoto.
- L'unico trigger `pull_request_target` (`pull-requests.yml`) è un workflow
  reusable upstream con permessi `pull-requests: write` soltanto: non esegue codice
  applicativo del repository, non tocca `contents`.
- **Conclusione (teorica, non verificata operativamente)**: sulla base della sola
  lettura dei file di workflow, un evento pull_request non ha un percorso
  osservabile verso produzione in questo repository. Questa non è una garanzia di
  sicurezza operativa: nessuna run è stata osservata eseguirsi realmente durante
  l'interruzione, quindi il comportamento effettivo degli step non è confermato.

## 705 — Action referenziate tramite tag mobili

| File | Riga (indicativa) | Action | Tag mobile | Rischio | Proposta futura |
|---|---|---|---|---|---|
| tutti i workflow propri | varie | `actions/checkout` | `@v4` | Basso-medio: major tag, GitHub-owned | Pin a SHA immutabile |
| `tests.yml`, `deploy-safety.yml`, `backup-restore.yml`, `communication-delivery-mariadb.yml`, `content-clusters-mariadb.yml` | varie | `shivammathur/setup-php` | `@v2` | Medio: terza parte, ampia superficie (compone PHP/estensioni) | Pin a SHA immutabile |
| `browser-tests.yml` | ~L?? | `actions/setup-node` | `@v4` | Basso: GitHub-owned | Pin a SHA immutabile |
| `browser-tests.yml` | ~L?? | `actions/upload-artifact` | `@v4` | Basso: GitHub-owned | Pin a SHA immutabile |
| `issues.yml` | 3 | `laravel/.github/.github/workflows/issues.yml` | `@main` | Medio: ref di branch, non tag né SHA — il contenuto può cambiare senza preavviso | Pin a SHA o almeno a un tag di release |
| `pull-requests.yml` | 3 | `laravel/.github/.github/workflows/pull-requests.yml` | `@main` | Medio, stesso motivo | Come sopra |
| `update-changelog.yml` | 3 | `laravel/.github/.github/workflows/update-changelog.yml` | `@main` | Medio, stesso motivo | Come sopra |

Nessuna action risulta già referenziata a SHA immutabile. Nessuna modifica
applicata: il repinning è una modifica di workflow, fuori perimetro per questo
ciclo finché la CI non è nuovamente verificabile (vincolo non negoziabile).

## 706 — Permessi minimi, token ed environment

- `tests.yml`, `deploy-safety.yml`, `backup-restore.yml`,
  `communication-delivery-mariadb.yml`, `content-clusters-mariadb.yml`,
  `browser-tests.yml`: tutti dichiarano `permissions: contents: read` a livello di
  workflow — nessun permesso di scrittura richiesto.
- `issues.yml`: `permissions: issues: write` — coerente con l'automazione su issue
  etichettate.
- `pull-requests.yml`: `permissions: pull-requests: write` — coerente con il solo
  scopo di gestire la PR.
- `update-changelog.yml`: `permissions: {}` — nessun permesso, il più restrittivo
  possibile.
- Nessun `environment:` GitHub dichiarato in alcun workflow (nessun gate di
  approvazione ambientale configurato a livello repo, per quanto visibile).
- Nessun uso di `secrets.*` in alcun file, quindi nessun token o credenziale
  osservabile viene consumato da questi workflow. Questo esclude solo ciò che è
  visibile nel repository: eventuali segreti configurati lato organizzazione ma
  non referenziati non sono deducibili da qui, e non è stato tentato di dedurli.

## 707 — Sequenza minima di verifica locale (PHP 8.4 / SQLite)

Prerequisiti verificati in questa sessione (evidenza reale, non presunta):

- `php --version` → PHP 8.4.19 (cli), disponibile.
- `php -m` → `pdo_sqlite` e `sqlite3` presenti.
- `vendor/bin/pint` presente e vendor già installato (nessun `composer install`
  necessario in questo ambiente).

Sequenza minima (nessuna eseguita oltre a Pint in questo audit, per non anticipare
il piano a livelli del prompt 715):

```
./vendor/bin/pint --test         # stile, nessuna modifica
php artisan test --filter=<Area> # suite mirata per area toccata
php artisan test                 # suite completa, solo dopo i mirati
```

**Nessun prerequisito mancante per PHP/SQLite**: eseguibile subito. Eseguito oggi
solo `./vendor/bin/pint --test` come prova di prerequisito soddisfatto (esito al
prompt 709/716, non qui, per non anticipare la suite).

## 708 — Sequenza minima di verifica locale (MariaDB 11.4)

Prerequisiti verificati:

- `which mysql mariadb` → nessun binario client trovato.
- `which mysqld mariadbd` → nessun server trovato.
- `dpkg -l | grep -i maria` → solo `php8.4-mysql` (modulo PHP), nessun pacchetto
  server/client MariaDB.
- `which docker` → binario presente; `docker ps` → `failed to connect to the
  docker API … dial unix /var/run/docker.sock: connect: no such file or
  directory` — demone Docker non raggiungibile in questo ambiente.

**Prerequisito mancante, segnalato senza aggirarlo**: non è possibile in questo
sandbox avviare un servizio MariaDB 11.4 né via binario nativo né via container.
La verifica MariaDB richiede un ambiente con demone Docker attivo o un pacchetto
server MariaDB installato — nessuno dei due presente qui. Nessun database
persistente esiste da modificare, quindi il rischio è nullo, ma la verifica resta
non eseguibile da questa sessione.

## 709 — Inventario reale dei test per area

Conteggio file di test (grep su `tests/`, non esecuzione):

| Area | File con copertura riconducibile | Nota |
|---|---|---|
| Editoriale (Fonti, qualità, evergreen) | `EditorialQualityCheckerTest`, `ArticleManualSourcesDetectorTest`, e altri (10+ match su "fonti/duplicat") | Copertura presente, dettaglio al 710 |
| Visibilità draft/scheduled/published | 231 file con match su `scheduled|draft.*visib|published_at` | Ampia superficie, non tutta specifica alla domanda del 711 |
| SEO (sitemap/canonical/OG/JSON-LD/robots) | 83 file | Dettaglio al 712 |
| Categorie | Coperto nei 231 sopra (draft/scheduled si applica anche a categorie) | — |
| Media | `MediaWebpCleanupServiceTest`, `MediaWebpMigrationServiceTest`, `ConvertMediaToWebpCommandTest`, `ImageWebpConversionTest`, `CategoryProfileTuringMediaSyncTest`, `MediaPublicSyncTest`, `PublicMediaSyncServiceTest` (7 file, stessi del job "Windows media safety") | — |
| Release/deploy safety | `deploy-safety.yml` (8 test end-to-end contro `deploy.sh` reale) | Solo in CI, non eseguibile localmente senza MariaDB (708) |
| Backup | `backup-restore.yml` + test associati | Stesso limite MariaDB |

Nessuna copertura è stata inventata: dove il grep non ha trovato corrispondenze
dirette, questo documento lo segnala come lacuna, non come "presumibilmente
coperto".

## 710 — Test per Fonti annidate e assenza di duplicazione pannello automatico

**Già coperto**, nessun test nuovo necessario ora:
`tests/Unit/EditorialQuality/EditorialQualityCheckerTest.php` verifica
`duplicate_sources_heading` con almeno 8 asserzioni dirette, incluso un caso
esplicito di regressione già fissato ("DUPLICATE_SOURCES_HEADING_TAGS conteneva
solo h2-h4... esteso a h4 per sottosezioni annidate", commento nel test stesso) e
la costante `DUPLICATE_SOURCES_HEADING_LABELS` in
`app/Services/EditorialQuality/EditorialQualityChecker.php`. Nessuna PR draft
proposta per questo punto: la copertura esiste già.

## 711 — Matrice visibilità draft/scheduled/published

Matrice basata su lettura statica (nessuna query eseguita):

| Stato | Web pubblico | Sitemap | Ricerca | Comportamento atteso |
|---|---|---|---|---|
| `draft` | Non raggiungibile da query pubbliche standard | Escluso | Escluso | Come da contratto editoriale |
| `scheduled` (published_at futuro) | Non raggiungibile finché `published_at <= now()` | Escluso finché non pubblicato | Escluso finché non pubblicato | Richiede lo stesso confine temporale in tutti e tre i punti (rischio di divergenza trattato al 744) |
| `published` | Raggiungibile | Incluso | Incluso | — |

Questa matrice è teorica/di lettura codice per l'area categorie non ancora
verificata end-to-end con dati reali in questo blocco; l'esecuzione dei test
esistenti (231 file individuati al 709) non è stata ancora lanciata in questo
audit — è pianificata nei livelli P0 del prompt 715, non anticipata qui.

## 712 — Test/script per robots, sitemap, canonical, OG, JSON-LD

83 file di test individuati per grep. Non eseguiti in questo blocco (stesso motivo
del 711). Nessun controllo manuale ad-hoc eseguito qui: verrà eseguito nel Blocco 4
(prompt 761–780), che tratta la stessa area in modo dedicato — evitare di
anticipare per non produrre un secondo audit parziale della stessa superficie.

## 713 — Dove registrare l'esito della ripresa CI

Punto di registrazione proposto (nessun codice modificato): la tabella dei debiti
di verifica in testa a `docs/KAIRUS_ROADMAP_V19_TRACKING.md` (sezione "Controlli
non eseguiti — riesecuzione prioritaria P0"), aggiungendo una riga con: data/ora
UTC della prima run osservata con billable time > 0, workflow coinvolto, run id,
esito (successo/fallimento) e link. Nessun nuovo file: il registro esiste già ed è
il luogo corretto per non frammentare la fonte di verità.

## 714 — Precisione del runbook P0 post-ripristino CI

La nota in testa a `docs/KAIRUS_ROADMAP_V19_TRACKING.md` indica correttamente
"verifica obbligatoria al ripristino" ma non specifica l'ordine a livelli. Il
prompt 715 (sotto) colma questo passaggio con un piano a tre livelli esplicito;
questo stesso documento, una volta consolidato, ne è l'integrazione read-only.

## 715 — Piano di esecuzione P0 in tre livelli

| Livello | Cosa | Prerequisito | Evidenza di successo | Non dichiarabile prima di |
|---|---|---|---|---|
| 1. Test mirati | Suite per aree toccate dai commit accumulati durante l'interruzione (roadmap docs, eventuali PR draft) | CI con billable time > 0 su almeno un job, oppure esecuzione locale PHP/SQLite (già possibile, 707) | Job con step visibili e log scaricabili; oppure output locale reale | Qualunque dichiarazione di "test passati" senza log osservato |
| 2. Suite completa | `php artisan test` end-to-end (PHP/SQLite) + suite MariaDB in CI | Livello 1 verde; MariaDB richiede CI reale (708: non eseguibile localmente qui) | Run CI completa con conclusion success, o log locale completo per la parte SQLite | Merge di qualunque PR funzionale |
| 3. Seconda run verde | Ripetizione della suite completa su un commit successivo, senza intervento manuale sui risultati | Livello 2 verde una volta | Due run consecutive verdi, non una sola | Qualunque dichiarazione di "CI ripristinata in modo stabile" |

Nessun livello è stato eseguito in questo blocco oltre alla verifica dei
prerequisiti (707/708); l'esecuzione reale segue il ripristino della quota.

## 716 — Cache nei workflow

- Unico uso esplicito di cache: `browser-tests.yml`, `cache: npm` nello step
  `actions/setup-node@v4`. Rischio: cache npm potenzialmente stantia se il
  `package-lock.json` non è bloccato correttamente — non verificabile oltre la
  lettura statica in questo blocco.
- Nessun altro workflow usa `actions/cache` o cache impliciti equivalenti.
- Nessuna cache è stata svuotata o modificata.

## 717 — Retention artifact CI

Solo `browser-tests.yml` produce artifact, con `retention-days: 7` esplicito.
Nessun altro workflow produce artifact, quindi non c'è nulla da conservare più a
lungo per audit/debug in quei job. **Limite**: 7 giorni può essere insufficiente
per un audit che, come questo, arriva a distanza di giorni dall'evento — non è
stata proposta una modifica immediata (fuori scope: modifica di workflow).

## 718 — Browser headless / Chromium / test visuali

- `playwright.config.js` presente in radice; `package.json` referenzia Playwright.
- 19 file `tests/browser/*.spec.js` individuati.
- `browser-tests.yml` esegue questi test su `ubuntu-latest` con Node/npm,
  caricando artifact con retention 7 giorni.
- **Dopo il ripristino CI**: vanno eseguiti tramite lo stesso workflow
  (`browser-tests.yml`), non localmente — questo ambiente non ha Chromium/Node
  installati per una run Playwright completa e installarli ora sarebbe una
  modifica di ambiente non richiesta dal blocco corrente.

## 719 — Test media safety su Windows / filesystem case-insensitive

Il job "Windows media safety (PHP 8.4)" in `tests.yml` esegue esattamente 7 file:
`MediaWebpCleanupServiceTest`, `MediaWebpMigrationServiceTest`,
`ConvertMediaToWebpCommandTest`, `ImageWebpConversionTest`,
`CategoryProfileTuringMediaSyncTest`, `MediaPublicSyncTest`,
`PublicMediaSyncServiceTest` — tutti runner `windows-latest`. Il perimetro reale è
la pipeline WebP/upload/sync, non un test generico di case-insensitivity del
filesystem. Rischio possibile non ancora verificato (nessuna esecuzione osservata
durante l'interruzione): nomi file con maiuscole/minuscole diverse che collidono
su NTFS ma non su un filesystem Linux case-sensitive, se la logica di generazione
nomi non normalizza esplicitamente il case.

## 720 — Stato operativo consolidato

**CI bloccata esternamente.**

Motivazione: 0 ms di tempo fatturato su ogni job osservato dal 22/09 al 27/09 (5+
giorni continuativi), su tutti e 10 i workflow, senza eccezioni; check-run senza
alcun output (nessuno step ha mai iniziato l'esecuzione); nessuna modifica ai
workflow in questa finestra ha alterato il comportamento. Il pattern è quello di
un blocco di dispatch a livello di account/organizzazione (quota o spesa Actions),
non di un problema nei file di workflow o nel codice applicativo.

Nessun codice funzionale viene aperto finché questo stato non cambia. Il debito è
registrato al prompt 713; la riesecuzione segue il piano a tre livelli del 715.
