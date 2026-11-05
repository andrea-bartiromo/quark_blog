@extends('layouts.admin')

@section('title', 'Temi stagionali')

@section('content')
<div class="container">
    <h1>Temi stagionali</h1>
    <p>La configurazione è valutata a ogni richiesta. Nessun tema è attivo finché non viene abilitato esplicitamente.</p>

    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <form method="POST" action="{{ route('admin.seasonal-themes.store') }}">
        @csrf
        <h2>Nuova ricorrenza</h2>
        <label>Tema <select name="theme">@foreach($catalog as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
        <label>Inizio <input type="datetime-local" name="starts_at" required value="2026-12-01T00:00"></label>
        <label>Fine <input type="datetime-local" name="ends_at" required value="2027-01-07T00:00"></label>
        <label>Priorità <input type="number" name="priority" value="100" min="0" max="10000"></label>
        <label><input type="checkbox" name="enabled" value="1"> Abilita</label>
        <button type="submit">Salva</button>
    </form>

    <h2>Ricorrenze configurate</h2>
    @forelse($themes as $seasonalTheme)
      <article>
        <h3>{{ $catalog[$seasonalTheme->theme] }}</h3>
        <p>{{ $seasonalTheme->starts_at->timezone('Europe/Rome')->format('d/m/Y H:i') }} — {{ $seasonalTheme->ends_at->timezone('Europe/Rome')->format('d/m/Y H:i') }} · priorità {{ $seasonalTheme->priority }}</p>
        <p>{{ $seasonalTheme->enabled ? 'Abilitato' : 'Disabilitato' }}@if($seasonalTheme->manual_disabled_at) · bloccato manualmente@endif</p>
        <a href="{{ route('admin.seasonal-themes.preview', $seasonalTheme) }}">Anteprima autenticata</a>
        <form method="POST" action="{{ route('admin.seasonal-themes.disable', $seasonalTheme) }}">@csrf<button type="submit">Disabilita manualmente</button></form>
        <form method="POST" action="{{ route('admin.seasonal-themes.update', $seasonalTheme) }}">
          @csrf @method('PUT')
          <input type="hidden" name="theme" value="{{ $seasonalTheme->theme }}">
          <input type="hidden" name="starts_at" value="{{ $seasonalTheme->starts_at->format('Y-m-d H:i:s') }}">
          <input type="hidden" name="ends_at" value="{{ $seasonalTheme->ends_at->format('Y-m-d H:i:s') }}">
          <input type="hidden" name="priority" value="{{ $seasonalTheme->priority }}">
          <input type="hidden" name="enabled" value="{{ $seasonalTheme->enabled ? '1' : '0' }}">
          <label><input type="checkbox" name="clear_manual_disable" value="1"> Rimuovi blocco manuale</label>
          <button type="submit">Salva riattivazione</button>
        </form>
      </article>
    @empty
      <p>Nessuna ricorrenza configurata.</p>
    @endforelse
</div>
@endsection
