<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\NewsSuggestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuggestionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function suggestion(string $status = 'pending', array $attributes = []): NewsSuggestion
    {
        return NewsSuggestion::create(array_merge([
            'source_title' => 'Fonte di prova '.uniqid(),
            'source_url' => 'https://example.org/'.uniqid(),
            'source_name' => 'Fonte scientifica',
            'source_excerpt' => 'Estratto della fonte.',
            'category' => 'energia',
            'fetched_at' => now(),
            'status' => $status,
        ], $attributes));
    }

    private function signInEditor(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
    }

    public function test_filters_show_only_the_requested_status_and_keep_global_counts(): void
    {
        $rows = [];
        foreach (['pending', 'approved', 'published', 'rejected'] as $status) {
            $rows[$status] = $this->suggestion($status);
        }
        $this->signInEditor();

        foreach ($rows as $status => $suggestion) {
            $this->get(route('admin.suggestions', ['status' => $status]))
                ->assertOk()
                ->assertViewHas('status', $status)
                ->assertViewHas('suggestions', fn ($page) => $page->pluck('id')->all() === [$suggestion->id])
                ->assertViewHas('counts', ['pending' => 1, 'approved' => 1, 'published' => 1, 'rejected' => 1]);
        }
    }

    public function test_default_filter_includes_all_states(): void
    {
        $this->suggestion();
        $this->suggestion('rejected');
        $this->signInEditor();

        $this->get(route('admin.suggestions'))->assertOk()
            ->assertViewHas('status', 'all')
            ->assertViewHas('suggestions', fn ($page) => $page->total() === 2);
    }

    public function test_invalid_filter_is_rejected(): void
    {
        $this->signInEditor();
        $this->getJson(route('admin.suggestions', ['status' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_pagination_preserves_the_filter(): void
    {
        for ($i = 0; $i < 21; $i++) {
            $this->suggestion('rejected');
        }
        $this->suggestion('pending');
        $this->signInEditor();

        $this->get(route('admin.suggestions', ['status' => 'rejected']))
            ->assertOk()
            ->assertViewHas('suggestions', fn ($page) => $page->total() === 21
                && str_contains($page->nextPageUrl(), 'status=rejected'));
        $this->get(route('admin.suggestions', ['status' => 'rejected', 'page' => 2]))
            ->assertOk()->assertViewHas('suggestions', fn ($page) => $page->count() === 1);
    }

    public function test_empty_filter_does_not_prompt_to_configure_api_keys(): void
    {
        $this->suggestion('pending');
        $this->signInEditor();

        $this->get(route('admin.suggestions', ['status' => 'approved']))
            ->assertOk()->assertSee('Nessun suggerimento in questo filtro')
            ->assertDontSee('ANTHROPIC_API_KEY');
    }

    public function test_approval_does_not_create_an_article(): void
    {
        $row = $this->suggestion();
        $this->signInEditor();
        $before = Article::query()->count();

        $this->post(route('admin.suggestions.approve', $row))->assertRedirect();

        $this->assertSame('approved', $row->fresh()->status);
        $this->assertSame($before, Article::query()->count());
    }

    public function test_rejected_suggestion_cannot_be_approved_by_a_stale_form(): void
    {
        $row = $this->suggestion('rejected');
        $this->signInEditor();
        $this->post(route('admin.suggestions.approve', $row))->assertConflict();
        $this->assertSame('rejected', $row->fresh()->status);
    }

    public function test_discard_keeps_the_record_until_explicit_deletion(): void
    {
        $row = $this->suggestion('approved');
        $this->signInEditor();
        $this->delete(route('admin.suggestions.destroy', $row))->assertRedirect();
        $this->assertSame('rejected', $row->fresh()->status);
    }

    public function test_only_rejected_suggestions_can_be_permanently_deleted(): void
    {
        $this->signInEditor();
        foreach (['pending', 'approved', 'published'] as $status) {
            $row = $this->suggestion($status);
            $this->delete(route('admin.suggestions.permanently-delete', $row), ['confirm_deletion' => 1])
                ->assertConflict();
            $this->assertNotNull($row->fresh());
        }
        $row = $this->suggestion('rejected');
        $this->delete(route('admin.suggestions.permanently-delete', $row), ['confirm_deletion' => 1])
            ->assertRedirect(route('admin.suggestions', ['status' => 'rejected']));
        $this->assertNull($row->fresh());
    }

    public function test_deletion_requires_confirmation(): void
    {
        $row = $this->suggestion('rejected');
        $this->signInEditor();
        $this->deleteJson(route('admin.suggestions.permanently-delete', $row))
            ->assertUnprocessable()->assertJsonValidationErrors('confirm_deletion');
        $this->assertNotNull($row->fresh());
    }

    public function test_selected_deletion_does_not_touch_unselected_rows(): void
    {
        $selected = $this->suggestion('rejected');
        $unselected = $this->suggestion('rejected');
        $approved = $this->suggestion('approved');
        $this->signInEditor();

        $this->delete(route('admin.suggestions.permanently-delete-selected'), [
            'ids' => [$selected->id], 'confirm_deletion' => 1,
        ])->assertRedirect();

        $this->assertNull($selected->fresh());
        $this->assertNotNull($unselected->fresh());
        $this->assertSame('approved', $approved->fresh()->status);
    }

    public function test_changed_selection_prevents_all_deletions(): void
    {
        $rejected = $this->suggestion('rejected');
        $approved = $this->suggestion('approved');
        $this->signInEditor();
        $this->delete(route('admin.suggestions.permanently-delete-selected'), [
            'ids' => [$rejected->id, $approved->id], 'confirm_deletion' => 1,
        ])->assertConflict();
        $this->assertNotNull($rejected->fresh());
        $this->assertNotNull($approved->fresh());
    }

    public function test_invalid_or_missing_selection_is_rejected(): void
    {
        $row = $this->suggestion('rejected');
        $this->signInEditor();
        foreach ([[], [$row->id, $row->id], ['invalid']] as $ids) {
            $this->deleteJson(route('admin.suggestions.permanently-delete-selected'), [
                'ids' => $ids, 'confirm_deletion' => 1,
            ])->assertUnprocessable();
        }
        $this->delete(route('admin.suggestions.permanently-delete-selected'), [
            'ids' => [$row->id, $row->id + 999], 'confirm_deletion' => 1,
        ])->assertConflict();
        $this->assertNotNull($row->fresh());
    }

    public function test_linked_article_is_preserved_and_linked_suggestion_cannot_be_deleted(): void
    {
        $user = User::factory()->create(['role' => 'editor']);
        $article = Article::create([
            'user_id' => $user->id,
            'title' => 'Articolo da conservare', 'slug' => 'articolo-da-conservare',
            'body' => '<p>Testo conservato.</p>', 'category' => 'energia', 'status' => 'draft',
        ]);
        $row = $this->suggestion('rejected', ['article_id' => $article->id]);
        $before = $article->fresh()->getAttributes();
        $this->actingAs($user);
        $this->delete(route('admin.suggestions.permanently-delete', $row), ['confirm_deletion' => 1])
            ->assertConflict();
        $this->assertSame($before, $article->fresh()->getAttributes());
        $this->assertNotNull($row->fresh());
    }

    public function test_guests_and_authors_cannot_delete_suggestions(): void
    {
        $row = $this->suggestion('rejected');
        $this->delete(route('admin.suggestions.permanently-delete', $row), ['confirm_deletion' => 1])
            ->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'author']));
        $this->delete(route('admin.suggestions.permanently-delete-selected'), [
            'ids' => [$row->id], 'confirm_deletion' => 1,
        ])->assertRedirect(route('redazione.dashboard'));
        $this->assertNotNull($row->fresh());
    }

    public function test_draft_creation_requires_approval_and_cannot_be_repeated(): void
    {
        $this->signInEditor();
        $payload = ['title' => 'Bozza da suggerimento', 'body' => '<p>Testo.</p>', 'excerpt' => 'Sommario.', 'category' => 'energia'];
        foreach (['pending', 'rejected', 'published'] as $status) {
            $row = $this->suggestion($status);
            $this->post(route('admin.suggestions.publish', $row), $payload)->assertConflict();
        }
        $row = $this->suggestion('approved');
        $this->post(route('admin.suggestions.publish', $row), $payload)->assertRedirect();
        $article = $row->fresh()->article;
        $this->assertSame('draft', $article->status);
        $this->assertNull($article->published_at);
        $this->post(route('admin.suggestions.publish', $row), $payload)->assertConflict();
        $this->delete(route('admin.suggestions.destroy', $row))->assertConflict();
        $this->assertSame($article->id, $row->fresh()->article_id);
    }
}
