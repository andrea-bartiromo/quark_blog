<?php

namespace Tests\Feature;

use App\Jobs\SendNewsletterJob;
use App\Models\Article;
use App\Models\Newsletter;
use App\Models\User;
use App\Services\WeeklyNewsletterDelivery;
use App\Services\WeeklyNewsletterEdition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Message;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class SendNewsletterJobFailClosedTest extends TestCase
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

    public function test_a_previously_queued_job_cannot_send_while_weekly_delivery_is_disabled(): void
    {
        $job = $this->readyJob();
        config(['newsletter.weekly_send.enabled' => false]);
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
        $this->assertFalse(Cache::has('newsletter:delivery:'.$job->deliveryKey));
    }

    public function test_a_job_from_an_older_week_cannot_send_after_delivery_is_reenabled(): void
    {
        $job = $this->readyJob();
        $job->deliveryKey = now()->subWeek()->startOfWeek()->format('Y-m-d').':'.$job->subscriber->id;
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_a_legacy_job_without_a_delivery_key_cannot_send(): void
    {
        $job = $this->readyJob();
        $job->deliveryKey = null;
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_a_current_week_payload_without_frozen_content_cannot_send(): void
    {
        $job = $this->readyJob();
        $job->edition = null;
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_a_key_for_another_subscriber_is_rejected(): void
    {
        $job = $this->readyJob();
        $job->deliveryKey = now()->startOfWeek()->format('Y-m-d').':999999';
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_an_expired_edition_is_rejected_even_with_a_current_delivery_key(): void
    {
        $job = $this->readyJob();
        $job->edition['week'] = now()->subWeek()->startOfWeek()->format('Y-m-d');
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_unconfirmation_after_queueing_prevents_delivery(): void
    {
        $job = $this->readyJob();
        Newsletter::whereKey($job->subscriber->id)->update(['confirmed' => false]);
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
        $this->assertFalse(Cache::has('newsletter:delivery:'.$job->deliveryKey));
    }

    public function test_deleted_subscribers_and_missing_unsubscribe_tokens_prevent_delivery(): void
    {
        $job = $this->readyJob();
        Newsletter::whereKey($job->subscriber->id)->update(['unsubscribe_token' => null]);
        Mail::spy();
        $job->handle();
        Newsletter::whereKey($job->subscriber->id)->delete();
        $job->handle();

        Mail::shouldNotHaveReceived('send');
        $this->assertTrue($job->deleteWhenMissingModels);
    }

    public function test_an_unpublished_approved_article_aborts_the_entire_edition(): void
    {
        $job = $this->readyJob();
        Article::whereKey($job->edition['articles'][0]['id'])->update(['status' => 'draft']);
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
        $this->assertFalse(Cache::has('newsletter:delivery:'.$job->deliveryKey));
    }

    public function test_duplicate_article_ids_in_a_payload_are_rejected(): void
    {
        $job = $this->readyJob();
        $job->edition['articles'][] = $job->edition['articles'][0];
        Mail::spy();

        $job->handle();

        Mail::shouldNotHaveReceived('send');
    }

    public function test_serialized_job_sends_frozen_content_despite_later_editorial_and_ranking_changes(): void
    {
        $job = $this->readyJob();
        $originalTitle = $job->edition['articles'][0]['title'];
        $serialized = serialize($job);
        Article::whereKey($job->edition['articles'][0]['id'])->update([
            'title' => 'Titolo cambiato dopo la conferma',
            'excerpt' => 'Estratto cambiato dopo la conferma',
            'views' => 99999,
        ]);
        $this->publishedArticle('Nuovo articolo dopo la conferma');
        $html = '';

        Mail::shouldReceive('send')->once()->andReturnUsing(function ($view, $data, $callback) use (&$html, $job) {
            $message = Mockery::mock(Message::class);
            $message->shouldReceive('to')->with($job->subscriber->email)->once()->andReturnSelf();
            $message->shouldReceive('subject')->once()->andReturnSelf();
            $message->shouldReceive('html')->once()->andReturnUsing(function ($value) use (&$html) {
                $html = $value;
            });
            $callback($message);
        });

        unserialize($serialized)->handle();

        $this->assertStringContainsString($originalTitle, $html);
        $this->assertStringNotContainsString('Titolo cambiato dopo la conferma', $html);
        $this->assertStringNotContainsString('Nuovo articolo dopo la conferma', $html);
        $this->assertStringContainsString(route('newsletter.unsubscribe', ['token' => $job->subscriber->unsubscribe_token]), $html);
    }

    private function readyJob(): SendNewsletterJob
    {
        $subscriber = Newsletter::create([
            'email' => 'queued-job@example.test',
            'confirmed' => true,
            'unsubscribe_token' => 'queued-job-unsubscribe-token',
        ]);
        $this->publishedArticle('Titolo approvato');

        $edition = app(WeeklyNewsletterEdition::class)->build();
        app(WeeklyNewsletterDelivery::class)->freeze($edition, Newsletter::where('confirmed', true)->pluck('id')->all());

        return new SendNewsletterJob(
            $subscriber,
            now()->startOfWeek()->format('Y-m-d').':'.$subscriber->id,
            $edition,
        );
    }

    private function publishedArticle(string $title): Article
    {
        return Article::withoutEvents(fn () => Article::create([
            'user_id' => User::factory()->create()->id,
            'title' => $title,
            'slug' => 'articolo-'.Str::random(12),
            'body' => 'Contenuto di prova.',
            'excerpt' => 'Estratto approvato.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]));
    }
}
