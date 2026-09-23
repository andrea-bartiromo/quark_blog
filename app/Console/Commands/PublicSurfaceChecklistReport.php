<?php

namespace App\Console\Commands;

use App\Services\PublicPages\PublicSurfaceChecklist;
use Illuminate\Console\Command;

class PublicSurfaceChecklistReport extends Command
{
    protected $signature = 'pages:checklist
                            {--json : Stampa il report in formato JSON}
                            {--sha= : SHA della revisione sottoposta a verifica}';

    protected $description = 'Elenca una checklist desktop/mobile ripetibile per le superfici pubbliche prioritarie.';

    public function handle(PublicSurfaceChecklist $checklist): int
    {
        $pages = $checklist->pages();
        $report = [
            'report_version' => 1,
            'generated_at' => now()->toIso8601String(),
            'revision_sha' => $this->option('sha'),
            'pages' => $pages,
        ];

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->info('Checklist superfici pubbliche (sola lettura)');

        if ($report['revision_sha'] !== null) {
            $this->line("Revisione verificata: {$report['revision_sha']}");
        } else {
            $this->line('Revisione verificata: non dichiarata (usare --sha=<commit>).');
        }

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
