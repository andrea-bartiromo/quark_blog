@extends('layouts.admin')
@section('title', 'Avvisi editoriali')
@section('content')
<h1>Avvisi editoriali</h1>
<p>{{ $alerts->total() }} rilievi aperti.</p>
@if($alerts->isNotEmpty())
  <p><a class="btn btn--primary" href="{{ route('admin.editorial-alerts.preview', ['page' => $alerts->currentPage()]) }}">Rivedi e correggi in blocco</a></p>
@endif

@foreach($alerts as $alert)
  <article class="admin-card editorial-alert-card" id="avviso-{{ $alert->id }}">
    <h2>{{ $alert->finding['title'] }}</h2>
    <p>{{ $alert->finding['reason'] }}</p>
    @include('admin.editorial-alerts.proof', ['proof' => $alert->finding['proof']])
    <p>{{ $alert->finding['action'] }}</p>
    <div class="admin-dialog__actions">
      @if($alert->finding['changes'] !== [])
        <a class="btn btn--primary btn--sm" href="{{ route('admin.editorial-alerts.preview', ['alert' => $alert->id]) }}">Correggi automaticamente</a>
      @endif
      <form method="POST" action="{{ route('admin.editorial-alerts.manual', $alert) }}">
        @csrf
        <button class="btn btn--secondary btn--sm">Correggi manualmente</button>
      </form>
    </div>
  </article>
@endforeach
{{ $alerts->withQueryString()->links() }}

<h2>Registro delle azioni</h2>
@forelse($history as $event)
  <details class="admin-card editorial-alert-card">
    <summary>{{ $event->created_at?->copy()->timezone(\App\Models\Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i') }}
      · {{ $event->user?->name ?? 'Account rimosso' }} · {{ $event->details['outcome'] }}
      @if($event->subject_title) · {{ $event->subject_title }} @endif
    </summary>
    @if(isset($event->details['count']))
      <p>Rilievi interessati: {{ $event->details['count'] }}.</p>
    @endif
    @if(! empty($event->details['proof']))
      @include('admin.editorial-alerts.proof', ['proof' => $event->details['proof']])
    @endif
    @foreach($event->details['preview_changes'] ?? $event->details['changes'] ?? [] as $change)
      <p>{{ $change['field'] }} · {{ filled($change['before']) ? $change['before'] : 'Vuoto' }} → {{ filled($change['after']) ? $change['after'] : 'Vuoto' }}</p>
    @endforeach
  </details>
@empty
  <p>Nessuna azione registrata.</p>
@endforelse
{{ $history->links() }}
<p><a href="{{ route('admin.public-health.link-repair.history') }}">Registro modifiche ai collegamenti e ai redirect da 404</a></p>
@endsection
