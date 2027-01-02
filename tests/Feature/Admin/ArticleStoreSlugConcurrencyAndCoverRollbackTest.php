<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\UsesIsolatedPublicPath;
use Tests\TestCase;

/**
 * S10 — test di INTEGRAZIONE per Admin\ArticleController::store(): copre il
 * comportamento COMBINATO introdotto separatamente da #221 (retry-una-sola-
 * volta su UniqueConstraintViolationException, S6 FASE 4) e #224 (rollback
 * della copertina appena caricata se Article::create() fallisce, S9), che i
 * test originali delle due PR non esercitano insieme: nessuno dei due upload
 * una copertina durante una vera collisione di slug.
 *
 * La riga concorrente viene preparata prima della richiesta, fuori dalla
 * transazione di salvataggio del controller. Il listener creating usa quello
 * slug per simululare uno slug divenuto obsoleto dopo la sua selezione.
 * La collisione viene rilevata dal vincolo UNIQUE del database.
 */
class ArticleStoreSlugConcurrencyAndCoverRollbackTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedPublicPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIsolatedPublicPath();
    }

    protected function tearDown(): void
    {
        $this->tearDownIsolatedPublicPath();
        parent::tearDown();
    }

    private function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    private function articlePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Articolo con copertina',
            'excerpt' => 'Sommario di prova',
            'body' => 'Corpo articolo di prova.',
            'category' => 'energia',
            'status' => 'draft',
        ], $overrides);
    }

    private function insertCompetingArticleRow(int $userId, string $title, string $slug, string $category): void
    {
        DB::table('articles')->insert([
            'user_id' => $userId,
            'title' => $title,
            'slug' => $slug,
            'excerpt' => 'Riga concorrente inserita per simulare una vera race sullo slug.',
            'body' => '<p>Riga concorrente.</p>',
            'category' => $category,
            'status' => Article::STATUS_DRAFT,
            'featured' => false,
            'read_minutes' => 1,
            'views' => 0,
            'verification_status' => 'unverified',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // Invarianti 1 + 2 + 5 combinate: una collisione reale sullo slug (non solo
    // simulata a livello di SELECT) deve ancora attivare il retry di #221 (mai un
    // 500), e la copertina appena caricata nella stessa richiesta — che alla
    // fine VIENE creata con successo dopo il retry — non deve mai essere
    // ripulita: la protezione di #224 scatta solo su un fallimento definitivo,
    // non su un retry riuscito.
    public function test_a_real_slug_collision_retries_transparently_and_keeps_the_uploaded_cover(): void
    {
        $editor = $this->editor();
        $newCover = UploadedFile::fake()->image('nuova-store.jpg', 800, 600);

        $collisionSlug = 'titolo-in-collisione-reale';
        $this->insertCompetingArticleRow($editor->id, 'Riga concorrente', $collisionSlug, 'energia');

        $attempts = 0;
        Article::creating(function (Article $model) use (&$attempts, $collisionSlug) {
            if (++$attempts === 1) {
                $model->slug = $collisionSlug;
            }
        });

        $response = $this->actingAs($editor)->post(route('admin.articles.store'), $this->articlePayload([
            'title' => 'Titolo in collisione reale',
            'cover_image_upload' => $newCover,
        ]));

        $response->assertRedirect(route('admin.articles'));
        $this->assertNotSame(500, $response->getStatusCode(), 'Una collisione reale sullo slug ha prodotto un 500 non gestito.');

        $realArticle = Article::where('title', 'Titolo in collisione reale')
            ->whereNotNull('cover_image')
            ->first();

        $this->assertNotNull($realArticle, 'Il retry dopo la collisione avrebbe dovuto comunque creare il vero articolo.');
        $this->assertSame(2, $attempts);
        $this->assertSame($collisionSlug.'-2', $realArticle->slug);
        $this->assertDatabaseHas('articles', ['slug' => $collisionSlug, 'title' => 'Riga concorrente']);

        // La copertina della richiesta riuscita (dopo retry) NON deve essere
        // stata ripulita: sopravvive live, referenziata, e con la sua riga
        // Media, esattamente come un upload andato a buon fine.
        $this->assertFileExists(public_path('assets/img/'.$realArticle->cover_image));
        $this->assertNotNull(
            Media::where('disk_name', $realArticle->cover_image)->first(),
            'La copertina di un articolo creato con successo dopo il retry deve restare registrata in Libreria media.'
        );
    }

    // Invarianti 2 + 3 + 4: se anche il retry (l'unico concesso da #221) urta di
    // nuovo contro il vincolo UNIQUE, l'eccezione deve propagare oltre il blocco
    // interno — e a quel punto la protezione di #224 deve ripulire la copertina
    // appena caricata in QUESTA richiesta, senza toccare nient'altro.
    public function test_when_the_single_retry_also_collides_the_new_cover_is_rolled_back(): void
    {
        $editor = $this->editor();
        $newCover = UploadedFile::fake()->image('fallita-store.jpg', 800, 600);

        $collisionSlug = 'titolo-sempre-in-collisione';
        $this->insertCompetingArticleRow($editor->id, 'Riga concorrente', $collisionSlug, 'energia');

        $attempts = 0;
        Article::creating(function (Article $model) use (&$attempts, $collisionSlug) {
            $attempts++;
            $model->slug = $collisionSlug;
        });

        $response = $this->actingAs($editor)->post(route('admin.articles.store'), $this->articlePayload([
            'title' => 'Titolo sempre in collisione',
            'cover_image_upload' => $newCover,
        ]));

        // La doppia collisione (prima INSERT + retry) supera il singolo retry
        // che #221 concede deliberatamente: qui un errore che raggiunge
        // l'handler globale e' l'esito ATTESO (mai un retry-loop illimitato),
        // cio' che conta e' che il rollback della copertina sia comunque
        // avvenuto prima che l'eccezione risalisse.
        $response->assertServerError();

        $this->assertSame(2, $attempts);
        $this->assertDatabaseMissing('articles', ['title' => 'Titolo sempre in collisione']);
        $this->assertDatabaseHas('articles', ['slug' => $collisionSlug, 'title' => 'Riga concorrente']);

        // Senza la pulizia, il file e la riga Media della copertina caricata in
        // questa richiesta sopravvivrebbero orfani, live e pubblicamente
        // raggiungibili, senza che alcun articolo li referenzi mai.
        $this->assertSame(0, Media::where('filename', 'fallita-store.jpg')->count());
        $this->assertSame([], glob(public_path('assets/img/*.webp')) ?: []);
    }

    // Invariante 3: una copertina preesistente e valida (scelta dalla libreria
    // media, non un nuovo upload) non deve mai essere toccata dal rollback,
    // nemmeno quando la stessa richiesta urta comunque contro una collisione
    // di slug che poi fallisce definitivamente.
    public function test_an_existing_library_cover_survives_a_definitive_slug_collision_failure(): void
    {
        $editor = $this->editor();

        $libraryMedia = Media::create([
            'user_id' => $editor->id,
            'filename' => 'esistente.jpg',
            'disk_name' => 'esistente-'.uniqid('', true).'.webp',
            'mime_type' => 'image/webp',
            'size' => 1234,
        ]);

        $absoluteLibraryPath = public_path('assets/img/'.$libraryMedia->disk_name);
        @mkdir(dirname($absoluteLibraryPath), 0777, true);
        file_put_contents($absoluteLibraryPath, 'contenuto fittizio');

        $collisionSlug = 'titolo-con-copertina-esistente-in-collisione';
        $this->insertCompetingArticleRow($editor->id, 'Riga concorrente', $collisionSlug, 'energia');

        $attempts = 0;
        Article::creating(function (Article $model) use (&$attempts, $collisionSlug) {
            $attempts++;
            $model->slug = $collisionSlug;
        });

        // atteso: nessuna copertina nuova e' stata caricata in questa
        // richiesta, quindi $newCoverWasUploaded resta false e il ramo di
        // pulizia di #224 non deve nemmeno tentare di toccare questo asset —
        // indipendentemente dal fatto che la doppia collisione sullo slug
        // faccia comunque fallire definitivamente la richiesta.
        $this->actingAs($editor)->post(route('admin.articles.store'), $this->articlePayload([
            'title' => 'Titolo con copertina esistente in collisione',
            'cover_image' => $libraryMedia->disk_name,
        ]));

        $this->assertSame(2, $attempts);
        $this->assertDatabaseMissing('articles', ['title' => 'Titolo con copertina esistente in collisione']);
        $this->assertFileExists($absoluteLibraryPath, 'Una copertina preesistente scelta dalla libreria non deve mai essere cancellata da un fallimento di Article::create().');
        $this->assertNotNull(Media::find($libraryMedia->id), 'La riga Media di una copertina preesistente non deve mai essere ritirata da un fallimento non correlato.');
    }
}
