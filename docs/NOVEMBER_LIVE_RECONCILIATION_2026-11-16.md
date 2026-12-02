# Riconciliazione codice live — 16 novembre 2026

## Origini
- Percorsi: 04c23507355d72aa6060060077848a6e1bdf10a9.
- Pilot microonde: 875107346c3d49e55e672b10e5125d70084f8840.
- Integrazione preparata in un worktree dedicato, senza conflitti.
- Nessuna modifica a main o produzione durante questa riconciliazione.

## Confronto live
Snapshot di 34 file modificati o aggiunti rispetto alla base server.
SHA256 archivio:
76bbddcd6832d2eeb6dbe8614bffd62a827e00af34db5be534cad8dd58cfb8d7

Prima delle correzioni di integrazione, tutti i 34 file del candidato
coincidevano byte per byte con lo snapshot.
Il confronto non certifica l'intero repository, database, ambiente
o tutte le copie degli asset nella document root servita.

## Scelte conservate
- SEO categoria precedente, come nel live: differisce dal SEO IA su main.
- Hero Turing ancora PNG; WebP candidato conservato come asset.
- Percorsi, pilot microonde e rifiniture manuali integrati.
- Dati CMS, configurazione del pilot e migrazioni già applicate sul server
  richiedono inventario operativo separato: il codice non li ricrea.

## Correzioni successive al confronto
- Hash CSS protetto quando editorial-system.css non esiste.
- Override categoria e autore spostati in premium-fixes.css.
- public-surface.css rigenerato tramite la pipeline del repository.
- Test SEO allineati ai metadati live conservati.
- Test browser Percorsi allineati al prefisso pubblico continuo:
  una sola tappa prima della tappa programmata.
- Test pilot: preferenza newsletter, chiusura cookie tramite interfaccia
  e movimento ridotto per rendere deterministici gli spostamenti.
- Queste correzioni sono differenze intenzionali rispetto allo snapshot.

## Verifiche locali
PHP 8.4.6, SQLite:
- Suite selezionata PHP: 355 test, 2783 asserzioni, superata.
- SEO categoria: 2 test, 6 asserzioni, superati.

Chromium:
- Prima suite standard: 133 passati e 10 falliti su 143.
- Ripetizione mirata dopo diagnosi: 9 passati, 5 falliti.
- Corretta l'asserzione globale sul link, i 5 Percorsi sono passati.
- Immagini responsive: 25 passati.
- Pilot: inizialmente 2 falliti e 1 passato; dopo preparazione
  dell'interfaccia, 3 passati.
- Non dichiarata una nuova esecuzione unica tutta verde della suite standard.
- Flusso pilot interattivo finale verificato con movimento ridotto;
  il movimento normale richiede verifica separata.
- Database browser locali dedicati; produzione non usata.

## Limiti e prossimi passi
- CI completa non attestata; GitHub Actions bloccato per billing/spesa.
- Suite PHP completa e validazione MariaDB del candidato integrato
  non eseguite in questa fase.
- Nuova revisione visiva degli override dopo lo spostamento CSS.
- npm ci segnala 4 vulnerabilità: 2 high e 2 critical,
  ancora da analizzare; nessun aggiornamento automatico applicato.
- Fixture immagini generate dai test escluse dal commit.
- Tema natalizio PR #720 resta separato da questa integrazione.
- Rilascio, aggiornamento HEAD/REVISION server e integrazione su main
  non eseguiti da questo lavoro.

## Verifica successiva: movimento normale del pilot
- Corretta la fixture newsletter: newsletter_dismissed contiene una
  scadenza futura, non il timestamp corrente.
- Ripetuto il pilot con reducedMotion: no-preference:
  3 test passati, flussi interattivi a 390 e 1440 px e fallback senza JS.
- Questa verifica chiude il limite sul movimento normale indicato sopra.
- Nessuna modifica al comportamento newsletter o al codice pubblico.
- Test temporaneo rimosso; preferenza corretta conservata nel test stabile.

## Diagnosi MariaDB e fusi — 17 novembre 2026
- Candidato esaminato: 63474e5c3945ac699321ed19845aa2f1d9e5124e.
- Directory isolata: /home/xkairust/kairus_validation/reconcile-63474e5-TCF9F3.
- MariaDB 11.4.13, PHP 8.4.27, database test xkairust_pv621f6.
- Configurazione originale: 350 test, 1382 asserzioni, 1 errore
  sull'inserimento di un TIMESTAMP durante il salto di ora primaverile.
- Variante diagnostica con timezone +00:00 nella sola connessione mariadb:
  350 test superati, 1384 asserzioni.
- Questo risultato non certifica il candidato originale invariato.
- Il live usa invece il driver mysql, app UTC e sessione database SYSTEM.
- I confronti di sola lettura mostrano epoch invariati ma rappresentazioni
  diverse di una o due ore per le date campionate.
- TIMESTAMP presenti anche in storico, comunicazioni, consensi e statistiche.
- Nessuna modifica al database pubblico o al suo fuso globale.
- La ricorrenza Natale ID 1 risulta ancora disabilitata.

### Intervento separato sui fusi
Prima di qualsiasi cambio live:
1. Stabilire per ciascun campo se preservare l'istante effettivo oppure
   l'orario editoriale previsto; non applicare uno spostamento indiscriminato.
2. Provare su ripristino isolato di un backup, considerando ora legale,
   pubblicazioni future, storico e scadenze.
3. Verificare entrambe le connessioni mysql e mariadb e i relativi test.
4. Preparare confronto prima/dopo, backup e rollback coordinato codice/dati.
5. Riconfermare gli orari Natale prima dell'abilitazione.

La correzione dei fusi non è inclusa automaticamente nel rilascio #721.
La validazione MariaDB equivalente alla configurazione live resta aperta.

## Suite PHP estesa — 18 novembre 2026

Esecuzione locale Windows, PHP 8.4.6, SQLite in memoria:
- 5427 test, 20271 asserzioni, 55 skipped, exit code 0.
- Nessun errore o fallimento nella selezione eseguita.
- I 55 test saltati non sono dichiarati verificati.
- Log locale: phpunit-final-pass-20261118-074054.log.

Escluse dalla sola esecuzione Windows tre classi, verificate
separatamente su Linux nella copia isolata reconcile-63474e5-TCF9F3:
- PublicAssetDriftDetectorTest: 17 test, 48 asserzioni.
- DeployAssetDriftReportCommandTest: 6 test, 8 asserzioni.
- ReleaseRegistryTest: 11 test, 32 asserzioni.
- Tutte superate; problemi Windows su permessi Unix e creazione symlink.
- La copia Linux conserva la variante diagnostica UTC descritta sopra:
  questi risultati non chiudono la validazione equivalente al live.

Correzioni ai soli test:
- ArticlesIndexTest attende il fallback SVG esistente, anziché il JPG.
  Classe verificata: 22 test, 57 asserzioni.
- EditorialOpportunityDecisionServiceTest imposta esplicitamente
  brand_terms=['kairus'] nella prova brand.
  Classe verificata: 5 test, 11 asserzioni.
- Nessuna modifica alla configurazione o al codice pubblico.

La verifica estesa locale è completata con le esclusioni e gli skipped
indicati. Non equivale a CI completa o a una suite MariaDB completa.
Restano aperti i limiti sui fusi, i controlli di rilascio e gli altri
debiti già documentati. Nessun merge o deploy eseguito.
