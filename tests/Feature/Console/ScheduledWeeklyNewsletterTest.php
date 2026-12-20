<?php

namespace Tests\Feature\Console;

use App\Jobs\SendNewsletterJob;
use App\Models\Article;
use App\Models\Newsletter;
use App\Models\User;
use App\Services\WeeklyNewsletterDelivery;
use App\Services\WeeklyNewsletterEdition;
use App\Services\WeeklyNewsletterSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class ScheduledWeeklyNewsletterTest extends TestCase
{
    use RefreshDatabase;

    private const PILOT = 'newsletter:deliver-approved-pilot';

    private const WEEK = '2026-12-07';

    private const LOCAL_TIME = '2026-12-13T23:45';

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now('UTC')->setDate(2026, 12, 12)->setTime(12, 0));
        config([
            'newsletter.weekly_send.enabled' => true,
            'newsletter.weekly_schedule.enabled' => true,
            'newsletter.weekly_schedule.test_recipients' => ['pilot@example.test'],
        ]);

        $this->editor = User::factory()->create(['role' => 'editor']);
        Article::create([
            'user_id' => User::factory()->create(['role' => 'author'])->id,
            'title' => 'Articolo di prova',
            'slug' => 'articolo-di-prova',
            'excerpt' => 'Anteprima originale',
            'body' => '<p>Corpo.</p>',
            'category' => 'energia',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $this->subscribe('pilot@example.test');
    }

    public function test_automatic_pilot_reserves_and_delivers_once_at_nine_in_rome(): void
    {
        config([
            'newsletter.weekly_send.enabled' => false,
            'newsletter.weekly_schedule.automatic_pilot_enabled' => true,
        ]);
        $this->subscribe('reader@example.test');

        $this->travelTo(now('UTC')->setDate(2026, 12, 17)->setTime(7, 59));
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseCount('weekly_newsletter_editions', 0);

        Mail::shouldReceive('send')->once()->andReturnUsing(function ($view, $data, $render) {
            $email = new Email;
            $render(new Message($email));
            $this->assertSame(['pilot@example.test'], array_map(fn ($to) => $to->getAddress(), $email->getTo()));

            return true;
        });

        $this->travelTo(now('UTC')->setTime(8, 0));
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseHas('weekly_newsletter_editions', [
            'week' => '2026-12-14',
            'scheduled_at' => '2026-12-17 08:00:00',
            'approved_by' => null,
            'approved_automatically' => true,
            'fingerprint' => $this->fingerprint(),
        ]);
        $this->assertDatabaseCount('weekly_newsletter_deliveries', 1);
        $this->assertDatabaseHas('weekly_newsletter_deliveries', ['status' => 'accepted']);
    }

    public function test_automatic_send_uses_only_confirmed_eligible_recipients_at_the_rome_slot(): void
    {
        config([
            'newsletter.weekly_send.enabled' => false,
            'newsletter.weekly_schedule.automatic_send_enabled' => true,
            'newsletter.weekly_schedule.automatic_pilot_enabled' => true,
            'newsletter.weekly_schedule.test_recipients' => [],
        ]);
        $this->subscribe('reader@example.test');
        $this->subscribe('pending@example.test')->update(['confirmed' => false]);
        $this->subscribe('no-unsubscribe@example.test')->update(['unsubscribe_token' => null]);

        $this->travelTo(now('UTC')->setDate(2026, 12, 17)->setTime(7, 59));
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseCount('weekly_newsletter_editions', 0);

        $addresses = [];
        Mail::shouldReceive('send')->twice()->andReturnUsing(function ($view, $data, $render) use (&$addresses) {
            $email = new Email;
            $render(new Message($email));
            $addresses[] = $email->getTo()[0]->getAddress();

            return true;
        });

        $this->travelTo(now('UTC')->setTime(8, 0));
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->artisan(self::PILOT)->assertSuccessful();

        $this->assertEqualsCanonicalizing(['pilot@example.test', 'reader@example.test'], $addresses);
        $this->assertDatabaseCount('weekly_newsletter_deliveries', 2);
        $this->assertSame(2, DB::table('weekly_newsletter_deliveries')->where('status', 'accepted')->count());
        $this->assertDatabaseHas('weekly_newsletter_editions', [
            'week' => '2026-12-14',
            'scheduled_at' => '2026-12-17 08:00:00',
            'test_recipients' => null,
        ]);
    }

    public function test_automatic_send_drops_withdrawn_consent_and_blocks_with_flag_off(): void
    {
        config(['newsletter.weekly_schedule.automatic_send_enabled' => true]);
        $reader = $this->subscribe('reader@example.test');
        $single = $this->subscribe('manual-after-reservation@example.test');
        $single->update(['confirmed' => false]);
        $bulk = $this->subscribe('bulk-after-reservation@example.test');
        $bulk->update(['confirmed' => false]);
        $this->travelTo(now('UTC')->setDate(2026, 12, 17)->setTime(8, 0));
        app(WeeklyNewsletterSchedule::class)->reserveAutomaticEdition();

        $this->actingAs($this->editor)->post(route('admin.newsletter.confirm-manually', $single), [
            'consent_reference' => 'Consenso di prova per la conferma singola',
        ])->assertSessionHas('success', 'Conferma amministrativa registrata.');
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.newsletter.confirm-all-pending'), [
                'consent_reference' => 'Consenso di prova per la conferma massiva',
                'confirm_all' => '1',
            ])->assertSessionHas('success', 'Iscritti confermati: 1.');
        $reader->update(['confirmed' => false]);
        $this->assertTrue($single->fresh()->confirmed);
        $this->assertTrue($bulk->fresh()->confirmed);
        $this->subscribe('late@example.test');
        config(['newsletter.weekly_schedule.automatic_send_enabled' => false]);

        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseHas('weekly_newsletter_editions', ['week' => '2026-12-14', 'claimed_at' => null]);

        Mail::shouldReceive('send')->once()->andReturnUsing(function ($view, $data, $render) {
            $email = new Email;
            $render(new Message($email));
            $this->assertSame('pilot@example.test', $email->getTo()[0]->getAddress());

            return true;
        });

        config(['newsletter.weekly_schedule.automatic_send_enabled' => true]);
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseCount('weekly_newsletter_deliveries', 2);
        $this->assertDatabaseHas('weekly_newsletter_deliveries', ['subscriber_id' => $reader->id, 'status' => 'pending']);
    }

    public function test_automatic_pilot_requires_an_explicit_flag_and_exactly_one_eligible_recipient(): void
    {
        Mail::shouldReceive('send')->never();
        $this->travelTo(now('UTC')->setDate(2026, 12, 17)->setTime(8, 0));
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseCount('weekly_newsletter_editions', 0);

        $this->subscribe('reader@example.test');
        config([
            'newsletter.weekly_schedule.automatic_pilot_enabled' => true,
            'newsletter.weekly_schedule.test_recipients' => ['pilot@example.test', 'reader@example.test'],
        ]);
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseCount('weekly_newsletter_editions', 0);

        config(['newsletter.weekly_schedule.test_recipients' => ['absent@example.test']]);
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseCount('weekly_newsletter_editions', 0);
    }

    public function test_disabling_the_automatic_pilot_blocks_an_already_reserved_delivery(): void
    {
        Mail::shouldReceive('send')->never();
        config(['newsletter.weekly_schedule.automatic_pilot_enabled' => true]);
        $this->travelTo(now('UTC')->setDate(2026, 12, 17)->setTime(8, 0));

        app(WeeklyNewsletterSchedule::class)->reserveAutomaticEdition();
        $this->assertDatabaseHas('weekly_newsletter_editions', ['approved_automatically' => true]);
        config(['newsletter.weekly_schedule.automatic_pilot_enabled' => false]);

        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseHas('weekly_newsletter_editions', ['claimed_at' => null]);
        $this->assertDatabaseHas('weekly_newsletter_deliveries', ['status' => 'pending']);
    }

    public function test_unapproved_or_changed_edition_does_not_send(): void
    {
        Mail::shouldReceive('send')->never();
        $this->actingAs($this->editor)->post(route('admin.newsletter.schedule'), [
            'edition_hash' => $this->fingerprint(),
            'scheduled_at' => self::LOCAL_TIME,
        ])->assertSessionHasErrors('confirm_schedule');

        $this->approve(str_repeat('a', 64))->assertSessionHasErrors('schedule');
        $this->advancePastDue();
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseCount('weekly_newsletter_editions', 0);
    }

    public function test_pilot_never_starts_early_or_dispatches_to_real_subscribers(): void
    {
        $this->subscribe('reader@example.test');
        $fingerprint = $this->fingerprint();
        $this->approve($fingerprint)->assertSessionHas('success');
        $this->assertDatabaseHas('weekly_newsletter_editions', [
            'week' => self::WEEK,
            'fingerprint' => $fingerprint,
            'approved_by' => $this->editor->id,
            'scheduled_at' => '2026-12-13 22:45:00',
        ]);
        $this->assertDatabaseCount('weekly_newsletter_deliveries', 1);

        $this->artisan(self::PILOT)->assertSuccessful();
        $this->artisan('newsletter:send', ['--confirm' => true, '--edition' => $fingerprint])->assertFailed();
        $this->assertDatabaseHas('weekly_newsletter_editions', ['week' => self::WEEK, 'claimed_at' => null]);

        // A changed article still uses the approved presentation fields.
        Article::query()->update(['excerpt' => 'Contenuto modificato']);
        Mail::shouldReceive('send')->once()->andReturnUsing(function ($view, $data, $render) {
            $email = new Email;
            $render(new Message($email));
            $this->assertSame('pilot@example.test', $email->getTo()[0]->getAddress());
            $this->assertStringContainsString('Anteprima originale', $email->getHtmlBody());

            return true;
        });

        $this->advancePastDue();
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseHas('weekly_newsletter_deliveries', ['status' => 'accepted']);
    }

    public function test_cancellation_prevents_pickup_even_after_due_time(): void
    {
        Mail::shouldReceive('send')->never();
        $this->approve()->assertSessionHas('success');
        $this->advancePastDue();

        $this->actingAs($this->editor)
            ->delete(route('admin.newsletter.schedule.cancel', self::WEEK))
            ->assertSessionHas('success');

        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseHas('weekly_newsletter_editions', ['week' => self::WEEK, 'claimed_at' => null]);
    }

    public function test_cancelled_reservation_restores_manual_send_with_a_fresh_snapshot_and_audience(): void
    {
        Bus::fake([SendNewsletterJob::class]);
        $reader = $this->subscribe('reader@example.test');
        $scheduledHash = $this->fingerprint();
        $this->approve($scheduledHash)->assertSessionHas('success');
        $this->actingAs($this->editor)
            ->delete(route('admin.newsletter.schedule.cancel', self::WEEK))
            ->assertSessionHas('success');

        Article::query()->update(['excerpt' => 'Anteprima aggiornata']);
        $this->get(route('admin.newsletter.preview'))->assertOk()
            ->assertSee('Invia ora')->assertDontSee('Approva e programma');
        $this->artisan('newsletter:send', ['--confirm' => true, '--edition' => $scheduledHash])->assertFailed();
        $this->artisan('newsletter:send', ['--confirm' => true, '--edition' => $this->fingerprint()])->assertSuccessful();

        Bus::assertDispatchedTimes(SendNewsletterJob::class, 2);
        Bus::assertDispatched(SendNewsletterJob::class, fn ($job) => ! $job->scheduled && $job->subscriber->is($reader));
        $row = DB::table('weekly_newsletter_editions')->where('week', self::WEEK)->first();
        $archived = json_decode($row->cancelled_schedule, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($scheduledHash, $archived['fingerprint']);
        $this->assertNotNull($archived['cancelled_at']);
        $this->assertNull($row->scheduled_at);
    }

    public function test_preview_explains_pilot_deliveries_blocked_by_recipient_or_article_changes(): void
    {
        Mail::shouldReceive('send')->never();
        $this->approve()->assertSessionHas('success');
        Newsletter::where('email', 'pilot@example.test')->update(['confirmed' => false]);
        $this->advancePastDue();
        $this->artisan(self::PILOT)->assertSuccessful();

        $this->get(route('admin.newsletter.preview'))->assertOk()
            ->assertSee('Consegne bloccate: 1 (destinatario non più idoneo o autorizzato).');

        Newsletter::where('email', 'pilot@example.test')->update(['confirmed' => true]);
        Article::query()->update(['published_at' => now()->addDay()]);
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->get(route('admin.newsletter.preview'))->assertOk()
            ->assertSee('Consegne bloccate: 1 (almeno un articolo approvato non è più pubblico).');
        $this->assertDatabaseHas('weekly_newsletter_deliveries', ['status' => 'pending']);
    }

    public function test_flag_or_empty_allowlist_blocks_approval_and_delivery(): void
    {
        Mail::shouldReceive('send')->never();
        config(['newsletter.weekly_schedule.enabled' => false]);
        $this->approve()->assertSessionHasErrors('schedule');
        config(['newsletter.weekly_schedule.enabled' => true, 'newsletter.weekly_schedule.test_recipients' => []]);
        $this->approve()->assertSessionHasErrors('schedule');
        config(['newsletter.weekly_schedule.test_recipients' => ['pilot@example.test']]);
        $this->approve()->assertSessionHas('success');

        $this->advancePastDue();
        config(['newsletter.weekly_schedule.enabled' => false]);
        $this->artisan(self::PILOT)->assertSuccessful();
        config(['newsletter.weekly_schedule.enabled' => true, 'newsletter.weekly_schedule.test_recipients' => []]);
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseHas('weekly_newsletter_editions', ['week' => self::WEEK, 'claimed_at' => null]);
    }

    public function test_partial_delivery_resumes_after_cache_flush_but_uncertain_outcomes_are_never_retried(): void
    {
        $first = Newsletter::where('email', 'pilot@example.test')->firstOrFail();
        $uncertain = $this->subscribe('uncertain@example.test');
        $remaining = $this->subscribe('remaining@example.test');
        $revoked = $this->subscribe('revoked@example.test');
        config(['newsletter.weekly_schedule.test_recipients' => [
            $first->email, $uncertain->email, $remaining->email, $revoked->email,
        ]]);
        $this->approve()->assertSessionHas('success');

        // Simulate interruption after acceptance and one uncertain transport outcome.
        $this->advancePastDue();
        $edition = app(WeeklyNewsletterDelivery::class)->edition(self::WEEK);
        app(WeeklyNewsletterSchedule::class)->claim(self::WEEK);
        $mail = Mail::shouldReceive('send');
        $mail->once()->ordered()->andReturn(true);
        Mail::shouldReceive('send')->once()->ordered()->andThrow(new RuntimeException('Transport unavailable'));
        SendNewsletterJob::dispatchSync($first, self::WEEK.':'.$first->id, $edition, true);
        SendNewsletterJob::dispatchSync($uncertain, self::WEEK.':'.$uncertain->id, $edition, true);

        $revoked->update(['confirmed' => false]);
        Cache::flush();
        Mail::shouldReceive('send')->once()->ordered()->andReturnUsing(function ($view, $data, $render) use ($remaining) {
            $email = new Email;
            $render(new Message($email));
            $this->assertSame($remaining->email, $email->getTo()[0]->getAddress());

            return true;
        });

        $this->artisan(self::PILOT)->assertSuccessful();
        $this->artisan(self::PILOT)->assertSuccessful();
        $this->assertDatabaseHas('weekly_newsletter_deliveries', ['subscriber_id' => $first->id, 'status' => 'accepted']);
        $this->assertDatabaseHas('weekly_newsletter_deliveries', ['subscriber_id' => $uncertain->id, 'status' => 'uncertain']);
        $this->assertDatabaseHas('weekly_newsletter_deliveries', ['subscriber_id' => $remaining->id, 'status' => 'accepted']);
        $this->actingAs($this->editor)
            ->delete(route('admin.newsletter.schedule.cancel', self::WEEK))->assertSessionHas('error');
    }

    private function fingerprint(): string
    {
        $editions = app(WeeklyNewsletterEdition::class);

        return $editions->fingerprint($editions->build());
    }

    private function approve(?string $fingerprint = null)
    {
        return $this->actingAs($this->editor)->post(route('admin.newsletter.schedule'), [
            'confirm_schedule' => '1',
            'edition_hash' => $fingerprint ?? $this->fingerprint(),
            'scheduled_at' => self::LOCAL_TIME,
        ]);
    }

    private function advancePastDue(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 14)->setTime(0, 5));
    }

    private function subscribe(string $email): Newsletter
    {
        return Newsletter::create([
            'email' => $email,
            'confirmed' => true,
            'token' => hash('sha256', $email),
            'unsubscribe_token' => md5($email),
        ]);
    }
}
