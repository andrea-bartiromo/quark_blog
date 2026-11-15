# Rilascio manuale Percorsi e categorie — 15 novembre 2026

## Stato del rilascio
- Rilascio selettivo manuale autorizzato dall’utente.
- GitHub Actions bloccato per fatturazione/spesa; CI completa non eseguita.
- Nessun merge su main eseguito durante questi interventi.
- HEAD e REVISION live restano sulla base 5fd6f6cc6655fea8b9024da6287b0f8ef7047a5b.
- Il codice live include modifiche successive da riconciliare prima del prossimo deploy.
- Branch: fix/percorsi-roles-validation.
- Ultimo commit delle rifiniture: 24ae0738ca93ddb4b2b8ef357a26a1971c0721bc.
- I metadati SEO live delle categorie sono stati conservati; il branch contiene anche modifiche SEO precedenti non installate.

## Percorsi
Installati 19 file selezionati dal candidato ee621f6.
Aggiunte role nelle associazioni e completion_mode nei Percorsi.
Migrazioni provate su ripristino isolato del backup e poi applicate in produzione.
Confronti dei dati preesistenti superati.
Suite mirata MariaDB: 75 test superati, 380 asserzioni.

| Percorso | Sequenza associata | Tappe pubbliche | Approfondimenti pubblici |
|---|---|---:|---:|
| IA spiegata | 13 → 33 → 20 → 14 | 4 | 5 |
| Spazio | 12 → 24 → 21 → 18 | 4 | 5 |
| Energia | 41 → 27 → 6 → 2 → 30 | 5 | 0 |
| Salute e corpo | 29 → 26 → 37 | 3 | 2 |
| Natura e ambiente | 8 → 40 → 16 → 28 → 45 | 4 | 0 |
| Scienza della vita quotidiana | 15 → 19 → 25 → 39 → 32 | 5 | 0 |
| Fisica fondamentale | 23 → 35 → 36 → 19 → 15 | 5 | 1 |

Conteggi verificati al momento del rilascio.
IA, Spazio e Salute: conclusione editoriale, stato updating.
Energia, Vita quotidiana e Fisica: conclusione automatica, stato complete.
Natura: conclusione automatica, stato updating; articolo 45 ancora non pubblico.
Articoli scollegati conservati; date di pubblicazione conservate.
Percorsi futuri Mente e comportamento e Metodo scientifico invariati.
Tutte e sette le pagine hanno restituito HTTP 200.
Conteggi pubblici verificati tramite ContentClusterPublicSequence.
File del pilot microonde verificati invariati durante il rilascio Percorsi.

## Approfondimenti e categorie
- Approfondimenti compatti con miniature e paginazione da sei elementi.
- Navigazione nascosta quando basta una pagina.
- Sequenza guidata, tempo di lettura e canonical conservati.
- Test mirati paginazione e regressioni pubbliche: 22 superati, 175 asserzioni.
- Categorie: sole frecce disponibili, etichette accessibili e colori Kairus.
- Spazio sotto la paginazione e sotto Continua a esplorare.
- Pannello bianco, bordo salvia e angoli arrotondati.
- Hash del contenuto aggiunto all’URL del solo editorial-system.css.
- CSS sincronizzato anche nella document root public_html.
- Compilazione Blade e controlli diff superati.
- Aspetto finale confermato dall’utente.

Commit: 6545bbf, 132fc31, 6d60313, 24ae073.

## Backup
Directory principale:
 /home/xkairust/kairus_deploy_backups/percorsi-ee621f6-HhlbTY

Dump pre-migrazione nella sottodirectory database:
 mariadb-65914b7dd02ebeda-20261114T195806Z-pre-migration-ee621f67859c-9b1a35a6639149dd.sql

SHA-256:
 c83ecaf3ec5db65e93c65748c0dbca9f9099271d2456bb53725b70b787850ef2

Snapshot editoriali nella directory principale:
- ia-before-editorial-plan-20261114-200637-dc4a86.json
- spazio-before-editorial-plan-20261115-102913-3c0295.json
- all-paths-before-editorial-plan-20261115-103207-b04803.json

Backup delle rifiniture:
- /home/xkairust/kairus_deploy_backups/further-reading-6545bbf-Q2cEYl
- /home/xkairust/kairus_deploy_backups/category-132fc31-XAWX72
- /home/xkairust/kairus_deploy_backups/category-6d60313-DBuiQz
- /home/xkairust/kairus_deploy_backups/editorial-24ae073-ywIHVU

I rollback delle rifiniture ripristinano il singolo intervento.
Il vecchio rollback del codice Percorsi è bloccato dai ruoli e dalle modalità
editoriali introdotti: occorre un piano compatibile per i dati.
Gli snapshot editoriali richiedono una procedura esplicita di ripristino.

## Attività residue
- Riconciliare repository, PR e stato live prima del prossimo deploy.
- Rivalutare alla pubblicazione gli articoli IA 51, Spazio 48 e 52, Salute 43 e 53.
- Completare la transizione Natura 28 → 45 quando la tappa diventa pubblica.
- Gestire i database di validazione quando non più necessari.
- Riprendere la roadmap leggendo tracking e documenti v21 aggiornati.
