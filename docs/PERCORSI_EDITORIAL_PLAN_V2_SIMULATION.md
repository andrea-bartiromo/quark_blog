# Piano editoriale v2 dei nove Percorsi — simulazione di compatibilità

> Stato: analisi e simulazione locale proposta, **non applicazione editoriale**.
>
> Il piano ricevuto è un input editoriale. Non certifica lo stato del database né autorizza modifiche a contenuti, associazioni, stati, date, URL, pillar, `is_primary` o lifecycle.

## Base verificata

- codice analizzato: PR #718, commit `c4bc12f8d5c31a4845a715163cbd6bd724001789`;
- produzione dichiarata: `5fd6f6cc6655fea8b9024da6287b0f8ef7047a5b`, priva della colonna `article_content_cluster.role`;
- la migration dei ruoli non risulta applicata in produzione;
- `ContentClusterPublicSequence` include solo `step`, arresta il prefisso alla prima tappa che non soddisfa `Article::published()` e filtra gli approfondimenti singolarmente con la stessa policy;
- `Article::published()` richiede sia `status = published` sia `published_at <= now()`: una voce ancora `scheduled` resta esclusa anche oltre l'orario previsto;
- `ContentClusterLifecycleReconciler` porta un Percorso da `updating` a `complete` quando tutte le **tappe già configurate** appartengono al prefisso pubblico. Non conosce tappe pianificate ma non ancora associate.

## Esito del punto critico: lifecycle

Il piano richiede inserimenti futuri in posizione centrale per IA spiegata, Spazio e Salute e corpo. Associarli ora come `step` bloccherebbe le tappe pubbliche successive; lasciarli non associati evita quel blocco, ma il reconcile periodico può concludere prematuramente il Percorso.

| Percorso | Tappe future non associabili ora senza gap | Effetto del codice attuale se il reconcile viene eseguito ora | Esito |
| --- | --- | --- | --- |
| IA spiegata | #51 tra #33 e #20 | le quattro tappe presenti sono un prefisso continuo; lifecycle può diventare `complete` | incompatibile |
| Spazio | #52 tra #12 e #24; #48 tra #24 e #21 | le quattro tappe presenti sono un prefisso continuo; lifecycle può diventare `complete` | incompatibile |
| Salute e corpo | #43 tra #37 e #53; #53 terminale | le tre tappe presenti sono un prefisso continuo; lifecycle può diventare `complete` | incompatibile |
| Natura e ambiente | #45 terminale | le quattro tappe presenti sono un prefisso continuo; lifecycle può diventare `complete` | incompatibile se la chiusura deve attendere #45 |
| Energia | nessuna | la sequenza è già completa | compatibile con `complete` |
| Scienza della vita quotidiana | nessuna | la sequenza è già completa | compatibile, previa lettura dello snapshot |
| Fisica fondamentale | nessuna | la sequenza è già completa | compatibile, previa lettura dello snapshot |
| Mente e comportamento | nessuna, Percorso vuoto | `no_members`: nessuna promozione | compatibile |
| Metodo scientifico | nessuna, Percorso vuoto | `no_members`: nessuna promozione | compatibile |

### Proposta minima

**Non applicare ancora il piano parziale ai Percorsi con inserimenti futuri.** Non esiste, nella #718, un modo sicuro per rappresentare una tappa pianificata ma non associata senza far concludere automaticamente il lifecycle; una tappa associata in posizione centrale produrrebbe invece il gap pubblico vietato dal piano.

La soluzione minima da decidere prima di qualsiasi applicazione è una regola editoriale esplicita, non un nuovo stato automatico:

1. lasciare quei Percorsi invariati fino alla pubblicazione effettiva della prima tappa centrale;
2. al momento della pubblicazione, ripetere snapshot e simulazione, associare transazionalmente la tappa, posizioni e raccordi leggibili;
3. riesaminare manualmente il lifecycle prima e dopo ciascun inserimento; non considerare `complete` una conferma del piano;
4. valutare separatamente se il progetto debba introdurre in futuro un metadato editoriale esplicito per una chiusura manuale. Non è incluso nella #718.

Questa proposta non crea stati, scheduler, override o riordini automatici.

## Simulazione con data congelata

La simulazione deve usare fixture SQLite derivate soltanto dagli identificatori e dalle date del piano. Le liste “ora” qui sotto sono l'input editoriale del piano, non una lettura di produzione.

| Percorso | Prefisso step iniziale simulato | Tappe non esposte / da non associare ancora | Approfondimenti pubblici, se la policy li ammette | Pillar visibile | Primary e copertura | Lifecycle atteso dal codice |
| --- | --- | --- | --- | --- | --- | --- |
| IA spiegata | 13 → 33 → 20 → 14 | #51 fino a pubblicazione effettiva | 9, 1, 17, 34, 5, 47, singolarmente | #13 | le cinque tappe proposte richiedono verifica; gli approfondimenti non coprono | **complete prematuro: blocco** |
| Spazio | 12 → 24 → 21 → 18 | #52 e #48 fino a pubblicazione effettiva | 11, 23, 31, 4, 42, 46, 49 | #12 | #23 è approfondimento qui e tappa/primary proposto in Fisica | **complete prematuro: blocco** |
| Energia | 41 → 27 → 6 → 2 → 30 | nessuna | #54 | #41 | tappe proposte primary; verificare snapshot | `complete`, da preservare |
| Salute e corpo | 29 → 26 → 37 | #43, #53 fino a pubblicazione effettiva | #3, #22 | #29 | approfondimenti non producono copertura | **complete prematuro: blocco** |
| Natura e ambiente | 8 → 40 → 16 → 28 | #45 fino a pubblicazione effettiva | #55 | #8 | verificare snapshot | **complete prematuro se #45 deve essere attesa** |
| Scienza della vita quotidiana | 15 → 19 → 25 → 39 → 32 | nessuna | #50 | #15 | #15 e #19 sono primary proposti qui | compatibile, previa verifica |
| Fisica fondamentale | 23 → 35 → 36 → 19 → 15 | nessuna | #38, #44 | #23 | #19 e #15 sono tappe ma non primary proposti qui | compatibile, previa verifica |
| Mente e comportamento | — | nessuna; candidati non sono associazioni | — | nessuno | nessuna nuova copertura | `no_members`; attivazione invariata: 2027-04-05 16:00 Europe/Rome |
| Metodo scientifico | — | nessuna | — | nessuno | nessuna nuova copertura | `no_members`; attivazione invariata: 2027-06-10 16:00 Europe/Rome |

Dopo le pubblicazioni previste, una voce entra nella sequenza soltanto se ha realmente stato `published` e data efficace. La sola data raggiunta con stato `scheduled` non è sufficiente. Il piano finale può quindi diventare, dopo decisione esplicita e verifica, rispettivamente:

- IA spiegata: 13 → 33 → 51 → 20 → 14;
- Spazio: 12 → 52 → 24 → 48 → 21 → 18;
- Salute e corpo: 29 → 26 → 37 → 43 → 53;
- Natura e ambiente: 8 → 40 → 16 → 28 → 45.

## Transizioni

Le transizioni definitive verso #51, #52, #48, #43, #53 e #45 **non vanno applicate prima** che la destinazione sia leggibile nel prefisso pubblico. Nello stato iniziale, usare soltanto i raccordi intermedi elencati nel piano tra tappe già leggibili; l'ultima tappa del prefisso non deve avere un raccordo verso una destinazione nascosta.

La #718 separa correttamente gli approfondimenti: il loro `transition_text` non entra nella lettura guidata. Non viene introdotta alcuna automazione di riordino o di promemoria.

## Primary, navigazione e copertura

`is_primary` è globale per articolo e indipendente dal ruolo. Il piano è tecnicamente esprimibile, ma richiede la lettura di uno snapshot aggiornato prima di modificare qualsiasi riga.

- GPS #15 e orologi atomici #19 sono tappe in entrambi Scienza della vita quotidiana e Fisica fondamentale. Il piano propone primary in Scienza e non-primary in Fisica: se lo snapshot attuale differisce, spostare il primary è una decisione editoriale esplicita, non una conseguenza del ruolo.
- Relatività speciale #23 è approfondimento in Spazio e tappa primary proposta in Fisica: è compatibile. La navigazione seleziona solo membership `step`, quindi l'associazione di approfondimento non può produrre “Tappa N di M”.
- Un approfondimento che resti primary non soddisfa la copertura delle tappe: health e audit lo lasciano correttamente come lacuna. Non aggiungere tappe fittizie per azzerare il warning.
- La card pubblica mostra il pillar solo se è nel prefisso pubblico; tutti i pillar proposti sono la prima tappa del piano, ma ciò va verificato contro stato e associazioni effettive.

## Piano operativo futuro — non eseguibile

1. prendere un nuovo snapshot read-only di Percorsi, pivot, lifecycle, primary, pillar, stati e date;
2. eseguire la simulazione SQLite con l'orologio congelato e confrontarla con lo snapshot;
3. verificare backup ripristinabile e il manifest della release candidata;
4. per un Percorso senza incompatibilità lifecycle, applicare in una transazione controlli sullo stato atteso, quindi ruoli, posizioni, pillar e transizioni già leggibili;
5. controllare sequenza pubblica, navigazione, conteggi, ItemList, coverage, warning e lifecycle; nessun invio o notifica;
6. per i Percorsi con inserimenti centrali, fermarsi fino alla decisione sul lifecycle descritta sopra;
7. dopo l'approvazione, verificare pubblicamente le sole superfici coinvolte.

Rollback dei dati editoriali, rollback del codice e rollback dello schema restano distinti. Il rollback del codice/schema è disciplinato da `CONTENT_CLUSTER_MEMBERSHIP_ROLES_V1.md`; non rimuovere il ruolo se esistono `further_reading`. Nessuno script di scrittura è pronto o incluso.

## Prerequisiti al rilascio

- CI completa disponibile e superata; la CI non è stata avviata né ripetuta per il blocco billing/spesa;
- migration della #718 applicata prima del codice che legge `role`;
- snapshot corrente e backup verificato;
- decisione esplicita sul lifecycle dei quattro Percorsi bloccati;
- verifica editoriale di #15, #19 e #23, incluse le membership primary correnti;
- verifica di stato/data effettivi prima di ogni transizione e collegamento;
- approvazione editoriale separata dell'applicazione dei nove Percorsi.

## Follow up del 13 novembre 2026

La simulazione sopra descrive il limite del codice precedente. Il follow-up
introduce `content_clusters.completion_mode`, senza applicare il piano:

- `automatic`: comportamento storico, default per tutte le righe esistenti;
- `editorial`: nessuna promozione automatica da updating a complete. La
  redazione conclude esplicitamente quando considera finita la sequenza.

Il campo non è un terzo stato del Percorso e non modifica la visibilità.
Un Percorso già concluso non viene riaperto. Un valore sconosciuto non
può autorizzare una conclusione automatica.

Dopo un eventuale rilascio validato, il piano dati dovrà includere la scelta
editoriale per IA spiegata, Spazio e Salute e corpo mentre attendono tappe
centrali non associate. Per Natura e ambiente, la scelta dipende dal piano:
una tappa futura terminale può già restare associata senza nascondere le
precedenti; se si sceglie di lasciarla non associata e attendere comunque
la sua uscita prima della chiusura, usare la modalità editoriale.
Energia può restare complete; nessuna riapertura automatica è prevista.
I due Percorsi vuoti programmati mantengono date, associazioni e lifecycle.

Quando le tappe diventano realmente pubbliche, ripetere snapshot e
simulazione prima dell'inserimento nelle posizioni approvate. Non usare
approfondimenti fittizi o bozze segnaposto per controllare il lifecycle.
Quando tutte le tappe previste sono inserite, la redazione può scegliere
complete oppure tornare esplicitamente alla modalità automatic: non
esiste un passaggio automatico da editorial ad automatic.

Il reconciler usa un aggiornamento condizionato da stato updating e
modalità automatic: una scelta editorial salvata mentre viene calcolato
il prefisso impedisce la promozione. Il risultato concurrent_change non
registra una promozione riuscita. Questo non risolve ogni possibile
modifica concorrente alle associazioni: lo snapshot e la transazione del
futuro piano dati restano necessari.

### Baseline verificata prima del follow up

Commit `9241c7e41296dde0fc841d425d3884437bde7eb8`, Windows isolato,
SQLite in-memory e mailer array:

- 61 test passati, 311 assertion; nessun warning riportato;
- Pint PASS sui 22 file PHP della PR;
- diff PR PASS e checkout pulito.

Questa baseline comprende il test che riproduce la chiusura di un Percorso
con futura tappa non associata. Quel caso resta corretto per automatic;
i nuovi test devono verificare il comportamento alternativo editorial.

### Verifiche del follow up ancora richieste

PHP/Pint non disponibili nell'ambiente di modifica. Nuovi test aggiunti,
non dichiarati eseguiti: default automatic, apertura editoriale con tappe
pubbliche successive preservate, comando ripetibile, chiusura manuale,
validazione admin, update senza campo, ritorno automatic esplicito,
modalità anomala, cambio di modalità durante il calcolo, Percorsi vuoti
programmati e migration up/down.

Nel checkout locale isolato, aggiungere al filtro precedente:

```powershell
php artisan test --filter='ContentClusterCompletionModeTest|ContentClusterCompletionModeMigrationTest|ContentClusterLifecycleTest|ContentClusterMembershipRoleTest|ContentClusterMembershipRoleMigrationTest|ContentClusterAdminTest|ContentClusterPublicTest|ArticlePathNavigationTest' --display-warnings
```

La prova del cambio intercalato usa un mock controllato, non dimostra una
concorrenza multi-processo MariaDB. Rimangono verifica visuale del form,
CI completa e tutte le verifiche del futuro piano dati. Nessun merge,
deploy, migration reale, riclassificazione o invio eseguito.
