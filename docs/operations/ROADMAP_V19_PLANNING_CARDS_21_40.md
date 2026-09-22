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


## 41–48 — Command Center e fondazioni UI

| Prompt | Audit/gap e schema tecnico | File, migrazioni e test | Rischi, rollback, acceptance, dipendenze |
|---|---|---|---|
| 41 | Esistono `CategoryCommandCenterController` e dashboard admin, ma non è certificata una vista unica per l’intero flusso. Schema: coda read-only aggregata per stato e owner. | Controller/admin views, servizi EditorialOperations; nessuna migration finché i campi non bastano; feature test auth/ordinamento. | Rischio: una dashboard diventi workflow automatico. Rollback: route/view isolate. Acceptance: solo staff, nessuna scrittura. Dip.: ruoli e campi owner esistenti. |
| 42 | Base: `AuditFindingStatus` e code interne. Gap: coda editoriale unificata. | Nuovo servizio/query + vista admin; migration solo se `owner/review_at/reason` assenti; test autorizzazione, nessun write automatico. | Rischio: leak di dati editoriali. Rollback: rimuovere route. Acceptance: priorità/owner/riesame/motivazione leggibili, nessuna pubblicazione. |
| 43 | Token e CSS esistono; manca una mappa di adozione per famiglia. | CSS token, componenti Blade, screenshot browser; nessuna migration. | Rischio regressione visiva/contrasto. Rollback: un commit per famiglia. Acceptance: screenshot, WCAG/CWV e titoli lunghi verdi. |
| 44 | Card esistono in più superfici; serve contratto unico e audit stati. | Componenti card e test Blade/browser; nessuna migration. | Rischio cambiare HTML/URL SEO. Rollback: componente compatibile. Acceptance: semantica, cover assente/decorativa, tag/data/autore. |
| 45 | Metadati/CTA sono parzialmente condivisi. Schema: componenti presentazionali senza logica SEO nuova. | Blade partials, test HTML/structured data; nessuna migration. | Rischio gerarchia editoriale alterata. Rollback: call-site per call-site. Acceptance: URL/canonical invariati. |
| 46 | Browser smoke esiste ma non copre ancora tutte le fondazioni proposte. | Playwright e fixture lunghe; nessuna migration. | Rischio falso verde senza browser. Rollback N/A. Acceptance: mobile/desktop, focus, contrasto, overflow. |
| 47 | Readiness categorie esiste. Gap: decisione di rinvio formalizzata con evidenza corrente. | `CategoryPublicationReadiness`, runbook/registro; nessuna migration. | Rischio dichiarare pronta una categoria incompleta. Rollback: mantenere scheduled/draft. Acceptance: gate non raggiunti espliciti. |
| 48 | Gate non raggiunti: nessun rilascio. Schema: registrazione del rinvio, non pubblicazione. | Documentazione/registro admin esistente; nessuna migration preventiva. | Rischio leak sitemap/ricerca. Rollback: non applicabile. Acceptance: stato/data invariati e invisibilità verificata. Dip.: gate readiness. |

## 49–56 — Hub e Visual Evolution

| Prompt | Audit/gap e schema tecnico | File, migrazioni e test | Rischi, rollback, acceptance, dipendenze |
|---|---|---|---|
| 49 | Stesso readiness audit categorie; “Scienza e metodo” non supera i gate. | Category services/runbook; nessuna migration. | Rollback: mantenere stato. Acceptance: evidenza per ogni finding. Dip.: gate editoriali. |
| 50 | Nessuna pubblicazione autorizzata finché 49 è NO-GO. | Routing/sitemap/search tests già candidati; nessuna migration. | Rischio visibilità anticipata. Rollback: status scheduled/draft. Acceptance: assente da tutte le superfici. |
| 51 | `CategoryDiscoveryPageData` è una base; manca contratto hub incrementale. | Controller/vista categoria, componenti; nessuna migration salvo selezioni curate motivate. | Rischio cambiare URL. Rollback: sezione rimovibile. Acceptance: intro, selezione, Percorsi e link senza URL nuovi. |
| 52 | `CategoryHubCtrBenchmarkService` e eventi esistono; serve un primo hub solo dopo baseline. | Hub controller/view, analytics aggregate, browser/WCAG/CWV tests; migration solo se evento mancante. | Rischio interpretare campione piccolo. Rollback: feature flag/section off. Acceptance: confronto dichiarato e privacy preservata. |
| 53 | Home ha design system parziale. Schema: una modifica per famiglia di componenti. | Home Blade/CSS/browser tests; nessuna migration. | Rischio SEO/nav regressa. Rollback per commit. Acceptance: URL/meta/nav invariati. |
| 54 | Audit statico e lab esistono, ma serve matrice specifica hub/home. | Wcag, SEO, performance, screenshot tests. | Rischio correzioni estetiche non evidenziate. Rollback: correggere solo regressioni misurate. Acceptance: baseline comparabile. |
| 55 | Benchmark CTR categorie già ha controller/service; serve contratto periodo/denominatore. | `CategoryHubCtrBenchmarkService`, test periodo vuoto e divisione zero; nessuna migration salvo persistenza esplicita. | Rischio causalità inventata. Rollback N/A. Acceptance: limiti nel report. |
| 56 | Decisione evidence-based è documentale. | Nuovo decision record/documento; nessuna migration. | Rischio GO implicito. Rollback N/A. Acceptance: continuare/correggere/fermare con prove. Dip.: 52–55. |

## 57–64 — Speciale Turing e lettura

| Prompt | Audit/gap e schema tecnico | File, migrazioni e test | Rischi, rollback, acceptance, dipendenze |
|---|---|---|---|
| 57 | Esistono dossier Turing in `docs/02–06_Turing_*`; serve un indice editoriale unico, non contenuto inventato. | Documento editoriale; nessuna migration. | Rischio corpus insufficiente. Rollback N/A. Acceptance: pubblico/corpus/fonti/cronologia/visual/refresh espliciti. |
| 58 | Audit Turing esistenti; gap: soglia formale di completezza. | Audit docs + servizio/report eventuale; nessuna migration. | Rischio hub thin. Rollback: nessuna route pubblica. Acceptance: NO-GO finché fonti/corpus non testati. |
| 59 | `TuringPublicController` esiste; schema richiesto è non pubblico. | Route staff/prototipo, viste; migration nessuna. | Rischio indicizzazione. Rollback: rimuovere route interna. Acceptance: noindex, auth, nessun URL pubblico. |
| 60 | `TURING_EDITORIAL_ASSETS.md` e attribuzione media sono base; serve contratto unico visual. | Documento/schema media, test metadata; migration solo se credito/licenza non persistono. | Rischio licenze/alt incompleti. Rollback: non usare asset. Acceptance: fonte, didascalia, alt, licenza, peso, fallback. |
| 61 | Articolo ha partial Fonti/concept/Percorsi; serve audit gerarchia prima di cambiare markup. | Article views + SEO tests; nessuna migration. | Rischio JSON-LD/headings. Rollback: componenti isolati. Acceptance: markup SEO invariato. |
| 62 | Browser keyboard test esiste; manca journey integrato articolo. | Playwright, fixture titoli lunghi, screen-reader checklist manuale. | Rischio test non ripetibile. Rollback N/A. Acceptance: mobile/desktop/tastiera/focus. |
| 63 | `PublicPageSeoAudit` è base; serve regressione mirata alle modifiche articolo. | SEO/OG/JSON-LD tests; nessuna migration. | Rischio canonical/URL. Rollback: bloccare merge. Acceptance: sei invarianti verificati. |
| 64 | Prototipo non pubblico è possibile solo dopo 57–63. | Prototipo route/view e backlog; migration nessuna. | Rischio confondere prototipo con lancio. Rollback: non instradare. Acceptance: test, backlog finito, decisione documentata. |

## 65–70 — Search V2 e Percorsi

| Prompt | Audit/gap e schema tecnico | File, migrazioni e test | Rischi, rollback, acceptance, dipendenze |
|---|---|---|---|
| 65 | `TROVA_V1_DESIGN` e analytics esistono; benchmark va separato da personalizzazione. | Search services/controllers, report; nessuna migration preventiva. | Rischio dati di successo assenti. Rollback N/A. Acceptance: query/sinonimi/zero-result/click con limiti. |
| 66 | Schema: miglioramenti lessicali deterministici, no embeddings/API. | Search config/service/tests regressione; migration nessuna. | Rischio risultati storici peggiori. Rollback feature flag/config. Acceptance: benchmark prima/dopo. |
| 67 | Funzionale: implementare un filtro alla volta dopo 65–66. | Search controller/service/tests/browser; migration solo per filtri salvati (non prevista). | Rischio regressione ranking. Rollback flag. Acceptance: suite risultati esistenti. |
| 68 | `PercorsoCoverageAuditService` è base; gap: report punti morti/ponte. | Service/command/documento; nessuna migration. | Rischio suggerimenti editoriali spacciati per fatti. Rollback N/A. Acceptance: progressione e limiti espliciti. |
| 69 | Richiede conferma editoriale umana su una continuità. | Link suggestion/audit, test route; nessuna migration. | Rischio modifica contenuto reale. Rollback: non applicare; registrare proposta. Acceptance: conferma esplicita e misura aggregata. |
| 70 | Decisione Search V2 è documentale. | Decision record; nessuna migration. | Rischio rollout oltre prova. Rollback N/A. Acceptance: benchmark/regressioni/limiti. |

## 71–80 — Beta Speciali e consolidamento

| Prompt | Audit/gap e schema tecnico | File, migrazioni e test | Rischi, rollback, acceptance, dipendenze |
|---|---|---|---|
| 71 | Template Speciali: esistono assets/dossier Turing, non un contratto unico certificato. | Componenti Blade, route interna, CSS; migration nessuna. | Rischio seconda grammatica visiva. Rollback: feature flag/route interna. Acceptance: fonti/timeline/capitoli/visual unico. |
| 72 | Beta Turing resta interna finché gate 77. | Staff route/view, auth/noindex tests. | Rischio pubblicazione involontaria. Rollback: route off. Acceptance: nessun link pubblico. |
| 73 | Timeline: HTML-first richiesto. | Blade/CSS/JS opzionale, browser no-JS tests; nessuna migration. | Rischio motion/accessibilità. Rollback: fallback HTML. Acceptance: tastiera/reduced motion/testo completo. |
| 74 | Un visual verificabile richiede asset autorizzato; dipendenza editoriale/licenza. | Media metadata/asset docs, performance test; migration solo se contratto media insufficiente. | Rischio copyright. Rollback: placeholder non pubblico. Acceptance: sei metadati completi. |
| 75 | Audit beta combina strumenti esistenti. | Browser/performance/WCAG/media reports. | Rischio baselines incomparabili. Rollback N/A. Acceptance: mobile/desktop e limiti dichiarati. |
| 76 | Documentazione template comune. | Docs/component inventory; nessuna migration. | Rischio fork visuale. Rollback N/A. Acceptance: regole di riuso/variazione. |
| 77 | Raccolta evidenze GO/NO-GO, non decisione automatica. | Gate report; nessuna migration. | Rischio GO senza corpus. Rollback: NO-GO. Acceptance: corpus/fonti/UX/CWV/a11y/tempo/manutenzione. |
| 78 | Registro decisione Turing: interno, append-only preferibile. | Service/model/migration possibile + admin tests. | Rischio audit mutabile. Rollback migration reversibile. Acceptance: lancio/correzione/rinvio, owner, riesame. |
| 79 | CSS token/varianti: audit non distruttivo prima di rimozione. | CSS inventory, tests snapshot; nessuna migration. | Rischio rimuovere classe servita. Rollback commit. Acceptance: prova di inutilizzo. |
| 80 | Regressione/rollback superfici evolute. | QA matrix, browser/performance/SEO checks. | Rischio rollback non eseguibile. Rollback script/runbook verificato. Acceptance: una procedura per modifica. |

## 81–90 — affidabilità, Percorsi, fonti e report

| Prompt | Audit/gap e schema tecnico | File, migrazioni e test | Rischi, rollback, acceptance, dipendenze |
|---|---|---|---|
| 81 | `BACKUP_V2_OPERATIONS.md` e audit MariaDB esistono; formalizzare off-host senza esporre segreti. | Runbook/config example; migration nessuna. | Rischio falso backup. Rollback N/A. Acceptance: retention/cifratura/RPO/RTO/owner/alert/prova leggibilità. |
| 82 | Richiede ambiente isolato e credenziali backup; non realizzabile ora. | Script restore/test CI future; migration nessuna. | Rischio toccare produzione. Rollback: solo sandbox. Acceptance: restore documentato/gap. Dip.: storage isolato. |
| 83 | Runbook deploy/media/migration esistono; consolidare preflight/divieti/escalation. | Docs deploy/media/migrations; nessuna migration. | Rischio istruzioni obsolete. Rollback versionato. Acceptance: verifica post-azione. |
| 84 | `EvergreenSeasonalAuditReport` è base; coda richiede owner/priorità/review date. | Service/command/admin list; migration possibile se campi assenti. | Rischio modifica testi automatica. Rollback: report-only. Acceptance: nessun write editoriale. |
| 85 | `PercorsoPublicationReadinessService` è base. | Readiness report/documento; nessuna migration. | Rischio pubblicare Percorso incompleto. Rollback: decisione rinvio. Acceptance: 4 articoli/concetti/fonti/intro. |
| 86 | Suggerimenti interni esistono; applicazione richiede conferma umana. | Link suggestion flows/tests; migration nessuna. | Rischio edit automatico. Rollback: proposta non applicata. Acceptance: consenso tracciato. |
| 87 | Metriche aggregate, nessun profiling. | Analytics report/browser plan; migration solo aggregati necessari. | Rischio privacy/campione piccolo. Rollback N/A. Acceptance: limiti e device dichiarati. |
| 88 | `ContentSourcesRadarAudit` esiste; gap: brief legati solo a contenuti approvati. | Radar service/admin audit trail; migration possibile per brief/eventi. | Rischio fonti non approvate. Rollback: no publish/send. Acceptance: approvazione + audit trail. |
| 89 | `SocialPublication` esiste; bozze senza invio. | Admin draft service/tests; migration solo stato separato se assente. | Rischio spedizione automatica. Rollback: nessun delivery worker. Acceptance: contenuto approvato e ledger separato. |
| 90 | Report annuale è documentale. | Documento/report aggregate; nessuna migration. | Rischio dati incompleti. Rollback N/A. Acceptance: limiti e rinvii espliciti. |

## 91–100 — piattaforma interna e piano 2028

| Prompt | Audit/gap e schema tecnico | File, migrazioni e test | Rischi, rollback, acceptance, dipendenze |
|---|---|---|---|
| 91 | Command Center è base; inbox unica richiede modello/contratto interno. | Admin controller/views/services; migration possibile per item/stato/owner; feature tests. | Rischio automazione pubblicazione. Rollback flag/route interna. Acceptance: nessun publish automatico. |
| 92 | Fonti/media/link/SEO già hanno audit; score spiegabile da pesi dichiarati. | Health service/model opzionale, tests deterministici. | Rischio score opaco. Rollback: report-only. Acceptance: fattori e motivazioni esposti allo staff. |
| 93 | Modelli esistono ma contratti cross-domain non formalizzati. | DTO/validators/drift tests; migration solo dopo schema audit. | Rischio API pubblica involontaria. Rollback: classi interne. Acceptance: anti-drift e nessuna route API. |
| 94 | Salvataggi locali e studio mode richiedono evidenza di bisogno prima del rollout. | Frontend locale/accessibility prototype, browser tests; nessuna migration/account. | Rischio privacy/account creep. Rollback: local storage clear/versioned key. Acceptance: accessibile e senza account. |
| 95 | Pipeline media ha audit/varianti; dedup/licenze/staging da consolidare. | Media services/jobs/tests; migration possibile metadata licenza/hash. | Rischio cancellazioni distruttive. Rollback: staging e soft-retire. Acceptance: prova release senza delete. |
| 96 | Feature flags e audit trail esistono in parte. | Flag/observability services, runbook, tests 404/asset/perf; migration possibile log append-only. | Rischio telemetry personale. Rollback flags off. Acceptance: interno, aggregato, nessun deploy automatico. |
| 97 | Piano 2028 richiede owner e fonti, non generazione automatica articoli. | Documento editoriale; nessuna migration. | Rischio dati/fonte inventati. Rollback N/A. Acceptance: domande/fonti/ponte/refresh espliciti. |
| 98 | Evergreen audit esiste; modificare testi richiede verifica umana separata. | Audit report/link/media/revision tests; nessuna migration. | Rischio riscrittura editoriale. Rollback: solo proposta fino ad approvazione. Acceptance: link/immagini/revisioni verificati. |
| 99 | Pilot “Una domanda, tre prove” è design editoriale con quattro uscite. | Documento/prototipo interno; migration nessuna preventiva. | Rischio pubblicare senza fonti. Rollback: NO-GO. Acceptance: fonti commentate, link e metriche aggregate. |
| 100 | Kit visual: contract 60 è prerequisito; cinque asset dipendono da fonti/licenze. | Asset docs/componenti, a11y/performance tests; migration nessuna. | Rischio copyright/performance. Rollback: non distribuire asset. Acceptance: diagramma/timeline/grafico/didascalia accessibili e budget rispettato. |

## Stato finale e criteri di ripresa

- **Completati read-only/preparatori:** Prompt 1–100 hanno ora audit o scheda
  consolidata in questa PR e nelle PR draft #660–#662.
- **Pronti all’implementazione quando CI torna verde:** 2–4, 6–8, 10, 41–46,
  51–55, 61–63, 66–67, 71–73, 78–80, 84, 88–89, 91–96.
- **Rinviati per gate/dipendenze:** 17–18, 47–50, 57–60, 64, 69, 74, 77,
  81–82, 85–87, 97–100.
- **Decisioni umane indispensabili:** approvazione contenuti/fonti e gate
  categorie; continuità Percorsi; licenze visual; GO/NO-GO Trust/Turing;
  restore isolato e piano editoriale 2028.
- **Blocco trasversale:** CI fallisce prima di ogni step e non produce log.
  Nessuna PR funzionale o merge è autorizzata prima del ripristino di CI o
  test locali.
