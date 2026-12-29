<?php

namespace Tests\Feature\PublicPages;

use App\Models\NotFoundHit;
use App\Models\User;
use App\Services\PublicPages\NotFoundHitTracker;
use App\Services\PublicPages\NotFoundTrafficPeriods;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Cantiere 24 (programma 100-cantieri Kairus). NotFoundHitTracker
 * aggrega per path i 404 reali incontrati dal traffico pubblico — mai
 * una riga per hit, e mai i 404 sintetici prodotti da un audit interno
 * (Cantiere 22/23) o dalla navigazione di un redattore autenticato.
 */
class NotFoundHitTrackerTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_a_new_hit_for_an_unknown_path(): void
    {
        $request = Request::create('/questo-path-non-esiste', 'GET');

        app(NotFoundHitTracker::class)->recordHit($request);

        $this->assertDatabaseHas('not_found_hits', [
            'path' => '/questo-path-non-esiste',
            'hits' => 1,
        ]);
    }

    public function test_a_second_hit_on_the_same_path_increments_instead_of_duplicating(): void
    {
        $tracker = app(NotFoundHitTracker::class);

        $tracker->recordHit(Request::create('/vecchio-link', 'GET'));
        $tracker->recordHit(Request::create('/vecchio-link', 'GET'));
        $tracker->recordHit(Request::create('/vecchio-link', 'GET'));

        $this->assertSame(1, NotFoundHit::query()->count());
        $this->assertDatabaseHas('not_found_hits', [
            'path' => '/vecchio-link',
            'hits' => 3,
        ]);
    }

    public function test_different_paths_are_tracked_as_separate_rows(): void
    {
        $tracker = app(NotFoundHitTracker::class);

        $tracker->recordHit(Request::create('/uno', 'GET'));
        $tracker->recordHit(Request::create('/due', 'GET'));

        $this->assertSame(2, NotFoundHit::query()->count());
    }

    public function test_records_the_referer_and_updates_it_on_a_later_hit(): void
    {
        $tracker = app(NotFoundHitTracker::class);

        $tracker->recordHit(Request::create('/link-rotto', 'GET', server: [
            'HTTP_REFERER' => 'https://esempio.it/prima-pagina',
        ]));
        $tracker->recordHit(Request::create('/link-rotto', 'GET', server: [
            'HTTP_REFERER' => 'https://esempio.it/seconda-pagina',
        ]));

        $this->assertDatabaseHas('not_found_hits', [
            'path' => '/link-rotto',
            'last_referer' => 'https://esempio.it/seconda-pagina',
        ]);
    }

    public function test_two_complete_periods_use_distinct_paths_and_total_requests(): void
    {
        $tracker = app(NotFoundHitTracker::class);
        $old = Request::create('/due-volte', 'GET');
        $new = Request::create('/altro', 'GET');

        foreach ([
            '2026-12-10 12:00' => [$new],
            '2026-12-16 12:00' => [$old, $old],
            '2026-12-18 12:00' => [$old, $new],
            '2026-12-23 12:00' => [$old, $old],
            '2026-12-24 12:00' => [$old],
            '2026-12-29 12:00' => [$new],
        ] as $date => $requests) {
            $this->travelTo(Carbon::parse($date, 'Europe/Rome'));
            foreach ($requests as $request) {
                $tracker->recordHit($request);
            }
        }

        [$current, $previous] = app(NotFoundTrafficPeriods::class)->compare();

        $this->assertSame(['2026-12-22', '2026-12-28'], [$current['start'], $current['end']]);
        $this->assertSame([1, 3], [(int) $current['metrics']->urls, (int) $current['metrics']->requests]);
        $this->assertSame(['2026-12-15', '2026-12-21'], [$previous['start'], $previous['end']]);
        $this->assertSame([2, 4], [(int) $previous['metrics']->urls, (int) $previous['metrics']->requests]);
    }

    public function test_a_client_cannot_disable_recording_with_the_internal_audit_header(): void
    {
        $request = Request::create('/slug-verificato-dallaudit', 'GET');
        $request->headers->set('X-Kairus-Internal-Audit', '1');

        app(NotFoundHitTracker::class)->recordHit($request);

        $this->assertSame(1, NotFoundHit::query()->count());
    }

    public function test_a_hit_from_an_authenticated_redazione_user_is_never_recorded(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $this->actingAs($author);

        app(NotFoundHitTracker::class)->recordHit(Request::create('/link-provato-dal-redattore', 'GET'));

        $this->assertSame(0, NotFoundHit::query()->count());
    }

    public function test_a_hit_from_an_authenticated_reader_without_redazione_access_is_recorded(): void
    {
        $reader = User::factory()->create(['role' => 'reader']);
        $this->actingAs($reader);

        app(NotFoundHitTracker::class)->recordHit(Request::create('/link-provato-da-un-lettore', 'GET'));

        $this->assertSame(1, NotFoundHit::query()->count());
    }

    /**
     * Codex (PR #572): la chiave di conflitto e' `path_hash` (sha256 del
     * path), non il path stesso — su MariaDB in produzione (collation
     * utf8mb4_unicode_ci, case-insensitive) un unique diretto su `path`
     * farebbe collidere "/Articolo/Uno" e "/articolo/uno" come lo stesso
     * path. sqlite (l'ambiente di test) confronta gia' in modo
     * case-sensitive di default, quindi questo test non riproduce il bug
     * di per se', ma blocca una regressione se la chiave tornasse a
     * essere il path grezzo.
     */
    public function test_paths_differing_only_by_case_are_tracked_as_separate_rows(): void
    {
        $tracker = app(NotFoundHitTracker::class);

        $tracker->recordHit(Request::create('/Articolo/Uno', 'GET'));
        $tracker->recordHit(Request::create('/articolo/uno', 'GET'));

        $this->assertSame(2, NotFoundHit::query()->count());
    }

    /**
     * Codex (PR #572): troncare il path a 255 byte prima di usarlo come
     * chiave di aggregazione farebbe collidere path distinti che
     * condividono lo stesso prefisso (scansioni bot, link malformati). Il
     * path_hash e' calcolato sul path COMPLETO: nessuna collisione, e la
     * colonna `path` (solo per visualizzazione) conserva il path intero.
     */
    public function test_distinct_paths_longer_than_255_characters_sharing_a_prefix_are_not_merged(): void
    {
        $prefix = str_repeat('a', 260);
        $tracker = app(NotFoundHitTracker::class);

        $tracker->recordHit(Request::create('/'.$prefix.'-primo', 'GET'));
        $tracker->recordHit(Request::create('/'.$prefix.'-secondo', 'GET'));

        $this->assertSame(2, NotFoundHit::query()->count());
        $this->assertDatabaseHas('not_found_hits', ['path' => '/'.$prefix.'-primo', 'hits' => 1]);
        $this->assertDatabaseHas('not_found_hits', ['path' => '/'.$prefix.'-secondo', 'hits' => 1]);
    }

    /**
     * Codex (PR #572): questo registro e' puramente osservativo — un suo
     * fallimento di scrittura (tabella assente, connessione persa) non
     * deve mai propagarsi e trasformare un 404 genuino in un errore.
     */
    public function test_a_write_failure_is_swallowed_and_never_thrown(): void
    {
        Schema::drop('not_found_hits');

        app(NotFoundHitTracker::class)->recordHit(Request::create('/questo-path-fallisce-la-scrittura', 'GET'));

        $this->assertTrue(true);
    }
}
