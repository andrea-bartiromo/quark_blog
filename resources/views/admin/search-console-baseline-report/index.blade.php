@extends('layouts.admin')
@section('title','Baseline Search Console')
@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Baseline Search Console</h1>
  <a href="{{ route('admin.search-opportunities') }}" class="btn btn--outline">Opportunità di ricerca →</a>
</div>

@if($periods->isEmpty())

  <div class="articles-empty-state">
    <p class="articles-empty-state__icon" aria-hidden="true">🔎</p>
    <p>Nessun dato Search Console importato finora.</p>
    <p class="articles-empty-state__hint">
      <a href="{{ route('admin.search-opportunities.import-form') }}">Importa un export CSV</a> per iniziare a vedere questo report.
    </p>
  </div>

@else

  <form method="GET" action="{{ route('admin.search-console-baseline-report') }}" class="articles-toolbar" style="margin-bottom:1.25rem;">
    <div class="articles-toolbar__field">
      <label class="form-label" for="periodo">Periodo</label>
      <select id="periodo" name="periodo" class="form-select" onchange="this.form.submit()">
        @foreach($periods as $index => $period)
          <option value="{{ $index }}" @selected($selectedIndex === $index)>
            {{ \Illuminate\Support\Carbon::parse($period['period_start'])->format('d/m/Y') }}
            – {{ \Illuminate\Support\Carbon::parse($period['period_end'])->format('d/m/Y') }}
          </option>
        @endforeach
      </select>
    </div>
  </form>

  <h2 style="font-size:1rem;margin:0 0 .6rem;">Baseline Query — breakdown per dispositivo</h2>
  <p style="color:var(--admin-muted);font-size:.8rem;margin-bottom:1rem;">
    Read-only: <strong>all</strong> è l'export aggregato; mobile, desktop e tablet non vengono mai sommati al totale. Il Paese non è misurato.
  </p>
  <div style="overflow-x:auto;margin-bottom:1.5rem;">
    <table class="admin-table">
      <thead>
        <tr>
          <th scope="col">Dispositivo</th>
          <th scope="col">Stato</th>
          <th scope="col">Clic</th>
          <th scope="col">Impression</th>
          <th scope="col">CTR</th>
          <th scope="col">Posizione</th>
          <th scope="col">Righe importate</th>
          <th scope="col">Report disponibile</th>
        </tr>
      </thead>
      <tbody>
        @forelse($report['device_breakdown'] as $device)
          <tr>
            <td>{{ $device['device'] === 'all' ? 'Aggregato (all)' : ucfirst($device['device']) }}</td>
            <td><x-admin.analysis-detail label="Copertura del dispositivo" :action="route('admin.search-opportunities.import-form')"><p>{{ $device['status'] === 'available' ? 'Disponibile' : 'Dato assente' }}</p><p>La disponibilità si riferisce al dispositivo e al periodo selezionati. Un dato assente richiede il relativo export.</p></x-admin.analysis-detail></td>
            <td>{{ number_format($device['clicks']) }}</td>
            <td>{{ number_format($device['impressions']) }}</td>
            <td>{{ $device['ctr'] !== null ? number_format($device['ctr'] * 100, 1).'%' : '—' }}</td>
            <td>{{ $device['position'] !== null ? number_format($device['position'], 1) : '—' }}</td>
            <td>{{ number_format($device['rows_imported']) }}</td>
            <td>{{ $device['report_types'] === [] ? '—' : implode(', ', $device['report_types']) }}</td>
          </tr>
        @empty
          <tr><td colspan="8">Nessun import per dispositivo in questo periodo.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if(! $report['has_data'])
    <div class="articles-empty-state">
      <p class="articles-empty-state__icon" aria-hidden="true">🕳️</p>
      <p>Totale aggregato non misurato per questo periodo.</p>
      <p class="articles-empty-state__hint">I segmenti eventualmente disponibili sono mostrati sopra e non vengono sommati per ricostruirlo.</p>
    </div>
  @else

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.5rem;">
      <div class="admin-card" style="padding:1rem;">
        <p style="color:var(--admin-muted);font-size:.78rem;margin:0 0 .25rem;">Clic</p>
        <p style="font-size:1.4rem;font-weight:600;margin:0;">{{ number_format($report['totals']['clicks']) }}</p>
      </div>
      <div class="admin-card" style="padding:1rem;">
        <p style="color:var(--admin-muted);font-size:.78rem;margin:0 0 .25rem;">Impression</p>
        <p style="font-size:1.4rem;font-weight:600;margin:0;">{{ number_format($report['totals']['impressions']) }}</p>
      </div>
      <div class="admin-card" style="padding:1rem;">
        <p style="color:var(--admin-muted);font-size:.78rem;margin:0 0 .25rem;">CTR medio</p>
        <p style="font-size:1.4rem;font-weight:600;margin:0;">{{ $report['totals']['ctr'] !== null ? number_format($report['totals']['ctr'] * 100, 1).'%' : '—' }}</p>
      </div>
      <div class="admin-card" style="padding:1rem;">
        <p style="color:var(--admin-muted);font-size:.78rem;margin:0 0 .25rem;">Posizione media</p>
        <p style="font-size:1.4rem;font-weight:600;margin:0;">{{ $report['totals']['position'] !== null ? number_format($report['totals']['position'], 1) : '—' }}</p>
      </div>
    </div>

    <p style="color:var(--admin-muted);font-size:.8rem;margin-bottom:1.5rem;">
      ℹ️ Il totale usa esclusivamente l'export aggregato <code>all</code>. Il breakdown dispositivo è read-only; il Paese resta non misurato.
    </p>

    <h2 style="font-size:1rem;margin-bottom:.6rem;">Top landing page organiche</h2>
    @if(empty($report['top_landing_pages']))
      <p style="color:var(--admin-faint);font-size:.85rem;margin-bottom:1.5rem;">Nessuna pagina osservata in questo periodo.</p>
    @else
      <div style="overflow-x:auto;margin-bottom:1.5rem;">
        <table class="admin-table">
          <thead>
            <tr>
              <th scope="col">Pagina</th>
              <th scope="col">Clic</th>
              <th scope="col">Impression</th>
              <th scope="col">CTR</th>
              <th scope="col">Posizione</th>
            </tr>
          </thead>
          <tbody>
            @foreach($report['top_landing_pages'] as $page)
              <tr>
                <td>
                  @if(Str::startsWith($page['page_url'], ['http://', 'https://']))
                    <a href="{{ $page['page_url'] }}" target="_blank" rel="noopener noreferrer">{{ Str::limit(parse_url($page['page_url'], PHP_URL_PATH) ?: $page['page_url'], 50) }}</a>
                  @else
                    {{ Str::limit($page['page_url'], 50) }}
                  @endif
                </td>
                <td>{{ number_format($page['clicks']) }}</td>
                <td>{{ number_format($page['impressions']) }}</td>
                <td>{{ $page['ctr'] !== null ? number_format($page['ctr'] * 100, 1).'%' : '—' }}</td>
                <td>{{ $page['position'] !== null ? number_format($page['position'], 1) : '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

    <h2 style="font-size:1rem;margin-bottom:.6rem;">Query non-brand</h2>
    @if(empty($report['non_brand_queries']))
      <p style="color:var(--admin-faint);font-size:.85rem;margin-bottom:1.5rem;">Nessuna query non-brand in questo periodo.</p>
    @else
      <div style="overflow-x:auto;margin-bottom:1.5rem;">
        <table class="admin-table">
          <thead>
            <tr>
              <th scope="col">Query</th>
              <th scope="col">Clic</th>
              <th scope="col">Impression</th>
              <th scope="col">CTR</th>
              <th scope="col">Posizione</th>
            </tr>
          </thead>
          <tbody>
            @foreach($report['non_brand_queries'] as $q)
              <tr>
                <td>{{ $q['query'] }}</td>
                <td>{{ number_format($q['clicks']) }}</td>
                <td>{{ number_format($q['impressions']) }}</td>
                <td>{{ $q['ctr'] !== null ? number_format($q['ctr'] * 100, 1).'%' : '—' }}</td>
                <td>{{ $q['position'] !== null ? number_format($q['position'], 1) : '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

    @php
      // Codex (PR #586, P2, reale): admin.search-opportunities mostra
      // sempre l'ultimo periodo disponibile (SearchOpportunityController
      // non supporta ancora la selezione di un periodo storico) — un link
      // di drill-down qui porterebbe a dati di un periodo diverso da
      // quello selezionato in questa pagina, se non è l'ultimo. Il
      // conteggio resta comunque corretto e visibile, solo non cliccabile.
      $canDrillDownToLatestPeriod = $selectedIndex === 0;
    @endphp
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
      @foreach([
        ['type' => \App\Services\SearchConsole\SearchOpportunityScoringService::TYPE_HIGH_IMPRESSION_LOW_CTR, 'label' => 'Molte impression, CTR basso', 'count' => count($report['high_impression_low_ctr'])],
        ['type' => \App\Services\SearchConsole\SearchOpportunityScoringService::TYPE_NEAR_PAGE_ONE, 'label' => 'Posizione 11–20', 'count' => count($report['near_page_one'])],
        ['type' => \App\Services\SearchConsole\SearchOpportunityScoringService::TYPE_NO_STRONG_LANDING_PAGE, 'label' => 'Nessuna landing page forte', 'count' => count($report['no_strong_landing_page'])],
      ] as $card)
        @if($canDrillDownToLatestPeriod)
          <a href="{{ route('admin.search-opportunities', ['tipo' => $card['type']]) }}" class="admin-card" style="padding:1rem;display:block;">
            <p style="color:var(--admin-muted);font-size:.78rem;margin:0 0 .25rem;">{{ $card['label'] }}</p>
            <p style="font-size:1.4rem;font-weight:600;margin:0;">{{ $card['count'] }}</p>
          </a>
        @else
          <div class="admin-card" style="padding:1rem;">
            <p style="color:var(--admin-muted);font-size:.78rem;margin:0 0 .25rem;">{{ $card['label'] }}</p>
            <p style="font-size:1.4rem;font-weight:600;margin:0;">{{ $card['count'] }}</p>
            <p style="color:var(--admin-faint);font-size:.72rem;margin:.35rem 0 0;">Vai al periodo più recente per aprire il dettaglio.</p>
          </div>
        @endif
      @endforeach
    </div>

  @endif

  <section style="margin-top:2rem;">
    <h2 style="font-size:1rem;margin:0 0 .6rem;">Baseline pagine da export nativo Search Console</h2>
    <p style="color:var(--admin-muted);font-size:.8rem;margin-bottom:1rem;">
      Fonte separata dai report Query e Query+Pagina. <strong>all</strong> è l'unico totale page-only misurato; i dispositivi non vengono sommati.
    </p>
    <div style="overflow-x:auto;margin-bottom:1.25rem;">
      <table class="admin-table">
        <thead><tr><th scope="col">Dispositivo</th><th scope="col">Stato</th><th scope="col">Clic</th><th scope="col">Impression</th><th scope="col">CTR</th><th scope="col">Posizione</th><th scope="col">Righe importate</th><th scope="col">Report disponibile</th></tr></thead>
        <tbody>
          @forelse($report['page_baseline']['device_breakdown'] as $device)
            <tr>
              <td>{{ $device['device'] === 'all' ? 'Aggregato (all)' : ucfirst($device['device']) }}</td>
              <td>{{ $device['status'] === 'available' ? 'Disponibile' : 'Dato assente' }}</td>
              <td>{{ number_format($device['clicks']) }}</td>
              <td>{{ number_format($device['impressions']) }}</td>
              <td>{{ $device['ctr'] !== null ? number_format($device['ctr'] * 100, 1).'%' : '—' }}</td>
              <td>{{ $device['position'] !== null ? number_format($device['position'], 1) : '—' }}</td>
              <td>{{ number_format($device['rows_imported']) }}</td>
              <td>{{ $device['report_types'] === [] ? '—' : implode(', ', $device['report_types']) }}</td>
            </tr>
          @empty
            <tr><td colspan="8">Nessun export Pagine importato per questo periodo.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if(! $report['page_baseline']['has_data'])
      <p style="color:var(--admin-faint);font-size:.85rem;">Totale page-only aggregato non misurato per questo periodo.</p>
    @elseif(empty($report['page_baseline']['top_pages']))
      <p style="color:var(--admin-faint);font-size:.85rem;">Nessuna pagina osservata nell'export aggregato.</p>
    @else
      <div style="overflow-x:auto;">
        <table class="admin-table">
          <thead><tr><th scope="col">Pagina</th><th scope="col">Clic</th><th scope="col">Impression</th><th scope="col">CTR</th><th scope="col">Posizione</th></tr></thead>
          <tbody>
            @foreach($report['page_baseline']['top_pages'] as $page)
              <tr>
                <td>
                  @if(Str::startsWith($page['page_url'], ['http://', 'https://']))
                    <a href="{{ $page['page_url'] }}" target="_blank" rel="noopener noreferrer">{{ Str::limit(parse_url($page['page_url'], PHP_URL_PATH) ?: $page['page_url'], 50) }}</a>
                  @else
                    {{ Str::limit($page['page_url'], 50) }}
                  @endif
                </td>
                <td>{{ number_format($page['clicks']) }}</td>
                <td>{{ number_format($page['impressions']) }}</td>
                <td>{{ $page['ctr'] !== null ? number_format($page['ctr'] * 100, 1).'%' : '—' }}</td>
                <td>{{ $page['position'] !== null ? number_format($page['position'], 1) : '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

@endif

@endsection
