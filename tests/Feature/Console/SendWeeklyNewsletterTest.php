<?php

namespace Tests\Feature\Console;

use App\Console\Commands\SendWeeklyNewsletter;
use App\Jobs\SendNewsletterJob;
use App\Models\Article;
use App\Models\Newsletter;
use App\Models\User;
use App\Services\WeeklyNewsletterDelivery;
use App\Services\WeeklyNewsletterEdition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

class SendWeeklyNewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-10 10:00:00');
        config(['newsletter.weekly_send.enabled' => true]);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Cache::flush();
        parent::tearDown();
    }

    public function test_retrying_the_same_weekly_delivery_sends_one_email(): void
    {
        $subscriber = $this->confirmedSubscriber('subscriber@example.com');
        $this->publishedArticle();

        $deliveryKey = $this->deliveryKeyFor($subscriber);

        Mail::shouldReceive('send')->once()->andReturn(\Mockery::mock(\Illuminate\Mail\SentMessage::class));

        $this->jobFor($subscriber, $deliveryKey)->handle();
        $this->jobFor($subscriber, $deliveryKey)->handle();
    }

    public function test_uncertain_transport_failure_is_never_retried_after_cache_clear(): void
    {
        $subscriber = $this->confirmedSubscriber('retry@example.com');
        $this->publishedArticle();
        $job = $this->jobFor($subscriber);

        Mail::shouldReceive('send')->once()->andThrow(new RuntimeException('provider outcome unknown'));

        $job->handle();
        Cache::flush();
        $job->handle();

        $this->assertDatabaseHas('weekly_newsletter_deliveries', [
            'subscriber_id' => $subscriber->id,
            'status' => 'uncertain',
        ]);
    }

    public function test_mail_failure_log_never_contains_recipient_or_provider_payload(): void
    {
        $subscriber = $this->confirmedSubscriber('private-recipient@example.com');
        $this->publishedArticle();
        $providerPayload = 'Authorization: Bearer super-secret private-recipient@example.com';

        Log::shouldReceive('error')->once()->withArgs(function (string $message, array $context) use ($subscriber, $providerPayload): bool {
            $serialized = $message.' '.json_encode($context);

            return $message === 'Invio newsletter legacy fallito.'
                && $context === [
                    'subscriber_id' => $subscriber->id,
                    'error_class' => 'RuntimeException',
                ]
                && ! str_contains($serialized, $subscriber->email)
                && ! str_contains($serialized, $providerPayload)
                && ! str_contains($serialized, 'super-secret');
        });
        Mail::shouldReceive('send')->once()->andThrow(new RuntimeException($providerPayload));

        $this->jobFor($subscriber)->handle();
    }

    public function test_no_articles_releases_the_claim_without_sending(): void
    {
        $subscriber = $this->confirmedSubscriber('no-articles@example.com');
        $article = $this->publishedArticle();
        $job = $this->jobFor($subscriber);
        $article->deleteQuietly();
        Mail::shouldReceive('send')->never();

        $job->handle();

        $this->assertFalse(Cache::has('newsletter:delivery:'.$job->deliveryKey));
    }

    public function test_next_week_allows_a_new_delivery(): void
    {
        $subscriber = $this->confirmedSubscriber('weekly@example.com');
        $this->publishedArticle();

        Mail::shouldReceive('send')->twice()->andReturn(\Mockery::mock(\Illuminate\Mail\SentMessage::class));

        $this->jobFor($subscriber)->handle();
        $this->travel(7)->days();
        $this->jobFor($subscriber)->handle();
    }

    public function test_two_different_subscribers_produce_two_distinct_deliveries(): void
    {
        $first = $this->confirmedSubscriber('first@example.com');
        $second = $this->confirmedSubscriber('second@example.com');
        $this->publishedArticle();

        Mail::shouldReceive('send')->twice()->andReturn(\Mockery::mock(\Illuminate\Mail\SentMessage::class));

        $this->jobFor($first)->handle();
        $this->jobFor($second)->handle();
    }

    public function test_command_dispatches_one_job_per_confirmed_subscriber_with_a_stable_weekly_key(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);

        $confirmed = $this->confirmedSubscriber('confirmed@example.com');
        Newsletter::create([
            'email' => 'unconfirmed@example.com',
            'confirmed' => false,
            'token' => 'token-2',
            'unsubscribe_token' => 'unsub-2',
        ]);
        $this->publishedArticle();

        Bus::fake();

        $tester = $this->commandTester();
        $edition = app(WeeklyNewsletterEdition::class)->build();
        $hash = app(WeeklyNewsletterEdition::class)->fingerprint($edition);
        $exitCode = $tester->execute(['--confirm' => true, '--edition' => $hash]);

        $this->assertSame(SymfonyCommand::SUCCESS, $exitCode);

        $weekKey = now()->startOfWeek()->format('Y-m-d');

        Bus::assertDispatchedTimes(SendNewsletterJob::class, 1);
        Bus::assertDispatched(
            SendNewsletterJob::class,
            fn (SendNewsletterJob $job) => $job->subscriber->is($confirmed)
                && $job->deliveryKey === $weekKey.':'.$confirmed->id
                && $job->edition === $edition
        );
    }

    // ── Gate di sicurezza P0: nessun invio reale senza config + conferma esplicita ──

    public function test_send_with_neither_config_nor_confirm_dispatches_no_jobs(): void
    {
        // Stato di default (nessuna variabile d'ambiente impostata):
        // esattamente l'invocazione che uno scheduler reintrodotto per
        // errore userebbe — deve fallire chiuso.
        config(['newsletter.weekly_send.enabled' => false]);
        $this->confirmedSubscriber('default-state@example.com');
        $this->publishedArticle();

        Bus::fake();

        $exitCode = $this->commandTester()->execute([]);

        $this->assertSame(SymfonyCommand::FAILURE, $exitCode);
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_send_with_confirm_but_config_disabled_dispatches_no_jobs(): void
    {
        config(['newsletter.weekly_send.enabled' => false]);

        $this->confirmedSubscriber('confirm-only@example.com');
        $this->publishedArticle();

        Bus::fake();

        $exitCode = $this->commandTester()->execute(['--confirm' => true]);

        $this->assertSame(SymfonyCommand::FAILURE, $exitCode);
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_send_with_config_enabled_but_without_confirm_dispatches_no_jobs(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);

        $this->confirmedSubscriber('enabled-only@example.com');
        $this->publishedArticle();

        Bus::fake();

        $exitCode = $this->commandTester()->execute([]);

        $this->assertSame(SymfonyCommand::FAILURE, $exitCode);
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_dry_run_is_never_blocked_by_the_approval_gate(): void
    {
        // --dry-run non è mai un invio reale: deve restare disponibile per
        // valutare la bozza anche a config disabilitata e senza --confirm.
        config(['newsletter.weekly_send.enabled' => false]);

        $this->confirmedSubscriber('dry-run@example.com');
        $this->publishedArticle();

        Bus::fake();

        $exitCode = $this->commandTester()->execute(['--dry-run' => true]);

        $this->assertSame(SymfonyCommand::SUCCESS, $exitCode);
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_confirm_without_an_edition_fingerprint_dispatches_nothing(): void
    {
        $this->confirmedSubscriber('missing-edition@example.test');
        $this->publishedArticle();
        Bus::fake();

        $this->assertSame(SymfonyCommand::FAILURE, $this->commandTester()->execute(['--confirm' => true]));
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_a_changed_preview_fingerprint_dispatches_nothing(): void
    {
        $this->confirmedSubscriber('changed-edition@example.test');
        $article = $this->publishedArticle();
        $service = app(WeeklyNewsletterEdition::class);
        $hash = $service->fingerprint($service->build());
        $article->updateQuietly(['title' => 'Contenuto cambiato']);
        Bus::fake();

        $this->assertSame(SymfonyCommand::FAILURE, $this->commandTester()->execute([
            '--confirm' => true,
            '--edition' => $hash,
        ]));
        Bus::assertNotDispatched(SendNewsletterJob::class);
    }

    public function test_partial_delivery_resumes_the_original_weekly_edition_after_cache_clear(): void
    {
        $first = $this->confirmedSubscriber('first-partial@example.test');
        $second = $this->confirmedSubscriber('second-partial@example.test');
        $article = $this->publishedArticle();
        $service = app(WeeklyNewsletterEdition::class);
        $edition = $service->build();
        $approvedHash = $service->fingerprint($edition);

        Bus::fake();
        Mail::shouldReceive('send')->twice()->andReturn(\Mockery::mock(\Illuminate\Mail\SentMessage::class));

        $this->assertSame(SymfonyCommand::SUCCESS, $this->commandTester()->execute([
            '--confirm' => true,
            '--edition' => $approvedHash,
        ]));
        Bus::assertDispatchedTimes(SendNewsletterJob::class, 2);
        Bus::dispatched(SendNewsletterJob::class, fn ($job) => $job->subscriber->is($first))
            ->sole()->handle();

        $article->updateQuietly(['title' => 'Edizione alternativa della stessa settimana']);
        $changedHash = $service->fingerprint($service->build());
        $this->assertNotSame($approvedHash, $changedHash);
        Cache::flush();

        Bus::fake();
        $this->assertSame(SymfonyCommand::FAILURE, $this->commandTester()->execute([
            '--confirm' => true,
            '--edition' => $changedHash,
        ]));
        Bus::assertNotDispatched(SendNewsletterJob::class);

        $this->assertSame(SymfonyCommand::SUCCESS, $this->commandTester()->execute([
            '--confirm' => true,
            '--edition' => $approvedHash,
        ]));

        Bus::assertDispatchedTimes(SendNewsletterJob::class, 1);
        $resumed = Bus::dispatched(SendNewsletterJob::class)->sole();
        $this->assertTrue($resumed->subscriber->is($second));
        $this->assertSame($edition, $resumed->edition);
        $resumed->handle();
    }

    private function deliveryKeyFor(Newsletter $subscriber): string
    {
        return now()->startOfWeek()->format('Y-m-d').':'.$subscriber->id;
    }

    private function jobFor(Newsletter $subscriber, ?string $key = null): SendNewsletterJob
    {
        $edition = app(WeeklyNewsletterEdition::class)->build();
        app(WeeklyNewsletterDelivery::class)->freeze($edition, Newsletter::where('confirmed', true)->pluck('id')->all());

        return new SendNewsletterJob(
            $subscriber,
            $key ?? $this->deliveryKeyFor($subscriber),
            $edition,
        );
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
            'title' => 'Articolo pubblicato '.uniqid('', true),
            'slug' => 'articolo-pubblicato-'.uniqid('', true),
            'excerpt' => 'Sommario',
            'body' => '<p>Corpo.</p>',
            'category' => 'energia',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
    }

    private function commandTester(): CommandTester
    {
        $command = app(SendWeeklyNewsletter::class);
        $command->setLaravel(app());

        return new CommandTester($command);
    }
}
