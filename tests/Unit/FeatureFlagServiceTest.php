<?php

namespace Tests\Unit;

use App\Models\FeatureFlag;
use App\Models\FeatureFlagActivityLog;
use App\Models\User;
use App\Services\FeatureFlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Cantiere 99 (programma "100 cantieri Kairus"): "Feature flag interne
 * (audit trail + rollback)".
 */
class FeatureFlagServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): FeatureFlagService
    {
        return app(FeatureFlagService::class);
    }

    private function actor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    public function test_creating_a_flag_writes_a_created_log_with_the_initial_state(): void
    {
        $actor = $this->actor();

        $flag = $this->service()->create([
            'key' => 'nuovo-editor',
            'label' => 'Nuovo editor',
            'description' => 'Editor a blocchi in prova.',
            'enabled' => true,
        ], $actor);

        $this->assertTrue($flag->enabled);
        $this->assertSame(1, $flag->activityLogs()->count());

        $log = $flag->activityLogs()->first();
        $this->assertSame(FeatureFlagActivityLog::ACTION_CREATED, $log->action);
        $this->assertNull($log->from_enabled);
        $this->assertTrue($log->to_enabled);
        $this->assertSame($actor->id, $log->actor_id);
    }

    public function test_creating_a_flag_without_enabled_defaults_to_disabled(): void
    {
        $flag = $this->service()->create([
            'key' => 'nuovo-editor',
            'label' => 'Nuovo editor',
        ], $this->actor());

        $this->assertFalse($flag->enabled);
    }

    public function test_toggling_flips_the_state_and_logs_the_transition(): void
    {
        $actor = $this->actor();
        $flag = $this->service()->create(['key' => 'flag-uno', 'label' => 'Flag uno'], $actor);

        $toggled = $this->service()->toggle($flag, true, $actor, 'Rollout controllato');

        $this->assertTrue($toggled->enabled);
        $log = $flag->activityLogs()->first();
        $this->assertSame(FeatureFlagActivityLog::ACTION_ENABLED, $log->action);
        $this->assertFalse($log->from_enabled);
        $this->assertTrue($log->to_enabled);
        $this->assertSame('Rollout controllato', $log->reason);
    }

    public function test_toggling_to_the_same_state_is_a_no_op_that_does_not_write_a_second_log(): void
    {
        $actor = $this->actor();
        $flag = $this->service()->create(['key' => 'flag-uno', 'label' => 'Flag uno', 'enabled' => true], $actor);

        $this->service()->toggle($flag, true, $actor);

        $this->assertSame(1, $flag->activityLogs()->count());
    }

    public function test_disabling_logs_the_disabled_action(): void
    {
        $actor = $this->actor();
        $flag = $this->service()->create(['key' => 'flag-uno', 'label' => 'Flag uno', 'enabled' => true], $actor);

        $this->service()->toggle($flag, false, $actor);

        $log = $flag->activityLogs()->first();
        $this->assertSame(FeatureFlagActivityLog::ACTION_DISABLED, $log->action);
    }

    public function test_rollback_restores_the_state_before_the_last_change(): void
    {
        $actor = $this->actor();
        $flag = $this->service()->create(['key' => 'flag-uno', 'label' => 'Flag uno', 'enabled' => false], $actor);
        $this->service()->toggle($flag, true, $actor);

        $rolledBack = $this->service()->rollback($flag, $actor, 'Bug scoperto in produzione');

        $this->assertFalse($rolledBack->enabled);
        $log = $flag->activityLogs()->first();
        $this->assertSame(FeatureFlagActivityLog::ACTION_ROLLED_BACK, $log->action);
        $this->assertTrue($log->from_enabled);
        $this->assertFalse($log->to_enabled);
        $this->assertSame('Bug scoperto in produzione', $log->reason);
    }

    public function test_rollback_only_undoes_the_single_most_recent_change(): void
    {
        $actor = $this->actor();
        $flag = $this->service()->create(['key' => 'flag-uno', 'label' => 'Flag uno', 'enabled' => false], $actor);
        $this->service()->toggle($flag, true, $actor);
        $this->service()->toggle($flag, false, $actor);
        $this->service()->toggle($flag, true, $actor);

        $rolledBack = $this->service()->rollback($flag, $actor);

        // L'ultimo toggle aveva portato il flag a true: il rollback lo
        // riporta al suo from_enabled (false), non allo stato prima di
        // TUTTI i toggle.
        $this->assertFalse($rolledBack->enabled);
    }

    public function test_rollback_without_any_prior_change_throws(): void
    {
        $actor = $this->actor();
        $flag = $this->service()->create(['key' => 'flag-uno', 'label' => 'Flag uno'], $actor);

        $this->expectException(InvalidArgumentException::class);

        $this->service()->rollback($flag, $actor);
    }

    public function test_a_second_rollback_undoes_the_first_rollback(): void
    {
        $actor = $this->actor();
        $flag = $this->service()->create(['key' => 'flag-uno', 'label' => 'Flag uno', 'enabled' => false], $actor);
        $this->service()->toggle($flag, true, $actor);
        $this->service()->rollback($flag, $actor);

        $this->assertFalse($flag->fresh()->enabled);

        $secondRollback = $this->service()->rollback($flag, $actor);

        $this->assertTrue($secondRollback->enabled);
    }

    public function test_update_changes_label_and_description_without_touching_enabled_or_key(): void
    {
        $actor = $this->actor();
        $flag = $this->service()->create(['key' => 'flag-uno', 'label' => 'Vecchia etichetta', 'enabled' => true], $actor);

        $updated = $this->service()->update($flag, [
            'label' => 'Nuova etichetta',
            'description' => 'Nuova descrizione',
        ]);

        $this->assertSame('Nuova etichetta', $updated->label);
        $this->assertSame('Nuova descrizione', $updated->description);
        $this->assertTrue($updated->enabled);
        $this->assertSame('flag-uno', $updated->key);
        // update() non scrive alcun log: solo toggle()/rollback() toccano
        // l'audit trail, che resta un log accurato di CHI ha
        // attivato/disattivato cosa.
        $this->assertSame(1, $flag->activityLogs()->count());
    }

    public function test_enabled_helper_reflects_the_current_state(): void
    {
        $actor = $this->actor();
        $this->service()->create(['key' => 'flag-attivo', 'label' => 'Attivo', 'enabled' => true], $actor);
        $this->service()->create(['key' => 'flag-disattivo', 'label' => 'Disattivo', 'enabled' => false], $actor);

        $this->assertTrue(FeatureFlag::enabled('flag-attivo'));
        $this->assertFalse(FeatureFlag::enabled('flag-disattivo'));
    }

    public function test_enabled_helper_returns_false_for_an_unknown_key(): void
    {
        $this->assertFalse(FeatureFlag::enabled('non-esiste'));
    }
}
