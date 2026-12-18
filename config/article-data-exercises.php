<?php

return [
    40 => [
        'after_section' => 'Perché alcuni quartieri sono molto più caldi di altri',
        'before_section' => 'Come possiamo rendere le città più fresche',
        'view' => 'components.article.one-sensor-exercise',
    ],
    60 => [
        'id' => 'cambia-il-denominatore',
        'after_section' => 'Una percentuale ha bisogno di un punto di partenza',
        'before_section' => 'Chi è stato studiato e che cosa manca?',
        'title' => 'Cambia il denominatore',
        'intro' => 'Due comuni immaginari raccolgono rifiuti organici nello stesso anno. Quale ne raccoglie di più in totale? E quale ne raccoglie di più per abitante?',
        'legend' => 'Scegli il confronto',
        'options' => [
            [
                'label' => 'Totale raccolto',
                'heading' => 'Totale raccolto nell’anno',
                'values' => [
                    ['label' => 'Comune A', 'value' => '120 t', 'bar' => 100],
                    ['label' => 'Comune B', 'value' => '80 t', 'bar' => 66.67],
                ],
            ],
            [
                'label' => 'Per abitante',
                'heading' => 'Raccolta annua per abitante',
                'values' => [
                    ['label' => 'Comune B', 'value' => '80 kg', 'bar' => 100],
                    ['label' => 'Comune A', 'value' => '60 kg', 'bar' => 75],
                ],
            ],
        ],
        'question' => 'Perché il comune in cima cambia?',
        'explanation' => 'Il comune A raccoglie più rifiuti in totale. Dividendo il peso raccolto per il numero di abitanti, otteniamo 60 kg a persona nel comune A e 80 kg nel comune B.',
        'columns' => ['Comune', 'Abitanti', 'Totale', 'Per abitante'],
        'rows' => [
            ['A', '2.000', '120 t', '60 kg'],
            ['B', '1.000', '80 t', '80 kg'],
        ],
    ],
    68 => [
        'id' => 'il-dato-mancante',
        'after_section' => 'Tre modi di leggere il martedì',
        'before_section' => 'Anche la media cambia',
        'title' => 'Il dato mancante',
        'intro' => 'Un pluviometro registra la pioggia per tre giorni, ma martedì il dato manca. Che cosa possiamo dire sulla pioggia caduta in quei tre giorni?',
        'legend' => 'Scegli come trattare il dato di martedì',
        'options' => [
            [
                'label' => 'Lascia assente',
                'heading' => 'Valore assente',
                'values' => [
                    ['label' => 'Lunedì', 'value' => '12 mm'],
                    ['label' => 'Martedì', 'value' => 'Assente'],
                    ['label' => 'Mercoledì', 'value' => '18 mm'],
                ],
                'result' => '30 mm osservati in due giorni. Il totale dei tre giorni resta sconosciuto.',
            ],
            [
                'label' => 'Tratta come zero',
                'heading' => 'Zero ipotizzato',
                'values' => [
                    ['label' => 'Lunedì', 'value' => '12 mm'],
                    ['label' => 'Martedì', 'value' => '0 mm ipotizzati'],
                    ['label' => 'Mercoledì', 'value' => '18 mm'],
                ],
                'result' => '30 mm nei tre giorni se martedì è rimasto asciutto. Lo zero è un’ipotesi.',
            ],
            [
                'label' => 'Usa una stima',
                'heading' => 'Valore stimato',
                'values' => [
                    ['label' => 'Lunedì', 'value' => '12 mm'],
                    ['label' => 'Martedì', 'value' => '15 mm stimati'],
                    ['label' => 'Mercoledì', 'value' => '18 mm'],
                ],
                'result' => '45 mm stimati nei tre giorni. I 15 mm sono la media delle due misure vicine.',
            ],
        ],
        'question' => 'Possiamo dire che martedì non ha piovuto?',
        'explanation' => 'Per martedì manca la misura. Uno zero misurato indicherebbe una giornata senza pioggia. Qui lo zero è un’ipotesi e 15 mm è una stima ottenuta dalle misure di lunedì e mercoledì.',
        'columns' => ['Caso', 'Martedì', 'Risultato'],
        'rows' => [
            ['Valore assente', 'Assente', '30 mm osservati in due giorni'],
            ['Zero ipotizzato', '0 mm ipotizzati', '30 mm nei tre giorni sotto questa ipotesi'],
            ['Valore stimato', '15 mm stimati', '45 mm stimati nei tre giorni'],
        ],
    ],
    69 => [
        'after_section' => 'Da dove parte l’asse?',
        'before_section' => 'Leggi le unità e il denominatore',
        'view' => 'components.article.zero-axis-exercise',
    ],
    70 => [
        'after_section' => 'Come fanno due attese così diverse ad avere la stessa media?',
        'before_section' => 'Che cosa ci dice la mediana?',
        'view' => 'components.article.mean-median-exercise',
    ],
    71 => [
        'after_section' => 'Dall’apparecchio alla bolletta simulata',
        'before_section' => 'Tre righe, tre domande diverse',
        'view' => 'components.article.electricity-bill-exercise',
    ],
    72 => [
        'after_section' => 'Tre scale per lo stesso indicatore',
        'before_section' => 'Perché la media della città può nascondere le differenze',
        'view' => 'components.article.tree-cover-scale-exercise',
    ],
];
