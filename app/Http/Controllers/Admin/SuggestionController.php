<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\NewsSuggestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SuggestionController extends Controller
{
    /**
     * Lista dei suggerimenti generati automaticamente.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['all', 'pending', 'approved', 'published', 'rejected'])],
        ]);
        $status = $validated['status'] ?? 'all';
        $query = NewsSuggestion::query()->with('article');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $totals = NewsSuggestion::query()->select('status')
            ->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $counts = [];
        foreach (['pending', 'approved', 'published', 'rejected'] as $state) {
            $counts[$state] = (int) ($totals[$state] ?? 0);
        }

        return view('admin.suggestions', [
            'suggestions' => $query->latest()->orderByDesc('id')->paginate(20)->withQueryString(),
            'counts' => $counts,
            'status' => $status,
        ]);
    }

    /**
     * 🔄 Fetch manuale dei suggerimenti (bottone "Aggiorna ora")
     */
    public function fetch()
    {
        try {
            Artisan::call('news:fetch');

            return redirect()
                ->route('admin.suggestions')
                ->with('success', 'Suggerimenti aggiornati correttamente.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.suggestions')
                ->with('error', 'Errore durante il fetch: '.$e->getMessage());
        }
    }

    /**
     * Approva un suggerimento.
     */
    public function approve(NewsSuggestion $suggestion)
    {
        $updated = NewsSuggestion::query()->whereKey($suggestion->id)
            ->where('status', 'pending')->whereNull('article_id')
            ->update(['status' => 'approved']);
        abort_unless($updated === 1, 409, 'Il suggerimento non e piu in attesa. Ricarica la pagina.');

        return back()->with('success', 'Suggerimento approvato. Nessun articolo creato o programmato.');
    }

    /**
     * Pubblica come articolo bozza.
     */
    public function publish(Request $request, NewsSuggestion $suggestion)
    {
        $validated = $request->validate([
            'title' => 'required|max:255',
            'excerpt' => 'nullable|max:300',
            'body' => 'required',
            'category' => 'required',
        ]);

        $article = DB::transaction(function () use ($suggestion, $validated) {
            $suggestion = NewsSuggestion::query()->lockForUpdate()->findOrFail($suggestion->id);
            abort_unless($suggestion->status === 'approved' && $suggestion->article_id === null,
                409, 'Approva prima il suggerimento. Una bozza gia creata non puo essere duplicata.');

            $article = Article::create([
                'user_id' => auth()->id(),
                'title' => $validated['title'],
                'slug' => Str::slug($validated['title']),
                'excerpt' => $validated['excerpt'] ?? null,
                'body' => $validated['body'],
                'category' => $validated['category'],
                'status' => 'draft',
                'featured' => false,
                'read_minutes' => max(1, (int) (str_word_count($validated['body']) / 200)),
            ]);

            $suggestion->update([
                'status' => 'published',
                'article_id' => $article->id,
            ]);

            return $article;
        });

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', 'Bozza creata. Revisiona e pubblica quando sei pronto.');
    }

    /**
     * Scarta suggerimento.
     */
    public function destroy(NewsSuggestion $suggestion)
    {
        $updated = NewsSuggestion::query()->whereKey($suggestion->id)
            ->whereIn('status', ['pending', 'approved'])->whereNull('article_id')
            ->update(['status' => 'rejected']);
        abort_unless($updated === 1, 409, 'Il suggerimento non puo essere scartato. Ricarica la pagina.');

        return back()->with('success', 'Suggerimento scartato. Puoi trovarlo nel filtro Scartati.');
    }

    public function permanentlyDelete(Request $request, NewsSuggestion $suggestion)
    {
        $request->validate(['confirm_deletion' => ['required', 'accepted']]);
        $this->deleteRejected([$suggestion->id]);

        return redirect()->route('admin.suggestions', ['status' => 'rejected'])
            ->with('success', 'Suggerimento eliminato definitivamente. Nessun articolo eliminato.');
    }

    public function permanentlyDeleteSelected(Request $request)
    {
        $validated = $request->validate([
            'confirm_deletion' => ['required', 'accepted'],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $this->deleteRejected($validated['ids']);

        return redirect()->route('admin.suggestions', ['status' => 'rejected'])
            ->with('success', count($validated['ids']).' suggerimenti eliminati definitivamente. Nessun articolo eliminato.');
    }

    private function deleteRejected(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            $rows = NewsSuggestion::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            abort_unless($rows->count() === count($ids) && $rows->every(
                fn (NewsSuggestion $row) => $row->status === 'rejected' && $row->article_id === null
            ), 409, 'Selezione cambiata: sono eliminabili solo suggerimenti scartati senza articolo collegato. Ricarica la pagina.');

            NewsSuggestion::query()->whereKey($ids)->where('status', 'rejected')->whereNull('article_id')->delete();
        });
    }
}
