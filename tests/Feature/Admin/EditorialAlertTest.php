<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Concept;
use App\Models\ConceptQuestion;
use App\Models\EditorialAlert;
use App\Models\Media;
use App\Models\NotFoundHit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EditorialAlertTest extends TestCase
{
    use RefreshDatabase;

    private string $mediaRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->mediaRoot = sys_get_temp_dir().'/editorial-alerts-'.str()->uuid();
        File::makeDirectory($this->mediaRoot);
        config(['media.public_root' => $this->mediaRoot]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->mediaRoot);
        parent::tearDown();
    }

    public function test_failed_approval_can_be_deferred_per_editor_until_the_evidence_changes(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $colleague = User::factory()->create(['role' => 'editor']);
        $concept = Concept::create(['name' => 'Immunologia di prova', 'status' => Concept::STATUS_ACTIVE]);
        $target = $this->article($editor, 'destinazione-programmata', [
            'status' => Article::STATUS_SCHEDULED, 'published_at' => now()->addDay(),
        ]);

        $edit = route('admin.concepts.edit', $concept);
        $this->actingAs($editor)->post(route('admin.concepts.questions.store', $concept), [
            'question' => 'Come si verifica questa sintesi?', 'status' => 'approved',
        ])->assertRedirect($edit);
        $question = ConceptQuestion::firstOrFail();
        $notification = EditorialAlert::open()->sole();
        $this->assertSame('draft', $question->status);
        $this->get($edit)->assertOk()->assertSee('editorial-alert-dialog')
            ->assertSeeText('Manca una risposta (sintesi).')->assertSeeText('Manca un articolo target.')
            ->assertDontSeeText('Correggi automaticamente');

        $this->from($edit)->post(route('admin.editorial-alerts.defer'), [
            'revision' => $notification->revision,
        ])->assertRedirect($edit);
        $this->get($edit)->assertDontSee('editorial-alert-dialog');
        $this->get(route('admin.editorial-alerts.index'))->assertSeeText($question->question);
        $this->actingAs($colleague)->get($edit)->assertSee('editorial-alert-dialog');

        $this->actingAs($editor)->put(route('admin.concepts.questions.update', [$concept, $question]), [
            'question' => $question->question, 'status' => 'approved',
            'answer_summary' => 'Sintesi sintetica per la verifica.', 'target_article_id' => $target->id,
        ])->assertRedirect($edit);
        $this->assertNotSame($notification->revision, $notification->fresh()->revision);
        $this->get($edit)->assertSee('editorial-alert-dialog')->assertSeeText($target->title);
        $this->post(route('admin.editorial-alerts.manual', $notification))
            ->assertRedirect($edit.'#question-'.$question->id.'-target_article_id');
        $this->get($edit)->assertDontSee('editorial-alert-dialog');
        $this->assertSame(1, EditorialAlert::open()->count());
        $this->assertDatabaseHas('activity_log', ['action' => 'editorial_alert', 'user_id' => $editor->id, 'subject_id' => $question->id]);
    }

    public function test_scheduled_link_save_reports_both_dates_and_manual_navigation_never_reschedules(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $this->travelTo(now()->setDate(2026, 12, 29)->setTime(8, 0));
        $target = $this->article($editor, 'target-futuro', [
            'status' => Article::STATUS_SCHEDULED,
            'published_at' => Article::scheduledAtFromEditorialInput('2026-12-30', '12:00'),
        ]);
        $payload = [
            'title' => 'Sorgente sintetica di prova', 'category' => 'energia', 'status' => Article::STATUS_SCHEDULED,
            'published_date' => '2026-12-30', 'published_time' => '10:00',
            'body' => '<p><a href="/articolo/target-futuro">Destinazione</a></p>',
        ];
        $this->actingAs($editor)->post(route('admin.articles.store'), $payload)->assertRedirect(route('admin.articles'));
        $source = Article::where('title', $payload['title'])->firstOrFail();
        $dates = [$source->getRawOriginal('published_at'), $target->getRawOriginal('published_at')];
        $alert = EditorialAlert::open()->sole();
        $this->get(route('admin.articles'))->assertSeeText('30/12/2026 10:00')->assertSeeText('30/12/2026 12:00')
            ->assertSeeText('Europe/Rome');
        $this->post(route('admin.editorial-alerts.manual', $alert))
            ->assertRedirect(route('admin.articles.edit', $source).'#body');
        $this->assertSame($dates, [$source->fresh()->getRawOriginal('published_at'), $target->fresh()->getRawOriginal('published_at')]);

        $this->put(route('admin.articles.update', $source), [...$payload, 'body' => '<p>Testo dopo la correzione manuale.</p>'])
            ->assertRedirect(route('admin.articles'));
        $this->assertNotNull($alert->fresh()->resolved_at);
        $this->assertSame($dates, [$source->fresh()->getRawOriginal('published_at'), $target->fresh()->getRawOriginal('published_at')]);
        $this->assertSame(Article::STATUS_SCHEDULED, $source->fresh()->status);
        $this->assertSame(Article::STATUS_SCHEDULED, $target->fresh()->status);
    }

    public function test_single_media_preview_applies_once_and_preserves_existing_credit_and_license(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $media = $this->cover($editor, 'scheda-singola', ['credit' => 'Archivio dimostrativo', 'license' => 'Uso interno']);
        $this->actingAs($editor)->get(route('admin.editorial-alerts.index'))->assertOk();
        $alert = EditorialAlert::open()->sole();
        $preview = $this->get(route('admin.editorial-alerts.preview', ['alert' => $alert->id]))
            ->assertOk()->assertSeeText('Valore attuale')->assertSeeText('Catalogo sintetico')->assertSeeText('cover_source');
        $selection = ['batch' => $preview->viewData('batch'), 'selected' => [$alert->id]];
        $result = route('admin.editorial-alerts.result', $selection['batch']);

        $this->post(route('admin.editorial-alerts.apply'), $selection)->assertRedirect($result);
        $this->post(route('admin.editorial-alerts.apply'), $selection)->assertRedirect($result);
        $this->get($result)->assertSeeText('Correzione verificata.');
        $this->assertSame('Catalogo sintetico', $media->fresh()->source);
        $this->assertSame('Archivio dimostrativo', $media->fresh()->credit);
        $this->assertSame('Uso interno', $media->fresh()->license);
        $this->assertSame(0, EditorialAlert::open()->count());
        $this->assertDatabaseCount('activity_log', 1);
    }

    public function test_batch_reports_current_stale_conflicting_automatic_and_manual_rows_with_slug_collision(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $current = $this->cover($editor, 'corrente');
        $stale = $this->cover($editor, 'obsoleto');
        $conflict = $this->cover($editor, 'discordante', ['credit' => 'Attribuzione diversa']);
        $target = $this->article($editor, 'destinazione-verificata');
        $availableSlug = $this->oldSlug($target, 'segnalibro-disponibile');
        $occupiedSlug = $this->oldSlug($target, 'segnalibro-conteso');
        $traffic = $this->hit('/articolo/rumore');
        $this->actingAs($editor)->get(route('admin.editorial-alerts.index'))->assertOk()
            ->assertSeeText('L’attribuzione del Media e della copertina è discordante.')
            ->assertSeeText('Rivedi e correggi in blocco');
        $this->assertDatabaseMissing('editorial_alerts', ['kind' => 'not_found', 'subject_id' => $traffic->id]);

        $this->post(route('admin.editorial-alerts.seen'), ['up_to' => now()->toDateTimeString()])->assertNoContent();
        $this->get(route('admin.articles'))->assertDontSee('editorial-alert-dialog');
        $preview = $this->get(route('admin.editorial-alerts.preview'))->assertOk()
            ->assertSeeText('Redirect HTTP 301')->assertSeeText('Attribuzione diversa');
        $entries = $preview->viewData('entries');
        $batch = $preview->viewData('batch');
        $selection = array_keys(array_filter($entries, fn (array $entry) => $entry['changes'] !== []));
        $this->assertCount(4, $selection);

        $this->article($editor, 'segnalibro-conteso');
        File::put($this->mediaRoot.'/'.$stale->disk_name, 'Il file è stato sostituito dopo l’anteprima.');
        $this->post(route('admin.editorial-alerts.apply'), ['batch' => $batch, 'selected' => $selection])
            ->assertRedirect(route('admin.editorial-alerts.result', $batch));
        $result = $this->get(route('admin.editorial-alerts.result', $batch))->assertOk()->viewData('results');
        $outcomes = array_count_values(array_column($result, 'outcome'));
        $this->assertSame(2, $outcomes['Correzione verificata.']);
        $this->assertSame(2, $outcomes['Dati cambiati. Apri una nuova anteprima per questa voce.']);
        $this->assertSame(1, $outcomes['Revisione manuale richiesta.']);
        $this->assertSame('Catalogo sintetico', $current->fresh()->source);
        $this->assertNull($stale->fresh()->source);
        $this->assertNull($conflict->fresh()->source);
        $this->assertDatabaseHas('article_slug_redirects', ['old_slug' => 'segnalibro-disponibile', 'article_id' => $target->id]);
        $this->assertDatabaseMissing('article_slug_redirects', ['old_slug' => 'segnalibro-conteso']);
        $this->assertDatabaseHas('public_link_repairs', ['hit_id' => $availableSlug->id, 'outcome' => 'verified']);
        $this->assertDatabaseHas('public_link_repairs', ['hit_id' => $occupiedSlug->id, 'outcome' => 'skipped']);
        $collisionAlert = EditorialAlert::where('kind', 'not_found')->where('subject_id', $occupiedSlug->id)->sole();
        $this->get(route('admin.editorial-alerts.preview', ['alert' => $collisionAlert->id]))
            ->assertOk()->assertSeeText('Il percorso è occupato')->assertDontSeeText('Conferma le correzioni selezionate');
        $this->assertNull($collisionAlert->fresh()->resolved_at);
    }

    public function test_a_missing_source_or_a_shared_cover_requires_manual_review(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $shared = $this->cover($editor, 'copertina-condivisa');
        $incomplete = $this->cover($editor, 'senza-fonte');
        $this->article($editor, 'secondo-articolo', ['cover_image' => $shared->disk_name]);
        Article::where('cover_image', $incomplete->disk_name)->update(['cover_source' => null]);

        $this->actingAs($editor)->get(route('admin.editorial-alerts.index'))->assertOk()
            ->assertSeeText('Lo stesso percorso è usato da più copertine.')
            ->assertSeeText('Manca un credito accompagnato da una fonte o da un URL documentato.')
            ->assertDontSeeText('Correggi automaticamente');
        $preview = $this->get(route('admin.editorial-alerts.preview'))->assertOk();
        $alerts = EditorialAlert::open()->pluck('id')->all();
        $this->from(route('admin.editorial-alerts.index'))
            ->post(route('admin.editorial-alerts.apply'), [
                'batch' => $preview->viewData('batch'), 'selected' => $alerts,
            ])->assertSessionHasErrors('selected');
        $this->assertSame(2, EditorialAlert::open()->count());
        $this->assertNull($incomplete->fresh()->credit);
        $this->assertNull($shared->fresh()->credit);
    }

    public function test_author_cannot_read_or_apply_a_guided_repair(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $this->actingAs($author)->get(route('admin.editorial-alerts.index'))->assertRedirect(route('redazione.dashboard'));
        $this->get(route('admin.editorial-alerts.preview'))->assertRedirect(route('redazione.dashboard'));
        $this->post(route('admin.editorial-alerts.apply'), ['batch' => fake()->uuid(), 'selected' => [1]])
            ->assertRedirect(route('redazione.dashboard'));
        $alert = EditorialAlert::create([
            'subject_id' => 1, 'kind' => 'media', 'revision' => fake()->uuid(),
            'fingerprint' => str_repeat('0', 64), 'finding' => [],
        ]);
        $this->post(route('admin.editorial-alerts.manual', $alert))->assertRedirect(route('redazione.dashboard'));
        $this->post(route('admin.editorial-alerts.seen'), ['revision' => fake()->uuid()])
            ->assertRedirect(route('redazione.dashboard'));
    }

    private function cover(User $owner, string $name, array $metadata = []): Media
    {
        $file = $name.'.webp';
        File::put($this->mediaRoot.'/'.$file, 'File sintetico '.$name);
        $media = Media::create([
            'user_id' => $owner->id, 'filename' => $file, 'disk_name' => $file, 'mime_type' => 'image/webp',
            'size' => 28, ...$metadata,
        ]);
        $this->article($owner, $name.'-articolo', [
            'cover_image' => $file, 'cover_credit' => 'Archivio dimostrativo', 'cover_source' => 'Catalogo sintetico',
        ]);

        return $media;
    }

    private function article(User $owner, string $slug, array $fields = []): Article
    {
        return Article::create([
            'user_id' => $owner->id, 'title' => $slug, 'slug' => $slug, 'category' => 'energia',
            'body' => '<p>Testo sintetico.</p>', 'status' => Article::STATUS_PUBLISHED, 'published_at' => now()->subDay(),
            ...$fields,
        ]);
    }

    private function oldSlug(Article $target, string $slug): NotFoundHit
    {
        ArticleRevision::create([
            'article_id' => $target->id, 'slug' => $slug, 'title' => $target->title,
            'body' => $target->body, 'category' => $target->category, 'status' => $target->status,
            'published_at' => $target->published_at, 'created_at' => now(),
        ]);

        return $this->hit('/articolo/'.$slug);
    }

    private function hit(string $path): NotFoundHit
    {
        return NotFoundHit::create([
            'path_hash' => hash('sha256', $path), 'path' => $path, 'hits' => 3,
            'first_seen_at' => now()->subDay(), 'last_seen_at' => now(),
        ]);
    }
}
