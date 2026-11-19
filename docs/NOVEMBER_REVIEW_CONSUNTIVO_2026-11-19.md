# Novembre 2026 — consuntivo approvato il 19 novembre

## Decisione approvata

Andrea ha approvato il 19 novembre 2026 la chiusura della raccolta
e revisione documentale di novembre, con i residui elencati ancora aperti.

L'approvazione non autorizza pubblicazione su GitHub, merge, deploy,
abilitazione del tema natalizio o cambiamenti dei fusi sul live.

Non equivale alla chiusura di ogni finding, alla certificazione della
produzione o all'approvazione di un rilascio funzionale.
La PR #721, il tema natalizio #720 e la migrazione dei fusi restano distinti.

## Evidenze per superficie

| Superficie | Evidenza | Limite |
| --- | --- | --- |
| Home | Baseline visuale locale; banner Turing WebP verificato via HTTP sulle due radici pubbliche | Screenshot storici non certificano lo stato corrente delle interazioni |
| Home | Tre misure Lighthouse mobile prima e tre dopo il banner: mediana peso 4.273.272 → 1.706.476 byte | LCP 4.471 → 4.510 ms; nessun miglioramento dei tempi dimostrato |
| Articoli | Audit dei body di 40 pubblicati: nessun link rotto o verso target non pubblici; tutti con link interno uscente | Non rappresenta tutta la navigazione pubblica |
| Articoli | Baseline Lighthouse mobile del 4 novembre: LCP 4,4 s | Singola esecuzione storica, non dato sul campo |
| Categorie | Baseline visuale; rifiniture pubbliche del 15 novembre confermate dall'utente | Non costituisce certificazione completa di accessibilità |
| Categoria IA | Baseline Lighthouse mobile del 4 novembre: LCP 4,6 s | Singola esecuzione storica, non dato sul campo |
| Percorsi | Sette pagine verificate HTTP 200 al rilascio; sequenze e approfondimenti documentati | Conteggi riferiti alla data della verifica |

Le raccolte Lighthouse del 4 e del 15 novembre restano distinte.
La Home del 4 novembre aveva un warning CPU e LCP simulato di 11,2 s:
non usare il confronto con raccolte successive per attribuire miglioramenti.
TBT non equivale a INP. CWV sul campo e INP non sono certificati.

## Catalogo e media

- 110 immagini analizzate nel perimetro del 15 novembre.
- Dopo gli interventi documentati: zero finding alt, credito e file mancanti;
  cinque file pesanti conservati.
- Articolo 40 senza incoming dai body, ma presente nel Percorso Natura:
  non dichiarato isolato dall'intero sito.
- Foto autore WebP verificata come immagine valida.
- Fallback admin corretto da JPG assente a SVG esistente.
- Registro 404 esaminato parzialmente: gli 87 finding storici non sono
  automaticamente 87 difetti attuali.
- Nessuna cancellazione indiscriminata di originali o eventi 404.

I denominatori degli audit sono diversi e non vanno sommati.

## Search Console

Baseline storica 31 luglio–26 ottobre 2026.
Verificati filtri, numero righe e totali di otto segmenti:
Query/Pagine per all, desktop, mobile e tablet.

Non effettuato un confronto completo riga per riga.
Paese e associazioni query-pagina non verificati.
Non sommare Query e Pagine o ricostruire all sommando i dispositivi.
Questa baseline non misura gli effetti degli interventi di novembre.

## Verifiche tecniche della riconciliazione

- Suite PHP estesa locale: 5427 test, 20271 asserzioni,
  55 skipped, exit code 0.
- Tre classi escluse da Windows verificate separatamente su Linux.
- Verifiche browser mirate documentate, incluso pilot con movimento normale.
- Non attestata una nuova esecuzione completa tutta verde della suite browser.
- Variante diagnostica MariaDB UTC superata: non certifica il candidato
  invariato nella configurazione equivalente al live.
- CI completa non attestata; blocco billing/spesa documentato.

## Residui: decisioni proposte

Le decisioni del gate del 5 novembre restano valide.
La tabella seguente ne propone l'aggiornamento, senza attestare nuovi interventi.

| Residuo | Trattamento | Condizione o momento di riesame |
| --- | --- | --- |
| LCP mobile e TBT | Correggere dopo diagnosi mirata | Misure comparabili e intervento delimitato |
| GA4 e schedulazione | Valutazione separata | Comportamento di consenso e misurazione concordato |
| CWV sul campo e INP | Monitorare e acquisire evidenze disponibili | Non sostituirli con Lighthouse o TBT |
| Layout autore e marcatori Home | Verifica mirata dei residui | Collegare le approvazioni alle superfici effettivamente controllate |
| Link esterni: 76 URL censiti nel gate storico | Programmare verifica | Raggiungibilità non certificata |
| Coda 404 restante | Triage per impatto | Correggere soltanto difetti attuali con sorgente identificata |
| Cinque originali Turing pesanti | Conservare; rinviare cancellazioni | Verificare riferimenti e necessità di recupero |
| Hero Turing WebP | Rinviare riattivazione | Verifica nell'anteprima autorizzata |
| Vulnerabilità npm segnalate | Analizzare | Nessun aggiornamento automatico; riesame prima del rilascio interessato |
| Riconciliazione #721 | Mantenere separata dalla chiusura documentale | Review e gate di rilascio ancora aperti |
| Fusi orari | Intervento separato, live bloccato | Politica sui dati e dipendenze ancora da completare |
| Tema natalizio #720 | Preparato, non attivato | Orari riconciliati e verifica operativa del rilascio |
| Calendario dei 50 articoli | Completare gli abbinamenti incerti | Non creare duplicati o cambiare date automaticamente |

Referente delle decisioni: Andrea.
Nessuna nuova scadenza operativa viene assegnata automaticamente.

## Passaggio alla preparazione di dicembre

- Completare la riconciliazione del calendario effettivo CMS.
- Valutare il microonde con eventi e denominatori disponibili:
  primo riesame non prima di 14 giorni dall'uscita effettiva;
  valutazione editoriale prevista dalla roadmap il 7–11 dicembre.
- Non interpretare dati assenti come zero o pochi eventi come prova di insuccesso.
- Verificare adozione e coerenza del Design System già esistente.
- Nessun secondo formato pubblico avviato automaticamente.
- Cosa sappiamo davvero resta interno, con riesame a gennaio.

## Fonti

- audits/2026-11-review-gate.md
- audits/2026-11-status.md
- audits/2026-11-cwv-baseline.md
- audits/2026-11-visual-inventory.md
- audits/2026-11-15-home-banner-webp.md
- audits/2026-11-15-404-triage.md
- CATALOG_AUDIT_2026-11-15.md
- SEARCH_CONSOLE_BASELINE_VERIFICATION_2026-11-15.md
- PERCORSI_CATEGORY_RELEASE_2026-11-15.md
- NOVEMBER_LIVE_RECONCILIATION_2026-11-16.md
- EDITORIAL_CALENDAR_RECONCILIATION_2026-11-18.md

Questo consuntivo riordina evidenze esistenti.
Non attesta nuove misurazioni, modifiche live, merge o deploy.
