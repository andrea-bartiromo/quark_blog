# Rilascio manuale del pilot microonde — 14 novembre 2026

## Stato pubblico
- Articolo: 32, perche-il-microonde-scalda-il-cibo-2.
- Quiz dinamico attivo; blocco statico rimosso.
- Corpo originale recuperato dal backup.
- Data pubblicazione conservata: 2026-10-01 13:30:00.
- Avvio, leggibilità del pulsante finale e ritorno alla lettura confermati dall’utente.
- Copia articolo 57 mantenuta in bozza.

## Codice e modalità
- Base del server: 5fd6f6cc6655fea8b9024da6287b0f8ef7047a5b.
- Pacchetto selettivo preparato da 16775d7.
- Correzione contrasto installata e conservata nel commit 425b530.
- Branch: fix/microwave-pilot-validation.
- Nessun merge su main o aggiornamento della PR 719 eseguito.
- HEAD e REVISION del server identificano ancora la base, non l’intero stato installato.
- Rilascio manuale senza GitHub Actions esplicitamente autorizzato dall’utente.
- CI GitHub non eseguita: blocco di fatturazione/spesa. Budget non aumentato.

## File installati
- app/Http/Controllers/ArticleController.php
- app/Services/MicrowaveParticipationPilot.php
- config/participation.php
- public/css/microwave-participation-pilot.css
- resources/views/articolo.blade.php
- resources/views/articles/partials/microwave-participation-pilot-script.blade.php
- resources/views/components/article/microwave-participation-pilot.blade.php

CSS copiato anche in /home/xkairust/public_html/css.
Flag KAIRUS_MICROWAVE_PARTICIPATION_ENABLED=true.

## Evidenze
- Suite PHP Windows iniziale: 5362 passed, 9 failed, 56 skipped.
- Correzione percorsi Windows: 13 test e 31 asserzioni superati.
- Verifica Linux isolata su 6716e51: 56 test e 148 asserzioni superati.
- Regressione browser generale: 141 passed e 2 timeout.
- Ripetizione Content Graph con timeout adeguato: 3 passed.
- Immagini responsive: 25 passed.
- Pilot con seeder permanente: 3 passed, desktop/mobile e fallback senza JavaScript.
- Successiva correzione contrasto verificata manualmente sul sito pubblico.
- Queste verifiche non costituiscono una CI completa.

## Backup
Directory:
 /home/xkairust/kairus_deploy_backups/microwave-16775d7-th0WkI

Rollback dei file:
 bash /home/xkairust/kairus_deploy_backups/microwave-16775d7-th0WkI/rollback.sh

Lo script ripristina i file precedenti; non ripristina database o .env.
Snapshot articolo prima dell’attivazione:
 article-32-before-activation-20261114-170828.json

## Attività residue
- Riconciliare il rilascio selettivo con main e PR prima del prossimo deploy.
- Vulnerabilità npm segnalate dall’audit ancora da risolvere.
- Nessuna raccolta di risposte o punteggi introdotta.
- Valutazione editoriale del pilot dopo 14 giorni dall’uscita effettiva.
