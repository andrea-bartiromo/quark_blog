<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Cantiere 98 (programma 100-cantieri Kairus). deploy:migration-plan è
 * solo informativo (deploy.sh lo invoca con `|| true`), ma segnala
 * comunque tramite l'exit code quando ci sono migrazioni in sospeso, cosi'
 * come già fanno deploy:verify-persistent-storage e
 * deploy:verify-database-backup.
 */
class DeployMigrationPlanCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_no_pending_migrations_when_the_schema_is_up_to_date(): void
    {
        $this->artisan('deploy:migration-plan')
            ->assertExitCode(0)
            ->expectsOutputToContain('Nessuna migrazione in sospeso.');
    }

    public function test_reports_pending_migrations_with_a_sql_preview(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1, '--force' => true])->run();

        // Le due asserzioni devono puntare a righe di output DISTINTE: se
        // entrambe le sottostringhe cadessero nella stessa riga, la prima
        // ad essere dichiarata "reclamerebbe" quella riga presso Mockery
        // e la seconda non troverebbe mai un'altra riga da abbinare (vedi
        // PendingCommand::mockConsoleOutput — nessun ordering tra
        // aspettative multiple sullo stesso metodo doWrite).
        $this->artisan('deploy:migration-plan')
            ->assertExitCode(1)
            ->expectsOutputToContain('nessuna query eseguita davvero')
            ->expectsOutputToContain('create table')
            ->expectsOutputToContain('SQL condizionale');
    }

    public function test_does_not_create_the_migration_repository_table_when_previewing(): void
    {
        Schema::dropIfExists('migrations');

        $this->artisan('deploy:migration-plan')
            ->assertExitCode(1)
            ->expectsOutputToContain('non esiste ancora')
            ->expectsOutputToContain('migrate:install');

        $this->assertFalse(Schema::hasTable('migrations'));
    }
}
