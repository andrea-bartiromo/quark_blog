<?php

namespace Tests\Feature;

use App\Jobs\SendNewsletterJob;
use App\Models\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendNewsletterJobFailClosedTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_previously_queued_job_cannot_send_while_weekly_delivery_is_disabled(): void
    {
        config(['newsletter.weekly_send.enabled' => false]);
        Mail::fake();

        (new SendNewsletterJob($this->subscriber(), $this->currentDeliveryKey()))->handle();

        Mail::assertNothingSent();
    }

    public function test_a_job_from_an_older_week_cannot_send_after_delivery_is_reenabled(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        Mail::fake();

        $oldKey = now()->subWeek()->startOfWeek()->format('Y-m-d').':'.$this->subscriber()->id;

        (new SendNewsletterJob($this->subscriber(), $oldKey))->handle();

        Mail::assertNothingSent();
    }

    public function test_a_legacy_job_without_a_delivery_key_cannot_send_after_delivery_is_reenabled(): void
    {
        config(['newsletter.weekly_send.enabled' => true]);
        Mail::fake();

        (new SendNewsletterJob($this->subscriber()))->handle();

        Mail::assertNothingSent();
    }

    private function subscriber(): Newsletter
    {
        return Newsletter::create([
            'email' => 'queued-job@example.com',
            'confirmed' => true,
            'unsubscribe_token' => 'queued-job-unsubscribe-token',
        ]);
    }

    private function currentDeliveryKey(): string
    {
        return now()->startOfWeek()->format('Y-m-d').':'.$this->subscriber()->id;
    }
}
