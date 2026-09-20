<?php

namespace Tests\Feature\Console;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Cantiere 76 (programma "100 cantieri Kairus"): article:evergreen-seasonal-audit
 * è di sola lettura — non un gate di pubblicazione/deploy, nessun
 * verdetto di obsolescenza. Il comando è solo il wrapper a
 * EvergreenSeasonalAuditService (già coperto in dettaglio da
 * EvergreenSeasonalAuditServiceTest).
 */
class EvergreenSeasonalAuditReportCommandTest extends TestCase
{
    use RefreshDatabase;

    private function publishArticle(string $slug, Carbon $publishedAt): Article
    {
        $author = User::factory()->create();

        return Article::create([
            'user_id' => $author->id,
            'title' => 'Articolo '.$slug,
            'slug' => $slug,
            'body' => '<p>Corpo.</p>',
            'category' => 'spazio',
            'status' => 'published',
            'published_at' => $publishedAt,
        ]);
    }

    public function test_reports_no_candidates_by_default(): void
    {
        $this->artisan('article:evergreen-seasonal-audit')
            ->assertExitCode(0)
            ->expectsOutputToContain('Nessun candidato alla revisione stagionale');
    }

    public function test_succeeds_even_when_candidates_exist(): void
    {
        // Mai un gate: exit code sempre 0, anche con candidati (Cantiere 76
        // non dichiara mai un articolo "scaduto").
        $this->publishArticle('vecchio', now()->subMonths(30));

        $this->artisan('article:evergreen-seasonal-audit')
            ->assertExitCode(0)
            ->expectsOutputToContain('Candidati alla revisione stagionale: 1 su 1')
            ->expectsOutputToContain('Nessun verdetto automatico di obsolescenza');
    }

    public function test_json_output_matches_the_service_report_structure(): void
    {
        $this->publishArticle('vecchio', now()->subMonths(30));
        $this->publishArticle('recente', now()->subMonths(1));

        $exitCode = Artisan::call('article:evergreen-seasonal-audit --json');
        $output = json_decode(Artisan::output(), true);

        $this->assertSame(0, $exitCode);
        $this->assertSame(2, $output['analyzed']);
        $this->assertCount(1, $output['candidates']);
        $this->assertSame('vecchio', $output['candidates'][0]['slug']);
        $this->assertSame('24+', $output['candidates'][0]['tier']);
    }
}
