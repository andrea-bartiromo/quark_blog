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

    private ?string $probeMigrationPath = null;

    protected function tearDown(): void
    {
        if ($this->probeMigrationPath !== null && file_exists($this->probeMigrationPath)) {
            @unlink($this->probeMigrationPath);
        }
        parent::tearDown();
    }

    public function test_reports_no_pending_migrations_when_the_schema_is_up_to_date(): void
    {
        $this->artisan('deploy:migration-plan')
            ->assertExitCode(0)
            ->expectsOutputToContain('Nessuna migrazione in sospeso.');
    }

    public function test_reports_pending_migrations_with_a_sql_preview(): void
    {
        // Migrazione sonda dal nome/tabella univoci (mai un file esistente
        // del repository — review Codex P2: coupling a "qualunque sia oggi
        // l'ultima migrazione reale" romperebbe questo test per un motivo
        // estraneo, non appena una futura migrazione non fosse più una
        // create table), cosi' da avere sempre un CREATE TABLE prevedibile
        // in sospeso, mai eseguita.
        $table = $this->writeProbeMigration();

        // Le due asserzioni devono puntare a righe di output DISTINTE: se
        // entrambe le sottostringhe cadessero nella stessa riga, la prima
        // ad essere dichiarata "reclamerebbe" quella riga presso Mockery
        // e la seconda non troverebbe mai un'altra riga da abbinare (vedi
        // PendingCommand::mockConsoleOutput — nessun ordering tra
        // aspettative multiple sullo stesso metodo doWrite).
        $this->artisan('deploy:migration-plan')
            ->assertExitCode(1)
            ->expectsOutputToContain('nessuna query eseguita davvero')
            ->expectsOutputToContain("create table \"{$table}\"")
            ->expectsOutputToContain('SQL condizionale')
            ->expectsOutputToContain('effetto collaterale non-database');
    }

    private function writeProbeMigration(): string
    {
        $table = 'kairus_migration_plan_probe_'.bin2hex(random_bytes(4));
        $this->probeMigrationPath = database_path("migrations/9999_12_31_235959_create_{$table}_table.php");

        file_put_contents($this->probeMigrationPath, <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('{$table}', function (Blueprint \$table) {
            \$table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{$table}');
    }
};

PHP);

        return $table;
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
