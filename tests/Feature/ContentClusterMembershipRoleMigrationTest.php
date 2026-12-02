<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ContentCluster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentClusterMembershipRoleMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_up_initializes_a_membership_that_really_predates_the_role_column_as_step(): void
    {
        $article = $this->article('Associazione legacy');
        $cluster = ContentCluster::factory()->create();
        $migration = $this->migration();

        $migration->down();

        try {
            DB::table('article_content_cluster')->insert([
                'article_id' => $article->id,
                'content_cluster_id' => $cluster->id,
                'position' => 10,
                'is_primary' => false,
                'transition_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $migration->up();

            $this->assertDatabaseHas('article_content_cluster', [
                'article_id' => $article->id,
                'content_cluster_id' => $cluster->id,
                'role' => 'step',
            ]);
        } finally {
            if (! Schema::hasColumn('article_content_cluster', 'role')) {
                $migration->up();
            }
        }
    }

    public function test_down_allows_schema_rollback_when_every_membership_is_a_step(): void
    {
        $cluster = ContentCluster::factory()->create();
        $cluster->articles()->attach($this->article('Solo tappa')->id, [
            'position' => 10,
            'role' => 'step',
        ]);

        $migration = $this->migration();

        try {
            $migration->down();

            $this->assertFalse(Schema::hasColumn('article_content_cluster', 'role'));
        } finally {
            if (! Schema::hasColumn('article_content_cluster', 'role')) {
                $migration->up();
            }
        }
    }

    public function test_down_blocks_schema_rollback_when_further_reading_exists(): void
    {
        $cluster = ContentCluster::factory()->create();
        $cluster->articles()->attach($this->article('Approfondimento')->id, [
            'position' => 10,
            'role' => 'further_reading',
        ]);

        $this->assertRollbackIsBlocked();
    }

    public function test_down_blocks_schema_rollback_when_an_unexpected_role_exists(): void
    {
        $cluster = ContentCluster::factory()->create();
        $article = $this->article('Ruolo inatteso');
        $cluster->articles()->attach($article->id, [
            'position' => 10,
            'role' => 'step',
        ]);
        DB::table('article_content_cluster')
            ->where('article_id', $article->id)
            ->where('content_cluster_id', $cluster->id)
            ->update(['role' => 'unexpected_role']);

        $this->assertRollbackIsBlocked();
    }

    private function assertRollbackIsBlocked(): void
    {
        try {
            $this->migration()->down();
            $this->fail('Il rollback dello schema non deve ignorare un ruolo non-step.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('ruoli diversi da step', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasColumn('article_content_cluster', 'role'));
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_11_10_170000_add_role_to_article_content_cluster_table.php');
    }

    private function article(string $title): Article
    {
        return Article::create([
            'user_id' => User::factory()->create()->id,
            'title' => $title,
            'slug' => str($title)->slug().'-'.str()->random(6),
            'body' => 'Corpo del test.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
    }
}
