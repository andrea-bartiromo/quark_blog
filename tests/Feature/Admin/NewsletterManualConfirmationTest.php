<?php

namespace Tests\Feature\Admin;

use App\Models\Newsletter;
use App\Models\NewsletterConsentEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterManualConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_confirm_a_pending_subscription_once_with_a_reference(): void
    {
        Mail::fake();
        $editor = User::factory()->create(['role' => 'editor']);
        $subscriber = Newsletter::create([
            'email' => 'manual-confirmation@example.test',
            'confirmed' => false,
            'token' => str_repeat('a', 64),
            'unsubscribe_token' => str_repeat('b', 32),
        ]);
        $route = route('admin.newsletter.confirm-manually', $subscriber);

        $this->actingAs($editor)->get(route('admin.newsletter'))
            ->assertOk()->assertSee('Conferma manualmente');
        $this->post($route, [])->assertSessionHasErrors('consent_reference');
        $this->assertFalse($subscriber->fresh()->confirmed);

        $this->post($route, ['consent_reference' => 'richiesta-001'])
            ->assertSessionHas('success', 'Conferma amministrativa registrata.');
        $this->post($route, ['consent_reference' => 'duplicato'])
            ->assertSessionHas('success', 'Questo indirizzo risulta già confermato.');

        $subscriber->refresh();
        $this->assertTrue($subscriber->confirmed);
        $this->assertNull($subscriber->token);
        $this->assertSame(str_repeat('b', 32), $subscriber->unsubscribe_token);
        $event = $subscriber->consentEvents()->sole();
        $this->assertSame(NewsletterConsentEvent::CONFIRMED, $event->event_type);
        $this->assertSame([
            'via' => 'manual_admin',
            'operator_id' => $editor->id,
            'consent_reference' => 'richiesta-001',
        ], $event->metadata);
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }
}
