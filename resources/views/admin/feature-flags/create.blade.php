@extends('layouts.admin')
@section('title', 'Nuovo feature flag')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Nuovo feature flag</h1>
</div>

<div style="max-width:640px;">
  <div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;">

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

    <form method="POST" action="{{ route('admin.feature-flags.store') }}">
      @csrf

      <div class="form-group">
        <label class="form-label" for="key">Chiave *</label>
        <input type="text" id="key" name="key" value="{{ old('key') }}" required class="form-input"
               placeholder="es. nuovo-editor-blocchi" pattern="[a-z][a-z0-9\-]*">
        <small style="font-size:.72rem;color:var(--admin-muted);">
          Minuscolo, cifre e trattini, sempre iniziale con una lettera — è l'identificatore che il
          codice referenzia (es. <code>FeatureFlag::enabled('nuovo-editor-blocchi')</code>) e non è
          più modificabile dopo la creazione.
        </small>
        @error('key')<div style="font-size:.72rem;color:#991b1b;margin-top:.25rem;">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label class="form-label" for="label">Etichetta *</label>
        <input type="text" id="label" name="label" value="{{ old('label') }}" required class="form-input"
               placeholder="es. Nuovo editor a blocchi">
        @error('label')<div style="font-size:.72rem;color:#991b1b;margin-top:.25rem;">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label class="form-label" for="description">Descrizione (opzionale)</label>
        <textarea id="description" name="description" class="form-input" rows="4" maxlength="1000">{{ old('description') }}</textarea>
        @error('description')<div style="font-size:.72rem;color:#991b1b;margin-top:.25rem;">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label class="form-label" style="display:flex;align-items:center;gap:.5rem;">
          <input type="checkbox" name="enabled" value="1" @checked(old('enabled'))>
          Attivo da subito
        </label>
      </div>

      <button type="submit" class="btn btn--primary">Crea flag</button>
    </form>
  </div>
</div>

@endsection
