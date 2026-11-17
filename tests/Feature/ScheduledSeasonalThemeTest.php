<?php

namespace Tests\Feature;

use App\Models\SeasonalTheme;
use App\Models\User;
use App\Services\SeasonalThemeResolver;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class ScheduledSeasonalThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_christmas_window_is_half_open_in_rome(): void
    {
        $theme = $this->theme(['enabled' => true]);
        $resolver = app(SeasonalThemeResolver::class);

        foreach ([
            ['2026-11-30 23:59:59', false],
            ['2026-12-01 00:00:00', true],
            ['2026-12-31 12:00:00', true],
            ['2027-01-06 23:59:59', true],
            ['2027-01-07 00:00:00', false],
        ] as [$date, $expected]) {
            $result = $resolver->forRequest($this->request(), Carbon::parse($date, 'Europe/Rome'));
            $this->assertSame($expected, $result !== null, $date);
        }

        $this->assertSame('christmas', $theme->theme);
    }

    public function test_manual_disable_wins_and_priority_is_deterministic(): void
    {
        $blocked = $this->theme(['enabled' => true, 'priority' => 999, 'manual_disabled_at' => now()]);
        $winner = $this->theme(['enabled' => true, 'priority' => 10]);
        $result = app(SeasonalThemeResolver::class)->forRequest(
            $this->request(),
            Carbon::parse('2026-12-25 12:00:00', 'Europe/Rome')
        );

        $this->assertSame($winner->id, $result['theme']->id);
        $this->assertNotSame($blocked->id, $result['theme']->id);
        $this->assertTrue($result['editorial_band']);
    }

    public function test_invalid_dates_are_rejected_and_only_editors_can_manage_or_preview(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($author)->get(route('admin.seasonal-themes.index'))->assertRedirect(route('redazione.dashboard'));

        $this->actingAs($editor)->post(route('admin.seasonal-themes.store'), [
            'theme' => 'christmas',
            'starts_at' => '2027-01-07 00:00:00',
            'ends_at' => '2026-12-01 00:00:00',
        ])->assertSessionHasErrors('ends_at');

        $theme = $this->theme(['enabled' => false]);
        $response = $this->actingAs($editor)->get(route('home', ['seasonal_theme_preview' => $theme->id]));
        $response->assertOk();
        $response->assertSee('Il Natale della curiosità');
        $response->assertHeader('Cache-Control');
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=0', (string) $response->headers->get('Cache-Control'));
        $this->app['auth']->forgetGuards();
        $this->get(route('home', ['seasonal_theme_preview' => $theme->id]))
            ->assertDontSee('seasonal-theme--christmas', false)
            ->assertDontSee('Il Natale della curiosità');
    }

    public function test_editor_preview_persists_across_public_pages_until_explicitly_ended(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $theme = $this->theme(['enabled' => false]);

        $this->actingAs($editor)
            ->get(route('admin.seasonal-themes.preview', $theme))
            ->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('seasonal-theme--christmas', false)
            ->assertSee('Il Natale della curiosità')
            ->assertSee('Anteprima editoriale')
            ->assertHeader('Cache-Control');

        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('seasonal-theme--christmas', false)
            ->assertSee('Il Natale della curiosità')
            ->assertHeader('Cache-Control');

        $this->post(route('admin.seasonal-themes.preview.end'))
            ->assertRedirect(route('home'));

        $this->get(route('privacy'))
            ->assertOk()
            ->assertDontSee('seasonal-theme--christmas', false)
            ->assertDontSee('Il Natale della curiosità')
            ->assertDontSee('Anteprima editoriale');
    }

    public function test_preview_session_does_not_leak_to_anonymous_requests(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $theme = $this->theme(['enabled' => false]);

        $this->actingAs($editor)->get(route('admin.seasonal-themes.preview', $theme));
        $this->post(route('admin.logout'));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('seasonal-theme--christmas', false)
            ->assertDontSee('Il Natale della curiosità');
    }

    public function test_editor_dashboard_links_to_seasonal_theme_management(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.seasonal-themes.index'), false)
            ->assertSee('Temi stagionali');
    }

    public function test_admin_posts_rome_dates_as_utc_and_public_transitions_and_stylesheet_follow_them(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)->post(route('admin.seasonal-themes.store'), [
            'theme' => 'christmas',
            'starts_at' => '2026-12-01T00:00',
            'ends_at' => '2027-01-07T00:00',
            'priority' => 100,
            'enabled' => '1',
        ])->assertRedirect(route('admin.seasonal-themes.index'));

        $theme = SeasonalTheme::query()->sole();
        $this->assertSame('2026-11-30 23:00:00', $theme->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-06 23:00:00', $theme->ends_at->utc()->format('Y-m-d H:i:s'));

        Carbon::setTestNow(Carbon::parse('2026-11-30 23:59:59', 'Europe/Rome'));
        $this->get(route('home'))
            ->assertDontSee('seasonal-theme-christmas.css', false)
            ->assertDontSee('Il Natale della curiosità');

        Carbon::setTestNow(Carbon::parse('2026-12-01 00:00:00', 'Europe/Rome'));
        $this->get(route('home'))
            ->assertSee('seasonal-theme-christmas.css', false)
            ->assertSee('Il Natale della curiosità');

        Carbon::setTestNow(Carbon::parse('2027-01-07 00:00:00', 'Europe/Rome'));
        $this->get(route('home'))
            ->assertDontSee('seasonal-theme-christmas.css', false)
            ->assertDontSee('Il Natale della curiosità');
    }

    public function test_summer_form_dates_are_converted_from_rome_to_utc(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)->post(route('admin.seasonal-themes.store'), [
            'theme' => 'christmas',
            'starts_at' => '2027-06-01T00:00',
            'ends_at' => '2027-06-02T00:00',
            'enabled' => '1',
        ]);

        $theme = SeasonalTheme::query()->sole();
        $this->assertSame('2027-05-31 22:00:00', $theme->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2027-06-01 22:00:00', $theme->ends_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_existing_recurrence_can_be_edited_without_clearing_manual_disable(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $theme = $this->theme(['manual_disabled_at' => now(), 'manual_disabled_by' => $editor->id]);

        $this->actingAs($editor)->put(route('admin.seasonal-themes.update', $theme), [
            'theme' => 'christmas',
            'starts_at' => '2027-06-01T00:00',
            'ends_at' => '2027-06-02T00:00',
            'priority' => 300,
            'enabled' => '1',
        ])->assertRedirect(route('admin.seasonal-themes.index'));

        $fresh = $theme->fresh();
        $this->assertTrue($fresh->enabled);
        $this->assertSame(300, $fresh->priority);
        $this->assertNotNull($fresh->manual_disabled_at);

        $this->actingAs($editor)->put(route('admin.seasonal-themes.update', $fresh), [
            'theme' => 'christmas',
            'starts_at' => '2027-06-01T00:00',
            'ends_at' => '2027-06-02T00:00',
            'priority' => 300,
            'enabled' => '1',
            'clear_manual_disable' => '1',
        ]);

        $this->assertNull($fresh->fresh()->manual_disabled_at);
    }

    public function test_layout_and_head_share_one_bounded_seasonal_lookup_per_request(): void
    {
        $this->theme(['enabled' => true]);
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', 'Europe/Rome'));
        $request = $this->request();

        DB::flushQueryLog();
        DB::enableQueryLog();
        app(SeasonalThemeResolver::class)->forRequest($request);
        app(SeasonalThemeResolver::class)->forRequest($request);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $seasonalQueries = collect($queries)->filter(
            fn (array $query) => str_contains($query['query'], 'seasonal_themes')
        );

        $this->assertCount(1, $seasonalQueries);
    }

    public function test_database_lookup_failure_falls_back_once_per_request(): void
    {
        $resolver = Mockery::mock(SeasonalThemeResolver::class)->makePartial();
        $resolver->shouldAllowMockingProtectedMethods()
            ->shouldReceive('activeTheme')
            ->once()
            ->andThrow($this->lookupException('SQLSTATE[HY000] [2002] Connection refused', 2002));

        $request = $this->request();

        $this->assertNull($resolver->forRequest($request));
        $this->assertNull($resolver->forRequest($request));
    }

    public function test_missing_table_lookup_falls_back_once_per_request(): void
    {
        $resolver = Mockery::mock(SeasonalThemeResolver::class)->makePartial();
        $resolver->shouldAllowMockingProtectedMethods()
            ->shouldReceive('activeTheme')
            ->once()
            ->andThrow($this->lookupException('SQLSTATE[HY000]: General error: 1 no such table: seasonal_themes'));

        $request = $this->request();

        $this->assertNull($resolver->forRequest($request));
        $this->assertNull($resolver->forRequest($request));
    }

    public function test_missing_seasonal_themes_table_keeps_a_public_layout_available(): void
    {
        Schema::drop('seasonal_themes');

        $this->assertNull(app(SeasonalThemeResolver::class)->forRequest($this->request()));
        $this->get(route('privacy'))
            ->assertOk()
            ->assertDontSee('seasonal-theme--christmas', false);
    }

    private function lookupException(string $message, int $code = 0): QueryException
    {
        return new QueryException(
            'sqlite',
            'select * from "seasonal_themes"',
            [],
            new \PDOException($message, $code)
        );
    }

    private function theme(array $overrides = []): SeasonalTheme
    {
        return SeasonalTheme::query()->create(array_merge([
            'theme' => 'christmas',
            'starts_at' => Carbon::parse('2026-12-01 00:00:00', 'Europe/Rome')->utc(),
            'ends_at' => Carbon::parse('2027-01-07 00:00:00', 'Europe/Rome')->utc(),
            'enabled' => false,
            'priority' => 100,
        ], $overrides));
    }

    private function request(): Request
    {
        return Request::create('/');
    }
}
