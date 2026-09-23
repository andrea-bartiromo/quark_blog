# Roadmap v19 — P2: affidabilità, media e manutenzione (261–280)

Stato: preparatorio/read-only. Nessun restore, cleanup, migrazione, modifica
alla document root o azione su produzione è autorizzata da questa milestone.

| Prompt | Piano tecnico | Rischio/gate |
|---|---|---|
| 261–262 | Definire RPO/RTO realistici e inventario backup, media, configurazioni, owner e retention. | Conferma owner/infrastruttura; nessun valore dichiarato come capacità provata. |
| 263–264 | Prova restore solo in sandbox e verifica checksum/leggibilità/campionamento. | Ambiente isolato indispensabile; mai DB o document root produzione. |
| 265–266 | Runbook recupero media con manifest e fonti verificabili. | Vietati sync distruttivi e `--delete` sulla root servita. |
| 267 | Pipeline dedup solo staging/proposta. | Nessun originale eliminato senza prova e conferma esplicita. |
| 268–270 | Audit licenze, crediti, source URL, fallback, varianti WebP e drift tra root app/servita. | Nessuna modifica media o contenuto reale. |
| 271 | Report drift asset Git/pubblici/non versionati con classificazione sicura. | Read-only; output non cancella né sovrascrive. |
| 272–273 | Preview migrazioni e checklist FK/indici/rollback/stato parziale. | Qualsiasi migrazione resta PR separata e draft con test MariaDB. |
| 274–275 | Verifica front controller/`.htaccess` e procedura release separando codice, asset e media persistenti. | Nessun deploy o copia asset automatica. |
| 276–277 | Audit log e alert passivi per 404/media/backup/cache. | PII redaction e nessuna notifica esterna automatica. |
| 278–279 | Riesame catalogo e policy ritiro/aggiorna/conserva evergreen. | Decisione editoriale umana; nessuna cancellazione automatica. |
| 280 | Simulazione documentata incidente media in sandbox. | Dipende da 261–266 e owner ambiente isolato. |

## Future PR funzionali e test

- servizi/command read-only: test fixture, nessuna scrittura, assenza di `--delete`;
- migrazioni: preview SQL, test MariaDB 11.4, rollback e schema parziale;
- media: manifest, hash, percorso root app/servita e test no-overwrite;
- runbook: prova sandbox e registrazione RPO/RTO osservati, non stimati.

## Debito di verifica

**Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.** Nessun controllo viene dichiarato passato.
