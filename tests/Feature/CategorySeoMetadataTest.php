<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategorySeoMetadataTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedArticles(int $count): void
    {
        $author = User::factory()->create(['role' => 'author']);

        for ($i = 1; $i <= $count; $i++) {
            Article::create([
                'user_id' => $author->id,
                'title' => 'Articolo IA di prova '.$i,
                'slug' => 'articolo-ia-di-prova-'.uniqid(),
                'excerpt' => 'Sommario di prova.',
                'body' => '<p>Corpo di prova.</p>',
                'category' => 'intelligenza-artificiale',
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => now()->subMinutes($i),
                'read_minutes' => 3,
                'views' => 0,
            ]);
        }
    }

    public function test_ai_category_renders_specific_seo_title_and_description(): void
    {
        $this->createPublishedArticles(1);

        $response = $this->get(route('categoria', 'intelligenza-artificiale'));

        $description = "LLM, IA generativa, diagnosi medica e robotica: guide chiare per capire come funziona l\u{2019}intelligenza artificiale e dove viene applicata.";

        $response->assertOk()
            ->assertSee('<title>Intelligenza artificiale: guide e applicazioni | Kairus</title>', false)
            ->assertSee('<meta name="description" content="'.$description.'">', false);
    }

    public function test_ai_category_keeps_page_suffix_in_seo_title_and_description(): void
    {
        $this->createPublishedArticles(7);

        $response = $this->get(route('categoria', [
            'slug' => 'intelligenza-artificiale',
            'page' => 2,
        ]));

        $description = "LLM, IA generativa, diagnosi medica e robotica: guide chiare per capire come funziona l\u{2019}intelligenza artificiale e dove viene applicata. Pagina 2.";

        $response->assertOk()
            ->assertSee('<title>Intelligenza artificiale: guide e applicazioni | Kairus — Pagina 2</title>', false)
            ->assertSee('<meta name="description" content="'.$description.'">', false);
    }
}
