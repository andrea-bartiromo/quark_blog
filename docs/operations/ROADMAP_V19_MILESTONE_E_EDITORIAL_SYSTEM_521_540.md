# Roadmap v19 — Milestone E: sistema editoriale e Visual Evolution (521–540)

Stato: inventario e pianificazione read-only, base `main` successiva alla Milestone D.
Nessun CSS, Blade, asset, URL, contenuto editoriale, dato reale o configurazione viene
modificato. **Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.**

## Perimetro letto

Le superfici candidate includono `resources/views/home.blade.php`,
`articolo.blade.php`, `categoria.blade.php`, le directory
`resources/views/components/`, `content-clusters/` e `collections/`, oltre a
`resources/css/app.css` e alla documentazione esistente di browser regression, Trust,
fonti e Percorsi. Questo inventario non certifica il rendering: le baseline browser sono
un debito esplicito.

## Inventari (521–528)

| Area | Esito read-only | Regola per la futura modifica |
|---|---|---|
| Tipografia | Mappare famiglia, pesi, scala, line-height e lunghezza di riga per superficie | un token alla volta; nessuna sostituzione font senza CWV e screenshot |
| Palette/contrasto | Elencare variabili e valori diretti, con contrasto per testo, badge, link e focus | preferire token già esistenti; contrasto e focus devono essere testati |
| Spaziatura/griglia | Catalogare scale, max-width, grid card e breakpoint | distinguere spaziatura editoriale da layout; nessun restyling globale |
| Card | Home, categoria, Percorso e speciali condividono dati ma non sempre priorità | estrarre solo proprietà veramente comuni; evitare componente universale opaca |
| Metadati | Data, autore, tempo, categoria, Concept, fonti e revisione hanno ruoli diversi | gerarchia stabile: contesto → titolo → prova/metadata → azione |
| Immagini | Cover, corpo, crediti, caption, rapporto e fallback richiedono contratto unico | non usare immagine senza licenza/alt/riserva layout; nessun upload automatico |
| Responsive | Hero, nav, card, figure, tabelle e CTA devono degradare senza perdita di contenuto | mobile prima per overflow, focus e tap target; verifica su più viewport |
| CSS potenzialmente inutilizzato | può essere rilevato solo staticamente | nessuna rimozione senza ricerca integrale, browser test e rollback |

## Token e componenti: contratto proposto (529–530)

Il primo passo è una specifica compatibile con l'architettura corrente, non un nuovo
design system eseguibile.

| Famiglia | Chiavi minime | Vincolo |
|---|---|---|
| Colore | surface, text, muted, accent, border, focus, status | semantiche, non nomi cromatici |
| Spazio | 1–6 | una scala coerente; eccezioni motivate |
| Tipografia | body, small, title, display, meta | dimensione + line-height + peso |
| Forma | radius, border, shadow | ombre non essenziali alla gerarchia |
| Immagini | ratio-card, ratio-hero, ratio-figure | riserva spazio e fallback |

API concettuale delle componenti condivise: card articolo, card Percorso, badge,
blocco fonti, callout editoriale e sezione di continuità. Ogni API deve indicare
semantica, heading, link, immagine/alt, stato vuoto e comportamento tastiera. Le
componenti restano future PR funzionali con test Blade/browser/a11y e rollback per
superficie.

## Audit delle superfici (531–535)

- **Home:** valutare gerarchia e discovery nei primi dieci secondi; raccomandazioni
  sottrattive, con un elemento primario per fascia e nessuna Homepage V3.
- **Hub categorie:** introduzione utile, selezione limitata, accesso ai Percorsi,
  immagine con funzione editoriale e nessun link verso categorie non ready.
- **Articolo:** separare template (hero, corpo, heading, fonti, autore, continuità,
  salvataggi) da difetti del singolo contenuto.
- **Percorsi:** verificare posizione, progressione e prossima lettura; benchmark con
  seconda lettura e percorso di navigazione, non solo click.
- **Speciali/Turing:** corpus completo, timeline semantica senza JavaScript, fonti,
  crediti immagini e fallback; nessuna beta pubblica senza gate.

## Piano Visual Evolution (536–539)

| Ordine | Superficie | Prerequisiti | Acceptance | Rollback |
|---:|---|---|---|---|
| 1 | Home | baseline desktop/mobile, CWV e a11y | nessun overflow, focus visibile, heading coerenti, LCP/CLS non peggiori | revert della sola superficie |
| 2 | Hub categorie | test non-esposizione future | stessa SEO, card leggibili, nessuna pagina vuota | revert template hub |
| 3 | Articolo | fonti e metriche preservate | struttura/landmark/focus e immagini stabili | revert template articolo |
| 4 | Percorsi | benchmark progressione | posizione e prossima lettura comprensibili | revert componenti Percorso |
| 5 | Speciali | corpus, licenze, performance, WCAG | fallback senza JS e nessun asset eccessivo | disabilitare superficie non pubblica |

Checklist manuale futura: Chromium desktop 1440px e mobile 390px, top/contenuto/footer,
tastiera, zoom, riduzione movimento, screen reader di controllo, immagini mancanti e
stati focus. Le screenshot baseline e post-modifica vanno archiviate per SHA, superficie
e viewport; non sono state prodotte in questa milestone.

## Registro debito UX (538) e gate

Ogni finding deve contenere: gravità P0/P1/P2, superficie, evidenza, owner, ipotesi,
cambiamento minimo, test richiesto e condizione di chiusura. Un finding non è un
mandato di restyling. Le modifiche funzionali future coinvolgeranno Blade/CSS/componenti
e richiederanno review accessibilità, screenshot, CWV e rollback. Nessuna migrazione,
workflow o dato editoriale è previsto da questo documento.

## Consolidamento (540)

Questo documento è l'unico output della milestone: strettamente documentale e
read-only. Le sue raccomandazioni non autorizzano un cambiamento pubblico.
