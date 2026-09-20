<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreContentDistributionDraftRequest;
use App\Http\Requests\Admin\TransitionContentDistributionDraftRequest;
use App\Http\Requests\Admin\UpdateContentDistributionDraftRequest;
use App\Models\Article;
use App\Models\ContentDistributionDraft;
use App\Services\ContentDistribution\ContentDistributionDraftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Cantiere 85 (programma "100 cantieri Kairus"): "Bozze newsletter/social
 * da contenuti approvati (no invio)". Si legga il docblock del modello
 * ContentDistributionDraft e della sua migration per il confine con
 * `social_publications`/CommunicationCampaign — nessuna riga qui innesca
 * mai un invio reale.
 */
class ContentDistributionDraftController extends Controller
{
    public function __construct(
        private readonly ContentDistributionDraftService $service,
    ) {}

    public function index(Request $request)
    {
        $statusFilter = $request->query('status');
        $statusFilter = is_string($statusFilter) && array_key_exists($statusFilter, ContentDistributionDraft::statusOptions())
            ? $statusFilter
            : null;

        $drafts = ContentDistributionDraft::query()
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->with(['article:id,title,slug', 'createdBy:id,name', 'reviewedBy:id,name'])
            ->latest('created_at')
            ->get();

        return view('admin.content-distribution-drafts.index', [
            'drafts' => $drafts,
            'statusOptions' => ContentDistributionDraft::statusOptions(),
            'channelOptions' => ContentDistributionDraft::channelOptions(),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(Request $request)
    {
        $slug = $request->query('slug');
        $article = null;
        $error = null;

        if (filled($slug)) {
            $article = is_string($slug) && mb_strlen($slug) <= 255
                ? Article::published()->where('slug', $slug)->first()
                : null;

            if (! $article) {
                $error = 'Nessun articolo pubblicato con questo slug.';
            }
        }

        return view('admin.content-distribution-drafts.create', [
            'slug' => $slug,
            'article' => $article,
            'error' => $error,
            'channelOptions' => ContentDistributionDraft::channelOptions(),
        ]);
    }

    public function store(StoreContentDistributionDraftRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $article = Article::find($validated['article_id']);

        try {
            $draft = $this->service->createDraft(
                $article,
                $validated['channel'],
                $validated,
                $request->user(),
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['channel' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.content-distribution-drafts.show', $draft)
            ->with('success', 'Bozza di distribuzione creata.');
    }

    public function show(ContentDistributionDraft $contentDistributionDraft)
    {
        $contentDistributionDraft->load([
            'article:id,title,slug,cover_image,cover_alt',
            'createdBy:id,name',
            'reviewedBy:id,name',
            'activityLogs.actor:id,name',
        ]);

        return view('admin.content-distribution-drafts.show', [
            'draft' => $contentDistributionDraft,
            'statusOptions' => ContentDistributionDraft::statusOptions(),
            'nextStatus' => $this->nextStatus($contentDistributionDraft),
        ]);
    }

    public function update(UpdateContentDistributionDraftRequest $request, ContentDistributionDraft $contentDistributionDraft): RedirectResponse
    {
        $this->service->updateContent($contentDistributionDraft, $request->validated());

        return redirect()
            ->route('admin.content-distribution-drafts.show', $contentDistributionDraft)
            ->with('success', 'Bozza aggiornata.');
    }

    public function transition(TransitionContentDistributionDraftRequest $request, ContentDistributionDraft $contentDistributionDraft): RedirectResponse
    {
        try {
            $this->service->transition($contentDistributionDraft, $request->validated()['status'], $request->user());
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['status' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.content-distribution-drafts.show', $contentDistributionDraft)
            ->with('success', 'Stato aggiornato.');
    }

    public function destroy(ContentDistributionDraft $contentDistributionDraft): RedirectResponse
    {
        // Solo una bozza ancora "draft" può essere eliminata: oltre quello
        // stadio la riga fa parte dell'audit trail di un'approvazione
        // reale, non va persa da un click accidentale.
        if ($contentDistributionDraft->status !== ContentDistributionDraft::STATUS_DRAFT) {
            return redirect()
                ->route('admin.content-distribution-drafts.show', $contentDistributionDraft)
                ->with('error', 'Solo una bozza non ancora revisionata può essere eliminata.');
        }

        $contentDistributionDraft->delete();

        return redirect()
            ->route('admin.content-distribution-drafts.index')
            ->with('success', 'Bozza eliminata.');
    }

    private function nextStatus(ContentDistributionDraft $draft): ?string
    {
        $currentIndex = array_search($draft->status, ContentDistributionDraft::STATUS_ORDER, true);

        if ($currentIndex === false || ! array_key_exists($currentIndex + 1, ContentDistributionDraft::STATUS_ORDER)) {
            return null;
        }

        return ContentDistributionDraft::STATUS_ORDER[$currentIndex + 1];
    }
}
