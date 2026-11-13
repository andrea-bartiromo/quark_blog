<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ContentCluster;
use App\Models\User;
use App\Services\ContentClusters\ContentClusterLifecycleReconciler;
use App\Services\ContentClusters\ContentClusterPublicSequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class ContentClusterCompletionModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-13 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_automatic_remains_the_default_and_completes_a_public_sequence(): void
    {
        $cluster = $this->cluster();
        $cluster->articles()->attach($this->article('Tappa pubblica')->id, ['position' => 10]);

        $this->assertSame(ContentCluster::COMPLETION_AUTOMATIC, $cluster->fresh()->completion_mode);
        $result = app(ContentClusterLifecycleReconciler::class)->reconcile($cluster);

        $this->assertTrue($result->changed);
        $this->assertSame(ContentCluster::LIFECYCLE_COMPLETE, $cluster->fresh()->lifecycle_status);
    }

    public function test_editorial_completion_keeps_the_path_open_without_hiding_current_steps(): void
    {
        $cluster = $this->cluster(['completion_mode' => ContentCluster::COMPLETION_EDITORIAL]);
        $first = $this->article('Prima tappa');
        $later = $this->article('Tappa successiva gia pubblica');
        $future = $this->article('Tappa centrale futura riservata', true);
        $cluster->articles()->attach([
            $first->id => ['position' => 10, 'role' => 'step', 'is_primary' => true, 'transition_text' => 'Prosegui.'],
            $later->id => ['position' => 20, 'role' => 'step', 'is_primary' => false, 'transition_text' => null],
        ]);
        $before = $cluster->fresh()->getRawOriginal();
        $memberships = DB::table('article_content_cluster')->where('content_cluster_id', $cluster->id)->orderBy('article_id')->get()->toArray();

        $service = app(ContentClusterLifecycleReconciler::class);
        $firstResult = $service->reconcile($cluster);
        $secondResult = $service->reconcile($cluster);

        $this->assertFalse($firstResult->changed);
        $this->assertSame('editorial_completion', $firstResult->reason);
        $this->assertFalse($secondResult->changed);
        $this->assertSame($before, $cluster->fresh()->getRawOriginal());
        $this->assertEquals($memberships, DB::table('article_content_cluster')->where('content_cluster_id', $cluster->id)->orderBy('article_id')->get()->toArray());
        $sequence = app(ContentClusterPublicSequence::class)->resolve($cluster);
        $this->assertSame([$first->id, $later->id], $sequence['articles']->pluck('id')->all());
        $this->assertFalse($sequence['has_hidden_remainder']);
        $this->assertFalse($cluster->articles()->whereKey($future->id)->exists());
        $this->get(route('percorsi.show', $cluster->slug))
            ->assertOk()
            ->assertSee($later->title)
            ->assertSee('Il percorso continua')
            ->assertDontSee($future->title);
    }

    public function test_the_command_does_not_promote_an_editorially_open_path(): void
    {
        $cluster = $this->cluster(['completion_mode' => ContentCluster::COMPLETION_EDITORIAL]);
        $cluster->articles()->attach($this->article('Tappa')->id, ['position' => 10]);

        $this->artisan('percorsi:reconcile-lifecycle')->assertExitCode(0);
        $this->artisan('percorsi:reconcile-lifecycle')->assertExitCode(0);

        $this->assertSame(ContentCluster::LIFECYCLE_UPDATING, $cluster->fresh()->lifecycle_status);
    }

    public function test_an_editor_can_choose_editorial_completion_and_explicitly_close_later(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $cluster = $this->cluster();
        $payload = [
            'name' => $cluster->name,
            'slug' => $cluster->slug,
            'is_active' => true,
            'lifecycle_status' => ContentCluster::LIFECYCLE_UPDATING,
            'completion_mode' => ContentCluster::COMPLETION_EDITORIAL,
        ];

        $this->actingAs($editor)->get(route('admin.content-clusters.edit', $cluster))
            ->assertOk()
            ->assertSee('name="completion_mode"', false);
        $this->actingAs($editor)->put(route('admin.content-clusters.update', $cluster), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(ContentCluster::COMPLETION_EDITORIAL, $cluster->fresh()->completion_mode);

        $payload['lifecycle_status'] = ContentCluster::LIFECYCLE_COMPLETE;
        $this->actingAs($editor)->put(route('admin.content-clusters.update', $cluster), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $result = app(ContentClusterLifecycleReconciler::class)->reconcile($cluster->fresh());

        $this->assertFalse($result->changed);
        $this->assertSame(ContentCluster::LIFECYCLE_COMPLETE, $cluster->fresh()->lifecycle_status);
    }

    public function test_omitting_the_mode_on_update_preserves_the_existing_editorial_choice(): void
    {
        $cluster = $this->cluster(['completion_mode' => ContentCluster::COMPLETION_EDITORIAL]);

        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->put(route('admin.content-clusters.update', $cluster), [
                'name' => $cluster->name,
                'slug' => $cluster->slug,
                'is_active' => true,
            ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(ContentCluster::COMPLETION_EDITORIAL, $cluster->fresh()->completion_mode);
    }

    public function test_invalid_admin_modes_are_rejected_before_saving(): void
    {
        $cluster = $this->cluster();
        $before = $cluster->fresh()->getRawOriginal();

        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->put(route('admin.content-clusters.update', $cluster), [
                'name' => 'Non deve essere salvato',
                'slug' => $cluster->slug,
                'completion_mode' => 'unsupported',
            ])->assertSessionHasErrors('completion_mode');

        $this->assertSame($before, $cluster->fresh()->getRawOriginal());
    }

    public function test_switching_back_to_automatic_requires_an_explicit_editorial_choice(): void
    {
        $cluster = $this->cluster(['completion_mode' => ContentCluster::COMPLETION_EDITORIAL]);
        $cluster->articles()->attach($this->article('Tappa')->id, ['position' => 10]);
        $cluster->update(['completion_mode' => ContentCluster::COMPLETION_AUTOMATIC]);

        $result = app(ContentClusterLifecycleReconciler::class)->reconcile($cluster);

        $this->assertTrue($result->changed);
        $this->assertSame(ContentCluster::LIFECYCLE_COMPLETE, $cluster->fresh()->lifecycle_status);
    }

    public function test_unknown_modes_fail_closed(): void
    {
        $cluster = $this->cluster();
        $cluster->articles()->attach($this->article('Tappa')->id, ['position' => 10]);
        DB::table('content_clusters')->where('id', $cluster->id)->update(['completion_mode' => 'unexpected']);

        $result = app(ContentClusterLifecycleReconciler::class)->reconcile($cluster->fresh());

        $this->assertFalse($result->changed);
        $this->assertSame('unsupported_completion_mode', $result->reason);
        $this->assertSame(ContentCluster::LIFECYCLE_UPDATING, $cluster->fresh()->lifecycle_status);
    }

    public function test_an_editorial_choice_made_during_resolution_prevents_the_automatic_update(): void
    {
        $cluster = $this->cluster();
        $cluster->articles()->attach($this->article('Tappa')->id, ['position' => 10]);
        $realSequence = app(ContentClusterPublicSequence::class);
        $sequence = Mockery::mock(ContentClusterPublicSequence::class);
        $sequence->shouldReceive('resolve')->once()->andReturnUsing(function ($path) use ($realSequence) {
            DB::table('content_clusters')->where('id', $path->id)->update(['completion_mode' => 'editorial']);

            return $realSequence->resolve($path);
        });

        $result = (new ContentClusterLifecycleReconciler($sequence))->reconcile($cluster);

        $this->assertFalse($result->changed);
        $this->assertSame('concurrent_change', $result->reason);
        $this->assertSame(ContentCluster::LIFECYCLE_UPDATING, $cluster->fresh()->lifecycle_status);
        $this->assertSame(ContentCluster::COMPLETION_EDITORIAL, $cluster->fresh()->completion_mode);
    }

    public function test_empty_future_paths_keep_their_dates_and_lifecycle(): void
    {
        foreach (['2027-04-05 14:00:00', '2027-06-10 14:00:00'] as $date) {
            $cluster = $this->cluster(['publish_at' => $date]);
            $before = $cluster->fresh()->getRawOriginal();

            $result = app(ContentClusterLifecycleReconciler::class)->reconcile($cluster);

            $this->assertFalse($result->changed);
            $this->assertSame('no_members', $result->reason);
            $this->assertSame($before, $cluster->fresh()->getRawOriginal());
            $this->assertFalse($cluster->isPubliclyVisible());
        }
    }

    private function cluster(array $attributes = []): ContentCluster
    {
        return ContentCluster::factory()->create(array_merge([
            'is_active' => true,
            'publish_at' => null,
            'lifecycle_status' => ContentCluster::LIFECYCLE_UPDATING,
        ], $attributes));
    }

    private function article(string $title, bool $future = false): Article
    {
        return Article::withoutEvents(fn () => Article::create([
            'user_id' => User::factory()->create()->id,
            'title' => $title,
            'slug' => 'completion-'.Str::random(12),
            'body' => '<p>Corpo del test.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => $future ? 'scheduled' : 'published',
            'published_at' => $future ? now()->addDay() : now()->subDay(),
        ]));
    }
}
