<?php

return [
    /*
     * Pilot partecipativo #1. Rimane disattivato finché una decisione
     * esplicita non imposta il flag nella configurazione della release.
     */
    'microwave_pilot' => [
        'enabled' => env('KAIRUS_MICROWAVE_PARTICIPATION_ENABLED', false),
        'article_id' => 32,
        // Varianti editoriali consentite, confrontate esattamente: non è
        // fuzzy matching e non aggancia titoli diversi.
        'anchor_headings' => [
            'Da dove arrivano le microonde',
            'Da dove arrivano le microonde.',
        ],
    ],
    'time_dilation_simulator' => [
        'enabled' => env('KAIRUS_TIME_DILATION_SIMULATOR_ENABLED', false),
    ],
];
