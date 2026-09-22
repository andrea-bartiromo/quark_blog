# Roadmap v19 — P1: Trust, metodo e design system (181–200)

Stato: preparatorio/read-only. Nessuna esposizione pubblica del pilot Trust o
restyling non misurato.

## Trust (181–188)

| Prompt | Stato e schema | Gate |
|---|---|---|
| 181 | `TrustPilotGateReadinessService` è la fonte di readiness: owner, contenuto approvato e fonti. | Tutti i requisiti soddisfatti, nessun GO implicito. |
| 182–184 | Vista interna e audit trail append-only: azioni di approvazione/revoca devono essere leggibili e una modifica contenuto invalida l’approvazione. | Test autorizzazione, immutabilità e invalidazione alla ripresa CI. |
| 185–186 | Vocabolario e CTA sono contratti editoriali: informare su evidenza/incertezza senza promessa di certezza. | Revisione editoriale esplicita; nessun copy pubblico ora. |
| 187–188 | Piano post-pilot e NO-GO/rollback sono documentali, con dati aggregati e comportamento reversibile. | Owner, soglie e data riesame. |

## Design system (189–200)

| Prompt | Base/gap | Acceptance e rollback |
|---|---|---|
| 189–191 | Audit palette, font, griglia e larghezze prima di token nuovi. | WCAG, titoli lunghi, mobile; rollback per famiglia token. |
| 192–193 | Card/badge/metadati/CTA e stati vuoto/errore richiedono componenti compatibili. | Semantica, focus, hover e reduced motion verificati. |
| 194–195 | Registro componenti deprecati e audit font/fallback. | Nessun refactor massivo; screenshot e CLS comparabili. |
| 196–198 | Contratto immagini e catalogo figure/timeline accessibili; screenshot approvati. | Credito/licenza/alt/fallback, desktop e mobile. |
| 199–200 | Processo di cambiamento e decisione v1. | Test superficie, rollback e prove visuali prima di dichiarare pronto. |

## Future PR funzionali

File candidati: token CSS, componenti Blade, viste admin Trust, servizi audit
trail e test Feature/Browser. Nessuna migrazione salvo audit schema che dimostri
l’assenza di campi necessari; una migrazione richiederà una PR separata.

**Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.** Nessun controllo dichiarato passato.
