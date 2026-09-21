<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleCoverMetadataTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    private function author(): User
    {
        return User::factory()->create(['role' => 'author']);
    }

    private function publishedArticle(User $author, array $overrides = []): Article
    {
        return Article::create(array_merge([
            'user_id' => $author->id,
            'title' => 'Articolo di prova',
            'slug' => 'articolo-di-prova-'.uniqid(),
            'excerpt' => 'Sommario di prova',
            'body' => 'Corpo articolo di prova.',
            'category' => 'intelligenza-artificiale',
            'cover_image' => 'copertina.jpg',
            'status' => 'published',
            'published_at' => now(),
        ], $overrides));
    }

    public function test_admin_can_create_article_with_full_cover_metadata(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => 'Nuovo articolo con metadati',
            'excerpt' => 'Sommario breve',
            'body' => 'Corpo articolo di prova.',
            'category' => 'intelligenza-artificiale',
            'status' => 'draft',
            'cover_alt' => 'Testo alternativo',
            'cover_caption' => 'Una didascalia',
            'cover_credit' => 'Foto di Mario Rossi',
            'cover_source' => 'NASA',
            'cover_source_url' => 'https://nasa.gov',
            'cover_license' => 'CC BY 4.0',
        ]);

        $response->assertRedirect(route('admin.articles'));

        $article = Article::where('title', 'Nuovo articolo con metadati')->firstOrFail();
        $this->assertSame('Testo alternativo', $article->cover_alt);
        $this->assertSame('Una didascalia', $article->cover_caption);
        $this->assertSame('Foto di Mario Rossi', $article->cover_credit);
        $this->assertSame('NASA', $article->cover_source);
        $this->assertSame('https://nasa.gov', $article->cover_source_url);
        $this->assertSame('CC BY 4.0', $article->cover_license);
    }

    public function test_admin_can_update_cover_metadata(): void
    {
        $editor = $this->editor();
        $article = $this->publishedArticle($editor);

        $response = $this->actingAs($editor)->put(route('admin.articles.update', $article), [
            'title' => $article->title,
            'body' => $article->body,
            'category' => $article->category,
            'status' => $article->status,
            'cover_alt' => 'Alt aggiornato',
            'cover_credit' => 'Credito aggiornato',
        ]);

        $response->assertRedirect(route('admin.articles'));

        $article->refresh();
        $this->assertSame('Alt aggiornato', $article->cover_alt);
        $this->assertSame('Credito aggiornato', $article->cover_credit);
    }

    public function test_cover_source_url_must_be_a_valid_url(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => 'Articolo con URL non valido',
            'body' => 'Corpo articolo.',
            'category' => 'energia',
            'status' => 'draft',
            'cover_source_url' => 'non-una-url',
        ]);

        $response->assertSessionHasErrors('cover_source_url');
        $this->assertDatabaseMissing('articles', ['title' => 'Articolo con URL non valido']);
    }

    public function test_cover_metadata_fields_are_nullable(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => 'Articolo senza metadati copertina',
            'body' => 'Corpo articolo.',
            'category' => 'energia',
            'status' => 'draft',
        ]);

        $response->assertSessionDoesntHaveErrors();

        $article = Article::where('title', 'Articolo senza metadati copertina')->firstOrFail();
        $this->assertNull($article->cover_alt);
        $this->assertNull($article->cover_caption);
        $this->assertNull($article->cover_credit);
        $this->assertNull($article->cover_source);
        $this->assertNull($article->cover_source_url);
        $this->assertNull($article->cover_license);
    }

    public function test_existing_article_without_metadata_stays_backward_compatible(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author);

        $this->assertNull($article->cover_alt);

        $response = $this->get(route('articolo', $article->slug));
        $response->assertOk();
        $response->assertSee($article->title, false);
    }

    public function test_public_view_renders_custom_alt_text(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, [
            'cover_alt' => 'Un microscopio elettronico in laboratorio',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('alt="Un microscopio elettronico in laboratorio"', false);
    }

    public function test_public_view_falls_back_to_title_when_cover_alt_is_empty(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, [
            'title' => 'Titolo usato come fallback alt',
            'cover_alt' => null,
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('alt="Titolo usato come fallback alt"', false);
    }

    public function test_public_view_shows_caption_and_credit_only_when_present(): void
    {
        $author = $this->author();

        $withoutMeta = $this->publishedArticle($author, ['title' => 'Senza metadati copertina']);
        $response = $this->get(route('articolo', $withoutMeta->slug));
        $response->assertOk();
        $response->assertDontSee('<figcaption>', false);

        $withMeta = $this->publishedArticle($author, [
            'title' => 'Con metadati copertina',
            'cover_caption' => 'Vista al microscopio di una cellula',
            'cover_credit' => 'Foto di Jane Doe',
            'cover_source' => 'Wikimedia Commons',
            'cover_source_url' => 'https://commons.wikimedia.org/example',
            'cover_license' => 'CC BY-SA 4.0',
        ]);
        $response = $this->get(route('articolo', $withMeta->slug));
        $response->assertOk();
        $response->assertSee('Vista al microscopio di una cellula', false);
        $response->assertSee('Foto di Jane Doe', false);
        $response->assertSee('Wikimedia Commons', false);
        $response->assertSee('CC BY-SA 4.0', false);
        $response->assertSee('rel="noopener noreferrer"', false);
    }

    /**
     * Cantiere 97 (100 cantieri Kairus). I test unitari
     * (ArticleBodyImageServiceTest) coprono il servizio in isolamento —
     * qui si verifica invece che articolo.blade.php lo invochi davvero
     * (applyMediaAttribution() dopo applyLazyLoading()): un'immagine nel
     * CORPO (non la cover) che corrisponde a un record della Libreria
     * media con credito compilato deve mostrare quel credito sulla
     * pagina pubblica renderizzata.
     */
    public function test_public_view_shows_credit_for_a_body_image_from_the_media_library(): void
    {
        $author = $this->author();
        Media::create([
            'user_id' => $author->id,
            'filename' => 'nel-corpo.jpg',
            'disk_name' => 'articles/body/nel-corpo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 4321,
            'credit' => 'Credito Libreria Media',
        ]);

        $article = $this->publishedArticle($author, [
            'body' => '<p>Testo prima.</p><img src="/assets/img/articles/body/nel-corpo.jpg" alt="Nel corpo"><p>Testo dopo.</p>',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('<figure class="kairus-inline-media">', false);
        $response->assertSee('Credito: Credito Libreria Media', false);
    }

    /**
     * Cantiere 97 (100 cantieri Kairus). L'hero articolo (la superficie
     * immagine a più traffico del sito) non aveva alcun fallback lato
     * client se cover_image punta a un file mancante/danneggiato su disco
     * — a differenza dell'hero categoria, che lo ha già. Il null-coalesce
     * lato server ($cover = ... ?? 'hero-placeholder.svg' in
     * articolo.blade.php) copre solo cover_image NULL/vuoto, mai questo
     * caso.
     *
     * Trovato in review (Codex, P2): l'onerror sull'hero corregge solo lo
     * sfondo — x-media.image-viewer (il pulsante "Visualizza immagine
     * completa") apriva comunque un dialog con la stessa immagine rotta.
     * Corretto passando lo stesso :onerrorSrc anche al componente (nuovo
     * prop opzionale, mai una verifica is_file() lato server — avrebbe
     * nascosto il pulsante anche nei fixture di test esistenti, che
     * referenziano di proposito nomi file mai creati su disco): qui si
     * verifica che il prefisso condiviso (lo swap del src) compaia
     * ESATTAMENTE due volte, una per ciascuna <img>, non genericamente
     * "almeno una". Solo il prefisso, non l'intero attributo: il dialog
     * (round 5, Codex P2) estende il proprio onerror per nascondere anche
     * .media-viewer__facts, quindi non termina piu' con lo stesso `';"`
     * immediato dell'hero — vedi test dedicato in MediaImageViewerTest.
     */
    public function test_public_view_hero_has_an_onerror_fallback_to_the_placeholder(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, ['cover_image' => 'copertina.jpg']);

        $response = $this->get(route('articolo', $article->slug));
        $response->assertOk();
        $content = $response->getContent();
        $placeholder = asset('assets/img/hero-placeholder.svg');

        // Hero (x-responsive-image): pulisce anche srcset (round 14, se
        // mai presente per questa cover) e imposta il marker persistente
        // this.dataset.loadFailed, entrambi PRIMA dello swap (round 13) —
        // vedi test dedicati sul perche'.
        $response->assertSee(
            'onerror="this.onerror=null;this.removeAttribute(\'srcset\');this.dataset.loadFailed=\'1\';this.src=\''.$placeholder.'\';"',
            false
        );

        // Dialog (x-media.image-viewer): stesso placeholder ma senza il
        // marker ne' la pulizia di srcset (non ne emette mai uno) —
        // nasconde invece .media-viewer__facts, verificato a parte in
        // MediaImageViewerTest. Il prefisso "semplice" (senza
        // removeAttribute/dataset.loadFailed) ora compare esattamente una
        // volta, solo per il dialog: l'hero non lo contiene piu' come
        // sottostringa contigua da quando vi si inseriscono quei passaggi.
        $this->assertSame(
            1,
            substr_count($content, 'onerror="this.onerror=null;this.src=\''.$placeholder.'\';'),
            'Atteso esattamente un onerror col prefisso "semplice": solo il dialog, non piu\' l\'hero.'
        );
    }

    /**
     * Cantiere 97 (100 cantieri Kairus). Trovato in review (Codex, P2,
     * nona occorrenza): quando l'hero cade sul placeholder, il pannello
     * "Informazioni sull'immagine" (<details id="cover-info-panel"> in
     * articles/partials/body.blade.php) — un contenitore SEPARATO,
     * sempre visibile, non dentro il dialog — restava invariato: continuava
     * ad attribuire il placeholder al fotografo/licenza della copertina
     * originale. Un listener nativo sull'evento 'error' dell'<img> hero
     * (id="article-hero-cover") deve nascondere quel pannello, se presente.
     */
    public function test_cover_info_panel_gets_hidden_when_the_hero_image_fails_to_load(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, [
            'cover_image' => 'copertina.jpg',
            'cover_credit' => 'Foto di Mario Rossi',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertOk();
        $response->assertSee('id="article-hero-cover"', false);
        $response->assertSee('id="cover-info-panel"', false);
        $response->assertSee(
            "document.getElementById('article-hero-cover')",
            false
        );
        $response->assertSee(
            "document.getElementById('cover-info-panel')",
            false
        );
        $response->assertSee('info.hidden = true', false);
    }

    /**
     * Trovato da Codex (P2, decima occorrenza): il fix sopra risolveva
     * #cover-info-panel SUBITO, ma quello script viene eseguito mentre il
     * browser sta ancora analizzando l'hero — articolo.blade.php include
     * body.blade.php (dove vive quel pannello) solo piu' avanti nello
     * stesso documento: il lookup risolveva sempre null, e la condizione
     * impediva la registrazione stessa del listener. Il lookup deve stare
     * DENTRO una funzione di riconciliazione richiamata dal callback
     * dell'evento 'error', mai risolto prima che l'evento scatti.
     */
    public function test_cover_info_panel_lookup_happens_inside_a_reconcile_function_not_before(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, [
            'cover_image' => 'copertina.jpg',
            'cover_credit' => 'Foto di Mario Rossi',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $this->assertMatchesRegularExpression(
            "/function reconcile\(\)\s*\{[\s\S]*?document\.getElementById\('cover-info-panel'\)[\s\S]*?\}/",
            $response->getContent()
        );
        // Round 13: il listener passa reconcile() direttamente (nessun
        // wrapper anonimo, nessuna variabile 'failed' intermedia) — vedi
        // test dedicato sul marker persistente.
        $this->assertMatchesRegularExpression(
            "/addEventListener\('error', reconcile\);/",
            $response->getContent()
        );
    }

    /**
     * Trovato da Codex (P2, undicesima occorrenza): spostare il lookup
     * dentro il callback riduce ma non elimina la corsa — l'<img> hero e'
     * eager e ad alta priorita', un fallimento rapido puo' scattare PRIMA
     * che il parser HTML abbia finito di analizzare il resto del
     * documento (dove vive il pannello), non solo prima di questo
     * script. Un secondo tentativo di riconciliazione deve scattare su
     * DOMContentLoaded (garantito dopo che l'intero documento e' stato
     * analizzato), per coprire anche questo ordine.
     */
    public function test_reconciliation_also_retries_on_domcontentloaded(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, [
            'cover_image' => 'copertina.jpg',
            'cover_credit' => 'Foto di Mario Rossi',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $response->assertSee(
            "document.addEventListener('DOMContentLoaded', reconcile)",
            false
        );
    }

    /**
     * Trovato da Codex (P2, dodicesima occorrenza): un fallimento
     * sufficientemente rapido puo' scattare PRIMA che lo script di
     * riconciliazione — pochi byte dopo l'<img> nello stesso documento —
     * venga eseguito e registri il listener 'error': quell'evento e'
     * gia' passato, nessun listener lo avrebbe intercettato. reconcile()
     * viene quindi invocata anche subito dopo la registrazione del
     * listener, non solo dall'evento stesso.
     */
    public function test_reconciliation_also_runs_immediately_after_registering_the_listener(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, [
            'cover_image' => 'copertina.jpg',
            'cover_credit' => 'Foto di Mario Rossi',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $this->assertMatchesRegularExpression(
            "/addEventListener\('error', reconcile\);\s*reconcile\(\);/",
            $response->getContent()
        );
    }

    /**
     * Trovato da Codex (P2, tredicesima occorrenza): il tentativo del
     * round 12 (img.complete + naturalWidth === 0, subito dopo la
     * registrazione del listener) si basava su uno stato che lo stesso
     * onerror di x-responsive-image invalida: quell'handler sostituisce
     * gia' this.src col placeholder PRIMA che questo script possa
     * controllare naturalWidth — una volta che il placeholder ha finito
     * di caricare, naturalWidth torna "riuscito" (e' un'immagine
     * valida), cancellando l'unico segnale su cui il round 12 si
     * basava. Il fix corretto non deduce il fallimento da uno stato
     * mutabile, ma legge un marker persistente (this.dataset.loadFailed)
     * impostato dall'onerror stesso PRIMA di quello swap.
     */
    public function test_reconciliation_reads_a_persistent_marker_set_before_the_placeholder_swap(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, [
            'cover_image' => 'copertina.jpg',
            'cover_credit' => 'Foto di Mario Rossi',
        ]);

        $response = $this->get(route('articolo', $article->slug));
        $content = $response->getContent();

        // Il marker viene impostato dall'onerror di x-responsive-image
        // PRIMA dello swap del src, non dopo.
        $this->assertMatchesRegularExpression(
            '/onerror="this\.onerror=null;this\.removeAttribute\(\'srcset\'\);this\.dataset\.loadFailed=\'1\';this\.src=/',
            $content
        );

        // reconcile() legge quello stesso marker, non complete/naturalWidth.
        $this->assertMatchesRegularExpression(
            "/function reconcile\(\)\s*\{\s*if \(img\.dataset\.loadFailed !== '1'\)/",
            $content
        );
    }

    /**
     * Trovato da Codex (P2, quattordicesima occorrenza): quando la cover
     * ha varianti reali (srcset popolato), il browser continua a
     * preferirne le candidate anche dopo che l'onerror riassegna
     * this.src — per specifica, src e' usato come fallback solo se
     * srcset e' assente o non produce alcuna candidata utilizzabile. Se
     * le candidate di srcset sono tutte rotte (stessa causa del
     * fallimento originale), il placeholder non veniva mai mostrato:
     * this.onerror=null impediva anche un secondo tentativo.
     */
    public function test_hero_onerror_clears_srcset_before_falling_back_to_the_placeholder(): void
    {
        $author = $this->author();
        $article = $this->publishedArticle($author, [
            'cover_image' => 'copertina.jpg',
        ]);

        $response = $this->get(route('articolo', $article->slug));

        $this->assertMatchesRegularExpression(
            '/onerror="this\.onerror=null;this\.removeAttribute\(\'srcset\'\);/',
            $response->getContent()
        );
    }
}
