@extends('layouts.admin')
@section('title', 'Anteprima delle correzioni')
@section('content')
<h1>Anteprima delle correzioni editoriali</h1>
<p><a href="{{ route('admin.editorial-alerts.index') }}">Torna agli avvisi editoriali</a></p>
@error('selected')
  <p role="alert">{{ $message }}</p>
@enderror
@php($automatic = count(array_filter($entries, fn ($entry) => $entry['changes'] !== [])))
@if($automatic > 0)
  <form method="POST" action="{{ route('admin.editorial-alerts.apply') }}" id="apply-alert-repairs">
    @csrf
    <input type="hidden" name="batch" value="{{ $batch }}">
  </form>
@endif

@forelse($entries as $entry)
  <article class="admin-card editorial-alert-card">
    <h2>{{ $entry['title'] }}</h2>
    <p>{{ $entry['action'] }}</p>
    @include('admin.editorial-alerts.proof', ['proof' => $entry['proof']])
    @if($entry['changes'] !== [])
      <div class="editorial-alert-table">
        <table class="admin-table">
          <thead><tr><th>Campo o collegamento</th><th>Valore attuale</th><th>Valore proposto</th><th>Provenienza</th></tr></thead>
          <tbody>
            @foreach($entry['changes'] as $change)
              <tr><th scope="row">{{ $change['field'] }}</th><td>{{ filled($change['before']) ? $change['before'] : 'Vuoto' }}</td>
                <td>{{ $change['after'] }}</td><td>{{ $change['origin'] }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p><label><input type="checkbox" name="selected[]" value="{{ $entry['id'] }}" form="apply-alert-repairs" checked>
        Applica la correzione per «{{ $entry['title'] }}»
      </label></p>
    @endif
    @if($entry['revision'])
      <form method="POST" action="{{ route('admin.editorial-alerts.manual', $entry['id']) }}">
        @csrf
        <button class="btn btn--secondary btn--sm">Correggi manualmente</button>
      </form>
    @endif
  </article>
@empty
  <p>Nessun rilievo da rivedere.</p>
@endforelse
@if($automatic > 0)
  <p><button class="btn btn--primary" type="submit" form="apply-alert-repairs">Conferma le correzioni selezionate</button></p>
@endif
{{ $candidates->links() }}
@endsection
