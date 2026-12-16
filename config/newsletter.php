<?php

return [
    'reconfirmation' => [
        // Timeline di consenso: giorno 10, 20, 30; cancellazione al giorno 40.
        'initial_wait_days' => 10,
        'reminder_interval_days' => 10,
        'delete_after_last_reminder_days' => 10,
        'expires_after_days' => 10,
        'max_attempts' => 3,

        // Il valore legacy resta per il flusso admin ed evita di rompere
        // configurazioni esistenti; il processore automatico usa 10 giorni.
        'cooldown_hours' => 24,
        'manual_resend_cooldown_hours' => 24,

        // Interruttori fail-closed.
        'automation_enabled' => (bool) env('NEWSLETTER_RECONFIRMATION_AUTOMATION_ENABLED', true),
        'cleanup_enabled' => (bool) env('NEWSLETTER_RECONFIRMATION_CLEANUP_ENABLED', true),
    ],

    'weekly_schedule' => [
        'enabled' => env('NEWSLETTER_WEEKLY_SCHEDULE_ENABLED', false) === true,
        'automatic_send_enabled' => env('NEWSLETTER_WEEKLY_AUTOMATIC_SEND_ENABLED', false) === true,
        'automatic_pilot_enabled' => env('NEWSLETTER_WEEKLY_AUTOMATIC_PILOT_ENABLED', false) === true,
        'test_recipients' => explode(',', (string) env('NEWSLETTER_WEEKLY_SCHEDULE_TEST_RECIPIENTS', '')),
    ],

    'weekly_send' => [
        // Interruttore fail-closed per l'invio reale (default false, non
        // true come sopra): a differenza della riconferma, un invio
        // newsletter è una consegna reale e irreversibile a tutti gli
        // iscritti — l'assenza di questa variabile d'ambiente deve
        // bloccare l'invio, mai abilitarlo per default. Letto sia dal
        // comando `newsletter:send` sia dall'azione admin "Invia ora": un
        // solo punto di verità, nessuna configurazione mancante che apra
        // silenziosamente un canale d'invio.
        'enabled' => (bool) env('NEWSLETTER_WEEKLY_SEND_ENABLED', false),
    ],
];
