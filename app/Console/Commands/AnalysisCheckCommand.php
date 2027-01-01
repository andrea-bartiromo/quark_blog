<?php

namespace App\Console\Commands;

use App\Services\Analysis\AnalysisCheckService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class AnalysisCheckCommand extends Command
{
    protected $signature = 'analisi:check {--store : Salva solo lo snapshot diagnostico} {--previous : Mostra l’ultima esecuzione salvata} {--json : Output JSON}';

    protected $description = 'Esegue i controlli locali e sicuri dell’area Analisi senza modificare contenuti o fare HTTP esterno.';

    public function handle(AnalysisCheckService $checks): int
    {
        if ($this->option('previous')) {
            return $this->render($checks->latest(), $this->option('json')) ? self::SUCCESS : self::FAILURE;
        }

        $lock = Cache::lock('analysis:check:'.AnalysisCheckService::SCOPE, 600);

        if (! $lock->get()) {
            $this->error('Un controllo Analisi è già in corso.');

            return self::FAILURE;
        }

        try {
            $report = $checks->check((bool) $this->option('store'));

            return $this->render($report, $this->option('json'))
                ? ($report['status'] === 'completed' ? self::SUCCESS : self::FAILURE)
                : self::FAILURE;
        } finally {
            $lock->release();
        }
    }

    /** @param array<string,mixed>|null $report */
    private function render(?array $report, bool $json): bool
    {
        if ($report === null) {
            if ($json) {
                $this->line(json_encode(['message' => 'Nessuna esecuzione salvata.'], JSON_THROW_ON_ERROR));
            } else {
                $this->warn('Nessuna esecuzione salvata.');
            }

            return false;
        }

        if ($json) {
            $this->line(json_encode($report, JSON_THROW_ON_ERROR));

            return true;
        }

        $this->info('Ambito: '.$report['scope']);
        $this->line('Stato: '.$report['status']);
        $this->line('Finding: '.count($report['results'] ?? []));
        $this->line('Nuovi: '.count($report['comparison']['new'] ?? []));
        $this->line('Persistenti: '.count($report['comparison']['persistent'] ?? []));
        $this->line('Risolti dopo verifica positiva: '.count($report['comparison']['resolved'] ?? []));
        $this->line('Non verificati/inconcludenti: '.count($report['comparison']['unverified'] ?? []));

        return true;
    }
}
