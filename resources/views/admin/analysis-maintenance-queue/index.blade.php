@extends('layouts.admin')
@section('title', 'Coda manutenzione')
@section('content')
<div class="admin-topbar">
  <h1 class="admin-page-title">Coda manutenzione</h1>
</div>

<p style="max-width:76ch;color:var(--admin-muted);font-size:.9rem;">
  Questa coda legge esclusivamente l’ultima esecuzione salvata di <code>analisi:check --store</code>.
  Non avvia audit, non modifica contenuti e non trasforma assenze di dati, metriche a zero o pubblicazioni programmate in guasti.
</p>

@if($latest === null)
  <section class="admin-card">
    <h2 style="margin-top:0;">Nessuno snapshot disponibile</h2>
    <p>Un editor autorizzato può raccogliere il primo snapshot con <code>php artisan analisi:check --store</code>. La pagina non lo esegue automaticamente.</p>
  </section>
@else
  <p style="font-size:.82rem;color:var(--admin-muted);">
    Ultima raccolta: {{ $latest->completed_at?->toDateTimeString() }} · revisione: {{ $latest->code_revision ?? 'non disponibile' }}.
  </p>

  @foreach([
    ['title' => 'Problemi tecnici attuali', 'items' => $technical, 'empty' => 'Nessun finding tecnico rilevato nell’ultima raccolta completa.'],
    ['title' => 'Miglioramenti facoltativi', 'items' => $optionalImprovements, 'empty' => 'Nessun miglioramento facoltativo rilevato.'],
  ] as $section)
    <section class="admin-card">
      <h2 style="margin-top:0;">{{ $section['title'] }}</h2>
      @forelse($section['items'] as $item)
        @php
          $payload = $item['payload'];
          $triage = $item['triage'];
          $finding = implode(' | ', $payload['findings'] ?? []);
        @endphp
        <article style="padding:.8rem 0;border-top:1px solid #e5e7eb;">
          <strong>{{ $item['domain'] }}</strong> · <code style="font-size:.75rem;">{{ $item['finding_key'] }}</code>
          <p style="margin:.35rem 0;">{{ $finding ?: 'Finding tecnico rilevato.' }}</p>
          <small style="color:var(--admin-muted);">
            Prima rilevazione: {{ $item['first_detected_at']?->toDateTimeString() ?? 'non disponibile' }} ·
            ultima verifica: {{ $item['last_detected_at']?->toDateTimeString() ?? 'non disponibile' }} ·
            Triage: {{ $triage?->status ?? 'new' }}
            @if(filled($triage?->reason)) · motivazione: {{ $triage->reason }} @endif
            · <a href="{{ route('admin.public-health') }}">Apri Salute pubblica</a>
          </small>
        </article>
      @empty
        <p>{{ $section['empty'] }}</p>
      @endforelse
    </section>
  @endforeach

  <section class="admin-card">
    <h2 style="margin-top:0;">Attività editoriali</h2>
    @forelse($editorialTasks as $task)
      <p><a href="{{ route('admin.articles.edit', $task->article) }}">{{ $task->article->title }}</a> · revisione stagionale · priorità {{ $task->priority }}.</p>
    @empty
      <p>Nessuna attività editoriale in coda.</p>
    @endforelse
  </section>

  <section class="admin-card">
    <h2 style="margin-top:0;">Attese programmate</h2>
    @forelse($scheduledArticles as $article)
      <p><a href="{{ route('admin.articles.edit', $article) }}">{{ $article->title }}</a> · programmato per {{ optional($article->published_at)->toDateTimeString() ?? 'data non impostata' }}.</p>
    @empty
      <p>Nessuna pubblicazione programmata.</p>
    @endforelse
  </section>

  <section class="admin-card">
    <h2 style="margin-top:0;">Controlli incompleti o inconcludenti</h2>
    @forelse($incomplete as $name => $control)
      <p><strong>{{ $name }}</strong> · {{ $control['status'] }} · {{ $control['limit'] ?? 'Nessun dettaglio.' }}</p>
    @empty
      <p>Tutti i controlli inclusi sono completi.</p>
    @endforelse
    @forelse($inconclusive as $item)
      <p>
        <strong>{{ $item['domain'] }}</strong> · {{ $item['finding_key'] }}:
        {{ $item['payload']['classification']['state'] ?? 'historical_unclassified' }} —
        {{ $item['payload']['classification']['reason'] ?? 'Registro storico da classificare.' }}
        Non è una prova che l’URL sia ancora 404, né una risoluzione tecnica; apri Salute pubblica per il contesto.
      </p>
    @empty
      <p>Nessun finding storico in attesa di classificazione.</p>
    @endforelse
  </section>
@endif
@endsection
