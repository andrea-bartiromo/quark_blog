<?php

namespace Tests\Feature\EditorialOperations;

use App\Models\Article;
use App\Models\ContentCluster;
use App\Models\User;
use App\Services\EditorialOperations\CatalogHealthScoreService;
use App\Services\EditorialOperations\EditorialOperationsDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cantiere 89 (programma "100 cantieri Kairus"): "Punteggio interno
 * spiegabile salute catalogo". Il servizio non calcola nessuna regola di
 * dominio propria — riassume in un punteggio 0-100 lo stesso
 * `open_problems_total` già calcolato da
 * EditorialOperationsDashboardService::snapshot() (Mission 09/Cantiere
 * 86), quindi qui si prova solo l'AGGREGAZIONE: la formula
 * (100 - problemi, pavimento a 0) e la riconciliazione riga-per-riga
 * della breakdown con quel totale, mai una regola già coperta da
 * EditorialOperationsDashboardServiceTest.
 */
class CatalogHealthScoreServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): CatalogHealthScoreService
    {
        return app(CatalogHealthScoreService::class);
    }

    private function dashboardSnapshot(): array
    {
        return app(EditorialOperationsDashboardService::class)->snapshot();
    }

    private function author(): User
    {
        return User::factory()->create();
    }

    private function article(string $slug, string $status, ?\DateTimeInterface $publishedAt = null): Article
    {
        return Article::withoutEvents(fn () => Article::create([
            'user_id' => $this->author()->id,
            'title' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'excerpt' => '',
            'body' => '<p>Body</p>',
            'category' => 'catalog-health-test',
            'status' => $status,
            'published_at' => $publishedAt,
            'read_minutes' => 1,
        ]));
    }

    /**
     * Snapshot minimale sintetico (bypassa il calcolo reale della
     * dashboard) — usato solo per il test del pavimento a 0, dove
     * costruire più di 100 problemi reali via fixture sarebbe rumoroso e
     * fuori scopo rispetto a ciò che questo test vuole provare (la
     * formula, non i dati).
     *
     * @return array<string, mixed>
     */
    private function minimalSnapshot(int $openProblemsTotal): array
    {
        return [
            'salute_operativa' => ['open_problems_total' => $openProblemsTotal],
            'da_sistemare' => [],
            'contenuti_isolati' => [],
            'contenuti_senza_concept' => [],
            'programmati_non_assegnati' => [],
            'percorsi_operativi' => [
                'actionable_readiness_count' => 0,
                'actionable_order_count' => 0,
                'actionable_pillar_count' => 0,
            ],
            'seo' => ['violations' => []],
            'da_pubblicare' => [],
            'pubblicazione_readiness' => ['collision_count' => 0],
            'contenuti_da_aggiornare' => [],
            'percorsi_non_publishable_members' => [],
            'content_graph_actionable' => ['total' => 0],
            'manutenzione_editoriale' => ['pending_count' => 0],
            'inbox_interna' => ['pending_count' => $openProblemsTotal],
        ];
    }

    public function test_empty_state_scores_100_with_an_all_zero_breakdown(): void
    {
        $result = $this->service()->score($this->dashboardSnapshot());

        $this->assertSame(100, $result['score']);
        $this->assertSame(100, $result['max_score']);
        $this->assertSame(0, $result['open_problems_total']);
        $this->assertCount(15, $result['breakdown']);
        $this->assertSame(0, collect($result['breakdown'])->sum('count'));
    }

    public function test_score_is_one_hundred_minus_open_problems_total(): void
    {
        // Articolo pubblicato senza Percorso: un problema reale
        // (contenuti_isolati), stesso fixture-pattern già usato in
        // EditorialOperationsDashboardServiceTest.
        $this->article('catalog-score-isolated-test', Article::STATUS_PUBLISHED, now()->subDay());

        $snapshot = $this->dashboardSnapshot();
        $result = $this->service()->score($snapshot);

        $this->assertGreaterThan(0, $snapshot['salute_operativa']['open_problems_total']);
        $this->assertSame(100 - $snapshot['salute_operativa']['open_problems_total'], $result['score']);
    }

    /**
     * Riconciliazione: la breakdown è "spiegabile" solo se ogni suo
     * termine, sommato, ricostruisce esattamente lo stesso
     * open_problems_total già mostrato altrove nella stessa pagina — mai
     * due numeri diversi per lo stesso concetto.
     */
    public function test_breakdown_counts_sum_to_the_same_open_problems_total(): void
    {
        $this->article('catalog-score-isolated-reconciliation', Article::STATUS_PUBLISHED, now()->subDay());
        $cluster = ContentCluster::create(['name' => 'Percorso Punteggio Test', 'slug' => 'percorso-punteggio-test', 'is_active' => true]);
        $member = $this->article('catalog-score-draft-member', Article::STATUS_DRAFT);
        $cluster->articles()->attach($member->id, ['position' => 10, 'is_primary' => true]);

        $snapshot = $this->dashboardSnapshot();
        $result = $this->service()->score($snapshot);

        $this->assertSame(
            $snapshot['salute_operativa']['open_problems_total'],
            collect($result['breakdown'])->sum('count')
        );
    }

    public function test_score_floors_at_zero_when_open_problems_total_exceeds_one_hundred(): void
    {
        $result = $this->service()->score($this->minimalSnapshot(150));

        $this->assertSame(0, $result['score']);
        $this->assertSame(150, $result['open_problems_total']);
    }

    public function test_each_breakdown_row_has_a_key_and_a_non_empty_label(): void
    {
        $result = $this->service()->score($this->dashboardSnapshot());

        foreach ($result['breakdown'] as $row) {
            $this->assertNotEmpty($row['key']);
            $this->assertNotEmpty($row['label']);
            $this->assertIsInt($row['count']);
        }
    }
}
