# Temi stagionali

Il tema pubblico è calcolato a ogni richiesta in `Europe/Rome`: non esiste un cron, né uno stato “attivo” da mettere in cache.

## Configurazione operativa

Un editor usa `/admin/temi-stagionali` per creare o aggiornare una ricorrenza dal catalogo consentito. La configurazione è disabilitata per default. Per Natale 2026 impostare:

- inizio: `2026-12-01 00:00:00` Europe/Rome;
- fine: `2027-01-07 00:00:00` Europe/Rome;
- tema: `Natale sobrio`;
- abilitare soltanto dopo revisione.

I campi del form sono interpretati come orari civili `Europe/Rome` e convertiti in UTC prima della persistenza; il resolver confronta anch'esso in UTC. L'intervallo è semiaperto: inizio incluso, fine esclusa. In caso di sovrapposizione vince priorità più alta, poi inizio più recente, poi ID. La disabilitazione manuale è persistente e prevale sulla finestra temporale; per riattivare si salva la configurazione rimuovendo il blocco manuale.

## Implementazione natalizia

Quando il resolver seleziona `christmas`, il layout pubblico aggiunge:

- un perimetro **“Carta e stampa”**: l'header resta bianco e leggibile, con una firma minima verde/oro; ticker e navigazione non ricevono decorazioni sovrapposte;
- una sola testata editoriale compatta di **edizione speciale**: cornice verde abete, oro e rosso attenuato, campo avorio, titolo **“Il Natale della curiosità”** e botanica stampata ai margini. Non contiene offerte, countdown o promessa di contenuti stagionali;
- un footer scuro come pagina di chiusura dell’edizione, con cornice stampata verde/rosso/oro.

La scelta è condivisa dal layout pubblico: Home, articoli, categorie, Percorsi, ricerca e pagine statiche ricevono il medesimo perimetro stagionale. Il contenuto editoriale interno di tali superfici non viene riscritto dal tema.

La fascia e le decorazioni non sono renderizzate con il tema normale. La presentazione `christmas` dichiara esplicitamente `editorial_band`; la vista usa quel dato risolto dal catalogo, quindi una futura presentazione non riceverà la fascia senza opt-in esplicito. La fascia è presente anche nella preview editor autorizzata, perché la preview passa dallo stesso resolver. Avviata dalla pagina admin, la preview è memorizzata soltanto nella sessione dell’editor: resta quindi visibile durante la navigazione fra Home, articoli, categorie, Percorsi, ricerca e pagine statiche, ma non viene aggiunta agli URL pubblici e non è visibile alle richieste anonime. Il controllo discreto «Esci dall’anteprima» svuota esplicitamente quella sessione. Gli elementi ornamentali sono pseudo-elementi con `pointer-events: none`; le stelle della fascia sono `aria-hidden`.

Il foglio `public/css/seasonal-theme-christmas.css` è un asset stagionale autonomo e viene caricato condizionalmente dal layout tramite `VersionedAsset`. Non è una sorgente dei bundle generati `public/css/public-base.css` o `public/css/public-surface.css`: non modificare questi bundle per cambiare il tema. Le loro sorgenti e la pipeline restano definite in `scripts/build-public-css.mjs`.

## Validazione prima del rilascio

La validazione locale deve includere tema normale e preview natalizia a 390, 768 e 1440 px, almeno su Home, articolo e categoria. Verificare:

- header, menu mobile, ricerca e pulsante newsletter restano raggiungibili;
- la fascia non causa overflow o sposta in modo percepibile il contenuto;
- footer, card e corpo articolo mantengono contrasto e leggibilità;
- focus da tastiera resta visibile;
- la preview resta privata per gli editor; una richiesta anonima non ottiene classe, foglio CSS o fascia natalizia;
- il normale tema non riceve alcuna decorazione natalizia.

I test di `ScheduledSeasonalThemeTest` coprono la finestra, il blocco manuale, autorizzazione e isolamento della preview, incluso il rendering condizionale della fascia. Le verifiche visive e con browser assistivo restano manuali: non sono certificate dal test PHP.

## Cache e rollback

L'anteprima richiede autenticazione editor e usa `Cache-Control: private, no-store` sia sulla richiesta iniziale sia durante la sessione di preview; non deve essere condivisa da proxy/CDN. Il tema pubblico non aggiunge una cache applicativa. Prima della pubblicazione verificare separatamente configurazione CDN/server, perché i sorgenti non certificano la configurazione di produzione.

Rollback operativo: disabilitare manualmente la ricorrenza dall'admin; è immediato alla richiesta successiva. Non occorre rimuovere la configurazione né il CSS. Se serve un rollback del codice, mantenere migration e record: il resolver gestisce l'assenza di una tabella solo come fallback di disponibilità, non come procedura di rilascio.

## Prestazioni

Il resolver esegue una sola lookup bounded su `seasonal_themes` per richiesta pubblica. Il risultato è memorizzato solo negli attributi della Request e viene condiviso dal layout e dall'head: nessuna cache persistente può ritardare inizio, fine, anteprima o blocco manuale. Le decorazioni sono statiche, senza font, immagini o richieste esterne aggiuntive.

## Consegna e approvazione manuale — 17 novembre 2026

Andrea ha dichiarato completata e approvata la verifica visiva del tema
natalizio. Questa è un'approvazione manuale dell'utente, non una verifica
eseguita dall'agente. Non sono aggiunti screenshot, misure di contrasto,
prestazioni, layout shift o attestazioni di browser assistivi non forniti.

Commit funzionale finale esaminato:
`abcd6a5e83335cf1cc7e46f0cf06de370e081858`, branch
`feat/christmas-editorial-presentation`, PR #720.
L'eventuale commit successivo di questa sezione è soltanto documentale:
il pacchetto funzionale resta fissato a questo SHA.
Le evidenze locali ricevute dall'utente sul commit funzionale sono
13 test stagionali e 72 asserzioni superati, Pint sui due file indicati
nel report e controllo diff superato. Non sono stati rieseguiti qui.

La PR #721 e il suo candidato di riconciliazione restano separati.
Questa procedura non esegue né autorizza merge, deploy o abilitazione.

### Inventario completo della PR e del pacchetto

| File | Destinazione / trattamento |
| --- | --- |
| `app/Http/Controllers/Admin/SeasonalThemeController.php` | Applicazione: gestione e avvio/uscita preview |
| `app/Http/Middleware/PreventSeasonalThemePreviewCaching.php` | Applicazione: cache privata durante la preview |
| `app/Services/SeasonalThemeResolver.php` | Applicazione: presentazione e sessione editor |
| `routes/web.php` | Applicazione: route, inclusa uscita POST dalla preview |
| `resources/views/admin/dashboard.blade.php` | Applicazione: collegamento alla gestione |
| `resources/views/layouts/app.blade.php` | Applicazione: testata e controllo uscita |
| `resources/views/components/seasonal/christmas-editorial-band.blade.php` | Applicazione: componente stagionale |
| `public/css/seasonal-theme-christmas.css` | Applicazione E copia servita `/home/xkairust/public_html/css/seasonal-theme-christmas.css` |
| `tests/Feature/ScheduledSeasonalThemeTest.php` | Validazione, non necessario nel pacchetto runtime |
| `docs/SEASONAL_THEMES.md` | Documentazione, conservare nel repository |

Sono otto file runtime; il CSS richiede due installazioni fisiche.
Nessuna migration, dipendenza o ricompilazione dei bundle generali è
aggiunta dalla PR. Il middleware deve essere già registrato nello stack
web del server: verificarlo nel confronto con la base installata,
senza dedurlo dalla sola presenza del file.

### Condizioni prima di un futuro rilascio

1. Acquisire una decisione esplicita di rilascio. CI completa non attestata;
   il blocco billing/spesa rimane un limite, non un esito positivo.
2. Confrontare gli otto file runtime del server reale con il commit
   candidato. Il server contiene modifiche selettive non descritte
   interamente da HEAD/REVISION: non sostituire alla cieca layout,
   dashboard o routes. Integrare ogni divergenza in un candidato separato,
   rieseguire le verifiche e registrare il nuovo SHA se necessario.
3. Verificare in sola lettura che la ricorrenza Natale ID 1 sia ancora
   disabilitata e non esistano altre ricorrenze abilitate che rendano
   pubblica questa presentazione. Non salvare il form per fare il controllo.
4. Risolvere il piano di cache dell'asset, descritto sotto.
5. Predisporre backup verificabile e rollback prima di sostituire i file.
   L'installazione del codice e l'abilitazione della ricorrenza sono
   due decisioni distinte: la seconda resta bloccata anche dopo un
   eventuale rilascio del codice.

### Preparazione del pacchetto, senza produzione

In un checkout del branch natalizio, verificare worktree e SHA e creare
un archivio degli otto soli file runtime con `git archive` fissato al
commit funzionale sopra. Registrare SHA256 dell'archivio e manifest;
controllare che il manifest non includa .env, credenziali, vendor,
storage o file della #721. Trasferire in un'area di staging privata
esterna alla document root e verificare SHA256 prima dell'estrazione.

Validare il pacchetto estratto, non un autoload collegato a un altro
checkout: lint PHP dei controller/middleware/resolver/routes, test
`ScheduledSeasonalThemeTest` con database isolato, verifica delle route
`admin.seasonal-themes.*`, confronto del diff e anteprima. Non usare
PHPUnit o migrazioni sul database pubblico.

### Backup e installazione futura

Applicazione: `/home/xkairust/kairus_app`.
Radice statica servita: `/home/xkairust/public_html`.

Prima della sostituzione, creare una directory privata con timestamp
sotto `/home/xkairust/kairus_deploy_backups` (umask 077). Per ciascuno
degli otto percorsi applicativi e per il CSS servito, registrare:
presenza o assenza iniziale, SHA256, permessi, proprietario e percorso
della copia di backup. Copiare i file esistenti preservandone i metadati.
Un file nuovo assente prima richiederà rimozione al rollback, non il
ripristino di un file vuoto. Conservare anche lo stato di presenza delle
cache config/route, gli hash HEAD/REVISION e l'inventario dei file live.

Il backup risiede fuori dal sito e può contenere dati sensibili delle
cache: non pubblicarlo né includerlo nel pacchetto Git.
Verificarne leggibilità e completezza prima di procedere.

In una finestra controllata, sospendere brevemente il traffico mediante
il meccanismo di manutenzione già approvato per questo hosting, per non
servire controller, route e layout di versioni diverse. Installare ogni
file con un temporaneo nella stessa directory e rinomina finale,
con permessi leggibili dal processo web (normalmente file 0644 e
directory 0755), senza trasferire umask 077 agli asset pubblici.
Installare lo stesso CSS sia in `kairus_app/public/css` sia in
`public_html/css`; verificarli con `cmp` e SHA256 rispetto al pacchetto.
Un errore a metà installazione richiede rollback coordinato prima di
riaprire il traffico.

Non aggiornare HEAD o REVISION alla SHA natalizia per questo rilascio
selettivo: rappresenterebbe una release completa mai installata.

### Cache: config, route, viste, OPcache e HTTP

- Configurazione: nessun cambiamento di .env o config è richiesto.
  Registrare se la cache config esiste; non eseguire
  `config:clear`/`config:cache` indiscriminatamente. Se la procedura del
  server impone una ricostruzione, farla dalla configurazione reale
  approvata, senza cambiare fusi o variabili.
- Route: eseguire `php artisan route:clear` dopo l'installazione completa;
  se il server aveva una cache route, ricostruirla con
  `php artisan route:cache` e verificarne il successo. In caso di errore
  interrompere il rilascio, senza fingere che la cache sia valida.
- Viste: eseguire `php artisan view:clear`; se veniva usata la
  precompilazione, `php artisan view:cache`. Evitare un generico
  `optimize:clear` che cancellerebbe anche cache non coinvolte.
- OPcache: invalidare i PHP sostituiti nel SAPI web, oppure riavviare
  il pool PHP dell'app tramite il comando/pannello del provider.
  Un `opcache_reset()` da CLI non dimostra lo svuotamento della cache web.
  Metodo e permessi del provider devono essere definiti prima del
  rilascio; non creare endpoint pubblici di reset.
- Asset HTTP: `VersionedAsset` usa REVISION quando presente. Poiché nel
  rilascio selettivo REVISION resta uguale, la URL del CSS natalizio può
  restare identica anche se il contenuto cambia. Il solo `touch` del file
  non risolve questo caso. Prima del rilascio scegliere e provare una
  soluzione: invalidazione controllata di tutte le cache interessate,
  inclusi i browser già esposti al vecchio asset, oppure una modifica
  revisionata che cambi la URL con un hash del contenuto/nome versionato.
  La sola purge CDN non svuota le cache browser. Nessuna modifica di
  cache busting è implementata da questo aggiornamento documentale.
- Preview: verificare dal browser e, se presente, dall'edge che ogni
  risposta HTML di preview abbia `Cache-Control: private, no-store`,
  senza copie condivise. Non propagare URL/cookie della preview a terzi.

### Controlli dopo il rilascio, ricorrenza ancora disabilitata

1. Rileggere in sola lettura lo stato della ricorrenza: enabled deve
   restare false; registrare gli stessi valori/epoch prima e dopo.
2. Senza cookie editor, Home, articolo, categoria e Percorsi devono
   rispondere normalmente, senza classe natalizia, fascia o link al CSS
   stagionale quando non c'è alcuna ricorrenza attiva.
3. Accedere come editor dalla dashboard a Temi stagionali e avviare
   l'anteprima di ID 1 senza usare Abilita o Salva. Navigare fra Home,
   articolo, categoria, Percorsi e ricerca: la preview deve persistere.
4. Controllare HTTP 200, Content-Type CSS e SHA256 del CSS effettivamente
   restituito dall'URL generato nell'head, oltre al confronto fra le
   due copie su disco. Verificare la versione nuova anche in un browser
   che aveva già memorizzato la vecchia URL.
5. Controllare il `private, no-store` su più pagine della stessa sessione.
   In un profilo anonimo separato il tema deve rimanere normale,
   anche richiedendo la query storica `seasonal_theme_preview=1`.
6. Usare Esci dall'anteprima: la POST deve terminare la preview, e le
   successive navigazioni senza query devono restare normali.
   Ripetere avvio e logout: una richiesta anonima successiva non deve
   ereditare la presentazione. Non cancellare tutte le sessioni utenti.
7. Verificare log applicativi, assenza di errori route/Blade e nuovo
   controllo rapido di menu, ricerca e newsletter senza invii reali.
   Registrare gli esiti reali: questi controlli live non sono ancora
   eseguiti. Se falliscono, ripristinare i file.

### Blocco sugli orari prima dell'abilitazione

La diagnosi del 17 novembre ha rilevato app UTC, connessione pubblica
mysql con sessione SYSTEM e colonne starts_at/ends_at di tipo TIMESTAMP.
Il confronto nella stessa connessione ha mostrato per ID 1 gli stessi
epoch ma rappresentazioni diverse:

| Campo | Lettura SYSTEM | Lettura con sessione UTC |
| --- | --- | --- |
| starts_at | 2026-11-30 23:00:00 | 2026-11-30 22:00:00 |
| ends_at | 2027-01-06 23:00:00 | 2027-01-06 22:00:00 |

Il calendario approvato resta 1 dicembre 2026 ore 00:00 Roma incluso,
7 gennaio 2027 ore 00:00 Roma escluso. Le letture sopra non certificano
che l'istante memorizzato corrisponda al calendario: non abilitare sulla
sola base del testo mostrato nel form.

Prima dell'abilitazione occorre riconciliare istante, rappresentazione SQL
e orario civile su un ripristino isolato, verificando anche
pubblicazioni future, storico e ora legale. Le prove MariaDB con sessione
UTC della #721 non certificano il driver mysql pubblico invariato.
Non cambiare global/session timezone, date o epoch in produzione da
questa procedura. Non applicare uno spostamento uniforme ai TIMESTAMP.
La decisione su eventuali correzioni codice/dati e relativo rollback è
separata. Dopo tale lavoro riconfermare i due istanti della ricorrenza
prima di chiedere l'abilitazione.

### Rollback dei file

Con ricorrenza disabilitata, uscire dalla preview ed entrare nella stessa
finestra di manutenzione usata per l'installazione. Ripristinare dai
backup tutti gli otto percorsi applicativi e il CSS servito, usando
temporaneo/rinomina; rimuovere soltanto i percorsi registrati come
assenti prima del rilascio. Ripristinare permessi e metadati iniziali.
Non usare `git reset --hard`, un checkout integrale di main o una
sincronizzazione con delete: cancellerebbero modifiche live estranee.

Ricostruire route e viste secondo lo stato iniziale documentato;
invalidare nuovamente OPcache nel SAPI web. La config va rigenerata
solo se era stata coinvolta, dai valori iniziali approvati.
Ripristinare la coerenza della cache HTTP anche per il CSS precedente.
Verificare gli hash di entrambe le copie CSS rispetto ai rispettivi
backup, HTTP delle pagine normali, assenza di errori e stato disabled
prima di riaprire il traffico.

Non ripristinare un intero database per un rollback di presentazione:
migration, ricorrenza e contenuti restano presenti. Se in un futuro
rilascio distinto la ricorrenza fosse già abilitata, disabilitarla
manualmente dall'admin prima del rollback; l'effetto alla richiesta
successiva richiede che nessuna cache condivisa serva HTML obsoleto.

### Limiti ancora aperti

- CI completa non attestata.
- Inventario e confronto dei file live per questa specifica PR non
  ancora eseguiti; il precedente snapshot #721 non li sostituisce.
- Cache HTTP dell'asset a REVISION invariata e procedura OPcache
  del provider ancora da definire e verificare.
- Prova della procedura di installazione e rollback ancora da eseguire.
- Controlli post-rilascio e isolamento preview in produzione non eseguiti.
- Riconciliazione degli orari necessaria prima dell'abilitazione.
- Nessuna nuova certificazione di accessibilità assistiva, performance
  o contrasto numerico aggiunta dall'approvazione visiva dell'utente.
