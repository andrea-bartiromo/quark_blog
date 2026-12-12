# Newsletter settimanale: selezione, approvazione e consegna

## Stato operativo

Questa modifica prosegue la PR draft #717. Non riattiva scheduler,
flag, SMTP o worker; non modifica riconferme, iscritti o contenuti in
produzione. Non introduce migrazioni, ledger o dipendenze.

Verifica produzione del 12 novembre 2026, esclusivamente in lettura:

- invio settimanale disabilitato e non presente nello scheduler;
- riconferma automatica abilitata, pianificata ogni ora;
- driver queue database; jobs e failed_jobs vuoti al momento della lettura;
- dry-run legacy: 5 articoli e 14 iscritti confermati;
- nessun gruppo di email confermate duplicate e nessun confermato senza
  token di disiscrizione;
- hash del comando e del job coincidenti con il codice main esaminato.

Questi conteggi non certificano consegne SMTP né stato dei worker.

## Selezione condivisa

`WeeklyNewsletterEdition` è usato da CLI e anteprima admin. Seleziona:

1. fino a tre articoli pubblicamente leggibili, ordinati per numero di
   righe article_views negli ultimi sette giorni, incluse le letture di
   articoli pubblicati prima della settimana;
2. se insufficienti, completa quei tre posti usando il contatore lifetime,
   senza scartare i risultati settimanali già trovati;
3. aggiunge fino a due articoli pubblicati più recenti, senza duplicazioni.

Tutti gli ordinamenti annullano quello predefinito di `published()` con
`reorder()` e hanno tie-break per pubblicazione e ID. I dati restano quelli
raccolti dal sito: non vengono aggiunti filtri bot o nuove analytics.
Il fallback lifetime è dichiarato esplicitamente nel dry-run e nella UI.

## Approvazione dei contenuti

Il dry-run resta disponibile anche con invio disabilitato:

```powershell
php artisan newsletter:send --dry-run
```

Mostra conteggi, ID, titoli, criterio di selezione e SHA-256 dell'edizione.
La preview admin usa la stessa selezione e include l'impronta nel form.

Un invio manuale autorizzato richiede contemporaneamente:

- flag effettivo abilitato;
- conferma esplicita `--confirm` (o checkbox admin);
- `--edition=IMPRONTA` corrispondente al contenuto corrente.

L'impronta include settimana, ordine, ID, slug, titolo, estratto, categoria,
etichetta e copertina. Se cambia la selezione o uno di questi campi, il
comando non accoda e richiede una nuova lettura/conferma. Un invio senza
impronta, inclusi script precedenti con il solo --confirm, fallisce chiuso.
La UI controlla il codice di uscita e non dichiara una consegna quando ha
soltanto accodato i job.

L'impronta verifica il contenuto sottoposto a conferma; non è una firma,
un registro permanente delle approvazioni o un'autorizzazione dello
scheduler. Le autorizzazioni admin esistenti restano necessarie.
Il numero di iscritti può variare tra preview e accodamento; al consumo
ogni destinatario deve ancora risultare confermato.

## Job accodato

Il payload conserva uno snapshot dei contenuti approvati. Non ricalcola
la graduatoria quando arriva al worker. La serializzazione preserva lo
snapshot; categorie ed estratti non vengono riletti per sostituirlo.

Prima del mailer, il job verifica:

- flag settimanale effettivo e chiave esatta `inizio-settimana:subscriber_id`;
- snapshot presente, versione e settimana valide, da uno a cinque ID unici;
- tutti gli articoli ancora pubblicamente leggibili: se uno è ritirato,
  l'intera edizione viene scartata, senza sostituirlo;
- iscritto ancora esistente, confermato e con token di disiscrizione.

Il destinatario viene riletto dal DB per evitare il consenso obsoleto del
modello in memoria. I payload legacy senza snapshot/chiave e le vecchie
settimane non inviano. I modelli eliminati durante l'attesa possono essere
scartati dalla coda tramite deleteWhenMissingModels.

La verifica del consenso non può annullare una consegna già iniziata:
la cancellazione concorrente dopo l'ultimo controllo rimane una finestra
operativa da considerare. Una modifica della configurazione deve essere
caricata anche dai worker persistenti secondo la procedura di rilascio.

## Duplicati e limiti

Resta la claim atomica in cache `newsletter:delivery:settimana:iscritto`,
con TTL di 14 giorni, rimossa sugli errori SMTP per consentire un retry.
Questo non è un ledger permanente né una garanzia exactly-once: svuotare
la cache elimina la protezione e un provider che accetti una mail prima
di una risposta ambigua può causare duplicati al retry. Un crash dopo la
claim e prima dell'invio può invece lasciare una consegna non effettuata.

La chiave settimanale consente una sola consegna per iscritto/settimana
finché la claim esiste, anche se viene approvata un'altra edizione. Un job
approvato della stessa settimana può ancora partire dopo spegnimento e
riaccensione del flag: non è introdotto un sistema persistente di revoca
delle edizioni. Non cancellare cache o code come procedura di riattivazione.
L'automazione ricorrente richiede un progetto distinto per edizioni
approvate, revoca, ledger e gestione degli esiti ambigui.

## Validazione richiesta

Non disponibili qui PHP, vendor o Pint; nessun test Laravel dichiarato
superato. Controllo whitespace superato con `git diff --cached --check`
sui file recuperati rispetto alla baseline della PR (non checkout completo).
I test del follow-up coprono selezione, ordinamento, fingerprint,
CLI, admin, gate dei job, consenso cambiato, snapshot serializzato e claim.

In un checkout locale isolato, con SQLite in-memory e mailer array:

```powershell
php artisan test --filter='WeeklyNewsletterEditionTest|SendNewsletterJobFailClosedTest|SendWeeklyNewsletterTest|NewsletterPreviewControllerTest|NewsletterSendNotScheduledTest' --display-warnings
php vendor/bin/pint --test app/Services/WeeklyNewsletterEdition.php app/Jobs/SendNewsletterJob.php app/Console/Commands/SendWeeklyNewsletter.php app/Http/Controllers/Admin/NewsletterPreviewController.php tests/Feature/WeeklyNewsletterEditionTest.php tests/Feature/SendNewsletterJobFailClosedTest.php tests/Feature/Console/SendWeeklyNewsletterTest.php tests/Feature/Admin/NewsletterPreviewControllerTest.php
git diff --check origin/main...HEAD
```

La concorrenza multi-processo della claim richiede la prova separata già
presente con MariaDB/pcntl; non è dimostrata da SQLite o Mail mock.
Verificare anche l'anteprima admin e, quando autorizzato separatamente,
una consegna a casella controllata. Nessun invio di prova eseguito qui.
CI completa non validata; nessuna Action/rerun avviata manualmente.

## Deploy e rollback futuri

PR draft: niente merge/deploy finché non passano le verifiche richieste.
Un futuro deploy deve distribuire servizio, comando, job, controller e
view insieme, inizialmente con flag false e senza pianificare invii.
I job creati dal vecchio codice vengono intenzionalmente scartati.

Un rollback al codice precedente rimuove anche i controlli nel worker:
non basta lasciare il flag false. Richiede fermare il consumo secondo la
procedura operativa e verificare le code prima dello switch. Non eseguire
conversioni, retry, rimozioni massive o riaccodamenti automatici.
