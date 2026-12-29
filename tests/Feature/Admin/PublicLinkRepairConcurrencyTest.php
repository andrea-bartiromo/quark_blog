<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ArticleSlugRedirect;
use App\Models\NotFoundHit;
use App\Models\PublicLinkRepair;
use App\Models\User;
use App\Services\PublicPages\NotFoundEvidence;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicLinkRepairConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function beforeRefreshingDatabase(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Richiede il rilevamento dei dati concorrenti in InnoDB.');
        }
    }

    public function test_redirect_is_skipped_when_another_article_claims_the_slug_after_inspection(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create(['role' => 'editor']);
        $article = [
            'user_id' => $editor->id, 'category' => 'fisica', 'body' => '<p>Corpo di prova</p>',
            'status' => Article::STATUS_PUBLISHED, 'published_at' => now()->subDay(),
        ];
        $target = Article::create($article + ['title' => 'Destinazione storica', 'slug' => 'destinazione-storica']);
        $rival = Article::create($article + ['title' => 'Articolo rinominato', 'slug' => 'articolo-rinominato']);
        $oldSlug = 'slug-conteso';
        $oldPath = route('articolo', $oldSlug, false);
        ArticleRevision::create([
            'article_id' => $target->id, 'slug' => $oldSlug, 'title' => $target->title,
            'body' => $target->body, 'category' => $target->category, 'status' => $target->status,
            'published_at' => $target->published_at, 'created_at' => now(),
        ]);
        $hit = NotFoundHit::create([
            'path_hash' => hash('sha256', $oldPath), 'path' => $oldPath, 'hits' => 3,
            'first_seen_at' => now()->subDay(), 'last_seen_at' => now(),
        ]);

        DB::statement('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $connection = DB::getDefaultConnection();
        config(['database.connections.slug_competitor' => config("database.connections.{$connection}")]);

        $preview = $this->actingAs($editor)->get(route('admin.public-health.link-repair.preview', ['hit' => $hit->id]))
            ->assertOk()->assertSee('Azioni applicabili · 1');
        $batch = $preview->viewData('batch');

        // Esegue la rinomina su un'altra connessione dopo che l'ispezione ha letto i 404.
        $evidence = app(NotFoundEvidence::class);
        $this->partialMock(NotFoundEvidence::class, function ($mock) use ($evidence, $hit, $rival, $oldSlug) {
            $renamed = false;
            $mock->shouldReceive('inspect')->atLeast()->once()->andReturnUsing(function ($finding, $sources) use ($evidence, $hit, $rival, $oldSlug, &$renamed) {
                $this->assertSame($hit->id, $finding->id);
                $row = $evidence->inspect($finding, $sources);
                if (! $renamed) {
                    $this->assertSame(404, $row['http_status']);

                    DB::usingConnection('slug_competitor', function () use ($rival, $oldSlug) {
                        $this->assertTrue(Article::findOrFail($rival->id)->update(['slug' => $oldSlug]));
                    });
                    $renamed = true;
                }

                return $row;
            });
            $mock->shouldReceive('articleSlug')->andReturnUsing($evidence->articleSlug(...));
            $mock->shouldReceive('probe')->andReturnUsing($evidence->probe(...));
            $mock->shouldReceive('localPath')->andReturnUsing($evidence->localPath(...));
        });

        try {
            $this->post(route('admin.public-health.link-repair.apply'), ['batch' => $batch])
                ->assertRedirect(route('admin.public-health.link-repair.history', ['batch' => $batch]));

            $repair = PublicLinkRepair::where('batch', $batch)->sole();
            $this->assertSame('skipped', $repair->outcome);
            $this->assertStringContainsString('dopo l’anteprima', $repair->details['result']);
            $this->assertDatabaseMissing('article_slug_redirects', ['old_slug' => $oldSlug]);
            $this->assertSame($oldSlug, $rival->fresh()->slug);
            $this->assertSame($target->published_at->toDateTimeString(), $target->fresh()->published_at->toDateTimeString());
            $this->get($oldPath)->assertOk()->assertSee($rival->title);
            $this->assertSame($rival->id, (int) ArticleSlugRedirect::where('old_slug', $rival->slug)->value('article_id'));
        } finally {
            DB::purge('slug_competitor');
        }
    }
}
