<?php

/*
|--------------------------------------------------------------------------
| Continua da qui — associazioni editoriali esplicite
|--------------------------------------------------------------------------
|
| Ogni voce è una singola destinazione editoriale:
|
| [
|     'source_article_id' => 123,
|     'target_article_id' => 456,
|     'reason' => 'Motivazione breve in testo semplice.',
| ],
|
| Le voci restano volutamente vuote finché la redazione non approva una
| coppia reale. La destinazione deve essere pubblica ora; una voce non
| valida, autoreferenziale, rivolta al precedente del Percorso o non più
| pubblica viene ignorata e il sito conserva il fallback normale.
|
*/

return [
    [
        'source_article_id' => 34,
        'target_article_id' => 33,
        'reason' => 'Per capire che cosa c’è dietro l’IA generativa, scopri come un modello linguistico genera testo a partire da una richiesta.',
    ],
];
