{{--
    Cantiere 99 (programma "100 cantieri Kairus"): elenco dei feature flag
    interni — interruttori per il codice applicativo, mai una preferenza
    lettore. Si legga il docblock del modello FeatureFlag.
--}}
@extends('layouts.admin')
@section('title', 'Feature flag')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Feature flag</h1>
  <a href="{{ route('admin.feature-flags.create') }}" class="btn btn--primary btn--sm">Nuovo flag</a>
</div>

<div style="background:#f0fdfa;border:1px solid #99f6e4;border-radius:8px;
            padding:.85rem 1.1rem;margin-bottom:1.25rem;font-size:.82rem;color:#0f766e;">
  ℹ️ Interruttori interni per il codice applicativo (es. <code>FeatureFlag::enabled('...')</code>),
  mai una preferenza del lettore. Ogni attivazione/disattivazione è tracciata; l'ultimo
  cambiamento può essere annullato dalla pagina di dettaglio del flag.
</div>

@if($flags->isEmpty())
<div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);
            padding:3rem;text-align:center;color:#6b7280;">
  <p style="font-size:1.5rem;margin-bottom:.5rem;">🚩</p>
  <p>Nessun feature flag ancora creato.</p>
</div>
@else
<div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);overflow-x:auto;">
  <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
    <thead>
      <tr style="text-align:left;border-bottom:1px solid #e5e7eb;">
        <th style="padding:.75rem 1rem;">Chiave</th>
        <th style="padding:.75rem 1rem;">Etichetta</th>
        <th style="padding:.75rem 1rem;">Stato</th>
        <th style="padding:.75rem 1rem;">Ultima modifica</th>
        <th style="padding:.75rem 1rem;">Azioni</th>
      </tr>
    </thead>
    <tbody>
      @foreach($flags as $flag)
      <tr style="border-bottom:1px solid #f3f4f6;">
        <td style="padding:.75rem 1rem;">
          <a href="{{ route('admin.feature-flags.show', $flag) }}"><code>{{ $flag->key }}</code></a>
        </td>
        <td style="padding:.75rem 1rem;">{{ $flag->label }}</td>
        <td style="padding:.75rem 1rem;">
          @if($flag->enabled)
          <span style="background:#d1fae5;color:#065f46;padding:.2rem .55rem;border-radius:999px;font-size:.76rem;">Attivo</span>
          @else
          <span style="background:#f3f4f6;color:#6b7280;padding:.2rem .55rem;border-radius:999px;font-size:.76rem;">Disattivo</span>
          @endif
        </td>
        <td style="padding:.75rem 1rem;">{{ $flag->updated_at->toDateTimeString() }}</td>
        <td style="padding:.75rem 1rem;">
          <form method="POST" action="{{ route('admin.feature-flags.toggle', $flag) }}" style="display:inline;">
            @csrf
            @method('PATCH')
            <input type="hidden" name="enabled" value="{{ $flag->enabled ? '0' : '1' }}">
            <button type="submit" class="btn btn--secondary btn--sm">{{ $flag->enabled ? 'Disattiva' : 'Attiva' }}</button>
          </form>
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endif

@endsection
