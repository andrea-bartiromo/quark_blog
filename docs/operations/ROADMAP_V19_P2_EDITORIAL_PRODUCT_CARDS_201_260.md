# Roadmap v19 — P2: fondazioni editoriali e di prodotto (201–260)

Stato: preparatorio/read-only. Nessuna pubblicazione, migrazione, modifica
editoriale reale, API, account lettore, PWA, chatbot o monetizzazione.

## Command Center e flusso editoriale (201–220)

- Mappare separatamente stato editoriale e stato tecnico; una card interna
  richiede owner, priorità, data, ragione, link e prossimo passo.
- Vista unica, filtri, export, manutenzione e dashboard sono **staff-only**;
  nessuna azione deve pubblicare o mutare automaticamente l’articolo.
- Coda ordinabile, transizioni, archiviazione e azioni di massa: migrazione
  solo dopo audit schema; conferma, autorizzazione e reversibilità obbligatorie.
- Brief, checklist ricerca/media, note, decisioni e dati pubblici restano
  domini distinti. Notifiche solo passive, senza email/push automatici.

## Hub, Percorsi e ricerca misurata (221–240)

- Hub: audit categoria prima; URL, title e canonical invariati senza decisione
  esplicita. Selezione articoli per rilevanza editoriale, non visualizzazioni.
- Link e anchor: proposte spiegabili con approvazione umana; nessuna
  sostituzione automatica nel contenuto.
- Ricerca: benchmark query/sinonimi/zero risultati prima di Search V2; filtri
  solo quando dimostrano utilità; no embeddings/API esterne.
- Telemetria esclusivamente aggregata, nessuna query personale oltre il
  necessario; confronto prima/dopo e rollback non distruttivo.

## Speciali, Turing e visual verificabili (241–260)

- Audit corpus, fonti, cronologia, licenze, CWV e WCAG precede qualsiasi beta.
- Template Speciali e landing Turing solo interni/noindex finché i gate non
  sono completi; timeline HTML-first, testo equivalente e tastiera.
- Figure: alt specifico, caption, credito, licenza e fonte verificabile;
  visual informativi richiedono fallback testuale e budget LCP.
- GO/NO-GO richiede evidenze indipendenti, costi editoriali/tecnici, rollback
  che preservi URL/fonti e decisione umana registrata.

## Schede funzionali future

| Area | File candidati | Test richiesti | Gate |
|---|---|---|---|
| Command Center | controller/view/service admin, DTO e validator | auth, ordinamento, transizioni, nessuna scrittura automatica | audit schema e CI |
| Hub/Search | controller/view/search service/config | benchmark, noindex, tastiera, regressione ranking | decisione editoriale e CI |
| Speciali/Turing | route staff, Blade/CSS, media metadata | noindex, WCAG, mobile, CWV, licenze | corpus e asset autorizzati |
| Timeline/visual | componenti HTML-first e contenuti equivalenti | no-JS, reduced-motion, fallback, performance | fonte/licenza e CI |

Rollback: route/view/feature flag isolati; mai cancellazioni o rewrite
editoriali. **Test/CI non eseguiti per indisponibilità quota GitHub Actions;
verifica obbligatoria al ripristino.** Nessun controllo viene dichiarato
passato.
