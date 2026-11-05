# Novembre 2026 - Riepilogo e verifica del gate

Data: 5 novembre 2026.
Stato: raccolta documentata, pronta per revisione con attivita residue.
Questo documento non dichiara completati tutti gli interventi,
non certifica i Core Web Vitals sul campo e non autorizza deploy.

## Evidenze raccolte

| Area | Copertura e risultato |
| --- | --- |
| Search Console | Baseline query-only e page-only distinte, con segmenti dispositivo; Paese non misurato e associazione query-pagina non disponibile |
| Link tra articoli | Ultimo audit condiviso: 48 analizzati, zero rotti, isolati e anchor ambigui |
| Redirect storici | 28 verificati, nessuna finding |
| Canonical | 51 pagine: 37 articoli, 7 categorie, 7 percorsi; nessuna finding |
| Altri link interni | Nessuno trovato nel perimetro di content:link-reachability-audit, che esclude /articolo/ |
| Link esterni | 76 URL censiti; raggiungibilita non verificata |
| Libreria media | 104 record; 81 con finding, un file assente |
| File editoriali | 151 file; tre candidati WebP, risparmio non misurato |
| CWV laboratorio | Sei report su tre pagine e due dispositivi; singola esecuzione per combinazione |
| Visuale | Sei superfici per tre viewport, 18 screenshot HTTP 200; due finding classificate |

Le coperture sono diverse e i denominatori non vanno sommati.
Le finding media possono sovrapporsi sullo stesso record.

## Documenti di dettaglio

- 2026-11-cwv-baseline.md
- 2026-11-media-audit.md
- 2026-11-visual-inventory.md
- 2026-11-visual-baseline.md: baseline precedente, da leggere insieme
  alla nuova verifica; la finding autore mobile resta aperta.

## Decisioni confermate sulle finding

| Voce | Decisione confermata | Condizione |
| --- | --- | --- |
| Autore mobile a 390 px | Correzione prioritaria separata | Verificare stato corrente e validare 390, 768 e 1440 px |
| Media 108, foto Andrea assente | Verificare e ripristinare originale | Confermare sorgente corretta e rendering pubblico |
| Marcatori elenco Home | Correzione separata | Verificare list-style e preservare semantica |
| Copertine Media 123, 148, 149 | Valutare ottimizzazione | Categorie attive: Fisica, Mente e comportamento, Scienza e metodo |
| Alt e attribuzioni incompleti | Revisione editoriale per utilizzo | Verificare HTML e provenienza; non inventare fonti |
| GA4 e schedulazione | Studio separato | Preservare comportamento di consenso e misurazione concordato |
| Baseline mobile Lighthouse | Riconfermare | Warning CPU sulla home; misure ripetibili |
| Link esterni | Verifica HTTP da programmare | I 76 URL sono censiti, non certificati |
| Duplicati e media esclusi | Rinviare rimozioni | Verificare riferimenti prima di cancellare o convertire |

Referente della revisione: Andrea.
Andrea ha confermato le decisioni il 5 novembre 2026.

## Backlog UX concordato

Le seguenti voci sono in coda, non implementate da questa branch.

1. Admin Articoli: verificare colonna pubblicazione ordinabile e filtro
   per mese; aggiungere soltanto le funzioni mancanti.
   La data pubblica nell'articolo e gia presente: nessuna duplicazione.

2. Trasparenza editoriale: distinguere pubblicazione, aggiornamento
   editoriale e modifica tecnica. Non usare automaticamente updated_at
   come data di revisione pubblica.

3. Storico modifiche: autore e breve motivo dell'intervento.
   Verificare le funzioni esistenti prima di estenderle.

4. Lettura successiva: suggerimenti pertinenti e collegamenti descrittivi.

5. Admin: filtri combinabili per stato, categoria e pubblicazione,
   previa verifica delle funzioni gia disponibili.

6. Fonti: unificare e separare visivamente i riferimenti dal corpo.
   Verificare il pannello Fonti primarie esistente e le fonti manuali.
   Mostrare una sola sezione, conservando citazioni, ordine e link.
   Nessuna estrazione o modifica automatica dei body in questo audit.

## Stato del gate

Pronto per revisione documentale con riserve esplicite.

Per dichiarare chiusa la revisione di novembre:
- conferma delle decisioni completata da Andrea il 5 novembre 2026;
- decidere quali verifiche siano necessarie prima della fase successiva;
- revisionare e consolidare la PR documentale.

Restano non certificati: CWV sul campo, interazioni da tastiera,
focus, carousel, selezione di rete delle varianti responsive e
raggiungibilita dei link esterni.

La PR SEO 706 e separata: ultimo esito condiviso con CI superata
e pronta per review; merge e deploy non attestati qui.
La roadmap di dicembre non e avviata da questo documento.
## Conferma e passaggio successivo

Andrea ha approvato il trattamento delle attivita residue il
5 novembre 2026.

Priorita operativa: card autore mobile e verifica/ripristino della
foto originale. Le altre attivita mantengono il trattamento indicato
nella tabella e nel backlog.

La conferma approva le decisioni dell'audit; non attesta che le
correzioni o le verifiche residue siano state eseguite.
Date di esecuzione e assegnazioni operative restano da pianificare.

La chiusura documentale resta subordinata alla revisione e al
consolidamento della PR 707. Successivamente si potranno anticipare
le attivita preparatorie di dicembre, mantenendo tracciati i residui.