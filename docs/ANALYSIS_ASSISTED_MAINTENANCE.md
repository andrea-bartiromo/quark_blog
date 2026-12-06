# Manutenzione assistita — Analisi (v1)

## Scopo

`php artisan analisi:check` raccoglie unicamente i controlli locali e sicuri
già aggregati da `PublicHealthDashboardService`. Non richiama controller
admin, non pubblica contenuti, non crea redirect, non modifica media,
calendario o tracciamento e non effettua HTTP esterno.

## Comandi

```bash
# Diagnostica senza snapshot: nessuna scrittura diagnostica o editoriale.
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
`inconclusive` non è una risoluzione. Se un controllo fallisce, il report
conserva soltanto un messaggio tecnico generico e non espone dettagli
dell'eccezione. Il lock impedisce due raccolte
contemporanee dello stesso ambito.

Senza `--store` non sono scritti snapshot, risultati diagnostici, triage,
contenuti o metriche. L’esecuzione normale acquisisce però un lock tecnico
tramite lo store cache configurato: con cache database può creare e poi
rimuovere una riga temporanea di lock. `--previous` è sola lettura e non
acquisisce il lock.

## Incluso

- SEO/canonical/JSON-LD locale;
- redirect/canonical locale;
- link interni, senza verifica esterna;
- media locale;
- WCAG statica locale;
- registro 404 come dato storico **inconcludente**;
- attività editoriali già in coda e pubblicazioni programmate, esposte
  separatamente nella vista e mai considerate guasti.

## Escluso in questa prima versione

- Search Console, statistiche, zero metriche e dati assenti: sono
  osservazioni/metriche, non finding tecnici;
- performance e tastiera: hanno strumenti Node/browser dedicati;
- HTTP esterno: nessuna richiesta di rete è effettuata;
- schedulazione, notifiche, bonifiche automatiche e prevenzione nell’editor.

## Storico, confronto e triage

Gli snapshot stanno in `analysis_check_runs` e
`analysis_check_results`; sono le sole scritture della modalità
`--store`. Ogni risultato conserva prima/ultima rilevazione, revisione,
opzioni e ambito del controllo. Il confronto usa `finding_key` già stabile
degli audit esistenti e confronta anche l’ambito dichiarato del dominio.

Un finding è nuovo, persistente o risolto solo se il relativo dominio è
completato e confrontabile in entrambe le esecuzioni. Un dominio fallito,
escluso, inconcludente o con ambito cambiato produce `unverified`, non una
falsa risoluzione.

La presa in carico umana resta in `audit_finding_statuses`, incluso il
campo additivo `reason`: la raccolta non crea né sovrascrive stato o
motivazione.

## Registro 404

Il registro storico non prova che un URL sia ancora rotto. Senza HTTP, i suoi
record restano inconcludenti e sono etichettati con evidenza locale:

- `public_by_local_policy`: una categoria è pubblicamente visibile secondo
  la policy locale; non equivale a una verifica HTTP;
- `local_asset_present`: una risorsa statica esiste nel document root locale;
  non equivale a una verifica HTTP;
- `expected_scheduled_category`: categoria attiva ma programmata nel futuro;
  il 404 è atteso e non richiede pubblicazione anticipata;
- `currently_referenced`: lo stesso percorso compare nell’audit locale dei
  collegamenti interni;
- `historical_redirect_available`: un vecchio slug è oggi gestito dal
  redirect locale;
- `stray_request`: corrisponde a una firma esplicita di richiesta estranea
  (ad esempio `/.env` o `/wp-login.php`), senza nasconderla;
- `historical_unclassified`: non esiste evidenza locale sufficiente.

Nessuna classe genera redirect, pagine o risposte 200. Un futuro controllo
HTTP, se aggiunto, dovrà essere opt-in, limitato e usare le esclusioni audit
esistenti senza scrivere statistiche o il registro 404.

## Coda amministrativa

`/admin/analisi/coda-manutenzione` è riservata agli editor e legge
l'ultimo snapshot salvato. Mostra problemi tecnici, miglioramenti facoltativi
con la gravità già assegnata dall’audit esistente, attività editoriali, attese
programmate e controlli incompleti/inconcludenti, senza rieseguire audit
all'apertura.

## Migrazioni e rollback

Le migrazioni sono additive: due tabelle diagnostiche e una colonna nullable
`reason` sul triage esistente. Il rollback elimina le tabelle diagnostiche e
la colonna; non tocca articoli, media, redirect, calendari o dati Search
Console.
