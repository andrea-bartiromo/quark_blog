<?php

namespace App\Console\Commands;

use App\Services\Deploy\ReleaseRegistry;
use Illuminate\Console\Command;

class ReleaseRegistryHistory extends Command
{
    protected $signature = 'release:registry-history {--limit=20 : Numero massimo di revisioni da mostrare}';

    protected $description = 'Mostra la cronologia persistente dei deploy riusciti. Sola lettura.';

    public function handle(ReleaseRegistry $registry): int
    {
        if (! $registry->isEnabled()) {
            $this->warn('DEPLOY_RELEASE_REGISTRY_PATH non è configurato: nessuna cronologia persistente disponibile.');

            return self::SUCCESS;
        }

        $limit = max(1, (int) $this->option('limit'));
        $history = array_slice(array_reverse($registry->history()), 0, $limit);

        if ($history === []) {
            $this->info('Nessun deploy registrato.');

            return self::SUCCESS;
        }

        $this->table(
            ['Revisione', 'Deploy (UTC)', 'Verificato', 'Misurato'],
            array_map(fn (array $entry) => [
                substr($entry['revision'], 0, 12),
                $entry['stages'][ReleaseRegistry::STAGE_DEPLOYED] ?? '—',
                $entry['stages'][ReleaseRegistry::STAGE_VERIFIED] ?? '—',
                $entry['stages'][ReleaseRegistry::STAGE_MEASURED] ?? '—',
            ], $history)
        );

        return self::SUCCESS;
    }
}
