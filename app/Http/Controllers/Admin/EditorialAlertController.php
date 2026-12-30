<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\EditorialAlert;
use App\Services\EditorialAlerts\EditorialAlertRepairs;
use App\Services\EditorialAlerts\EditorialAlerts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EditorialAlertController extends Controller
{
    public function __construct(
        private readonly EditorialAlerts $alerts,
        private readonly EditorialAlertRepairs $repairs,
    ) {}

    public function index()
    {
        $this->alerts->scan();

        return view('admin.editorial-alerts.index', [
            'alerts' => EditorialAlert::open()->orderBy('id')->paginate(EditorialAlerts::BATCH_SIZE),
            'history' => ActivityLog::where('action', 'editorial_alert')->whereNotNull('details')
                ->with('user')->latest('id')->paginate(10, ['*'], 'registro')->withQueryString(),
        ]);
    }

    public function seen(Request $request)
    {
        $this->acknowledge($request);

        return response()->noContent();
    }

    public function defer(Request $request)
    {
        $count = $this->acknowledge($request);
        $alert = EditorialAlert::open()->where('revision', $request->input('revision'))->first();
        if ($alert !== null) {
            $this->alerts->log($alert, 'Rimandato');
        } else {
            ActivityLog::record('editorial_alert', details: ['outcome' => 'Rimandato', 'count' => $count]);
        }

        return back()->with('success', 'Puoi ritrovare gli avvisi in Analisi → Avvisi editoriali.');
    }

    private function acknowledge(Request $request): int
    {
        $data = $request->validate([
            'revision' => ['nullable', 'uuid', 'required_without:up_to'],
            'up_to' => ['nullable', 'date_format:Y-m-d H:i:s', 'required_without:revision'],
        ]);
        if (isset($data['revision'])) {
            $this->alerts->acknowledge($request->user(), [$data['revision']]);

            return 1;
        }

        $query = EditorialAlert::open()->where('updated_at', '<=', $data['up_to'])
            ->selectRaw('? as user_id, revision', [$request->user()->id]);

        DB::table('editorial_alert_receipts')->insertOrIgnoreUsing(['user_id', 'revision'], $query->toBase());

        return $query->count();
    }

    public function manual(Request $request, EditorialAlert $alert)
    {
        $current = $this->alerts->refresh($alert);
        if ($current === null) {
            return redirect()->route('admin.editorial-alerts.index')->with('success', 'Il controllo non rileva più il problema.');
        }

        $this->alerts->acknowledge($request->user(), [$current->revision]);
        $this->alerts->log($current, 'Aperta la correzione manuale');

        return redirect()->to($current->finding['manual_url']);
    }

    public function preview(Request $request)
    {
        $data = $request->validate(['alert' => ['nullable', 'integer', 'min:1']]);
        $query = EditorialAlert::open()->orderBy('id');
        if (isset($data['alert'])) {
            $query->whereKey($data['alert']);
        }
        $candidates = $query->paginate(EditorialAlerts::BATCH_SIZE)->withQueryString();
        $entries = [];
        foreach ($candidates as $candidate) {
            $alert = $this->alerts->refresh($candidate);
            $entries[$candidate->id] = [
                'id' => $candidate->id,
                'revision' => $alert?->revision,
                'fingerprint' => $alert?->fingerprint,
                'title' => $alert?->finding['title'] ?? $candidate->finding['title'],
                'proof' => $alert?->finding['proof'] ?? $candidate->finding['proof'],
                'action' => $alert?->finding['action'] ?? 'Il controllo non rileva più il problema.',
                'changes' => $alert?->finding['changes'] ?? [],
                'plan' => $alert?->finding['plan'] ?? null,
            ];
        }

        $batch = (string) Str::uuid();
        $this->remember($request, $batch, [
            'actor' => $request->user()->id, 'expires' => now()->addMinutes(15)->timestamp, 'entries' => $entries,
        ]);

        return view('admin.editorial-alerts.preview', compact('batch', 'entries', 'candidates'));
    }

    public function apply(Request $request)
    {
        $data = $request->validate([
            'batch' => ['required', 'uuid'],
            'selected' => ['required', 'array', 'min:1', 'max:'.EditorialAlerts::BATCH_SIZE],
            'selected.*' => ['required', 'integer', 'distinct'],
        ]);
        $batch = $data['batch'];
        $preview = $this->batch($request, $batch);
        if (isset($preview['results'])) {
            return redirect()->route('admin.editorial-alerts.result', $batch);
        }

        $selected = array_flip($data['selected']);
        $allowed = array_filter($preview['entries'], fn (array $entry) => $entry['changes'] !== []);
        if (array_diff_key($selected, $allowed) !== []) {
            throw ValidationException::withMessages(['selected' => 'Seleziona solo le azioni automatiche di questa anteprima.']);
        }

        $results = [];
        foreach ($preview['entries'] as $id => $entry) {
            $outcome = match (true) {
                isset($selected[$id]) => $this->repairs->apply($batch, $entry, $request->user()),
                $entry['revision'] === null => 'Rilievo già chiuso.',
                $entry['changes'] === [] => EditorialAlertRepairs::MANUAL,
                default => 'Non selezionato.',
            };
            $results[] = [
                'id' => $id,
                'title' => $entry['title'],
                'outcome' => $outcome,
                'open' => EditorialAlert::open()->whereKey($id)->exists(),
            ];
        }
        $this->remember($request, $batch, [...$preview, 'results' => $results]);

        return redirect()->route('admin.editorial-alerts.result', $batch);
    }

    public function result(Request $request, string $batch)
    {
        $results = $this->batch($request, $batch)['results'] ?? [];
        abort_if($results === [], 404);

        return view('admin.editorial-alerts.result', compact('results'));
    }

    private function batch(Request $request, string $batch): array
    {
        $preview = $request->session()->get('editorial-alert-previews.'.$batch);
        if (($preview['actor'] ?? null) !== $request->user()->id || $preview['expires'] < now()->timestamp) {
            abort(409, 'Anteprima scaduta. Apri una nuova anteprima da Analisi → Avvisi editoriali.');
        }

        return $preview;
    }

    private function remember(Request $request, string $batch, array $data): void
    {
        $previews = $request->session()->get('editorial-alert-previews', []);
        unset($previews[$batch]);
        $previews[$batch] = $data;
        $request->session()->put('editorial-alert-previews', array_slice($previews, -5, preserve_keys: true));
    }
}
