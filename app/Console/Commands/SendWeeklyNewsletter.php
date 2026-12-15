<?php

namespace App\Console\Commands;

use App\Jobs\SendNewsletterJob;
use App\Models\Newsletter;
use App\Services\WeeklyNewsletterDelivery;
use App\Services\WeeklyNewsletterEdition;
use App\Services\WeeklyNewsletterSchedule;
use Illuminate\Console\Command;

class SendWeeklyNewsletter extends Command
{
    protected $signature = 'newsletter:send
        {--dry-run : Mostra anteprima senza inviare}
        {--edition= : Impronta della edizione mostrata dal dry-run o dalla preview}
        {--confirm : Richiesto per un invio reale — conferma esplicita e intenzionale di un umano autorizzato}';

    protected $description = 'Invia la newsletter settimanale agli iscritti confermati';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        // Gate di sicurezza P0 (kairus.it, invio automatico senza
        // approvazione umana): un invio reale richiede DUE condizioni
        // indipendenti, nessuna delle quali lo scheduler può soddisfare da
        // sola. 1) config esplicitamente abilitata (fail-closed: assente o
        // falsa blocca sempre); 2) --confirm passato esplicitamente da chi
        // lancia il comando — mai impostato da un'esecuzione automatica.
        // --dry-run resta sempre disponibile, prima di questo gate: valutare
        // la bozza non è mai un invio reale e non deve mai essere bloccato.
        if (! $dryRun) {
            if (! config('newsletter.weekly_send.enabled', false)) {
                $this->error('Invio disabilitato: NEWSLETTER_WEEKLY_SEND_ENABLED non è impostata o è falsa. Nessuna email inviata.');

                return self::FAILURE;
            }

            if (! $this->option('confirm')) {
                $this->error('Invio reale richiede conferma esplicita: rilanciare con --confirm. Nessuna email inviata.');

                return self::FAILURE;
            }
        }

        $editionService = app(WeeklyNewsletterEdition::class);
        $delivery = app(WeeklyNewsletterDelivery::class);
        $weekKey = now()->startOfWeek()->format('Y-m-d');
        $reservations = app(WeeklyNewsletterSchedule::class)->activeReservations();
        $reserved = (clone $reservations)->where('week', $weekKey)->exists();
        if (! $dryRun && $reserved) {
            $this->error('Edizione riservata alla programmazione. Nessun invio manuale accodato.');

            return self::FAILURE;
        }
        $frozen = $reserved ? $delivery->edition($weekKey) : $delivery->manualEdition($weekKey);
        $edition = $frozen ?? $editionService->build();
        $articles = $editionService->articles($edition);
        $fingerprint = $editionService->fingerprint($edition);

        if (! $editionService->isValid($edition)) {
            $this->error('Nessun articolo disponibile.');

            return 1;
        }

        $subscribers = Newsletter::where('confirmed', true)
            ->when($frozen !== null, fn ($query) => $query->whereIn('id', $delivery->pendingSubscribers($weekKey)))
            ->get();

        if ($dryRun) {
            $this->warn('-- DRY RUN --');
            $this->info('Articoli trovati: '.$articles->count());
            $this->info('Iscritti trovati: '.$subscribers->count());
            $this->table(['ID', 'Titolo', 'Selezione'], $articles->map(fn ($article) => [
                $article->id, $article->title, $article->selection_reason,
            ])->all());
            $this->info('Impronta edizione: '.$fingerprint);
            $this->info('Esiti da verificare: '.$delivery->uncertainCount($weekKey));

            return 0;
        }

        $approvedFingerprint = $this->option('edition');

        if (! is_string($approvedFingerprint) || ! hash_equals($fingerprint, $approvedFingerprint)) {
            $this->error('Edizione assente o cambiata: rieseguire il dry-run o riaprire la preview e approvare la nuova impronta. Nessun job accodato.');

            return self::FAILURE;
        }

        if ($frozen === null && $subscribers->isEmpty()) {
            $this->warn('Nessun iscritto.');

            return self::SUCCESS;
        }

        $edition = $frozen ?? $delivery->freeze($edition, $subscribers->modelKeys());

        // The schedule may have won the unique week reservation during freeze().
        if ($edition === null || $reservations->where('week', $weekKey)->exists()) {
            $this->error('Edizione riservata alla programmazione. Nessun invio manuale accodato.');

            return self::FAILURE;
        }

        if (! hash_equals($editionService->fingerprint($edition), $approvedFingerprint)) {
            $this->error('Per questa settimana è già stata approvata un’altra edizione.');

            return self::FAILURE;
        }

        $pending = array_fill_keys($delivery->pendingSubscribers($weekKey), true);
        $queued = 0;
        foreach ($subscribers as $subscriber) {
            if (! isset($pending[$subscriber->id])) {
                continue;
            }

            $deliveryKey = $weekKey.':'.$subscriber->id;

            // Dispatch del job asincrono con identità stabile per subscriber/settimana.
            SendNewsletterJob::dispatch($subscriber, $deliveryKey, $edition);

            $queued++;
        }

        $this->info("Newsletter aggiunte alla queue: {$queued}");
        $this->info('Esiti da verificare: '.$delivery->uncertainCount($weekKey));

        return 0;
    }
}
