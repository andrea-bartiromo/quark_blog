{{--
    Cantiere 88 (programma "100 cantieri Kairus"): inbox interna per
    problemi editoriali/tecnici non coperti da nessun altro flusso — un
    form per riga (stesso pattern di editorial-maintenance-queue.blade.php),
    un solo pulsante "Salva" per stato/priorità/responsabile.
--}}
@extends('layouts.admin')
@section('title', 'Inbox interna')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Inbox interna</h1>
  <a href="{{ route('admin.internal-issue-reports.create') }}" class="btn btn--primary btn--sm">Nuova segnalazione</a>
</div>

<p style="font-size:.82rem;color:#6b7280;max-width:640px;margin-bottom:1.25rem;">
  Problemi editoriali (es. un fatto da verificare, un link rotto) o tecnici (es. un bug del
  pannello) non collegati a nessun flusso automatico esistente.
</p>

<div style="margin-bottom:1rem;display:flex;gap:.5rem;flex-wrap:wrap;">
  <a href="{{ route('admin.internal-issue-reports.index') }}"
     class="btn btn--sm {{ $statusFilter ? 'btn--secondary' : 'btn--primary' }}">Tutte</a>
  @foreach($statusOptions as $value => $label)
  <a href="{{ route('admin.internal-issue-reports.index', ['status' => $value]) }}"
     class="btn btn--sm {{ $statusFilter === $value ? 'btn--primary' : 'btn--secondary' }}">{{ $label }}</a>
  @endforeach
</div>

@if($reports->isEmpty())
<div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);
            padding:3rem;text-align:center;color:#6b7280;">
  <p style="font-size:1.5rem;margin-bottom:.5rem;">📥</p>
  <p>Nessuna segnalazione {{ $statusFilter ? 'in questo stato' : 'ancora aperta' }}.</p>
</div>
@else
@foreach($reports as $report)
<div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);
            padding:1.25rem 1.5rem;margin-bottom:1rem;">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
    <div style="min-width:0;">
      <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.35rem;flex-wrap:wrap;">
        <span class="status">{{ $typeOptions[$report->type] ?? $report->type }}</span>
        <span class="status">{{ $statusOptions[$report->status] ?? $report->status }}</span>
        <span style="font-size:.72rem;color:#6b7280;">
          Segnalata da {{ $report->reporter?->name ?? '—' }} il {{ $report->created_at->toDateString() }}
        </span>
      </div>
      <h2 style="font-size:1rem;font-weight:700;color:#111827;margin-bottom:.25rem;">{{ $report->title }}</h2>
      @if($report->description)
      <p style="font-size:.82rem;color:#374151;white-space:pre-wrap;margin:0 0 .35rem;">{{ $report->description }}</p>
      @endif
      @if($report->article)
      <a href="{{ route('admin.articles.edit', $report->article) }}" style="font-size:.78rem;color:#0d9488;">{{ $report->article->title }} →</a>
      @endif
    </div>
  </div>

  <form method="POST" action="{{ route('admin.internal-issue-reports.update', $report) }}"
        style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.85rem;margin-top:1rem;align-items:end;">
    @csrf
    @method('PATCH')

    <div class="form-group" style="margin:0;">
      <label class="form-label" for="status-{{ $report->id }}">Stato</label>
      <select class="form-select" id="status-{{ $report->id }}" name="status">
        @foreach($statusOptions as $value => $label)
        <option value="{{ $value }}" @selected($report->status === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" style="margin:0;">
      <label class="form-label" for="priority-{{ $report->id }}">Priorità</label>
      <select class="form-select" id="priority-{{ $report->id }}" name="priority">
        @foreach($priorityOptions as $value => $label)
        <option value="{{ $value }}" @selected($report->priority === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>

    <div class="form-group" style="margin:0;">
      <label class="form-label" for="assigned-{{ $report->id }}">Responsabile</label>
      <select class="form-select" id="assigned-{{ $report->id }}" name="assigned_to">
        <option value="">Nessuno</option>
        @foreach($assigneeOptions as $user)
        <option value="{{ $user->id }}" @selected($report->assigned_to === $user->id)>{{ $user->name }}</option>
        @endforeach
      </select>
    </div>

    <div>
      <button class="btn btn--primary btn--sm" type="submit">Salva</button>
    </div>
  </form>
</div>
@endforeach
@endif

@endsection
