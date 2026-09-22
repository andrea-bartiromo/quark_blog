# Roadmap v19 — categorie e hub: schede read-only (Prompt 11–20)

## Esito audit

I Prompt 11–16 sono già coperti dal contratto esistente:
`Category` espone `draft|scheduled|published`, `published_at` UTC con
input Europe/Rome e una sola policy `isPubliclyVisible()`. La migration
`2026_09_11_090000_add_scheduled_publication_to_categories_table.php` è già
presente. Le categorie non pubbliche sono escluse da routing, navigazione,
ricerca, sitemap e dati strutturati; l'anteprima è staff-only e noindex.
`category:publication-readiness` controlla descrizione, immagine, colore,
articoli, Percorsi e data senza scrivere.

Non sono necessarie nuove migrazioni o modifiche funzionali per 11–16. Alla
ripresa CI: ricertificare `CategoryScheduledPublicationTest`,
`CategoryTemporalVisibilityIntegrationTest`, i test admin e il comando JSON.

## Prompt 17 — Mente e comportamento

**Stato:** rinviato: gate di readiness non raggiunti; nessun contenuto inventato.

Scheda pronta: creare un pacchetto interno con requisiti, introduzione
approvata dall'editor, SEO, quattro domande solo dopo approvazione delle fonti,
owner e gate. File candidati: nuovo documento in `docs/editorial-packages/`;
nessuna migration. Acceptance: nessuna categoria, URL o sitemap pubblici;
tutte le fonti candidate sono istituzionali/verificabili; gate di readiness
superati. Date e stato programmato restano invariati fino al gate. Rollback:
conservare la bozza non pubblica e registrare il rinvio.

## Prompt 18 — Scienza e metodo

**Stato:** rinviato: gate di readiness non raggiunti.

Stessa scheda del Prompt 17 con lista iniziale di fonti candidate da verificare
da parte dell'editor; nessuna fonte o testo viene aggiunto automaticamente.
Gate: package completo, owner, domande approvate, data programmata mantenuta e readiness categoria. Fino al superamento resta invisibile a URL pubbliche, navigazione, ricerca e sitemap.

## Prompt 19 — strategia sitemap/ricerca post-pubblicazione

**Stato:** coperto dal contratto, da formalizzare per ogni categoria futura.

`Category::publicOptions()` e `scopePubliclyVisible()` governano sitemap,
ricerca e navigazione dopo l'istante `published_at`. Scheda di acceptance:
categoria futura invisibile prima del gate; presente dopo il gate in sitemap,
ricerca e dati strutturati; test al confine temporale. Nessuna migration.

## Prompt 20 — runbook pubblica/rinvia categoria

**Stato:** documentazione da completare, non funzionale.

Contenuto: preflight `category:publication-readiness --json`, verifica
superfici pubbliche, decisione umana, smoke post-azione e rollback tramite
stato/data; divieto esplicito di alterare articoli o dati di produzione fuori
procedura. File candidato: `docs/CATEGORY_PUBLICATION_RUNBOOK.md`.
Il runbook non autorizza la pubblicazione automatica.

## Blocco trasversale

CI non disponibile: ogni job fallisce prima di qualunque step e non produce
log. Questa scheda non apre né autorizza PR funzionali; ogni lavoro futuro
richiede CI o test locali ripristinati.
