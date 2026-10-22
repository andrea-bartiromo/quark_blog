<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/**
 * Gate di sicurezza P0 (kairus.it): `newsletter:send` inviava realmente a
 * tutti gli iscritti confermati ogni giovedì, senza alcuna approvazione
 * umana — rimosso da routes/console.php. Interroga lo scheduler
 * REALMENTE COSTRUITO da questo processo (stesso meccanismo di
 * DeployVerifyScheduledCommandsTest — vedi il suo docblock per il perché
 * non basta leggere il file come testo), non il sorgente come stringa: una
 * futura reintroduzione, anche indiretta (per classe o per variabile), fa
 * fallire questo test.
 */
class NewsletterSendNotScheduledTest extends TestCase
{
    public function test_newsletter_send_is_not_scheduled(): void
    {
        $scheduledCommands = collect(app(Schedule::class)->events())
            ->reject(fn ($event) => $event instanceof CallbackEvent)
            ->map(fn ($event) => (string) $event->command);

        foreach ($scheduledCommands as $command) {
            $this->assertStringNotContainsString(
                'newsletter:send',
                $command,
                'newsletter:send non deve più essere schedulato automaticamente: '.$command
            );
        }
    }
}
