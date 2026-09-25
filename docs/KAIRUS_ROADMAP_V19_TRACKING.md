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

## Controlli non eseguiti — riesecuzione prioritaria P0

1. PR #664 (consolidata come CLI read-only): `php artisan test --filter=PublicSurfaceChecklist` e
   `php artisan test --filter=PublicSurfaceChecklistReportCommand`.
2. PR #665 (consolidata come CLI read-only): `php artisan test --filter=PublicSeoIntegrityAudit` e
   `php artisan test --filter=PublicSeoIntegrityAuditReportCommand`.
3. Suite CI generali: PHP 8.4/SQLite, MariaDB 11.4, Windows media safety,
   browser Chromium e workflow di sicurezza deploy/backup.
4. Seconda run CI verde di conferma prima di qualsiasi merge funzionale.
5. Prompt 501–700: baseline CWV/screenshot, smoke produzione, WCAG, SEO, media, categorie e gate Turing/Museo da rieseguire o chiudere con evidenza.

Nessun elemento di questa lista è dichiarato superato senza un esito osservabile.
