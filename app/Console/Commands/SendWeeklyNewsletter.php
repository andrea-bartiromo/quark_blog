<?php

namespace App\Console\Commands;

use App\Jobs\SendNewsletterJob;
use App\Models\Article;
use App\Models\Newsletter;
use Illuminate\Console\Command;

class SendWeeklyNewsletter extends Command
{
    protected $signature = 'newsletter:send
        {--dry-run : Mostra anteprima senza inviare}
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

        // Top articoli più letti ultimi 7 giorni
        $topRead = Article::published()
            ->where('published_at', '>=', now()->subDays(7))
            ->orderByDesc('views')
            ->limit(3)
            ->get();

        // Fallback ai più letti globali
        if ($topRead->count() < 3) {
            $topRead = Article::published()
                ->orderByDesc('views')
                ->limit(3)
                ->get();
        }

        $topReadIds = $topRead->pluck('id')->toArray();

        // Ultimi articoli
        $latest = Article::published()
            ->whereNotIn('id', $topReadIds)
            ->orderByDesc('published_at')
            ->limit(2)
            ->get();

        $articles = $topRead->merge($latest);

        if ($articles->isEmpty()) {
            $this->error('Nessun articolo disponibile.');

            return 1;
        }

        $subscribers = Newsletter::where('confirmed', true)->get();

        if ($subscribers->isEmpty()) {
            $this->warn('Nessun iscritto.');

            return 0;
        }

        if ($dryRun) {
            $this->warn('-- DRY RUN --');
            $this->info('Articoli trovati: '.$articles->count());
            $this->info('Iscritti trovati: '.$subscribers->count());

            return 0;
        }

        $queued = 0;
        $weekKey = now()->startOfWeek()->format('Y-m-d');

        foreach ($subscribers as $subscriber) {
            $deliveryKey = $weekKey.':'.$subscriber->id;

            // Dispatch del job asincrono con identità stabile per subscriber/settimana.
            SendNewsletterJob::dispatch($subscriber, $deliveryKey);

            $queued++;
        }

        $this->info("Newsletter aggiunte alla queue: {$queued}");

        return 0;
    }
}
