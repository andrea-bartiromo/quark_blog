# Roadmap v19 — dossier preparatorio Prompt 21–40

Stato: sola lettura; CI indisponibile. Nessuna modifica funzionale autorizzata.

## 21–30 — baseline e audit visuale

- **21:** già presente `PublicHealthBaselineService`: denominatori separati per
  dominio. Scheda: esportare report read-only home/articoli/categorie e dichiarare
  dati mancanti; test JSON e assenza di mix fra domini.
- **22–23:** `SearchConsoleBaselineReportService` importa/reporta query, landing,
  click, impression, CTR e posizione; device/country sono esplicitamente null se
  non esportati. Scheda: estendere solo con import per device quando esiste una
  sorgente, più decision log spiegabile; nessuna domanda inventata.
- **24:** `PERFORMANCE_LAB_BASELINE.md` contiene 18 misure laboratorio e limiti
  espliciti. Scheda: budget dichiarati per superficie, revisione/viewport/strumento
  obbligatori; mai claim field data.
- **25–26:** `WcagInternalAudit` e la baseline browser esistono. Scheda:
  inventario completo, screenshot mobile/desktop con SHA e viewport; test statici
  e Chromium alla ripresa CI.
- **27–30:** inventario asset/CSS, link/media/redirect e backlog sono già
  parzialmente coperti da audit PublicPages, LinkHealth e Media. Scheda:
  normalizzare evidenza, impatto e proposta minima; report novembre senza restyling.

## 31–35 — Trust

Il pilot “Cosa sappiamo davvero” dispone già di protocollo, modello interno,
audit trail append-only e `TrustPilotGateReadinessService`. Il gate pubblico
resta **NO-GO** finché owner, contenuto approvato e componente Fonti non risultano
tutti soddisfatti.

Schede:
- **31:** certificazione fonti/cover/alt/SEO/link delle uscite, solo report.
- **32:** una singola uscita pilota con owner, fonti primarie, evidenza, CTA,
  metrica e finestra; nessuna pubblicazione.
- **33:** coperto dall'audit trail esistente; ricertificare scritture append-only.
- **34–35:** definire metriche aggregate, soglie, prove e rollback editoriale;
  nessun identificatore lettore.

## 36–40 — Design system

Esistono baseline responsive/accessibilità e misure CWV. Preparazione richiesta:
audit di tipografia/palette/griglia, token semantici, inventario card/metadati/CTA,
contratto immagini responsive e documento “Design System Kairus v1”.

Per ogni futura PR funzionale: file CSS/componente espliciti, screenshot
prima/dopo, WCAG/CWV, test per titoli lunghi, rollback per famiglia di token.
Nessun restyling prima dell'approvazione documentata.

## CI e rollback

Ogni scheda funzionale richiede: Pint, PHP 8.4, browser Chromium, suite mirata,
diff check e CI verde. L'incidente CI attuale (job falliti prima di ogni step,
log assenti) blocca PR/merge funzionali ma non gli audit qui descritti.
