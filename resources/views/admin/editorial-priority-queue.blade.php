{{--
    Cantiere 90 (programma "100 cantieri Kairus"): coda priorità unificata
    tra manutenzione editoriale (Cantiere 77) e inbox interna (Cantiere
    88) — un unico elenco ordinabile dall'editor con pulsanti su/giù,
    stesso pattern minimale (un form per azione, nessun JS/drag-drop) già
    usato altrove nel pannello.
--}}
@extends('layouts.admin')
@section('title', 'Coda priorità')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Coda priorità</h1>
</div>

<p style="font-size:.82rem;color:#6b7280;max-width:640px;margin-bottom:1.25rem;">
  Elenco unificato dei problemi ancora aperti nella coda di manutenzione editoriale
  e nell'inbox interna, in un unico ordine di lavoro. Finché non sposti una riga,
  l'ordine è per priorità (alta prima) e poi anzianità. Sposta le righe con
  ▲/▼ per stabilire l'ordine che preferisci: da quel momento la posizione resta
  fissa finché non la cambi di nuovo.
</p>

@if($items->isEmpty())
<div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);
            padding:3rem;text-align:center;color:#6b7280;">
  <p style="font-size:1.5rem;margin-bottom:.5rem;">🔢</p>
  <p>Nessun elemento aperto in nessuna delle due code.</p>
</div>
@else
<div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);overflow:hidden;">
  @foreach($items as $index => $item)
  <div style="display:flex;align-items:center;gap:1rem;padding:.85rem 1.25rem;
              {{ $loop->last ? '' : 'border-bottom:1px solid #f1f5f9;' }}">
    <div style="display:flex;flex-direction:column;gap:.15rem;">
      <form method="POST" action="{{ route('admin.editorial-priority-queue.move-up', ['type' => $item['type'], 'id' => $item['id']]) }}">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn--secondary btn--sm" style="padding:.1rem .5rem;"
                {{ $loop->first ? 'disabled' : '' }} aria-label="Sposta su">▲</button>
      </form>
      <form method="POST" action="{{ route('admin.editorial-priority-queue.move-down', ['type' => $item['type'], 'id' => $item['id']]) }}">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn--secondary btn--sm" style="padding:.1rem .5rem;"
                {{ $loop->last ? 'disabled' : '' }} aria-label="Sposta giù">▼</button>
      </form>
    </div>
    <span style="font-size:.72rem;color:#9ca3af;width:1.5rem;text-align:right;">{{ $index + 1 }}</span>
    <div style="flex:1;min-width:0;">
      <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
        <span class="status">{{ $item['type'] === 'maintenance' ? 'Manutenzione' : 'Inbox' }}</span>
        <span class="status" style="{{ $item['priority'] === 'high' ? 'background:#fee2e2;color:#991b1b;' : '' }}">
          {{ ['low' => 'Bassa', 'medium' => 'Media', 'high' => 'Alta'][$item['priority']] ?? $item['priority'] }}
        </span>
        <strong>{{ $item['title'] }}</strong>
      </div>
    </div>
    <a href="{{ $item['tool_url'] }}" style="font-size:.78rem;color:#0d9488;white-space:nowrap;">Apri →</a>
  </div>
  @endforeach
</div>
@endif

@endsection
