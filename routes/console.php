<?php

/**
 * Kairus — Schedulazione comandi
 *
 * @author    Andrea Bartiromo <redazione@kairus.it>
 * @copyright 2025 Andrea Bartiromo. Tutti i diritti riservati.
 */

use Illuminate\Support\Facades\Schedule;

// ── Newsletter settimanale — invio manuale separato dal pilota ────────────
// Gate di sicurezza P0 (kairus.it): l'invio settimanale non è più
// schedulato. newsletter:send inviava realmente a tutti gli iscritti
// confermati ogni giovedì, senza alcuna approvazione umana né interruttore
// di sicurezza — contrario alla policy Kairus (newsletter/social
// richiedono sempre un'approvazione separata). L'invio reale resta
// disponibile solo come azione umana esplicita: comando manuale
// `newsletter:send --confirm` (richiede anche NEWSLETTER_WEEKLY_SEND_ENABLED=true,
// fail-closed di default) o l'azione "Invia ora" in admin
// (admin.newsletter.send-now, con conferma esplicita lato form e stessa
// config). Se in futuro si volesse ripristinare una cadenza automatica,
// serve una decisione di prodotto esplicita sul flusso di approvazione,
// non la sola riaggiunta di questa riga.

Schedule::command('newsletter:deliver-approved-pilot')->everyMinute()->withoutOverlapping(10);

// ── Automazione notizie ────────────────────────────────────────
// Raccoglie da feed RSS e genera bozze con AI
// Lunedì e giovedì alle 9:30 (dopo la newsletter)
// withoutOverlapping() qui protegge solo le due run schedulate fra loro;
// il comando ha comunque una claim per-source_url interna che è l'unica
// difesa reale contro il fetch manuale ("Aggiorna ora") in admin, che
// bypassa lo scheduler.
Schedule::command('news:fetch')
    ->weeklyOn(1, '09:30')
    ->withoutOverlapping(60)
    ->appendOutputTo(storage_path('logs/news-fetch.log'));

Schedule::command('news:fetch')
    ->weeklyOn(4, '09:30')
    ->withoutOverlapping(60)
    ->appendOutputTo(storage_path('logs/news-fetch.log'));

// ── Backup automatico database ─────────────────────────────────
// Il comando backup:database corrente copia esclusivamente SQLite.
// Manteniamo quindi il job per ambienti SQLite, ma non lo scheduliamo in
// production MariaDB/MySQL finché Backup V2 non offre un dump verificato.
if (config('database.default') === 'sqlite') {
    Schedule::command('backup:database')
        ->dailyAt('02:00')
        ->withoutOverlapping()
        ->appendOutputTo(storage_path('logs/backup.log'));
}

// ── Riconferma newsletter ───────────────────────────────────────
// Ogni ora: applica la timeline 0/10/20/30/40. Il comando ha locking
// per riga; withoutOverlapping è solo una protezione addizionale.
Schedule::command('newsletter:reconfirmation-process')
    ->hourly()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/newsletter-reconfirmation-process.log'));

// ── Pulizia cache ──────────────────────────────────────────────
// Ogni domenica alle 3:00
Schedule::command('cache:prune-stale-tags')
    ->weeklyOn(0, '03:00');

// ── Registro release: retention operativa ────────────────────────
// Due volte al mese, il 1° e il 16° alle 03:30: conserva solo i metadati
// degli ultimi 90 giorni (o il valore configurato), senza toccare Git.
Schedule::command('release:prune-registry')
    ->twiceMonthly(1, 16, '03:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/release-registry-prune.log'));

// ── Pulizia failed_jobs ──────────────────────────────────────────
// Comando nativo Laravel (docs/STORAGE_AUDIT.md, sezione interventi
// sicuri, gap già identificato: "failed_jobs mai ripulita, nessun
// comando di prune schedulato"). 30 giorni di retention (non il default
// nativo di 24 ore): un job fallito deve restare diagnosticabile per un
// tempo ragionevole prima di sparire, non solo fino al giorno dopo.
Schedule::command('queue:prune-failed --hours=720')
    ->weeklyOn(0, '03:15')
    ->appendOutputTo(storage_path('logs/queue-prune-failed.log'));

// ── Sitemap: rigenerazione ─────────────────────────────────────
// La sitemap è generata dinamicamente, nessuna azione necessaria
Schedule::call(function () {})->dailyAt('04:00')->name('sitemap-refresh');

// ── Pubblicazione programmata articoli ──────────────────────────
// Ogni minuto: pubblica gli articoli 'scheduled' la cui data/ora è arrivata.
// withoutOverlapping() evita esecuzioni concorrenti se una run precedente
// è ancora in corso (es. rallentamenti I/O).
Schedule::command('articles:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/articles-publish.log'));

// ── Percorsi: completamento automatico del lifecycle ─────────────
// Ogni 5 minuti: promuove i Percorsi "in aggiornamento" a "concluso"
// quando ogni tappa configurata è entrata nel prefisso pubblico continuo
// (es. una tappa 'scheduled' diventa 'published' col passare del tempo,
// senza che un editor riapra e salvi il Percorso). Idempotente — una run
// senza cambiamenti non fa nulla; mai il percorso inverso concluso ->
// in aggiornamento (vedi ContentClusterLifecycleReconciler).
Schedule::command('percorsi:reconcile-lifecycle')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/percorsi-reconcile-lifecycle.log'));

// ── Area Progettazione: riallineamento stati derivati ────────────
// Ogni 5 minuti: riallinea i task di Pubblicazione allo stato corrente
// dell'articolo collegato (idempotente: una run senza cambiamenti non fa nulla).
Schedule::command('projects:sync-derived-statuses')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/projects-sync.log'));

// ── Area Progettazione: sync GitHub task di Sviluppo ─────────────
// Ogni 5 minuti: riallinea branch/PR dei task di Sviluppo (sola lettura,
// idempotente — una run senza cambiamenti non fa nulla). Se il token non
// è configurato o GitHub non è raggiungibile, il servizio non solleva
// eccezioni: il comando termina comunque con successo.
Schedule::command('projects:sync-github-tasks')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/projects-github-sync.log'));

// ── Area Progettazione: sync calendario editoriale ────────────────
// Ogni 5 minuti: collega automaticamente SOLO i match sicuri e non
// ambigui tra le voci del calendario editoriale e gli articoli reali
// (sola scrittura additiva — mai uno scollegamento, mai un match
// ambiguo applicato). --execute esplicito: senza, il comando sarebbe un
// dry-run che non farebbe nulla. Preferito a un hook sincrono su
// Article::booted() (stesso pattern già usato sopra per Progettazione):
// idempotente, a basso rischio, riusa l'infrastruttura già testata del
// comando manuale — vedi docs/PROJECT_EDITORIAL_AUTOMATION.md.
Schedule::command('project:sync-editorial-calendar --execute')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/projects-editorial-sync.log'));

// ── Salute pubblica: baseline mensile ────────────────────────────
// Il giorno 1 di ogni mese alle 5:00 — registra lo snapshot corrente dei
// sei domini (Cantiere 30) come baseline per il confronto "vs mese
// scorso" in admin.public-health (Cantiere 35). Idempotente: se rieseguito
// più volte nello stesso mese aggiorna la riga esistente invece di
// duplicarla.
Schedule::command('public-health:record-monthly-baseline')
    ->monthlyOn(1, '05:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/public-health-baseline.log'));
