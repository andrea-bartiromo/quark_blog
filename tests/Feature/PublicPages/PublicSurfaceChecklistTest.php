<?php

namespace Tests\Feature\PublicPages;

use App\Services\PublicPages\PublicSurfaceChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSurfaceChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_the_nine_priority_public_surfaces_in_roadmap_order(): void
    {
        $pages = app(PublicSurfaceChecklist::class)->pages();

        $this->assertSame([
            'home',
            'notizie',
            'articolo',
            'percorsi_index',
            'percorso',
            'categoria',
            'ricerca',
            'autore',
            'metodologia',
        ], array_column($pages, 'key'));
    }

    public function test_it_marks_dynamic_pages_without_a_public_example_as_unavailable(): void
    {
        $pages = collect(app(PublicSurfaceChecklist::class)->pages())->keyBy('key');

        $this->assertSame('unavailable', $pages['articolo']['execution_status']);
        $this->assertNull($pages['articolo']['sample_url']);
        $this->assertSame('ready', $pages['home']['execution_status']);
    }

    public function test_every_surface_has_desktop_and_mobile_checks(): void
    {
        foreach (app(PublicSurfaceChecklist::class)->pages() as $page) {
            $this->assertNotEmpty($page['checklist']['desktop']);
            $this->assertNotEmpty($page['checklist']['mobile']);
        }
    }
}
