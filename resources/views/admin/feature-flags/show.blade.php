@extends('layouts.admin')
@section('title', 'Feature flag — '.$flag->key)

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Feature flag — <code>{{ $flag->key }}</code></h1>
</div>

@if(session('error'))
<div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;
            padding:.75rem 1rem;margin-bottom:1rem;color:#991b1b;font-size:.85rem;">
  {{ session('error') }}
</div>
@endif

@php
  // Un rollback ha bisogno di ALMENO un cambiamento reale registrato
  // (from_enabled non nullo): la sola riga "created" non basta, il flag è
  // già nel suo stato iniziale — vedi FeatureFlagService::rollback().
  $canRollback = $flag->activityLogs->contains(fn ($log) => ! is_null($log->from_enabled));
@endphp

<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:1.5rem;align-items:start;">

  <div>
    <div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;margin-bottom:1.5rem;">
      <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.85rem;flex-wrap:wrap;">
        @if($flag->enabled)
        <span style="background:#d1fae5;color:#065f46;padding:.2rem .55rem;border-radius:999px;font-size:.76rem;">Attivo</span>
        @else
        <span style="background:#f3f4f6;color:#6b7280;padding:.2rem .55rem;border-radius:999px;font-size:.76rem;">Disattivo</span>
        @endif
        <span style="font-size:.76rem;color:#6b7280;">Creato il {{ $flag->created_at->toDateString() }}</span>
      </div>

      <h3 style="margin-top:0;">{{ $flag->label }}</h3>
      <p style="white-space:pre-wrap;color:#111827;">{{ $flag->description ?: '(nessuna descrizione)' }}</p>
    </div>

    <div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;">
      <h3 style="margin-top:0;">Modifica etichetta/descrizione</h3>

      {{--
          Cantiere 99 (100 cantieri Kairus). Trovato in review (Codex, P2):
          questa pagina non mostrava mai $errors, a differenza di
          create.blade.php — un'etichetta oltre i 120 caratteri veniva
          respinta dalla validazione, il redirect tornava qui con
          old('label') ancora popolato, ma nessun messaggio spiegava
          perché "Salva" sembrava non aver fatto nulla.
      --}}
      @if($errors->any())
      <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;
                  padding:.75rem 1rem;margin-bottom:1rem;color:#991b1b;font-size:.85rem;">
        <ul style="margin:0;padding-left:1.1rem;">
          @foreach($errors->all() as $message)
          <li>{{ $message }}</li>
          @endforeach
        </ul>
      </div>
      @endif

      <form method="POST" action="{{ route('admin.feature-flags.update', $flag) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
          <label class="form-label" for="label">Etichetta *</label>
          <input type="text" id="label" name="label" value="{{ old('label', $flag->label) }}" required maxlength="120" class="form-input">
          @error('label')<div style="font-size:.72rem;color:#991b1b;margin-top:.25rem;">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Descrizione</label>
          <textarea id="description" name="description" class="form-input" rows="4" maxlength="1000">{{ old('description', $flag->description) }}</textarea>
          @error('description')<div style="font-size:.72rem;color:#991b1b;margin-top:.25rem;">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn--primary btn--sm">Salva</button>
      </form>
    </div>
  </div>

  <div>
    <div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;margin-bottom:1.5rem;">
      <h3 style="margin-top:0;">Azioni</h3>

      <form method="POST" action="{{ route('admin.feature-flags.toggle', $flag) }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="enabled" value="{{ $flag->enabled ? '0' : '1' }}">

        <div class="form-group">
          <label class="form-label" for="toggle-reason">Motivo (opzionale)</label>
          <input type="text" id="toggle-reason" name="reason" class="form-input" maxlength="500"
                 placeholder="es. incidente in produzione, rollout completato...">
        </div>

        <button type="submit" class="btn btn--primary btn--sm">
          {{ $flag->enabled ? 'Disattiva' : 'Attiva' }}
        </button>
      </form>

      @if($canRollback)
      <form method="POST" action="{{ route('admin.feature-flags.rollback', $flag) }}" style="margin-top:.75rem;">
        @csrf
        <button type="submit" class="btn btn--secondary btn--sm">Annulla ultimo cambiamento</button>
      </form>
      @else
      <p style="font-size:.78rem;color:#6b7280;margin-top:.75rem;">Nessun cambiamento da annullare.</p>
      @endif

      <form method="POST" action="{{ route('admin.feature-flags.destroy', $flag) }}" style="margin-top:.75rem;"
            onsubmit="return confirm('Eliminare definitivamente questo feature flag e il suo audit trail?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn--secondary btn--sm">Elimina flag</button>
      </form>
    </div>

    <div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;">
      <h3 style="margin-top:0;">Cronologia</h3>
      <ul style="list-style:none;padding:0;margin:0;font-size:.78rem;color:#6b7280;">
        @foreach($flag->activityLogs as $log)
        <li style="padding:.5rem 0;border-bottom:1px solid #f3f4f6;">
          @if($log->action === \App\Models\FeatureFlagActivityLog::ACTION_CREATED)
            Creato {{ $log->to_enabled ? 'attivo' : 'disattivo' }} da {{ $log->actor?->name ?? '—' }}
          @elseif($log->action === \App\Models\FeatureFlagActivityLog::ACTION_ROLLED_BACK)
            Annullato: {{ $log->from_enabled ? 'attivo' : 'disattivo' }} → {{ $log->to_enabled ? 'attivo' : 'disattivo' }}
            di {{ $log->actor?->name ?? '—' }}
          @else
            {{ $log->from_enabled ? 'attivo' : 'disattivo' }} → {{ $log->to_enabled ? 'attivo' : 'disattivo' }}
            di {{ $log->actor?->name ?? '—' }}
          @endif
          @if($log->reason)
          <br><em>{{ $log->reason }}</em>
          @endif
          <br>
          <span>{{ $log->created_at->toDateTimeString() }}</span>
        </li>
        @endforeach
      </ul>
    </div>
  </div>

</div>

@endsection
