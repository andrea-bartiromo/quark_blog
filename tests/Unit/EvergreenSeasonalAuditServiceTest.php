<?php

namespace Tests\Unit;

use App\Models\Article;
use App\Models\User;
use App\Services\EvergreenSeasonalAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Cantiere 76 (programma "100 cantieri Kairus"). Scope confermato
 * dall'utente: nessuna classificazione per tipo di contenuto (il modello
 * Article non la ha), l'intero corpus pubblicato è trattato come
 * evergreen. Questi test verificano solo il raggruppamento per anzianità
 * dalla pubblicazione — mai un verdetto di obsolescenza, mai una
 * scrittura.
 */
class EvergreenSeasonalAuditServiceTest extends TestCase
{
    use RefreshDatabase;

    private function publishArticle(string $slug, Carbon $publishedAt, array $overrides = []): Article
    {
        $author = User::factory()->create();

        return Article::create(array_merge([
            'user_id' => $author->id,
            'title' => 'Articolo '.$slug,
            'slug' => $slug,
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => 'published',
            'published_at' => $publishedAt,
        ], $overrides));
    }

    public function test_an_article_published_less_than_six_months_ago_is_not_a_candidate(): void
    {
        $now = Carbon::now();
        $this->publishArticle('recente', $now->copy()->subMonths(3));

        $result = (new EvergreenSeasonalAuditService)->audit($now);

        $this->assertSame(1, $result['analyzed']);
        $this->assertSame([], $result['candidates']);
    }

    public function test_an_article_published_exactly_six_months_ago_is_the_earliest_candidate(): void
    {
        $now = Carbon::parse('2026-12-31T21:06:51Z');
        $this->publishArticle('soglia', $now->copy()->subMonthsNoOverflow(6));

        $result = (new EvergreenSeasonalAuditService)->audit($now);

        $this->assertCount(1, $result['candidates']);
        $this->assertSame('6-12', $result['candidates'][0]['tier']);
    }

    public function test_the_12_and_24_month_boundaries_belong_to_the_older_tier(): void
    {
        // Boundary esatto: un articolo di ESATTAMENTE 12 (risp. 24) mesi
        // appartiene già alla fascia superiore, non a quella inferiore
        // (>=, non >) — nessuna delle altre fixture di questo file cade
        // esattamente su questi due confini.
        $now = Carbon::now();
        $this->publishArticle('dodici-esatti', $now->copy()->subMonths(12));
        $this->publishArticle('ventiquattro-esatti', $now->copy()->subMonths(24));

        $result = (new EvergreenSeasonalAuditService)->audit($now);

        $tiersBySlug = collect($result['candidates'])->pluck('tier', 'slug');
        $this->assertSame('12-24', $tiersBySlug['dodici-esatti']);
        $this->assertSame('24+', $tiersBySlug['ventiquattro-esatti']);
    }

    public function test_articles_are_bucketed_into_the_three_age_tiers(): void
    {
        $now = Carbon::now();
        $this->publishArticle('otto-mesi', $now->copy()->subMonths(8));
        $this->publishArticle('quindici-mesi', $now->copy()->subMonths(15));
        $this->publishArticle('trenta-mesi', $now->copy()->subMonths(30));

        $result = (new EvergreenSeasonalAuditService)->audit($now);

        $tiersBySlug = collect($result['candidates'])->pluck('tier', 'slug');
        $this->assertSame('6-12', $tiersBySlug['otto-mesi']);
        $this->assertSame('12-24', $tiersBySlug['quindici-mesi']);
        $this->assertSame('24+', $tiersBySlug['trenta-mesi']);

        $this->assertSame([
            '24+' => 1,
            '12-24' => 1,
            '6-12' => 1,
        ], $result['tier_counts']);
    }

    public function test_candidates_are_sorted_oldest_first(): void
    {
        $now = Carbon::now();
        $this->publishArticle('otto-mesi', $now->copy()->subMonths(8));
        $this->publishArticle('trenta-mesi', $now->copy()->subMonths(30));
        $this->publishArticle('dodici-mesi', $now->copy()->subMonths(12));

        $result = (new EvergreenSeasonalAuditService)->audit($now);

        $this->assertSame(
            ['trenta-mesi', 'dodici-mesi', 'otto-mesi'],
            array_column($result['candidates'], 'slug')
        );
    }

    /**
     * Finding Codex (P2, PR #643): due articoli con lo stesso
     * months_since_publication TRONCATO (stesso mese, giorni diversi)
     * devono restare ordinati per data di pubblicazione reale, non per
     * l'ordine di arrivo dalla query (imprevedibile, nessun ORDER BY
     * esplicito prima del fix).
     */
    public function test_candidates_within_the_same_month_bucket_are_tie_broken_by_the_real_publication_date(): void
    {
        $now = Carbon::now();
        // Stesso mese troncato (8), giorni diversi entro quel mese.
        $this->publishArticle('otto-mesi-e-due-giorni', $now->copy()->subMonths(8)->subDays(2));
        $this->publishArticle('otto-mesi-e-venti-giorni', $now->copy()->subMonths(8)->subDays(20));

        $result = (new EvergreenSeasonalAuditService)->audit($now);

        $this->assertSame(
            ['otto-mesi-e-venti-giorni', 'otto-mesi-e-due-giorni'],
            array_column($result['candidates'], 'slug')
        );
    }

    public function test_a_draft_article_is_never_a_candidate(): void
    {
        $now = Carbon::now();
        $author = User::factory()->create();
        Article::create([
            'user_id' => $author->id,
            'title' => 'Bozza vecchia',
            'slug' => 'bozza-vecchia',
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => 'draft',
        ]);

        $result = (new EvergreenSeasonalAuditService)->audit($now);

        $this->assertSame(0, $result['analyzed']);
        $this->assertSame([], $result['candidates']);
    }

    public function test_a_future_scheduled_article_is_never_a_candidate(): void
    {
        $now = Carbon::now();
        $this->publishArticle('programmato', $now->copy()->addMonths(2));

        $result = (new EvergreenSeasonalAuditService)->audit($now);

        $this->assertSame(0, $result['analyzed']);
        $this->assertSame([], $result['candidates']);
    }

    public function test_the_service_never_writes_anything(): void
    {
        $now = Carbon::now();
        $article = $this->publishArticle('trenta-mesi', $now->copy()->subMonths(30));
        $originalUpdatedAt = $article->updated_at;

        (new EvergreenSeasonalAuditService)->audit($now);

        $this->assertSame($originalUpdatedAt->toIso8601String(), $article->fresh()->updated_at->toIso8601String());
    }
}
