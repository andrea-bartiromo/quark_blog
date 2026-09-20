{{--
    Cantiere 77 (programma "100 cantieri Kairus"): coda con owner/priorità
    sui candidati alla revisione stagionale del Cantiere 76. Un form per
    riga: status/priorità/responsabile/nota, un solo pulsante "Salva" —
    nessuna azione separata "assegna"/"imposta priorità"/"risolvi", per
    restare minimale. Il flash "success" globale (layouts/admin.blade.php)
    copre già la conferma di salvataggio.
--}}
@extends('layouts.admin')
@section('title', 'Manutenzione editoriale')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Manutenzione editoriale</h1>
  <span style="font-size:.78rem;color:#6b7280;">
    {{ $tasks->count() }} {{ $tasks->count() === 1 ? 'candidato' : 'candidati' }} in coda
  </span>
</div>

<p style="font-size:.82rem;color:#6b7280;max-width:640px;margin-bottom:1.25rem;">
  Articoli pubblicati da tempo, segnalati dall'audit stagionale evergreen (Cantiere 76) come
  candidati a una revisione — non un verdetto di obsolescenza: assegna un responsabile e una
  priorità, poi segna "Risolto" o "Ignorato" solo dopo aver effettivamente rivisto l'articolo.
</p>

@if($tasks->isEmpty())
<div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);
            padding:3rem;text-align:center;color:#6b7280;">
  <p style="font-size:1.5rem;margin-bottom:.5rem;">✅</p>
  <p>Nessun candidato in coda al momento.</p>
</div>
@else
@foreach($tasks as $task)
<div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);
            padding:1.25rem 1.5rem;margin-bottom:1rem;">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
    <div style="min-width:0;">
      <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.35rem;flex-wrap:wrap;">
        <span class="status" style="background:#e0f2fe;color:#075985;">{{ $task->tier }} mesi</span>
        <span style="font-size:.72rem;color:#6b7280;">
          Pubblicato il {{ $task->article->published_at?->toDateString() }}
        </span>
      </div>
      <h2 style="font-size:1rem;font-weight:700;color:#111827;margin-bottom:.25rem;">
        <a href="{{ route('admin.articles.edit', $task->article) }}" style="color:inherit;">{{ $task->article->title }}</a>
      </h2>
      <span style="font-size:.76rem;color:#6b7280;">{{ config('laboratorio.categories.'.$task->article->category, $task->article->category) }}</span>
    </div>
  </div>

  <form method="POST" action="{{ route('admin.editorial-maintenance-queue.update', $task) }}"
        style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.85rem;margin-top:1rem;align-items:end;">
    @csrf
    @method('PATCH')

    <div class="form-group" style="margin:0;">
      <label class="form-label" for="priority-{{ $task->id }}">Priorità</label>
      <select class="form-select" id="priority-{{ $task->id }}" name="priority">
        @foreach(\App\Models\ArticleMaintenanceTask::priorityOptions() as $value => $label)
        <option value="{{ $value }}" @selected($task->priority === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" style="margin:0;">
      <label class="form-label" for="assigned-{{ $task->id }}">Responsabile</label>
      <select class="form-select" id="assigned-{{ $task->id }}" name="assigned_to">
        <option value="">Nessuno</option>
        @foreach($assigneeOptions as $user)
        <option value="{{ $user->id }}" @selected($task->assigned_to === $user->id)>{{ $user->name }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" style="margin:0;">
      <label class="form-label" for="status-{{ $task->id }}">Stato</label>
      <select class="form-select" id="status-{{ $task->id }}" name="status">
        @foreach(\App\Models\ArticleMaintenanceTask::statusOptions() as $value => $label)
        <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" style="margin:0;grid-column:1 / -1;">
      <label class="form-label" for="note-{{ $task->id }}">Nota (opzionale)</label>
      <input class="form-input" type="text" id="note-{{ $task->id }}" name="note" maxlength="1000" value="{{ $task->note }}">
    </div>

    <div>
      <button class="btn btn--primary btn--sm" type="submit">Salva</button>
    </div>
  </form>
</div>
@endforeach
@endif

@endsection
