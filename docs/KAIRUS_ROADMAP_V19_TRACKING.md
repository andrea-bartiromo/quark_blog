# Roadmap v19 — tracking operativo

> **Blocco infrastrutturale trasversale — CI (2026-09-22).** Tutti i job
> GitHub Actions della PR #660 falliscono prima dell'avvio di qualsiasi step.
> I job non espongono step eseguiti e il recupero dei log restituisce
> `BlobNotFound`. Nessuna conclusione sul codice è quindi possibile. Fino al
> ripristino di CI o di test locali non si aprono né si uniscono PR funzionali;
> le attività consentite sono audit, specifiche, documentazione e schede pronte
> all'implementazione. Un nuovo tentativo CI avverrà solo a milestone.

Questo è il tracking del programma Roadmap v19. Il precedente
`KAIRUS_100_CANTIERI_TRACKING.md` resta l'archivio chiuso del programma
storico e non viene riscritto.

Regole: un branch e una PR per cantiere; nessun deploy, modifica a produzione
o contenuto editoriale reale. Senza clone, le modifiche testuali sono
verificate tramite revisione del diff e GitHub Actions; il limite è annotato.

| Prompt | Stato | PR/commit | Verifica | Blocchi o decisioni | Prossima priorità |
|---|---|---|---|---|---|
| 1 | PR aperta — verifica CI bloccata | [#660](https://github.com/andrea-bartiromo/quark_blog/pull/660) | Confronto remoto `main`/SHA dichiarata: 0 commit; revisione manuale documenti | Tutti e sei i job Actions hanno fallito senza step o log scaricabili (errore infrastrutturale); worktree/sonda hosting non disponibili | Ripristinare CI, poi merge e Prompt 2 |
| 2–100 | pending | — | — | Da valutare in ordine, con rinvio dei soli gate esterni | Prompt 2 |
