# Manutenzione assistita — Analisi (v1)

## Scopo

`php artisan analisi:check` raccoglie unicamente i controlli locali e sicuri
già aggregati da `PublicHealthDashboardService`. Non richiama controller
admin, non pubblica contenuti, non crea redirect, non modifica media,
calendario o tracciamento e non effettua HTTP esterno.

## Comandi

```bash
# Diagnostica effimera: nessuna scrittura.
php artisan analisi:check

# Stessa diagnostica, salva soltanto snapshot e risultati diagnostici.
php artisan analisi:check --store

# Output per automazione, senza persistenza se --store non è presente.
php artisan analisi:check --json

# Consulta l'ultima raccolta completata salvata.
php artisan analisi:check --previous
```

Exit code: `0` per raccolta completata; `1` per controllo tecnico fallito,
lock già occupato o nessun precedente con `--previous`. Un risultato
`inconclusive` non è una risoluzione.

## Incluso

- SEO/canonical/JSON-LD locale;
- redirect/canonical locale;
- link interni, senza verifica esterna;
- media locale;
- WCAG statica locale;
- registro 404 come dato storico **inconcludente**.

## Escluso in questa prima versione

- Search Console, statistiche, zero metriche e dati assenti: sono
  osservazioni/metriche, non finding tecnici;
- pubblicazioni programmate: compaiono come attese, non come errori;
- performance e tastiera: hanno strumenti Node/browser dedicati;
- HTTP esterno: nessuna richiesta di rete è effettuata;
- classificazione conclusiva dei 404: non si dichiara risolto un URL senza
  una verifica positiva e con ambito invariato.

## Storico, confronto e triage

Gli snapshot stanno in `analysis_check_runs` e
`analysis_check_results`; sono le sole scritture della modalità
`--store`. Il confronto usa `finding_key` già stabile degli audit
esistenti. Un finding è nuovo, persistente o risolto solo se il relativo
dominio è completato e confrontabile in entrambe le esecuzioni. Un dominio
fallito, escluso o inconcludente produce `unverified`, non una falsa
risoluzione.

La presa in carico umana resta in `audit_finding_statuses`, incluso il
campo additivo `reason`: la raccolta non lo crea né lo sovrascrive.

## Coda amministrativa

`/admin/analisi/coda-manutenzione` è riservata agli editor e legge
l'ultimo snapshot salvato. Mostra problemi tecnici, attività editoriali
già esistenti, pubblicazioni programmate e controlli incompleti, senza
rieseguire audit all'apertura.

## Migrazioni e rollback

Le migrazioni sono additive: due tabelle diagnostiche e una colonna
nullable `reason` sul triage esistente. Il rollback elimina le tabelle
diagnostiche e la colonna; non tocca articoli, media, redirect, calendari
o dati Search Console.
