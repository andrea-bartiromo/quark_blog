# Roadmap v19 — P2: 2028–2030, didattica e Museo dell’Universo (281–300)

Stato: pianificazione read-only. Questo documento non crea contenuti editoriali,
newsletter, raccolte di dati, route, API, account, PWA, visual o modifiche al
comportamento pubblico. Le date restano programmatiche: nessuna visibilità viene
anticipata.

## Audit e principio di implementazione

L’audit preparatorio conferma che i prompt richiedono prima contratti editoriali,
privacy, accessibilità, licenze e misure aggregate. Qualunque futura
implementazione dovrà essere su PR draft isolata: leggere integralmente i file
coinvolti e i test/convenzioni esistenti, usare solo dati autorizzati, aggiungere
test e non attivare nulla senza CI ripristinata. Non sono previste migrazioni in
questa milestone; se una proposta le richiederà, la PR si fermerà alla scheda
tecnica e alla preview dello schema.

## Piano, didattica e governance (281–289)

| Prompt | Schema/risultato preparato | File candidati e test futuri | Gate, rischi e rollback |
|---|---|---|---|
| 281 | Piano annuale per Scienza e metodo, Spazio e Salute: domanda, fonti, ponte, owner, refresh | schema interno di planning; test validazione campi | owner e fonti approvati; rollback: annullare la pianificazione senza pubblicare |
| 282 | Pilot “Una domanda, tre prove”: quattro uscite, fonti commentate, un solo criterio per ciclo | modello staff-only e policy; test stato/nessuna pubblicazione | quattro contenuti approvati e criterio umano; nessun GO automatico |
| 283 | Newsletter Percorso: consenso esplicito, solo contenuti approvati, cadenza mensile | servizio/queue/mailer e test consenso, opt-out, destinatari | privacy, provider e decisione business; rollback: disabilitare invio, mai dati fittizi |
| 284 | Scheda didattica: glossario, domande, attività sicure e fonti docenti per cinque articoli | modello interno/validator; test rendering e sanitizzazione | contenuti e revisione docenti; nessuna pubblicazione automatica |
| 285 | Pilot docenti: chiarezza e fattibilità, non valutazione degli studenti | protocollo anonimizzato; test aggregazione e minimizzazione | autorizzazione/privacy; rollback: cessare raccolta e conservare solo quanto autorizzato |
| 286 | Archivio vivo: aggiornato-il tracciato, correzioni, fonti sostituite, coda refresh | audit trail editoriale; test immutabilità e permessi | ogni data richiede update reale; rollback: revoca del record, non riscrittura silente |
| 287 | Domande lettori: revisione umana, privacy, nessuna promessa automatica | inbox staff-only, policy retention; test auth/CSRF/rate-limit | DPIA/consenso e owner; rollback: chiusura raccolta e cancellazione solo autorizzata |
| 288 | Gate verticale: domanda osservata, quattro contenuti, fonti, owner, costo | checklist e registro decisioni; test completezza | readiness non raggiunta = rinvio, non apertura pubblica |
| 289 | Riesame 2030: chiusura/consolidamento formati con evidenze | template decisionale e archivio interno | decisione editoriale umana; rollback: deprecazione reversibile, URL preservati |

## Museo dell’Universo condizionato (290–300)

| Prompt | Schema/risultato preparato | File candidati e test futuri | Gate, rischi e rollback |
|---|---|---|---|
| 290 | Dossier fattibilità: osservato vs modello teorico vs visual artistico | documento/metadata; test etichette obbligatorie | fonti e licenze; nessuna visualizzazione prodotta |
| 291 | Corpus minimo: buchi neri, stelle, galassie/quasar, distanze, esopianeti, metodo | registro corpus; test copertura/fonte per voce | corpus e owner completi |
| 292 | Tassonomia “osservato/ipotesi teorica”: wormhole e buchi bianchi esplicitamente teorici | enum/validator e test regressione label | review scientifica/editoriale; rollback: rimuovere solo il draft |
| 293 | Museo 2D/scroll accessibile, HTML-first; nessun requisito WebGL/3D | Blade/CSS/JS opzionale; test no-JS, tastiera, WCAG | prototipo interno, CI e review accessibilità |
| 294 | Mappa concettuale: sale, domande, articoli, fonti, limiti | schema relazionale solo documentato; test link/fonte | contenuti esistenti e approvazione anchor |
| 295 | Exhibit buchi neri: un concetto, visual verificabile, fonti, fallback testuale | componente exhibit + media manifest; test alt/caption/fallback | licenza, evidenza e asset autorizzato; rollback feature-flag/view |
| 296 | Metriche aggregate: completamento, comprensione auto-riferita, fonti aperte, link | event contract/privacy review; test assenza di profiling | base legale, minimizzazione, retention; disabilitazione eventi reversibile |
| 297 | Accessibilità: tastiera, reduced motion, contrasto, contenuto lineare | test browser/a11y/manuali | CI browser e revisione indipendente obbligatorie |
| 298 | Budget: peso, LCP, JS opzionale, responsive; offline non richiesto | performance budget/config e test Lighthouse/CWV | asset reali e staging equivalente; rollback asset/view |
| 299 | Gate GO/NO-GO: corpus, fonti, licenze, owner, manutenzione, utenti, costi | checklist firmabile e registro decisioni | tutti i gate necessari; no GO per default |
| 300 | Decisione Speciale solo dopo evidenze del template e beta Turing | decision record con date di riesame | risultati reali richiesti; rinvio conserva URL e contenuti esistenti |

## Contratti trasversali

- Stato programmato e readiness sono separati dalla visibilità pubblica.
- Nessuna newsletter, raccolta di domande o telemetria è attivabile senza
  consenso, base legale, retention e owner espliciti.
- Ogni visual informativo richiede fonte, licenza, alt, caption e fallback
  lineare; ogni contenuto teorico deve riportare l’etichetta di incertezza.
- I dati di misura sono aggregati, con minimizzazione e senza profiling.
- Test attesi: autorizzazione, privacy/minimizzazione, validazione contratti,
  no-JS/tastiera/reduced-motion, WCAG, performance e rollback.

## Debito di verifica e priorità

**Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.** Nessun controllo viene dichiarato passato. Prima
di una PR funzionale: ripristinare CI, eseguire i test P0 già in tracking,
confermare una seconda run verde, poi applicare i test specifici qui elencati.
Priorità successiva: preparare solo le schede P0 121–160 compatibili; le
implementazioni del presente blocco restano condizionate ai gate indicati.

Rollback comune: feature flag o rimozione della sola superficie draft; nessuna
cancellazione automatica di media, fonti, dati o URL. Nessun deploy.
