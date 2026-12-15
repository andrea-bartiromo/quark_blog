<?php

namespace App\Console\Commands;

use App\Jobs\SendNewsletterJob;
use App\Models\Newsletter;
use App\Services\WeeklyNewsletterDelivery;
use App\Services\WeeklyNewsletterEdition;
use App\Services\WeeklyNewsletterSchedule;
use Illuminate\Console\Command;

class DeliverScheduledWeeklyNewsletter extends Command
{
    protected $signature = 'newsletter:deliver-approved-pilot';

    protected $description = 'Consegna le edizioni approvate e scadute ai soli destinatari di prova';

    public function handle(WeeklyNewsletterSchedule $schedule, WeeklyNewsletterDelivery $delivery, WeeklyNewsletterEdition $editions): int
    {
        if (! $schedule->enabled() || $schedule->allowlist() === []) {
            return self::SUCCESS;
        }

        $schedule->reserveAutomaticPilot();

        foreach ($schedule->due()->orderBy('scheduled_at')->get() as $row) {
            $edition = $delivery->edition($row->week);
            if (! $editions->isValid($edition, $row->week)
                || ! hash_equals($row->fingerprint, $editions->fingerprint($edition))) {
                continue;
            }

            $pending = $delivery->pendingSubscribers($row->week);
            if ($pending === []) {
                continue;
            }

            $schedule->claim($row->week);

            foreach (Newsletter::whereIn('id', $pending)->eligibleForWeeklyDelivery()->get() as $subscriber) {
                SendNewsletterJob::dispatchSync($subscriber, $row->week.':'.$subscriber->id, $edition, true);
            }

            $this->info('Edizione '.$row->week.' — esiti da verificare: '.$delivery->uncertainCount($row->week));
        }

        return self::SUCCESS;
    }
}
