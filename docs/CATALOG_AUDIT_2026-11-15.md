# Audit catalogo — 15 novembre 2026

## Collegamenti interni
Audit dei body di 40 articoli con stato published:
- 0 link rotti, autoreferenziali, reindirizzati o verso target non pubblici.
- 0 articoli con anchor ambigui.
- Tutti hanno almeno un collegamento interno uscente.
- Articolo 40 senza incoming dai body; presente nel Percorso Natura.
- Il conteggio incoming non rappresenta tutta la navigazione pubblica
  e richiede verifica della visibilità delle sorgenti prima di essere
  usato come misura di isolamento pubblico.

## Libreria media
110 immagini analizzate:
- Inizialmente 6 alt mancanti, 6 attribuzioni incomplete e 5 file pesanti.
- Nessun file mancante rilevato.
- Record 150–155 aggiornati con alt dopo ispezione visiva.
- Provenienza ChatGPT per Kairus confermata dal proprietario.
- Audit successivo: alt 0, credito 0, file mancanti 0, peso 5, formato 0.

Backup metadati:
 /home/xkairust/kairus_validation/catalog-audit-20261115-CLm1xo/media-before-metadata-20261115-121118-08184e.json

Report iniziali:
 /home/xkairust/kairus_validation/catalog-audit-20261115-CLm1xo

## Originali Turing
Cinque originali PNG pesanti conservati; tre hanno estensione .jpg.
I quattro originali diversi dal ritratto non risultano nei riferimenti
cercati in viste/app/config, body/copertine articoli o special_pages.
Il controller contiene già riferimenti alle alternative WebP.
Questa ricerca non costituisce una prova universale di inutilizzo.

## Ritratto Turing
- PNG originale: 2447599 byte, 1122 × 1402.
- WebP preparato: 187818 byte, stesse dimensioni, riduzione circa 92,3%.
- Confronto visivo effettuato.
- Codice candidato conservato nel commit 019ec65.
- WebP presente sia in kairus_app/public sia in public_html.
- Verifica live successiva: hero e configurazione referenziano ancora PNG.
- Stato compatibile con rollback del tentativo di installazione.
- La pagina pubblica /turing risponde 200 con titolo Speciale Turing — In arrivo.
- Il ritratto non è presente in quella pagina: il cambio non è certificato
  come attivo e richiede verifica nell’anteprima amministrativa autorizzata.
- Nessuna modifica alla visibilità dello Speciale.

Backup del tentativo:
 /home/xkairust/kairus_deploy_backups/turing-019ec65-LkobYz

## Prossime attività
- Verificare il candidato WebP nell’anteprima Turing prima di riattivarlo.
- Conservare i cinque originali senza cancellazioni per azzerare l’audit.
- Valutare un collegamento editoriale pertinente verso articolo 40.
- Proseguire con baseline Search Console e prestazioni per superficie.
- CI GitHub non eseguita; questi controlli non equivalgono a CI completa.
