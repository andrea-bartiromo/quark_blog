# Ripresa verifiche Kairus — Runbook CI e fallback locale

Stato: preparatorio, nessuna esecuzione locale o modifica workflow.  
Copre i prompt Roadmap v19 108, 114 e 117.

## Condizione di riavvio

Prima di rendere pronta al merge qualunque PR draft:

1. GitHub Actions deve avviare almeno un job con step visibili.
2. Eseguire una PR minimale di sola documentazione o test.
3. Ottenere una seconda run verde di conferma.
4. Solo dopo, rieseguire le PR funzionali nell'ordine sotto indicato.

La branch protection è una verifica riservata all'owner GitHub: non è stata
modificata e non blocca le attività preparatorie.

## Ordine delle PR draft al ripristino

| Ordine | PR | Tipo | Suite minima da rieseguire | Dipendenze |
|---:|---:|---|---|---|
| 1 | #660 | Documentazione/alignment | workflow di default e lint documentale, se presente | Run CI sana |
| 2 | #661 | Schede P0 settembre | workflow di default | Run CI sana |
| 3 | #662 | Schede categorie | workflow di default + test lifecycle categoria | Run CI sana |
| 4 | #663 | Piano consolidato 21–120 | workflow di default | Run CI sana |
| 5 | #664 | Prompt 2, checklist superfici | `PublicSurfaceChecklist` e `PublicSurfaceChecklistReportCommand` | PR #663 non deve essere fusa |
| 6 | #665 | Prompt 3, audit SEO integrità | `PublicSeoIntegrityAudit` e `PublicSeoIntegrityAuditReportCommand` | PR #664 non deve essere fusa |

Le PR #664 e #665 sono indipendenti da merge delle PR documentali perché
partono entrambe dalla stessa SHA base. Se `main` cambia, rebase e
riesecuzione completa dei test mirati sono obbligatori.

## Fallback locale — Windows

Prerequisiti: PHP 8.4, Composer, Node 24 per i browser test, SQLite, Git e una
copia pulita del repository. Non inserire credenziali di produzione.

```powershell
composer install
Copy-Item .env.example .env
New-Item -ItemType Directory -Force database | Out-Null
New-Item -ItemType File -Force database/database.sqlite | Out-Null
Add-Content .env "DB_CONNECTION=sqlite"
Add-Content .env "DB_DATABASE=$PWD/database/database.sqlite"
Add-Content .env "CACHE_STORE=array"
Add-Content .env "SESSION_DRIVER=array"
Add-Content .env "QUEUE_CONNECTION=sync"
php artisan key:generate
php artisan optimize:clear
php artisan migrate --force
php vendor/bin/pint --test
php artisan test
```

Per una PR isolata, eseguire prima Pint sui file modificati e poi la suite
indicata nella tabella di ripresa. I browser test richiedono inoltre:

```powershell
npm ci
npx playwright install --with-deps chromium
npx playwright test --workers=1
```

## Fallback locale — Linux/server isolato

Usare soltanto un clone e un database di test dedicati; mai la document root o
il database di produzione.

```bash
composer install --prefer-dist --no-interaction --no-progress
cp .env.example .env
mkdir -p database
: > database/database.sqlite
printf '\nDB_CONNECTION=sqlite\nDB_DATABASE=%s/database/database.sqlite\nCACHE_STORE=array\nSESSION_DRIVER=array\nQUEUE_CONNECTION=sync\n' "$PWD" >> .env
php artisan key:generate
php artisan optimize:clear
php artisan migrate --force
vendor/bin/pint --test
php artisan test
```

Il pacchetto MariaDB va eseguito solo in un servizio/container effimero,
replicando le variabili non segrete dei workflow; non sono autorizzati
`migrate:fresh`, restore o comandi di cleanup su infrastruttura produzione.

## Matrice di compatibilità da confermare

| Componente | CI dichiarata | Verifica locale richiesta | Produzione |
|---|---|---|---|
| PHP | 8.4 | PHP 8.4 | Conferma owner/server |
| Composer | lockfile repository | versione compatibile con lockfile | Conferma owner/server |
| Node | 24 nei browser test | Node 24 | Non richiesto a runtime salvo asset build |
| SQLite | test e browser | SQLite locale | Non applicabile |
| MariaDB | 11.4 nei workflow mirati | container/servizio isolato 11.4 | Conferma owner/server |

## Esiti da registrare per ogni riesecuzione

- SHA, sistema operativo e versione PHP/Composer/Node;
- comandi eseguiti e durata;
- test passati/falliti/saltati e relativo motivo;
- URL della run CI;
- eventuale rollback o rebase richiesto.

Il runbook non concede merge, deploy o modifiche alla configurazione CI.
