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

## Schede operative

| Prompt | Esito/readiness | Prossimo passo sicuro | Gate di implementazione |
|---|---|---|---|
| 101 | Diagnosi completata: failure pre-step ripetuta su workflow diversi. | Conservare ID run, orario, workflow e assenza di step nel report operativo. | Una run con job e step effettivamente avviati. |
| 102 | Da completare: inventario workflow, budget, runner e permessi senza esporre segreti. | Leggere workflow e configurazione Actions; documentare solo nomi e requisiti. | Nessuna modifica ai limiti o permessi senza owner. |
| 103 | Rinviato: ottimizzare trigger senza misure potrebbe ridurre copertura. | Misurare eventi, durata e sovrapposizione dopo ripristino Actions. | Baseline di almeno una settimana o campione rappresentativo. |
| 104 | Scheda pronta, ma è una modifica workflow. | Definire job diagnostico minimale, messaggi e timeout in una card tecnica. | CI attiva e review dei workflow. |
| 105 | Da auditare: servizi DB, env e timeout espliciti. | Inventario statico dei workflow e dei test DB. | CI attiva; nessuna modifica workflow prima. |
| 106 | Da auditare: separazione fast/integrazione e checks richiesti. | Mappa di comandi, durata, trigger e branch protection. | Run sane misurate. |
| 107 | Rinviato: richiede modifica workflow/PR summary. | Specifica: esiti, test saltati, ragione, URL run, commit SHA. | CI attiva e permesso di modifica workflow. |
| 108 | Pronto come runbook. | Ordinare PR draft per rischio, dipendenze e suite mirata. | Prima run verde e seconda run di conferma. |
| 109 | Da auditare senza leggere segreti. | Verificare eventi e condizioni dei workflow interni. | Nessuna modifica a segreti senza owner. |
| 110 | Da auditare: azioni, tag e SHA. | Inventario statico di `.github/workflows` e policy di pinning. | Review sicurezza prima di patch. |
| 111 | Scheda pronta per timeout ragionati. | Definire soglie per rete, Composer, Node e DB, con messaggi distinti. | Dati di durata da run sane. |
| 112 | Da auditare: chiavi cache e invalidazione. | Inventario cache Composer/Node e delle chiavi correnti. | Test di cold-cache e warm-cache. |
| 113 | Runbook necessario, azione potenzialmente distruttiva. | Definire retention, prove da conservare e approvazione esplicita. | Owner e conferma prima di qualsiasi cancellazione artifact. |
| 114 | Pronto come matrice documentale. | Raccogliere versioni da composer, package, workflow e ambiente server. | Conferma dall’owner dell’ambiente produzione. |
| 115 | Da auditare: eventi PR e possibili deploy/write. | Lettura statica di workflow e script invocati. | Nessuna modifica workflow senza review. |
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
