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
        $report = (new MigrationPlanAudit)->report();

        $this->assertFalse($report['pending']);
        $this->assertStringContainsString('Nothing to migrate', $report['output']);
    }

    public function test_reports_pending_migrations_with_the_sql_they_would_run(): void
    {
        // Un rollback dell'ultima migrazione riporta lo schema a uno stato
        // realistico "dietro" rispetto al repository, senza inventare una
        // migrazione fittizia: la stessa condizione che si presenterebbe
        // davvero prima di un `migrate --force` di rilascio.
        $this->artisan('migrate:rollback', ['--step' => 1, '--force' => true])->run();

        $report = (new MigrationPlanAudit)->report();

        $this->assertTrue($report['pending']);
        $this->assertStringNotContainsString('Nothing to migrate', $report['output']);
        $this->assertStringContainsString('create table', $report['output']);
    }

    public function test_never_executes_a_real_query_even_when_migrations_are_pending(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1, '--force' => true])->run();

        $this->assertFalse(Schema::hasTable('feature_flag_activity_logs'));

        (new MigrationPlanAudit)->report();

        // Se --pretend avesse eseguito davvero l'SQL invece di limitarsi a
        // calcolarlo, la tabella rimossa dal rollback esisterebbe di nuovo.
        $this->assertFalse(Schema::hasTable('feature_flag_activity_logs'));
    }
}
