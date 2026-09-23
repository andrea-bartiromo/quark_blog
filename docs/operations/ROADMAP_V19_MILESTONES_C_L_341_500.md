# Roadmap v19 — Milestone C–L: schede preparatorie 341–500

Stato: audit/pianificazione read-only. Nessun deploy, migrazione, modifica
produzione, pubblicazione automatica, contenuto editoriale reale, invio o raccolta
dati viene effettuato. Tutti i test e CI restano **NON_VERIFICATI**.

## C — Baseline, qualità, accessibilità e visual audit (341–360)

Qualità editoriale, link interni, discovery e SEO: rieseguire i comandi CLI
esistenti come report per SHA; separare completezza da accuratezza scientifica,
Percorsi attivi da link nel corpo e finding da correzioni. WCAG statico copre
landmark, heading, alt, focus e nome accessibile; screenshot desktop/mobile
richiedono ambiente browser idoneo e fixture non editoriali. Inventario CSS,
font, token, card/badge/CTA/immagini; budget CWV e metriche distinti per home,
articolo, categoria e Percorso. Template mensile, backlog UX, owner, riesame e
criterio di chiusura sono staff-only. File futuri: comandi/service audit,
Playwright, Blade/CSS; test: fixture, a11y, browser, CWV. Rollback: nessuna
scrittura; rimuovere solo report o asset di test.

## D — Trust, fonti e Design System (361–380)

Pilot Trust esclusivamente interno: audit candidati, fonti primarie, limiti,
owner, CTA, metrica, finestra e NO-GO; decision log append-only senza decisioni
fittizie e gate server-side futuri. Fonti: sezioni duplicate/struttura,
domini istituzionali e guida breve; tassonomia osservazione, consenso,
incertezza, limite, aggiornamento. Design System: audit tipografia/palette,
token spaziatura/raggi/bordi/ombre/focus, componenti condivisi, responsive,
tono visual/licenze, documentazione non pubblica, test statici e adozione
graduale con rollback CSS. Gate: review editoriale/design, CI/a11y e baseline.
Nessun restyling pubblico.

## E — Command Center e workflow (381–400)

Audit dei flussi bozza→review→programmato→pubblicato→manutenzione; vista
personale, Inbox, manutenzione e coda priorità sono staff-only, con stati,
transizioni, owner e audit trail. Guide operative definiscono triage,
conversione, archiviazione, ranking esplicito, deduplicazione e fallback.
Le viste di programmati, evergreen, link e discovery sono progetti non
mutanti; filtri/autorizzazioni richiedono test. Dashboard con dati minimi,
triage 15 minuti e riepilogo mensile. Futuri file: Filament resource/service,
policy e test auth/transizioni. Gate: CI; nessuna automazione di pubblicazione.

## F — Hub, ricerca e continuità (401–420)

Benchmark read-only ricerca (query, sinonimi, zero risultati, click); separare
lacune contenuto/interfaccia e mantenere esclusi record futuri. Search V2
senza embeddings/API/chatbot. Audit hub/Percorsi/Concetti e template
introduzione/card; suggerimenti link solo spiegabili e con conferma umana.
Home incrementale senza URL o gerarchia SEO cambiati. Test: esclusione
non-pubblicati, conferma link, CTR/discovery/seconda lettura/CWV pre-post.
Rollback per superficie; Homepage V3 è gated da dati e CI.

## G — Speciale Turing, Atlante e Museo (421–440)

Censire corpus Turing e astronomia; definire capitoli, fonti, timeline,
concetti, aggiornamento, beta interna e un visual verificabile accessibile.
Template Speciali riusabile; test navigazione/fonti/timeline/responsive e
metriche/costo/manutenzione. Museo: fenomeni osservati, modelli e ipotesi
distinti; esperienza 2D/scroll, sale e fonti/limiti/alternative testuali.
Dossier di ingresso non pubblico; test tastiera, movimento ridotto, contrasto
e performance. Gate: corpus, licenze, review scientifica/editoriale e CI;
nessun museo pubblicato.

## H — Affidabilità, manutenzione e distribuzione (441–460)

Audit read-only backup off-host, retention, RPO/RTO e rollback database/media/
cache/asset/front controller. Restore e preview SQL sono solo sandbox; coda
evergreen/freshness, radar fonti e taccuino privacy-minimizzato. Newsletter e
social: sole bozze da contenuti approvati, approvazione separata, audit trail e
test anti-invio automatico. Audit media crediti/fallback, varianti responsive,
staging equivalente e alert read-only. Report annuale e decisione 2028 basati
su capacità. Nessuna distribuzione.

## I — Fondazioni 2028 (461–480)

Calendario interno per Scienza/metodo, Spazio e Salute; domande/fonti/ponte/
metriche, manutenzione evergreen e quattro brief della serie “Una domanda,
tre prove”. Hub Scienza/metodo come guida editoriale, non SEO automatico.
Kit visual accessibile, licenze/fonti dati, pipeline media non distruttiva,
preview release, flag/audit, rollout/rollback, contratti dati interni e test
coerenza senza API. Opzioni lettura senza account; una sperimentazione P2
massima per trimestre e bisogno misurabile.

## L — Portafoglio 2028–2030 e gate (481–500)

Hub Salute con fonti primarie/limiti claim; newsletter Percorso e schede
didattiche condizionate a consenso, revisione e attività sicure. Archivio vivo,
soglie evergreen, domande lettori moderate e policy di carico; nessun commento
o invio automatico. Dossier 2030 e verticale nuovo richiedono corpus, quattro
contenuti, fonti, owner e manutenzione. Account, PWA, API, ricerca semantica,
chatbot, personalizzazione e monetizzazione restano gated con evidenza, budget
e rollback. Museo: una sala/pilota, rubriche per concetti speculativi e confine
tra divulgazione, metafora e fatto. Chiusura con report realizzato/verificato/
rinviato/ritirato/gated, mai con risultati inventati.

## Regole di implementazione

Per ogni futuro cantiere: file coinvolti da confermare leggendo integralmente
convenzioni e test; migrazioni solo con preview e sandbox; test auth, privacy,
a11y, performance, rollback e non-esposizione. Le categorie future conservano
stato programmato e restano fuori da navigazione, ricerca e sitemap fino ai
gate di readiness.

**Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.** Nessun controllo viene dichiarato passato.
