<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ContentCluster;
use App\Models\User;
use App\Services\ContentClusters\ContentClusterPublicSequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ContentClusterPublicTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->editor = User::factory()->create(['role' => 'editor']);
    }

    public function test_index_shows_only_active_clusters_and_counts_only_published_articles(): void
    {
        $cluster = ContentCluster::factory()->create([
            'name' => 'IA spiegata',
            'slug' => 'ia-spiegata',
            'short_description' => 'Un percorso pubblico.',
            'is_active' => true,
        ]);
        ContentCluster::factory()->create([
            'name' => 'Percorso segreto',
            'slug' => 'segreto',
            'is_active' => false,
        ]);

        $published = $this->article('Pubblicato', Article::STATUS_PUBLISHED, now()->subDay());
        $scheduled = $this->article('Futuro segreto', Article::STATUS_SCHEDULED, now()->addDay());
        $draft = $this->article('Bozza segreta', Article::STATUS_DRAFT);
        $cluster->articles()->attach([
            $published->id => ['position' => 10],
            $scheduled->id => ['position' => 20],
            $draft->id => ['position' => 30],
        ]);
        $cluster->update(['pillar_article_id' => $scheduled->id]);

        $this->get(route('percorsi.index'))
            ->assertOk()
            ->assertSee('IA spiegata')
            // Cantiere D (Home + Percorsi Visual Adoption): il conteggio è
            // ora reso da x-kairus.path-card, la stessa formula già in uso
            // (e già coperta da un test) sulle card Percorso in home —
            // "N articolo/i", senza il suffisso "pubblicato". Il valore
            // resta comunque count(articoli PUBBLICATI), invariato: solo
            // la microcopy si allinea tra le due superfici.
            ->assertSee('1 articolo')
            ->assertDontSee('Percorso segreto')
            ->assertDontSee('Futuro segreto')
            ->assertDontSee('Bozza segreta');
    }

    public function test_homepage_discovers_only_active_paths_with_published_articles(): void
    {
        $visible = ContentCluster::factory()->create([
            'name' => 'Percorso homepage',
            'slug' => 'percorso-homepage',
            'is_active' => true,
            'sort_order' => 10,
        ]);
        $empty = ContentCluster::factory()->create([
            'name' => 'Percorso vuoto',
            'slug' => 'percorso-vuoto',
            'is_active' => true,
            'sort_order' => 20,
        ]);
        $scheduledOnly = ContentCluster::factory()->create([
            'name' => 'Percorso futuro',
            'slug' => 'percorso-futuro',
            'is_active' => true,
            'sort_order' => 30,
        ]);
        $inactive = ContentCluster::factory()->create([
            'name' => 'Percorso inattivo',
            'slug' => 'percorso-inattivo',
            'is_active' => false,
            'sort_order' => 40,
        ]);

        $visible->articles()->attach($this->article('Homepage pubblico', Article::STATUS_PUBLISHED, now()->subHour())->id, ['position' => 10]);
        $visible->articles()->attach($this->article('Homepage bozza segreta', Article::STATUS_DRAFT)->id, ['position' => 20]);
        $scheduledOnly->articles()->attach($this->article('Homepage futuro segreto', Article::STATUS_SCHEDULED, now()->addHour())->id, ['position' => 10]);
        $inactive->articles()->attach($this->article('Homepage inattivo articolo', Article::STATUS_PUBLISHED, now()->subHour())->id, ['position' => 10]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Percorso homepage')
            ->assertSee('1 articolo')
            ->assertSee(route('percorsi.index'), false)
            ->assertDontSee($empty->name)
            ->assertDontSee($scheduledOnly->name)
            ->assertDontSee($inactive->name)
            ->assertDontSee('Homepage bozza segreta')
            ->assertDontSee('Homepage futuro segreto');
    }

    public function test_index_cards_count_only_public_step_prefixes_and_show_only_eligible_pillars(): void
    {
        $stepWithFurtherReading = ContentCluster::factory()->create(['name' => 'Tappe e approfondimenti', 'slug' => 'tappe-approfondimenti', 'is_active' => true]);
        $stepBeforeGap = ContentCluster::factory()->create(['name' => 'Gap editoriale', 'slug' => 'gap-editoriale', 'is_active' => true]);
        $furtherReadingPillar = ContentCluster::factory()->create(['name' => 'Pillar approfondimento', 'slug' => 'pillar-approfondimento', 'is_active' => true]);
        $eligiblePillar = ContentCluster::factory()->create(['name' => 'Pillar leggibile', 'slug' => 'pillar-leggibile', 'is_active' => true]);
        $scheduledPath = ContentCluster::factory()->create([
            'name' => 'Percorso non ancora attivo',
            'slug' => 'percorso-non-ancora-attivo',
            'is_active' => true,
            'publish_at' => now()->addDay(),
        ]);

        $first = $this->article('Prima tappa leggibile', Article::STATUS_PUBLISHED, now()->subDays(3));
        $furtherReading = $this->article('Approfondimento pubblico', Article::STATUS_PUBLISHED, now()->subDays(2));
        $future = $this->article('Tappa futura che blocca', Article::STATUS_SCHEDULED, now()->addDay());
        $afterGap = $this->article('Tappa pubblicata dopo il gap', Article::STATUS_PUBLISHED, now()->subDay());
        $publicPillar = $this->article('Pillar nel prefisso', Article::STATUS_PUBLISHED, now()->subHours(2));

        $stepWithFurtherReading->articles()->attach($first->id, ['position' => 10]);
        $stepWithFurtherReading->articles()->attach($furtherReading->id, [
            'position' => 20,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);

        $stepBeforeGap->articles()->attach($first->id, ['position' => 10]);
        $stepBeforeGap->articles()->attach($future->id, ['position' => 20]);
        $stepBeforeGap->articles()->attach($afterGap->id, ['position' => 30]);
        $stepBeforeGap->update(['pillar_article_id' => $afterGap->id]);

        $furtherReadingPillar->articles()->attach($first->id, ['position' => 10]);
        $furtherReadingPillar->articles()->attach($furtherReading->id, [
            'position' => 20,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);
        $furtherReadingPillar->update(['pillar_article_id' => $furtherReading->id]);

        $eligiblePillar->articles()->attach($publicPillar->id, ['position' => 10]);
        $eligiblePillar->update(['pillar_article_id' => $publicPillar->id]);

        $response = $this->get(route('percorsi.index'));

        $response->assertOk()->assertDontSee($scheduledPath->name);
        $html = $response->getContent();

        $this->assertStringContainsString('1 articolo', $this->pathCard($html, $stepWithFurtherReading));
        $this->assertStringContainsString('1 articolo', $this->pathCard($html, $stepBeforeGap));
        $this->assertStringNotContainsString('Si parte da:', $this->pathCard($html, $stepBeforeGap));
        $this->assertStringNotContainsString('Si parte da:', $this->pathCard($html, $furtherReadingPillar));
        $this->assertStringContainsString('Si parte da: '.$publicPillar->title, $this->pathCard($html, $eligiblePillar));
    }

    public function test_homepage_uses_only_public_step_prefixes_for_path_selection_and_counts(): void
    {
        $guided = ContentCluster::factory()->create(['name' => 'Home con tappa', 'slug' => 'home-con-tappa', 'is_active' => true, 'sort_order' => 10]);
        $furtherReadingOnly = ContentCluster::factory()->create(['name' => 'Home solo approfondimento', 'slug' => 'home-solo-approfondimento', 'is_active' => true, 'sort_order' => 20]);

        $step = $this->article('Tappa homepage', Article::STATUS_PUBLISHED, now()->subDay());
        $furtherReading = $this->article('Approfondimento homepage', Article::STATUS_PUBLISHED, now()->subHours(3));

        $guided->articles()->attach($step->id, ['position' => 10]);
        $guided->articles()->attach($furtherReading->id, [
            'position' => 20,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);
        $furtherReadingOnly->articles()->attach($furtherReading->id, [
            'position' => 10,
            'role' => ContentCluster::MEMBERSHIP_ROLE_FURTHER_READING,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee($guided->name)
            ->assertSee('1 articolo')
            ->assertDontSee($furtherReadingOnly->name);
    }

    public function test_cluster_cover_uses_public_media_root_path_card_social_metadata_and_shared_viewer(): void
    {
        $cluster = ContentCluster::factory()->create([
            'name' => 'Percorso con cover',
            'slug' => 'percorso-cover',
            'cover_image' => 'articles/covers/percorso.webp',
            'is_active' => true,
        ]);
        $cluster->articles()->attach($this->article('Articolo cover', Article::STATUS_PUBLISHED, now()->subHour())->id, ['position' => 10]);

        $expected = asset('assets/img/articles/covers/percorso.webp');

        $this->get(route('percorsi.index'))
            ->assertOk()
            // Cantiere D: l'immagine card è ora resa da x-kairus.path-card,
            // classe "kairus-path-card__media" invece della legacy
            // "path-card__media" — stesso elemento, stesso src, solo il
            // namespace del componente.
            ->assertSee('class="kairus-path-card__media"', false)
            ->assertDontSee('article-card__thumb', false)
            ->assertSee('src="'.$expected.'"', false)
            ->assertDontSee('src="'.asset('articles/covers/percorso.webp').'"', false);

        $response = $this->get(route('percorsi.show', $cluster->slug));
        $response
            ->assertOk()
            ->assertSee('property="og:image" content="'.$expected.'"', false)
            ->assertSee('name="twitter:image" content="'.$expected.'"', false)
            ->assertSee('css/media-lightbox-trigger.css', false)
            ->assertSee('media-viewer-dialog-stylesheet', false)
            ->assertSee('data-media-viewer-target="path-cover-viewer-'.$cluster->id.'"', false)
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('data-media-viewer-image', false)
            ->assertSee('js/media-viewer.js', false);

        $html = $response->getContent();
        preg_match('/<button\b[^>]*class="path-hero__view-trigger"[^>]*data-media-viewer-target="([^"]+)"/s', $html, $trigger);
        preg_match('/<img\b[^>]*src="([^"]+)"[^>]*data-media-viewer-image/s', $html, $dialogImage);

        $this->assertNotEmpty($trigger, 'Il trigger della cover Percorso non e\' stato trovato.');
        $this->assertNotEmpty($dialogImage, 'L\'immagine del viewer condiviso non e\' stata trovata.');
        $this->assertSame($expected, $dialogImage[1]);
        $this->assertSame('path-cover-viewer-'.$cluster->id, $trigger[1]);
        $this->assertMatchesRegularExpression(
            '/<header class="path-hero">\s*<img\b[^>]*src="'.preg_quote($expected, '/').'"[^>]*loading="eager"[^>]*fetchpriority="high"/s',
            $html
        );
    }

    public function test_detail_stops_at_first_non_public_member_and_hides_non_public_pillar(): void
    {
        $cluster = ContentCluster::factory()->create([
            'name' => 'IA spiegata',
            'slug' => 'ia-spiegata',
            'description' => 'Percorso editoriale.',
            'seo_title' => 'IA spiegata bene',
            'seo_description' => 'Descrizione SEO del percorso.',
            'is_active' => true,
        ]);
        $second = $this->article('Secondo articolo oltre gap', Article::STATUS_PUBLISHED, now()->subDay());
        $first = $this->article('Primo articolo', Article::STATUS_PUBLISHED, now()->subDays(2));
        $scheduled = $this->article('Articolo programmato segreto', Article::STATUS_SCHEDULED, now()->addDay());
        $draft = $this->article('Bozza segreta', Article::STATUS_DRAFT);
        $cluster->articles()->attach([
            $first->id => ['position' => 10],
            $scheduled->id => ['position' => 20],
            $second->id => ['position' => 30],
            $draft->id => ['position' => 40],
        ]);
        $cluster->update(['pillar_article_id' => $scheduled->id]);

        $response = $this->get(route('percorsi.show', $cluster->slug));

        $response->assertOk()
            ->assertSee('IA spiegata bene')
            ->assertSee('Descrizione SEO del percorso.')
            ->assertSee(route('percorsi.show', $cluster->slug), false)
            ->assertSee('CollectionPage')
            ->assertSee('ItemList')
            ->assertSee('BreadcrumbList')
            ->assertSee('Primo articolo')
            ->assertSee('In arrivo');

        // Scoped al <main> della pagina, non all'intera risposta: "Secondo
        // articolo oltre gap" e' un Article::published() reale e compare
        // legittimamente nel ticker sitewide "Ultimi articoli"
        // (layouts/app.blade.php, incluso PRIMA di <main>) indipendentemente
        // dal gap di QUESTO Percorso — un assertDontSee() sull'intera pagina
        // fallirebbe per quel motivo, non per una vera fuga dalla sequenza.
        preg_match('/<main id="main-content".*?<\/main>/s', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[0] ?? null);
        $main = $matches[0];

        $this->assertStringNotContainsString('Secondo articolo oltre gap', $main);
        $this->assertStringNotContainsString('Articolo programmato segreto', $main);
        $this->assertStringNotContainsString('Bozza segreta', $main);
        $this->assertStringNotContainsString('Il punto di partenza', $main);
    }

    public function test_unknown_and_inactive_clusters_return_404_without_metadata_leakage(): void
    {
        $inactive = ContentCluster::factory()->create([
            'name' => 'Titolo privato',
            'slug' => 'privato',
            'seo_description' => 'Metadata privato',
            'is_active' => false,
        ]);

        $this->get(route('percorsi.show', 'missing'))->assertNotFound();
        $this->get(route('percorsi.show', $inactive->slug))
            ->assertNotFound()
            ->assertDontSee('Metadata privato');
    }

    public function test_sitemap_includes_only_active_clusters_with_public_articles(): void
    {
        $public = ContentCluster::factory()->create(['slug' => 'pubblico', 'is_active' => true]);
        $scheduledOnly = ContentCluster::factory()->create(['slug' => 'solo-futuro', 'is_active' => true]);
        $inactive = ContentCluster::factory()->create(['slug' => 'inattivo', 'is_active' => false]);

        $public->articles()->attach($this->article('Pubblico', Article::STATUS_PUBLISHED, now()->subHour())->id, ['position' => 10]);
        $scheduledOnly->articles()->attach($this->article('Futuro', Article::STATUS_SCHEDULED, now()->addHour())->id, ['position' => 10]);
        $inactive->articles()->attach($this->article('Inattivo', Article::STATUS_PUBLISHED, now()->subHour())->id, ['position' => 10]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/percorsi</loc>', false)
            ->assertSee('/percorsi/pubblico</loc>', false)
            ->assertDontSee('/percorsi/solo-futuro</loc>', false)
            ->assertDontSee('/percorsi/inattivo</loc>', false);
    }

    public function test_null_position_scheduled_members_do_not_hide_published_path_prefixes_on_detail_or_index(): void
    {
        $spazio = ContentCluster::factory()->create([
            'name' => 'Spazio',
            'slug' => 'spazio',
            'is_active' => true,
        ]);
        $vitaQuotidiana = ContentCluster::factory()->create([
            'name' => 'Scienza della vita quotidiana',
            'slug' => 'scienza-della-vita-quotidiana',
            'is_active' => true,
        ]);

        $spazioScheduled = $this->article('Spazio programmato non pubblico', Article::STATUS_SCHEDULED, now()->addDay());
        $vitaScheduled = $this->article('Vita quotidiana programmato non pubblico', Article::STATUS_SCHEDULED, now()->addDay());

        $spazio->articles()->attach($spazioScheduled->id, ['position' => null]);
        $vitaQuotidiana->articles()->attach($vitaScheduled->id, ['position' => null]);

        $spazioTitles = [];
        foreach (range(1, 8) as $position) {
            $article = $this->article("Spazio pubblico {$position}", Article::STATUS_PUBLISHED, now()->subDays($position));
            $spazio->articles()->attach($article->id, ['position' => $position * 10]);
            $spazioTitles[] = $article->title;
        }

        $vitaTitles = [];
        foreach (range(1, 4) as $position) {
            $article = $this->article("Vita quotidiana pubblico {$position}", Article::STATUS_PUBLISHED, now()->subDays($position));
            $vitaQuotidiana->articles()->attach($article->id, ['position' => $position * 10]);
            $vitaTitles[] = $article->title;
        }

        $spazioDetail = $this->get(route('percorsi.show', $spazio->slug));
        $spazioDetail->assertOk()
            ->assertDontSee($spazioScheduled->title);
        foreach ($spazioTitles as $title) {
            $spazioDetail->assertSee($title);
        }

        $vitaDetail = $this->get(route('percorsi.show', $vitaQuotidiana->slug));
        $vitaDetail->assertOk()
            ->assertDontSee($vitaScheduled->title);
        foreach ($vitaTitles as $title) {
            $vitaDetail->assertSee($title);
        }

        $this->get(route('percorsi.index'))
            ->assertOk()
            ->assertSee('Spazio')
            ->assertSee('8 articoli')
            ->assertSee('Scienza della vita quotidiana')
            ->assertSee('4 articoli')
            ->assertDontSee($spazioScheduled->title)
            ->assertDontSee($vitaScheduled->title);
    }

    public function test_homepage_scans_bounded_batches_and_stops_after_two_public_paths(): void
    {
        Mail::fake();
        Queue::fake();

        $resolver = new class extends ContentClusterPublicSequence
        {
            public array $batchIds = [];

            public function resolvePage(
                \Illuminate\Database\Eloquent\Collection $clusters
            ): Collection {
                $this->batchIds[] = $clusters->modelKeys();

                return parent::resolvePage($clusters);
            }
        };

        $this->app->instance(
            ContentClusterPublicSequence::class,
            $resolver,
        );

        $hiddenFirst = $this->article(
            'Future first step',
            Article::STATUS_SCHEDULED,
            now()->addDay(),
        );
        $afterGap = $this->article(
            'Published after gap',
            Article::STATUS_PUBLISHED,
            now()->subDay(),
        );

        for ($i = 0; $i < 13; $i++) {
            $blocked = ContentCluster::factory()->create([
                'name' => sprintf('Blocked %02d', $i),
                'is_active' => true,
                'publish_at' => null,
                'sort_order' => 0,
            ]);
            $blocked->articles()->attach([
                $hiddenFirst->id => ['position' => 10],
                $afterGap->id => ['position' => 20],
            ]);
        }

        $step = $this->article(
            'Eligible home step',
            Article::STATUS_PUBLISHED,
            now()->subDay(),
        );
        $expectedIds = [];

        // Same priority: the name ordering must prevail over insertion order.
        foreach (['Zulu eligible', 'Alpha eligible', 'Beta eligible'] as $name) {
            $cluster = ContentCluster::factory()->create([
                'name' => $name,
                'is_active' => true,
                'publish_at' => null,
                'sort_order' => 1,
            ]);
            $cluster->articles()->attach($step->id, ['position' => 10]);
            $expectedIds[$name] = $cluster->id;
        }

        $tail = [];
        for ($i = 0; $i < 20; $i++) {
            $tail[] = ContentCluster::factory()->create([
                'name' => sprintf('Tail %02d', $i),
                'is_active' => true,
                'publish_at' => null,
                'sort_order' => 2,
            ])->id;
        }

        $response = $this->get(route('home'));
        $response->assertOk();

        $homePaths = $response->viewData('homePaths');

        $this->assertSame([
            $expectedIds['Alpha eligible'],
            $expectedIds['Beta eligible'],
        ], $homePaths->modelKeys());

        $this->assertSame(
            [1, 1],
            $homePaths->pluck('published_articles_count')->all(),
        );

        $this->assertCount(2, $resolver->batchIds);
        foreach ($resolver->batchIds as $ids) {
            $this->assertLessThanOrEqual(10, count($ids));
        }

        $resolvedIds = array_merge(...$resolver->batchIds);
        $this->assertNotContains($tail[19], $resolvedIds);
    }

    private function pathCard(string $html, ContentCluster $cluster): string
    {
        $start = strpos($html, 'data-percorso-id="'.$cluster->id.'"');
        $this->assertNotFalse($start, 'Card Percorso non trovata.');

        $end = strpos($html, '</a>', $start);
        $this->assertNotFalse($end, 'Chiusura della card Percorso non trovata.');

        return substr($html, $start, $end - $start + 4);
    }

    private function article(string $title, string $status, $publishedAt = null): Article
    {
        return Article::create([
            'user_id' => $this->editor->id,
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'body' => 'Corpo.',
            'category' => 'energia',
            'status' => $status,
            'published_at' => $publishedAt,
        ]);
    }
}
