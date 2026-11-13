# Ruoli delle associazioni articolo–Percorso V1

## Scopo

Ogni associazione nella pivot `article_content_cluster` ha un ruolo esplicito:

- `step`: tappa della sequenza editoriale guidata;
- `further_reading`: approfondimento associato ma fuori dalla sequenza.

`is_primary` resta indipendente: indica la precedenza editoriale già esistente fra Percorsi, non il ruolo di lettura.

## Compatibilità iniziale

La migrazione aggiunge `role` con default storico letterale `step`. Tutte le associazioni esistenti conservano quindi il comportamento precedente. Questa PR non riclassifica articoli, non sposta posizioni, non modifica primary, pillar, transizioni, date o contenuti.

## Comportamento pubblico

Solo le tappe:

- ricevono numero, precedente/successivo e totale;
- contribuiscono a tempo di lettura, ItemList strutturata e stato lifecycle;
- rispettano lo stop al primo membro non pubblico;
- determinano il conteggio nelle card pubbliche, in indice e Home;
- rendono visibile il pillar come “Si parte da” soltanto quando il pillar è nel prefisso pubblico.

Gli approfondimenti pubblicati appaiono singolarmente in “Per approfondire”. Un approfondimento non pubblico viene omesso e non blocca le tappe. La policy di pubblicazione resta `Article::published()`.

## Deploy

1. Preparare la release candidata che contiene la migration, senza ancora commutare il codice servito.
2. Eseguire **dalla directory della release candidata** la migration verso il database previsto per il deploy. La migration usa il letterale storico `step`, non costanti di `ContentCluster`, quindi non dipende dal codice della release precedente:

   ```bash
   php artisan migrate --force
   ```

3. Verificare in sola lettura che non esistano ruoli diversi da `step` subito dopo la migration:

   ```bash
   php artisan tinker --execute='
   echo \Illuminate\Support\Facades\DB::table("article_content_cluster")
       ->where(function ($query) {
           $query->whereNull("role")->orWhere("role", "!=", "step");
       })
       ->count().PHP_EOL;
   '
   ```

4. Solo dopo distribuire/commutare il codice che legge `role`.
5. Solo dopo una revisione editoriale separata, classificare eventuali approfondimenti uno per volta o con un piano approvato.

## Rollback del codice

Il rollback del **codice** a una release che ignora `role` è incompatibile se esiste anche una sola associazione non `step`: il vecchio codice la interpreterebbe come tappa, anche lasciando la colonna nel database.

Prima di qualunque rollback del codice, eseguire soltanto questo controllo read-only:

```bash
php artisan tinker --execute='
$rows = \Illuminate\Support\Facades\DB::table("article_content_cluster")
    ->select("role")
    ->selectRaw("COUNT(*) AS total")
    ->where(function ($query) {
        $query->whereNull("role")->orWhere("role", "!=", "step");
    })
    ->groupBy("role")
    ->get();
echo json_encode($rows, JSON_PRETTY_PRINT).PHP_EOL;
'
```

- Se il risultato è vuoto, il rollback del codice può essere valutato secondo il runbook generale.
- Se contiene `further_reading`, `null` o qualsiasi altro valore inatteso, **non** ripristinare codice che ignora il ruolo.
- Non convertire, cancellare o riclassificare automaticamente alcuna associazione.
- Occorrono una decisione editoriale documentata e una procedura separata, approvata, prima di tornare a codice incompatibile.

## Rollback dello schema

Il rollback dello **schema** è un’operazione distinta e non risolve l’incompatibilità del codice.

La migration `down()` rifiuta di rimuovere la colonna se trova `role` nullo o qualsiasi `role != step`, inclusi valori inattesi. Non è lecito aggirare il blocco: rimuovere `role` farebbe rientrare implicitamente gli approfondimenti nella sequenza guidata per il codice precedente.

Con sole associazioni `step`, il rollback dello schema resta tecnicamente possibile. Va comunque eseguito soltanto dopo avere verificato che il codice servito sia compatibile con l’assenza della colonna.

## Limiti

La capacità tecnica non impone un massimo di tappe e non applica alcun piano ai Percorsi esistenti, inclusi quelli programmati e vuoti.

## Conclusione editoriale e seconda migration

Il follow-up del 13 novembre aggiunge la migration
`2026_11_13_090000_add_completion_mode_to_content_clusters_table`.
Usa il default letterale storico `automatic`, indipendente dal modello.
Aggiunge soltanto la colonna; non modifica lifecycle, date, tappe o primary.

Il form admin separa lo stato attuale dalla modalità di conclusione:

- automatic: updating diventa complete quando il prefisso copre tutte le
  tappe configurate, come prima;
- editorial: solo la redazione imposta complete, anche quando tutte le
  tappe attualmente associate sono pubbliche.

La modalità è validata lato server. Un update che non invia il campo
preserva la scelta esistente; una creazione senza campo usa automatic.
Non viene attivata editorial automaticamente per nessuno dei nove Percorsi.

Un futuro deploy deve eseguire entrambe le migration additive dalla
release candidata prima dello switch del codice. Nessuna migration reale
è autorizzata da questa documentazione. Il piano dati successivo dovrà
prevedere esplicitamente la modalità editoriale dove necessaria, insieme
alle verifiche e al backup dei campi precedenti.

### Rollback di codice e schema

Oltre al controllo dei ruoli, verificare le modalità prima del rollback:

```bash
php artisan tinker --execute='
$rows = \Illuminate\Support\Facades\DB::table("content_clusters")
    ->select("completion_mode")
    ->selectRaw("COUNT(*) AS total")
    ->where(function ($query) {
        $query->whereNull("completion_mode")
            ->orWhere("completion_mode", "!=", "automatic");
    })
    ->groupBy("completion_mode")
    ->get();
echo json_encode($rows, JSON_PRETTY_PRINT).PHP_EOL;
'
```

Il comando presuppone che la colonna sia stata migrata; non eseguirlo prima.
Un risultato non vuoto blocca il rollback a codice che ignora completion_mode:
lasciare la colonna presente non impedirebbe a quel codice di concludere i
Percorsi editoriali. Non convertire automaticamente editorial in automatic,
non modificare lifecycle per aggirare il blocco e non eliminare righe.
Serve una decisione editoriale distinta. La stessa guardia è nel down()
della nuova migration e include valori inattesi o nulli. Lo schema normale
non ammette NULL. Con sole righe automatic il down è consentito.

Il controllo del ruolo su article_content_cluster rimane indipendente e
necessario: entrambi devono consentire l'operazione. Anche il rollback
parziale che rimuove soltanto la seconda migration deve rispettare questo
vincolo di compatibilità.
