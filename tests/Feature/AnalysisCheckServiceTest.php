<?php

namespace Tests\Feature;

use App\Models\AnalysisCheckResult;
use App\Models\AnalysisCheckRun;
use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Models\AuditFindingStatus;
use App\Models\Category;
use App\Models\User;
use App\Services\Analysis\AnalysisCheckService;
use App\Services\PublicPages\PublicHealthDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AnalysisCheckServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_keeps_stable_findings_and_compares_new_persistent_and_resolved_results(): void
    {
        $firstSeen = now()->subDay();
        $previous = $this->completedRun();
        $previous->results()->createMany([
            $this->buildResult('seo|home', $firstSeen),
            $this->buildResult('seo|resolved', $firstSeen),
        ]);

        $report = (new AnalysisCheckService(
            $this->publicHealthMock(['seo|home', 'seo|new', 'not_found|historic']),
        ))->check(persist: true);

        $this->assertSame(['seo|new'], $report['comparison']['new']);
        $this->assertSame(['seo|home'], $report['comparison']['persistent']);
        $this->assertSame(['seo|resolved'], $report['comparison']['resolved']);
        $this->assertContains('not_found|historic', $report['comparison']['unverified']);

        $stored = AnalysisCheckResult::query()->where('finding_key', 'seo|home')->latest('id')->firstOrFail();
        $this->assertSame($firstSeen->toDateTimeString(), $stored->first_detected_at->toDateTimeString());
        $this->assertNotNull($stored->last_detected_at);
        $this->assertSame(false, AnalysisCheckRun::query()->latest('id')->firstOrFail()->options['external_http']);
    }

    public function test_it_preserves_first_observation_for_an_inconclusive_historic_404(): void
    {
        $firstSeen = now()->subDays(2);
        $previous = $this->completedRun();
        $previous->results()->create($this->buildResult('not_found|historic', $firstSeen));

        (new AnalysisCheckService($this->publicHealthMock(['not_found|historic'])))->check(persist: true);

        $stored = AnalysisCheckResult::query()
            ->where('finding_key', 'not_found|historic')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($firstSeen->toDateTimeString(), $stored->first_detected_at->toDateTimeString());
    }

    public function test_an_inconclusive_or_changed_scope_domain_never_resolves_a_finding(): void
    {
        $previous = $this->completedRun(array_replace($this->completedControls(), [
            'seo' => ['status' => 'completed', 'scope' => 'old_scope', 'limit' => 'old scope'],
        ]));
        $previous->results()->create($this->buildResult('seo|missing-now'));

        $report = (new AnalysisCheckService($this->publicHealthMock([])))->check();

        $this->assertNotContains('seo|missing-now', $report['comparison']['resolved']);
        $this->assertContains('seo|missing-now', $report['comparison']['unverified']);
    }

    public function test_it_never_overwrites_human_triage_or_its_reason(): void
    {
        AuditFindingStatus::create([
            'finding_key' => 'seo|home',
            'domain' => 'seo',
            'status' => AuditFindingStatus::STATUS_IN_CARICO,
            'reason' => 'Revisione assegnata alla redazione.',
        ]);

        (new AnalysisCheckService($this->publicHealthMock(['seo|home'])))->check(persist: true);

        $this->assertDatabaseHas('audit_finding_statuses', [
            'finding_key' => 'seo|home',
            'status' => AuditFindingStatus::STATUS_IN_CARICO,
            'reason' => 'Revisione assegnata alla redazione.',
        ]);
    }

    public function test_a_failed_control_does_not_write_without_store_or_modify_editorial_data(): void
    {
        $article = $this->article();

        $publicHealth = Mockery::mock(PublicHealthDashboardService::class);
        $publicHealth->shouldReceive('snapshot')->once()->andThrow(new \RuntimeException('database unavailable'));

        $report = (new AnalysisCheckService($publicHealth))->check();

        $this->assertSame(AnalysisCheckRun::STATUS_INCOMPLETE, $report['status']);
        $this->assertSame(
            'Il controllo non è stato completato per un errore tecnico; i dettagli non sono inclusi nel report.',
            $report['controls']['public_health']['limit']
        );
        $this->assertStringNotContainsString('database unavailable', $report['controls']['public_health']['limit']);
        $this->assertDatabaseCount('analysis_check_runs', 0);
        $this->assertDatabaseHas('articles', ['id' => $article->id]);
    }

    public function test_command_does_not_persist_without_store_and_can_return_json(): void
    {
        $service = Mockery::mock(AnalysisCheckService::class);
        $service->shouldReceive('check')->once()->with(false)->andReturn([
            'scope' => AnalysisCheckService::SCOPE,
            'status' => AnalysisCheckRun::STATUS_COMPLETED,
            'results' => [],
            'comparison' => ['new' => [], 'persistent' => [], 'resolved' => [], 'unverified' => []],
        ]);
        $this->app->instance(AnalysisCheckService::class, $service);

        $this->artisan('analisi:check --json')
            ->expectsOutputToContain('"scope":"public_health_v1"')
            ->assertSuccessful();

        $this->assertDatabaseCount('analysis_check_runs', 0);
    }

    public function test_it_classifies_historic_404s_without_http_or_false_resolution(): void
    {
        ArticleSlugRedirect::create(['old_slug' => 'old-story', 'article_id' => $this->article()->id]);

        Category::query()->updateOrCreate(
            ['slug' => 'fisica'],
            [
                'name' => 'Fisica',
                'is_active' => true,
                'status' => Category::STATUS_PUBLISHED,
            ],
        );
        Category::query()->updateOrCreate(
            ['slug' => 'categoria-futura'],
            [
                'name' => 'Categoria futura',
                'is_active' => true,
                'status' => Category::STATUS_SCHEDULED,
                'published_at' => now()->addYear(),
            ],
        );

        $domains = collect(PublicHealthDashboardService::REAL_DOMAIN_KEYS)
            ->mapWithKeys(fn (string $domain) => [$domain => ['flagged' => []]])
            ->all();
        $domains['not_found']['flagged'] = [
            ['finding_key' => 'not_found|redirect', 'path' => '/articolo/old-story', 'findings' => ['historic']],
            ['finding_key' => 'not_found|stray', 'path' => '/wp-login.php', 'findings' => ['historic']],
            ['finding_key' => 'not_found|unknown', 'path' => '/legacy-page', 'findings' => ['historic']],
            ['finding_key' => 'not_found|public-category', 'path' => '/categoria/fisica', 'findings' => ['historic']],
            ['finding_key' => 'not_found|scheduled-category', 'path' => '/categoria/categoria-futura', 'findings' => ['historic']],
        ];

        $publicHealth = Mockery::mock(PublicHealthDashboardService::class);
        $publicHealth->shouldReceive('snapshot')->once()->andReturn(['domains' => $domains]);

        $report = (new AnalysisCheckService($publicHealth))->check();

        $states = collect($report['results'])->pluck('payload.classification.state', 'finding_key');
        $this->assertSame('historical_redirect_available', $states['not_found|redirect']);
        $this->assertSame('stray_request', $states['not_found|stray']);
        $this->assertSame('historical_unclassified', $states['not_found|unknown']);
        $this->assertSame('public_by_local_policy', $states['not_found|public-category']);
        $this->assertSame('expected_scheduled_category', $states['not_found|scheduled-category']);
    }

    public function test_only_an_editor_can_open_the_saved_maintenance_queue(): void
    {
        $this->get(route('admin.analysis-maintenance-queue'))->assertRedirect(route('login'));

        $author = User::factory()->create(['role' => 'author']);
        $this->actingAs($author)->get(route('admin.analysis-maintenance-queue'))->assertRedirect(route('redazione.dashboard'));

        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)->get(route('admin.analysis-maintenance-queue'))
            ->assertOk()
            ->assertSeeText('Nessuno snapshot disponibile');
    }

    private function article(): Article
    {
        $user = User::factory()->create();

        return Article::query()->create([
            'user_id' => $user->id,
            'title' => 'Fixture article',
            'slug' => 'fixture-article-'.uniqid(),
            'category' => 'tecnologia',
            'status' => Article::STATUS_DRAFT,
        ]);
    }

    /** @param list<string> $keys */
    private function publicHealthMock(array $keys): PublicHealthDashboardService
    {
        $domains = [];
        foreach (PublicHealthDashboardService::REAL_DOMAIN_KEYS as $domain) {
            $domains[$domain] = ['flagged' => []];
        }

        foreach ($keys as $key) {
            [$domain] = explode('|', $key, 2);
            $domains[$domain]['flagged'][] = [
                'finding_key' => $key,
                'findings' => ['Fixture finding'],
                'status' => 'new',
            ];
        }

        $mock = Mockery::mock(PublicHealthDashboardService::class);
        $mock->shouldReceive('snapshot')->once()->andReturn(['domains' => $domains]);

        return $mock;
    }

    /** @param array<string,array<string,mixed>>|null $controls */
    private function completedRun(?array $controls = null): AnalysisCheckRun
    {
        return AnalysisCheckRun::create([
            'scope' => AnalysisCheckService::SCOPE,
            'controls' => $controls ?? $this->completedControls(),
            'comparison' => [],
            'status' => AnalysisCheckRun::STATUS_COMPLETED,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subHour(),
        ]);
    }

    /** @return array<string,array<string,mixed>> */
    private function completedControls(): array
    {
        return [
            'seo' => ['status' => 'completed', 'scope' => 'public_health_local_seo_v1', 'limit' => null],
            'redirects_canonical' => ['status' => 'completed', 'scope' => 'public_health_local_redirects_canonical_v1', 'limit' => null],
            'not_found' => ['status' => 'inconclusive', 'scope' => 'historical_registry_only_no_http_verification', 'limit' => 'historical only'],
            'links' => ['status' => 'completed', 'scope' => 'local_links_only_limit_50_no_external_http', 'limit' => null],
            'media' => ['status' => 'completed', 'scope' => 'public_health_local_media_v1', 'limit' => null],
            'wcag' => ['status' => 'completed', 'scope' => 'public_health_local_wcag_v1', 'limit' => null],
        ];
    }

    /** @return array<string,mixed> */
    private function buildResult(string $key, mixed $firstDetectedAt = null): array
    {
        [$domain] = explode('|', $key, 2);

        return [
            'finding_key' => $key,
            'domain' => $domain,
            'technical_state' => AnalysisCheckResult::STATE_DETECTED,
            'payload' => ['findings' => ['Fixture finding']],
            'first_detected_at' => $firstDetectedAt,
            'last_detected_at' => $firstDetectedAt,
        ];
    }
}
