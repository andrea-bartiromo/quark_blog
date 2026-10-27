@extends('layouts.admin')
@section('title','Baseline Search Console')
@section('content')
<div class="admin-topbar">
  <h1 class="admin-page-title">Baseline Search Console</h1>
  <a href="{{ route('admin.search-opportunities') }}" class="btn btn--outline">Opportunità di ricerca →</a>
</div>
@if($periods->isEmpty())
  <div class="articles-empty-state"><p>Nessun dato Search Console importato finora.</p></div>
@else
  <form method="GET" action="{{ route('admin.search-console-baseline-report') }}" class="articles-toolbar" style="margin-bottom:1.25rem;">
    <div class="articles-toolbar__field">
      <label class="form-label" for="periodo">Periodo</label>
      <select id="periodo" name="periodo" class="form-select" onchange="this.form.submit()">
        @foreach($periods as $index => $period)
          <option value="{{ $index }}" @selected($selectedIndex === $index)>{{ \Illuminate\Support\Carbon::parse($period['period_start'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($period['period_end'])->format('d/m/Y') }}</option>
        @endforeach
      </select>
    </div>
  </form>

  @if(! $report['has_data'])
    <div class="articles-empty-state">
      <p class="articles-empty-state__icon" aria-hidden="true">🕳️</p>
      <p>Totale aggregato non misurato per questo periodo.</p>
      <p class="articles-empty-state__hint">I segmenti per dispositivo sotto sono solo read-only e non vengono sommati per ricostruirlo.</p>
    </div>
  @else
    <h2 style="font-size:1rem;margin-bottom:.6rem;">Totale aggregato</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.5rem;">
      @foreach(['Clic' => number_format($report['totals']['clicks']), 'Impression' => number_format($report['totals']['impressions']), 'CTR medio' => $report['totals']['ctr'] !== null ? number_format($report['totals']['ctr'] * 100, 1).'%' : '—', 'Posizione media' => $report['totals']['position'] !== null ? number_format($report['totals']['position'], 1) : '—'] as $label => $value)
        <div class="admin-card" style="padding:1rem;"><p style="color:var(--admin-muted);font-size:.78rem;margin:0 0 .25rem;">{{ $label }}</p><p style="font-size:1.4rem;font-weight:600;margin:0;">{{ $value }}</p></div>
      @endforeach
    </div>
  @endif

  <h2 style="font-size:1rem;margin:1.5rem 0 .6rem;">Breakdown per dispositivo</h2>
  <p style="color:var(--admin-muted);font-size:.8rem;">Read-only: <strong>all</strong> è l'export aggregato; mobile, desktop e tablet non vengono mai sommati al totale. Il Paese non è misurato.</p>
  <div style="overflow-x:auto;margin-bottom:1.5rem;">
    <table class="admin-table">
      <thead><tr><th>Dispositivo</th><th>Stato</th><th>Clic</th><th>Impression</th><th>CTR</th><th>Posizione</th><th>Righe importate</th><th>Report</th></tr></thead>
      <tbody>
      @forelse($report['device_breakdown'] as $device)
        <tr><td>{{ $device['device'] === 'all' ? 'Aggregato (all)' : ucfirst($device['device']) }}</td><td>{{ $device['status'] === 'available' ? 'Disponibile' : 'Dato assente' }}</td><td>{{ number_format($device['clicks']) }}</td><td>{{ number_format($device['impressions']) }}</td><td>{{ $device['ctr'] !== null ? number_format($device['ctr'] * 100, 1).'%' : '—' }}</td><td>{{ $device['position'] !== null ? number_format($device['position'], 1) : '—' }}</td><td>{{ number_format($device['rows_imported']) }}</td><td>{{ $device['report_types'] === [] ? '—' : implode(', ', $device['report_types']) }}</td></tr>
      @empty
        <tr><td colspan="8">Nessun import per dispositivo.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>

  @if($report['has_data'])
    <h2 style="font-size:1rem;margin-bottom:.6rem;">Top landing page organiche</h2>
    <div style="overflow-x:auto;margin-bottom:1.5rem;"><table class="admin-table"><thead><tr><th>Pagina</th><th>Clic</th><th>Impression</th><th>CTR</th><th>Posizione</th></tr></thead><tbody>
      @forelse($report['top_landing_pages'] as $page)
        <tr><td>{{ Str::limit($page['page_url'], 50) }}</td><td>{{ number_format($page['clicks']) }}</td><td>{{ number_format($page['impressions']) }}</td><td>{{ $page['ctr'] !== null ? number_format($page['ctr'] * 100, 1).'%' : '—' }}</td><td>{{ $page['position'] !== null ? number_format($page['position'], 1) : '—' }}</td></tr>
      @empty <tr><td colspan="5">Nessuna pagina osservata.</td></tr>
      @endforelse
    </tbody></table></div>
  @endif
@endif
@endsection
