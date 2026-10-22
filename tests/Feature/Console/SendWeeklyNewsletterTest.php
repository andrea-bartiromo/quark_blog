<?php

namespace Tests\Feature\Console;

use App\Console\Commands\SendWeeklyNewsletter;
use App\Jobs\SendNewsletterJob;
use App\Models\Article;
use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        Cache::flush();
    }

    public function test_retrying_the_same_weekly_delivery_sends_one_email(): void
    {
        $subscriber = $this->confirmedSubscriber('subscriber@example.com');
        $this->publishedArticle();

        $deliveryKey = 'weekly:2026-W33:'.$subscriber->id;

        Mail::shouldReceive('send')->once()->andReturnNull();

        (new SendNewsletterJob($subscriber, $deliveryKey))->handle();
        (new SendNewsletterJob($subscriber, $deliveryKey))->handle();
    }

    public function test_mail_failure_releases_the_claim_so_a_retry_can_send(): void
    {
        $subscriber = $this->confirmedSubscriber('retry@example.com');
        $this->publishedArticle();

        $deliveryKey = 'weekly:2026-W33:'.$subscriber->id;
        $cacheKey = 'newsletter:delivery:'.$deliveryKey;

        Mail::shouldReceive('send')->once()->andThrow(new RuntimeException('provider unreachable'));

        try {
            (new SendNewsletterJob($subscriber, $deliveryKey))->handle();
            $this->fail('Expected exception was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('provider unreachable', $e->getMessage());
        }

        // Stato coerente subito dopo il fallimento: nessuna claim residua.
        $this->assertFalse(Cache::has($cacheKey));

        Mail::shouldReceive('send')->once()->andReturnNull();
        (new SendNewsletterJob($subscriber, $deliveryKey))->handle();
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

        try {
            (new SendNewsletterJob($subscriber, 'privacy-safe-failure'))->handle();
            $this->fail('Expected exception was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame($providerPayload, $exception->getMessage());
        }
    }

    public function test_no_articles_releases_the_claim_without_sending(): void
    {
        // Nessun articolo pubblicato: comportamento editoriale invariato
        // (early return), ma la claim non deve restare bloccata per
        // sempre se in seguito un articolo diventa disponibile.
        $subscriber = $this->confirmedSubscriber('no-articles@example.com');

        $deliveryKey = 'weekly:2026-W33:'.$subscriber->id;
        $cacheKey = 'newsletter:delivery:'.$deliveryKey;

        Mail::shouldReceive('send')->never();

        (new SendNewsletterJob($subscriber, $deliveryKey))->handle();

        $this->assertFalse(Cache::has($cacheKey));
    }

    public function test_next_week_allows_a_new_delivery(): void
    {
        $subscriber = $this->confirmedSubscriber('weekly@example.com');
        $this->publishedArticle();

        Mail::shouldReceive('send')->twice()->andReturnNull();

        (new SendNewsletterJob($subscriber, 'weekly:2026-W33:'.$subscriber->id))->handle();
        (new SendNewsletterJob($subscriber, 'weekly:2026-W34:'.$subscriber->id))->handle();
    }

    public function test_two_different_subscribers_produce_two_distinct_deliveries(): void
    {
        $first = $this->confirmedSubscriber('first@example.com');
        $second = $this->confirmedSubscriber('second@example.com');
        $this->publishedArticle();

        Mail::shouldReceive('send')->twice()->andReturnNull();

        (new SendNewsletterJob($first, 'weekly:2026-W33:'.$first->id))->handle();
        (new SendNewsletterJob($second, 'weekly:2026-W33:'.$second->id))->handle();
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
        $exitCode = $tester->execute(['--confirm' => true]);

        $this->assertSame(SymfonyCommand::SUCCESS, $exitCode);

        $weekKey = now()->startOfWeek()->format('Y-m-d');

        Bus::assertDispatchedTimes(SendNewsletterJob::class, 1);
        Bus::assertDispatched(
            SendNewsletterJob::class,
            fn (SendNewsletterJob $job) => $job->subscriber->is($confirmed)
                && $job->deliveryKey === $weekKey.':'.$confirmed->id
        );
    }

    // ── Gate di sicurezza P0: nessun invio reale senza config + conferma esplicita ──

    public function test_send_with_neither_config_nor_confirm_dispatches_no_jobs(): void
    {
        // Stato di default (nessuna variabile d'ambiente impostata):
        // esattamente l'invocazione che uno scheduler reintrodotto per
        // errore userebbe — deve fallire chiuso.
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
