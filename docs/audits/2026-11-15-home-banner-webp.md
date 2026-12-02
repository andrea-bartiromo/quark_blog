# Home: ottimizzazione banner Turing — 15 novembre 2026

## Intervento live
Sostituito soltanto il riferimento:
special_pages.content.home_teaser.background_image

Prima: ChatGPT Image 26 lug 2026, 18_33_34.png
Dopo: home-turing-banner-20261115.webp

PNG: 2881811 byte.
WebP: 315292 byte.
Dimensioni invariate: 1536 × 1024.
Originale conservato; confronto visivo effettuato.
WebP sincronizzato in kairus_app/public e public_html.
Riferimento nella Home e contenuto del file pubblico verificati via HTTP.
Testi, visibilità e altri campi della pagina speciale conservati.

## Confronto Lighthouse mobile
Tre esecuzioni prima e tre dopo, Lighthouse 13.6.0, Chrome 157,
throttling simulate. Nessun runtimeError o runWarning.

| Mediana | Prima | Dopo |
|---|---:|---:|
| Peso trasferito, byte | 4273272 | 1706476 |
| LCP, ms | 4471 | 4510 |
| TBT, ms | 1238 | 1431 |
| Performance | 58 | 56 |
| CLS | 0.000476 | 0 |

Risparmio mediano circa 2,57 MB, pari al 60% del peso trasferito.
Nessun miglioramento dei tempi dimostrato.
Variabilità del TBT elevata: nessuna conclusione causale sui tempi.
Il banner non è l’immagine LCP.
Sono misure locali di laboratorio, non certificazione CWV sul campo.

## Backup e rollback
Directory:
 /home/xkairust/kairus_validation/home-turing-webp-20261115-162546-486290

Snapshot record: page-before.json
Originale: original.png

Rollback del solo riferimento, con controllo del valore corrente:
 php /home/xkairust/kairus_validation/home-turing-webp-20261115-162546-486290/rollback.php

## Riproducibilità
L’asset è conservato nel repository.
Il riferimento è un dato CMS: un deploy del codice da solo non lo configura.
Conservare i sei JSON originali Lighthouse delle raccolte prima/dopo.
GA4 e altri comportamenti runtime non modificati.
