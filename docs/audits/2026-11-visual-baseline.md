# Audit visivo novembre 2026

## Raccolta

Baseline locale raccolta con `npm run audit:visual`.

- 6 superfici: home, ricerca, articolo, autore, categoria e notizie;
- 3 viewport: 390, 768 e 1440 pixel;
- 18 screenshot full-page;
- tutte le risposte HTTP 200;
- tipografia e stylesheet esterni consentiti per fedeltà visiva;
- artefatti locali esclusi da Git.

## Finding confermata

### P1 Pagina autore non leggibile a 390 pixel

La pagina autore mantiene a 390 pixel una composizione a colonne che comprime e rende quasi illeggibile l’elenco degli articoli. La stessa superficie risulta corretta a 768 e 1440 pixel.

Azione proposta: correzione isolata del breakpoint mobile, con regression test browser alle viewport 390, 768 e 1440 pixel.

## Osservazioni senza modifica autorizzata

- Header secondario e carousel Home mostrano contenuto parzialmente fuori viewport a 390 pixel: verificare prima scroll e navigazione da tastiera.
- Articolo, ricerca, categoria e notizie non hanno mostrato overflow grave nelle viewport controllate.
- I contenuti provengono dalla fixture browser: le finding riguardano struttura e responsive, non la qualità editoriale dei contenuti.
