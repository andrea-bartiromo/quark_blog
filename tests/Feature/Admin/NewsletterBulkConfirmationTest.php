<?php

namespace Tests\Feature\Admin;

use App\Models\Newsletter;
use App\Models\NewsletterConsentEvent;
use App\Models\User;
use App\Services\NewsletterReconfirmationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class NewsletterBulkConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVAL = ['consent_reference' => 'Registro richieste verificato', 'confirm_all' => '1'];

    public function test_only_admins_can_see_and_use_bulk_confirmation(): void
    {
        $this->subscribe('pending@example.test');
        $url = route('admin.newsletter.confirm-all-pending');
        $this->post($url, self::APPROVAL)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->get(route('admin.newsletter'))->assertOk()->assertDontSee('Conferma tutti i pendenti');
        $this->post($url, self::APPROVAL)->assertForbidden();
        $this->assertSame(1, Newsletter::pending()->count());
    }

    public function test_bulk_confirmation_applies_beyond_the_visible_page_and_is_idempotent(): void
    {
        Mail::fake();
        Bus::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $first = $this->subscribe('oldest@example.test');
        $first->forceFill(['created_at' => now()->subDay()])->save();
        foreach (range(1, 50) as $index) {
            $this->subscribe("pending-{$index}@example.test");
        }
        $confirmed = $this->subscribe('confirmed@example.test', true);
        $confirmedBefore = $confirmed->fresh()->getAttributes();
        $unsubscribed = $this->subscribe('unsubscribed@example.test');
        $unsubscribed->delete();

        $this->get(route('admin.newsletter'))
            ->assertOk()->assertSee('Conferma tutti i pendenti (51)')->assertDontSee($first->email);
        $secondPage = $this->get(route('admin.newsletter', ['page' => 2]))
            ->assertOk()->assertSee($first->email);
        $this->assertSame(2, substr_count($secondPage->getContent(), 'Conferma tutti i pendenti (51)'));

        $url = route('admin.newsletter.confirm-all-pending');
        $this->post($url, ['confirm_all' => '1'])->assertSessionHasErrors('consent_reference');
        $this->post($url.'?page=2', self::APPROVAL)
            ->assertSessionHas('success', 'Iscritti confermati: 51.');
        $this->post($url, self::APPROVAL)->assertSessionHas('success', 'Iscritti confermati: 0.');

        $this->assertTrue($first->refresh()->confirmed);
        $this->assertNull($first->token);
        $this->assertNotEmpty($first->unsubscribe_token);
        $this->assertSame($confirmedBefore, $confirmed->fresh()->getAttributes());
        $this->assertModelMissing($unsubscribed);
        $this->assertSame(0, Newsletter::pending()->count());
        $this->assertSame(51, NewsletterConsentEvent::query()->count());
        $event = $first->consentEvents()->sole();
        $this->assertSame($admin->id, $event->metadata['operator_id']);
        $this->assertSame(self::APPROVAL['consent_reference'], $event->metadata['consent_reference']);
        $this->get(route('admin.newsletter'))->assertDontSee('Conferma tutti i pendenti');
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
        Bus::assertNothingDispatched();
    }

    public function test_interleaved_confirmation_and_failure_are_reported_without_email_in_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $changed = $this->subscribe('changed@example.test');
        $failed = $this->subscribe('failed@example.test');
        $pending = $this->subscribe('pending@example.test');
        $service = app(NewsletterReconfirmationService::class);

        Log::shouldReceive('error')->once()->with('Conferma massiva newsletter non riuscita.', [
            'subscriber_id' => $failed->id,
            'operator_id' => $admin->id,
            'exception_type' => RuntimeException::class,
        ]);

        $this->mock(NewsletterReconfirmationService::class, function ($mock) use ($service, $changed, $failed) {
            $mock->shouldReceive('confirmManually')->times(3)
                ->andReturnUsing(function (Newsletter $subscriber, int $operator, string $reference) use ($service, $changed, $failed) {
                    if ($subscriber->is($failed)) {
                        throw new RuntimeException('Fallo simulato per '.$failed->email);
                    }

                    if ($subscriber->is($changed)) {
                        $service->confirmManually($subscriber, $operator, $reference);
                    }

                    return $service->confirmManually($subscriber, $operator, $reference);
                });
        });

        $this->actingAs($admin)->post(route('admin.newsletter.confirm-all-pending'), self::APPROVAL)
            ->assertSessionHas('error', 'Iscritti confermati: 1. Iscritti saltati: 1. Conferme non riuscite: 1. Puoi riprovare per gli iscritti ancora pendenti.');
        $this->assertTrue($pending->fresh()->confirmed);
        $this->assertFalse($failed->fresh()->confirmed);
        $this->assertSame(1, $changed->consentEvents()->count());
    }

    private function subscribe(string $email, bool $confirmed = false): Newsletter
    {
        return Newsletter::create([
            'email' => $email,
            'confirmed' => $confirmed,
            'token' => hash('sha256', $email),
        ]);
    }
}
