<?php

namespace Tests\Feature;

use App\Models\ContentCluster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentClusterCompletionModeMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_rows_receive_automatic_without_changing_editorial_metadata(): void
    {
        $cluster = ContentCluster::factory()->create(['lifecycle_status' => 'updating']);
        $legacy = $cluster->getRawOriginal();
        unset($legacy['completion_mode'], $legacy['id']);
        $legacy['slug'] = 'preexisting-completion-mode';
        $migration = $this->migration();
        $migration->down();

        try {
            $id = DB::table('content_clusters')->insertGetId($legacy);
            $migration->up();
            $row = (array) DB::table('content_clusters')->where('id', $id)->first();

            $this->assertSame('automatic', $row['completion_mode']);
            foreach ($legacy as $field => $value) {
                $this->assertEquals($value, $row[$field], $field);
            }
        } finally {
            if (! Schema::hasColumn('content_clusters', 'completion_mode')) {
                $migration->up();
            }
        }
    }

    public function test_rollback_is_allowed_when_all_paths_use_automatic_completion(): void
    {
        ContentCluster::factory()->create();
        $migration = $this->migration();

        try {
            $migration->down();
            $this->assertFalse(Schema::hasColumn('content_clusters', 'completion_mode'));
        } finally {
            if (! Schema::hasColumn('content_clusters', 'completion_mode')) {
                $migration->up();
            }
        }
    }

    public function test_rollback_is_blocked_for_editorial_completion(): void
    {
        ContentCluster::factory()->create(['completion_mode' => 'editorial']);
        $this->assertBlockedRollback();
    }

    public function test_rollback_is_blocked_for_an_unknown_mode(): void
    {
        $cluster = ContentCluster::factory()->create();
        DB::table('content_clusters')->where('id', $cluster->id)->update(['completion_mode' => 'unexpected']);
        $this->assertBlockedRollback();
    }

    private function assertBlockedRollback(): void
    {
        try {
            $this->migration()->down();
            $this->fail('La modalita non automatica deve bloccare il rollback.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('diverse da automatic', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasColumn('content_clusters', 'completion_mode'));
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_11_13_090000_add_completion_mode_to_content_clusters_table.php');
    }
}
