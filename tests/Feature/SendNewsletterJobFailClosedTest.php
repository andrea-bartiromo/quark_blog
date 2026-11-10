<?php

namespace Tests\Feature;

use App\Jobs\SendNewsletterJob;
use App\Models\Article;
use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendNewsletterJobFailClosedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-10 10:00:00');
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Cache::flush();

        parent::tearDown();
    }

    public function test_a_previously_queued_job_cannot_send_while_weekly_delivery_is_disabled(): void
    {
        config(['newsletter.weekly_send.enabled' => false]);
        Mail::spy();

        $subscriber = $this->subscriber();
        $this->publishedArticle();

        (new SendNewsletterJob($subscriber, $this->currentDeliveryKeyFor($subscriber)))->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_a_job_from_an_older_week_cannot_send_after_delivery_is_reenabled(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        Mail::spy();

        $subscriber = $this->subscriber();
        $this->publishedArticle();
        $oldKey = now()->subWeek()->startOfWeek()->format('Y-m-d').':'.$subscriber->id;

        (new SendNewsletterJob($subscriber, $oldKey))->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_a_legacy_job_without_a_delivery_key_cannot_send_after_delivery_is_reenabled(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        Mail::spy();

        $this->publishedArticle();

        (new SendNewsletterJob($this->subscriber()))->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_an_approved_current_week_job_sends_when_the_gate_and_articles_are_present(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        Mail::spy();

        $subscriber = $this->subscriber();
        $this->publishedArticle();

        (new SendNewsletterJob($subscriber, $this->currentDeliveryKeyFor($subscriber)))->handle();

        Mail::shouldHaveReceived('send')->once();
    }

    private function subscriber(): Newsletter
    {
        return Newsletter::create([
            'email' => 'queued-job@example.com',
            'confirmed' => true,
            'unsubscribe_token' => 'queued-job-unsubscribe-token',
        ]);
    }

    private function publishedArticle(): Article
    {
        $user = User::factory()->create();

        return Article::create([
            'user_id' => $user->id,
            'title' => 'Articolo selezionabile per il test newsletter',
            'slug' => 'articolo-selezionabile-test-newsletter',
            'body' => 'Contenuto pubblicato per esercitare il gate del job.',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 4,
            'published_at' => now()->subDay(),
        ]);
    }

    private function currentDeliveryKeyFor(Newsletter $subscriber): string
    {
        return now()->startOfWeek()->format('Y-m-d').':'.$subscriber->id;
    }
}
