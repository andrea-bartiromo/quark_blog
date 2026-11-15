# Verifica baseline Search Console — 15 novembre 2026

## Perimetro
Periodo: 31 luglio–26 ottobre 2026.
Property registrata negli import: https://kairus.it.
Confrontati filtri, numero righe e totali degli export originali con il report
prodotto dal servizio live SearchConsoleBaselineReportService.
Non effettuato un confronto completo riga per riga di tutte le metriche.
Nessun dato reimportato o modificato.

## Query
| Segmento | Righe | Clic | Impressioni |
|---|---:|---:|---:|
| all | 91 | 8 | 438 |
| desktop | 69 | 4 | 213 |
| mobile | 42 | 4 | 223 |
| tablet | 1 | 0 | 2 |

## Pagine
| Segmento | Righe | Clic | Impressioni |
|---|---:|---:|---:|
| all | 57 | 178 | 3360 |
| desktop | 28 | 4 | 252 |
| mobile | 25 | 4 | 343 |
| tablet | 5 | 0 | 6 |

## Fonti confrontate
- ZIP Performance-on-Search del 28 ottobre: Query e Pagine aggregate.
- Export Excel del 15 novembre (2): periodo storico senza filtro dispositivo.
- Export Excel del 15 novembre (3): solo Computer.
- Export Excel del 15 novembre (5): solo Dispositivo mobile.
- Export Excel del 15 novembre (6): solo Tablet.
- Gli ZIP duplicati hanno contenuti identici.
- Export (4) combina Mobile e Tablet: non usato come singolo segmento.
- Pagine.csv separato da 34 righe, 71 clic e 709 impressioni:
  periodo e filtri non documentati; escluso dal confronto storico.
- Export generale del 15 novembre senza suffisso:
  periodo diverso, 14 agosto–13 novembre; conservato come fotografia distinta.

## Esito e limiti
Numero righe e totali Query/Pagine coincidono con i segmenti importati.
Non è emersa una discrepanza di questi conteggi introdotta dall’importazione.
Gli scarti fra tabelle Query, Pagine e grafico generale sono presenti
anche negli export Google: la causa non è stata determinata da questa verifica.
Non sommare Query e Pagine né ricostruire all sommando i dispositivi.
Le metriche del grafico generale non sono intercambiabili con le somme
delle righe esportate nelle diverse tabelle.
Paese e collegamenti query-pagina non risultano verificati da questo lavoro.
La baseline termina prima degli interventi di novembre: non ne misura gli effetti.

## Evidenza server
Report:
 /home/xkairust/kairus_validation/search-baseline-20261115-oqhYjz/baseline.json

Coverage verificata: otto segmenti per periodo, report type e dispositivo.

## Passo successivo
Riesaminare i report CWV lab e la baseline visuale già documentati.
Separare misure simulate, dati osservati e verifiche successive ai rilasci.
