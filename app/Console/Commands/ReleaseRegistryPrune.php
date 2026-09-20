<?php

namespace App\Console\Commands;

use App\Services\Deploy\ReleaseRegistry;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ReleaseRegistryPrune extends Command
{
    protected $signature = 'release:prune-registry {--days= : Giorni di retention; default da DEPLOY_RELEASE_REGISTRY_RETENTION_DAYS}';

    protected $description = 'Rimuove dal registro release gli eventi più vecchi della retention configurata.';

    public function handle(ReleaseRegistry $registry): int
    {
        if (! $registry->isEnabled()) {
            $this->info('DEPLOY_RELEASE_REGISTRY_PATH non è configurato: nessuna pulizia necessaria.');

            return self::SUCCESS;
        }

        $days = $this->option('days') === null
            ? (int) config('deploy.release_registry_retention_days', 90)
            : (int) $this->option('days');

        if ($days < 1) {
            throw new InvalidArgumentException('L’opzione --days deve essere almeno 1.');
        }

        $cutoff = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify("-{$days} days");
        $removed = $registry->pruneOlderThan($cutoff);

        $this->info("Registro release ripulito: {$removed} eventi rimossi (retention {$days} giorni).");

        return self::SUCCESS;
    }
}
