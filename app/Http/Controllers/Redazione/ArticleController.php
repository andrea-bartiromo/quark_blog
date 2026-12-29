<?php

namespace App\Http\Controllers\Redazione;

use App\Http\Controllers\Controller;
use App\Http\Requests\Redazione\StoreArticleRequest;
use App\Http\Requests\Redazione\UpdateArticleRequest;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Services\ArticleBodySanitizer;
use App\Services\ArticleLinkSuggestionService;
use App\Services\ArticleRevisionService;
use App\Services\CoverAttribution;
use App\Services\ImageService;
use App\Services\MediaRetirementService;
use App\Services\MediaService;
use App\Services\PublicMediaSyncService;
use App\Services\ResponsiveImageVariantService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

class ArticleController extends Controller
{
    public function __construct(
        private readonly ImageService $imageService,
        private readonly MediaService $mediaService,
        private readonly PublicMediaSyncService $publicMediaSync,
        private readonly ArticleLinkSuggestionService $linkSuggestionService,
        private readonly MediaRetirementService $mediaRetirementService,
        private readonly ArticleBodySanitizer $bodySanitizer,
        private readonly ResponsiveImageVariantService $responsiveImageVariants,
        private readonly ArticleRevisionService $revisionService,
    ) {}

    public function index()
    {
        $articles = Article::where('user_id', auth()->id())
            ->orderByDesc('updated_at')
            ->paginate(20);

        return view('redazione.articles', compact('articles'));
    }

    public function create()
    {
        // Stessa fonte di Admin\ArticleController (Category::options()):
        // le categorie DB realmente attive, non lo snapshot statico di
        // config('laboratorio.categories') — vedi StoreArticleRequest per
        // il motivo del disallineamento che questo risolve.
        $categories = Category::options();

        return view('redazione.article-form', compact('categories'));
    }

    public function store(StoreArticleRequest $request)
    {
        $data = $request->validated();

        // S7 CONFIRMED — StoreArticleRequest valida 'body' solo come
        // 'required': un ruolo 'author' (meno fidato di editor/admin, vedi
        // il gate di revisione sotto) poteva inviare <script>/onerror/...
        // che sopravvivevano fino alla pagina pubblica una volta approvati
        // (Admin\ReviewController::approve() non tocca mai `body`) — vedi
        // ArticleBodySanitizerTest e ArticleBodyStoredXssTest.
        $data['body'] = $this->bodySanitizer->sanitize($data['body']);

        if (
            $request->hasFile('cover_image_upload')
            && $request->file('cover_image_upload')->isValid()
        ) {
            $file = $request->file('cover_image_upload');

            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();

            $ext = $this->imageService->safeExtension($file);

            $diskName = $this->imageService->buildFileName(
                $file,
                $ext,
                now()->format('YmdHis').'-'.Str::random(6)
            );

            $fullPath = $this->imageService->upload(
                $file,
                public_path('assets/img'),
                $diskName
            );

            /*
             * FASE 5 (missione WebP): un nuovo upload JPG/PNG viene
             * convertito automaticamente in WebP. Se non si applica (gia'
             * WebP) o fallisce, si ricade sulla ricodifica/ottimizzazione
             * nello stesso formato.
             */
            $webpApplied = false;

            if (config('media.auto_webp_on_upload', true)) {
                $conversion = $this->imageService->autoConvertToWebpIfEligible(
                    $fullPath,
                    $ext,
                    (int) config('media.webp_quality', 82),
                    (int) config('media.webp_max_width', 1600)
                );

                $webpApplied = $conversion['webp_applied'];

                if ($webpApplied) {
                    $fullPath = $conversion['full_path'];
                    $ext = $conversion['ext'];
                    $mimeType = $conversion['mime_type'];
                    $diskName = $this->imageService->changeExtension($diskName, 'webp');
                }
            }

            if (! $webpApplied) {
                $this->imageService->resizeAndCompress(
                    $fullPath,
                    $ext,
                    1600,
                    [
                        'jpg' => 82,
                        'png' => 7,
                        'webp' => 82,
                    ],
                    preserveTransparency: true,
                    alwaysReencode: true,
                    logErrors: true
                );
            }

            try {
                $this->publicMediaSync->create($fullPath, $diskName);
            } catch (RuntimeException $exception) {
                $this->publicMediaSync->cleanupAfterFailedCreate($fullPath);
                report($exception);

                return back()
                    ->withInput()
                    ->withErrors(['cover_image_upload' => 'Impossibile pubblicare la nuova copertina. Riprova o contatta l\'assistenza.']);
            }

            /*
             * FASE 5 (missione S2 responsive images): accessoria e
             * best-effort, mai bloccante per la pubblicazione della
             * copertina principale.
             */
            $this->responsiveImageVariants->generateForUpload($fullPath, $diskName);

            $this->mediaService->register(
                $request->user(),
                $originalName,
                $diskName,
                $mimeType,
                filesize($fullPath) ?: 0
            );

            $data['cover_image'] = $diskName;
        }

        $article = DB::transaction(function () use ($data, $request) {
            $data = app(CoverAttribution::class)->fill($data, uploaded: $request->hasFile('cover_image_upload'));

            return Article::create([
                'user_id' => auth()->id(),
                'title' => $data['title'],
                'slug' => Str::slug($data['title']).'-'.time(),
                'excerpt' => $data['excerpt'] ?? null,
                'body' => $data['body'],
                'category' => $data['category'],
                'cover_image' => $data['cover_image'] ?? null,
                'cover_alt' => $data['cover_alt'] ?? null,
                'cover_caption' => $data['cover_caption'] ?? null,
                'cover_credit' => $data['cover_credit'] ?? null,
                'cover_source' => $data['cover_source'] ?? null,
                'cover_source_url' => $data['cover_source_url'] ?? null,
                'cover_license' => $data['cover_license'] ?? null,
                'status' => 'review',
                'read_minutes' => Article::calculateReadMinutes($data['body']),
                'verification_status' => 'unverified',
                'published_at' => now(),
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'canonical_url' => $data['canonical_url'] ?? null,
                'robots' => $data['robots'] ?? null,
                'og_title' => $data['og_title'] ?? null,
                'og_description' => $data['og_description'] ?? null,
                'og_image' => $data['og_image'] ?? null,
                'twitter_title' => $data['twitter_title'] ?? null,
                'twitter_description' => $data['twitter_description'] ?? null,
                'twitter_image' => $data['twitter_image'] ?? null,
            ]);
        });

        $this->notifyEditor($article);

        ActivityLog::record(
            'Articolo inviato in revisione',
            'article',
            $article->id,
            $article->title
        );

        return redirect()
            ->route('redazione.articles')
            ->with([
                'success' => 'Articolo inviato in revisione. L\'editor ti contatterà presto.',
                // EDITORIAL RESILIENCE: marcatore dedicato — vedi il
                // commento in Admin\ArticleController::store().
                'kairus_draft_cleanup_context' => 'new',
            ]);
    }

    public function edit(Article $article)
    {
        if ($article->user_id !== auth()->id()) {
            abort(403);
        }

        if ($article->status === 'published') {
            return redirect()
                ->route('redazione.articles')
                ->with(
                    'error',
                    'Gli articoli pubblicati non possono essere modificati. Contatta l\'editor.'
                );
        }

        $categories = Category::options();

        $linkSuggestions = $article->proposedLinkSuggestions();

        return view(
            'redazione.article-form',
            compact('article', 'categories', 'linkSuggestions')
        );
    }

    public function update(
        UpdateArticleRequest $request,
        Article $article
    ) {
        $data = $request->validated();

        // S7 CONFIRMED — stessa sanificazione di store(), vedi il suo commento.
        $data['body'] = $this->bodySanitizer->sanitize($data['body']);

        // Codex (PR #165, round 19): usato dal catch della transazione sotto per
        // decidere se $data['cover_image'] sia davvero un disk_name appena generato da
        // questa richiesta (sicuro da ritirare in caso di rollback) o un valore già
        // esistente arrivato da $request->validated() (copertina invariata, o scelta
        // dalla libreria media) — vedi commento sul catch.
        $newCoverWasUploaded = $request->hasFile('cover_image_upload')
            && $request->file('cover_image_upload')->isValid();

        if ($newCoverWasUploaded) {
            $file = $request->file('cover_image_upload');

            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();

            $ext = $this->imageService->safeExtension($file);

            $diskName = $this->imageService->buildFileName(
                $file,
                $ext,
                now()->format('YmdHis').'-'.Str::random(6)
            );

            $fullPath = $this->imageService->upload(
                $file,
                public_path('assets/img'),
                $diskName
            );

            /*
             * FASE 5 (missione WebP): un nuovo upload JPG/PNG viene
             * convertito automaticamente in WebP. Se non si applica (gia'
             * WebP) o fallisce, si ricade sulla ricodifica/ottimizzazione
             * nello stesso formato.
             */
            $webpApplied = false;

            if (config('media.auto_webp_on_upload', true)) {
                $conversion = $this->imageService->autoConvertToWebpIfEligible(
                    $fullPath,
                    $ext,
                    (int) config('media.webp_quality', 82),
                    (int) config('media.webp_max_width', 1600)
                );

                $webpApplied = $conversion['webp_applied'];

                if ($webpApplied) {
                    $fullPath = $conversion['full_path'];
                    $ext = $conversion['ext'];
                    $mimeType = $conversion['mime_type'];
                    $diskName = $this->imageService->changeExtension($diskName, 'webp');
                }
            }

            if (! $webpApplied) {
                $this->imageService->resizeAndCompress(
                    $fullPath,
                    $ext,
                    1600,
                    [
                        'jpg' => 82,
                        'png' => 7,
                        'webp' => 82,
                    ],
                    preserveTransparency: true,
                    alwaysReencode: true,
                    logErrors: true
                );
            }

            try {
                $this->publicMediaSync->create($fullPath, $diskName);
            } catch (RuntimeException $exception) {
                $this->publicMediaSync->cleanupAfterFailedCreate($fullPath);
                report($exception);

                return back()
                    ->withInput()
                    ->withErrors(['cover_image_upload' => 'Impossibile pubblicare la nuova copertina. Riprova o contatta l\'assistenza.']);
            }

            /*
             * FASE 5 (missione S2 responsive images): accessoria e
             * best-effort, mai bloccante per la pubblicazione della
             * copertina principale.
             */
            $this->responsiveImageVariants->generateForUpload($fullPath, $diskName);

            $this->mediaService->register(
                $request->user(),
                $originalName,
                $diskName,
                $mimeType,
                filesize($fullPath) ?: 0
            );

            $data['cover_image'] = $diskName;
        }

        try {
            // Codex (PR #165, P2 round 9): stessa atomicità richiesta lato
            // Admin — il salvataggio dell'articolo e la revalidazione/pulizia
            // dei suggerimenti applicati (che può a sua volta risalvare il
            // body se un link non è più sicuro) devono avvenire insieme, non
            // in due update() indipendenti.
            DB::transaction(function () use ($article, $data, $request) {
                $lockedArticle = Article::query()
                    ->whereKey($article->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $data = app(CoverAttribution::class)->fill($data, $lockedArticle, $request->hasFile('cover_image_upload'));

                // EDITORIAL SAFETY: snapshot dello stato ATTUALE prima di
                // applicare la modifica — stesso motivo di
                // Admin\ArticleController::update(), vedi ArticleRevisionService.
                $this->revisionService->recordIfChanged($lockedArticle, [
                    'title' => $data['title'],
                    'excerpt' => $data['excerpt'] ?? null,
                    'body' => $data['body'],
                    'category' => $data['category'],
                    'status' => 'review',
                ], $request->user());

                $lockedArticle->update([
                    'title' => $data['title'],
                    'excerpt' => $data['excerpt'] ?? null,
                    'body' => $data['body'],
                    'category' => $data['category'],
                    'cover_image' => $data['cover_image']
                        ?? $lockedArticle->cover_image,
                    'cover_alt' => $data['cover_alt'] ?? null,
                    'cover_caption' => $data['cover_caption'] ?? null,
                    'cover_credit' => $data['cover_credit'] ?? null,
                    'cover_source' => $data['cover_source'] ?? null,
                    'cover_source_url' => $data['cover_source_url'] ?? null,
                    'cover_license' => $data['cover_license'] ?? null,
                    'status' => 'review',
                    'read_minutes' => Article::calculateReadMinutes($data['body']),
                    'seo_title' => $data['seo_title'] ?? null,
                    'seo_description' => $data['seo_description'] ?? null,
                    'canonical_url' => $data['canonical_url'] ?? null,
                    'robots' => $data['robots'] ?? null,
                    'og_title' => $data['og_title'] ?? null,
                    'og_description' => $data['og_description'] ?? null,
                    'og_image' => $data['og_image'] ?? null,
                    'twitter_title' => $data['twitter_title'] ?? null,
                    'twitter_description' => $data['twitter_description'] ?? null,
                    'twitter_image' => $data['twitter_image'] ?? null,
                ]);

                $this->linkSuggestionService->markAccepted(
                    $lockedArticle,
                    (array) $request->input('applied_link_suggestions', []),
                    $request->user()->id
                );
            });
        } catch (\Throwable $exception) {
            // Codex (PR #165, round 18): stessa pulizia richiesta lato
            // Admin — il caricamento della nuova copertina (e la sua
            // registrazione Media) avviene PRIMA di questa transazione, e
            // un suo fallimento non annulla quei side effect già scritti.
            //
            // Codex (PR #165, round 19): $newCoverWasUploaded, non
            // array_key_exists() da solo — vedi commento sulla sua
            // definizione sopra.
            if ($newCoverWasUploaded && array_key_exists('cover_image', $data)) {
                $this->mediaRetirementService->retireIfUnused(
                    $data['cover_image'],
                    'article_update_transaction_rolled_back'
                );
            }

            Log::error('Salvataggio articolo redazione annullato.', [
                'article_id' => $article->getKey(),
                'error_class' => $exception::class,
                'error_code' => (string) $exception->getCode(),
                'error_origin' => basename($exception->getFile()).':'.$exception->getLine(),
                'incident_id' => (string) Str::uuid(),
            ]);

            return back()
                ->withInput()
                ->withErrors(['save' => 'Non è stato possibile salvare l’articolo. Nessuna modifica è stata applicata: riprova.']);
        }

        $article->refresh();

        $this->notifyEditor($article, true);

        ActivityLog::record(
            'Articolo modificato e inviato in revisione',
            'article',
            $article->id,
            $article->title
        );

        return redirect()
            ->route('redazione.articles')
            ->with([
                'success' => 'Articolo aggiornato e rimandato in revisione.',
                // EDITORIAL RESILIENCE: stesso motivo di
                // Admin\ArticleController::update() — vedi il suo commento.
                'kairus_draft_cleanup_context' => (string) $article->id,
            ]);
    }

    public function destroy(Article $article)
    {
        if ($article->user_id !== auth()->id()) {
            abort(403);
        }

        if ($article->status === 'published') {
            abort(403);
        }

        $article->delete();

        return redirect()
            ->route('redazione.articles')
            ->with('success', 'Articolo eliminato.');
    }

    private function notifyEditor(
        Article $article,
        bool $isUpdate = false
    ): void {
        try {
            $editorEmail = User::whereIn(
                'role',
                ['editor', 'admin']
            )->value('email');

            if (! $editorEmail) {
                return;
            }

            $subject = $isUpdate
                ? '✏️ Articolo modificato — in attesa di revisione'
                : '📝 Nuovo articolo da revisionare — Kairus';

            $reviewUrl = route(
                'admin.articles.edit',
                $article
            );

            $author = auth()->user()->name;
            $category = config(
                'laboratorio.categories.'.$article->category
            );

            Mail::send(
                [],
                [],
                function ($message) use (
                    $editorEmail,
                    $article,
                    $subject,
                    $reviewUrl,
                    $author,
                    $category,
                    $isUpdate
                ) {
                    $message
                        ->to($editorEmail)
                        ->subject($subject)
                        ->html("
                            <div style='font-family:Arial,sans-serif;max-width:540px;padding:1.5rem;'>
                                <h2 style='color:#0d9488;margin-bottom:.75rem;'>
                                    ".($isUpdate
                                        ? '✏️ Articolo modificato'
                                        : '📝 Nuovo articolo')."
                                </h2>

                                <table style='width:100%;border-collapse:collapse;font-size:.875rem;margin-bottom:1rem;'>
                                    <tr>
                                        <td style='padding:.4rem 0;color:#6b7280;width:90px;'>
                                            Autore
                                        </td>
                                        <td style='font-weight:600;'>
                                            ".htmlspecialchars(
                                            $author,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )."
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style='padding:.4rem 0;color:#6b7280;'>
                                            Titolo
                                        </td>
                                        <td style='font-weight:600;'>
                                            ".htmlspecialchars(
                                            $article->title,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )."
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style='padding:.4rem 0;color:#6b7280;'>
                                            Categoria
                                        </td>
                                        <td>
                                            ".htmlspecialchars(
                                            (string) $category,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )."
                                        </td>
                                    </tr>
                                </table>

                                <a
                                    href='{$reviewUrl}'
                                    style='display:inline-block;background:#0d9488;color:#fff;padding:.65rem 1.25rem;border-radius:6px;text-decoration:none;font-weight:600;'
                                >
                                    Revisiona articolo
                                </a>
                            </div>
                        ");
                }
            );
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
