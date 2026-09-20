<?php

namespace Tests\Unit;

use App\Models\Article;
use App\Models\ContentDistributionDraft;
use App\Models\ContentDistributionDraftActivityLog;
use App\Models\User;
use App\Services\ContentDistribution\ContentDistributionDraftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Cantiere 85 (programma "100 cantieri Kairus"): "Bozze newsletter/social
 * da contenuti approvati (no invio)".
 */
class ContentDistributionDraftServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): ContentDistributionDraftService
    {
        return app(ContentDistributionDraftService::class);
    }

    private function publishedArticle(string $slug = 'articolo-di-prova'): Article
    {
        $author = User::factory()->create();

        return Article::create([
            'user_id' => $author->id,
            'title' => 'Articolo di prova',
            'slug' => $slug,
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
    }

    private function draftArticle(string $slug = 'articolo-bozza'): Article
    {
        $author = User::factory()->create();

        return Article::create([
            'user_id' => $author->id,
            'title' => 'Articolo ancora in bozza',
            'slug' => $slug,
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => Article::STATUS_DRAFT,
        ]);
    }

    public function test_creating_a_draft_for_a_social_channel_generates_a_utm_link(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);

        $draft = $this->service()->createDraft($article, 'facebook', ['copy_text' => 'Testo di prova'], $author);

        $this->assertNotNull($draft->utm_link);
        $this->assertStringContainsString('utm_source=facebook', $draft->utm_link);
        $this->assertSame(ContentDistributionDraft::STATUS_DRAFT, $draft->status);
        $this->assertSame($author->id, $draft->created_by);
    }

    public function test_creating_a_draft_for_the_newsletter_channel_never_generates_a_utm_link(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);

        $draft = $this->service()->createDraft($article, ContentDistributionDraft::CHANNEL_NEWSLETTER, [], $author);

        $this->assertNull($draft->utm_link);
    }

    public function test_creating_a_draft_records_an_activity_log_entry(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);

        $draft = $this->service()->createDraft($article, 'facebook', [], $author);

        $this->assertSame(1, ContentDistributionDraftActivityLog::where('draft_id', $draft->id)->count());
        $log = ContentDistributionDraftActivityLog::where('draft_id', $draft->id)->first();
        $this->assertSame(ContentDistributionDraftActivityLog::ACTION_CREATED, $log->action);
        $this->assertSame(ContentDistributionDraft::STATUS_DRAFT, $log->to_status);
        $this->assertSame($author->id, $log->actor_id);
    }

    public function test_a_non_published_article_cannot_receive_a_draft(): void
    {
        $article = $this->draftArticle();
        $author = User::factory()->create(['role' => 'editor']);

        $this->expectException(InvalidArgumentException::class);

        $this->service()->createDraft($article, 'facebook', [], $author);
    }

    public function test_an_unsupported_channel_is_rejected(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);

        $this->expectException(InvalidArgumentException::class);

        $this->service()->createDraft($article, 'instagram', [], $author);
    }

    public function test_transitioning_forward_one_step_at_a_time_is_allowed(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);
        $reviewer = User::factory()->create(['role' => 'editor']);
        $draft = $this->service()->createDraft($article, 'facebook', [], $author);

        $draft = $this->service()->transition($draft, ContentDistributionDraft::STATUS_REVIEWED, $reviewer);

        $this->assertSame(ContentDistributionDraft::STATUS_REVIEWED, $draft->status);
        $this->assertSame($reviewer->id, $draft->reviewed_by);
    }

    public function test_skipping_a_status_is_rejected(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);
        $draft = $this->service()->createDraft($article, 'facebook', [], $author);

        $this->expectException(InvalidArgumentException::class);

        $this->service()->transition($draft, ContentDistributionDraft::STATUS_APPROVED, $author);
    }

    public function test_transitioning_backward_is_rejected(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);
        $draft = $this->service()->createDraft($article, 'facebook', [], $author);
        $draft = $this->service()->transition($draft, ContentDistributionDraft::STATUS_REVIEWED, $author);

        $this->expectException(InvalidArgumentException::class);

        $this->service()->transition($draft, ContentDistributionDraft::STATUS_DRAFT, $author);
    }

    public function test_transitioning_to_the_current_status_is_idempotent_and_does_not_duplicate_the_log(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);
        $draft = $this->service()->createDraft($article, 'facebook', [], $author);

        $this->service()->transition($draft, ContentDistributionDraft::STATUS_DRAFT, $author);

        $this->assertSame(1, ContentDistributionDraftActivityLog::where('draft_id', $draft->id)->count());
    }

    public function test_updating_content_does_not_change_status_or_write_an_activity_log(): void
    {
        $article = $this->publishedArticle();
        $author = User::factory()->create(['role' => 'editor']);
        $draft = $this->service()->createDraft($article, 'facebook', [], $author);

        $this->service()->updateContent($draft, ['copy_text' => 'Testo aggiornato']);

        $fresh = $draft->fresh();
        $this->assertSame('Testo aggiornato', $fresh->copy_text);
        $this->assertSame(ContentDistributionDraft::STATUS_DRAFT, $fresh->status);
        $this->assertSame(1, ContentDistributionDraftActivityLog::where('draft_id', $draft->id)->count());
    }
}
