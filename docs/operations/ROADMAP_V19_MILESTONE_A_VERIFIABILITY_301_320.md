# Roadmap v19 — Milestone A: verificabilità e P0 immediato (301–320)

Stato: audit e pianificazione read-only, fotografia del 23 settembre 2026.
Nessun workflow, configurazione, credenziale, asset, dato reale o produzione è
stato modificato.

## Fotografia verificata

- main: f599dbf6bf282eb6cd92f2b1ab710a1c04359b90.
- Pull request aperte: nessuna al momento della verifica.
- Produzione: ultima SHA disponibile ba00137b; allineamento successivo
  **NON_VERIFICATO** senza probe autorizzato sul server.
- CI: budget Actions indisponibile; job osservati falliscono prima di ogni
  step e dei log (BlobNotFound). Stato di ogni controllo: **NON_VERIFICATO**.

## Audit workflow (303–304, 319)

I workflow di pull request usano `contents: read` (eccetto il workflow
`pull_request_target` minimale, limitato a `pull-requests: write`) e gli
ambienti MariaDB/SQLite effimeri. deploy-safety.yml esegue deploy.sh
esclusivamente nel runner con MariaDB di servizio e .env creato nel job:
non emerge una distribuzione su produzione da eventi PR. I workflow di
release/deploy rimangono da riesaminare dall’owner al ripristino CI.

Rilievo riproducibilità: diverse action sono fissate a tag maggiori
(actions/checkout@v4, setup-node@v4, setup-php@v2) e i riusi Laravel
puntano a @main; la fissazione a SHA immutabile è una futura modifica di
workflow, quindi fuori scope fino a CI verificabile. I comandi schedulati
richiedono un owner operativo nominato: la lettura della configurazione
effettiva sul server non è autorizzata in questo audit.

## Debiti P0 e condizioni di chiusura (302, 308–312)

| Impatto | Comando/controllo da eseguire | Chiusura |
|---|---|---|
| Superfici pubbliche | php artisan test --filter=PublicSurfaceChecklist; --filter=PublicSurfaceChecklistReportCommand | esito osservabile locale/CI e report per SHA |
| SEO integrità | php artisan test --filter=PublicSeoIntegrityAudit; --filter=PublicSeoIntegrityAuditReportCommand | esito osservabile locale/CI |
| Suite applicativa | PHP 8.4/SQLite, MariaDB 11.4, Windows media safety, Chromium | job con step/log completi e nessun fallimento |
| Deploy/backup | workflow deploy-safety e backup-restore su runner effimero | run verde, evidenze artifact e seconda conferma |
| PR funzionali | review, required checks e rollback della singola PR | due run CI verdi prima del merge |

Ordine di ripresa: disponibilità quota/runner → run minima su PR documentale →
suite P0 mirate → suite generali → seconda run verde → sole PR funzionali in
ordine roadmap. Fallback locale: Windows usa PHP 8.4, Composer, SQLite e i
test media; Linux usa PHP 8.4, Composer, MariaDB 11.4 e Chromium quando
installabili. L’esecuzione locale deve registrare output e ambiente, senza
simulare un PASS né usare segreti nel repository.

## Media, rollback e restore (313–318)

- Front controller cPanel e asset pubblici: rollback documentato, nessuna
  copia non selettiva o sincronizzazione distruttiva.
- Root applicativa e root realmente servita restano superfici distinte.
- Audit futuri 316–317: comando CLI read-only con manifest, classificazione
  missing_on_served_root/extra_on_served_root/untracked; non cancella né copia file.
- Restore media 318: checklist senza scritture; una prova reale richiede
  sandbox isolata, backup autorizzato, checksum e owner.
- Registro rischi: precedente drift di asset pubblici; prevenzione = manifest,
  confronto read-only, preview e rollback senza --delete.

## Owner-only e fuori scope (305, 307, 310, 320)

Branch protection, required checks e review sono verifica riservata
all’owner. La compatibilità da confermare è PHP 8.4, Composer lock, Node 24,
MariaDB 11.4, SQLite e Chromium. Il registro release deve separare
deployed, verified e measured; la sua lettura completa lato produzione
resta gated.

| Esito | Elementi |
|---|---|
| Verificato read-only | SHA main, assenza PR aperte, trigger/permessi workflow, ambienti effimeri |
| Non verificato | CI/test, SHA produzione corrente, branch protection, scheduler server, release registry reale |
| Gated | fix workflow, action pinning, restore, probe produzione, modifiche deploy/media |
| Fuori scope | deploy, migrazioni, contenuti, invii, cancellazioni, segreti |

**Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.** Nessun controllo viene dichiarato passato.
Nessun deploy.
