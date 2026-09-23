# Roadmap v19 — tracking operativo

> **Blocco infrastrutturale trasversale — CI (2026-09-22).** Tutti i job
> GitHub Actions osservati sulle PR Roadmap v19 falliscono prima dell'avvio di
> qualsiasi step. I job non espongono step eseguiti e il recupero dei log
> restituisce `BlobNotFound`. **Test/CI non eseguiti per indisponibilità quota
> GitHub Actions; verifica obbligatoria al ripristino.** Nessuna conclusione sul
> codice funzionale è quindi possibile.

Questo è il tracking del programma Roadmap v19. Il precedente
`KAIRUS_100_CANTIERI_TRACKING.md` resta l'archivio chiuso del programma
storico e non viene riscritto.

Regole: un branch e una PR per cantiere; nessun deploy, modifica a produzione
o contenuto editoriale reale. Le PR esclusivamente documentali/read-only possono
essere consolidate dopo revisione del diff; le PR con codice, test, migrazioni,
workflow, segreti, media o configurazioni di produzione restano draft fino alla
verifica obbligatoria al ripristino.

| Gruppo prompt | Stato | PR/commit | Verifica | Blocchi o decisioni | Prossima priorità |
|---|---|---|---|---|---|
| 1–120 | Audit e schede read-only consolidati | #660–#663, #666 | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Branch protection: verifica riservata all’owner | P0 funzionali #664/#665 |
| 161–180 | Contratto metriche e schede catalogo consolidati | #667 · `6a84990`; #668 · `b9c1c9e` | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Dati mancanti/privacy e decisioni editoriali restano gate espliciti | P1 Trust/design |
| 181–200 | Schede Trust/design consolidate | #669 · `c25cd86` | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Gate Trust, evidenze visuali e review editoriale necessari prima di codice pubblico | P2 affidabilità |
| 261–280 | Schede P2 affidabilità pronte al consolidamento | [#670](https://github.com/andrea-bartiromo/quark_blog/pull/670) | Revisione manuale; test/CI non eseguiti per indisponibilità quota GitHub Actions | Restore/media/migrazioni esclusivamente sandbox e con owner | Consolidare documentazione |
| 121–160, 201–260, 281–300 | Preparazione in corso | — | — | Dipendenze CI/editoriali/owner registrate nelle schede | Successiva milestone compatibile |

## Controlli non eseguiti — riesecuzione prioritaria P0

1. PR #664: `php artisan test --filter=PublicSurfaceChecklist` e
   `php artisan test --filter=PublicSurfaceChecklistReportCommand`.
2. PR #665: `php artisan test --filter=PublicSeoIntegrityAudit` e
   `php artisan test --filter=PublicSeoIntegrityAuditReportCommand`.
3. Suite CI generali: PHP 8.4/SQLite, MariaDB 11.4, Windows media safety,
   browser Chromium e workflow di sicurezza deploy/backup.
4. Seconda run CI verde di conferma prima di qualsiasi merge funzionale.

Nessun elemento di questa lista è dichiarato superato senza un esito osservabile.
