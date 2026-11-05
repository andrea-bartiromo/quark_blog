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
        <form method="POST" action="{{ route('admin.seasonal-themes.update', $seasonalTheme) }}">
          @csrf @method('PUT')
          <h3>{{ $catalog[$seasonalTheme->theme] }}</h3>
          <label>Inizio <input type="datetime-local" name="starts_at" required value="{{ $seasonalTheme->starts_at->timezone('Europe/Rome')->format('Y-m-d\\TH:i') }}"></label>
          <label>Fine <input type="datetime-local" name="ends_at" required value="{{ $seasonalTheme->ends_at->timezone('Europe/Rome')->format('Y-m-d\\TH:i') }}"></label>
          <label>Priorità <input type="number" name="priority" value="{{ $seasonalTheme->priority }}" min="0" max="10000"></label>
          <input type="hidden" name="theme" value="{{ $seasonalTheme->theme }}">
          <label><input type="checkbox" name="enabled" value="1" @checked($seasonalTheme->enabled)> Abilita</label>
          <p>@if($seasonalTheme->manual_disabled_at)Bloccato manualmente; resta bloccato finché non selezioni la rimozione.@else Nessun blocco manuale.@endif</p>
          <label><input type="checkbox" name="clear_manual_disable" value="1"> Rimuovi blocco manuale</label>
          <button type="submit">Salva modifiche</button>
        </form>
        <a href="{{ route('admin.seasonal-themes.preview', $seasonalTheme) }}">Anteprima autenticata</a>
        <form method="POST" action="{{ route('admin.seasonal-themes.disable', $seasonalTheme) }}">@csrf<button type="submit">Disabilita manualmente</button></form>
      </article>
    @empty
      <p>Nessuna ricorrenza configurata.</p>
    @endforelse
</div>
@endsection
