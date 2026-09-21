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
        // Un rollback dell'ultima migrazione riporta lo schema a uno stato
        // realistico "dietro" rispetto al repository, senza inventare una
        // migrazione fittizia: la stessa condizione che si presenterebbe
        // davvero prima di un `migrate --force` di rilascio.
        $this->artisan('migrate:rollback', ['--step' => 1, '--force' => true])->run();

        $report = app(MigrationPlanAudit::class)->report();

        $this->assertTrue($report['pending']);
        $this->assertStringNotContainsString('Nothing to migrate', $report['output']);
        $this->assertStringContainsString('create table', $report['output']);
    }

    public function test_never_executes_a_real_query_even_when_migrations_are_pending(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1, '--force' => true])->run();

        $this->assertFalse(Schema::hasTable('feature_flag_activity_logs'));

        app(MigrationPlanAudit::class)->report();

        // Se --pretend avesse eseguito davvero l'SQL invece di limitarsi a
        // calcolarlo, la tabella rimossa dal rollback esisterebbe di nuovo.
        $this->assertFalse(Schema::hasTable('feature_flag_activity_logs'));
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
}
