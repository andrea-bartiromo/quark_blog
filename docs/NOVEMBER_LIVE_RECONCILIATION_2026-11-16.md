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
