# Roadmap v19 — Milestone D: verifiche P0 e baseline visuale (501–520)

Stato: audit e pianificazione strettamente read-only, fotografia del 24 settembre 2026.
Base analizzata: `main` `aea2fee43b881af6c9f4ab9a940391bdeb58010e`.
Nessun workflow, deploy, migrazione, media, dato editoriale reale o configurazione di
produzione è stato modificato. **Test/CI non eseguiti per indisponibilità quota GitHub
Actions; verifica obbligatoria al ripristino.** Nessun controllo è dichiarato passato.

## Evidenze e limiti

- La produzione non è certificabile dal repository: l'ultima SHA storicamente riportata
  è `ba00137b`; la SHA realmente servita richiede un probe read-only sul server o un
  release registry accessibile.
- Non risultano pull request aperte al momento dell'audit.
- I workflow controllati sono `.github/workflows/{tests,deploy-safety,backup-restore,
  browser-tests,communication-delivery-mariadb,content-clusters-mariadb,issues,
  pull-requests,update-changelog}.yml`.
- I job di test usano SQLite/MariaDB di servizio effimeri e `permissions: contents: read`.
  `deploy-safety.yml` esegue `deploy.sh` soltanto nel runner, con `.env` costruito
  nel job e database MariaDB effimero. Non emerge una scrittura su produzione da evento
  PR. Questa è un'evidenza statica, non un'esecuzione verificata.
- Action tramite tag mobili: almeno `actions/checkout@v4` e
  `shivammathur/setup-php@v2`. Il passaggio a SHA immutabili è una modifica di workflow,
  quindi resta fuori scope finché CI non è nuovamente verificabile.

## Registro debiti di verifica (501)

| Debito | Rischio | Owner proposto | Condizione di chiusura |
|---|---|---|---|
| CI/test applicativi | P0: nessun esito osservabile | owner tecnico | job con step/log visibili, suite mirate e seconda run verde |
| Test locali | P0: nessun clone eseguibile disponibile | owner tecnico | esecuzione isolata PHP 8.4 + SQLite/MariaDB 11.4, output registrato |
| Smoke produzione | P0: stato live ignoto | owner/host | probe autorizzato: SHA, HTTP, canonical, robots, sitemap e media |
| Backup/restore | P1: contratto presente, prova live assente | owner infrastruttura | restore isolato con checksum, durata e report senza uso produzione |
| Migrazioni | P0 per qualunque futura migration | owner tecnico | preview SQL/sandbox e CI MariaDB prima di merge |
| Asset drift/media | P0 in caso di release | owner deploy | manifest read-only pulito e conferma root servita |
| Rollback | P1: runbook da riesercitare | owner tecnico | esercizio isolato documentato, senza cancellazioni |

## Release, backup, rollback e front controller (502, 506–510)

### Main vs produzione (502)

Procedura consentita: leggere `git rev-parse HEAD` nella release servita oppure una
voce immutabile del release registry; confrontarla con la SHA di `main` e registrare
data, host, metodo e risultato. Il repository da solo non dimostra l'allineamento.

### Release registry (506)

Il contratto da mantenere è append-only e non ambiguo:

- campi minimi: SHA, ambiente, timestamp UTC, operatore/automazione, stato e riferimento
  a evidenze;
- eventi distinti: `deployed` (file rilasciati), `verified` (smoke osservato) e
  `measured` (metriche raccolte): non sono sinonimi;
- retention minima: 90 giorni;
- nessuna registrazione `verified` senza evidenza collegabile; nessun valore segreto.

`docs/release-checklist.json` conferma che `deploy.sh` registra metadati solo dopo
gate fail-closed; il registry opzionale non sostituisce il controllo umano della release.

### Backup e restore (507)

`.github/workflows/backup-restore.yml` usa un database MariaDB effimero, dump con
metadata e SHA-256, permessi `0600`, restore in database disposable e cleanup del
runner. È una buona specifica di laboratorio; non prova backup off-host o restore della
produzione. Prima di una release reale devono essere nominati percorso persistente,
cifratura, retention, RPO/RTO, checksum e owner.

### Rollback e media (508–510)

- Regola vincolante: nessun `rsync --delete` verso la root servita senza audit esplicito
  della destinazione e approvazione umana.
- `deploy-safety.yml` prova un served-root volutamente divergente e richiede fallimento
  prima di registrare la revisione.
- L'audit drift deve restare read-only: manifest delle sole risorse release-managed,
  esclusione di media e percorsi persistenti, esiti
  `missing_on_served_root`/`extra_on_served_root`/`untracked`; mai copie o pulizie.
- Il front controller cPanel deve conservare la separazione tra `public/` della release
  e `public_html` realmente servito. La root reale richiede conferma owner/host.

## Workflow, segreti e pin (503–505)

| Controllo | Evidenza statica | Limite / azione al ripristino |
|---|---|---|
| PR senza deploy produzione | workflow PR letti; runner e DB effimeri; permessi minimi | rieseguire e riesaminare run/artifact/log |
| Migrazioni su PR | presenti solo su SQLite/MariaDB effimeri | verificare log effettivi, mai assumere esito |
| Segreti | valori di test nel workflow; nessun segreto reale riportato qui | controllare redazione log, env e artifact senza esporre valori |
| Pin action | tag maggiori mobili rilevati | scheda futura: SHA immutabili, review CI e rollback workflow |

Non sono stati consultati né rivelati valori di segreti. Branch protection e required
checks restano verifica riservata all'owner GitHub.

## Superfici pubbliche e SEO tecnico (511–514)

Checklist read-only da eseguire per SHA e host autorizzato:

| Superficie | Aspettativa HTTP | SEO minimo |
|---|---|---|
| Home | 200 | canonical assoluto, title, description, OG |
| Notizie / categoria | 200 solo se pubblica | canonical, paginazione coerente, nessuna categoria futura |
| Articolo | 200 solo se pubblicato | canonical, JSON-LD idoneo, fonti e robots coerenti |
| Percorso / Concept / Speciale | 200 solo se pubblico | title, heading, link di continuità, fallback |
| Ricerca | 200 | noindex coerente, esclusione bozze/programmate |
| Redazione / metodologia | 200 | canonical e noindex solo se previsto |
| robots.txt / sitemap | 200 | esclusione bozze, programmati, staff e categorie non ready |

Gli audit esistenti di canonical/redirect devono classificare redirect storici, URL
legacy e falsi positivi prima di ogni correzione. Sitemap, ricerca e indice devono
richiamare soltanto i criteri di visibilità pubblica; la verifica dinamica del confine
temporale richiede test al ritorno della CI.

## Baseline CWV, screenshot, immagini e WCAG (515–519)

### Protocollo CWV di laboratorio

Misurare separatamente home, categoria, articolo e Percorso su build/fixture ripetibili.
Registrare browser/versione, rete, viewport, cache, SHA e valori LCP/CLS/INP di
laboratorio. Non presentare tali dati come real-user data e non avviare raccolta
automatica senza autorizzazione.

### Screenshot baseline

| Classe | Viewport CSS | Browser | Superfici |
|---|---:|---|---|
| Desktop | 1440 × 1200 | Chromium stabile | home, categoria, articolo, Percorso, ricerca |
| Mobile | 390 × 844 | Chromium emulato + controllo dispositivo reale quando disponibile | stesse superfici |

Nomenclatura: `{sha}/{surface}/{viewport}/{scroll}-{timestamp}.png`. Conservare
prima/dopo, viewport, percorso di navigazione e finding. Per mobile usare top, primo
blocco contenuti, card/grid e footer; non dipendere da un solo modello fisico.

### Immagini e fallback

Da verificare: rapporto intrinseco e riserva spazio per hero/card, alt significativo,
fallback senza immagine, crediti/licenze e responsive variants. Template e singolo
contenuto devono restare finding separati; non viene attribuito un difetto di contenuto
a una regola CSS senza evidenza.

### WCAG operativo

Controlli statici/manuali: lingua documento, landmark, skip link, ordine heading,
nome accessibile, alt, focus visibile, tastiera, contrasto, overflow e riduzione
movimento. Ogni finding deve indicare superficie, riproduttore, severità, owner e
condizione di chiusura. Nessun item è chiuso senza test.

## Report P0 e ripresa (520)

Al ripristino della CI:

1. far partire una PR documentale minima e confermare step/log visibili;
2. rieseguire i controlli P0 già elencati in
   `docs/operations/CI_RECOVERY_AND_LOCAL_VERIFICATION_RUNBOOK.md`;
3. eseguire PHP 8.4/SQLite, MariaDB 11.4, Windows media safety e Chromium in ambienti
   effimeri;
4. acquisire una seconda run verde;
5. solo dopo riesaminare PR funzionali, migrazioni o workflow.

Questo documento non autorizza deploy, migrazioni, modifiche CI, pubblicazioni,
cancellazioni né modifiche a contenuti reali.
