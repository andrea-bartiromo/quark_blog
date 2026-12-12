<?php

namespace Tests\Feature\Admin;

use App\Jobs\SendNewsletterJob;
use App\Models\Article;
use App\Models\Newsletter;
use App\Models\User;
use App\Services\WeeklyNewsletterEdition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

/**
 * Gate di sicurezza P0 (kairus.it): l'azione admin "Invia ora" invocava
 * newsletter:send senza alcun controllo lato server oltre a un dialog JS
 * (confirm(), mai una vera barriera — bypassabile con una richiesta POST
 * diretta). Rafforzata con la stessa config fail-closed del comando più
 * una conferma esplicita validata server-side.
 */
class NewsletterPreviewControllerTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    private function confirmedSubscriber(string $email): Newsletter
    {
        return Newsletter::create([
            'email' => $email,
            'confirmed' => true,
            'token' => hash('sha256', 'confirm-'.$email),
            'unsubscribe_token' => md5('unsubscribe-'.$email),
        ]);
    }

    private function publishedArticle(): Article
    {
        $author = User::factory()->create(['role' => 'author']);

        return Article::create([
            'user_id' => $author->id,
            'title' => 'Articolo di prova '.uniqid('', true),
            'slug' => 'articolo-di-prova-'.uniqid('', true),
            'excerpt' => 'Sommario',
            'body' => '<p>Corpo.</p>',
            'category' => 'energia',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_disabled_preview_matches_the_dry_run_edition(): void
    {
        $this->freezeTime();
        config(['newsletter.weekly_send.enabled' => false]);
        $this->confirmedSubscriber('preview-dry-run@example.test');
        $this->publishedArticle();
        $this->publishedArticle();
        $this->publishedArticle();
        Bus::fake();

        $preview = $this->actingAs($this->editor())->get(route('admin.newsletter.preview'));
        $preview->assertOk()
            ->assertSee('Invio disabilitato')
            ->assertDontSee('name="confirm_send"', false);

        $articles = $preview->viewData('articles');
        $this->assertCount(3, $articles);
        $preview->assertSeeInOrder($articles->pluck('title')->all());

        $this->assertSame(0, Artisan::call('newsletter:send', ['--dry-run' => true]));
        $output = Artisan::output();
        $this->assertMatchesRegularExpression('/Impronta edizione: [a-f0-9]{64}/', $output);
        $this->assertStringContainsString('Impronta edizione: '.$preview->viewData('editionHash'), $output);

        preg_match_all('/^\\|\\s*(\\d+)\\s*\\|\\s*([^|]+?)\\s*\\|/m', $output, $rows, PREG_SET_ORDER);
        $this->assertSame(
            $articles->map(fn ($article) => [$article->id, $article->title])->all(),
            array_map(fn ($row) => [(int) $row[1], $row[2]], $rows),
        );
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_send_now_without_confirmation_checkbox_dispatches_no_jobs(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        $this->confirmedSubscriber('no-checkbox@example.com');
        $this->publishedArticle();

        Bus::fake();

        $response = $this->actingAs($this->editor())
            ->post(route('admin.newsletter.send-now'), []);

        $response->assertSessionHasErrors('confirm_send');
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_send_now_with_config_disabled_dispatches_no_jobs_even_with_confirmation(): void
    {
        config(['newsletter.weekly_send.enabled' => false]);
        $this->confirmedSubscriber('disabled@example.com');
        $this->publishedArticle();

        Bus::fake();

        $response = $this->actingAs($this->editor())
            ->post(route('admin.newsletter.send-now'), [
                'confirm_send' => '1',
                'edition_hash' => app(WeeklyNewsletterEdition::class)->fingerprint(
                    app(WeeklyNewsletterEdition::class)->build()
                ),
            ]);

        $response->assertRedirect(route('admin.newsletter.preview'));
        $response->assertSessionHas('error');
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_send_now_with_config_enabled_and_explicit_confirmation_dispatches_jobs(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        $subscriber = $this->confirmedSubscriber('approved@example.com');
        $this->publishedArticle();

        Bus::fake();

        $response = $this->actingAs($this->editor())
            ->post(route('admin.newsletter.send-now'), [
                'confirm_send' => '1',
                'edition_hash' => app(WeeklyNewsletterEdition::class)->fingerprint(
                    app(WeeklyNewsletterEdition::class)->build()
                ),
            ]);

        $response->assertRedirect(route('admin.newsletter'));
        $response->assertSessionHas('success');
        Bus::assertDispatchedTimes(SendNewsletterJob::class, 1);
        Bus::assertDispatched(
            SendNewsletterJob::class,
            fn (SendNewsletterJob $job) => $job->subscriber->is($subscriber)
        );
    }

    public function test_a_changed_preview_returns_an_error_without_dispatching_jobs(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        $this->confirmedSubscriber('changed-preview@example.test');
        $article = $this->publishedArticle();
        $editor = $this->editor();
        $preview = $this->actingAs($editor)->get(route('admin.newsletter.preview'));
        $preview->assertOk();
        $hash = $preview->viewData('editionHash');
        $article->updateQuietly(['excerpt' => 'Nuovo estratto']);
        Bus::fake();

        $response = $this->actingAs($editor)->post(route('admin.newsletter.send-now'), [
            'confirm_send' => '1',
            'edition_hash' => $hash,
        ]);

        $response->assertRedirect(route('admin.newsletter.preview'));
        $response->assertSessionHas('error');
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_confirmation_without_a_preview_hash_is_rejected(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        Bus::fake();

        $this->actingAs($this->editor())
            ->post(route('admin.newsletter.send-now'), ['confirm_send' => '1'])
            ->assertSessionHasErrors('edition_hash');

        Bus::assertNotDispatched(SendNewsletterJob::class);
    }
}
