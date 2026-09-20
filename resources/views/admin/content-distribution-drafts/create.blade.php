@extends('layouts.admin')
@section('title', 'Nuova bozza distribuzione')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Nuova bozza distribuzione</h1>
</div>

<div style="max-width:640px;">
  <div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.content-distribution-drafts.create') }}">
      <div class="form-group">
        <label class="form-label" for="slug">Slug articolo *</label>
        <input type="text" id="slug" name="slug" value="{{ $slug }}" required class="form-input"
               placeholder="es. onde-gravitazionali-osservate-di-nuovo">
        <small style="font-size:.72rem;color:var(--admin-muted);">Solo articoli già pubblicati possono avere una bozza di distribuzione.</small>
      </div>
      <button type="submit" class="btn btn--secondary">Cerca</button>
    </form>
  </div>

  @if($error)
  <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;
              padding:.75rem 1rem;margin-bottom:1rem;color:#991b1b;font-size:.85rem;">
    {{ $error }}
  </div>
  @endif

  @if($article)
  <div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;">
    <h3 style="margin-top:0;">{{ $article->title }}</h3>

    {{-- Riepilogo errori di validazione server-side (Codex #646, P2): un
         vincolo come il formato del nome campagna di UtmLinkGenerator non
         è verificabile lato client, la pagina altrimenti si ricaricava
         con i vecchi valori senza alcuna spiegazione. --}}
    @if($errors->any())
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;
                padding:.75rem 1rem;margin-bottom:1rem;color:#991b1b;font-size:.85rem;">
      <ul style="margin:0;padding-left:1.1rem;">
        @foreach($errors->all() as $message)
        <li>{{ $message }}</li>
        @endforeach
      </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('admin.content-distribution-drafts.store') }}">
      @csrf
      <input type="hidden" name="article_id" value="{{ $article->id }}">

      <div class="form-group">
        <label class="form-label" for="channel">Canale *</label>
        <select id="channel" name="channel" class="form-select" required>
          @foreach($channelOptions as $value => $label)
            <option value="{{ $value }}" @selected(old('channel') === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <small style="font-size:.72rem;color:var(--admin-muted);">Per i canali social viene generato automaticamente un link con UTM (stesso generatore di "Distribuzione social"); il canale Newsletter non porta mai parametri UTM.</small>
        @error('channel')<div style="font-size:.72rem;color:#991b1b;margin-top:.25rem;">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label class="form-label" for="campaign">Nome campagna UTM (opzionale, solo social)</label>
        <input type="text" id="campaign" name="campaign" value="{{ old('campaign') }}" class="form-input"
               placeholder="es. lancio-fisica-2026">
        <small style="font-size:.72rem;color:var(--admin-muted);">Solo lettere minuscole, cifre e trattini singoli. Se vuoto, viene generato automaticamente.</small>
      </div>

      <div class="form-group">
        <label class="form-label" for="copy_text">Testo bozza</label>
        <textarea id="copy_text" name="copy_text" class="form-input" rows="5" maxlength="5000">{{ old('copy_text') }}</textarea>
        @error('copy_text')<div style="font-size:.72rem;color:#991b1b;margin-top:.25rem;">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label class="form-label" for="cover_image">Copertina (percorso, opzionale)</label>
        <input type="text" id="cover_image" name="cover_image" value="{{ old('cover_image') }}" class="form-input">
        <small style="font-size:.72rem;color:var(--admin-muted);">Se vuota, in anteprima viene usata la copertina dell'articolo.</small>
      </div>

      <div class="form-group">
        <label class="form-label" for="cover_alt">Testo alternativo copertina (opzionale)</label>
        <input type="text" id="cover_alt" name="cover_alt" value="{{ old('cover_alt') }}" class="form-input">
      </div>

      <div class="form-group">
        <label class="form-label" for="scheduled_at">Data di programmazione (opzionale)</label>
        <input type="date" id="scheduled_at" name="scheduled_at" value="{{ old('scheduled_at') }}" class="form-input">
        <small style="font-size:.72rem;color:var(--admin-muted);">Un target di pianificazione editoriale, non un invio automatico: nessun meccanismo di invio esiste ancora.</small>
        @error('scheduled_at')<div style="font-size:.72rem;color:#991b1b;margin-top:.25rem;">{{ $message }}</div>@enderror
      </div>

      <button type="submit" class="btn btn--primary">Crea bozza</button>
    </form>
  </div>
  @endif
</div>

@endsection
