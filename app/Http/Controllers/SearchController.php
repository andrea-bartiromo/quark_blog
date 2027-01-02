<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use App\Services\Search\ArticleSearchService;
use App\Services\Search\SearchZeroResultDiagnosticsService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private readonly ArticleSearchService $searchService,
        private readonly SearchZeroResultDiagnosticsService $zeroResultDiagnostics,
    ) {}

    public function index(Request $request)
    {
        $query = trim($request->input('q', ''));
        $category = $request->input('categoria', '');
        $authorId = $request->input('autore', '');
        $from = $request->input('da', '');
        $to = $request->input('a', '');
        $results = collect();

        $hasFilter = $query || $category || $authorId || $from || $to;

        if ($hasFilter) {
            $results = $this->searchService->search(
                $query,
                $category ?: null,
                $this->normalizeAuthorFilter($authorId),
                $from ?: null,
                $to ?: null
            );

            if ($results->total() > 0 && $results->currentPage() > $results->lastPage()) {
                return redirect()->route('ricerca', $request->except('page'));
            }

            // Diagnostica interna (Mission 31): solo per query testuali
            // reali che tornano zero risultati — mai per un filtro senza
            // testo (categoria/autore/data da soli non sono una "ricerca
            // fallita" nello stesso senso).
            if ($query !== '' && $results->total() === 0) {
                $this->zeroResultDiagnostics->record($query);
            }
        }

        $authors = User::has('articles')->orderBy('name')->get(['id', 'name']);

        // DB-first (stessa fonte di Category::options() usata altrove):
        // una categoria creata dall'admin dopo il deploy deve comparire
        // subito nel filtro di ricerca, non solo dopo un redeploy che
        // aggiorni config('laboratorio.categories'). publicOptions(), non
        // options(false): una categoria bozza o programmata nel futuro
        // non deve mai comparire come filtro selezionabile in ricerca —
        // vedi Category::scopePubliclyVisible().
        $categories = Category::publicOptions();

        $suggestedQuery = match (strtolower(preg_replace('/\s+/', ' ', $query))) {
            'come funziona il micoronde' => 'microonde',
            default => null,
        };
        $suggestionUrl = $suggestedQuery === null ? null : route(
            'ricerca',
            ['q' => $suggestedQuery] + $request->only(['categoria', 'autore', 'da', 'a'])
        );

        return view('ricerca', compact('query', 'results', 'category', 'authorId', 'from', 'to', 'authors', 'categories', 'suggestedQuery', 'suggestionUrl'));
    }

    /**
     * Codex (PR #166, round 1): un cast diretto a (int) su un valore
     * arbitrario in query string produce risultati silenziosamente
     * sbagliati — "abc" diventa 0 (falsy, il filtro autore verrebbe
     * saltato del tutto, mostrando TUTTI gli articoli invece di nessuno),
     * "1abc" diventa 1 (un ID valido ma non quello digitato, filtro
     * silenziosamente sbagliato). Un valore non composto solo da cifre
     * diventa qui l'ID 0, che ArticleSearchService::search() applica
     * comunque come vincolo esplicito (mai saltato solo perché "falsy") —
     * nessun autore reale ha id 0 (autoincrement da 1), quindi produce
     * correttamente zero risultati, come faceva il confronto letterale
     * precedente.
     */
    private function normalizeAuthorFilter(?string $authorId): ?int
    {
        if ($authorId === null || $authorId === '') {
            return null;
        }

        return ctype_digit($authorId) ? (int) $authorId : 0;
    }
}
