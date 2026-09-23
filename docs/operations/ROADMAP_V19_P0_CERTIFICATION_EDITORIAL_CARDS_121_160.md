# Roadmap v19 — P0: certificazione, SEO, qualità editoriale e categorie (121–160)

Stato: preparatorio/read-only. Nessuna modifica a route, comportamento pubblico,
database, migrazioni, workflow, segreti, dati editoriali reali o deploy. Le
categorie future restano programmate e non pubbliche: il motivo del rinvio è
**gate di readiness non raggiunti**, non assenza di decisione editoriale.

## Contratto comune

Ogni futura implementazione richiede branch/PR draft isolata, lettura integrale
dei file e test esistenti, test nuovi, CI verificabile e rollback. Audit e report
devono essere CLI/staff-only, idempotenti e privi di scritture; le scansioni di
media usano manifest e non cancellano mai file. Non sono autorizzate migrazioni
in questa milestone: ogni esigenza di schema richiede preview e scheda separata.

| Prompt | Audit/gap e schema tecnico | File candidati; test richiesti | Gate, rischio, rollback, acceptance |
|---|---|---|---|
| 121 | Report versionato per SHA di home, archivi, articolo, categoria, Percorso, ricerca e istituzionali | comando/service di audit; feature test per ogni superficie e JSON | CI; nessuna fetch esterna; rollback rimuove solo comando; report completo e stabile |
| 122 | Campione URL canoniche e matrice HTTP→HTTPS/www | audit URL/config; test redirect e host | ambiente pubblico autorizzato; rischio loop; rollback config isolata |
| 123 | Coerenza robots, sitemap index/News e host ambiente | service SEO/fixture; test file e sitemap | dati ambiente reali solo in staging; report senza scritture |
| 124 | Canonical assente/duplicato/host non ufficiale | parser HTML/audit; test casi negativi | CI e host ufficiale; findings spiegabili |
| 125 | Open Graph: titolo, descrizione, URL, tipo, immagine raggiungibile | audit metadata; test risposta immagine | asset autorizzati; nessuna rigenerazione media |
| 126 | JSON-LD solo attributi editoriali disponibili | validator/schema; test assenza campi inventati | review editoriale; errore esplicativo e rollback view |
| 127 | Audit 404/410/redirect storici, intenzionale vs errore | route inventory/audit; test status e redirect | inventario owner; nessuna nuova route senza CI |
| 128 | Matrice cache HTML/asset versionati/immagini | middleware/config audit; test header | rischio cache/rollback; configurazione solo dopo CI |
| 129 | Media DB↔root servita, manifest solo lettura | audit media; test file mancanti/extra | accesso staging; no delete, no sync |
| 130 | Prova manutenzione 503 e allowlist asset tecnici | middleware/view; test 503/asset | cambio comportamento: PR draft, staging e CI obbligatori |
| 131 | Accessibilità manutenzione: lingua, titolo, messaggio, no loop | Blade/a11y tests | comportamento pubblico: CI/staging obbligatori |
| 132 | Hero/card: dimensioni o layout reserve | views/components; browser CLS tests | asset reali e CI browser; rollback CSS/componenti |
| 133 | Alt informativo vs decorativo | audit DOM/media metadata; test ruolo | review editoriale; findings mai correzione automatica |
| 134 | Cover/caption/credito/fonte/licenza admin↔pubblico | resource/view/audit; auth + consistency tests | dati reali e licenze; PR draft separata |
| 135 | Asset/riferimenti orfani, report non distruttivo | service/command; test manifest | no cancellazione; acceptance: elenco con provenienza |
| 136 | Heading del main, componenti globali esclusi | DOM audit; fixture headings | report deterministico; no markup rewrite |
| 137 | Skip link, landmark, focus, accessible name CTA | browser/a11y tests | CI browser; rollback componenti |
| 138 | Screenshot baseline titoli lunghi/media mancanti/mobile | test browser/snapshot; fixture non editoriali | CI/browser/asset sandbox; nessun media reale |
| 139 | Gate pre-release: backup, migrazioni note, asset audit | checklist/runbook; test policy | owner e staging; nessun deploy |
| 140 | Certificazione P0 finale su staging equivalente | report/runbook; suite completa | staging/owner/CI e seconda run verde obbligatorie |
| 141 | Fonti: heading duplicati, wrapper, liste non sostanziali | checker/audit; tests HTML | no rewrite corpo; finding spiegabile |
| 142 | Fonte esterna vs lettura consigliata | policy/validator; tests rendering | convenzione editoriale approvata |
| 143 | Tassonomia primaria/istituzionale/review/divulgativa/contesto | enum/policy; test mapping | decisione editoriale e retrocompatibilità |
| 144 | Quality Gate con ragione spiegabile | checker/message map; unit tests | CI; nessun giudizio di accuratezza automatico |
| 145 | Revisione manuale: data, revisore, ragione | modello/audit trail; auth/append-only tests | migrazione potenziale: solo preview; privacy owner |
| 146 | rel/target esterni coerenti e accessibili | renderer/audit; DOM tests | CI; rollback template |
| 147 | Fonti datate per temi sensibili: suggerire riesame | report; unit tests date/classificazione | policy editoriale; no riscrittura automatica |
| 148 | Frasi/markup accidentali da editor/import/screenshot | scanner; fixture tests | falsi positivi spiegabili; no mutazione |
| 149 | Anti-duplicazione titolo SEO/visibile/canonical | checker; test collisions | host e dati reali protetti; no auto-rename |
| 150 | Pre-programmazione: cover, alt, fonti, SEO, struttura, link | checklist staff-only; auth tests | readiness editoriale; nessuna pubblicazione |
| 151 | “Mente e comportamento”: gap preciso contro quattro articoli | report read-only; test fixture | gate readiness non raggiunto; dati reali solo audit autorizzato |
| 152 | “Scienza e metodo”: gap preciso contro quattro articoli | report read-only; test fixture | gate readiness non raggiunto; nessuna visibilità |
| 153 | Introduzione categoria: scopo, confini, domande, Percorsi | brief non pubblico; rendering draft test | decisione/gate editoriale; no publish |
| 154 | Brief SEO futuro: intenti, titoli, meta, link, fonti | documento interno; policy review | no cambio URL/title/canonical |
| 155 | Badge/colore/descrizione semantici e accessibili lifecycle | components/tests a11y | CI browser e design review |
| 156 | Preview admin lifecycle bozza/programmata/pubblicata | Filament resource/view; auth tests | comportamento admin: draft/CI; no dati reali |
| 157 | Non-visibilità categorie future in feed/ricerca/sitemap/nav | query/route audit; feature tests | gate readiness; acceptance: zero esposizione |
| 158 | Lancio categoria: media e fallback | checklist/audit; test missing media | asset autorizzati; rollback feature flag |
| 159 | Decisione pubblica/rinvia con soglie e data riesame | decision record; validation/auth tests | owner editoriale; status non cambia visibilità |
| 160 | Matrice categoria↔contenuti/Concetti/Percorsi | planning registry; coverage tests | quattro contenuti e owner; no apertura automatica |

## Debito di verifica e dipendenze

**Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.** Nessun controllo viene dichiarato passato.
Prima di qualsiasi PR funzionale: rieseguire il debito P0 già registrato,
ripristinare CI con due run verdi e applicare i test della riga pertinente.

Dipendenze umane indispensabili: host canonico/staging (122–124), policy di
fonti e tassonomia (142–147), licenze/crediti (134, 268), owner/revisore e
privacy (145, 159), readiness delle categorie (151–160). Tutti i rinvii delle
categorie preservano date e stato programmato, senza anticipare visibilità.

Rollback comune: rimuovere feature flag, report o view della sola PR; mai
cancellare fonti, media, contenuti, record o URL. Nessun deploy.
