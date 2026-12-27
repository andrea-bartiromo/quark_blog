@extends('layouts.admin')
@section('title','Opportunità di ricerca')
@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Opportunità di ricerca</h1>
  <a href="{{ route('admin.search-opportunities.import-form') }}" class="btn btn--primary">+ Importa dati Search Console</a>
</div>

@if(session('status'))
<div style="background:#f0fdfa;border:1px solid #99f6e4;border-radius:8px;
            padding:.85rem 1.1rem;margin-bottom:1.25rem;font-size:.82rem;color:#0f766e;">
  {{ session('status') }}
</div>
@endif

@if(is_null($selectedPeriod) && $opportunities->isEmpty())

  <div class="articles-empty-state">
    <p class="articles-empty-state__icon" aria-hidden="true">🔎</p>
    <p>Nessun dato Search Console importato finora.</p>
    <p class="articles-empty-state__hint">
      <a href="{{ route('admin.search-opportunities.import-form') }}">Importa un export CSV</a> per iniziare a vedere opportunità,
      oppure attendi che compaiano ricerche interne senza risultati (nessun import richiesto per queste).
    </p>
  </div>

@else

  <p style="color:var(--admin-muted);font-size:.85rem;margin-bottom:1rem;">
    @if($selectedPeriod)
      Periodo Search Console: <strong>{{ \Illuminate\Support\Carbon::parse($selectedPeriod['period_start'])->format('d/m/Y') }}
      – {{ \Illuminate\Support\Carbon::parse($selectedPeriod['period_end'])->format('d/m/Y') }}</strong>
      (import più recente tra {{ $periods->count() }} disponibili).
      Soglia minima di evidenza: {{ \App\Services\SearchConsole\SearchOpportunityScoringService::MIN_IMPRESSIONS }} impression nel periodo,
      {{ \App\Services\SearchConsole\SearchOpportunityScoringService::MIN_INTERNAL_ZERO_RESULT_HITS }} ricerche per le opportunità interne.
    @else
      Nessun dato Search Console importato: sotto solo le ricerche interne su Kairus senza risultati
      (soglia minima {{ \App\Services\SearchConsole\SearchOpportunityScoringService::MIN_INTERNAL_ZERO_RESULT_HITS }} occorrenze).
    @endif
  </p>

  @if($coverage->isNotEmpty())
    <details open style="margin-bottom:1.25rem;">
      <summary style="cursor:pointer;font-size:.82rem;color:#374151;">Copertura dati ({{ $coverage->count() }})</summary>
      <div style="overflow-x:auto;margin-top:.6rem;">
        <table class="admin-table">
          <thead>
            <tr>
              <th scope="col">Property</th>
              <th scope="col">Periodo</th>
              <th scope="col">Tipo report</th>
              <th scope="col">Righe</th>
              <th scope="col">Assegnate</th>
              <th scope="col">Non assegnate</th>
              <th scope="col">Pagine osservate</th>
              <th scope="col">Importato il</th>
            </tr>
          </thead>
          <tbody>
            @foreach($coverage as $row)
              <tr>
                <td>{{ $row->property }}</td>
                <td>{{ $row->period_start->format('d/m/Y') }} – {{ $row->period_end->format('d/m/Y') }}</td>
                <td>{{ $row->report_type === \App\Models\SearchConsoleImportCoverage::REPORT_TYPE_QUERY_PAGE ? 'Query + Pagina' : 'Query' }}</td>
                <td>{{ number_format($row->row_count) }}</td>
                <td>{{ number_format($row->matched_count) }}</td>
                <td>{{ number_format($row->unmatched_count) }}</td>
                <td>{{ number_format($row->pages_observed_count) }}</td>
                <td>{{ $row->imported_at->timezone('Europe/Rome')->format('d/m/Y H:i') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </details>
  @endif

  @if($importHistory !== [])
    <details style="margin-bottom:1.25rem;">
      <summary style="cursor:pointer;font-size:.82rem;color:#374151;">Cronologia import ({{ count($importHistory) }})</summary>
      <div style="overflow-x:auto;margin-top:.6rem;">
        <table class="admin-table">
          <thead>
            <tr>
              <th scope="col">Periodo</th>
              <th scope="col">Importato il</th>
              <th scope="col">Righe</th>
            </tr>
          </thead>
          <tbody>
            @foreach($importHistory as $import)
              <tr>
                <td>{{ \Illuminate\Support\Carbon::parse($import['period_start'])->format('d/m/Y') }}
                  – {{ \Illuminate\Support\Carbon::parse($import['period_end'])->format('d/m/Y') }}</td>
                <td>{{ \Illuminate\Support\Carbon::parse($import['imported_at'])->timezone('Europe/Rome')->format('d/m/Y H:i') }}</td>
                <td>{{ number_format($import['row_count']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </details>
  @endif

  <form method="GET" action="{{ route('admin.search-opportunities') }}" class="articles-toolbar" style="margin-bottom:1.25rem;">
    <div class="articles-toolbar__field">
      <label class="form-label" for="tipo">Tipo di opportunità</label>
      <select id="tipo" name="tipo" class="form-select" onchange="this.form.submit()">
        <option value="">Tutti i tipi</option>
        @foreach($typeOptions as $value => $label)
          <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="articles-toolbar__field">
      <label class="form-label" for="stato">Stato</label>
      <select id="stato" name="stato" class="form-select" onchange="this.form.submit()">
        <option value="">Tutti gli stati</option>
        @foreach($statusOptions as $value => $label)
          <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
  </form>

  @if($opportunities->isEmpty())
    <div class="articles-empty-state">
      <p class="articles-empty-state__icon" aria-hidden="true">✅</p>
      <p>Nessuna opportunità trovata{{ $selectedType ? ' per questo tipo' : '' }}{{ $selectedStatus ? ' con questo stato' : '' }} in questo periodo.</p>
    </div>
  @else
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead>
          <tr>
            <th scope="col">Tipo</th>
            <th scope="col">Query</th>
            <th scope="col">Articolo</th>
            <th scope="col">Pagina</th>
            <th scope="col">Impression</th>
            <th scope="col">CTR</th>
            <th scope="col">Posizione</th>
            <th scope="col">Spiegazione</th>
            <th scope="col">Stato</th>
            <th scope="col">Decisione editoriale</th>
          </tr>
        </thead>
        <tbody>
          @foreach($opportunities as $opportunity)
            @php
              $currentStatus = $opportunityStatuses[$opportunity->key] ?? \App\Models\SearchOpportunityStatus::STATUS_NEW;
              $currentDecision = $opportunityDecisions[$opportunity->key] ?? null;
            @endphp
            <tr id="{{ \App\Services\SearchConsole\SearchOpportunity::anchorId($opportunity->key) }}">
              <td><span class="badge badge--filter">{{ $typeOptions[$opportunity->type] ?? $opportunity->type }}</span></td>
              <td>{{ $opportunity->query }}</td>
              <td>
                @if($opportunity->article)
                  <a href="{{ route('admin.articles.edit', $opportunity->article) }}">{{ Str::limit($opportunity->article->title, 40) }}</a>
                @else
                  <span style="color:var(--admin-faint);">—</span>
                @endif
              </td>
              <td>
                @if($opportunity->pageUrl && Str::startsWith($opportunity->pageUrl, ['http://', 'https://']))
                  <a href="{{ $opportunity->pageUrl }}" target="_blank" rel="noopener noreferrer">{{ Str::limit(parse_url($opportunity->pageUrl, PHP_URL_PATH) ?: $opportunity->pageUrl, 40) }}</a>
                @elseif($opportunity->pageUrl)
                  {{ Str::limit($opportunity->pageUrl, 40) }}
                @else
                  <span style="color:var(--admin-faint);">—</span>
                @endif
              </td>
              <td>{{ $opportunity->impressions }}</td>
              <td>{{ $opportunity->ctr !== null ? number_format($opportunity->ctr * 100, 1).'%' : '—' }}</td>
              <td>{{ $opportunity->position !== null ? number_format($opportunity->position, 1) : '—' }}</td>
              <td style="max-width:360px;font-size:.8rem;color:var(--admin-ink-soft);"><x-admin.analysis-detail label="Dettaglio del rilievo"><p>{{ $opportunity->explanation }}</p><p>Confronta impressioni, CTR e posizione sulla stessa finestra. Per registrare un intervento usa la decisione della riga.</p></x-admin.analysis-detail></td>
              <td>
                <form method="POST" action="{{ route('admin.search-opportunities.update-status') }}">
                  @csrf
                  <input type="hidden" name="opportunity_key" value="{{ $opportunity->key }}">
                  <label class="sr-only" for="status-{{ $loop->index }}">Stato per «{{ $opportunity->query }}»</label>
                  <select id="status-{{ $loop->index }}" name="status" class="form-select" onchange="this.form.submit()">
                    @foreach($statusOptions as $value => $label)
                      <option value="{{ $value }}" @selected($currentStatus === $value)>{{ $label }}</option>
                    @endforeach
                  </select>
                </form>
              </td>
              <td style="min-width:220px;">
                @if($currentDecision)
                  <div style="font-size:.78rem;margin-bottom:.4rem;">
                    <strong>{{ $decisionTypeOptions[$currentDecision->decision_type] ?? $currentDecision->decision_type }}</strong>
                    @if($currentDecision->article)
                      — <a href="{{ route('admin.articles.edit', $currentDecision->article_id) }}">{{ Str::limit($currentDecision->article->title, 30) }}</a>
                    @elseif($currentDecision->projectTask)
                      — <a href="{{ route('admin.progettazione.projects.tasks.edit', [$currentDecision->projectTask->project_id, $currentDecision->projectTask]) }}">{{ Str::limit($currentDecision->projectTask->title, 30) }}</a>
                    @endif
                    @if($currentDecision->rationale)
                      <div style="color:var(--admin-muted);">{{ Str::limit($currentDecision->rationale, 60) }}</div>
                    @endif
                    @if($currentDecision->baseline_captured_at)
                      <div style="color:var(--admin-faint);font-size:.72rem;margin-top:.2rem;">
                        Baseline ({{ $currentDecision->baseline_captured_at->format('d/m/Y') }}): {{ $currentDecision->baseline_clicks }} clic, {{ $currentDecision->baseline_impressions }} impression
                        @if($currentDecision->measured_28d_at)
                          · +28gg: {{ $currentDecision->measured_28d_clicks }} clic
                        @endif
                        @if($currentDecision->measured_90d_at)
                          · +90gg: {{ $currentDecision->measured_90d_clicks }} clic
                        @endif
                      </div>
                    @endif
                  </div>
                @endif
                <details>
                  <summary style="cursor:pointer;font-size:.76rem;color:#374151;">{{ $currentDecision ? 'Modifica decisione' : 'Registra decisione' }}</summary>
                  <form method="POST" action="{{ route('admin.search-opportunities.record-decision') }}" style="margin-top:.5rem;display:flex;flex-direction:column;gap:.4rem;">
                    @csrf
                    <input type="hidden" name="opportunity_key" value="{{ $opportunity->key }}">
                    <select name="decision_type" class="form-select" required>
                      <option value="">— Scegli —</option>
                      @foreach($decisionTypeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($currentDecision?->decision_type === $value)>{{ $label }}</option>
                      @endforeach
                    </select>
                    <input type="number" name="article_id" class="form-input" placeholder="ID articolo (aggiorna/sovrapposizione)"
                           value="{{ $currentDecision?->article_id ?? $opportunity->article?->id }}">
                    <textarea name="rationale" class="form-textarea" rows="2" placeholder="Motivazione (obbligatoria per sovrapposizione/ignora)">{{ $currentDecision?->rationale }}</textarea>
                    <button type="submit" class="btn btn--outline btn--sm">Salva</button>
                  </form>
                </details>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

@endif

@endsection
