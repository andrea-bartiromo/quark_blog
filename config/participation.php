<?php

return [
    /*
     * Pilot partecipativo #1. Rimane disattivato finché una decisione
     * esplicita non imposta il flag nella configurazione della release.
     */
    'microwave_pilot' => [
        'enabled' => env('KAIRUS_MICROWAVE_PARTICIPATION_ENABLED', false),
        'article_id' => 32,
        'anchor_heading' => 'Da dove arrivano le microonde',
    ],
];
