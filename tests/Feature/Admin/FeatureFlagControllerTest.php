<?php

namespace Tests\Feature\Admin;

use App\Models\FeatureFlag;
use App\Models\FeatureFlagActivityLog;
use App\Models\User;
use App\Services\FeatureFlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 99 (programma "100 cantieri Kairus"): "Feature flag interne
 * (audit trail + rollback)".
 */
class FeatureFlagControllerTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    private function author(): User
    {
        return User::factory()->create(['role' => 'author']);
    }

    public function test_an_unauthenticated_visitor_is_redirected_to_login(): void
    {
        $this->get(route('admin.feature-flags.index'))->assertRedirect(route('login'));
    }

    public function test_an_author_cannot_access_the_feature_flags_screen(): void
    {
        $response = $this->actingAs($this->author())->get(route('admin.feature-flags.index'));

        $response->assertRedirect(route('redazione.dashboard'));
    }

    public function test_the_index_lists_existing_flags(): void
    {
        $editor = $this->editor();
        app(FeatureFlagService::class)->create(['key' => 'flag-uno', 'label' => 'Flag Uno'], $editor);

        $response = $this->actingAs($editor)->get(route('admin.feature-flags.index'));

        $response->assertOk();
        $response->assertSee('flag-uno');
        $response->assertSee('Flag Uno');
    }

    public function test_storing_creates_a_flag(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post(route('admin.feature-flags.store'), [
            'key' => 'nuovo-editor-blocchi',
            'label' => 'Nuovo editor a blocchi',
            'description' => 'In prova sui soli editor.',
            'enabled' => '1',
        ]);

        $flag = FeatureFlag::where('key', 'nuovo-editor-blocchi')->firstOrFail();
        $response->assertRedirect(route('admin.feature-flags.show', $flag));
        $this->assertTrue($flag->enabled);
        $this->assertSame('Nuovo editor a blocchi', $flag->label);
    }

    public function test_a_key_with_uppercase_letters_is_rejected_by_validation(): void
    {
        $response = $this->actingAs($this->editor())->post(route('admin.feature-flags.store'), [
            'key' => 'Nuovo-Editor',
            'label' => 'Nuovo editor',
        ]);

        $response->assertSessionHasErrors('key');
        $this->assertSame(0, FeatureFlag::count());
    }

    public function test_a_duplicate_key_is_rejected_by_validation(): void
    {
        $editor = $this->editor();
        app(FeatureFlagService::class)->create(['key' => 'gia-esistente', 'label' => 'Già esistente'], $editor);

        $response = $this->actingAs($editor)->post(route('admin.feature-flags.store'), [
            'key' => 'gia-esistente',
            'label' => 'Duplicato',
        ]);

        $response->assertSessionHasErrors('key');
        $this->assertSame(1, FeatureFlag::count());
    }

    public function test_show_displays_the_flag_and_its_history(): void
    {
        $editor = $this->editor();
        $flag = app(FeatureFlagService::class)->create(['key' => 'flag-uno', 'label' => 'Flag Uno'], $editor);

        $response = $this->actingAs($editor)->get(route('admin.feature-flags.show', $flag));

        $response->assertOk();
        $response->assertSee('Flag Uno');
        $response->assertSee($editor->name);
    }

    public function test_updating_changes_label_and_description_but_not_the_key(): void
    {
        $editor = $this->editor();
        $flag = app(FeatureFlagService::class)->create(['key' => 'flag-uno', 'label' => 'Vecchia'], $editor);

        $response = $this->actingAs($editor)->put(route('admin.feature-flags.update', $flag), [
            'label' => 'Nuova etichetta',
            'description' => 'Nuova descrizione',
        ]);

        $response->assertRedirect(route('admin.feature-flags.show', $flag));
        $fresh = $flag->fresh();
        $this->assertSame('Nuova etichetta', $fresh->label);
        $this->assertSame('flag-uno', $fresh->key);
    }

    public function test_toggling_enables_a_disabled_flag(): void
    {
        $editor = $this->editor();
        $flag = app(FeatureFlagService::class)->create(['key' => 'flag-uno', 'label' => 'Flag Uno'], $editor);

        $response = $this->actingAs($editor)->patch(route('admin.feature-flags.toggle', $flag), [
            'enabled' => '1',
            'reason' => 'Rollout graduale',
        ]);

        $response->assertRedirect(route('admin.feature-flags.show', $flag));
        $this->assertTrue($flag->fresh()->enabled);
    }

    public function test_rollback_undoes_the_last_toggle(): void
    {
        $editor = $this->editor();
        $flag = app(FeatureFlagService::class)->create(['key' => 'flag-uno', 'label' => 'Flag Uno', 'enabled' => false], $editor);
        app(FeatureFlagService::class)->toggle($flag, true, $editor);

        $response = $this->actingAs($editor)->post(route('admin.feature-flags.rollback', $flag), [
            'reason' => 'Bug in produzione',
        ]);

        $response->assertRedirect(route('admin.feature-flags.show', $flag));
        $this->assertFalse($flag->fresh()->enabled);
    }

    public function test_rollback_without_a_prior_change_shows_an_error_and_does_not_change_state(): void
    {
        $editor = $this->editor();
        $flag = app(FeatureFlagService::class)->create(['key' => 'flag-uno', 'label' => 'Flag Uno', 'enabled' => true], $editor);

        $response = $this->actingAs($editor)->post(route('admin.feature-flags.rollback', $flag));

        $response->assertRedirect(route('admin.feature-flags.show', $flag));
        $response->assertSessionHas('error');
        $this->assertTrue($flag->fresh()->enabled);
    }

    public function test_destroy_deletes_the_flag_and_its_activity_log(): void
    {
        $editor = $this->editor();
        $flag = app(FeatureFlagService::class)->create(['key' => 'flag-uno', 'label' => 'Flag Uno'], $editor);
        $flagId = $flag->id;

        $response = $this->actingAs($editor)->delete(route('admin.feature-flags.destroy', $flag));

        $response->assertRedirect(route('admin.feature-flags.index'));
        $this->assertSame(0, FeatureFlag::count());
        $this->assertSame(0, FeatureFlagActivityLog::where('feature_flag_id', $flagId)->count());
    }
}
