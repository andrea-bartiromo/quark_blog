# Roadmap v19 — Milestone: pilot "Cosa sappiamo davvero", scelta del tema (841–860)

Stato: pianificazione editoriale, nessun contenuto reale creato, fotografia del
28 settembre 2026. Nessuna `TrustKnowledgeStatement` viene creata da questo
documento — è un brief per una scelta editoriale, non un'implementazione.

## Cosa esiste già (non duplicato qui)

Il meccanismo tecnico del pilot è interamente costruito e documentato in
`docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md` (Cantieri 38-45, programma "100
cantieri Kairus") e nel design doc `docs/TRUST_LAYER_COSA_SAPPIAMO_DAVVERO_PILOT.md`
(B-39–B-45): modello dati (`TrustKnowledgeStatement`: domanda, consenso,
incertezza, cosa_manca, last_checked_at, concept_id, content_cluster_id),
rubrica di review B-41, anteprima non indicizzabile, componente accessibile
`<x-trust-knowledge-summary>`, gate di readiness a tre condizioni, decisione
GO/NO-GO con audit trail append-only. **Nessuno di questi due documenti ha mai
scelto un tema**: entrambi restano a livello di infrastruttura, mai applicati a
un argomento specifico (verificato per grep: zero occorrenze di un nome di
tema/argomento in `TRUST_LAYER_COSA_SAPPIAMO_DAVVERO_PILOT.md`). Questo è
esattamente il vuoto che il Blocco 8 del mandato chiede di colmare.

## 841 — Perimetro del pilot

- Una sola uscita, un solo `TrustKnowledgeStatement`.
- Una domanda verificabile, non una serie di affermazioni slegate.
- Owner: da assegnare da un umano al passo 6 del protocollo esistente
  (`admin.trust-knowledge.decision.owner`) — non deciso qui.
- Finestra di valutazione: proposta ai prompt 851/856 sotto.

## 842–844 — Tre temi candidati, valutazione, raccomandazione

| Candidato | Fonti primarie | Chiarezza | Rischio claim (843) | Visual disponibile | Connessione a pillar esistente |
|---|---|---|---|---|---|
| **A. "Il vuoto quantistico è davvero vuoto?"** — cosa sappiamo (effetto Casimir, misurato) e cosa no (energia del vuoto e costante cosmologica, irrisolto) | Forte: letteratura di fisica quantistica dei campi, effetto Casimir ha misure dirette | Alta: domanda popolare con un fraintendimento comune da correggere | Nessuno: fisica, non medico/industriale/previsionale | Da verificare (diagrammi concettuali, non foto — probabilmente disegnabili internamente, meno rischio di licenza) | Fisica fondamentale (pillar già attivo, verificato non bloccato nella tracking table — a differenza di "Metodo scientifico") |
| **B. "Il metodo scientifico funziona davvero? Cosa sappiamo sulla crisi della riproducibilità"** | Forte: letteratura ampia (es. Open Science Collaboration) | Alta | Basso, ma richiede calibrazione attenta (è una critica alla scienza stessa, non un claim medico specifico) | Da verificare | **Coincide con il Percorso "Metodo scientifico", che risulta `blocked` nella tracking table (Cantieri 79-81-83, NEEDS CONTENT)** — potenziale sinergia, ma anche rischio di confondere due gate distinti (il gate B-45 di questo pilot e il gate di readiness del Percorso) se non tenuti separati esplicitamente |
| **C. "L'algoritmo di Turing ha davvero previsto i computer moderni?"** | Forte: fonti storiche primarie | Alta | Basso | Immagini storiche esistono ma sono sotto un protocollo di licenza dedicato del Blocco 9 (Turing), rinviato in questo ciclo (limite trasversale) | **Si sovrappone al corpus Turing, gated separatamente e con proprio criterio di completezza (Blocco 9)** — mescolare i due gate non è consigliato |

**Raccomandazione: candidato A** (vuoto quantistico). Motivo: unico dei tre a
non intrecciarsi con un altro cantiere già gated separatamente (B si sovrappone
al Percorso "Metodo scientifico" bloccato; C si sovrappone al corpus Turing,
Blocco 9) — il pilot B-45 ha un proprio gate indipendente e mescolarlo con un
altro gate renderebbe più difficile giudicare l'uno senza l'altro. A resta
inoltre strutturalmente il più semplice: nessun conflitto di interesse
editoriale, nessun claim su persone o istituzioni reali, verdetto "cosa non
sappiamo" onesto e scientificamente legittimo (l'energia del vuoto è
davvero un problema aperto, non una scusa narrativa).

**Cosa renderebbe B o C da preferire invece**: se un editore giudica che
sbloccare il Percorso "Metodo scientifico" (B) è più prioritario del principio
"un gate alla volta" qui sopra, o se il corpus Turing (C) è più maturo di
quanto verificabile da questo ambiente (Blocco 9, rinviato) — entrambe
restano scelte legittime, non escluse da questo brief, solo non raccomandate
in prima istanza.

**Questa è una proposta, non una decisione**: la scelta finale del tema resta
un'approvazione editoriale umana (857).

## 845 — Struttura editoriale (già supportata dal modello esistente)

Il modello `TrustKnowledgeStatement` già mappa esattamente questa struttura,
senza bisogno di nuovi campi:

- Cosa sappiamo → `consenso`.
- Cosa non sappiamo → `incertezza`.
- Come lo sappiamo → da esplicitare in `consenso` con citazione della fonte
  primaria (richiesto dalla rubrica B-41, non un campo separato).
- Cosa manca → `cosa_manca`.
- Fonti → tramite il componente condiviso `<x-article.primary-sources>`
  (riusato da `<x-trust-knowledge-summary>`, verificato per lettura del
  componente).
- Concetti/approfondimenti → `concept_id`/`content_cluster_id` (relazioni già
  presenti sul modello: `concept()`, `contentCluster()`).
- Limiti → parte del testo di `incertezza`, non un campo dedicato — nessuna
  modifica al modello proposta qui.

## 846 — Livello minimo delle fonti

Già specificato dalla rubrica B-41 esistente (`docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md`,
passo 2): fonte primaria citata per ogni "consenso", linguaggio calibrato alla
confidenza reale per ogni "incertezza", data di ultimo controllo plausibile.
Per il tema raccomandato (A): fonte primaria = letteratura di fisica peer
reviewed o divulgazione istituzionale di alto livello (non blog/forum);
confronto con fonte indipendente = almeno due fonti primarie concordanti sul
fatto misurato (effetto Casimir), esplicitamente una sola sul problema aperto
(costante cosmologica) per non far apparire concordanza dove non esiste.

## 847 — Checklist visual/grafici/timeline

Nuova, non esistente altrove per questo scopo specifico:

- Licenza: verificata e attribuita, stesso standard già richiesto altrove nel
  sito (nessuna immagine senza licenza nota).
- Attribuzione: visibile, non solo in metadata.
- Accessibilità: alt text descrittivo (non decorativo, un diagramma concettuale
  porta informazione), contrasto sufficiente.
- Didascalia: obbligatoria per un diagramma concettuale (distingue
  rappresentazione da misura reale — importante per il tema A, dove il confine
  fra "misurato" e "modello teorico" è il punto editoriale centrale).
- Fallback testuale: il contenuto del diagramma deve essere comprensibile
  anche solo dal testo circostante, non dipendere dal solo visual.

## 848 — Collegamento agli articoli esistenti

Non verificabile con certezza in questo ambiente (nessun database popolato,
limite già registrato nel Blocco 4) se esistono già articoli sul vuoto
quantistico o argomenti affini che rischierebbero cannibalizzazione. Prima di
procedere con il tema A, un editore con accesso ai dati reali deve verificare
l'assenza di sovrapposizione diretta — passo esplicito, non assunto qui.

## 849 — Checklist di fact-check e revisione finale

Già coperta dalla rubrica B-41 esistente, che è esplicitamente una checklist
di revisione manuale pre-pubblicazione. Nessuna nuova checklist proposta:
duplicarla qui contraddirebbe il vincolo "non ripetere".

## 850 — CTA

Proposta, non implementata: "Continua a leggere" verso un articolo/Percorso
Fisica fondamentale correlato, oppure "Esplora il Percorso" se un Percorso
pertinente esiste già pubblico. Nessun pop-up, nessuna interruzione del
flusso di lettura — coerente con il vincolo esplicito del prompt.

## 851 — Finestra di osservazione e metriche minime

`TrustPilotPreviewMetricsService::recordView()` (Cantiere 43) già registra
visualizzazioni aggregate e anonime nell'anteprima admin — non ancora,
verificato per lettura del protocollo, esteso a "seconda lettura", scroll,
click su Fonti o ritorno: questi restano da definire se e quando esiste una
pagina pubblica reale (fuori scope B-45 attuale, che non ha route pubblica).
Finestra proposta: 30 giorni dalla pubblicazione reale (quando esisterà),
coerente con la cadenza di revisione trimestrale già usata altrove nel
programma per contenuti evergreen.

## 852 — Criterio GO/NO-GO dopo il pilot

Distinto dal gate B-45 esistente (che è un gate di *readiness a pubblicare*,
owner+contenuto approvato+componente Fonti — non giudica il pilot dopo la
pubblicazione). Criterio proposto per la valutazione *post-pubblicazione*,
nuovo:

- Valore editoriale: il contenuto ha ricevuto revisione positiva dall'editore
  responsabile, non solo superato la rubrica B-41 al momento della
  pubblicazione.
- Manutenzione richiesta: il tema resta aggiornabile nella finestra
  osservata senza un carico sproporzionato rispetto alla capacità redazionale
  (Blocco 6, prompt 815 — coerente, non duplicato).
- Fiducia: nessun feedback di lettori o revisori che segnali un'affermazione
  percepita come fuorviante o eccessiva.
- Performance: nessuna regressione nei Core Web Vitals attribuibile al nuovo
  template/visual.
- Capacità redazionale: il ciclo successivo (un secondo tema) resta
  sostenibile senza sottrarre tempo a manutenzione P0.

## 853 — Piano di rollback editoriale

Se il pilot non è pronto, se emergono fonti deboli, o se manca un visual con
licenza verificata: NO-GO resta sempre disponibile al passo 6 del protocollo
esistente, senza precondizioni (`admin.trust-knowledge.decision.no-go`) — non
serve un meccanismo nuovo. Se il problema emerge DOPO una decisione GO
(pubblicazione reale non ancora esistente, quindi scenario futuro): la
revoca dell'approvazione contenuto esiste già
(`admin.trust-knowledge.decision.unapprove`), ma una route pubblica reale
verso il pilot non esiste ancora (Addendum Cantiere 44) — quindi oggi non
c'è nulla da "spegnere" pubblicamente, il rollback si esaurisce nell'admin.

## 854 — Il template esistente supporta già Fonti, limiti, concetti, continuità?

Confermato per lettura diretta: `<x-trust-knowledge-summary>` riusa
`<x-article.primary-sources>` (stesso componente Fonti del resto del sito, non
duplicato); `concept_id`/`content_cluster_id` sono relazioni già presenti sul
modello. Non confermato con certezza se il componente attuale renderizza già
la relazione concept/cluster in una vista consumer (non ispezionato oltre la
definizione del modello in questo blocco) — punto aperto, non un blocco.

## 855 — Componenti nuovi eventualmente necessari

Nessuno identificato come necessario per il tema raccomandato (A): la
struttura esistente (845) copre ogni sezione richiesta. Se in futuro
servisse un componente diagramma/timeline dedicato, andrebbe proposto in una
PR tecnica separata e minima — non implementato qui.

## 856 — Piano di revisione post-pubblicazione (teorico)

Controlli a 7, 30 e 90 giorni dalla pubblicazione reale (quando esisterà una
route pubblica, oggi non esiste): fonti ancora valide, nessun cambiamento
nello stato della domanda scientifica sottostante, nessun feedback negativo
non gestito, metriche minime (851) osservate. Nessuna automazione o promemoria
esterno proposto — puramente teorico, coerente col vincolo del prompt.

## 857 — Decisioni che richiedono approvazione umana

- Tema: A raccomandato, ma la scelta finale resta editoriale (842–844).
- Owner: da assegnare al passo 6 del protocollo esistente.
- Fonti: da selezionare e verificare da un editore con competenza nel tema.
- Immagine: da scegliere e licenziare secondo la checklist 847.
- CTA: da confermare (850 è una proposta, non una decisione).
- Metrica: la finestra di 30 giorni (851) è una proposta da confermare.
- Data: nessuna data di pubblicazione proposta qui — dipende dalla scelta del
  tema e dalla disponibilità di fonti/visual.

## 858 — Nessun contenuto reale creato

Confermato: nessuna `TrustKnowledgeStatement` è stata creata, nessun testo
editoriale reale è stato scritto in questo documento oltre alla proposta di
tema e struttura. Questo è esclusivamente un brief per una scelta editoriale.

## 859 — Revisione contro i vincoli Kairus

- Niente spettacolarizzazione: il tema A è formulato come domanda aperta
  ("è davvero vuoto?"), non come titolo sensazionalistico.
- Niente promesse eccessive: la tabella di valutazione include esplicitamente
  "cosa non sappiamo" come parte strutturale, non un'aggiunta di facciata.
  Il problema aperto (energia del vuoto/costante cosmologica) resta
  presentato come irrisolto, non come "presto spiegato".
  - Distinzione evidenza/ipotesi: la tabella al prompt 842 separa
  esplicitamente "misurato" (effetto Casimir) da "problema aperto" (costante
  cosmologica) — la stessa distinzione richiesta dal modello dati
  (`consenso` vs `incertezza`) è già applicata qui al livello del brief.

## 860 — Archiviazione

**Pronto per approvazione**: il meccanismo tecnico esiste già interamente
(nessun debito tecnico bloccante); il brief per il tema raccomandato (A) è
completo a livello di struttura. Restano da confermare, da un editore umano:
la scelta finale del tema, owner, fonti specifiche, immagine licenziata e data
— nessuno di questi è un ostacolo tecnico, tutti richiedono una decisione
editoriale che questa sessione non può e non deve prendere al posto del
proprietario del progetto.
