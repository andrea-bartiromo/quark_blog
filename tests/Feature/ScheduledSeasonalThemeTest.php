<?php

namespace Tests\Feature;

use App\Models\SeasonalTheme;
use App\Models\User;
use App\Services\SeasonalThemeResolver;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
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
        $response->assertHeader('Cache-Control');
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=0', (string) $response->headers->get('Cache-Control'));
        $this->app['auth']->forgetGuards();
        $this->get(route('home', ['seasonal_theme_preview' => $theme->id]))->assertDontSee('seasonal-theme--christmas', false);
    }

    private function theme(array $overrides = []): SeasonalTheme
    {
        return SeasonalTheme::query()->create(array_merge([
            'theme' => 'christmas',
            'starts_at' => Carbon::parse('2026-12-01 00:00:00', 'Europe/Rome'),
            'ends_at' => Carbon::parse('2027-01-07 00:00:00', 'Europe/Rome'),
            'enabled' => false,
            'priority' => 100,
        ], $overrides));
    }

    private function request(): Request
    {
        return Request::create('/');
    }
}
