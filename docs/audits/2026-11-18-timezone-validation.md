# Fusi orari: validazione isolata — 18 novembre 2026

## Stato e provenienza delle evidenze

Resoconto delle esecuzioni guidate effettuate dall'utente via SSH e dei
risultati restituiti in sessione. Non è un deploy né una certificazione CI.
Branch di consolidamento prima di questo documento:
`2a3f951c4309958a47ba4abcbb99ca72c10fd881`, PR draft #721.
Il lavoro natalizio #720 resta separato.

Codice della prova server:
`/home/xkairust/kairus_validation/reconcile-63474e5-TCF9F3`,
candidato originario `63474e5c3945ac699321ed19845aa2f1d9e5124e`.
Questa copia conserva la modifica diagnostica della connessione mariadb
già documentata; la nuova prova applicativa usa invece il driver mysql
con timezone UTC impostata nel solo processo. Non è una nuova prova
integrale dell'HEAD corrente della #721.

## Diagnosi

Produzione rilevata: app UTC, driver mysql, sessione database SYSTEM,
server con ora civile italiana e campi temporali di tipo TIMESTAMP.
Le connessioni mysql e mariadb del candidato non dichiarano timezone.
Il form articoli converte Europe/Rome in UTC; il cast Eloquent interpreta
i valori letti nel fuso dell'app. I confronti SQL dello scheduler passano
now() alla stessa connessione.

Una stringa UTC inserita in un TIMESTAMP con sessione SYSTEM viene
interpretata come ora civile del server. I campioni mostrano un istante
memorizzato anticipato rispetto a quello editoriale desiderato.
Questo non dimostra, da solo, una pubblicazione live anticipata: confronti
SQL e letture applicative possono compensare in parte il disallineamento.
Cambiare soltanto la connessione può cambiare tale comportamento.

## Prova sintetica su tabella temporanea

Database test xkairust_pv621f6; nessun dato applicativo modificato.
Date generate con DateTimeImmutable Europe/Rome, poi serializzate UTC.

| Caso | Sessione SYSTEM | Sessione +00:00 |
| --- | --- | --- |
| 19 novembre 2026, 15:30 Roma | Epoch anticipato di 3600 secondi | Epoch atteso |
| 5 aprile 2027, 16:00 Roma | Epoch anticipato di 7200 secondi | Epoch atteso |
| 1 dicembre 2026, 00:00 Roma | Epoch anticipato di 3600 secondi | Epoch atteso |
| 29 marzo 2026, 04:30 Roma, serializzato come 02:30 UTC | SQLSTATE 22007, codice 1292 | Epoch atteso |

La 02:30 serializzata viene interpretata da SYSTEM come ora locale
inesistente nel salto primaverile. La tabella temporanea è stata rimossa.

## Backup e ripristino isolato

Backup V2 creato dal live senza modifica dei dati applicativi:
- Directory privata:
  /home/xkairust/kairus_validation/timezone-backup-20261118-112220-6a50899a
- Artefatto:
  mariadb-65914b7dd02ebeda-20261118T112220Z-periodic-f2a5493732e806aa.sql
- SHA256:
  ec7231c8a733728b71098ec837a8c92f5181cf8d59029804bf4c007cafe6939e
- Dimensione: 4153248 byte.
- Validazione iniziale: basic-sql-validated; nessun warning.
- Destinazione dedicata di ripristino: xkairust_tz1811.
- Utente dedicato con privilegi sulla sola destinazione, credenziali
  conservate sul server in file privato fuori da Git e document root.

Prima dell'importazione: checksum verificato, identità e destinazione
vuota controllate; dump controllato per gestione/selezione di database
e oggetti eseguibili rilevabili dalla scansione del comando.
Importazione terminata: 81 tabelle, 55 articoli, una ricorrenza stagionale.
La scansione preventiva non è un parser SQL completo; il perimetro
principale è l'utente dedicato al database di ripristino.

Sette controlli sui campioni sono passati:
epoch articolo #44, Percorsi #7/#8/#9, inizio/fine Natale #1,
ricorrenza disabilitata. Il confronto non certifica ogni riga ripristinata.

## Trattamento proposto delle programmazioni future

Preservare l'orario editoriale approvato, correggendo l'istante memorizzato
insieme all'uso di una connessione UTC. Non è una conversione già
applicata in modo permanente.

| Campo / record | Obiettivo civile | Variazione epoch proposta |
| --- | --- | --- |
| articles.published_at, ID 44–56, 13 programmati | Date CMS attuali, 15:30 Europe/Rome | +3600 secondi |
| content_clusters.publish_at, ID 8 | 5 aprile 2027, 16:00 Europe/Rome | +7200 secondi |
| content_clusters.publish_at, ID 9 | 10 giugno 2027, 16:00 Europe/Rome | +7200 secondi |
| seasonal_themes.starts_at, ID 1 | 1 dicembre 2026, 00:00 Europe/Rome | +3600 secondi |
| seasonal_themes.ends_at, ID 1 | 7 gennaio 2027, 00:00 Europe/Rome escluso | +3600 secondi |

Il Percorso storico #7 è escluso dagli aggiornamenti.
Le variazioni sono specifiche dei campioni e dei relativi calendari:
non costituiscono una regola generale +1/+2 ore per ogni TIMESTAMP.

## Prova SQL transazionale

Sulla sola copia xkairust_tz1811:
- Tre tabelle verificate InnoDB.
- Controllo degli epoch iniziali prima degli UPDATE.
- Tutti i 17 valori corretti temporaneamente.
- Confronti SQL <= verificati un secondo prima, alla soglia e dopo.
- Rollback eseguito.
- Fingerprint dell'intero contenuto delle tre tabelle, ordinato per ID,
  identico prima e dopo.
- Risultato: 17 valori verificati, rollback true, errore null.

Questa verifica non esegue il comando di pubblicazione e non testa tutte
le altre tabelle.

## Prova applicativa isolata

Ambiente testing con credenziali impostate prima del bootstrap,
assenza di cache config verificata, driver mysql e sessione effettiva
+00:00 controllati. Cache, sessioni e mail configurati array.
Nessun server web, scheduler, worker o comando di pubblicazione avviato.
Non è una certificazione generale dell'assenza di qualunque effetto
possibile dei provider: la prova usa soltanto il percorso descritto.

Risultato: **118 controlli superati**, errore null,
rollback delle tre tabelle identiche true.

Copertura:
- Aggiornamento temporaneo dei 13 articoli scheduled con controllo
  dell'epoch iniziale e del numero di righe interessate.
- Article::publishedAtForEditors(): orario atteso per i 13 articoli.
- Article::scheduledAtFromEditorialInput(): istante coerente.
- Predicato SQL di selezione delle pubblicazioni dovute prima, alla
  soglia e dopo; confronto Carbon isFuture prima e dopo.
- Aggiornamento temporaneo dei due campi dei Percorsi estivi:
  non certifica ogni scope o controller pubblico dei Percorsi.
- Resolver stagionale: assenza del tema quando disabled; presenza
  all'inizio incluso e durante, assenza prima e alla fine esclusa/dopo.
- Ricorrenza #1 abilitata solo nella transazione del database isolato
  per provare il resolver; nessuna abilitazione nel database live.
- Clock di prova ripristinato e transazione annullata.

Non sono stati esercitati il comando completo PublishScheduledArticles
con tutti i suoi effetti, richieste HTTP admin, invii o job.
Il controllo del metodo usato dall'admin non equivale a una nuova prova
browser del form.

## Storico e altri timestamp: decisione ancora aperta

L'inventario live include TIMESTAMP anche in revisioni, attività,
statistiche, consensi, comunicazioni, token e scadenze.
Il solo mantenimento degli epoch preserva gli istanti del database,
ma cambiando sessione può cambiare la loro interpretazione applicativa
e visualizzazione. Il mantenimento delle vecchie stringhe applicative
cambierebbe invece gli epoch: non è una scelta neutra.

Prima di una modifica live:
1. Classificare i campi per dominio: istante osservato, orario editoriale,
   scadenza o dato derivato; individuare gli scrittori e le fonti disponibili.
2. Proporre per ciascuno la regola da preservare e motivare le eccezioni.
   Non dedurre il momento reale di un evento dal solo TIMESTAMP ambiguo.
3. Provare sul ripristino anche storico, intervalli a cavallo della
   mezzanotte, ora legale, filtri, scadenze e riconciliazioni collegate.
4. Preparare un piano applicabile una sola volta con controllo
   dell'identità DB, precondizioni e log prima/dopo per campo.
5. Provare rollback coordinato di codice e dati su una copia. Il rollback
   transazionale di questa sessione non è un rollback di un deploy
   già committato con nuove scritture concorrenti.
6. Prevedere una finestra controllata per impedire scritture con
   convenzioni diverse durante la transizione.
7. Validare configurazione mysql e mariadb, persistente e in cache,
   sul candidato finale. Nessun SET GLOBAL time_zone.
8. Riconfermare orari e stato disabled di Natale prima di qualsiasi
   decisione distinta di rilascio e abilitazione.

## Limiti e stato finale

- Nessuna correzione di config/database.php nel repository distribuita.
- Nessuna conversione permanente dei 17 campi sul ripristino.
- Nessuna modifica di dati, timezone globale o connessione live.
- PR #721 ancora draft; CI completa non attestata.
- La prova non chiude lo storico né autorizza un cambio globale.
- Conservare dump, metadata, credenziali private e copia di validazione;
  non esporre un'applicazione web al database ripristinato.
- Fonte tecnica precedente:
  docs/NOVEMBER_LIVE_RECONCILIATION_2026-11-16.md.
- Calendario:
  docs/EDITORIAL_CALENDAR_RECONCILIATION_2026-11-18.md.
- Natale e sua procedura: PR #720, separata.

## Pulizia disco eseguita nella stessa sessione

Rimossi soltanto:
- Tre archivi di trasferimento gia estratti: circa 367 MB.
- Vendor delle due vecchie validazioni pilot-6716e51 e percorsi-ee621f6:
  circa 170 MB, dopo controllo dell'indipendenza del vendor attuale.
- 262 immagini duplicate nelle vecchie validazioni, confrontate per
  percorso e SHA256 con la copia attuale: 236,78 MB di contenuto.
- Cache scaricamenti Composer: circa 29 MB.

Le due vecchie copie non sono piu eseguibili senza reinstallare vendor;
le loro immagini rimosse restano nella copia attuale. Non usare i loro
vecchi percorsi vendor/autoload.php nei prossimi comandi.
Codice, log e credenziali delle vecchie copie conservati.
Backup e file live non eliminati. Recupero complessivo indicativo:
circa 803 MB; du finale della home 1004M.
Manifest conservati sul server:
removed-transfer-archives-YhaP4v.txt e
removed-duplicate-images-20261118-115819-e447da.json,
entrambi sotto /home/xkairust/kairus_validation.


## Estensione dell'inventario: categorie e revisioni — 18 novembre

La successiva lettura della copia ripristinata ha individuato:
- categories #8 mente-comportamento: scheduled, is_active=1,
  published_at UTC 2027-04-05 12:00:00, epoch 1806926400;
- categories #9 scienza-metodo: scheduled, is_active=1,
  published_at UTC 2027-06-10 12:00:00, epoch 1812628800.

Le categorie hanno gli stessi istanti dei due Percorsi futuri.
La proposta che preserva le attivazioni alle 16:00 Europe/Rome deve
includerle, portando a 19 i valori futuri principali (prima erano 17).
I due valori aggiuntivi non sono ancora coperti dalla prova applicativa
dei 118 controlli descritta sopra. Status e is_active devono restare
invariati nella conversione; verificare scopePubliclyVisible e
isPubliclyVisible prima, alla soglia e dopo.

### Revisioni e ripristino editoriale

ArticleRevisionService::restore copia published_at dalla revisione
all'articolo, oltre a status e altri campi; registra inoltre snapshot
e activity log. Una revisione puo quindi ripristinare una programmazione.
Non eseguire restore reale solo per ispezionare le date.

Nella copia risultano 32 revisioni con published_at valorizzato:
- 11 con data futura al momento della ricognizione, tutte scheduled
  e con lo stesso epoch dell'articolo corrente scheduled;
- 21 con data non futura. Cinque fra queste conservano una data diversa
  da quella dell'articolo corrente: revisioni #28 (articolo #1),
  #11 (articolo #11), #12 (articolo #16), #29 (articolo #26),
  #30 (articolo #39).

Gli 11 record futuri appartengono a nove articoli distinti:

| Articolo | Revisioni |
| --- | --- |
| 44 | 10 |
| 45 | 20, 21 |
| 46 | 22 |
| 47 | 23 |
| 48 | 24 |
| 49 | 25, 26 |
| 50 | 27 |
| 51 | 35 |
| 54 | 36 |

Per preservare l'orario editoriale dopo il cambio di connessione, la
proposta deve considerare anche questi 11 published_at con precondizione
sull'epoch iniziale, non soltanto i 13 articoli correnti.
Sono valori di snapshot, non 11 nuove pubblicazioni da programmare.

Non sostituire published_at di ogni revisione con quello dell'articolo
attuale. Le cinque differenze storiche sono evidenze da conservare.
La decisione su come interpretare e rappresentare lo storico resta
aperta; questa ricognizione non autorizza a convertire tutte le revisioni.

### Altri campi selezionati

Sulla copia, alla rilevazione:
- comm_campaigns.scheduled_at: nessun valore;
- communication_deliveries.claimed_at/sent_at: nessun valore;
- comm_sends.queued_at: 13 valori, nessuno futuro;
- newsletter_consent_events.occurred_at: 16 valori, nessuno futuro;
- newsletter_reconfirmations: 3 sent_at, 3 expires_at, un confirmed_at,
  nessuno futuro;
- comm_subscribers.confirmed_at/unsubscribed_at e
  content_cluster_subscribers.unsubscribed_at: nessun valore;
- seasonal_themes.manual_disabled_at: nessun valore.

Il conteggio dei valori futuri non certifica lo stato operativo delle
entita o la completa assenza di scadenze attive. La ricerca ha selezionato
nomi di colonne timestamp/datetime: non copre scadenze in epoch interi,
JSON, altri nomi, cache o sessioni. Per i datetime il confronto non
dimostra una semantica epoch. I dati sono quelli del backup, non una
nuova ricognizione live.

### Prossima prova delimitata

Due categorie e 11 date di revisione: 13 valori aggiuntivi da verificare
in transazione isolata, con annullamento e fingerprint prima/dopo.
Non dichiarata eseguita in questo documento. Il totale proposto diventa
19 valori futuri principali piu 11 valori di snapshot; rimangono 17
valori e 118 controlli effettivamente provati nella fase precedente.


## Esito della prova aggiuntiva — 18 novembre

Esecuzione dell'utente sul ripristino xkairust_tz1811, codice nella copia
reconcile-63474e5-TCF9F3, driver mysql e sessione +00:00:
- 13 valori aggiuntivi verificati: due date categorie e 11 date revisioni;
- 51 controlli superati, errore null;
- fingerprint delle intere tabelle categories, article_revisions e articles
  identico prima e dopo il rollback.

La prova ha verificato:
- precondizioni su identita DB, motore InnoDB, ID, slug, stato, is_active
  e valore iniziale dei timestamp delle categorie;
- visualizzazione editoriale delle categorie alle 16:00 Europe/Rome;
- scopePubliclyVisible e isPubliclyVisible un secondo prima, alla soglia
  e un secondo dopo le due attivazioni;
- precondizioni su revisione, articolo associato, stato e timestamp;
- cast delle 11 date convertite e assegnazione a un Article non salvato,
  con visualizzazione alle 15:30 Europe/Rome;
- altre revisioni invariate anche durante la transazione;
- tutti gli articoli invariati anche durante la transazione.

Non e stato invocato ArticleRevisionService::restore: non sono coperti
da questa prova snapshot automatico, activity log, observer o altri
effetti del ripristino completo. Nessun invio o pubblicazione eseguito.

Le due prove applicative contano 118 + 51 = 169 controlli, in esecuzioni
separate, su 30 valori distinti proposti: 19 valori futuri principali
e 11 date di snapshot. Non sono 169 test PHPUnit ne una singola prova
atomica di tutti i 30 aggiornamenti. Entrambe hanno annullato le scritture.
La fase dei confronti mirati e conclusa nel perimetro indicato; nessun
file di configurazione live o dato permanente e stato modificato.
Restano aperti classificazione dello storico, scadenze non coperte
dall'inventario selettivo e preparazione di codice/piano di conversione
e rollback distribuibili. Non autorizza un cambio UTC globale.
