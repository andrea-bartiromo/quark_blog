@extends('layouts.admin')

@section('title', 'Suggerimenti automatici')

@section('content')

{{-- Avviso criteri editoriali --}}
<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:var(--radius);
            padding:.85rem 1.1rem;margin-bottom:1rem;font-family:var(--font-ui);font-size:.82rem;">
  <strong style="color:#92400e;">⚠ Criteri editoriali obbligatori prima di pubblicare una bozza AI:</strong>
  <ol style="margin:.35rem 0 0 1.2rem;padding:0;color:#78350f;line-height:1.7;">
    <li>Apri la fonte originale e verifica i dati chiave sulla fonte primaria</li>
    <li>Controlla che nessun nome, istituto o cifra sia stato inventato dall'AI</li>
    <li>Aggiungi le fonti primarie verificate nel campo apposito</li>
    <li>Dopo la pubblicazione, vai su <a href="{{ route('admin.verification') }}" style="color:var(--color-accent);">Verifica editoriale</a> e segna l'articolo come verificato</li>
  </ol>
</div>

<div class="admin-topbar">
  <h1 class="admin-page-title">Suggerimenti automatici</h1>
  <div style="display:flex;gap:.5rem;align-items:center;">
    <span style="font-family:var(--font-ui);font-size:.82rem;color:var(--color-ink-muted);">
      {{ $counts['pending'] }} in attesa
    </span>
    <form method="POST" action="{{ route('admin.suggestions.fetch') }}" style="display:inline;">
  @csrf
  <button type="submit" class="btn btn--primary" style="font-size:.78rem;">
    🔄 Aggiorna ora
  </button>
</form>
  </div>
</div>

@php
  $stateLabels = ['pending' => 'In attesa', 'approved' => 'Approvato', 'published' => 'Bozza creata', 'rejected' => 'Scartato'];
@endphp
<p>Approvare conserva uno spunto per la redazione. Non crea un articolo e non assegna una data di pubblicazione.</p>
<nav aria-label="Filtra suggerimenti per stato" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.75rem;margin:1rem 0;">
  @foreach(['all' => 'Tutti', 'pending' => 'In attesa', 'approved' => 'Approvati', 'published' => 'Bozze create', 'rejected' => 'Scartati'] as $key => $label)
    <a class="btn btn--outline" href="{{ route('admin.suggestions', ['status' => $key]) }}"
       @if($status === $key) aria-current="page" style="font-weight:700;border:2px solid currentColor;" @endif>
      {{ $label }} ({{ $key === 'all' ? array_sum($counts) : $counts[$key] }})
    </a>
  @endforeach
</nav>
<p>Risultati nel filtro: {{ $suggestions->total() }}. Gli scartati restano consultabili fino alla loro eliminazione definitiva.</p>

@if($status === 'rejected' && $suggestions->count() > 0)
<form id="delete-rejected-form" method="POST" action="{{ route('admin.suggestions.permanently-delete-selected') }}"
      style="padding:1rem;margin:1rem 0;border:1px solid var(--color-border);border-radius:var(--radius);">
  @csrf @method('DELETE')
  <p>Seleziona gli scartati da eliminare dalle schede di questa pagina. L'eliminazione e definitiva e non elimina articoli.</p>
  <label style="display:block;margin:.75rem 0;">
    <input type="checkbox" name="confirm_deletion" value="1" required>
    Confermo di voler eliminare definitivamente i suggerimenti selezionati.
  </label>
  <button type="submit" class="btn btn--outline">Elimina gli scartati selezionati</button>
</form>
@endif

@if($suggestions->total() === 0)
<div style="padding:2rem;text-align:center;">
  <h2>Nessun suggerimento in questo filtro</h2>
  <p>Puoi scegliere un altro stato dai filtri qui sopra.</p>
</div>
@else

{{-- Lista suggerimenti --}}
<div style="display:flex;flex-direction:column;gap:1rem;">
  @foreach($suggestions as $suggestion)
  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden;">

    {{-- Header card --}}
    <div style="display:flex;align-items:center;justify-content:space-between;
                padding:.75rem 1.25rem;background:var(--color-paper-warm);
                border-bottom:1px solid var(--color-border);">
      <div style="display:flex;align-items:center;gap:.75rem;">
        <span class="badge badge--{{ $suggestion->category }}">
          {{ config('laboratorio.categories.'.$suggestion->category) }}
        </span>
        <span style="font-family:var(--font-ui);font-size:.72rem;color:var(--color-ink-muted);">
          📡 {{ $suggestion->source_name }} ·
          {{ $suggestion->fetched_at?->diffForHumans() ?? 'Data non disponibile' }}
        </span>
      </div>
      <span class="status" style="font-weight:700;">
        #{{ $suggestion->id }} · {{ $stateLabels[$suggestion->status] ?? $suggestion->status }}
      </span>
    </div>

    <div style="padding:1.25rem;">

      {{-- Fonte originale --}}
      <div style="margin-bottom:1rem;padding:.75rem;background:var(--color-paper-warm);border-radius:var(--radius);">
        <div style="font-family:var(--font-ui);font-size:.65rem;font-weight:700;text-transform:uppercase;
                    letter-spacing:.1em;color:var(--color-ink-muted);margin-bottom:.25rem;">
          Fonte originale
        </div>
        <a href="{{ $suggestion->source_url }}" target="_blank" rel="noopener"
           style="font-family:var(--font-body);font-size:.9rem;font-weight:600;color:var(--color-accent);
                  text-decoration:underline;text-underline-offset:3px;">
          {{ $suggestion->source_title }}
        </a>
        @if($suggestion->source_excerpt)
        <p style="font-size:.82rem;color:var(--color-ink-muted);margin-top:.35rem;line-height:1.5;">
          {{ Str::limit($suggestion->source_excerpt, 200) }}
        </p>
        @endif
      </div>

      {{-- Bozza generata --}}
      @if($suggestion->generated_title)
      <div style="margin-bottom:1rem;">
        <div style="font-family:var(--font-ui);font-size:.65rem;font-weight:700;text-transform:uppercase;
                    letter-spacing:.1em;color:var(--color-ink-muted);margin-bottom:.35rem;">
          ✨ Bozza generata da Claude AI
        </div>
        <div style="font-family:var(--font-display);font-size:1rem;font-weight:700;
                    color:var(--color-ink);margin-bottom:.35rem;">
          {{ $suggestion->generated_title }}
        </div>
        @if($suggestion->generated_excerpt)
        <p style="font-size:.85rem;color:var(--color-ink-soft);line-height:1.5;margin-bottom:.5rem;
                  font-style:italic;">
          {{ $suggestion->generated_excerpt }}
        </p>
        @endif
        @if($suggestion->generated_body)
        <p style="font-size:.82rem;color:var(--color-ink-muted);line-height:1.5;">
          {{ Str::limit($suggestion->generated_body, 300) }}
        </p>
        @endif
      </div>
      @else
      <div style="font-family:var(--font-ui);font-size:.82rem;color:var(--color-ink-muted);
                  padding:.75rem;background:#fff8e1;border-radius:var(--radius);margin-bottom:1rem;">
        Nessuna bozza generata. Puoi comunque valutare e approvare lo spunto dalla fonte originale.
      </div>
      @endif

      {{-- Azioni --}}
      @if(in_array($suggestion->status, ['pending', 'approved'], true) && $suggestion->article_id === null)
      <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;">

        {{-- Pubblica come bozza --}}
        @if($suggestion->status === 'approved' && $suggestion->generated_title)
        <button type="button"
                onclick="document.getElementById('publish-form-{{ $suggestion->id }}').classList.toggle('hidden')"
                class="btn btn--primary" style="font-size:.78rem;">
          📝 Crea bozza articolo
        </button>
        @endif

        {{-- Approva --}}
        @if($suggestion->status === 'pending')
        <form method="POST" action="{{ route('admin.suggestions.approve', $suggestion) }}" style="display:inline;">
          @csrf
          <button type="submit" class="btn btn--outline"
                  style="color:var(--color-ink);border-color:var(--color-border);font-size:.78rem;">
            ✓ Segna come approvato
          </button>
        </form>

        @endif

        {{-- Scarta --}}
        <form method="POST" action="{{ route('admin.suggestions.destroy', $suggestion) }}"
              onsubmit="return confirm('Scartare questo suggerimento?')" style="display:inline;">
          @csrf @method('DELETE')
          <button type="submit" class="btn btn--ghost"
                  style="color:var(--color-ink-muted);font-size:.78rem;">
            ✕ Scarta
          </button>
        </form>

        {{-- Link fonte --}}
        <a href="{{ $suggestion->source_url }}" target="_blank" rel="noopener"
           style="font-family:var(--font-ui);font-size:.75rem;color:var(--color-ink-muted);">
          🔗 Apri fonte originale →
        </a>

      </div>

      {{-- Form pubblicazione (nascosto di default) --}}
      @if($suggestion->status === 'approved' && $suggestion->generated_title)
      <div id="publish-form-{{ $suggestion->id }}" class="hidden"
           style="margin-top:1.25rem;border-top:1px solid var(--color-border);padding-top:1.25rem;">
        <p style="font-family:var(--font-ui);font-size:.82rem;color:var(--color-ink-muted);margin-bottom:1rem;">
          Modifica il titolo e il contenuto prima di creare la bozza. Potrai completare l'articolo dal pannello Articoli.
        </p>
        <form method="POST" action="{{ route('admin.suggestions.publish', $suggestion) }}">
          @csrf
          <div class="form-group">
            <label class="form-label">Titolo</label>
            <input class="form-input" type="text" name="title"
                   value="{{ $suggestion->generated_title }}" required maxlength="255">
          </div>
          <div class="form-group">
            <label class="form-label">Sommario</label>
            <textarea class="form-textarea" name="excerpt"
                      style="min-height:60px;" maxlength="300">{{ $suggestion->generated_excerpt }}</textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Testo articolo</label>
            <textarea class="form-textarea" name="body"
                      style="min-height:250px;" required>{{ $suggestion->generated_body }}</textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Categoria</label>
            <select class="form-select" name="category" required>
              @foreach(config('laboratorio.categories') as $slug => $label)
                <option value="{{ $slug }}" {{ $suggestion->category === $slug ? 'selected' : '' }}>
                  {{ $label }}
                </option>
              @endforeach
            </select>
          </div>
          <button type="submit" class="btn btn--primary">Crea bozza e vai all'editor →</button>
        </form>
      </div>
      @endif

      @elseif($suggestion->status === 'rejected' && $suggestion->article_id === null)
        @if($status === 'rejected')
          <label style="display:block;margin-bottom:1rem;">
            <input type="checkbox" name="ids[]" value="{{ $suggestion->id }}" form="delete-rejected-form">
            Seleziona #{{ $suggestion->id }} per eliminazione definitiva
          </label>
        @endif
        <details>
          <summary>Elimina definitivamente questo suggerimento</summary>
          <form method="POST" action="{{ route('admin.suggestions.permanently-delete', $suggestion) }}">
            @csrf @method('DELETE')
            <p>Verranno eliminati lo spunto #{{ $suggestion->id }}, i suoi metadati e l'eventuale testo generato. Nessun articolo verra eliminato.</p>
            <label style="display:block;margin:.75rem 0;">
              <input type="checkbox" name="confirm_deletion" value="1" required>
              Confermo l'eliminazione definitiva di questo suggerimento.
            </label>
            <button type="submit" class="btn btn--outline">Elimina definitivamente #{{ $suggestion->id }}</button>
          </form>
        </details>
      @elseif($suggestion->article)
        <p>Articolo collegato: {{ $suggestion->article->title }} · Stato articolo: {{ $suggestion->article->status }}</p>
        <a href="{{ route('admin.articles.edit', $suggestion->article) }}" class="btn btn--outline">Apri articolo collegato</a>
      @endif

    </div>
  </div>
  @endforeach
</div>

{{-- Paginazione --}}
<div style="margin-top:2rem;">
  {{ $suggestions->links() }}
</div>

@endif

@endsection

@section('scripts')
<script>
// Nascondi tutti i form di pubblicazione all'avvio
document.querySelectorAll('[id^="publish-form-"]').forEach(el => el.classList.add('hidden'));
</script>
@endsection
