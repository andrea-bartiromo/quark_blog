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
Versione Lighthouse, Chrome e impostazioni effettive da recuperare dai JSON.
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

I breakdown restituiscono totali inferiori ai valori LCP principali.
Prima di confrontarli occorre verificare nei JSON la distinzione tra
metriche simulate e osservate e il metodo di throttling.
Questa differenza non dimostra da sola un errore del sito o del report.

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
- Differenza tra LCP principale e breakdown da interpretare.
- Audit media e inventario visuale dettagliato ancora da consolidare.
- Gate complessivo di novembre ancora aperto.

La PR #706 riguarda i metadati della categoria IA e resta un intervento
separato da questo audit delle prestazioni.