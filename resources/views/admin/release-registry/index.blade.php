@extends('layouts.admin')

@section('title', 'Cronologia release')

@section('content')
<style>
  .release-history { --border:#e5e7eb; --muted:#64748b; --card:#fff; --accent:#0f766e; color:#172033; }
  .release-history__header { display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; margin-bottom:1.5rem; }
  .release-history__eyebrow { color:var(--accent); font-size:.72rem; font-weight:800; letter-spacing:.1em; text-transform:uppercase; }
  .release-history__subtitle { color:var(--muted); max-width:54rem; }
  .release-history__card { background:var(--card); border:1px solid var(--border); border-radius:14px; padding:1.25rem; margin-bottom:1rem; }
  .release-history__sha { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; word-break:break-all; font-weight:700; }
  .release-history__table-wrap { overflow-x:auto; }
  .release-history table { width:100%; border-collapse:collapse; font-size:.9rem; }
  .release-history th, .release-history td { padding:.85rem .7rem; text-align:left; border-bottom:1px solid var(--border); vertical-align:top; }
  .release-history th { color:var(--muted); font-size:.72rem; text-transform:uppercase; letter-spacing:.08em; }
  .release-history__status { display:inline-block; padding:.25rem .55rem; border-radius:999px; background:#d1fae5; color:#065f46; font-size:.75rem; font-weight:800; }
  .release-history__empty { color:var(--muted); padding:1.5rem 0 .25rem; }
</style>

<div class="release-history">
  <header class="release-history__header">
    <div>
      <div class="release-history__eyebrow">Sistema · sola lettura</div>
      <h1>Cronologia release online</h1>
      <p class="release-history__subtitle">Registra solo revisioni distribuite con successo. I record oltre {{ $retentionDays }} giorni vengono rimossi automaticamente due volte al mese; non conserva diff né copie del repository.</p>
    </div>
  </header>

  <section class="release-history__card" aria-labelledby="release-current-heading">
    <h2 id="release-current-heading">Attualmente online</h2>
    @if ($currentRevision)
      <p class="release-history__sha">{{ $currentRevision }}</p>
      <span class="release-history__status">Release attiva</span>
    @else
      <p class="release-history__empty">La revisione attiva non è disponibile nel file REVISION di questa release.</p>
    @endif
  </section>

  <section class="release-history__card" aria-labelledby="release-history-heading">
    <h2 id="release-history-heading">Release registrate</h2>
    @if (! $enabled)
      <p class="release-history__empty">Il registro non è ancora configurato in produzione.</p>
    @elseif ($history === [])
      <p class="release-history__empty">Nessun deploy è stato ancora registrato.</p>
    @else
      <div class="release-history__table-wrap">
        <table>
          <thead><tr><th>Revisione</th><th>Distribuita (UTC)</th><th>Verificata</th><th>Misurata</th></tr></thead>
          <tbody>
          @foreach ($history as $entry)
            <tr>
              <td class="release-history__sha">{{ $entry['revision'] }}</td>
              <td>{{ $entry['stages']['deployed'] ?? '—' }}</td>
              <td>{{ $entry['stages']['verified'] ?? '—' }}</td>
              <td>{{ $entry['stages']['measured'] ?? '—' }}</td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
</div>
@endsection
