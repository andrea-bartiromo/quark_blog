# Roadmap v19 — Milestone: chiusura ciclo 701–900 (881–900)

Stato: chiusura di ciclo, fotografia del 28 settembre 2026. Base: `main`
`65aee6f` (dopo il Blocco 8). Nessun codice modificato in questo blocco.

## 881 — Revisione delle PR draft aperte in questo ciclo

**Nessuna PR draft è stata aperta durante il ciclo 701–900.** Coerente con
il vincolo del mandato ("per codice funzionale o modifiche pubbliche, apri
solo PR draft piccole... con test proposti") incrociato con il blocco CI
del Blocco 1: senza CI verificabile, ogni PR funzionale resterebbe
indefinitamente non verificata, quindi non ne è stata aperta nessuna. Tutti
i commit del ciclo (Blocchi 1, 3, 4, 8) sono andati diretti su `main` perché
esclusivamente documentazione read-only, categoria esplicitamente permessa
dalla regola del tracking doc senza richiedere una PR.

## 882 — Revisione e deduplica dei finding aperti

Finding aperti, consolidati dai Blocchi 1–8 (nessun duplicato fra loro,
verificato per confronto diretto):

| Finding | Origine | Natura |
|---|---|---|
| CI bloccata esternamente (0 ms fatturati su ogni job) | Blocco 1 | Infrastrutturale, fuori controllo del codice |
| Nessun accesso di rete in uscita a `kairus.it` da questa sessione | Blocco 2 | Infrastrutturale, ambiente |
| Nessun database popolato in questo ambiente | Blocco 4 | Infrastrutturale, ambiente |
| `./vendor/bin/pint --test` fallisce su 28 file (solo stile) | Registro Blocco 1 | Debito tecnico, piccolo, isolabile |
| Route pubblica del pilot Trust Layer non ancora esistente | Blocco 8 (protocollo esistente, non nuovo) | Nota, non un difetto |
| Caso Horizon Europe 404 (link esterno in un articolo) citato dal mandato | Blocco 4 (773) | Da riconfermare con evidenza reale prima di agire, non ancora fatto |

Nessun finding di questo elenco è duplicato rispetto ai Cantieri 1–100 del
programma storico (verificato: nessuno di questi sei è già chiuso o già
tracciato in `KAIRUS_100_CANTIERI_TRACKING.md`, che resta l'archivio chiuso
di quel programma).

## 883–884 — Coda priorità (max 10 elementi), separata per livello

| # | Priorità | Voce | Perimetro |
|---|---|---|---|
| 1 | P0 | Ripristino quota GitHub Actions (blocca tutto il resto) | Gate umano/owner (accesso a fatturazione GitHub, fuori dal perimetro di questa sessione) |
| 2 | P0 | Al ripristino: due run CI verdi consecutive prima di qualsiasi merge funzionale | Gate umano (verifica owner) |
| 3 | P0 | PR draft dedicata e minima per correggere i 28 file `pint --test` | Eseguibile da questa sessione al ripristino CI |
| 4 | P1 | Probe smoke produzione da un ambiente con accesso in uscita autorizzato | Gate umano/infrastrutturale (fuori perimetro di questa sessione) |
| 5 | P1 | Popolare un ambiente con dati reali o snapshot anonimizzato per eseguire gli audit CLI già esistenti (Blocco 4/5/6/7) | Gate umano (dati reali, fuori perimetro) |
| 6 | P1 | Riconferma con evidenza reale del caso Horizon Europe 404 prima di sostituire la fonte | Eseguibile appena c'è accesso a rete/contenuto |
| 7 | P1 | Approvazione editoriale del tema pilot "Cosa sappiamo davvero" (Blocco 8) | Gate umano esplicito (editoriale) |
| 8 | P2 | Esecuzione `pages:seo-integrity-audit`/`pages:seo-audit`/`pages:wcag-audit` con dati reali | Eseguibile appena disponibile un DB popolato |
| 9 | P2 | Verifica se `<x-trust-knowledge-summary>` rende già concept/cluster o richiede un piccolo intervento (854, punto aperto) | Eseguibile da questa sessione, non richiede infrastruttura |
| 10 | Fuori perimetro | Qualunque decisione GO sul pilot pubblico Trust Layer | Resta esplicitamente umana, mai automatizzabile da questa sessione |

Apertura, assegnazione e chiusura di ciascuna voce restano umane, come
richiesto dal mandato — questa tabella è un suggerimento ordinato, non
un'azione.

## 885 — Capacità editoriale

Non misurabile con dati reali in questo ambiente (nessun dato di
produzione/redazione osservabile). Nota qualitativa, coerente col vincolo
di non simulare risultati: il ciclo 701–900 ha prodotto un solo brief
editoriale sostanziale (Blocco 8) proprio perché il resto del lavoro
editoriale (Blocchi 5–7) è strutturalmente bloccato senza contenuto reale —
non è quindi possibile stimare oggi un carico settimanale sostenibile senza
sovrastimarlo o sottostimarlo.

## 886 — Calendario operativo proposto per il mese successivo

Condizionato al ripristino CI (P0 #1 sopra), non una promessa di date:

1. Settimana 1 dal ripristino: due run CI verdi di conferma, poi PR draft
   `pint` (priorità #3).
2. Settimana 2: probe smoke produzione (se autorizzato) o popolamento dati
   reali (priorità #4/#5) — qualunque dei due diventi disponibile prima.
3. Settimana 3: esecuzione reale degli audit SEO/WCAG/link (priorità #8),
   con risultati osservati, non stimati.
4. Settimana 4: revisione dell'approvazione editoriale del tema pilot
   (priorità #7) se un editore l'ha presa; altrimenti resta in coda.

## 887–889 — Prime attività post-ripristino CI (funzionale, editoriale, visuale)

- **Funzionale**: la PR draft mirata sui 28 file di stile (`pint`) — piccola,
  isolata, con test/verifica proposti come richiesto dal mandato per ogni PR
  funzionale.
- **Editoriale**: avvio operativo del brief Blocco 8 (tema vuoto quantistico
  raccomandato), subordinato all'approvazione umana esplicita (857) — non
  parte automaticamente al ripristino CI, perché il suo gate è editoriale,
  non tecnico.
- **Visuale**: baseline CWV/screenshot del Blocco 5, oggi rinviato — la
  prima attività eseguibile è la cattura della baseline stessa, non ancora
  un confronto (nessuna baseline precedente osservabile da qui).

## 890 — Nessuna iniziativa gated introdotta come attività "piccola"

Verifica esplicita: nessuna delle voci 883–889 sopra tocca contenuto
editoriale reale, produzione, categorie non pubbliche, o il pilot Trust
Layer oltre la fase di brief/proposta. La voce apparentemente più vicina a
un rischio di questo tipo — l'avvio operativo del pilot (888) — è
esplicitamente subordinata a un'approvazione umana già dichiarata come gate
non bypassabile (857, Blocco 8) e non viene qui declassata a task
"piccolo" o automatico.

## 891–893 — Tre sintesi per pubblici diversi

**Per il proprietario/owner** (decisioni e blocchi, non dettagli tecnici):
Il ciclo 701–900 ha completato quattro blocchi pienamente eseguibili in
questo ambiente (diagnosi CI, contratto categorie, ricerca/SEO strutturale,
brief pilot editoriale) e ne ha rinviati quattro (baseline visuale, qualità
catalogo, primo cluster editoriale, corpus Turing) perché richiedono
infrastruttura che questa sessione non ha: CI, rete verso produzione, e un
database con contenuto reale. Nessuna di queste è una scelta rimandabile
dall'owner — sono limiti d'ambiente, non di lavoro non fatto. La decisione
richiesta ora è una sola priorità pratica: ripristinare la quota GitHub
Actions, che sblocca a cascata quasi tutto il resto.

**Per l'editore**: il brief del pilot "Cosa sappiamo davvero" è pronto per
approvazione (tema raccomandato: vuoto quantistico, con due alternative
motivate). Nessun contenuto reale è stato scritto. Restano da decidere:
tema finale, owner editoriale, fonti specifiche, immagine con licenza, data.
Nessuna di queste decisioni è stata presa da questa sessione.

**Per il tecnico**: il contratto di visibilità categorie (`Category::
scopePubliclyVisible`) e la base della ricerca/sitemap pubblica sono
confermati corretti per lettura diretta del codice, nessuna modifica
necessaria. Il debito tecnico noto e isolato è `pint --test` su 28 file
(stile, non logica) — corretto da una PR draft dedicata quando la CI torna
disponibile per verificarla. `TrovaEntitySearchService` resta pronto ma non
agganciato a un consumer pubblico, per scelta pregressa, non per un difetto
di questo ciclo.

## 894 — Sintesi SEO

Struttura sitemap e query di ricerca pubblica confermate corrette per
costruzione (scope `published()`/`publiclyVisible()`, Blocco 4, 761/764/766).
Nessun audit con dati reali eseguito (`pages:seo-integrity-audit`,
`pages:seo-audit`) per assenza di database popolato — non un risultato
"pulito", un risultato non ancora osservabile. Nessuna azione SEO correttiva
proposta senza prima un esito reale.

## 895 — Sintesi visuale/accessibilità

Nessuna baseline CWV, screenshot o audit WCAG eseguiti in questo ciclo
(Blocco 5, rinviato) — richiede rendering reale in un browser con contenuto
reale, non disponibile in questo ambiente. Nessuna regressione né
miglioramento può essere dichiarato senza questa evidenza.

## 896 — Linguaggio verificabile, non vago

Applicato per l'intero blocco: ogni riga sopra distingue esplicitamente
"confermato per lettura codice" da "non eseguibile da qui" da "proposto, non
deciso" — nessuna formulazione tipo "probabilmente a posto" o "dovrebbe
funzionare" è stata usata in questo documento o nei Blocchi 1/3/4/8
precedenti.

## 897 — Aggiornamento del solo punto di avanzamento Roadmap v19

Fatto nella riga di tracking dedicata (`docs/KAIRUS_ROADMAP_V19_TRACKING.md`,
righe 701–900 di questo ciclo). Nessun nuovo piano pluriennale è stato
scritto: questo documento chiude un ciclo di 200 prompt già definito dal
mandato, non ne apre uno nuovo.

## 898 — Passaggio di consegne del ciclo 701–900

- **Completato interamente**: Blocchi 1 (701–720), 3 (741–760), 4 (761–780),
  8 (841–860).
- **Bloccato con evidenza registrata, non simulato**: Blocco 2 (721–740,
  rete).
- **Rinviato con motivazione esplicita, nessuna nuova evidenza necessaria**:
  Blocchi 5 (781–800), 6 (801–820), 7 (821–840), 9 (861–880) — tutti per lo
  stesso limite trasversale (nessun database popolato) più, per il Blocco 5,
  l'assenza di rendering browser reale.
- **Questo documento**: Blocco 10 (881–900), chiusura.
- Nessuna PR funzionale aperta nel ciclo (881); tutta la documentazione è
  su `main`, commit diretti, revisionati integralmente prima di ogni push.
- Prossimo passo concreto per chi riprende il lavoro: la coda priorità
  (883–884) sopra, a partire dal ripristino della quota GitHub Actions.

## 899 — Stato di chiusura: CI ancora bloccata

Dichiarato esplicitamente: **al 28 settembre 2026 la CI resta bloccata**
(stessa evidenza del Blocco 1, non ri-derivata qui). Questo ciclo si chiude
quindi nello stato "CI non disponibile" — nessuna conclusione su
funzionalità, test o produzione è stata dichiarata superata senza
un'osservazione reale, per l'intero ciclo 701–900.

## 900 — Condizione di ripristino CI (non applicabile)

Il prompt 900 del mandato si applica solo se la CI risulta ripristinata con
due run verdi consecutive osservate. Non è il caso: la condizione del
prompt 899 sopra è quella attualmente vera. Nessuna azione di questo prompt
eseguita, per coerenza con l'evidenza reale.

## Sintesi finale del ciclo 701–900

Otto blocchi trattati (1, 2, 3, 4, 5, 6, 7, 8, 9, 10 — dieci in totale,
tutti coperti da questo documento e dai precedenti): quattro pienamente
eseguibili e completati con lavoro sostanziale, uno bloccato con evidenza
diretta (rete), quattro rinviati con motivazione esplicita e senza duplicare
evidenza, uno di chiusura (questo). Nessun deploy, migrazione, modifica a
produzione, contenuto editoriale reale o modifica ai workflow CI è stato
effettuato in nessun punto del ciclo, coerente con i vincoli non negoziabili
del mandato. Il fattore limitante comune a sei blocchi su dieci (2, 4, 5, 6,
7, 9) non è la disponibilità di strumenti — che esistono già tutti nel
repository — ma la disponibilità di un ambiente con CI attiva, rete verso
produzione e un database con contenuto reale.
