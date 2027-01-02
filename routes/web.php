<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\AnalyticsExclusionController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\ArticleDiscoveryAuditController;
use App\Http\Controllers\Admin\ArticleRevisionController as AdminArticleRevisionController;
use App\Http\Controllers\Admin\ArticleSearchProfileController;
use App\Http\Controllers\Admin\CategoryCommandCenterController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CategoryHubCtrBenchmarkController;
use App\Http\Controllers\Admin\CollaboratorController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\Communication\CommunicationCampaignController;
use App\Http\Controllers\Admin\Communication\CommunicationDashboardController;
use App\Http\Controllers\Admin\Communication\CommunicationSenderProfileController;
use App\Http\Controllers\Admin\Communication\CommunicationTemplateController;
use App\Http\Controllers\Admin\ConceptController;
use App\Http\Controllers\Admin\ConceptQuestionController;
use App\Http\Controllers\Admin\ContentDistributionDraftController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DashboardDataExportController;
use App\Http\Controllers\Admin\DiscoverReadinessController;
use App\Http\Controllers\Admin\EditorialMaintenanceQueueController;
use App\Http\Controllers\Admin\EditorialAlertController;
use App\Http\Controllers\Admin\EditorialOperationsDashboardController;
use App\Http\Controllers\Admin\EditorialOpportunityDecisionController;
use App\Http\Controllers\Admin\EditorialPriorityQueueController;
use App\Http\Controllers\Admin\EditorialQualityAuditController;
use App\Http\Controllers\Admin\FeatureFlagController;
use App\Http\Controllers\Admin\InternalIssueReportController;
use App\Http\Controllers\Admin\InternalLinkAuditController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MediaFolderController;
use App\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controllers\Admin\NewsletterPreviewController;
use App\Http\Controllers\Admin\OrganicDiscoveryOperationalReportController;
use App\Http\Controllers\Admin\OrganicDiscoveryReadinessController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectArticleLinkController;
use App\Http\Controllers\Admin\ProjectCalendarController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ProjectDashboardController;
use App\Http\Controllers\Admin\ProjectDecisionController;
use App\Http\Controllers\Admin\ProjectDocumentController;
use App\Http\Controllers\Admin\ProjectPromptController;
use App\Http\Controllers\Admin\ProjectTaskController;
use App\Http\Controllers\Admin\PublicHealthDashboardController;
use App\Http\Controllers\Admin\ReleaseRegistryController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\ScheduledPublicationsReportController;
use App\Http\Controllers\Admin\SearchCannibalizationController;
use App\Http\Controllers\Admin\SearchConsoleBaselineReportController;
use App\Http\Controllers\Admin\SearchConsoleCoverageController;
use App\Http\Controllers\Admin\SearchOpportunityController;
use App\Http\Controllers\Admin\SearchZeroResultDiagnosticsController;
use App\Http\Controllers\Admin\SeasonalThemeController;
use App\Http\Controllers\Admin\SecondReadAnalyticsController;
use App\Http\Controllers\Admin\SocialDistributionController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\SuggestionController;
use App\Http\Controllers\Admin\TopicalAuthorityController;
use App\Http\Controllers\Admin\TrustKnowledgeStatementController;
use App\Http\Controllers\Admin\TrustPilotGateReadinessController;
use App\Http\Controllers\Admin\TrustPilotLaunchDecisionController;
use App\Http\Controllers\Admin\TuringChapterSourceController;
use App\Http\Controllers\Admin\TuringController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArticleLinkSuggestionController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommunicationUnsubscribeController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\NewsletterTrackingController;
use App\Http\Controllers\Redazione\ArticleRevisionController;
use App\Http\Controllers\SavedArticlesController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TuringPageController;
use App\Http\Controllers\TuringPublicController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ── Pubbliche ──────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/notizie', [ArticleController::class, 'index'])->name('notizie');
Route::get('/categoria/{slug}', [ArticleController::class, 'category'])->name('categoria');
Route::get('/articolo/{slug}', [ArticleController::class, 'show'])->name('articolo');
Route::get('/ricerca', [SearchController::class, 'index'])->name('ricerca');
Route::get('/articoli-salvati', [SavedArticlesController::class, 'index'])->name('articoli-salvati');
Route::get('/autore/{user}', [AuthorController::class, 'show'])->name('autore');
Route::get('/turing', [TuringPageController::class, 'index'])->name('turing');
Route::get('/turing/enigma', [TuringPublicController::class, 'enigma'])->name('turing.enigma');
Route::get('/turing/ai', [TuringPublicController::class, 'ai'])->name('turing.ai');
Route::get('/turing/legacy', [TuringPublicController::class, 'legacy'])->name('turing.legacy');
Route::get('/turing/computation', [TuringPublicController::class, 'computation'])
    ->name('turing.computation');
Route::get('/turing/intelligence', [TuringPublicController::class, 'intelligence'])
    ->name('turing.intelligence');

// ── Newsletter pubblica ────────────────────────────────────────
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->middleware('throttle:5,1')
    ->name('newsletter.subscribe');

Route::get('/newsletter/conferma', [NewsletterController::class, 'confirm'])
    ->name('newsletter.confirm');

Route::post('/newsletter/rinvia-conferma', [NewsletterController::class, 'resendConfirmation'])
    ->middleware('throttle:5,1')
    ->name('newsletter.resend-confirmation');

Route::get('/newsletter/disiscrivi', [NewsletterController::class, 'unsubscribe'])
    ->name('newsletter.unsubscribe');

// Recupero prudente iscritti pendenti: consuma un token di riconferma
// inviato manualmente da un editor (mai un'attivazione automatica).
Route::get('/newsletter/riconferma', [NewsletterController::class, 'reconfirm'])
    ->middleware('throttle:20,1')
    ->name('newsletter.reconfirm');

Route::get('/newsletter/click/{subscriber}/{article}', [NewsletterTrackingController::class, 'click'])
    ->name('newsletter.click');

Route::get('/newsletter/open/{subscriber}', [NewsletterTrackingController::class, 'open'])
    ->name('newsletter.open');

// ── Comunicazione: disiscrizione pubblica (comm_subscribers) ────
// GET = sola pagina di conferma, nessun effetto collaterale. Solo la
// POST disiscrive davvero — vedi il docblock del controller.
Route::get('/comunicazione/disiscrizione/{token}', [CommunicationUnsubscribeController::class, 'confirm'])
    ->middleware('throttle:20,1')
    ->name('comunicazione.disiscrizione.conferma');

Route::post('/comunicazione/disiscrizione/{token}', [CommunicationUnsubscribeController::class, 'unsubscribe'])
    ->middleware('throttle:20,1')
    ->name('comunicazione.disiscrizione.submit');

// ── Commenti pubblici ──────────────────────────────────────────
Route::post('/commenti', [CommentController::class, 'store'])
    ->middleware('throttle:3,1')
    ->name('commenti.store');

// ── Login admin (URL segreto) ──────────────────────────────────
Route::get('/admin/login', fn () => abort(404));
Route::post('/admin/login', fn () => abort(404));

Route::get('/admin-05dbc57764bf/login', fn () => view('admin.login'))->name('login');

Route::post('/admin-05dbc57764bf/login', function (Request $r) {
    if (auth()->attempt($r->only('email', 'password'), $r->boolean('remember'))) {
        $r->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    return back()->withErrors(['email' => 'Credenziali non valide.']);
})->middleware(['login.limit', 'login.log'])->name('admin.login.post');

Route::post('/admin/logout', function (Request $r) {
    auth()->logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect()->route('login');
})->name('admin.logout');

// Export amministrativo: resta collegato all'unico Command Center, ma usa
// auth senza middleware editor per restituire un 403 esplicito a qualunque
// ruolo autenticato non-admin tramite DashboardDataExportRequest::authorize().
Route::post('/admin/operazioni-editoriali/esporta', DashboardDataExportController::class)
    ->middleware(['auth', 'throttle:'.config('dashboard_data_export.rate_limit')])
    ->name('admin.editorial-operations.export');

// ── Admin protetto ──────────────────────────────────────────────
Route::middleware(['auth', 'editor'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Temi stagionali: configurazione editoriale esplicita, nessun job/scheduler.
    Route::get('/temi-stagionali', [SeasonalThemeController::class, 'index'])->name('seasonal-themes.index');
    Route::post('/temi-stagionali', [SeasonalThemeController::class, 'store'])->name('seasonal-themes.store');
    Route::put('/temi-stagionali/{seasonalTheme}', [SeasonalThemeController::class, 'update'])->name('seasonal-themes.update');
    Route::post('/temi-stagionali/{seasonalTheme}/disabilita', [SeasonalThemeController::class, 'disable'])->name('seasonal-themes.disable');
    Route::get('/temi-stagionali/{seasonalTheme}/anteprima', [SeasonalThemeController::class, 'preview'])->name('seasonal-themes.preview');
    Route::post('/temi-stagionali/anteprima/termina', [SeasonalThemeController::class, 'endPreview'])->name('seasonal-themes.preview.end');

    // Articoli
    Route::get('/articoli', [AdminArticleController::class, 'index'])->name('articles');
    Route::get('/articoli/calendario', [AdminArticleController::class, 'calendar'])->name('articles.calendar');
    Route::get('/articoli/nuovo', [AdminArticleController::class, 'create'])->name('articles.create');
    Route::post('/articoli', [AdminArticleController::class, 'store'])->name('articles.store');
    Route::get('/articoli/bozza-rapida', [AdminArticleController::class, 'quickDraft'])->name('articles.quick-draft');
    Route::get('/articoli/{article}/modifica', [AdminArticleController::class, 'edit'])->name('articles.edit');
    Route::put('/articoli/{article}', [AdminArticleController::class, 'update'])->name('articles.update');
    Route::delete('/articoli/{article}', [AdminArticleController::class, 'destroy'])->name('articles.destroy');
    Route::patch('/articoli/{article}/verifica', [AdminArticleController::class, 'updateVerification'])->name('articles.verify');
    Route::post('/articoli/{article}/duplica', [AdminArticleController::class, 'duplicate'])->name('articles.duplicate');
    Route::post('/articoli/{article}/consegne-social/{publication}/riprova', [AdminArticleController::class, 'retrySocialPublication'])->name('articles.social-publications.retry');
    Route::get('/articoli/{article}/discover', [DiscoverReadinessController::class, 'show'])->name('articles.discover');

    Route::post('/articoli/{article}/concetti/{concept}', [AdminArticleController::class, 'linkConcept'])->name('articles.concepts.link');
    Route::delete('/articoli/{article}/concetti/{concept}', [AdminArticleController::class, 'unlinkConcept'])->name('articles.concepts.unlink');

    // Cantiere 2 (programma "Kairus Organic Discovery"): profilo di ricerca editoriale
    Route::put('/articoli/{article}/profilo-ricerca', [ArticleSearchProfileController::class, 'update'])->name('articles.search-profile.update');

    // Content Graph — Concetti
    Route::get('/concetti', [ConceptController::class, 'index'])->name('concepts.index');
    Route::get('/concetti/nuovo', [ConceptController::class, 'create'])->name('concepts.create');
    Route::post('/concetti', [ConceptController::class, 'store'])->name('concepts.store');
    Route::get('/concetti/{concept}/modifica', [ConceptController::class, 'edit'])->name('concepts.edit');
    Route::put('/concetti/{concept}', [ConceptController::class, 'update'])->name('concepts.update');
    Route::post('/concetti/{concept}/unisci/{duplicate}', [ConceptController::class, 'merge'])->name('concepts.merge');

    Route::post('/concetti/{concept}/articoli/{article}', [ConceptController::class, 'linkArticle'])->name('concepts.articles.link');
    Route::delete('/concetti/{concept}/articoli/{article}', [ConceptController::class, 'unlinkArticle'])->name('concepts.articles.unlink');

    Route::post('/concetti/{concept}/domande', [ConceptQuestionController::class, 'store'])->name('concepts.questions.store');
    Route::put('/concetti/{concept}/domande/{question}', [ConceptQuestionController::class, 'update'])->name('concepts.questions.update');

    // Cantiere 38 (programma "100 cantieri Kairus"): modello interno
    // "Cosa sappiamo davvero" — solo admin, mai una route pubblica (si
    // legga il docblock di TrustKnowledgeStatement).
    Route::get('/cosa-sappiamo-davvero', [TrustKnowledgeStatementController::class, 'index'])->name('trust-knowledge.index');
    Route::get('/cosa-sappiamo-davvero/nuovo', [TrustKnowledgeStatementController::class, 'create'])->name('trust-knowledge.create');
    Route::post('/cosa-sappiamo-davvero', [TrustKnowledgeStatementController::class, 'store'])->name('trust-knowledge.store');
    Route::get('/cosa-sappiamo-davvero/{trustKnowledgeStatement}/modifica', [TrustKnowledgeStatementController::class, 'edit'])->name('trust-knowledge.edit');
    Route::put('/cosa-sappiamo-davvero/{trustKnowledgeStatement}', [TrustKnowledgeStatementController::class, 'update'])->name('trust-knowledge.update');
    Route::delete('/cosa-sappiamo-davvero/{trustKnowledgeStatement}', [TrustKnowledgeStatementController::class, 'destroy'])->name('trust-knowledge.destroy');
    // Cantiere 40: anteprima di sola lettura, ANCORA dentro auth+editor —
    // il NO-GO B-45 per il pilot pubblico resta in vigore, si legga il
    // docblock del controller.
    Route::get('/cosa-sappiamo-davvero/{trustKnowledgeStatement}/anteprima', [TrustKnowledgeStatementController::class, 'preview'])->name('trust-knowledge.preview');
    // Cantiere 42: stato di SOLA LETTURA delle tre condizioni del NO-GO
    // B-45 — nessuna scrittura, nessun modo di assegnare owner o approvare
    // contenuto da qui (si legga il docblock di TrustPilotGateReadinessService).
    Route::get('/cosa-sappiamo-davvero/gate-pubblicazione', [TrustPilotGateReadinessController::class, 'index'])->name('trust-knowledge.gate-readiness');
    // Cantiere 44 (decisione umana GO ricevuta il 2026-09-20 via
    // AskUserQuestion — vedi docs/KAIRUS_100_CANTIERI_TRACKING.md riga
    // 44): L'UNICO punto in cui un owner editoriale viene assegnato, un
    // contenuto viene approvato/revocato, o la decisione GO/NO-GO verso
    // il pilot pubblico reale viene registrata (sempre con audit trail).
    // ANCORA dentro auth+editor — nessuna route pubblica qui, si legga il
    // docblock del controller.
    Route::get('/cosa-sappiamo-davvero/decisione', [TrustPilotLaunchDecisionController::class, 'show'])->name('trust-knowledge.decision');
    Route::post('/cosa-sappiamo-davvero/decisione/owner', [TrustPilotLaunchDecisionController::class, 'assignOwner'])->name('trust-knowledge.decision.owner');
    Route::post('/cosa-sappiamo-davvero/{trustKnowledgeStatement}/decisione/approva', [TrustPilotLaunchDecisionController::class, 'approve'])->name('trust-knowledge.decision.approve');
    Route::post('/cosa-sappiamo-davvero/{trustKnowledgeStatement}/decisione/revoca', [TrustPilotLaunchDecisionController::class, 'unapprove'])->name('trust-knowledge.decision.unapprove');
    Route::post('/cosa-sappiamo-davvero/decisione/go', [TrustPilotLaunchDecisionController::class, 'go'])->name('trust-knowledge.decision.go');
    Route::post('/cosa-sappiamo-davvero/decisione/no-go', [TrustPilotLaunchDecisionController::class, 'noGo'])->name('trust-knowledge.decision.no-go');

    // EDITORIAL SAFETY — versioni salvate dell'articolo (vedi ArticleRevisionService).
    Route::get('/articoli/{article}/versioni', [AdminArticleRevisionController::class, 'index'])->name('articles.revisions.index');
    Route::get('/articoli/{article}/versioni/{revision}', [AdminArticleRevisionController::class, 'show'])->name('articles.revisions.show');
    Route::post('/articoli/{article}/versioni/{revision}/ripristina', [AdminArticleRevisionController::class, 'restore'])->name('articles.revisions.restore');

    Route::post('/articoli/{article}/collegamenti/analizza', [ArticleLinkSuggestionController::class, 'analyze'])->name('articles.link-suggestions.analyze');
    Route::post('/articoli/{article}/collegamenti/{suggestion}/inserisci', [ArticleLinkSuggestionController::class, 'insert'])->name('articles.link-suggestions.insert');
    Route::post('/articoli/{article}/collegamenti/{suggestion}/ignora', [ArticleLinkSuggestionController::class, 'ignore'])->name('articles.link-suggestions.ignore');

    // Categorie
    Route::get('/categorie', [CategoryController::class, 'index'])->name('categories');
    Route::post('/categorie', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categorie/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categorie/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    // Cantiere 11 (programma 100-cantieri Kairus): anteprima di sola
    // lettura, staff-only (dentro auth+editor sopra), della pagina
    // pubblica per una categoria bozza/programmata/disattivata.
    Route::get('/categorie/{category}/anteprima', [CategoryController::class, 'preview'])->name('categories.preview');
    // Cantiere 54 (programma 100-cantieri Kairus): sola lettura, stesso
    // pattern di /operazioni-editoriali — riassume per categoria segnali
    // già calcolati da CategoryPublicationReadiness/ArticleContentHealthService.
    Route::get('/categorie/command-center', [CategoryCommandCenterController::class, 'index'])->name('categories.command-center');

    // Commenti
    Route::get('/commenti', [AdminCommentController::class, 'index'])->name('comments');
    Route::patch('/commenti/{comment}/approva', [AdminCommentController::class, 'approve'])->name('comments.approve');
    Route::delete('/commenti/{comment}', [AdminCommentController::class, 'destroy'])->name('comments.destroy');

    // Newsletter
    Route::get('/newsletter', [AdminNewsletterController::class, 'index'])->name('newsletter');
    Route::get('/newsletter/export', [AdminNewsletterController::class, 'export'])->name('newsletter.export');
    Route::get('/newsletter/anteprima', [NewsletterPreviewController::class, 'preview'])->name('newsletter.preview');
    Route::post('/newsletter/programmazione', [NewsletterPreviewController::class, 'schedule'])->name('newsletter.schedule');
    Route::delete('/newsletter/programmazione/{week}', [NewsletterPreviewController::class, 'cancelSchedule'])
        ->where('week', '[0-9]{4}-[0-9]{2}-[0-9]{2}')->name('newsletter.schedule.cancel');
    Route::post('/newsletter/invia-ora', [NewsletterPreviewController::class, 'send'])->name('newsletter.send-now');
    Route::delete('/newsletter/{newsletter}', [AdminNewsletterController::class, 'destroy'])->name('newsletter.destroy');
    Route::post('/newsletter/pendenti/conferma', [AdminNewsletterController::class, 'confirmAllPending'])
        ->name('newsletter.confirm-all-pending');
    Route::post('/newsletter/{newsletter}/conferma-manuale', [AdminNewsletterController::class, 'confirmManually'])
        ->name('newsletter.confirm-manually');
    Route::post('/newsletter/{newsletter}/riconferma', [AdminNewsletterController::class, 'sendReconfirmation'])
        ->middleware('throttle:10,1')
        ->name('newsletter.reconfirmation.send');
    Route::post('/newsletter/pendenti/pulisci-scaduti', [AdminNewsletterController::class, 'cleanupExpiredPending'])
        ->name('newsletter.reconfirmation.cleanup');

    // Suggerimenti AI
    Route::get('/suggerimenti', [SuggestionController::class, 'index'])->name('suggestions');
    Route::post('/suggerimenti/aggiorna', [SuggestionController::class, 'fetch'])->name('suggestions.fetch');
    Route::post('/suggerimenti/{suggestion}/approva', [SuggestionController::class, 'approve'])->name('suggestions.approve');
    Route::post('/suggerimenti/{suggestion}/pubblica', [SuggestionController::class, 'publish'])->name('suggestions.publish');
    Route::delete('/suggerimenti/{suggestion}', [SuggestionController::class, 'destroy'])->name('suggestions.destroy');
    Route::delete('/suggerimenti/scartati/selezionati/elimina', [SuggestionController::class, 'permanentlyDeleteSelected'])->name('suggestions.permanently-delete-selected');
    Route::delete('/suggerimenti/{suggestion}/elimina-definitivamente', [SuggestionController::class, 'permanentlyDelete'])->name('suggestions.permanently-delete');

    // Speciali editoriali
    Route::get('/turing', [TuringController::class, 'edit'])->name('turing');
    Route::post('/turing', [TuringController::class, 'update'])->name('turing.update');
    Route::post('/turing/cards/{index}/sposta', [TuringController::class, 'moveCard'])
        ->where('index', '[0-9]+')
        ->name('turing.cards.move');
    Route::get('/turing/mappa-concettuale', [TuringController::class, 'conceptMap'])->name('turing.concept-map');
    Route::get('/turing/report-completezza', [TuringController::class, 'completenessReport'])->name('turing.completeness-report');
    Route::get('/turing/checklist-beta', [TuringController::class, 'internalBetaReadiness'])->name('turing.internal-beta-readiness');
    Route::get('/turing/fonti', [TuringChapterSourceController::class, 'index'])->name('turing.chapter-sources');
    Route::post('/turing/fonti', [TuringChapterSourceController::class, 'store'])->name('turing.chapter-sources.store');
    Route::delete('/turing/fonti/{turingChapterSource}', [TuringChapterSourceController::class, 'destroy'])->name('turing.chapter-sources.destroy');
    Route::get('/turing/anteprima', [TuringController::class, 'previewHub'])->name('turing.preview');
    Route::get('/turing/anteprima/{chapter}', [TuringController::class, 'previewChapter'])->name('turing.preview-chapter');

    // Distribuzione social (generatore link UTM per campagne ufficiali,
    // mai per la condivisione organica dei lettori — vedi
    // App\Services\SocialDistribution\UtmLinkGenerator)
    Route::get('/distribuzione-social', [SocialDistributionController::class, 'index'])->name('social-distribution');

    // Cantiere 85 (programma "100 cantieri Kairus"): bozze
    // newsletter/social da contenuti approvati — no invio (si legga il
    // docblock del modello ContentDistributionDraft).
    Route::get('/bozze-distribuzione', [ContentDistributionDraftController::class, 'index'])->name('content-distribution-drafts.index');
    Route::get('/bozze-distribuzione/nuova', [ContentDistributionDraftController::class, 'create'])->name('content-distribution-drafts.create');
    Route::post('/bozze-distribuzione', [ContentDistributionDraftController::class, 'store'])->name('content-distribution-drafts.store');
    Route::get('/bozze-distribuzione/{contentDistributionDraft}', [ContentDistributionDraftController::class, 'show'])->name('content-distribution-drafts.show');
    Route::put('/bozze-distribuzione/{contentDistributionDraft}', [ContentDistributionDraftController::class, 'update'])->name('content-distribution-drafts.update');
    Route::patch('/bozze-distribuzione/{contentDistributionDraft}/stato', [ContentDistributionDraftController::class, 'transition'])->name('content-distribution-drafts.transition');
    Route::delete('/bozze-distribuzione/{contentDistributionDraft}', [ContentDistributionDraftController::class, 'destroy'])->name('content-distribution-drafts.destroy');

    // Media
    Route::get('/media', [MediaController::class, 'index'])->name('media');
    Route::get('/media/lookup', [MediaController::class, 'lookup'])->name('media.lookup');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::post('/media/upload-ajax', [MediaController::class, 'store'])->name('media.upload');
    Route::patch('/media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
    Route::get('/media/{media}/move-preflight', [MediaController::class, 'movePreflight'])->name('media.move-preflight');
    Route::patch('/media/{media}/move', [MediaController::class, 'move'])->name('media.move');
    Route::post('/media-folders', [MediaFolderController::class, 'store'])->name('media-folders.store');
    Route::delete('/media-folders/{mediaFolder}', [MediaFolderController::class, 'destroy'])->name('media-folders.destroy');

    // Profilo
    Route::get('/profilo', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profilo', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profilo/foto', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::put('/profilo/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Analytics Hygiene — esclusione di questo browser da GA4
    Route::post('/analytics/escludi', [AnalyticsExclusionController::class, 'exclude'])->name('analytics.exclude');
    Route::post('/analytics/riattiva', [AnalyticsExclusionController::class, 'reactivate'])->name('analytics.reactivate');

    // Verifica editoriale
    Route::get('/verifica', [VerificationController::class, 'index'])->name('verification');

    // Collaboratori
    Route::get('/collaboratori', [CollaboratorController::class, 'index'])->name('collaborators');
    Route::get('/collaboratori/nuovo', [CollaboratorController::class, 'create'])->name('collaborators.create');
    Route::post('/collaboratori', [CollaboratorController::class, 'store'])->name('collaborators.store');
    Route::get('/collaboratori/{user}/modifica', [CollaboratorController::class, 'edit'])->name('collaborators.edit');
    Route::put('/collaboratori/{user}', [CollaboratorController::class, 'update'])->name('collaborators.update');
    Route::patch('/collaboratori/{user}/reset-password', [CollaboratorController::class, 'resetPassword'])->name('collaborators.reset-password');
    Route::delete('/collaboratori/{user}', [CollaboratorController::class, 'destroy'])->name('collaborators.destroy');

    // Revisione
    Route::get('/revisione', [ReviewController::class, 'index'])->name('review');
    Route::patch('/revisione/{article}/approva', [ReviewController::class, 'approve'])->name('review.approve');
    Route::patch('/revisione/{article}/rifiuta', [ReviewController::class, 'reject'])->name('review.reject');

    // Manutenzione editoriale (Cantiere 77: coda owner/priorità sui candidati del Cantiere 76)
    Route::get('/manutenzione-editoriale', [EditorialMaintenanceQueueController::class, 'index'])->name('editorial-maintenance-queue');
    Route::patch('/manutenzione-editoriale/{articleMaintenanceTask}', [EditorialMaintenanceQueueController::class, 'update'])->name('editorial-maintenance-queue.update');

    // Cantiere 88 (programma "100 cantieri Kairus"): inbox interna issue editoriali/tecniche
    Route::get('/segnalazioni-interne', [InternalIssueReportController::class, 'index'])->name('internal-issue-reports.index');
    Route::get('/segnalazioni-interne/nuova', [InternalIssueReportController::class, 'create'])->name('internal-issue-reports.create');
    Route::post('/segnalazioni-interne', [InternalIssueReportController::class, 'store'])->name('internal-issue-reports.store');
    Route::patch('/segnalazioni-interne/{internalIssueReport}', [InternalIssueReportController::class, 'update'])->name('internal-issue-reports.update');

    // Cantiere 90 (programma "100 cantieri Kairus"): coda priorità unificata modificabile dall'editor
    Route::get('/coda-priorita', [EditorialPriorityQueueController::class, 'index'])->name('editorial-priority-queue');
    Route::patch('/coda-priorita/{type}/{id}/su', [EditorialPriorityQueueController::class, 'moveUp'])->whereNumber('id')->name('editorial-priority-queue.move-up');
    Route::patch('/coda-priorita/{type}/{id}/giu', [EditorialPriorityQueueController::class, 'moveDown'])->whereNumber('id')->name('editorial-priority-queue.move-down');

    // Statistiche e log
    Route::get('/stats', [StatsController::class, 'index'])->name('stats');
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
    Route::get('/cronologia-release', [ReleaseRegistryController::class, 'index'])->name('release-registry');
    Route::get('/stats/charts', [StatsController::class, 'charts'])->name('stats.charts');

    // Cantiere 99 (programma "100 cantieri Kairus"): feature flag interne
    // (audit trail + rollback) — interruttori per il codice applicativo,
    // mai una preferenza lettore.
    Route::get('/feature-flags', [FeatureFlagController::class, 'index'])->name('feature-flags.index');
    Route::get('/feature-flags/nuovo', [FeatureFlagController::class, 'create'])->name('feature-flags.create');
    Route::post('/feature-flags', [FeatureFlagController::class, 'store'])->name('feature-flags.store');
    Route::get('/feature-flags/{featureFlag}', [FeatureFlagController::class, 'show'])->name('feature-flags.show');
    Route::put('/feature-flags/{featureFlag}', [FeatureFlagController::class, 'update'])->name('feature-flags.update');
    Route::patch('/feature-flags/{featureFlag}/toggle', [FeatureFlagController::class, 'toggle'])->name('feature-flags.toggle');
    Route::post('/feature-flags/{featureFlag}/rollback', [FeatureFlagController::class, 'rollback'])->name('feature-flags.rollback');
    Route::delete('/feature-flags/{featureFlag}', [FeatureFlagController::class, 'destroy'])->name('feature-flags.destroy');

    // Opportunità di ricerca (Search Console, import CSV manuale)
    Route::get('/search-opportunities', [SearchOpportunityController::class, 'index'])->name('search-opportunities');
    Route::get('/search-opportunities/importa', [SearchOpportunityController::class, 'importForm'])->name('search-opportunities.import-form');
    Route::post('/search-opportunities/importa', [SearchOpportunityController::class, 'import'])->name('search-opportunities.import');
    Route::post('/search-opportunities/stato', [SearchOpportunityController::class, 'updateStatus'])->name('search-opportunities.update-status');
    // Cantiere 4 (programma "Kairus Organic Discovery"): decisione
    // editoriale tracciabile per opportunità — mai un'azione automatica.
    Route::post('/search-opportunities/decisione', [SearchOpportunityController::class, 'recordDecision'])->name('search-opportunities.record-decision');

    Route::get('/search-console-baseline', [SearchConsoleBaselineReportController::class, 'index'])->name('search-console-baseline-report');

    // Coverage/Search Console: fotografia importata localmente e audit
    // read-only. Non chiama Google né modifica superfici pubbliche.
    Route::get('/salute-indicizzazione', [SearchConsoleCoverageController::class, 'index'])->name('search-console-coverage');
    Route::get('/salute-indicizzazione/importa', [SearchConsoleCoverageController::class, 'importForm'])->name('search-console-coverage.import-form');
    Route::post('/salute-indicizzazione/importa', [SearchConsoleCoverageController::class, 'import'])->name('search-console-coverage.import');

    // Second read (Growth S2 — "Continua da qui")
    Route::get('/second-read', [SecondReadAnalyticsController::class, 'index'])->name('second-read');

    // Cantiere 53 (programma 100-cantieri Kairus): sola lettura, stesso
    // pattern di /second-read — CTR hub categoria dedotto da impression
    // dedicate + referer già raccolto su article_views.
    Route::get('/benchmark-ctr-categorie', [CategoryHubCtrBenchmarkController::class, 'index'])->name('category-hub-ctr-benchmark');

    // Diagnostica ricerca a zero risultati (Mission 31)
    Route::get('/diagnostica-ricerca', [SearchZeroResultDiagnosticsController::class, 'index'])->name('search-zero-result-diagnostics');

    Route::prefix('avvisi-editoriali')->name('editorial-alerts.')->group(function () {
        Route::get('/', [EditorialAlertController::class, 'index'])->name('index');
        Route::post('/visti', [EditorialAlertController::class, 'seen'])->name('seen');
        Route::post('/rimanda', [EditorialAlertController::class, 'defer'])->name('defer');
        Route::get('/anteprima', [EditorialAlertController::class, 'preview'])->name('preview');
        Route::post('/applica', [EditorialAlertController::class, 'apply'])->block()->name('apply');
        Route::get('/esito/{batch}', [EditorialAlertController::class, 'result'])->whereUuid('batch')->name('result');
        Route::post('/{alert}/manuale', [EditorialAlertController::class, 'manual'])->name('manual');
    });

    // Editorial Operations Dashboard V1 (Mission 09)
    Route::get('/operazioni-editoriali', [EditorialOperationsDashboardController::class, 'index'])->name('editorial-operations');

    // Report pubblicazioni programmate (Cantiere 37, programma 100-cantieri
    // Kairus) — stessa certificazione di editorial:scheduled-certification,
    // qui su una pagina web con finestra di default a 30 giorni.
    Route::get('/pubblicazioni-programmate', [ScheduledPublicationsReportController::class, 'index'])->name('scheduled-publications-report');

    // Dashboard admin Salute pubblica — aggrega gli audit tecnici delle
    // pagine pubbliche (Cantiere 30, dipende dai Cantieri 22-29).
    Route::get('/salute-pubblica', [PublicHealthDashboardController::class, 'index'])->name('public-health');
    Route::get('/salute-pubblica/registro-404', [PublicHealthDashboardController::class, 'notFoundRegistry'])
        ->name('public-health.not-found');
    Route::get('/salute-pubblica/collegamenti/correzione', [PublicHealthDashboardController::class, 'previewLinkRepair'])
        ->name('public-health.link-repair.preview');
    Route::post('/salute-pubblica/collegamenti/correzione', [PublicHealthDashboardController::class, 'applyLinkRepair'])
        ->name('public-health.link-repair.apply');
    Route::get('/salute-pubblica/collegamenti/registro-modifiche', [PublicHealthDashboardController::class, 'linkRepairHistory'])
        ->name('public-health.link-repair.history');
    // Cantiere 31: workflow "presa in carico"/"ignorato" per singolo finding.
    Route::post('/salute-pubblica/stato', [PublicHealthDashboardController::class, 'updateFindingStatus'])->name('public-health.update-status');
    Route::get('/salute-pubblica/media/correzione', [PublicHealthDashboardController::class, 'previewMediaRepair'])
        ->name('public-health.media-repair.preview');
    Route::post('/salute-pubblica/media/correzione', [PublicHealthDashboardController::class, 'applyMediaRepair'])
        ->name('public-health.media-repair.apply');

    // Editorial Quality Gate — sitewide audit (Missione 35, batch KAIRUS)
    Route::get('/qualita-editoriale', [EditorialQualityAuditController::class, 'index'])->name('editorial-quality');

    // Internal Link Audit — orphan article detection (Missione 42, batch KAIRUS)
    Route::get('/link-interni', [InternalLinkAuditController::class, 'index'])->name('internal-link-audit');

    // Article Discovery Audit — standalone per non ricalcolare il corpus
    // ad ogni apertura di Operazioni editoriali (Missione 72).
    Route::get('/discovery-articoli', [ArticleDiscoveryAuditController::class, 'index'])->name('article-discovery-audit');

    // Ricerca organica — Cantiere 3, programma "Kairus Organic Discovery":
    // stato spiegabile per articolo (bloccato/da migliorare/pronto/misurato),
    // composto dagli audit esistenti sopra, mai un punteggio opaco.
    Route::get('/ricerca-organica', [OrganicDiscoveryReadinessController::class, 'index'])->name('organic-discovery-readiness');
    Route::get('/ricerca-organica/{article}', [OrganicDiscoveryReadinessController::class, 'show'])->name('organic-discovery-readiness.show');
    Route::get('/decisioni-editoriali-seo', [EditorialOpportunityDecisionController::class, 'index'])->name('editorial-opportunity-decisions');
    // Cantiere 5 (programma "Kairus Organic Discovery"): cannibalizzazione
    // di ricerca da dati Search Console reali — sola lettura, la
    // risoluzione passa dalla route search-opportunities.record-decision
    // già esistente sopra.
    Route::get('/cannibalizzazione-ricerca', [SearchCannibalizationController::class, 'index'])->name('search-cannibalization');
    // Cantiere 7 (programma "Kairus Organic Discovery"): report operativo
    // — un unico punto di lettura periodico, compone solo i servizi già
    // esistenti dei Cantieri 1/3/4/5, mai un nuovo audit.
    Route::get('/report-operativo-ricerca', [OrganicDiscoveryOperationalReportController::class, 'index'])->name('organic-discovery-operational-report');
    // Cantiere 8 (programma "Kairus Organic Discovery"): strategia
    // editoriale per cluster e autorevolezza — incrocia la domanda Search
    // Console con la prontezza per articolo già misurata, mai un nuovo
    // audit strutturale (Percorsi/Concetti restano di ContentGraph*).
    Route::get('/autorevolezza-tematica', [TopicalAuthorityController::class, 'index'])->name('topical-authority');

    // Pubblicità
    Route::get('/ads', [AdController::class, 'index'])->name('ads');
    Route::post('/ads', [AdController::class, 'store'])->name('ads.store');
    Route::put('/ads/{ad}', [AdController::class, 'update'])->name('ads.update');
    Route::patch('/ads/{ad}/toggle', [AdController::class, 'toggle'])->name('ads.toggle');
    Route::delete('/ads/{ad}', [AdController::class, 'destroy'])->name('ads.destroy');

    // Area Progettazione
    Route::prefix('progettazione')->name('progettazione.')->group(function () {
        Route::get('/', [ProjectDashboardController::class, 'index'])->name('dashboard');
        Route::get('/progetti', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/progetti/nuovo', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/progetti', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/progetti/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::get('/progetti/{project}/modifica', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/progetti/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::patch('/progetti/{project}/stato', [ProjectController::class, 'updateStatus'])->name('projects.update-status');
        Route::delete('/progetti/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

        // Attività (nidificate sotto un progetto + vista trasversale)
        Route::get('/attivita', [ProjectTaskController::class, 'indexAll'])->name('tasks.index-all');
        Route::get('/attivita/nuova', [ProjectTaskController::class, 'createPickProject'])->name('tasks.create-pick-project');
        Route::get('/progetti/{project}/attivita/nuova', [ProjectTaskController::class, 'create'])->name('projects.tasks.create');
        Route::post('/progetti/{project}/attivita', [ProjectTaskController::class, 'store'])->name('projects.tasks.store');
        Route::get('/progetti/{project}/attivita/{task}/modifica', [ProjectTaskController::class, 'edit'])->name('projects.tasks.edit');
        Route::put('/progetti/{project}/attivita/{task}', [ProjectTaskController::class, 'update'])->name('projects.tasks.update');
        Route::delete('/progetti/{project}/attivita/{task}', [ProjectTaskController::class, 'destroy'])->name('projects.tasks.destroy');

        // Calendario
        Route::get('/calendario', [ProjectCalendarController::class, 'index'])->name('calendar');

        // Documenti (nidificati sotto un progetto + vista trasversale)
        Route::get('/documenti', [ProjectDocumentController::class, 'indexAll'])->name('documents.index-all');
        Route::get('/documenti/nuovo', [ProjectDocumentController::class, 'createPickProject'])->name('documents.create-pick-project');
        Route::get('/progetti/{project}/documenti/nuovo', [ProjectDocumentController::class, 'create'])->name('projects.documents.create');
        Route::post('/progetti/{project}/documenti', [ProjectDocumentController::class, 'store'])->name('projects.documents.store');
        Route::get('/progetti/{project}/documenti/{document}/modifica', [ProjectDocumentController::class, 'edit'])->name('projects.documents.edit');
        Route::put('/progetti/{project}/documenti/{document}', [ProjectDocumentController::class, 'update'])->name('projects.documents.update');
        Route::delete('/progetti/{project}/documenti/{document}', [ProjectDocumentController::class, 'destroy'])->name('projects.documents.destroy');

        // Prompt
        Route::get('/progetti/{project}/prompt/nuovo', [ProjectPromptController::class, 'create'])->name('projects.prompts.create');
        Route::post('/progetti/{project}/prompt', [ProjectPromptController::class, 'store'])->name('projects.prompts.store');
        Route::get('/progetti/{project}/prompt/{prompt}/modifica', [ProjectPromptController::class, 'edit'])->name('projects.prompts.edit');
        Route::put('/progetti/{project}/prompt/{prompt}', [ProjectPromptController::class, 'update'])->name('projects.prompts.update');
        Route::post('/progetti/{project}/prompt/{prompt}/duplica', [ProjectPromptController::class, 'duplicate'])->name('projects.prompts.duplicate');
        Route::delete('/progetti/{project}/prompt/{prompt}', [ProjectPromptController::class, 'destroy'])->name('projects.prompts.destroy');

        // Decisioni
        Route::get('/progetti/{project}/decisioni/nuova', [ProjectDecisionController::class, 'create'])->name('projects.decisions.create');
        Route::post('/progetti/{project}/decisioni', [ProjectDecisionController::class, 'store'])->name('projects.decisions.store');
        Route::get('/progetti/{project}/decisioni/{decision}/modifica', [ProjectDecisionController::class, 'edit'])->name('projects.decisions.edit');
        Route::put('/progetti/{project}/decisioni/{decision}', [ProjectDecisionController::class, 'update'])->name('projects.decisions.update');
        Route::delete('/progetti/{project}/decisioni/{decision}', [ProjectDecisionController::class, 'destroy'])->name('projects.decisions.destroy');

        // Collegamento articoli
        Route::post('/progetti/{project}/articoli', [ProjectArticleLinkController::class, 'link'])->name('projects.articles.link');
        Route::delete('/progetti/{project}/articoli/{article}', [ProjectArticleLinkController::class, 'unlink'])->name('projects.articles.unlink');
    });

    // Sistema Comunicazione — B3: CRUD Campagne (B2) + Template versionati.
    // Il modulo Newsletter esistente resta invariato e raggiungibile da /admin/newsletter.
    // Nessuna rotta di invio/programmazione/test: fuori perimetro di questo blocco.
    Route::prefix('comunicazione')->name('comunicazione.')->group(function () {
        Route::get('/', [CommunicationDashboardController::class, 'index'])->name('dashboard');
        Route::get('/campagne', [CommunicationCampaignController::class, 'index'])->name('campaigns.index');
        Route::get('/campagne/nuova', [CommunicationCampaignController::class, 'create'])->name('campaigns.create');
        Route::post('/campagne', [CommunicationCampaignController::class, 'store'])->name('campaigns.store');
        Route::get('/campagne/{campaign}', [CommunicationCampaignController::class, 'show'])->name('campaigns.show');
        Route::get('/campagne/{campaign}/modifica', [CommunicationCampaignController::class, 'edit'])->name('campaigns.edit');
        Route::put('/campagne/{campaign}', [CommunicationCampaignController::class, 'update'])->name('campaigns.update');
        Route::post('/campagne/{campaign}/duplica', [CommunicationCampaignController::class, 'duplicate'])->name('campaigns.duplicate');
        Route::delete('/campagne/{campaign}', [CommunicationCampaignController::class, 'destroy'])->name('campaigns.destroy');
        Route::get('/campagne/{campaign}/anteprima', [CommunicationCampaignController::class, 'preview'])->name('campaigns.preview');
        Route::post('/campagne/{campaign}/destinatari/prepara', [CommunicationCampaignController::class, 'prepareRecipients'])->name('campaigns.recipients.prepare');
        Route::get('/campagne/{campaign}/verifica-pre-invio', [CommunicationCampaignController::class, 'preflight'])->name('campaigns.preflight');
        Route::post('/campagne/{campaign}/congela', [CommunicationCampaignController::class, 'freeze'])->name('campaigns.freeze');
        Route::get('/campagne/{campaign}/invio-di-test', [CommunicationCampaignController::class, 'testSendForm'])->name('campaigns.test-send.form');
        Route::post('/campagne/{campaign}/invio-di-test', [CommunicationCampaignController::class, 'testSend'])->name('campaigns.test-send');
        Route::post('/campagne/{campaign}/dry-run', [CommunicationCampaignController::class, 'dryRun'])->name('campaigns.dry-run');

        // Template
        Route::get('/template', [CommunicationTemplateController::class, 'index'])->name('templates.index');
        Route::get('/template/nuovo', [CommunicationTemplateController::class, 'create'])->name('templates.create');
        Route::post('/template', [CommunicationTemplateController::class, 'store'])->name('templates.store');
        Route::get('/template/{template}', [CommunicationTemplateController::class, 'show'])->name('templates.show');
        Route::get('/template/{template}/modifica', [CommunicationTemplateController::class, 'edit'])->name('templates.edit');
        Route::put('/template/{template}', [CommunicationTemplateController::class, 'update'])->name('templates.update');
        Route::post('/template/{template}/duplica', [CommunicationTemplateController::class, 'duplicate'])->name('templates.duplicate');
        Route::post('/template/{template}/versioni/{version}/duplica', [CommunicationTemplateController::class, 'duplicateVersion'])->name('templates.versions.duplicate');
        Route::post('/template/{template}/archivia', [CommunicationTemplateController::class, 'archive'])->name('templates.archive');
        Route::delete('/template/{template}', [CommunicationTemplateController::class, 'destroy'])->name('templates.destroy');
        Route::get('/template/{template}/anteprima', [CommunicationTemplateController::class, 'preview'])->name('templates.preview');

        // Mittenti (Comunicazione B4A — sola identità di invio, nessun invio email)
        Route::get('/mittenti', [CommunicationSenderProfileController::class, 'index'])->name('sender-profiles.index');
        Route::get('/mittenti/nuovo', [CommunicationSenderProfileController::class, 'create'])->name('sender-profiles.create');
        Route::post('/mittenti', [CommunicationSenderProfileController::class, 'store'])->name('sender-profiles.store');
        Route::get('/mittenti/{senderProfile}', [CommunicationSenderProfileController::class, 'show'])->name('sender-profiles.show');
        Route::get('/mittenti/{senderProfile}/modifica', [CommunicationSenderProfileController::class, 'edit'])->name('sender-profiles.edit');
        Route::put('/mittenti/{senderProfile}', [CommunicationSenderProfileController::class, 'update'])->name('sender-profiles.update');
        Route::post('/mittenti/{senderProfile}/archivia', [CommunicationSenderProfileController::class, 'archive'])->name('sender-profiles.archive');
        Route::delete('/mittenti/{senderProfile}', [CommunicationSenderProfileController::class, 'destroy'])->name('sender-profiles.destroy');
    });
});

// ── Login redazione (collaboratori) ───────────────────────────
Route::get('/redazione/login', fn () => abort(404));

Route::get('/redazione-05dbc57764bf/login', function () {
    if (auth()->check()) {
        if (auth()->user()->isEditor()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('redazione.dashboard');
    }

    return view('redazione.login');
})->name('redazione.login');

Route::post('/redazione/login', fn () => abort(404));

Route::post('/redazione-05dbc57764bf/login', function (Request $r) {
    if (auth()->attempt($r->only('email', 'password'), $r->boolean('remember'))) {
        $r->session()->regenerate();
        if (auth()->user()->isEditor()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('redazione.dashboard');
    }

    return back()->withErrors(['email' => 'Credenziali non valide.']);
})->middleware(['login.limit', 'login.log'])->name('redazione.login.post');

// ── Dashboard collaboratori ────────────────────────────────────
Route::middleware(['auth', 'redazione'])->prefix('redazione')->name('redazione.')->group(function () {
    Route::get('/', [App\Http\Controllers\Redazione\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/articoli', [App\Http\Controllers\Redazione\ArticleController::class, 'index'])->name('articles');
    Route::get('/articoli/nuovo', [App\Http\Controllers\Redazione\ArticleController::class, 'create'])->name('articles.create');
    Route::post('/articoli', [App\Http\Controllers\Redazione\ArticleController::class, 'store'])->name('articles.store');
    Route::get('/articoli/{article}/modifica', [App\Http\Controllers\Redazione\ArticleController::class, 'edit'])->name('articles.edit');
    Route::put('/articoli/{article}', [App\Http\Controllers\Redazione\ArticleController::class, 'update'])->name('articles.update');
    Route::delete('/articoli/{article}', [App\Http\Controllers\Redazione\ArticleController::class, 'destroy'])->name('articles.destroy');

    // EDITORIAL SAFETY — versioni salvate dell'articolo (vedi ArticleRevisionService).
    Route::get('/articoli/{article}/versioni', [ArticleRevisionController::class, 'index'])->name('articles.revisions.index');
    Route::get('/articoli/{article}/versioni/{revision}', [ArticleRevisionController::class, 'show'])->name('articles.revisions.show');
    Route::post('/articoli/{article}/versioni/{revision}/ripristina', [ArticleRevisionController::class, 'restore'])->name('articles.revisions.restore');

    Route::post('/articoli/{article}/collegamenti/analizza', [ArticleLinkSuggestionController::class, 'analyze'])->name('articles.link-suggestions.analyze');
    Route::post('/articoli/{article}/collegamenti/{suggestion}/inserisci', [ArticleLinkSuggestionController::class, 'insert'])->name('articles.link-suggestions.insert');
    Route::post('/articoli/{article}/collegamenti/{suggestion}/ignora', [ArticleLinkSuggestionController::class, 'ignore'])->name('articles.link-suggestions.ignore');

    Route::get('/profilo', [App\Http\Controllers\Redazione\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profilo', [App\Http\Controllers\Redazione\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profilo/foto', [App\Http\Controllers\Redazione\ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::put('/profilo/password', [App\Http\Controllers\Redazione\ProfileController::class, 'updatePassword'])->name('profile.password');
});

// ── Pagine statiche ────────────────────────────────────────────
Route::get('/la-redazione', fn () => view('redazione'))->name('redazione');
Route::get('/chi-siamo', fn () => view('chi-siamo'))->name('chi-siamo');
Route::get('/pubblicita', fn () => view('pubblicita'))->name('pubblicita');
Route::get('/contatti', fn () => view('contatti'))->name('contatti');
Route::get('/privacy', fn () => view('privacy'))->name('privacy');
Route::get('/cookie', fn () => view('cookie'))->name('cookie');
Route::get('/termini', fn () => view('termini'))->name('termini');
Route::get('/rettifiche', fn () => view('rettifiche'))->name('rettifiche');
Route::get('/metodologia', fn () => view('metodologia'))->name('metodologia');

Route::post('/contatti', [ContactController::class, 'send'])
    ->middleware('throttle:3,1')
    ->name('contatti.send');

// ── SEO e feed ─────────────────────────────────────────────────
Route::get('/sitemap-index.xml', [SeoController::class, 'sitemapIndex'])->name('sitemap-index');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/feed.xml', [SeoController::class, 'feed'])->name('feed');
Route::get('/news-sitemap.xml', [SeoController::class, 'newsSitemap'])->name('news-sitemap');
