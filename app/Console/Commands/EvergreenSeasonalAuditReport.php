<?php

namespace App\Console\Commands;

use App\Services\EvergreenSeasonalAuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Cantiere 76 (programma "100 cantieri Kairus"). Espone
 * EvergreenSeasonalAuditService da riga di comando. Sola lettura, non è
 * un gate di pubblicazione/deploy — un articolo anziano non è un
 * problema, è solo un candidato per la prossima revisione stagionale
 * umana. Nessun verdetto "scaduto": l'exit code è sempre SUCCESS.
 */
class EvergreenSeasonalAuditReport extends Command
{
    protected $signature = 'article:evergreen-seasonal-audit
        {--json : Restituisce il risultato in formato JSON invece del report testuale}';

    protected $description = 'Elenca gli articoli pubblicati da più tempo come candidati per una revisione stagionale editoriale. Sola lettura, nessun verdetto di obsolescenza.';

    public function handle(EvergreenSeasonalAuditService $service): int
    {
        $result = $service->audit();

        if ($this->option('json')) {
            $this->line((string) json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        if ($result['candidates'] === []) {
            $this->info("Nessun candidato alla revisione stagionale su {$result['analyzed']} articoli pubblicati analizzati.");

            return self::SUCCESS;
        }

        $this->line(sprintf(
            'Candidati alla revisione stagionale: %d su %d articoli pubblicati analizzati.',
            count($result['candidates']),
            $result['analyzed']
        ));
        $this->newLine();

        $this->table(
            ['ID', 'Titolo', 'Categoria', 'Pubblicato il', 'Mesi trascorsi', 'Fascia'],
            array_map(fn (array $c) => [
                $c['id'],
                $c['title'],
                $c['category'],
                Carbon::parse($c['published_at'])->toDateString(),
                $c['months_since_publication'],
                $c['tier'].' mesi',
            ], $result['candidates'])
        );

        $this->newLine();
        $this->warn(sprintf(
            'Fasce: %d oltre 24 mesi, %d tra 12 e 24 mesi, %d tra 6 e 12 mesi. Nessun verdetto automatico di obsolescenza — la revisione stagionale (nuova evidenza sostanziale, non rilevabile automaticamente) resta editoriale.',
            $result['tier_counts']['24+'],
            $result['tier_counts']['12-24'],
            $result['tier_counts']['6-12']
        ));

        return self::SUCCESS;
    }
}
