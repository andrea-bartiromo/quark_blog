@extends('layouts.admin')
@section('title', 'Registro 404')
@section('content')
<div class="admin-topbar"><h1 class="admin-page-title">Registro 404</h1></div>
<p><a href="{{ route('admin.public-health') }}">Torna a Salute pubblica</a></p>

<section class="admin-card">
  <h2>Traffico per periodo</h2>
  <p>Due intervalli di sette giorni completi in Europe/Rome. Sono conteggiati i percorsi distinti e tutte le richieste 404 registrate nel periodo.</p>
  <table class="admin-table">
    <thead><tr><th>Periodo inclusivo</th><th>URL unici</th><th>Richieste</th></tr></thead>
    <tbody>
      @foreach($periods as $period)
        <tr><td>{{ $period['start'] }} – {{ $period['end'] }}</td><td>{{ $period['metrics']->urls ?? 'Dati insufficienti' }}</td><td>{{ $period['metrics']->requests ?? 'Dati insufficienti' }}</td></tr>
      @endforeach
    </tbody>
  </table>
</section>
<section class="admin-card">
  <h2>Cronologia del registro</h2>
  <div style="overflow-x:auto">
    <table class="admin-table">
      <thead><tr><th>URL</th><th>Verifica</th><th>Richieste totali</th><th>Prima e ultima occorrenza</th><th>Stato editoriale</th></tr></thead>
      <tbody>
        @forelse($hits as $hit)
          @php($row = $rows[$hit->id])
          <tr>
            <td><code>{{ $hit->path }}</code></td>
            <td>
              <details>
                <summary>{{ $row['classification'] }}</summary>
                <p>{{ $row['proof'] }}</p>
                @if($row['checked_at'])
                  <p>HTTP {{ $row['http_status'] ?? '—' }} · {{ $row['checked_at']->copy()->timezone('Europe/Rome')->format('d/m/Y H:i:s') }}</p>
                @endif
                @if($row['source']) <p>Pagina sorgente <code>{{ $row['source'] }}</code></p> @endif
                @include('admin.partials.public-link-repair-action')
                @if($hit->last_referer) <p>Referrer registrato <code>{{ $hit->last_referer }}</code></p> @endif
              </details>
            </td>
            <td>{{ $hit->hits }}</td>
            <td>{{ $hit->first_seen_at?->copy()->timezone('Europe/Rome')->format('d/m/Y H:i') }} – {{ $hit->last_seen_at?->copy()->timezone('Europe/Rome')->format('d/m/Y H:i') }}</td>
            <td><x-admin.finding-status-cell domain="not_found" :finding-key="$row['finding_key']" :status="$statuses[$row['finding_key']] ?? \App\Models\AuditFindingStatus::STATUS_NEW" :status-options="$statusOptions" /></td>
          </tr>
        @empty
          <tr><td colspan="5">Nessun URL nel registro.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $hits->links() }}
</section>
@endsection
