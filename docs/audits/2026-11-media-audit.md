# Audit media novembre 2026

Consolidamento: 5 novembre 2026.
Fonte: media:health-audit --json e media:webp-audit --no-measure --json
eseguiti sul server.
Stato: raccolta completata; classificazione preliminare.
Nessun contenuto o file di produzione modificato.

## Libreria media

Denominatore: 104 record analizzati.
Record con almeno una finding: 81.

| Finding | Record |
| --- | ---: |
| Alt mancante nel record Media | 81 |
| Credito/fonte incompleti | 81 |
| File assente dal percorso pubblico configurato | 1 |
| Peso sopra la soglia dell'audit | 7 |
| Formato candidato a conversione WebP | 3 |

Le categorie si sovrappongono e non vanno sommate.
L'assenza di alt nel record non prova l'assenza nell'HTML pubblico:
i template possono fornire un testo alternativo specifico.

## Scansione file editoriali

Denominatore distinto: 151 file, 91.044.716 byte complessivi.
Formati: 99 WebP, 27 PNG, 25 JPG.

Tre candidati WebP: Media #123, #148 e #149.
Peso sorgente complessivo: 6.045.338 byte.
Con --no-measure non è stato stimato il risparmio.

Esclusioni: 25 file Turing non gestiti nel perimetro di conversione
e 24 file senza record Media.
Cinque gruppi di file con identico contenuto SHA-256.
L'identità del contenuto non implica che una copia sia eliminabile:
occorre verificare tutti i riferimenti.

## Coda delle decisioni

1. VERIFICARE: Media #108, file
   chatgpt-image-12-ago-2026-18-07-13-author-1-20260812160721.png.
   Verificare riferimenti e utilizzo pubblico prima di classificare
   l'impatto o proporre ripristino, aggiornamento o rimozione del record.

2. VALUTARE: conversione dei Media #123, #148 e #149.
   Confermare le pagine utilizzatrici e misurare il beneficio.
   Nessuna conversione eseguita.

3. REVISIONARE: alt e attribuzioni dei record incompleti.
   Dare precedenza alle immagini effettivamente pubblicate.
   Verificare l'HTML renderizzato e la provenienza reale.
   Non generare crediti o fonti non documentati.

4. DIFFERIRE A VERIFICA: immagini Turing, file senza record
   e duplicati. Nessuna cancellazione automatica.

## Attività aperte

- Verificare l'utilizzo pubblico del Media #108.
- Collegare le finding alle pagine effettivamente pubblicate.
- Recertificare varianti responsive e selezione delle immagini.
- Completare audit collegamenti/redirect e inventario visuale.
- Consolidare le decisioni nel gate di novembre.

I JSON originali sono conservati sul Desktop nella cartella
kairus-novembre-evidenze.
## Utilizzi verificati sul server

Verifica del 5 novembre 2026 tramite MediaUsageService::usageFor:

| Media | Utilizzo |
| --- | --- |
| 108 | Foto profilo del collaboratore Andrea Bartiromo, utente 1 |
| 123 | Copertina categoria Fisica, attiva |
| 148 | Copertina categoria Mente e comportamento, attiva |
| 149 | Copertina categoria Scienza e metodo, attiva |

User.photo contiene esattamente il disk_name del Media 108.
La ricerca del relativo identificativo nelle directory public/assets/img
e storage/app/public non ha trovato file.

I template autore e scheda autore articolo usano responsive-image
per questo valore e non passano onerrorSrc.
Il componente aggiunge onerror soltanto quando riceve onerrorSrc.
Il comportamento del resolver in assenza del file resta da verificare:
non si attesta ancora il risultato visuale della pagina pubblica.

Decisione: ripristino della foto originale candidato separato,
previa verifica della sorgente corretta e del rendering pubblico.
Nessuna sostituzione arbitraria o cancellazione effettuata.