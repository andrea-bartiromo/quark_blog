# Visual baseline runner

## Scopo

Cattura una baseline visiva locale e riproducibile delle superfici pubbliche Kairus. È uno strumento di audit: non usa produzione, non invia form e non modifica dati, contenuti, CSS o asset pubblici.

## Uso

Esegui `npm run audit:visual`. Per indicare una directory esplicita, usa `npm run audit:visual -- --out=storage/app/visual-baselines/mia-raccolta`.

## Output

Il runner avvia Laravel locale su una porta dinamica e cattura screenshot full-page di home, ricerca, articolo, autore, categoria e notizie alle viewport 390, 768 e 1440 pixel. Ogni raccolta contiene 18 immagini e un `manifest.json` con URL, viewport, stato HTTP e data. Gli artefatti sono scritti in `storage/app/visual-baselines/`, già ignorata da Git.

## Interpretazione

Ogni superficie deve rispondere HTTP 200. Gli screenshot servono a valutare responsive, font, immagini, spaziature, overflow, focus e gerarchia visiva. Una finding richiede sempre revisione e decisione umana: la baseline non autorizza da sola un restyling.
