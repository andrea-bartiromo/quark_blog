# Temi stagionali

Il tema pubblico è calcolato a ogni richiesta in `Europe/Rome`: non esiste un cron, né uno stato “attivo” da mettere in cache.

## Configurazione operativa

Un editor usa `/admin/temi-stagionali` per creare o aggiornare una ricorrenza dal catalogo consentito. La configurazione è disabilitata per default. Per Natale 2026 impostare:

- inizio: `2026-12-01 00:00:00` Europe/Rome;
- fine: `2027-01-07 00:00:00` Europe/Rome;
- tema: `Natale sobrio`;
- abilitare soltanto dopo revisione.

I campi del form sono interpretati come orari civili `Europe/Rome` e convertiti in UTC prima della persistenza; il resolver confronta anch'esso in UTC. L'intervallo è semiaperto: inizio incluso, fine esclusa. In caso di sovrapposizione vince priorità più alta, poi inizio più recente, poi ID. La disabilitazione manuale è persistente e prevale sulla finestra temporale; per riattivare si salva la configurazione rimuovendo il blocco manuale.

## Cache e rollback

L'anteprima richiede autenticazione editor e usa `Cache-Control: private, no-store`; non deve essere condivisa da proxy/CDN. Il tema pubblico non aggiunge una cache applicativa. Prima della pubblicazione verificare separatamente configurazione CDN/server, perché i sorgenti non certificano la configurazione di produzione.

Rollback: disabilitare manualmente la ricorrenza dall'admin; è immediato alla richiesta successiva. Se serve un rollback del codice, rimuovere prima il riferimento al foglio CSS e mantenere la migration applicata finché esistono configurazioni.


## Prestazioni

Il resolver esegue una sola lookup bounded su `seasonal_themes` per richiesta pubblica. Il risultato è memorizzato solo negli attributi della Request e viene condiviso dal layout e dall'head: nessuna cache persistente può ritardare inizio, fine, anteprima o blocco manuale. Il costo costante è coperto dai budget SQL pubblici; i test continuano a rilevare qualunque crescita per articolo, categoria o componente.
