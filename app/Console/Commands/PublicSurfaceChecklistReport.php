<?php

namespace App\Console\Commands;

use App\Services\PublicPages\PublicSurfaceChecklist;
use Illuminate\Console\Command;

class PublicSurfaceChecklistReport extends Command
{
    protected $signature = 'pages:checklist
                            {--json : Stampa il report in formato JSON}';

    protected $description = 'Elenca una checklist desktop/mobile ripetibile per le superfici pubbliche prioritarie.';

    public function handle(PublicSurfaceChecklist $checklist): int
    {
        $pages = $checklist->pages();

        if ($this->option('json')) {
            $this->line(json_encode([
                'generated_at' => now()->toIso8601String(),
                'pages' => $pages,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->info('Checklist superfici pubbliche (sola lettura)');

        $this->table(
            ['Superficie', 'URL di esempio', 'Stato'],
            array_map(fn (array $page) => [
                $page['label'],
                $page['sample_url'] ?? 'Non disponibile',
                $page['execution_status'] === 'ready' ? 'Pronta per verifica' : 'Non verificabile senza esempio pubblico',
            ], $pages)
        );

        $this->newLine();
        $this->line('Viewport desktop: 1440px — risposta, landmark/H1, tastiera/focus.');
        $this->line('Viewport mobile: 390px — overflow, leggibilità, menu e controlli.');

        return self::SUCCESS;
    }
}
