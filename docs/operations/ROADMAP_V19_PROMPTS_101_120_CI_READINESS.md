# Roadmap v19 — Prompt 101–120: ripristino della capacità di verifica

Stato: preparatorio/read-only. Aggiornato il 22 settembre 2026.
Questo dossier prosegue direttamente i prompt 1–100 e non autorizza modifiche
ai workflow, ai segreti, alla branch protection o alla produzione.

## Evidenza del blocco trasversale

Le run create dalle PR draft #664 e #665 terminano con `failure` entro pochi
secondi dalla creazione, prima di qualunque step applicativo. La run Tests della
PR #665 è [35744116702](https://github.com/andrea-bartiromo/quark_blog/actions/runs/35744116702);
la run Pull Requests è
[35744117682](https://github.com/andrea-bartiromo/quark_blog/actions/runs/35744117682).
Le precedenti run sulle PR di sola documentazione mostrano lo stesso schema.
Non sono disponibili log utili di job: classificazione **infrastruttura/Actions**,
non fallimento attribuibile al codice della PR.

## Inventario workflow (Prompt 102, 105, 109, 110, 115)

| Workflow | Trigger principale | Runner/servizi | Permessi dichiarati | Osservazioni |
|---|---|---|---|---|
| Tests | PR, push main | Ubuntu; SQLite, MariaDB 11.4, Windows | `contents: read` | Suite generale PHP 8.4, compatibilità MariaDB e sicurezza media Windows. |
| Browser Tests | PR, push main | Ubuntu; Chromium, SQLite | `contents: read` | Composer, Node 24, Playwright; artifact failure a 7 giorni. |
| Backup Restore | PR, push main/manuale | Ubuntu; MariaDB 11.4 | `contents: read` | Dump/restore isolato; timeout 20 min, cleanup in `always()`. |
| Content Clusters MariaDB | PR con paths, push main | Ubuntu; MariaDB 11.4 | `contents: read` | Gate mirato a cluster, lifecycle e migrazioni. |
| Communication Delivery MariaDB | PR con paths, push main | Ubuntu; MariaDB 11.4 | `contents: read` | Gate mirato al sottosistema Comunicazione. |
| Deploy Safety | PR, push main/manuale | Ubuntu; MariaDB 11.4 effimero | `contents: read` | Esegue solo prove CI su `deploy.sh`; non contiene credenziali di produzione. |
| Pull Requests | apertura PR | workflow riusabile Laravel | `pull-requests: write` | Usa `pull_request_target`; da riesaminare con particolare attenzione ai branch interni. |
| Issues | issue etichettate | workflow riusabile Laravel | `issues: write` | Fuori dal percorso di merge. |
| Update Changelog | release pubblicata | workflow riusabile Laravel | `contents: write` nel job | Non si attiva su pull request. |

Le action dirette sono versionate per major tag (`actions/checkout@v4`,
`actions/setup-node@v4`, `actions/upload-artifact@v4`,
`shivammathur/setup-php@v2)); il pin a commit immutabili richiede review di
sicurezza (Prompt 110). Il budget Actions, l'assegnazione runner e i permessi
dell'account non sono leggibili dal repository: **dipendenza owner GitHub**,
senza necessità di esporre segreti.

## Schede operative

| Prompt | Esito/readiness | Prossimo passo sicuro | Gate di implementazione |
|---|---|---|---|
| 101 | Diagnosi completata: failure pre-step ripetuta su workflow diversi. | Conservare ID run, orario, workflow e assenza di step nel report operativo. | Una run con job e step effettivamente avviati. |
| 102 | Inventario statico completato; budget/runner account restano non verificabili dal repository. | Owner GitHub conferma budget e limiti del piano. | Nessuna modifica ai limiti o permessi senza owner. |
| 103 | Rinviato: ottimizzare trigger senza misure potrebbe ridurre copertura. | Misurare eventi, durata e sovrapposizione dopo ripristino Actions. | Baseline di almeno una settimana o campione rappresentativo. |
| 104 | Scheda pronta, ma è una modifica workflow. | Definire job diagnostico minimale, messaggi e timeout in una card tecnica. | CI attiva e review dei workflow. |
| 105 | Inventario: database esplicito in quattro workflow MariaDB; SQLite nei test/browser; timeout espliciti nei gate pesanti. | Verificare le durate effettive appena i job partono. | CI attiva; nessuna modifica workflow prima. |
| 106 | Da auditare: separazione fast/integrazione e checks richiesti. | Mappa di comandi, durata, trigger e branch protection. | Run sane misurate. |
| 107 | Rinviato: richiede modifica workflow/PR summary. | Specifica: esiti, test saltati, ragione, URL run, commit SHA. | CI attiva e permesso di modifica workflow. |
| 108 | Pronto come runbook. | Ordinare PR draft per rischio, dipendenze e suite mirata. | Prima run verde e seconda run di conferma. |
| 109 | Nessun secret è referenziato nei workflow PR letti; `pull_request_target` resta soggetto a review. | Verificare condizioni e workflow riusabile Laravel senza modifiche. | Nessuna modifica a segreti senza owner. |
| 110 | Inventario azioni completato: major tag diretti e workflow riusabili referenziati a `main`. | Policy di pinning a SHA con aggiornamento controllato. | Review sicurezza prima di patch. |
| 111 | Scheda pronta per timeout ragionati. | Definire soglie per rete, Composer, Node e DB, con messaggi distinti. | Dati di durata da run sane. |
| 112 | Da auditare: Browser Tests usa cache npm; nessuna cache Composer dichiarata. | Verificare chiavi, restore e cold/warm cache dopo ripristino. | Test di cold-cache e warm-cache. |
| 113 | Runbook necessario, azione potenzialmente distruttiva. | Definire retention, prove da conservare e approvazione esplicita. | Owner e conferma prima di qualsiasi cancellazione artifact. |
| 114 | Pronto come matrice documentale. | Raccogliere versioni da composer, package, workflow e ambiente server. | Conferma dall’owner dell’ambiente produzione. |
| 115 | Le workflow PR lette non eseguono deploy in produzione; Deploy Safety usa database effimero. | Verificare script invocati e workflow riusabili in review. | Nessuna modifica workflow senza review. |
| 116 | Progettazione pronta: health-check read-only a frequenza minima. | Specificare trigger/manuale, comando, soglia costo e alert. | Budget Actions disponibile. |
| 117 | Pronto come runbook: Windows + Linux senza credenziali. | Documentare prerequisiti, comandi, database isolato e risultati attesi. | Validazione reale dei due ambienti. |
| 118 | Progettazione pronta: classificazione `pre_step_infrastructure`. | Definire input GitHub API, campi e report JSON/Markdown. | CI/API verificabili e test con fixture. |
| 119 | Da auditare: ruleset e required checks. | Fotografare lo stato attuale e individuare check non più emessi. | Autorizzazione owner per modifica branch protection. |
| 120 | Non soddisfatto. | Rieseguire PR minima dopo il ripristino e una seconda conferma. | Due run reali verdi, con step e test leggibili. |

## Ordine di ripresa

1. 101, 102, 105, 109, 110, 115 e 119: sola lettura.
2. 108, 114 e 117: runbook/matrice senza segreti.
3. Dopo una run sana: 103, 106, 111, 112 e 116.
4. Solo con review dell’owner: 104, 107 e qualunque modifica workflow.
5. Il cantiere si chiude esclusivamente con il criterio del prompt 120.

## Rollback e acceptance

Le attività preparatorie non mutano sistemi. Per le future PR workflow:
rollback = revert del solo commit della workflow; acceptance = step visibili,
messaggio diagnostico inequivoco, nessun segreto in output, nessun deploy o
scrittura di produzione su eventi pull request.
