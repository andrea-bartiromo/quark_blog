<?php

namespace App\Console\Commands;

use App\Services\Deploy\MigrationPlanAudit;
use Illuminate\Console\Command;

/**
 * Cantiere 98 (programma "100 cantieri Kairus"). Anteprima di sola lettura
 * (dry-run) dell'SQL che le migrazioni in sospeso eseguirebbero, senza mai
 * eseguirlo davvero — stesso principio di sola lettura già applicato da
 * DeploySyncPlan (Missione 10) alla sincronizzazione degli asset statici.
 * Nessuno strumento di questo repository invocava finora `migrate
 * --pretend`: senza questo comando, l'unico modo per vedere l'SQL di un
 * rilascio prima di eseguirlo davvero era farlo girare per davvero.
 *
 * Solo informativo, come `deploy:verify-persistent-storage` e
 * `deploy:verify-database-backup`: un rilascio con migrazioni in sospeso
 * non è di per sé un errore (è la condizione normale prima di eseguire
 * `migrate --force`), ma l'operatore deve poter vedere l'SQL PRIMA di
 * lanciarlo, non solo esserne informato con un elenco di nomi di file.
 */
class DeployMigrationPlan extends Command
{
    protected $signature = 'deploy:migration-plan';

    protected $description = 'Anteprima di sola lettura (migrate --pretend) dell\'SQL che le migrazioni in sospeso eseguirebbero. Non esegue mai alcuna query reale.';

    public function handle(MigrationPlanAudit $audit): int
    {
        $report = $audit->report();

        if (! $report['pending']) {
            $this->info('Nessuna migrazione in sospeso.');

            return self::SUCCESS;
        }

        $this->warn('Migrazioni in sospeso: anteprima SQL (migrate --pretend — nessuna query eseguita davvero).');
        $this->line($report['output']);

        return self::FAILURE;
    }
}
