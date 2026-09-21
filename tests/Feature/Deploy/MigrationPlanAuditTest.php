<?php

namespace Tests\Feature\Deploy;

use App\Services\Deploy\MigrationPlanAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Cantiere 98 (programma 100-cantieri Kairus).
 * App\Services\Deploy\MigrationPlanAudit riporta se esistono migrazioni in
 * sospeso e, in quel caso, l'SQL che eseguirebbero — sempre tramite
 * `migrate --pretend`, mai eseguendo una query reale.
 */
class MigrationPlanAuditTest extends TestCase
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
        // RefreshDatabase ha già applicato tutte le migrazioni del repository.
        $report = app(MigrationPlanAudit::class)->report();

        $this->assertFalse($report['pending']);
        $this->assertFalse($report['repository_missing']);
        $this->assertStringContainsString('Nothing to migrate', $report['output']);
    }

    public function test_reports_pending_migrations_with_the_sql_they_would_run(): void
    {
        $table = $this->writeProbeMigration();

        $report = app(MigrationPlanAudit::class)->report();

        $this->assertTrue($report['pending']);
        $this->assertStringNotContainsString('Nothing to migrate', $report['output']);
        $this->assertStringContainsString("create table \"{$table}\"", $report['output']);
    }

    public function test_never_executes_a_real_query_even_when_migrations_are_pending(): void
    {
        $table = $this->writeProbeMigration();

        $this->assertFalse(Schema::hasTable($table));

        app(MigrationPlanAudit::class)->report();

        // Se --pretend avesse eseguito davvero l'SQL invece di limitarsi a
        // calcolarlo, la tabella della migrazione sonda esisterebbe qui.
        $this->assertFalse(Schema::hasTable($table));
    }

    /**
     * Cantiere 98, review Codex (P2): MigrateCommand::prepareDatabase()
     * esegue "migrate:install" (CREATE TABLE reale) PRIMA di guardare
     * l'opzione --pretend, se la tabella "migrations" non esiste ancora —
     * invocare "migrate --pretend" su un database che non l'ha mai avuta
     * eseguirebbe quindi comunque una scrittura reale.
     */
    public function test_does_not_create_the_migration_repository_table_when_it_is_missing(): void
    {
        // RefreshDatabase ha già creato "migrations": la si rimuove per
        // simulare un database che non l'ha mai avuta.
        Schema::dropIfExists('migrations');

        $report = app(MigrationPlanAudit::class)->report();

        $this->assertTrue($report['repository_missing']);
        $this->assertTrue($report['pending']);

        // Se il servizio avesse comunque invocato "migrate --pretend", la
        // tabella "migrations" esisterebbe di nuovo qui (creata per
        // davvero da MigrateCommand::prepareDatabase()).
        $this->assertFalse(Schema::hasTable('migrations'));
    }

    /**
     * Cantiere 98, review Codex (P2): un `migrate:rollback --step=1` lega
     * queste asserzioni a QUALUNQUE sia oggi l'ultima migrazione reale del
     * repository (nome tabella, forma dell'SQL) — una migrazione futura
     * non "create table" romperebbe questo test per un motivo estraneo al
     * comportamento che verifica. Una migrazione sonda dal nome/tabella
     * univoci (mai un file esistente del repository, stesso principio già
     * in uso da DeployAssetDriftReportCommandTest/
     * DeployReadinessReportCommandTest per i probe di asset drift) resta
     * sempre "in sospeso" per un `migrate` di default (mai eseguita) e
     * produce un `CREATE TABLE` prevedibile, indipendentemente
     * dall'evoluzione futura di database/migrations.
     */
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
}
