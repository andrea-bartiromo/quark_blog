# Kairus — dizionario metriche v1

Stato: interno/preparatorio. Copre i prompt Roadmap v19 161–162.
Non attribuisce causalità editoriale, non raccoglie nuovi dati e non modifica
contenuti, analytics o superfici pubbliche.

## Regola di classificazione

Ogni valore in un report deve essere etichettato come:

- **osservato**: estratto direttamente da una fonte con periodo e denominatore;
- **stimato**: calcolato da valori osservati con formula dichiarata;
- **non misurato**: dimensione non presente nella fonte;
- **inferenza editoriale**: interpretazione umana, mai un fatto automatico.

## Metriche organiche

| Metrica | Classe | Formula/denominatore | Fonte | Limiti e owner |
|---|---|---|---|---|
| Click organici | Osservato | somma `clicks` nel periodo importato | Search Console importato | Copertura limitata all’export; owner editoriale/SEO |
| Impression organiche | Osservato | somma `impressions` nel periodo importato | Search Console importato | Non equivale a lettura; owner editoriale/SEO |
| CTR organico | Stimato | `clicks / impressions`; null se impression = 0 | SearchConsoleBaselineReportService | Nessuna causalità su title o contenuto |
| Posizione media | Stimato | media ponderata sulle impression | SearchConsoleBaselineReportService | Null se impression = 0; non è ranking assoluto |
| Query non-brand | Osservato/classificato | query senza termini in `search-console.brand_terms` | Search Console importato | Regola deterministica, non analisi semantica |
| Device/Paese | Non misurato | — | export attuale | Il report restituisce null: vietato inventare breakdown |

## Metriche salute pubblica

| Metrica | Classe | Denominatore | Fonte | Limiti e owner |
|---|---|---|---|---|
| Finding aperti | Osservato | singolo dominio audit | PublicHealthBaselineService | Mai sommare domini diversi |
| Finding ad alta severità | Osservato | singolo dominio audit | PublicHealthBaselineService | Severità dipendente dalla regola dell’audit |
| Delta mensile open | Stimato | corrente meno baseline precedente dello stesso dominio | PublicHealthBaselineService | Non misura miglioramento editoriale |
| Pagine/elementi controllati | Osservato | `checked_count` o `total_count` dello stesso dominio | PublicHealthBaselineService | Denominatore separato per SEO, WCAG, link, media ecc. |

## Contratto di report

Ogni report deve dichiarare: periodo, fonte, denominatore, formula (se
stimato), dati assenti, owner e limiti. Una decisione editoriale può citare
un report soltanto come **evidenza**, registrando separatamente ragione e
responsabile.

## Acceptance e rollback

Acceptance: nessuna metrica senza fonte/periodo/denominatore; nessuna
inferenza presentata come osservazione; nessun tasso tra domini eterogenei.
Rollback: il documento è versionato; qualunque definizione sostituita conserva
data, motivazione e impatto sui confronti storici.

**Test/CI non eseguiti per indisponibilità quota GitHub Actions; verifica
obbligatoria al ripristino.** Revisione manuale del contratto, nessun controllo
dichiarato passato.
