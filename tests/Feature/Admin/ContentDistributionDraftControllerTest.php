<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\ContentDistributionDraft;
use App\Models\User;
use App\Services\ContentDistribution\ContentDistributionDraftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 85 (programma "100 cantieri Kairus"): "Bozze newsletter/social
 * da contenuti approvati (no invio)".
 */
class ContentDistributionDraftControllerTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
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

    public function test_an_unauthenticated_visitor_is_redirected_to_login(): void
    {
        $this->get(route('admin.content-distribution-drafts.index'))->assertRedirect(route('login'));
    }

    public function test_the_index_lists_existing_drafts(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $draft = app(ContentDistributionDraftService::class)
            ->createDraft($article, 'facebook', [], $editor);

        $response = $this->actingAs($editor)->get(route('admin.content-distribution-drafts.index'));

        $response->assertOk();
        $response->assertSee($article->title);
    }

    public function test_create_finds_a_published_article_by_slug(): void
    {
        $article = $this->publishedArticle();

        $response = $this->actingAs($this->editor())
            ->get(route('admin.content-distribution-drafts.create', ['slug' => $article->slug]));

        $response->assertOk();
        $response->assertSee($article->title);
    }

    public function test_storing_creates_a_draft_with_a_utm_link_for_a_social_channel(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post(route('admin.content-distribution-drafts.store'), [
            'article_id' => $article->id,
            'channel' => 'facebook',
            'copy_text' => 'Testo di prova',
        ]);

        $draft = ContentDistributionDraft::first();
        $response->assertRedirect(route('admin.content-distribution-drafts.show', $draft));
        $this->assertNotNull($draft->utm_link);
        $this->assertSame($editor->id, $draft->created_by);
    }

    public function test_a_non_published_article_id_is_rejected_by_validation(): void
    {
        $draftArticleAuthor = User::factory()->create();
        $unpublished = Article::create([
            'user_id' => $draftArticleAuthor->id,
            'title' => 'Non pubblicato',
            'slug' => 'non-pubblicato',
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => Article::STATUS_DRAFT,
        ]);

        $response = $this->actingAs($this->editor())->post(route('admin.content-distribution-drafts.store'), [
            'article_id' => $unpublished->id,
            'channel' => 'facebook',
        ]);

        $response->assertSessionHasErrors('channel');
        $this->assertSame(0, ContentDistributionDraft::count());
    }

    public function test_show_displays_the_draft_preview(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $draft = app(ContentDistributionDraftService::class)
            ->createDraft($article, 'facebook', ['copy_text' => 'Testo unico di prova'], $editor);

        $response = $this->actingAs($editor)->get(route('admin.content-distribution-drafts.show', $draft));

        $response->assertOk();
        $response->assertSee('Testo unico di prova');
    }

    public function test_updating_content_does_not_change_the_status(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $draft = app(ContentDistributionDraftService::class)
            ->createDraft($article, 'facebook', [], $editor);

        $response = $this->actingAs($editor)->put(route('admin.content-distribution-drafts.update', $draft), [
            'copy_text' => 'Testo modificato',
        ]);

        $response->assertRedirect(route('admin.content-distribution-drafts.show', $draft));
        $fresh = $draft->fresh();
        $this->assertSame('Testo modificato', $fresh->copy_text);
        $this->assertSame(ContentDistributionDraft::STATUS_DRAFT, $fresh->status);
    }

    public function test_transitioning_forward_sets_the_reviewer(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $draft = app(ContentDistributionDraftService::class)
            ->createDraft($article, 'facebook', [], $editor);
        $reviewer = $this->editor();

        $response = $this->actingAs($reviewer)->patch(route('admin.content-distribution-drafts.transition', $draft), [
            'status' => ContentDistributionDraft::STATUS_REVIEWED,
        ]);

        $response->assertRedirect(route('admin.content-distribution-drafts.show', $draft));
        $fresh = $draft->fresh();
        $this->assertSame(ContentDistributionDraft::STATUS_REVIEWED, $fresh->status);
        $this->assertSame($reviewer->id, $fresh->reviewed_by);
    }

    public function test_skipping_a_status_via_the_controller_is_rejected(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $draft = app(ContentDistributionDraftService::class)
            ->createDraft($article, 'facebook', [], $editor);

        $response = $this->actingAs($editor)->patch(route('admin.content-distribution-drafts.transition', $draft), [
            'status' => ContentDistributionDraft::STATUS_APPROVED,
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertSame(ContentDistributionDraft::STATUS_DRAFT, $draft->fresh()->status);
    }

    public function test_a_draft_still_in_draft_status_can_be_deleted(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $draft = app(ContentDistributionDraftService::class)
            ->createDraft($article, 'facebook', [], $editor);

        $response = $this->actingAs($editor)->delete(route('admin.content-distribution-drafts.destroy', $draft));

        $response->assertRedirect(route('admin.content-distribution-drafts.index'));
        $this->assertSame(0, ContentDistributionDraft::count());
    }

    public function test_a_reviewed_draft_cannot_be_deleted(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $service = app(ContentDistributionDraftService::class);
        $draft = $service->createDraft($article, 'facebook', [], $editor);
        $service->transition($draft, ContentDistributionDraft::STATUS_REVIEWED, $editor);

        $response = $this->actingAs($editor)->delete(route('admin.content-distribution-drafts.destroy', $draft));

        $response->assertRedirect(route('admin.content-distribution-drafts.show', $draft));
        $this->assertSame(1, ContentDistributionDraft::count());
    }

    public function test_the_preview_falls_back_to_the_article_cover_alt_when_the_draft_has_no_custom_cover(): void
    {
        $author = User::factory()->create();
        $article = Article::create([
            'user_id' => $author->id,
            'title' => 'Articolo con copertina',
            'slug' => 'articolo-con-copertina',
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'cover_image' => 'copertina-articolo.jpg',
            'cover_alt' => 'Descrizione copertina articolo',
        ]);
        $editor = $this->editor();
        $draft = app(ContentDistributionDraftService::class)
            ->createDraft($article, 'facebook', [], $editor);

        $response = $this->actingAs($editor)->get(route('admin.content-distribution-drafts.show', $draft));

        $response->assertOk();
        $response->assertSee('alt="Descrizione copertina articolo"', false);
    }

    public function test_an_invalid_utm_campaign_shows_a_validation_error_on_the_create_form(): void
    {
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $createUrl = route('admin.content-distribution-drafts.create', ['slug' => $article->slug]);

        $this->actingAs($editor)->from($createUrl)->post(route('admin.content-distribution-drafts.store'), [
            'article_id' => $article->id,
            'channel' => 'facebook',
            'campaign' => 'Lancio 2026 !',
        ])->assertRedirect($createUrl);

        // La stessa sessione di test porta con sé gli errori flashati:
        // questa GET è la "prossima richiesta" a cui Laravel li rende
        // disponibili tramite ShareErrorsFromSession — esattamente il
        // percorso reale di un editor che vede il redirect nel browser.
        $followUp = $this->get($createUrl);
        $followUp->assertSee('Nome campagna non valido', false);
        $this->assertSame(0, ContentDistributionDraft::count());
    }
}
