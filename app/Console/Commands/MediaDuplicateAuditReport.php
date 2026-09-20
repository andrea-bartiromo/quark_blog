<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\MediaDuplicateDetectionService;
use Illuminate\Console\Command;

/**
 * Cantiere 96 (programma "100 cantieri Kairus"). Espone
 * App\Services\MediaDuplicateDetectionService da riga di comando: gruppi di
 * file della Libreria media con contenuto identico (stesso hash SHA-256).
 * Sola lettura, non è un gate di rilascio — nessuna cancellazione
 * automatica: la scelta di quale copia rimuovere resta editoriale.
 */
class MediaDuplicateAuditReport extends Command
{
    protected $signature = 'media:duplicate-audit
        {--json : Restituisce il risultato in formato JSON invece del report testuale}';

    protected $description = 'Individua file della Libreria media con contenuto identico (stesso hash). Solo lettura, nessuna cancellazione automatica.';

    public function handle(MediaDuplicateDetectionService $service): int
    {
        $result = $service->detect();

        if ($this->option('json')) {
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $result['duplicate_groups'] !== [] ? self::FAILURE : self::SUCCESS;
        }

        if ($result['duplicate_groups'] === []) {
            // Finding Codex (P2): "nessun duplicato" non deve suonare come
            // un audit completo se una parte dei file analizzati non è
            // stata effettivamente confrontata (root inaccessibile, file
            // rimosso, permessi) — l'esito resta SUCCESS (non è un gate di
            // rilascio), ma il testo deve dirlo esplicitamente.
            if ($result['unreadable_count'] > 0) {
                $this->warn(sprintf(
                    'Nessun duplicato rilevato tra i file confrontabili, ma %d file su %d analizzati non sono stati leggibili e sono stati esclusi dal confronto — il risultato non copre l\'intera Libreria media.',
                    $result['unreadable_count'],
                    $result['analyzed']
                ));

                return self::SUCCESS;
            }

            $this->info("Nessun duplicato rilevato su {$result['analyzed']} file analizzati.");

            return self::SUCCESS;
        }

        foreach ($result['duplicate_groups'] as $group) {
            $this->line(sprintf(
                'Hash %s… — %d copie, %s recuperabili tenendone una sola:',
                substr($group['hash'], 0, 12),
                $group['file_count'],
                Media::humanFileSize($group['wasted_bytes'])
            ));

            $this->table(
                ['ID', 'File', 'Disk name', 'Peso'],
                array_map(fn (array $f) => [$f['id'], $f['filename'], $f['disk_name'], Media::humanFileSize($f['size'])], $group['files'])
            );
        }

        $this->newLine();
        $this->warn(sprintf(
            '%d gruppi di duplicati, %d file coinvolti, %s recuperabili — nessuna cancellazione automatica: rimuovi manualmente le copie in eccesso dalla Libreria media.',
            count($result['duplicate_groups']),
            $result['duplicate_file_count'],
            Media::humanFileSize($result['wasted_bytes'])
        ));

        if ($result['unreadable_count'] > 0) {
            $this->warn(sprintf(
                'Inoltre %d file su %d analizzati non sono stati leggibili e sono stati esclusi dal confronto — il risultato non copre l\'intera Libreria media.',
                $result['unreadable_count'],
                $result['analyzed']
            ));
        }

        return self::FAILURE;
    }
}
