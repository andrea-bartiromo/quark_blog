# Ruoli delle associazioni articolo–Percorso V1

## Scopo

Ogni associazione nella pivot `article_content_cluster` ha un ruolo esplicito:

- `step`: tappa della sequenza editoriale guidata;
- `further_reading`: approfondimento associato ma fuori dalla sequenza.

`is_primary` resta indipendente: indica la precedenza editoriale già esistente fra Percorsi, non il ruolo di lettura.

## Compatibilità iniziale

La migrazione aggiunge `role` con default `step`. Tutte le associazioni esistenti conservano quindi il comportamento precedente. Questa PR non riclassifica articoli, non sposta posizioni, non modifica primary, pillar, transizioni, date o contenuti.

## Comportamento pubblico

Solo le tappe:

- ricevono numero, precedente/successivo e totale;
- contribuiscono a tempo di lettura, ItemList strutturata e stato lifecycle;
- rispettano lo stop al primo membro non pubblico.

Gli approfondimenti pubblicati appaiono singolarmente in “Per approfondire”. Un approfondimento non pubblico viene omesso e non blocca le tappe. La policy di pubblicazione resta `Article::published()`.

## Deploy

1. Eseguire la migrazione additive.
2. Distribuire il codice che legge `role`.
3. Verificare che ogni membership legacy abbia `role=step`.
4. Solo dopo una revisione editoriale separata, classificare eventuali approfondimenti uno per volta o con un piano approvato.

## Rollback

Non eseguire il rollback della migrazione se esiste almeno un `further_reading`: la migration down si arresta esplicitamente. Prima di un rollback incompatibile occorrono una decisione editoriale documentata e una verifica delle associazioni, perché eliminare il campo farebbe trattare di nuovo gli approfondimenti come tappe.

## Limiti

La capacità tecnica non impone un massimo di tappe e non applica alcun piano ai Percorsi esistenti, inclusi quelli programmati e vuoti.