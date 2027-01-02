<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concept;
use App\Models\ConceptQuestion;
use App\Services\EditorialAlerts\EditorialAlertChecks;
use App\Services\EditorialAlerts\EditorialAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ConceptQuestionController extends Controller
{
    public function __construct(
        private readonly EditorialAlertChecks $checks,
        private readonly EditorialAlerts $alerts,
    ) {}

    public function store(Request $request, Concept $concept): RedirectResponse
    {
        return $this->save(new ConceptQuestion, $concept, $this->validatedQuestion($request));
    }

    public function update(Request $request, Concept $concept, ConceptQuestion $question): RedirectResponse
    {
        abort_unless($question->concept_id === $concept->id, 404);

        return $this->save($question, $concept, $this->validatedQuestion($request, $question));
    }

    private function save(ConceptQuestion $question, Concept $concept, array $data): RedirectResponse
    {
        [$finding, $created] = DB::transaction(function () use ($question, $concept, $data): array {
            $created = ! $question->exists;
            $question->fill($data + ['concept_id' => $concept->id])->setRelation('concept', $concept);
            $attempted = $question->status === ConceptQuestion::STATUS_APPROVED;
            $finding = $attempted ? $this->checks->question($question) : null;
            if ($finding !== null) {
                $question->status = ConceptQuestion::STATUS_DRAFT;
            }
            $question->save();
            // The manual links need the assigned ID on a newly saved draft.
            $this->alerts->recordApproval($question, $attempted);

            return [$finding, $created];
        });

        return redirect()->route('admin.concepts.edit', $concept)->with('success', $finding !== null
            ? 'Domanda salvata in bozza. Completa la verifica per approvarla.'
            : ($created ? 'Domanda aggiunta.' : 'Domanda aggiornata.'));
    }

    private function validatedQuestion(Request $request, ?ConceptQuestion $question = null): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('question')))]);

        return $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'slug' => ['required', 'string', 'max:180', Rule::unique('concept_questions', 'slug')->ignore($question?->id)],
            'answer_summary' => ['nullable', 'string', 'max:2000'],
            'target_article_id' => ['nullable', 'integer', 'exists:articles,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in([ConceptQuestion::STATUS_DRAFT, ConceptQuestion::STATUS_APPROVED, ConceptQuestion::STATUS_INACTIVE])],
        ]);
    }
}
