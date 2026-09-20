@extends('layouts.admin')
@section('title', 'Nuova segnalazione')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Nuova segnalazione</h1>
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

    <form method="POST" action="{{ route('admin.internal-issue-reports.store') }}">
      @csrf

      <div class="form-group">
        <label class="form-label" for="type">Tipo *</label>
        <select id="type" name="type" class="form-select" required>
          @foreach($typeOptions as $value => $label)
            <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="title">Titolo *</label>
        <input type="text" id="title" name="title" value="{{ old('title') }}" required class="form-input" maxlength="255">
      </div>

      <div class="form-group">
        <label class="form-label" for="description">Descrizione</label>
        <textarea id="description" name="description" class="form-input" rows="5" maxlength="5000">{{ old('description') }}</textarea>
      </div>

      <div class="form-group">
        <label class="form-label" for="article_slug">Articolo collegato (slug, opzionale)</label>
        <input type="text" id="article_slug" name="article_slug" value="{{ old('article_slug') }}" class="form-input"
               placeholder="es. onde-gravitazionali-osservate-di-nuovo">
        <small style="font-size:.72rem;color:var(--admin-muted);">Lascia vuoto se la segnalazione non riguarda un articolo specifico.</small>
      </div>

      <div class="form-group">
        <label class="form-label" for="priority">Priorità</label>
        <select id="priority" name="priority" class="form-select">
          @foreach($priorityOptions as $value => $label)
            <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </div>

      <button type="submit" class="btn btn--primary">Invia segnalazione</button>
    </form>
  </div>
</div>

@endsection
