# Analytics degli interattivi in articolo

Gli eventi partono con GA4 già caricato e dopo il consenso Analytics, secondo le esclusioni descritte in [Analytics Hygiene](ANALYTICS_HYGIENE.md). Ogni evento è contato al massimo una volta per blocco e caricamento. I parametri sono `article_id` e `interactive_id`. Il tracciamento non aggiunge salvataggi nel browser e non invia risposte, scelte o risultati numerici.

| Evento | Condizione |
| --- | --- |
| `article_interactive_view` | Almeno metà del titolo del blocco entra nella finestra del browser. |
| `article_interactive_start` | Prima interazione tracciabile con il blocco. |
| `article_interactive_result` | Prima spiegazione aperta, primo risultato ricalcolato o conclusione del quiz. |

Per aggiungere un blocco, assegnare alla radice un `data-interactive-id` stabile in formato kebab-case e collegare il suo titolo con `aria-labelledby`. Usare `data-interactive-start-on-click` sul pulsante iniziale oppure `data-interactive-start-on-change` sul gruppo di radio. Usare `data-interactive-result-on-open` sulla spiegazione racchiusa in un `details` inizialmente chiuso. I simulatori emettono `new Event('kairus:interactive-result')` dalla radice dopo avere aggiornato il risultato in risposta al lettore. I quiz che richiedono un avvio tracciato aggiungono `data-interactive-requires-start` alla radice.

Il quiz microonde usa lo stesso schema degli esercizi. L'apertura **Confronta media e mediana** vale come avvio e risultato. I simulatori registrano avvio e risultato al primo ricalcolo richiesto dal lettore. Per gli esercizi a scelta, l'apertura diretta della spiegazione conta anche come prima interazione.

In GA4 configurare `interactive_id` e `article_id` come dimensioni personalizzate con ambito evento. Controllare i tre eventi in Tempo reale dopo il rilascio, quindi usare un'Esplorazione per confrontare per componente conteggio eventi e utenti totali per evento. Interpretare risultato/avvio secondo il tipo di blocco. Le visualizzazioni storiche dell'articolo non ricostruiscono le interazioni precedenti al rilascio. Le azioni eseguite senza JavaScript non sono misurate.

Verifica locale del tracciamento con `node --test tests/js/article-interactive-analytics.test.cjs`.
