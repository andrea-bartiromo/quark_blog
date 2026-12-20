<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchPageRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_stale_search_page_resets_without_losing_the_filters(): void
    {
        $author = User::factory()->create();
        $publishedAt = now()->subDays(5)->startOfDay();
        Article::withoutEvents(function () use ($author, $publishedAt): void {
            foreach (range(0, 15) as $index) {
                Article::create([
                    'user_id' => $author->id,
                    'title' => $index === 0 ? 'Nebulosa' : "Nebulosa $index",
                    'slug' => "nebulosa-fixture-$index",
                    'body' => 'Corpo editoriale di prova.',
                    'category' => 'spazio',
                    'status' => Article::STATUS_PUBLISHED,
                    'published_at' => $publishedAt->copy()->addMinutes($index),
                    'read_minutes' => 3,
                ]);
            }
        });

        $filters = [
            'q' => 'Nebulosa',
            'categoria' => 'spazio',
            'autore' => $author->id,
            'da' => $publishedAt->toDateString(),
            'a' => $publishedAt->toDateString(),
        ];
        $canonical = route('ricerca', $filters);

        $this->get(route('ricerca', $filters + ['page' => 3]))
            ->assertRedirect($canonical);

        $this->get($canonical)->assertOk()->assertViewHas('results', function ($results) use ($filters): bool {
            parse_str(parse_url($results->url(2), PHP_URL_QUERY), $query);

            return $results->total() === 16
                && $results->count() === 15
                && $results->items()[0]->slug === 'nebulosa-fixture-0'
                && $query === array_map('strval', $filters + ['page' => 2]);
        });

        $this->get(route('ricerca', $filters + ['page' => 2]))
            ->assertOk()
            ->assertViewHas('results', fn ($results) => $results->currentPage() === 2 && $results->count() === 1);

        $this->get(route('ricerca', ['categoria' => 'spazio-inesistente', 'page' => 3]))
            ->assertOk()
            ->assertViewHas('results', fn ($results) => $results->total() === 0);
    }

    public function test_search_suggestion_preserves_filters_and_keeps_the_original_query(): void
    {
        $filters = ['categoria' => 'spazio', 'autore' => '7', 'da' => '2026-01-01', 'a' => '2026-12-01'];
        $query = 'Come funziona il micoronde';
        $expected = route('ricerca', ['q' => 'microonde'] + $filters);

        $this->get(route('ricerca', ['q' => $query] + $filters + ['page' => 3]))
            ->assertOk()
            ->assertViewHas('query', $query)
            ->assertSeeText('Forse cercavi')
            ->assertSee('href="'.e($expected).'"', false);

        foreach (['microonde', 'come funziona il microonde', 'come funziona la memoria', 'micoronde e forno'] as $otherQuery) {
            $this->get(route('ricerca', ['q' => $otherQuery] + $filters))
                ->assertOk()
                ->assertDontSeeText('Forse cercavi');
        }
    }

    public function test_empty_search_guidance_distinguishes_blank_text_and_active_filters(): void
    {
        foreach (['', '   '] as $query) {
            $this->get(route('ricerca', ['q' => $query]))
                ->assertOk()
                ->assertSeeText('Inizia una ricerca')
                ->assertDontSeeText('Nessun risultato trovato');
        }

        $query = 'termine-di-prova-senza-corrispondenze';

        $this->get(route('ricerca', ['q' => $query]))
            ->assertOk()
            ->assertSeeText('Nessun risultato trovato')
            ->assertSee('href="#premium-search-input"', false)
            ->assertDontSeeText('Cerca senza filtri');

        $this->get(route('ricerca', ['q' => $query, 'categoria' => 'spazio']))
            ->assertOk()
            ->assertSee('href="'.route('ricerca', ['q' => $query]).'" class="kairus-focusable">Cerca senza filtri</a>', false);

        $this->get(route('ricerca', ['categoria' => 'spazio']))
            ->assertOk()
            ->assertSee('href="'.route('ricerca').'" class="kairus-focusable">Cerca senza filtri</a>', false);
    }
}
