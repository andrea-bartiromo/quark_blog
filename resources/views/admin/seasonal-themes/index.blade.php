@extends('layouts.admin')

@section('title', 'Temi stagionali')

@section('content')
@php
    $configuredEnabled = $themes->where('enabled', true)->whereNull('manual_disabled_at')->count();
@endphp

<style>
  .seasonal-page { max-width: 1120px; }
  .seasonal-intro { display:flex; gap:1.25rem; justify-content:space-between; align-items:flex-start; margin-bottom:1.5rem; }
  .seasonal-card { background:#fff; border:1px solid #e5e7eb; border-radius:12px; box-shadow:0 1px 3px rgba(15,23,42,.06); padding:1.25rem; margin-bottom:1rem; }
  .seasonal-card h2, .seasonal-card h3 { margin:0; color:#111827; }
  .seasonal-card p { color:#4b5563; line-height:1.55; }
  .seasonal-status { display:inline-flex; align-items:center; gap:.4rem; border-radius:999px; padding:.3rem .65rem; font-size:.8rem; font-weight:700; }
  .seasonal-status--ready { background:#dcfce7; color:#166534; }
  .seasonal-status--off { background:#f3f4f6; color:#4b5563; }
  .seasonal-status--blocked { background:#fef3c7; color:#92400e; }
  .seasonal-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:1rem; margin:1rem 0; }
  .seasonal-grid label { display:grid; gap:.35rem; color:#374151; font-size:.84rem; font-weight:600; }
  .seasonal-grid input, .seasonal-grid select { min-width:0; padding:.58rem .65rem; border:1px solid #d1d5db; border-radius:7px; font:inherit; color:#111827; background:#fff; }
  .seasonal-check { display:flex !important; align-items:center; gap:.5rem; padding-top:1.55rem; }
  .seasonal-check input { width:auto; }
  .seasonal-actions { display:flex; flex-wrap:wrap; gap:.65rem; align-items:center; margin-top:1rem; }
  .seasonal-actions form { margin:0; }
  .seasonal-note { border-left:4px solid #0d9488; background:#f0fdfa; color:#115e59; border-radius:8px; padding:.85rem 1rem; margin-bottom:1.25rem; font-size:.9rem; }
  .seasonal-details summary { cursor:pointer; color:#0f766e; font-weight:700; }
  @media (max-width: 850px) { .seasonal-intro { display:block; } .seasonal-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 520px) { .seasonal-grid { grid-template-columns:1fr; } .seasonal-check { padding-top:0; } }
</style>

<div class="seasonal-page">
  <div class="seasonal-intro">
    <div>
      <h1 class="admin-page-title">Temi stagionali</h1>
      <p style="margin:.4rem 0 0;color:#6b7280;">Programma un tema pubblico con date locali Europe/Rome. L’attivazione viene valutata a ogni richiesta, senza cron.</p>
    </div>
    <span class="seasonal-status {{ $configuredEnabled ? 'seasonal-status--ready' : 'seasonal-status--off' }}">
      {{ $configuredEnabled ? $configuredEnabled.' configurat'.($configuredEnabled === 1 ? 'o' : 'i').' e abilitato'.($configuredEnabled === 1 ? '' : 'i') : 'Nessun tema abilitato' }}
    </span>
  </div>

  @if(session('success'))
    <div class="seasonal-note" role="status">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="seasonal-card" role="alert" style="border-color:#fca5a5;background:#fff7f7;">
      <strong>Controlla i dati inseriti</strong>
      <ul style="margin:.5rem 0 0;padding-left:1.25rem;">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="seasonal-note">
    <strong>Natale 2026–27:</strong> 1 dicembre 2026, 00:00 — 7 gennaio 2027, 00:00 (Europe/Rome). Il tema è inattivo finché non spunti “Abilita”. L’anteprima resta privata e non viene condivisa dalla cache.
  </div>

  <section class="seasonal-card" aria-labelledby="new-seasonal-theme">
    <h2 id="new-seasonal-theme">Nuova ricorrenza</h2>
    <p>Usa solo temi presenti nel catalogo. Il codice non accetta CSS o HTML personalizzato.</p>
    <form method="POST" action="{{ route('admin.seasonal-themes.store') }}">
      @csrf
      <div class="seasonal-grid">
        <label>Tema
          <select name="theme">@foreach($catalog as $key => $label)<option value="{{ $key }}" @selected(old('theme') === $key)>{{ $label }}</option>@endforeach</select>
        </label>
        <label>Inizio (Roma)
          <input type="datetime-local" name="starts_at" required value="{{ old('starts_at', '2026-12-01T00:00') }}">
        </label>
        <label>Fine (Roma)
          <input type="datetime-local" name="ends_at" required value="{{ old('ends_at', '2027-01-07T00:00') }}">
        </label>
        <label>Priorità
          <input type="number" name="priority" value="{{ old('priority', 100) }}" min="0" max="10000">
        </label>
      </div>
      <label class="seasonal-check"><input type="checkbox" name="enabled" value="1" @checked(old('enabled'))> Abilita al salvataggio</label>
      <div class="seasonal-actions"><button type="submit" class="btn btn--primary">Salva ricorrenza</button></div>
    </form>
  </section>

  <section aria-labelledby="configured-seasonal-themes">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin:1.75rem 0 .75rem;">
      <h2 id="configured-seasonal-themes" style="margin:0;">Ricorrenze configurate</h2>
      <span style="color:#6b7280;font-size:.9rem;">{{ $themes->count() }} totali</span>
    </div>

    @forelse($themes as $seasonalTheme)
      <article class="seasonal-card">
        <div style="display:flex;gap:.75rem;justify-content:space-between;align-items:flex-start;">
          <div>
            <h3>{{ $catalog[$seasonalTheme->theme] }}</h3>
            <p style="margin:.35rem 0 0;">{{ $seasonalTheme->starts_at->timezone('Europe/Rome')->format('d/m/Y H:i') }} → {{ $seasonalTheme->ends_at->timezone('Europe/Rome')->format('d/m/Y H:i') }}</p>
          </div>
          @if($seasonalTheme->manual_disabled_at)
            <span class="seasonal-status seasonal-status--blocked">Bloccato manualmente</span>
          @elseif($seasonalTheme->enabled)
            <span class="seasonal-status seasonal-status--ready">Abilitato</span>
          @else
            <span class="seasonal-status seasonal-status--off">Disabilitato</span>
          @endif
        </div>

        <details class="seasonal-details" style="margin-top:1rem;">
          <summary>Modifica configurazione</summary>
          <form method="POST" action="{{ route('admin.seasonal-themes.update', $seasonalTheme) }}">
            @csrf @method('PUT')
            <input type="hidden" name="theme" value="{{ $seasonalTheme->theme }}">
            <div class="seasonal-grid">
              <label>Inizio (Roma)
                <input type="datetime-local" name="starts_at" required value="{{ $seasonalTheme->starts_at->timezone('Europe/Rome')->format('Y-m-d\\TH:i') }}">
              </label>
              <label>Fine (Roma)
                <input type="datetime-local" name="ends_at" required value="{{ $seasonalTheme->ends_at->timezone('Europe/Rome')->format('Y-m-d\\TH:i') }}">
              </label>
              <label>Priorità
                <input type="number" name="priority" value="{{ $seasonalTheme->priority }}" min="0" max="10000">
              </label>
              <label class="seasonal-check"><input type="checkbox" name="enabled" value="1" @checked($seasonalTheme->enabled)> Abilita</label>
            </div>
            @if($seasonalTheme->manual_disabled_at)
              <label class="seasonal-check" style="padding-top:0;"><input type="checkbox" name="clear_manual_disable" value="1"> Rimuovi esplicitamente il blocco manuale</label>
            @endif
            <div class="seasonal-actions"><button type="submit" class="btn btn--primary btn--sm">Salva modifiche</button></div>
          </form>
        </details>

        <div class="seasonal-actions">
          <a href="{{ route('admin.seasonal-themes.preview', $seasonalTheme) }}" class="btn btn--secondary btn--sm">Apri anteprima privata</a>
          @if(!$seasonalTheme->manual_disabled_at)
            <form method="POST" action="{{ route('admin.seasonal-themes.disable', $seasonalTheme) }}">
              @csrf
              <button type="submit" class="btn btn--secondary btn--sm">Disabilita manualmente</button>
            </form>
          @endif
        </div>
      </article>
    @empty
      <div class="seasonal-card" style="text-align:center;padding:2.5rem;color:#6b7280;">
        <strong style="display:block;color:#374151;margin-bottom:.4rem;">Nessuna ricorrenza configurata</strong>
        Crea il primo tema quando sei pronto a programmarlo.
      </div>
    @endforelse
  </section>
</div>
@endsection
