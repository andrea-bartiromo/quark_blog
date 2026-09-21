# Protocollo editoriale "Cosa sappiamo davvero" (Cantiere 45)

Documento operativo per chi usa oggi, in `/admin`, la macchina interna
costruita dai Cantieri 38-43 del programma "100 cantieri Kairus". Non è
un nuovo design: consolida in un protocollo passo-passo quanto già
specificato in `docs/TRUST_LAYER_COSA_SAPPIAMO_DAVVERO_PILOT.md` (B-39–B-45)
e già costruito nel codebase, così che un editore possa seguirlo senza
dover ricostruire il contesto leggendo otto pull request.

**Questo documento non cambia da solo lo stato del gate B-45.** Il pilot
pubblico reale resta **NO-GO per default** — nessuna delle tre condizioni
è soddisfatta finché un editore non le soddisfa esplicitamente tramite il
passo 6 qui sotto (owner assegnato, almeno un contenuto approvato). Il
Cantiere 44 ("Admin decisione GO/NO-GO pilot", decisione umana GO
ricevuta il 2026-09-20 via `AskUserQuestion` — vedi
`docs/KAIRUS_100_CANTIERI_TRACKING.md` riga 44) ha costruito il
meccanismo di REGISTRAZIONE della decisione (`admin.trust-knowledge.decision`
e le sue azioni), non la pubblicazione: ANCORA nessuna route pubblica,
ANCORA dentro `auth`+`editor`. Una eventuale route pubblica reale,
condizionata a una decisione GO qui registrata, resta un cantiere futuro
distinto con una propria scoping decision — si legga l'Addendum Cantiere
44 in fondo a questo documento.

## Chi può seguire questo protocollo

Solo utenti autenticati con ruolo `editor` (stesso gate di autenticazione
di tutto il resto di `/admin`). Nessuno step qui sotto è raggiungibile da
un visitatore anonimo o da una route pubblica.

## I sei passi

### 1. Creazione della voce (`TrustKnowledgeStatement`)

Route: `admin.trust-knowledge.create` → `admin.trust-knowledge.store`
(Cantiere 38-39, `app/Http/Controllers/Admin/TrustKnowledgeStatementController.php`).

Campi obbligatori per la validazione (`StoreTrustKnowledgeStatementRequest::rules()`):
**Domanda, Consenso, Incertezza**. Campi descritti in B-40 ma opzionali a
livello di validazione — raccomandati editorialmente, non bloccanti al
salvataggio: Cosa manca, Concept/Percorso collegato, Ultimo controllo
(data manuale — mai `updated_at` tecnico). La rubrica B-41 al passo 2
resta il luogo dove un reviewer verifica che i campi raccomandati siano
stati comunque compilati prima che la voce si consideri pronta, non la
validazione stessa. Il form offre solo Concept/Percorso già attivi (più
quello già collegato se nel frattempo archiviato) — si legga il docblock
del controller per il perché.

### 2. Review editoriale (rubrica B-41)

Checklist umana, applicata manualmente prima o durante la modifica della
voce (`admin.trust-knowledge.edit`) — non automatizzata, non un
punteggio opaco:

- Ogni "consenso" ha una fonte primaria citata.
- Ogni "incertezza" usa un linguaggio calibrato alla confidenza reale.
- "Cosa manca" è onesta, non un riempitivo.
- Data di ultimo controllo plausibile (non futura, non più vecchia della
  fonte).
- Nessun conflitto di interesse non dichiarato.
- Contenuto aggiornabile: nessuna affermazione temporale assoluta
  fragile.
- Immagini con alt text e attribuzione, se presenti.
- Collegamenti interni reali, non tag decorativi.

### 3. Anteprima (Cantiere 40)

Route: `admin.trust-knowledge.preview` (mai una route pubblica — resta
dentro `auth`+`editor`, `noindex,nofollow` come difesa in profondità).
Riusa il layout pubblico reale (`layouts.app`) con un banner giallo
"Anteprima amministrativa", così l'anteprima non diverge nel tempo
dall'aspetto che avrebbe la pagina reale.

Ogni apertura di questa pagina registra un evento aggregato e anonimo
(Cantiere 43, `TrustPilotPreviewMetricsService::recordView()`) — nessun
identificativo di visitatore/sessione/utente/IP, verificato
strutturalmente (`TrustPilotPreviewMetricsControllerTest::test_the_preview_views_table_has_no_visitor_identifying_column`).

### 4. Accessibilità del componente (Cantiere 41)

Il markup di consenso/incertezza/cosa manca vive nel componente
`<x-trust-knowledge-summary>` (`resources/views/components/trust-knowledge-summary.blade.php`),
condiviso tra anteprima e (in futuro) pagina pubblica reale — nessuna
duplicazione di markup da mantenere in sync manualmente.

### 5. Verifica dello stato del gate (Cantiere 42)

Route: `admin.trust-knowledge.gate-readiness`
(`TrustPilotGateReadinessService::assess()`). Mostra, in sola lettura,
lo stato delle tre condizioni del NO-GO B-45:

| Condizione | Come viene calcolata | Stati possibili |
|---|---|---|
| Owner editoriale assegnato | `TrustPilotLaunchDecisionService::currentOwner()` — l'evento "owner_assigned" più recente, se esiste (passo 6, Cantiere 44) | "soddisfatta" (un owner è stato assegnato) o "non soddisfatta" (nessuno ancora) |
| Contenuto sorgente reale approvato | `TrustPilotLaunchDecisionService::approvedStatementIds()` — almeno una `TrustKnowledgeStatement` con un evento "content_approved" non successivamente revocato (passo 6, Cantiere 44) | "soddisfatta" (almeno una voce approvata) o "non soddisfatta" (nessuna) |
| Componente Fonti pubblico disponibile | esistenza reale di `resources/views/components/article/primary-sources.blade.php` | "soddisfatta" o "non soddisfatta" |

Questa pagina non offre **nessun** modo di impostare una di queste
condizioni — nessun form, nessun input scrivibile riconducibile a
owner/approvazione/decisione. Se tutte e tre risultassero "soddisfatta"
contemporaneamente, questo protocollo non cambierebbe comunque: la
decisione di procedere resta riservata al passo 6.

### 6. Decisione GO/NO-GO (Cantiere 44)

Route: `admin.trust-knowledge.decision` (GET, pagina) +
`admin.trust-knowledge.decision.owner`, `admin.trust-knowledge.decision.approve`,
`admin.trust-knowledge.decision.unapprove`, `admin.trust-knowledge.decision.go`,
`admin.trust-knowledge.decision.no-go` (POST, azioni) —
`app/Http/Controllers/Admin/TrustPilotLaunchDecisionController.php`.
L'UNICO punto in cui: un owner editoriale viene assegnato
(`TrustPilotLaunchDecisionService::assignOwner()`), un contenuto viene
approvato o revocato editorialmente (`approveContent()`/`unapproveContent()`,
per singola `TrustKnowledgeStatement`), e la decisione GO/NO-GO verso il
pilot pubblico reale viene registrata (`recordGoDecision()`/`recordNoGoDecision()`)
— ogni evento è una riga append-only in `trust_pilot_launch_decisions`
(`TrustPilotLaunchDecision`), mai un aggiornamento in-place: "sempre con
audit trail, mai silenziosamente".

GO è consentito SOLO quando `TrustPilotGateReadinessService::allConditionsMet()`
è vero — verificato lato server in `recordGoDecision()`, non solo nel
pulsante disabilitato della vista. NO-GO resta sempre possibile, senza
precondizioni. Sia GO che NO-GO richiedono una motivazione obbligatoria
(`RecordTrustPilotGoNoGoDecisionRequest`); owner/approvazione hanno una
motivazione facoltativa.

Questo passo **non pubblica nulla**: registrare GO qui non crea alcuna
route pubblica né espone alcun contenuto a un lettore reale. Una
eventuale route pubblica futura, condizionata a una decisione GO qui
registrata, resta un cantiere distinto — si legga l'Addendum Cantiere 44
in fondo a questo documento.

## Cosa questo protocollo NON permette, mai

- Nessuna route pubblica per `TrustKnowledgeStatement` o le sue pagine
  correlate, decisione GO inclusa: registrare GO al passo 6 non crea né
  attiva alcuna route pubblica.
- Nessun modo di assegnare un owner o approvare contenuto al di fuori del
  passo 6 (`admin.trust-knowledge.decision`) — nessun'altra pagina di
  questo pilot offre un form scrivibile per queste condizioni (verificato
  esplicitamente per il passo 5, `admin.trust-knowledge.gate-readiness`,
  che resta di sola lettura per sempre).
- Nessuna pubblicazione, invio, o modifica automatica di contenuto,
  fonte, o data editoriale — ogni passo sopra è manuale, guidato da un
  editore autenticato.
- Nessun identificativo di visitatore/sessione/utente/IP in qualunque
  metrica raccolta (passo 3).

## Perché questo cantiere non ha richiesto un'altra escalation

A differenza dei Cantieri 38/40/42 (che introducevano codice
gate-adiacente — un modello dati nuovo, una preview, un calcolo delle
condizioni) e del Cantiere 44 (che ha introdotto la decisione vera, con
la propria escalation esplicita — si legga l'Addendum qui sotto), questo
cantiere (45) non aggiunge alcun codice applicativo nuovo: consolida in
un unico documento operativo ciò che B-39–B-45 e i Cantieri 38-43 hanno
già specificato o costruito, riafferma esplicitamente che il NO-GO resta
in vigore, e non tenta in alcun modo di soddisfare le tre condizioni
mancanti. Stesso principio "documenta la macchina interna già ammessa,
mai il pubblico" già seguito senza escalation per i Cantieri 38-41 e 43.

## Addendum — Cantiere 44 (programma "100 cantieri Kairus")

Decisione umana ricevuta il 2026-09-20 via `AskUserQuestion`: **GO** a
costruire il meccanismo del passo 6 — vedi
`docs/KAIRUS_100_CANTIERI_TRACKING.md` riga 44. Quella decisione ha
sbloccato la costruzione del CODICE che REGISTRA una decisione
GO/NO-GO, non una decisione GO essa stessa verso il pilot pubblico reale:
i due piani restano distinti. Su un database fresco, senza owner
assegnato né contenuto approvato, il gate resta NO-GO esattamente come
prima di questo cantiere — nessuna condizione si soddisfa da sola.

Costruito: `admin.trust-knowledge.decision` (route GET + cinque azioni
POST), `App\Http\Controllers\Admin\TrustPilotLaunchDecisionController`,
`App\Services\Trust\TrustPilotLaunchDecisionService`,
`App\Models\TrustPilotLaunchDecision` (audit trail append-only,
migration `trust_pilot_launch_decisions`). `TrustPilotGateReadinessService`
(passo 5, ancora di sola lettura) ora legge lo stato reale da questo
servizio invece di dichiarare le prime due condizioni sempre "non
determinabili".

NON costruito, deliberatamente fuori scope: qualunque route pubblica,
qualunque pagina raggiungibile da un lettore reale, qualunque modifica al
contenuto pubblicato del sito. Registrare GO tramite
`admin.trust-knowledge.decision.go` non pubblica nulla — prepara solo la
decisione per un'eventuale route pubblica futura, che resta un cantiere
distinto con una propria scoping decision (nessuna route pubblica è mai
stata aperta "di riflesso" in questo programma; ogni volta è stata una
decisione esplicita separata).
