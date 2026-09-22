# Roadmap v19 — P1: catalogo, misurazione e baseline (163–180)

Stato: audit e preparazione. Nessuna scrittura di dati editoriali o analytics.
Ogni implementazione funzionale resta draft fino alla verifica obbligatoria al
ripristino di CI.

| Prompt | Base esistente/gap | Implementazione e test necessari | Rischio, rollback e gate |
|---|---|---|---|
| 163 | Import Search Console e baseline esistono; serve contratto di validazione import. | Validatore colonne/date/URL/duplicati, fixture CSV malformate e report read-only. | Rischio dati incompleti scambiati per zero; rollback: nessuna importazione automatica. |
| 164 | Query e landing sono già aggregate. | Report che collega osservazioni senza dedurre causalità; test denominatore e assenza dati. | Decisione editoriale umana obbligatoria. |
| 165 | Opportunity scoring già separa landing deboli. | Soglia campione configurabile, test impression nulle e periodo vuoto. | Mai presentare opportunità come priorità automatica. |
| 166 | Coda CTR è candidata a report interno. | Soglia configurabile, ragione e approvazione umana; test autorizzazione. | Nessuna modifica title/SEO automatica. |
| 167 | Analisi seconda lettura richiede definizione privacy-first. | Documento eventi aggregati e test assenza identificativi personali. | Gate privacy/owner; nessun nuovo tracking senza necessità provata. |
| 168 | Percorsi e baseline esistono, non un attribuzione causale. | Report aggregato impression/click/profondità e limiti espliciti. | Campione minimo e finestra dichiarati. |
| 169 | Canonical/redirect audit esistono in parte. | Join diagnostico fra URL organiche e canonical/redirect; fixture coerenti/incoerenti. | Nessuna correzione redirect automatica. |
| 170 | Audit cannibalizzazione già segnala sovrapposizioni. | Test che producono finding, non verdetto di conflitto. | Decisione SEO/editoriale umana. |
| 171 | Audit fonti/media/link/SEO esistono separatamente. | Report mensile compositivo per dominio, date e dati mancanti. | Nessun indice opaco; rollback: report-only. |
| 172 | Evergreen audit esiste; coda richiede riesame motivato. | Record/read-only list con review_at, ragione, priorità e stato; migrazione solo dopo audit schema. | Mai imporre scadenza globale o riscritture. |
| 173 | Classificazione freshness da definire. | Policy interna e test di classificazione deterministica se implementata. | Tassonomia richiede owner editoriale. |
| 174 | Data “aggiornato il” richiede revisione editoriale tracciata. | Audit su revisioni e rendering; test che update tecnico non cambia la data. | Non modificare contenuti o date reali. |
| 175 | Nessuna baseline tempo affidabile. | Schema aggregato ricerca/scrittura/fonti/media/revisione/manutenzione; dati solo volontari aggregati. | Nessun monitoraggio individuale. |
| 176 | Capacità redazione singola dipende da 175. | Report scenario con capacità osservata e impegni espliciti. | Non usare come valutazione di produttività. |
| 177 | Concetti senza pagina pubblica esistono nel modello interno. | Audit stati attesa/candidato/ritiro, con ragione e owner. | Nessuna esposizione pubblica o cancellazione automatica. |
| 178 | PercorsoCoverageAudit è base. | Report contenuto insufficiente e proposte editoriali; test pagina non pubblicabile. | Nessuna pubblicazione prematura. |
| 179 | Link audit esiste. | Revisione trimestrale con owner e decisione umana; test export e scope. | Non sostituire link o anchor automaticamente. |
| 180 | Changelog metriche è documentale. | Registro interno con definizione precedente, nuova, data, owner e impatto. | Nessuna riscrittura della storia dei dati. |

## Dipendenze e ordine

1. 163, 169 e 170: qualità e integrità dei dati.
2. 164–166, 168 e 171–172: report e decisioni spiegabili.
3. 173–180: policy, capacità e manutenzione.
4. 167 richiede prima un gate privacy; non blocca i restanti prompt.

## Debito di verifica

- Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
  obbligatoria al ripristino.
- Ogni PR funzionale futura deve aggiungere fixture, test periodo vuoto,
  autorizzazione staff e assenza di scritture automatiche.
- Nessun controllo viene dichiarato passato in assenza di un esito osservabile.
