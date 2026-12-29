<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\ArticleContinuationEvent;
use App\Models\ContentCluster;
use App\Models\SearchConsoleQuery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Mission 09 — Editorial Operations Dashboard V1 Convergence.
 * HTTP-level: autorizzazione, rendering, e assenza di qualunque esposizione
 * pubblica della pagina (stessa disciplina "no accidental public route"
 * già applicata al Content Graph nella Mission 06).
 */
class EditorialOperationsDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'editor'])->save();

        return $user;
    }

    private function author(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'author'])->save();

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.editorial-operations'))->assertRedirect(route('login'));
    }

    public function test_author_role_cannot_reach_the_dashboard(): void
    {
        $author = $this->author();

        $this->actingAs($author)
            ->get(route('admin.editorial-operations'))
            ->assertRedirect(route('redazione.dashboard'));
    }

    public function test_editor_can_view_the_empty_state(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Operazioni editoriali');
        $response->assertSee('Nessun articolo programmato in attesa.');
        $response->assertSee('Macchina editoriale sana — nessun problema aperto.');
        $response->assertSee('Ogni articolo pubblicato è collegato ad almeno un Concept del Content Graph.');
        $response->assertSee('Ogni articolo programmato è già collegato ad almeno un Percorso.');
        $response->assertSee('Punteggio salute catalogo');
        $response->assertSee('100/100', false);
    }

    /**
     * Cantiere 89 (programma "100 cantieri Kairus"): il punteggio deve
     * riflettere lo stesso open_problems_total già mostrato dal banner di
     * salute_operativa — un problema reale abbassa entrambi i numeri in
     * modo coerente, mai due storie diverse sulla stessa pagina.
     */
    public function test_editor_sees_a_lower_score_when_a_real_problem_exists(): void
    {
        Article::withoutEvents(fn () => Article::create([
            'user_id' => $this->editor()->id,
            'title' => 'Articolo isolato punteggio dashboard',
            'slug' => 'articolo-isolato-punteggio-dashboard',
            'excerpt' => 'Sommario.',
            'body' => '<p>Corpo.</p>',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'read_minutes' => 2,
        ]));

        $response = $this->actingAs($this->editor())->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertDontSee('100/100', false);
        $response->assertSee('Come è calcolato il punteggio', false);
        $response->assertSee('Pubblicati senza Percorso');
        $response->assertSee('Dato informativo: un articolo può restare autonomo.');
    }

    public function test_editor_sees_a_scheduled_article_in_the_da_pubblicare_section(): void
    {
        $editor = $this->editor();
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo programmato dashboard',
            'slug' => 'articolo-programmato-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_SCHEDULED,
            'read_minutes' => 2,
            'published_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Articolo programmato dashboard');
        $response->assertSee(route('admin.articles.edit', $article));
    }

    /**
     * Missione 26 (secondo batch autonomo KAIRUS, Fase D — Editorial
     * Operations Command Center): la sintesi "salute_operativa" deve
     * effettivamente cambiare stato sulla pagina reale, non solo nel
     * servizio in isolamento — un articolo senza excerpt è già lo stesso
     * fixture minimale usato altrove per attivare un content-health
     * WARNING (finding "summary").
     */
    public function test_editor_sees_da_rivedere_status_when_a_real_problem_exists(): void
    {
        $editor = $this->editor();
        Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo senza sommario dashboard',
            'slug' => 'articolo-senza-sommario-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => '',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertDontSee('Macchina editoriale sana — nessun problema aperto.');
        $response->assertSee('da rivedere.', false);
    }

    /**
     * Missione 27 (secondo batch autonomo KAIRUS, Fase D — Editorial
     * Operations Command Center): un articolo pubblicato senza alcun
     * collegamento al Content Graph deve comparire nella sezione dedicata
     * della pagina reale, non solo nello snapshot del servizio.
     */
    public function test_editor_sees_a_published_article_without_a_concept_link_in_its_own_section(): void
    {
        $editor = $this->editor();
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo senza concept dashboard',
            'slug' => 'articolo-senza-concept-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Pubblicati senza Concept');
        $response->assertSee('Articolo senza concept dashboard');
        $response->assertSee(route('admin.articles.edit', $article));
    }

    /**
     * Missione 41 (secondo batch autonomo KAIRUS, Fase E — Editorial
     * Quality & Readiness): "stale content candidates" — Article::
     * verification_status === 'needs_update' è un segnale già esistente
     * (pagina /admin/verifica), mai esposto prima d'ora sul command
     * center. Questo test prova che compaia davvero nella sezione "Da
     * aggiornare" della pagina reale.
     */
    public function test_editor_sees_an_article_needing_an_update_in_its_own_section(): void
    {
        $editor = $this->editor();
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo da aggiornare dashboard',
            'slug' => 'articolo-da-aggiornare-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
            'verification_status' => 'needs_update',
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Da aggiornare');
        $response->assertSee('Articolo da aggiornare dashboard');
        $response->assertSee(route('admin.articles.edit', $article));
        $response->assertSee(route('admin.verification'));
    }

    /**
     * Missione 32 (secondo batch autonomo KAIRUS, Fase D — Editorial
     * Operations Command Center): la card "Content Graph" deve comparire
     * sulla pagina reale con un link funzionante verso /admin/concetti,
     * non solo nello snapshot del servizio.
     */
    public function test_editor_sees_the_content_graph_card_linking_to_concepts(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Content Graph');
        $response->assertSee(route('admin.concepts.index'));
    }

    /**
     * Missione 34 (secondo batch autonomo KAIRUS, Fase D — Editorial
     * Operations Command Center): la card "Search Console" deve comparire
     * sulla pagina reale, sia nello stato "mai importato" sia con un
     * import reale, non solo nello snapshot del servizio.
     */
    /**
     * Missione 52 (secondo batch autonomo KAIRUS, Fase F — Search
     * Intelligence): ContinuationAnalyticsService::siteWideTotals()
     * calcola già source_articles_engaged, ma la card "Continua da qui"
     * mostrava solo tasso e conteggio second read, mai quanti articoli
     * sorgente distinti li generano davvero.
     */
    public function test_editor_sees_how_many_source_articles_are_engaged_on_the_second_read_card(): void
    {
        $editor = $this->editor();
        $source = Article::create([
            'user_id' => $editor->id,
            'title' => 'Sorgente second read dashboard HTTP',
            'slug' => 'sorgente-second-read-dashboard-http',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);
        $target = Article::create([
            'user_id' => $editor->id,
            'title' => 'Destinazione second read dashboard HTTP',
            'slug' => 'destinazione-second-read-dashboard-http',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);
        ArticleContinuationEvent::create([
            'event_type' => ArticleContinuationEvent::EVENT_IMPRESSION,
            'source_article_id' => $source->id,
            'target_article_id' => $target->id,
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('su 1 articoli sorgente');
    }

    public function test_editor_sees_the_search_console_card_in_its_never_imported_state(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Search Console');
        $response->assertSee('Mai importato');
        $response->assertSee(route('admin.search-opportunities.import-form'));
    }

    public function test_editor_sees_days_since_last_search_console_import(): void
    {
        $editor = $this->editor();
        SearchConsoleQuery::create([
            'query' => 'query dashboard test',
            'page_url' => 'https://kairus.it/notizie',
            'article_id' => null,
            'clicks' => 1,
            'impressions' => 10,
            'ctr' => 0.1,
            'position' => 5,
            'period_start' => '2026-08-01',
            'period_end' => '2026-08-07',
            'import_batch' => 'dashboard-test-batch',
            'imported_at' => now()->subDays(5),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Search Console');
        $response->assertSee('giorni dall\'ultimo import');
        $response->assertSee(route('admin.search-opportunities'));
    }

    /**
     * Missione 40 (secondo batch autonomo KAIRUS, Fase E — Editorial
     * Quality & Readiness): "publication gaps" a livello di sito — ritmo di
     * pubblicazione, distinto dal "published_beyond_gap" per-Percorso già
     * coperto altrove (Missione 21).
     */
    public function test_editor_sees_the_publication_cadence_card_in_its_never_published_state(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Ritmo di pubblicazione');
        $response->assertSee('Mai pubblicato');
    }

    public function test_editor_sees_days_since_the_last_published_article(): void
    {
        $editor = $this->editor();
        Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo cadenza dashboard',
            'slug' => 'articolo-cadenza-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDays(3),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Ritmo di pubblicazione');
        $response->assertSee('giorni dall\'ultima pubblicazione');
    }

    /**
     * Missione 30 (secondo batch autonomo KAIRUS, Fase D — Editorial
     * Operations Command Center): un articolo programmato con un warning
     * content-health aperto deve comparire come "non pronto" nella sezione
     * "Da pubblicare" della pagina reale, non solo nello snapshot del
     * servizio.
     */
    public function test_editor_sees_a_not_ready_badge_on_a_scheduled_article_with_an_open_issue(): void
    {
        $editor = $this->editor();
        Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo programmato non pronto dashboard',
            'slug' => 'articolo-programmato-non-pronto-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => '',
            'category' => 'fisica',
            'status' => Article::STATUS_SCHEDULED,
            'read_minutes' => 2,
            'published_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('· non pronto', false);
    }

    /**
     * Missione 39 (secondo batch autonomo KAIRUS, Fase E — Editorial
     * Quality & Readiness): "scheduled publication collision detection" —
     * il form di pianificazione (data + ora, senza secondi) non impedisce
     * a due articoli di ricevere lo stesso istante esatto. Questo test
     * prova che l'avviso compaia davvero sulla pagina reale, sia nella
     * lista "Da pubblicare" sia nella KPI card in cima.
     */
    public function test_editor_sees_a_scheduling_collision_warning_when_two_articles_share_the_same_instant(): void
    {
        $editor = $this->editor();
        $instant = now()->addDay()->setTime(9, 0, 0);
        $first = Article::create([
            'user_id' => $editor->id,
            'title' => 'Primo articolo stesso orario dashboard',
            'slug' => 'primo-stesso-orario-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => '',
            'category' => 'fisica',
            'status' => Article::STATUS_SCHEDULED,
            'read_minutes' => 2,
            'published_at' => $instant,
        ]);
        Article::create([
            'user_id' => $editor->id,
            'title' => 'Secondo articolo stesso orario dashboard',
            'slug' => 'secondo-stesso-orario-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => '',
            'category' => 'fisica',
            'status' => Article::STATUS_SCHEDULED,
            'read_minutes' => 2,
            'published_at' => $instant,
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Primo articolo stesso orario dashboard');
        $response->assertSee(route('admin.articles.edit', $first));
        $response->assertSee('stesso orario di un altro articolo');
        $response->assertSee('2 stesso orario', false);
    }

    /**
     * Missione 29 (secondo batch autonomo KAIRUS, Fase D — Editorial
     * Operations Command Center): un articolo programmato senza alcun
     * collegamento a un Percorso deve comparire nella sezione dedicata
     * della pagina reale, non solo nello snapshot del servizio.
     */
    public function test_editor_sees_an_unassigned_scheduled_article_in_its_own_section(): void
    {
        $editor = $this->editor();
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo programmato senza percorso dashboard',
            'slug' => 'articolo-programmato-senza-percorso-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_SCHEDULED,
            'read_minutes' => 2,
            'published_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Programmati non assegnati a un Percorso');
        $response->assertSee('Articolo programmato senza percorso dashboard');
        $response->assertSee(route('admin.articles.edit', $article));
    }

    /**
     * Missione 31 (secondo batch autonomo KAIRUS, Fase D — Editorial
     * Operations Command Center): "Percorsi operational health" — le
     * sezioni "Percorsi non pronti" e "Sequenza Percorsi" esistono e sono
     * testate a fondo a livello di servizio (vedi
     * EditorialOperationsDashboardServiceTest), ma nessun test HTTP aveva
     * mai provato che le loro liste per-Percorso (nome, stato, conteggi,
     * codici) comparissero davvero sulla pagina reale — solo la frase del
     * gap dentro "Sequenza Percorsi" era coperta (Missione 21). Stesso
     * fixture "misto" già usato lato servizio, riusato qui per provare il
     * rendering HTTP di entrambe le liste.
     */
    public function test_editor_sees_percorso_readiness_and_order_health_rows_rendered_on_the_page(): void
    {
        $editor = $this->editor();
        $cluster = ContentCluster::create([
            'name' => 'Percorso Misto Dashboard HTTP',
            'slug' => 'percorso-misto-dashboard-http',
            'is_active' => true,
        ]);
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Membro percorso misto dashboard',
            'slug' => 'membro-percorso-misto-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);
        DB::table('article_content_cluster')->insert([
            'content_cluster_id' => $cluster->id,
            'article_id' => $article->id,
            'position' => 0,
            'is_primary' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Percorso Misto Dashboard HTTP');
        $response->assertSee('Segnalato anche in Sequenza Percorsi qui sotto');
    }

    /**
     * Missione 50 (secondo batch autonomo KAIRUS, Fase F — Search
     * Intelligence): "percorso pillar integrity" —
     * PercorsoCoverageAuditService::audit() calcola già
     * paths_with_incoherent_pillar, ma nessuna vista lo mostrava mai.
     */
    public function test_editor_sees_a_percorso_with_an_incoherent_pillar_rendered_on_the_page(): void
    {
        $editor = $this->editor();
        $pillar = Article::create([
            'user_id' => $editor->id,
            'title' => 'Pillar esterno dashboard HTTP',
            'slug' => 'pillar-esterno-dashboard-http',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);
        ContentCluster::create([
            'name' => 'Percorso Pillar Incoerente Dashboard HTTP',
            'slug' => 'percorso-pillar-incoerente-dashboard-http',
            'is_active' => true,
            'pillar_article_id' => $pillar->id,
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Percorso Pillar Incoerente Dashboard HTTP');
        $response->assertSee('Il pillar assegnato non fa più parte del Percorso.');
    }

    /**
     * Missione 54 (secondo batch autonomo KAIRUS, Fase F — Search
     * Intelligence): PercorsoCoverageAuditService::audit() calcola già
     * paths_with_non_publishable_members, ma nessuna vista lo mostrava
     * mai.
     */
    public function test_editor_sees_a_percorso_with_a_non_publishable_member_rendered_on_the_page(): void
    {
        $editor = $this->editor();
        $member = Article::create([
            'user_id' => $editor->id,
            'title' => 'Membro bozza dashboard HTTP',
            'slug' => 'membro-bozza-dashboard-http',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_DRAFT,
            'read_minutes' => 2,
        ]);
        $cluster = ContentCluster::create(['name' => 'Percorso Membro Bozza Dashboard HTTP', 'slug' => 'percorso-membro-bozza-dashboard-http', 'is_active' => true]);
        $cluster->articles()->attach($member->id, ['position' => 10, 'is_primary' => true]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Percorsi con membri non pubblicabili');
        $response->assertSee('Percorso Membro Bozza Dashboard HTTP');
        $response->assertSee('Membro bozza dashboard HTTP');
        $response->assertSee('Draft');
    }

    /**
     * Missione 53 (secondo batch autonomo KAIRUS, Fase F — Search
     * Intelligence): PercorsoCoverageAuditService::audit() calcola già
     * articles_in_multiple_paths, ma nessuna vista lo mostrava mai —
     * nonostante policy_notes.multiple_paths_are_reported_not_failed lo
     * promettesse esplicitamente.
     */
    public function test_editor_sees_an_article_belonging_to_multiple_percorsi_rendered_on_the_page(): void
    {
        $editor = $this->editor();
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo in più Percorsi dashboard HTTP',
            'slug' => 'articolo-in-piu-percorsi-dashboard-http',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);
        $first = ContentCluster::create(['name' => 'Percorso Multi HTTP Uno', 'slug' => 'percorso-multi-http-uno', 'is_active' => true]);
        $second = ContentCluster::create(['name' => 'Percorso Multi HTTP Due', 'slug' => 'percorso-multi-http-due', 'is_active' => true]);
        $first->articles()->attach($article->id, ['position' => 10, 'is_primary' => true]);
        $second->articles()->attach($article->id, ['position' => 10, 'is_primary' => true]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Contenuti in più Percorsi');
        $response->assertSee('Articolo in più Percorsi dashboard HTTP');
        $response->assertSee(route('admin.articles.edit', $article));
        $response->assertSee('percorso-multi-http-uno');
        $response->assertSee('percorso-multi-http-due');
    }

    /**
     * Missione 36 (secondo batch autonomo KAIRUS, Fase E — Editorial
     * Quality & Readiness): "metadata completeness" — SeoMetadataQualityAuditService
     * calcola già canonical/duplicate-title/duplicate-description (Fase D,
     * missioni precedenti), ma nessun test HTTP aveva mai provato che la
     * riga di violazione comparisse davvero nella sezione "SEO" della
     * pagina reale — solo il livello servizio era coperto.
     */
    public function test_editor_sees_a_seo_violation_row_rendered_in_the_seo_section(): void
    {
        $editor = $this->editor();
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo con canonical rotto dashboard',
            'slug' => 'articolo-canonical-rotto-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
            'canonical_url' => 'not a valid url',
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Articolo con canonical rotto dashboard');
        $response->assertSee(route('admin.articles.edit', $article));
        $response->assertSee('HIGH');
    }

    /**
     * Missione 37 (secondo batch autonomo KAIRUS, Fase E — Editorial
     * Quality & Readiness): "image readiness" — la copertura è già
     * completa e stratificata (ArticleContentHealthService::cover(),
     * SourceImageAttributionHealthService, EditorialQualityChecker
     * CATEGORY_MEDIA), ma nessun test HTTP aveva mai provato che un
     * warning legato all'immagine di copertina comparisse davvero nella
     * sezione "Da sistemare" della pagina reale — solo il livello
     * servizio era coperto (stesso pattern di gap già colmato per
     * Percorsi in Missione 31 e SEO in Missione 36).
     */
    public function test_editor_sees_a_missing_cover_warning_row_rendered_in_the_da_sistemare_section(): void
    {
        $editor = $this->editor();
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo senza copertina dashboard',
            'slug' => 'articolo-senza-copertina-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Articolo senza copertina dashboard');
        $response->assertSee(route('admin.articles.edit', $article));
        $response->assertSee('HIGH');
        $response->assertSee('Copertina');
    }

    /**
     * Missione 38 (secondo batch autonomo KAIRUS, Fase E — Editorial
     * Quality & Readiness): "slug/canonical integrity" — lo slug è già
     * protetto a livello DB (vincolo UNIQUE + Article::uniqueSlug()), ma il
     * canonical override non aveva alcuna verifica né di dominio né di
     * duplicazione tra articoli. Aggiunte entrambe a
     * SeoMetadataQualityAuditService::canonicalCheck()/audit(); questo test
     * prova che un canonical duplicato comparisca davvero, con priorità
     * HIGH, nella sezione "SEO" della pagina reale.
     */
    public function test_editor_sees_a_duplicate_canonical_violation_row_rendered_in_the_seo_section(): void
    {
        $editor = $this->editor();
        $first = Article::create([
            'user_id' => $editor->id,
            'title' => 'Primo articolo canonical duplicato dashboard',
            'slug' => 'primo-canonical-duplicato-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
            'canonical_url' => 'https://kairus.it/articolo/pagina-condivisa-dashboard',
        ]);
        Article::create([
            'user_id' => $editor->id,
            'title' => 'Secondo articolo canonical duplicato dashboard',
            'slug' => 'secondo-canonical-duplicato-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
            'canonical_url' => 'https://kairus.it/articolo/pagina-condivisa-dashboard',
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        $response->assertSee('Primo articolo canonical duplicato dashboard');
        $response->assertSee(route('admin.articles.edit', $first));
        $response->assertSee('URL canonical duplicato tra più articoli.');
        $response->assertSee('HIGH');
    }

    /**
     * Missione 21 (secondo batch autonomo KAIRUS, Fase C — Percorsi
     * Advanced Operations): "publication gap dashboard" — il conteggio
     * dedicato deve comparire sulla pagina reale, non solo nello snapshot
     * del servizio.
     */
    public function test_editor_sees_the_publication_gap_summary_for_a_published_article_stuck_behind_a_gap(): void
    {
        $editor = $this->editor();
        $cluster = ContentCluster::create([
            'name' => 'Percorso Con Gap Dashboard',
            'slug' => 'percorso-con-gap-dashboard',
            'is_active' => true,
        ]);
        $draftGate = Article::create([
            'user_id' => $editor->id,
            'title' => 'Cancello bozza dashboard',
            'slug' => 'cancello-bozza-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_DRAFT,
            'read_minutes' => 2,
        ]);
        $publishedBehindGap = Article::create([
            'user_id' => $editor->id,
            'title' => 'Bloccato dietro il gap dashboard',
            'slug' => 'bloccato-dietro-gap-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);
        DB::table('article_content_cluster')->insert([
            ['content_cluster_id' => $cluster->id, 'article_id' => $draftGate->id, 'position' => 10, 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()],
            ['content_cluster_id' => $cluster->id, 'article_id' => $publishedBehindGap->id, 'position' => 20, 'is_primary' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk()->assertSee('1 articolo pubblicato resta invisibile in 1 Percorso');
    }

    /**
     * Missione 22 (secondo batch autonomo KAIRUS, Fase C — Percorsi
     * Advanced Operations): trovato mentre si costruiva la readiness delle
     * notifiche — Str::plural() pluralizza secondo regole inglesi
     * (aggiunge una "s"), mai testato oltre N=1 nella Missione 21, quindi
     * "2 Percorsi" diventava silenziosamente "2 Percorsos". Corretto in
     * entrambi i punti (qui e nella pagina di modifica del Percorso) con
     * ternari espliciti in italiano; questo test blocca la regressione
     * esercitando davvero il conteggio plurale, non solo N=1.
     */
    public function test_the_publication_gap_summary_uses_correct_italian_plural_forms_above_one(): void
    {
        $editor = $this->editor();

        foreach ([1, 2] as $i) {
            $cluster = ContentCluster::create([
                'name' => "Percorso Con Gap Plurale {$i}",
                'slug' => "percorso-con-gap-plurale-{$i}",
                'is_active' => true,
            ]);
            $draftGate = Article::create([
                'user_id' => $editor->id,
                'title' => "Cancello bozza plurale {$i}",
                'slug' => "cancello-bozza-plurale-{$i}",
                'body' => '<p>Corpo.</p>',
                'excerpt' => 'Estratto.',
                'category' => 'fisica',
                'status' => Article::STATUS_DRAFT,
                'read_minutes' => 2,
            ]);
            $publishedBehindGap = Article::create([
                'user_id' => $editor->id,
                'title' => "Bloccato dietro il gap plurale {$i}",
                'slug' => "bloccato-dietro-gap-plurale-{$i}",
                'body' => '<p>Corpo.</p>',
                'excerpt' => 'Estratto.',
                'category' => 'fisica',
                'status' => Article::STATUS_PUBLISHED,
                'read_minutes' => 2,
                'published_at' => now()->subDay(),
            ]);
            DB::table('article_content_cluster')->insert([
                ['content_cluster_id' => $cluster->id, 'article_id' => $draftGate->id, 'position' => 10, 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()],
                ['content_cluster_id' => $cluster->id, 'article_id' => $publishedBehindGap->id, 'position' => 20, 'is_primary' => false, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk()
            ->assertSee('2 articoli pubblicati restano invisibili in 2 Percorsi, bloccati dietro un gap nel prefisso pubblico.')
            ->assertDontSee('Percorsos', false)
            ->assertDontSee('articolos', false);
    }

    public function test_the_dashboard_route_is_not_reachable_without_authentication_and_is_not_registered_outside_the_editor_gate(): void
    {
        $route = collect(Route::getRoutes())->first(fn ($r) => $r->getName() === 'admin.editorial-operations');

        $this->assertNotNull($route);
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('editor', $route->gatherMiddleware());
        $this->assertStringStartsWith('admin/', $route->uri());
    }

    public function test_the_page_performs_no_mutation_no_matter_how_many_times_it_is_viewed(): void
    {
        $editor = $this->editor();
        $article = Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo invariato dalla dashboard',
            'slug' => 'articolo-invariato-dashboard',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);
        $before = $article->refresh()->getAttributes();

        $this->actingAs($editor)->get(route('admin.editorial-operations'));
        $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $this->assertSame($before, Article::find($article->id)->getAttributes());
    }

    // ── Mission 34 — Browser UX Smoke: Editorial Operations Dashboard ───

    /**
     * Browser-smoke reale (headless Chromium, 1440x900 e 390x844, sia
     * stato vuoto sia popolato con articoli programmati/isolati) non ha
     * trovato alcun difetto visivo o di accessibilità concreto — pagina
     * già corretta su entrambi i viewport. Questo test cristallizza
     * l'unica proprietà strutturale verificata via browser che vale la
     * pena bloccare con una regressione: nessun salto di livello heading
     * (H1 -> H2 per sezione, mai un H3 introdotto senza H2 intermedio),
     * stesso principio già applicato in Missione 33 su /ricerca.
     */
    public function test_the_dashboard_never_skips_a_heading_level_populated_or_empty(): void
    {
        $editor = $this->editor();
        Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo isolato per verifica heading',
            'slug' => 'articolo-isolato-heading-test',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        preg_match_all('/<h([1-6])[\s>]/', $response->getContent(), $matches);
        $levels = array_map('intval', $matches[1]);

        $this->assertNotEmpty($levels);
        $this->assertSame(1, $levels[0], 'La pagina deve avere un solo H1 in apertura.');
        for ($i = 1; $i < count($levels); $i++) {
            $this->assertLessThanOrEqual(
                $levels[$i - 1] + 1,
                $levels[$i],
                'Livelli heading trovati in ordine: '.implode(' -> ', $levels)
            );
        }
    }

    /**
     * Ogni link dentro il contenuto principale della dashboard deve
     * risolvere verso una destinazione reale — mai un href vuoto o "#"
     * (verificato via browser-smoke, cristallizzato qui a livello HTTP).
     */
    public function test_every_link_in_the_dashboard_has_a_real_destination(): void
    {
        $editor = $this->editor();
        Article::create([
            'user_id' => $editor->id,
            'title' => 'Articolo isolato per verifica link',
            'slug' => 'articolo-isolato-link-test',
            'body' => '<p>Corpo.</p>',
            'excerpt' => 'Estratto.',
            'category' => 'fisica',
            'status' => Article::STATUS_PUBLISHED,
            'read_minutes' => 2,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($editor)->get(route('admin.editorial-operations'));

        $response->assertOk();
        // Solo il contenuto principale (dopo <main>), coerente con il
        // browser-smoke che ha ispezionato "main a[href]" — la sidebar
        // admin condivisa non è nello scope di questa missione.
        $mainContent = strstr($response->getContent(), '<main') ?: '';
        preg_match_all('/<a\s[^>]*href="([^"]*)"/', $mainContent, $matches);
        $hrefs = $matches[1];

        $this->assertNotEmpty($hrefs);
        foreach ($hrefs as $href) {
            $this->assertNotSame('', $href, 'Trovato un link con href vuoto.');
            $this->assertNotSame('#', $href, 'Trovato un link con href="#".');
        }
    }
}
