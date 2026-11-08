<?php

namespace Tests\Feature;

use App\Models\AnalysisCheckResult;
use App\Models\AnalysisCheckRun;
use App\Models\Article;
use App\Models\AuditFindingStatus;
use App\Models\User;
use App\Services\Analysis\AnalysisCheckService;
use App\Services\PublicPages\AuditFindingStatusService;
use App\Services\PublicPages\PublicHealthDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AnalysisCheckServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_keeps_stable_findings_and_compares_new_persistent_and_resolved_results(): void
    {
        $previous = AnalysisCheckRun::create([
            'scope' => AnalysisCheckService::SCOPE,
            'controls' => $this->completedControls(),
            'comparison' => [],
            'status' => AnalysisCheckRun::STATUS_COMPLETED,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subHour(),
        ]);
        $previous->results()->createMany([
            $this->result('seo|home'),
            $this->result('seo|resolved'),
        ]);

        $service = new AnalysisCheckService(
            $this->publicHealthMock(['seo|home', 'seo|new', 'not_found|historic']),
            Mockery::mock(AuditFindingStatusService::class),
        );

        $report = $service->check(persist: true);

        $this->assertSame(['seo|new'], $report['comparison']['new']);
        $this->assertSame(['seo|home'], $report['comparison']['persistent']);
        $this->assertSame(['seo|resolved'], $report['comparison']['resolved']);
        $this->assertContains('not_found|historic', $report['comparison']['unverified']);
        $this->assertDatabaseHas('analysis_check_results', ['finding_key' => 'seo|home']);
    }

    public function test_an_inconclusive_or_changed_scope_domain_never_resolves_a_finding(): void
    {
        $previous = AnalysisCheckRun::create([
            'scope' => AnalysisCheckService::SCOPE,
            'controls' => array_replace($this->completedControls(), [
                'seo' => ['status' => 'inconclusive', 'limit' => 'old scope'],
            ]),
            'comparison' => [],
            'status' => AnalysisCheckRun::STATUS_COMPLETED,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subHour(),
        ]);
        $previous->results()->create($this->result('seo|missing-now'));

        $report = (new AnalysisCheckService(
            $this->publicHealthMock([]),
            Mockery::mock(AuditFindingStatusService::class),
        ))->check();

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

        (new AnalysisCheckService(
            $this->publicHealthMock(['seo|home']),
            Mockery::mock(AuditFindingStatusService::class),
        ))->check(persist: true);

        $this->assertDatabaseHas('audit_finding_statuses', [
            'finding_key' => 'seo|home',
            'status' => AuditFindingStatus::STATUS_IN_CARICO,
            'reason' => 'Revisione assegnata alla redazione.',
        ]);
    }

    public function test_a_failed_control_does_not_write_without_store_or_modify_editorial_data(): void
    {
        $article = Article::factory()->create();

        $publicHealth = Mockery::mock(PublicHealthDashboardService::class);
        $publicHealth->shouldReceive('snapshot')->once()->andThrow(new \RuntimeException('database unavailable'));

        $report = (new AnalysisCheckService($publicHealth, Mockery::mock(AuditFindingStatusService::class)))->check();

        $this->assertSame(AnalysisCheckRun::STATUS_INCOMPLETE, $report['status']);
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

    public function test_only_an_editor_can_open_the_saved_maintenance_queue(): void
    {
        $this->get(route('admin.analysis-maintenance-queue'))->assertRedirect(route('login'));

        $author = User::factory()->create(['role' => 'author']);
        $this->actingAs($author)->get(route('admin.analysis-maintenance-queue'))->assertForbidden();

        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)->get(route('admin.analysis-maintenance-queue'))
            ->assertOk()
            ->assertSeeText('Nessuno snapshot disponibile');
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

    /** @return array<string,array<string,mixed>> */
    private function completedControls(): array
    {
        return collect(PublicHealthDashboardService::REAL_DOMAIN_KEYS)
            ->mapWithKeys(fn (string $domain) => [$domain => ['status' => 'completed', 'limit' => null]])
            ->all();
    }

    /** @return array<string,mixed> */
    private function result(string $key): array
    {
        [$domain] = explode('|', $key, 2);

        return [
            'finding_key' => $key,
            'domain' => $domain,
            'technical_state' => AnalysisCheckResult::STATE_DETECTED,
            'payload' => ['findings' => ['Fixture finding']],
        ];
    }
}
