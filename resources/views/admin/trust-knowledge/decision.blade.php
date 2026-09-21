@extends('layouts.admin')
@section('title', 'Decisione GO/NO-GO pilot Trust')
@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Decisione GO/NO-GO pilot Trust</h1>
  <a class="action-btn" href="{{ route('admin.trust-knowledge.gate-readiness') }}">Stato del gate</a>
</div>

<p style="color:var(--admin-muted);font-size:.85rem;max-width:82ch;margin-bottom:1rem">
  Cantiere 44 (passo 6 del protocollo editoriale Trust,
  docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md). L'UNICO punto in cui si
  assegna un owner editoriale, si approva/revoca un contenuto "Cosa
  sappiamo davvero", o si registra la decisione GO/NO-GO — sempre con
  audit trail, mai silenziosamente. Nessuna route pubblica: registrare
  GO qui non pubblica nulla, prepara solo la decisione per un'eventuale
  route pubblica futura, ancora da costruire.
</p>

<div class="admin-alert admin-alert--{{ $allConditionsMet ? 'success' : 'danger' }}" role="status">
  @if($allConditionsMet)
    Tutte e tre le condizioni risultano soddisfatte: la decisione GO è ora consentita qui sotto.
  @else
    Il pilot Trust pubblico resta in stato NO-GO: almeno una condizione non è ancora soddisfatta — la decisione GO non è consentita finché non lo sono tutte.
  @endif
</div>

<div class="admin-card" style="overflow-x:auto;margin-bottom:1.5rem">
  <table class="admin-table" style="width:100%">
    <thead>
      <tr>
        <th style="text-align:left">Condizione</th>
        <th style="text-align:left">Stato</th>
        <th style="text-align:left">Dettaglio</th>
      </tr>
    </thead>
    <tbody>
      @foreach($conditions as $condition)
        <tr>
          <td>{{ $condition['label'] }}</td>
          <td>
            @if($condition['state'] === \App\Services\Trust\TrustPilotGateReadinessService::STATE_MET)
              <span class="status status--published">Soddisfatta</span>
            @else
              <span class="status status--draft">Non soddisfatta</span>
            @endif
          </td>
          <td style="max-width:480px;color:var(--admin-muted);font-size:.85rem">{{ $condition['detail'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start">

  <div class="admin-card">
    <h3 style="margin-top:0">Owner editoriale</h3>
    <p style="font-size:.85rem;color:var(--admin-muted)">
      Attuale: {{ $currentOwner?->name ?? 'Nessuno assegnato' }}
    </p>

    <form method="POST" action="{{ route('admin.trust-knowledge.decision.owner') }}">
      @csrf
      <div class="form-group">
        <label class="form-label" for="owner_id">Assegna owner</label>
        <select class="form-select" id="owner_id" name="owner_id" required>
          <option value="">Seleziona...</option>
          @foreach($editors as $editor)
            <option value="{{ $editor->id }}" @selected($currentOwner?->id === $editor->id)>{{ $editor->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="owner-reason">Motivo (opzionale)</label>
        <input type="text" id="owner-reason" name="reason" class="form-input" maxlength="500">
      </div>
      <button type="submit" class="btn btn--primary btn--sm">Assegna</button>
    </form>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Contenuto approvato</h3>
    @if($statements->isEmpty())
      <p style="font-size:.85rem;color:var(--admin-muted)">Nessuna voce "Cosa sappiamo davvero" esiste ancora.</p>
    @else
      <ul style="list-style:none;padding:0;margin:0;font-size:.82rem">
        @foreach($statements as $statement)
          @php($isApproved = $approvedStatementIds->contains($statement->id))
          <li style="padding:.5rem 0;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;justify-content:space-between;gap:.5rem">
            <span>
              {{ $statement->domanda }}
              @if($isApproved)
                <span class="status status--published">Approvata</span>
              @else
                <span class="status status--draft">Non approvata</span>
              @endif
            </span>
            @if($isApproved)
              <form method="POST" action="{{ route('admin.trust-knowledge.decision.unapprove', $statement) }}">
                @csrf
                <button type="submit" class="btn btn--secondary btn--sm">Revoca</button>
              </form>
            @else
              <form method="POST" action="{{ route('admin.trust-knowledge.decision.approve', $statement) }}">
                @csrf
                <button type="submit" class="btn btn--primary btn--sm">Approva</button>
              </form>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </div>

</div>

<div class="admin-card" style="margin-top:1.5rem">
  <h3 style="margin-top:0">Decisione GO/NO-GO</h3>
  <p style="font-size:.85rem;color:var(--admin-muted)">
    @if($latestDecision)
      Ultima decisione registrata:
      <strong>{{ $latestDecision['action'] === \App\Models\TrustPilotLaunchDecision::ACTION_GO ? 'GO' : 'NO-GO' }}</strong>
      di {{ $latestDecision['actor']?->name ?? '—' }} il {{ $latestDecision['at']->toDateTimeString() }}
      @if($latestDecision['reason'])
        — "{{ $latestDecision['reason'] }}"
      @endif
    @else
      Nessuna decisione GO/NO-GO ancora registrata.
    @endif
  </p>

  <div style="display:flex;gap:1rem;flex-wrap:wrap">
    <form method="POST" action="{{ route('admin.trust-knowledge.decision.go') }}" style="flex:1;min-width:260px">
      @csrf
      <div class="form-group">
        <label class="form-label" for="go-reason">Motivo GO (obbligatorio)</label>
        <input type="text" id="go-reason" name="reason" class="form-input" maxlength="500" required>
      </div>
      <button type="submit" class="btn btn--primary btn--sm" @disabled(! $allConditionsMet)>Registra GO</button>
    </form>

    <form method="POST" action="{{ route('admin.trust-knowledge.decision.no-go') }}" style="flex:1;min-width:260px">
      @csrf
      <div class="form-group">
        <label class="form-label" for="no-go-reason">Motivo NO-GO (obbligatorio)</label>
        <input type="text" id="no-go-reason" name="reason" class="form-input" maxlength="500" required>
      </div>
      <button type="submit" class="btn btn--secondary btn--sm">Registra NO-GO</button>
    </form>
  </div>
</div>

<div class="admin-card" style="margin-top:1.5rem">
  <h3 style="margin-top:0">Cronologia</h3>
  @if($history->isEmpty())
    <p style="font-size:.85rem;color:var(--admin-muted)">Nessun evento ancora registrato.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;font-size:.78rem;color:var(--admin-muted)">
      @foreach($history as $event)
        <li style="padding:.5rem 0;border-bottom:1px solid #f3f4f6">
          @switch($event->action)
            @case(\App\Models\TrustPilotLaunchDecision::ACTION_OWNER_ASSIGNED)
              Owner assegnato: {{ $event->owner?->name ?? '—' }}
              @break
            @case(\App\Models\TrustPilotLaunchDecision::ACTION_CONTENT_APPROVED)
              Contenuto approvato: {{ $event->trustKnowledgeStatement?->domanda ?? '—' }}
              @break
            @case(\App\Models\TrustPilotLaunchDecision::ACTION_CONTENT_UNAPPROVED)
              Approvazione revocata: {{ $event->trustKnowledgeStatement?->domanda ?? '—' }}
              @break
            @case(\App\Models\TrustPilotLaunchDecision::ACTION_GO)
              Decisione: GO
              @break
            @case(\App\Models\TrustPilotLaunchDecision::ACTION_NO_GO)
              Decisione: NO-GO
              @break
          @endswitch
          di {{ $event->actor?->name ?? '—' }}
          @if($event->reason)
            — "{{ $event->reason }}"
          @endif
          <br>
          <span>{{ $event->created_at->toDateTimeString() }}</span>
        </li>
      @endforeach
    </ul>
  @endif
</div>

@endsection
