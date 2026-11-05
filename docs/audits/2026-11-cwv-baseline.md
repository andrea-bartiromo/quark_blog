# Baseline CWV di novembre 2026

Raccolta: 4 novembre 2026.
Consolidamento: 5 novembre 2026.
Stato: baseline Lighthouse preliminare; interventi runtime non applicati.

## Campione e metodo

Sito pubblico https://kairus.it, Lighthouse CLI eseguito da Windows.
Una misurazione per pagina e dispositivo: sei report JSON.
Mobile: configurazione predefinita Lighthouse. Desktop: preset desktop.

Pagine:
- Home: /
- Articolo: /articolo/perche-il-tempo-rallenta-quando-ci-muoviamo-velocemente
- Categoria: /categoria/intelligenza-artificiale

I report originali sono conservati sul Desktop in kairus-cwv-novembre.
Lighthouse 13.6.0, Chrome 156.0.0.0, Windows. Throttling: simulate.
Il commit esatto servito in produzione non è stato attestato.

## Risultati

| Pagina | Dispositivo | Performance | FCP | LCP | CLS | TBT |
| --- | --- | ---: | ---: | ---: | ---: | ---: |
| Home | Mobile | 48 | 2,3 s | 11,2 s | 0,001 | 1030 ms |
| Home | Desktop | 85 | 0,7 s | 2,5 s | 0,006 | 70 ms |
| Articolo | Mobile | 66 | 1,9 s | 4,4 s | 0 | 660 ms |
| Articolo | Desktop | 96 | 0,7 s | 1,1 s | 0,053 | 30 ms |
| Categoria IA | Mobile | 71 | 1,7 s | 4,6 s | 0,001 | 440 ms |
| Categoria IA | Desktop | 97 | 0,6 s | 1,1 s | 0,014 | 30 ms |

Sono misure di laboratorio. TBT non equivale a INP.
Non attestano il superamento dei Core Web Vitals sul campo.

## Diagnostica LCP

Le immagini hero delle tre pagine risultano individuabili nel documento
iniziale, con loading eager e fetchpriority high.

La differenza tra LCP principale e breakdown e stata chiarita:
il primo usa la simulazione Lighthouse, il secondo corrisponde
ai tempi osservati nella traccia.

| Mobile | LCP simulato | LCP osservato |
| --- | ---: | ---: |
| Home | 11181 ms | 2083 ms |
| Articolo | 4416 ms | 1169 ms |
| Categoria IA | 4629 ms | 1488 ms |

Mobile: RTT 150 ms, throughput 1638,4 Kbps, CPU slowdown 4.
Desktop: RTT 40 ms, throughput 10240 Kbps, CPU slowdown 1.

La home mobile contiene un avviso: la CPU del dispositivo risulta
piu lenta di quanto Lighthouse si aspetti. Punteggio e metriche
simulate richiedono conferma in condizioni controllate.
Nessun runtimeError nei sei report; gli altri cinque report
non contengono RunWarnings.
I valori osservati restano misure locali di laboratorio,
non dati sul campo o sostituti dei risultati simulati.

## Candidato separato: costo e schedulazione GA4

Stato: DA VALUTARE. Nessuna modifica applicata.

L'audit unused-javascript attribuisce a gtag.js circa 70–71 KiB inutilizzati
su circa 170–172 KiB totali.

Il diagnostico bootup-time attribuisce allo script:
- Home: circa 1149 ms totali.
- Articolo: circa 489 ms totali.
- Categoria IA: circa 1155 ms totali.

Questi tempi non equivalgono al TBT e non provano che GA4 spieghi
da solo tutti i ritardi.

Il codice carica gtag.js async nelle richieste di produzione non escluse,
con consenso iniziale denied; il banner aggiorna poi le preferenze.
AnalyticsExclusionService gestisce l'esclusione del traffico interno.

Decisione: valutare separatamente una diversa schedulazione.
Un eventuale cambiamento deve esplicitare gli effetti sulla misurazione,
sui segnali prima del consenso e sulla gestione delle page_view.

Prima dell'implementazione:
- confermare il costo con misure ripetibili;
- definire il comportamento Analytics desiderato;
- verificare consenso nuovo, salvato, negato e browser interno escluso;
- confrontare BEFORE/AFTER nelle medesime condizioni;
- verificare assenza di page_view duplicate o mancanti.

## Limiti e attività aperte

- Una sola esecuzione per combinazione: variabilità non quantificata.
- Nessuna interazione controllata per misurare INP.
- Dati sul campo non acquisiti in questa raccolta.
- Riconfermare la baseline mobile considerando il warning CPU della home.
- Audit media e inventario visuale dettagliato ancora da consolidare.
- Gate complessivo di novembre ancora aperto.

La PR #706 riguarda i metadati della categoria IA e resta un intervento
separato da questo audit delle prestazioni.