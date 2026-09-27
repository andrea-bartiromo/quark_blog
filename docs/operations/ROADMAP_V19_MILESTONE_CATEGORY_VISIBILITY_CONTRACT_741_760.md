# Roadmap v19 — Milestone: contratto di visibilità categorie (741–760)

Stato: audit strettamente read-only, fotografia del 27 settembre 2026.
Base analizzata: `main` `4dce46e` (dopo il commit del Blocco 1, 701–720).
Nessun modello, migrazione, view, controller, dato editoriale reale o
configurazione è stato modificato. Nessuna PR aperta in questo blocco (vedi 757:
CI non verificabile, quindi ci si ferma al piano tecnico).

Questo blocco **non ripete** ciò che è già documentato in
`docs/operations/ROADMAP_V19_MILESTONE_B_CATEGORY_READINESS_321_340.md` (contratto
di readiness editoriale: quattro articoli, introduzione, SEO, Percorso, link,
owner, data di riesame — risposta già completa al prompt 751) né in
`docs/operations/ROADMAP_V19_CATEGORY_READONLY_CARDS.md` (schede per-categoria).
Qui si riportano solo le verifiche di codice nuove per questo ciclo.

## 741 — Modello dati e punti applicativi della visibilità

`app/Models/Category.php` è l'unica fonte di verità:
`Category::scopePubliclyVisible()` (query) e `Category::isPubliclyVisible()`
(istanza già caricata) implementano la stessa policy a due livelli, documentata
nel docblock dello scope:

- `is_active=false` → mai pubblica, qualunque `status`.
- `is_active=true, status=draft` → mai pubblica.
- `is_active=true, status=published` → pubblica subito (`published_at` è solo
  il dato "da quando", mai un secondo gate).
- `is_active=true, status=scheduled, published_at<=now()` → pubblica.
- `is_active=true, status=scheduled, published_at>now()` → non ancora pubblica.

Verificato con `grep` che questa policy è riusata (non duplicata) in **29 file**
applicativi, inclusi i tre punti critici del prompt 744 (menu, sitemap, ricerca —
dettaglio sotto). Nessun job schedulato promuove `scheduled→published`: la
visibilità è calcolata dinamicamente a ogni query.

## 742 — Ciclo di vita confrontato col modello richiesto

Il modello implementato (`draft`/`scheduled`/`published` + `published_at`
UTC-normalizzato via `setPublishedAtAttribute()`) corrisponde esattamente al
modello richiesto dal mandato. `booted()` garantisce l'invariante: una bozza non
trattiene mai una `published_at` residua da uno stato precedente; una categoria
pubblicata senza data esplicita prende `now()` invece di restare `null` (per
evitare un dato editoriale mancante nell'admin, non per un secondo gate di
visibilità — quel ramo non lo richiede).

## 743 — Casi limite della programmazione

| Caso | Comportamento verificato nel codice | Evidenza |
|---|---|---|
| Fuso orario | `published_at` sempre normalizzato a UTC in scrittura (`setPublishedAtAttribute`), convertito a `Europe/Rome` solo in lettura per l'editor (`publishedAtForEditors()`) | Stesso pattern di `Article`/`ContentCluster`, coerente in tutto il codebase |
| Data senza ora | Non rappresentabile: `scheduledAtFromEditorialInput(string $date, string $time)` richiede sempre entrambi i campi nel form editoriale | Firma del metodo, non un test eseguito qui |
| Categoria senza articoli | Vista pubblica gestita con `@forelse` (stato vuoto esplicito), non un `@if` che presuppone contenuto | `resources/views/categoria.blade.php:184` |
| Articolo programmato in categoria pubblica | L'articolo resta invisibile secondo la propria policy (`Article::scopePublished()`), indipendentemente dallo stato della categoria che lo contiene | Nessuna sovrapposizione delle due policy trovata nel codice letto |
| Categoria programmata con articolo pubblico | La categoria resta non raggiungibile (404 esplicito, vedi 746) anche se contiene articoli già pubblicati | `ArticleController::category()`, riga 43 |

Nessuno di questi casi è stato verificato con un'esecuzione di test in questo
blocco (CI non disponibile, vedi Blocco 1): la tabella riflette lettura statica
del codice, non un esito osservato.

## 744 — Ricerca, sitemap e menu condividono la stessa regola?

**Sì, confermato per lettura diretta, non per assunzione:**

- Menu (`app/Providers/AppServiceProvider.php:114-124`, view composer su
  `components.footer` e presumibilmente header): usa
  `$category->isPubliclyVisible()` con commento esplicito che rimanda allo
  scope.
- Sitemap (`app/Http/Controllers/SeoController.php:34`): usa
  `Category::query()->publiclyVisible()` con commento esplicito
  ("`publicOptions()`, non `options()`: una categoria bozza o programmata nel
  futuro non deve mai comparire in sitemap").
- Ricerca (`app/Services/Search/TrovaEntitySearchService.php:104,129`): usa
  `->publiclyVisible()`, con un commento che documenta la migrazione storica da
  `active()` a `publiclyVisible()` per allineare la policy.

Nessun punto di divergenza trovato in questi tre consumer. Non è stata verificata
l'assenza di divergenza in tutti gli altri 26 file che referenziano la policy
(fuori perimetro per questo blocco, che si concentra sui tre citati esplicitamente
dal prompt).

## 745 — Invalidazione cache allo stato della categoria

**Non esiste un problema di invalidazione cache applicativa, perché non esiste
una cache applicativa persistente su questo dato**: la memoizzazione in
`AppServiceProvider` usa `$request->attributes` (scope di singola richiesta, mai
condiviso fra richieste), e un grep esaustivo di `Cache::remember|put|forever` in
tutto `app/` trova un solo uso, estraneo (rate limiting login). La visibilità è
quindi ricalcolata dalla query ad ogni richiesta — nessuna finestra in cui un
cambio di stato non si riflette immediatamente lato applicativo. **Rischio
residuo non verificabile da qui**: cache HTTP/CDN/browser a livello di
infrastruttura, fuori dal codice applicativo e fuori dall'accesso di questa
sessione (stesso limite del Blocco 2).

## 746 — Route model binding e raggiungibilità diretta via URL

La route pubblica è `Route::get('/categoria/{slug}', [ArticleController::class,
'category'])` — **non** un binding Eloquent implicito su `{category}` (quello
esiste solo nelle route admin, dietro auth). Il controller carica la riga
manualmente e applica il gate esplicitamente:

```php
$categoryModel = Category::where('slug', $slug)->first();
if ($categoryModel && ! $categoryModel->isPubliclyVisible()) {
    abort(404);
}
```

Con un commento che cita esattamente lo scenario di questo prompt ("Una
categoria presente in DB (bozza/programmata futura/disattivata) non è mai
raggiungibile dalla sua pagina pubblica"). **Unico caso residuo, non un rischio
per categorie future**: una categoria "solo config" senza riga DB resta
raggiungibile com'è sempre stata (comportamento legacy pre-esistente, esplicito
nel commento, non applicabile a categorie non ancora create).

## 747 — Specifica di test (non implementata)

Specifica minima per una futura suite (da implementare quando CI è verificabile,
non ora):

1. `draft`: `isPubliclyVisible()` → `false`; route pubblica → 404; assente da
   menu/sitemap/ricerca.
2. `scheduled`, `published_at` futuro: stesso esito di (1).
3. `scheduled`, `published_at` passato (via time-travel `Carbon::setTestNow()`):
   `isPubliclyVisible()` → `true`; route pubblica → 200; presente in
   menu/sitemap/ricerca.
4. `published`, `published_at` null: `booted()` assegna `now()` in scrittura;
   `isPubliclyVisible()` → `true` comunque (il ramo published non controlla la
   data).
5. `is_active=false` con qualunque `status`: sempre `false`/404/assente,
   compreso il caso `published`.
6. Transizione `scheduled`→`published` esatta nell'istante in cui
   `published_at` diventa passato, senza intervento di un job (verifica che
   nessun cron sia richiesto per l'apertura).

## 748 — Piano di rollback per una futura PR sulle categorie

- **Migrazione**: nessuna nuova migrazione prevista per il solo contratto di
  visibilità (già implementato); se una futura PR la introducesse, il rollback
  standard Laravel (`migrate:rollback --step=1`) si applica, mai su database di
  produzione senza backup verificato (debito già aperto al Blocco 1).
- **Fallback dati**: `Category::options()`/`publicOptions()` già hanno un
  fallback a `config('laboratorio.categories')` quando la tabella non esiste o è
  vuota — un rollback di codice non lascia il sito senza categorie.
- **Cache**: nessuna da invalidare (745).
- **URL**: la route `/categoria/{slug}` non cambia struttura; un rollback di
  codice non altera URL già indicizzati.
- **Comportamento in caso di errore**: `options()` già cattura `\Throwable` e
  ricade sul fallback config — un errore di query non produce un 500 pubblico su
  scaffolding esistente, comportamento da preservare in qualunque nuova PR.

## 749 — Record esistenti per "Mente e comportamento" / "Scienza e metodo"

**Precisazione necessaria**: questi due nomi non sono `Category` ma
`ContentCluster` ("Percorso" / pacchetto editoriale non pubblico), provisionati
(se mai lo sono stati) solo tramite
`php artisan content-clusters:provision-non-public-package --apply` — comando
dry-run per default, mai invocato da alcun seeder o config di default (grep
esaustivo su `database/seeders/*.php` e `config/*.php`: zero occorrenze dei due
nomi/slug). In questo ambiente il database di sviluppo/test
(`database/testing.sqlite`) è vuoto (0 byte): non esiste alcun record, per
nessuna delle due, verificabile qui. Nessuno stato, slug, descrizione o data è
stato alterato — non è stata eseguita alcuna migrazione o seed in questo blocco.

## 750 — Citazioni premature di categorie future

Verificato per lettura statica (nessuna categoria "Mente e comportamento" /
"Scienza e metodo" esiste come `Category` — vedi 749). Per il contratto generico
"categoria futura" (qualunque `Category` con `status` draft/scheduled non ancora
aperta): il gate 746 impedisce la pagina pubblica; menu (744) e sitemap (744) la
escludono già. Non verificato in questo blocco, per assenza di dati reali da
ispezionare: JSON-LD e Percorsi pubblici — entrambi da riprendere quando esiste
almeno una categoria realmente programmata da osservare, per evitare una verifica
solo teorica dichiarata come conclusiva.

## 751–753 — Criteri di readiness e checklist editoriali

**Già coperti, non duplicati**: i criteri minimi (introduzione, intento di
ricerca, quattro articoli, fonti, immagine licenziata, Percorso, owner, data di
riesame) sono documentati in
`docs/operations/ROADMAP_V19_MILESTONE_B_CATEGORY_READINESS_321_340.md`
(prompt 324–325) e le schede per-categoria in
`docs/operations/ROADMAP_V19_CATEGORY_READONLY_CARDS.md`. Nessun contenuto reale
è stato scritto o pubblicato in nessuno dei due documenti né in questo blocco.

## 754 — Stati vuoti, paginazione, immagini mancanti, descrizioni lunghe

- Stato vuoto: `@forelse` in `categoria.blade.php` (non un `@if` implicito) —
  gestito esplicitamente.
- Paginazione: `$articles->links('components.pagination', ...)`, componente
  dedicato.
- Immagini mancanti: `getImageUrlAttribute()` restituisce `null` se `image` è
  vuoto (nessuna eccezione); il comportamento della view in quel caso non è
  stato letto in dettaglio in questo blocco.
- Descrizioni lunghe: non verificato (richiederebbe lettura del CSS/troncamento
  nella view, fuori perimetro di questo blocco read-only sul solo contratto di
  visibilità).

## 755 — Meta tag: distinzione pubblica/non pubblica

La domanda non si pone nei termini previsti: una categoria non pubblica non
raggiunge mai il punto in cui vengono renderizzati i meta tag, perché il
controller abortisce con 404 prima di costruire `$data` per la vista (746). La
distinzione è quindi strutturale (nessuna risposta 200 = nessun meta tag
servito), non affidata a un meta tag differenziale sulla stessa pagina. Trovato
anche un meta `noindex,nofollow` condizionato a `$previewMode`, ma la variabile
non risulta impostata `true` in nessun punto ispezionato del percorso pubblico in
questo blocco — verosimilmente riservato a una rotta di anteprima admin distinta,
non confermato con certezza qui.

## 756 — Rischio di indicizzazione accidentale

- Link interni: nessuno trovato verso categorie future (750, verifica parziale
  per assenza di dati).
- Cache: nessuna a livello applicativo (745); CDN/browser fuori portata di
  questa sessione (Blocco 2).
- Preview: percorso `$previewMode` non tracciato con certezza fino in fondo
  (755) — debito aperto, non un rischio confermato.
- Tag social (OG/Twitter): non ispezionati in questo blocco per le categorie
  specificamente (trattati in modo generico nel Blocco 4, prompt 769, per non
  duplicare).

## 757–760 — PR draft per il contratto di visibilità

**CI non verificabile (Blocco 1, 701–720): ci si ferma qui, nessuna PR aperta.**
Se e quando la CI torna disponibile, il piano tecnico è: (757) una PR draft
minima limitata al contratto di visibilità — ma il contratto esiste già
interamente nel codice attuale, quindi la PR eventuale si limiterebbe a (758) i
test mirati della specifica del prompt 747, senza toccare (759) query o
comportamento già corretti. La revisione riga-per-riga (760) di una PR che non
esiste ancora non è applicabile.

## Sintesi

Il contratto di visibilità delle categorie è, sulla base della sola lettura del
codice, già implementato in modo coerente su tutte le superfici esplicitamente
richieste dal mandato (menu, sitemap, ricerca, route pubblica). Il lavoro utile
residuo per questo blocco non è codice nuovo ma: (a) la specifica di test del
747, da implementare quando la CI è verificabile; (b) la verifica di
JSON-LD/Percorsi pubblici del 750, rinviata per assenza di un caso reale da
osservare; (c) il chiarimento del percorso `$previewMode` (755/756), aperto come
debito.
