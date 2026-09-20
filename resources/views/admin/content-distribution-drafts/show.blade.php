@extends('layouts.admin')
@section('title', 'Bozza distribuzione')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Bozza distribuzione — {{ $draft->article->title }}</h1>
</div>

@if(session('error'))
<div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;
            padding:.75rem 1rem;margin-bottom:1rem;color:#991b1b;font-size:.85rem;">
  {{ session('error') }}
</div>
@endif

<div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:1.5rem;align-items:start;">

  <div>
    {{-- Anteprima locale, server-rendered: nessun token, nessuna chiamata a un provider. --}}
    <div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;margin-bottom:1.5rem;">
      <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.85rem;flex-wrap:wrap;">
        <span class="status">{{ $statusOptions[$draft->status] ?? $draft->status }}</span>
        <span style="font-size:.76rem;color:#6b7280;">Canale: {{ \App\Models\ContentDistributionDraft::channelOptions()[$draft->channel] ?? $draft->channel }}</span>
      </div>

      @php
        // Quando si usa la copertina di fallback dell'articolo, va usato
        // anche il suo alt: l'articolo ha già un cover_alt proprio, non
        // ha senso scartarlo a favore di un alt vuoto (Codex #646, P2).
        $usingArticleCover = ! $draft->cover_image;
        $previewCover = $draft->cover_image ?: $draft->article->cover_image;
        $previewCoverAlt = $usingArticleCover
            ? ($draft->article->cover_alt ?: '')
            : ($draft->cover_alt ?: '');
      @endphp
      @if($previewCover)
      <img src="{{ asset('assets/img/'.$previewCover) }}" alt="{{ $previewCoverAlt }}"
           style="max-width:100%;border-radius:8px;margin-bottom:1rem;">
      @endif

      <p style="white-space:pre-wrap;color:#111827;">{{ $draft->copy_text ?: '(nessun testo ancora scritto)' }}</p>

      @if($draft->utm_link)
      <div style="margin-top:1rem;">
        <label class="form-label" for="utm-link">Link UTM generato</label>
        <input type="text" id="utm-link" readonly value="{{ $draft->utm_link }}" class="form-input" onclick="this.select()">
      </div>
      @endif

      @if($draft->scheduled_at)
      <p style="margin-top:1rem;font-size:.82rem;color:#6b7280;">
        Data di programmazione: {{ $draft->scheduled_at->toDateString() }}
      </p>
      @endif
    </div>

    <div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;">
      <h3 style="margin-top:0;">Modifica contenuto</h3>
      <form method="POST" action="{{ route('admin.content-distribution-drafts.update', $draft) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
          <label class="form-label" for="copy_text">Testo</label>
          <textarea id="copy_text" name="copy_text" class="form-input" rows="5" maxlength="5000">{{ old('copy_text', $draft->copy_text) }}</textarea>
        </div>

        <div class="form-group">
          <label class="form-label" for="cover_image">Copertina (percorso, opzionale)</label>
          <input type="text" id="cover_image" name="cover_image" value="{{ old('cover_image', $draft->cover_image) }}" class="form-input">
        </div>

        <div class="form-group">
          <label class="form-label" for="cover_alt">Testo alternativo copertina</label>
          <input type="text" id="cover_alt" name="cover_alt" value="{{ old('cover_alt', $draft->cover_alt) }}" class="form-input">
        </div>

        <div class="form-group">
          <label class="form-label" for="scheduled_at">Data di programmazione</label>
          <input type="date" id="scheduled_at" name="scheduled_at"
                 value="{{ old('scheduled_at', $draft->scheduled_at?->toDateString()) }}" class="form-input">
        </div>

        <button type="submit" class="btn btn--primary btn--sm">Salva contenuto</button>
      </form>
    </div>
  </div>

  <div>
    <div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;margin-bottom:1.5rem;">
      <h3 style="margin-top:0;">Stato</h3>
      <p style="font-size:.82rem;color:#6b7280;">
        Autore: {{ $draft->createdBy?->name ?? '—' }}<br>
        Revisore: {{ $draft->reviewedBy?->name ?? '—' }}
      </p>

      @if($nextStatus)
      <form method="POST" action="{{ route('admin.content-distribution-drafts.transition', $draft) }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" value="{{ $nextStatus }}">
        <button type="submit" class="btn btn--primary btn--sm">
          Porta a "{{ $statusOptions[$nextStatus] }}"
        </button>
      </form>
      @else
      <p style="font-size:.82rem;color:#065f46;">Ultimo stato della bozza raggiunto.</p>
      @endif

      @if($draft->status === \App\Models\ContentDistributionDraft::STATUS_DRAFT)
      <form method="POST" action="{{ route('admin.content-distribution-drafts.destroy', $draft) }}" style="margin-top:.75rem;">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn--secondary btn--sm">Elimina bozza</button>
      </form>
      @endif
    </div>

    <div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;">
      <h3 style="margin-top:0;">Cronologia</h3>
      <ul style="list-style:none;padding:0;margin:0;font-size:.78rem;color:#6b7280;">
        @foreach($draft->activityLogs as $log)
        <li style="padding:.5rem 0;border-bottom:1px solid #f3f4f6;">
          @if($log->action === 'created')
            Bozza creata da {{ $log->actor?->name ?? '—' }}
          @else
            {{ $statusOptions[$log->from_status] ?? $log->from_status }} → {{ $statusOptions[$log->to_status] ?? $log->to_status }}
            di {{ $log->actor?->name ?? '—' }}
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
