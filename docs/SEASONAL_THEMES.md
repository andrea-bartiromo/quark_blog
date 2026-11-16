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