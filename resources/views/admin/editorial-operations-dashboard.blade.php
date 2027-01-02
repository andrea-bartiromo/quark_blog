@extends('layouts.admin')
@section('title', 'Operazioni editoriali')
@section('content')
@if(auth()->user()?->role === 'admin')
<details style="margin-bottom:1.25rem;border:1px solid #cbd5e1;border-radius:12px;padding:1rem;background:#f8fafc;">
  <summary style="cursor:pointer;font-weight:700;">Esporta dati per analisi</summary>
  <form method="POST" action="{{ route('admin.editorial-operations.export') }}" style="display:grid;gap:1rem;margin-top:1rem;max-width:760px;">
    @csrf
    <p style="margin:0;color:#475569;font-size:.88rem;">Il pacchetto contiene soltanto dati aggregati e campi in allowlist. Non include email, token, session ID, IP, credenziali o note private.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.8rem;">
      <label>Dal <input class="form-input" type="date" name="from" value="{{ old('from', now('Europe/Rome')->subDays(30)->toDateString()) }}" required></label>
      <label>Al <input class="form-input" type="date" name="to" value="{{ old('to', now('Europe/Rome')->toDateString()) }}" required></label>
      <label>Timezone <input class="form-input" type="text" name="timezone" value="Europe/Rome" readonly></label>
      <label>Formato
        <select class="form-input" name="format" required>
          <option value="zip">Report completo ZIP</option>
          <option value="json">JSON tecnico completo</option>
          <option value="csv">CSV della sezione selezionata</option>
        </select>
      </label>
    </div>
    <fieldset style="border:0;padding:0;margin:0;">
      <legend style="font-weight:700;margin-bottom:.45rem;">Sezioni</legend>
      <div style="display:flex;flex-wrap:wrap;gap:.8rem 1.2rem;">
        @foreach([
          'dashboard-summary' => 'Riepilogo dashboard',
          'content-health' => 'Content Health',
          'second-read' => 'Seconda lettura',
          'newsletter-summary' => 'Newsletter aggregata',
        ] as $value => $label)
          <label><input type="checkbox" name="sections[]" value="{{ $value }}" {{ $value === 'dashboard-summary' ? 'checked' : '' }}> {{ $label }}</label>
        @endforeach
      </div>
    </fieldset>
    <p style="margin:0;color:#64748b;font-size:.82rem;">Limite intervallo: {{ config('dashboard_data_export.max_range_days') }} giorni. Per CSV seleziona una sola sezione. Il riepilogo dei filtri e la timezone sono inclusi nel manifest.</p>
    <div><button class="action-btn" type="submit">Esporta dati per analisi</button></div>
  </form>
</details>
@endif

<div class="admin-topbar">
  <h1 class="admin-page-title">Operazioni editoriali</h1>
  <a class="btn btn--secondary btn--sm" href="{{ route('admin.editorial-alerts.index') }}">Avvisi editoriali</a>
</div>

<p style="font-size:.85rem;color:#6b7280;max-width:70ch;margin:0 0 1.25rem;">
  Riepilogo read-only di ciò che richiede attenzione adesso, calcolato dagli stessi
  audit già usati altrove nel pannello (nessun nuovo controllo, nessuna correzione
  automatica). Ogni card rimanda allo strumento giusto per intervenire.
</p>

@php
  $health = $snapshot['salute_operativa'];
@endphp
<div style="display:flex;align-items:center;gap:.85rem;padding:.85rem 1.1rem;border-radius:var(--radius);margin-bottom:1.25rem;background:{{ $health['status'] === 'SANA' ? '#ecfdf5' : '#fffbeb' }};border:1px solid {{ $health['status'] === 'SANA' ? '#a7f3d0' : '#fde68a' }};">
  <span aria-hidden="true" style="font-size:1.4rem;">{{ $health['status'] === 'SANA' ? '✅' : '⚠️' }}</span>
  <div style="flex:1;">
    <strong style="color:{{ $health['status'] === 'SANA' ? '#065f46' : '#92400e' }};">
      @if($health['status'] === 'SANA')
        Macchina editoriale sana — nessun problema aperto.
      @else
        {{ $health['open_problems_total'] }} {{ $health['open_problems_total'] === 1 ? 'problema aperto' : 'problemi aperti' }} da rivedere.
      @endif
    </strong>
    <div style="font-size:.78rem;color:#6b7280;margin-top:.15rem;">{{ $health['published_articles_total'] }} {{ $health['published_articles_total'] === 1 ? 'articolo pubblicato' : 'articoli pubblicati' }} · {{ $health['active_percorsi_total'] }} {{ $health['active_percorsi_total'] === 1 ? 'Percorso attivo' : 'Percorsi attivi' }} ora.</div>
    @if(count($snapshot['percorsi_operativi']['scheduled_waits']) > 0)
      <div style="font-size:.78rem;color:#0369a1;margin-top:.15rem;">
        {{ count($snapshot['percorsi_operativi']['scheduled_waits']) }}
        {{ count($snapshot['percorsi_operativi']['scheduled_waits']) === 1 ? 'attesa programmata informativa' : 'attese programmate informative' }} — non contate come problemi.
      </div>
    @endif
  </div>
  <div style="text-align:center;padding-left:.85rem;border-left:1px solid {{ $health['status'] === 'SANA' ? '#a7f3d0' : '#fde68a' }};">
    <div style="font-size:1.6rem;font-weight:800;line-height:1;color:{{ $health['status'] === 'SANA' ? '#065f46' : '#92400e' }};">{{ $catalogHealthScore['score'] }}<span style="font-size:.9rem;font-weight:600;">/{{ $catalogHealthScore['max_score'] }}</span></div>
    <div style="font-size:.68rem;color:#6b7280;margin-top:.1rem;">Punteggio salute catalogo</div>
  </div>
</div>

{{-- Cantiere 89 (programma "100 cantieri Kairus"): punteggio spiegabile —
     mai un numero opaco, ogni punto sottratto ha una riga con etichetta e
     conteggio, riflesso 1:1 dai termini già sommati in
     salute_operativa.open_problems_total. --}}
<details style="margin-bottom:1.25rem;border:1px solid #e5e7eb;border-radius:var(--radius);padding:.85rem 1.1rem;background:var(--color-white);">
  <summary style="cursor:pointer;font-weight:600;font-size:.85rem;">Come è calcolato il punteggio ({{ $catalogHealthScore['score'] }}/{{ $catalogHealthScore['max_score'] }})</summary>
  <p style="font-size:.78rem;color:#6b7280;margin:.6rem 0;">100 meno un punto per ogni problema aperto elencato qui sotto (pavimento a 0). Nessun peso diverso tra categorie.</p>
  <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.3rem;">
    @foreach($catalogHealthScore['breakdown'] as $row)
      <li style="font-size:.8rem;display:flex;justify-content:space-between;gap:1rem;{{ $row['count'] === 0 ? 'color:#9ca3af;' : 'color:#374151;' }}">
        <span>{{ $row['label'] }}</span>
        <span style="font-weight:600;white-space:nowrap;">{{ $row['count'] }}</span>
      </li>
    @endforeach
  </ul>
</details>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;margin-bottom:1.5rem;">

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Da pubblicare</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ count($snapshot['da_pubblicare']) }}</div>
    @if($snapshot['pubblicazione_readiness']['not_ready_count'] > 0)
      <span style="font-size:.78rem;color:#b45309;">{{ $snapshot['pubblicazione_readiness']['not_ready_count'] }} non {{ $snapshot['pubblicazione_readiness']['not_ready_count'] === 1 ? 'pronto' : 'pronti' }}</span> ·
    @endif
    @if($snapshot['pubblicazione_readiness']['collision_count'] > 0)
      <span style="font-size:.78rem;color:#b91c1c;font-weight:600;">{{ $snapshot['pubblicazione_readiness']['collision_count'] }} stesso orario</span> ·
    @endif
    <a href="{{ route('admin.articles.calendar') }}" style="font-size:.78rem;color:#0d9488;">Calendario articoli →</a>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Da sistemare</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ count($snapshot['da_sistemare']) }}</div>
    <span style="font-size:.78rem;color:#6b7280;">Warning contenuto/attribuzione</span>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Pubblicati senza Percorso</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ count($snapshot['contenuti_isolati']) }}</div>
    <span style="font-size:.78rem;color:#6b7280;">Dato informativo</span>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Content Graph</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['content_graph']['articles']['coverage_percent'] }}%</div>
    <a href="{{ route('admin.concepts.index') }}" style="font-size:.78rem;color:#0d9488;">Pubblicati con Concept — Concetti →</a>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Percorsi da rivedere</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ count($snapshot['percorsi_operativi']['actionable']) }}</div>
    <a href="{{ route('admin.content-clusters.index') }}" style="font-size:.78rem;color:#0d9488;">Percorsi →</a>
  </div>

  <div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#0369a1;">Attese programmate</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;color:#075985;">{{ count($snapshot['percorsi_operativi']['scheduled_waits']) }}</div>
    <span style="font-size:.78rem;color:#0369a1;">Informative, non actionable</span>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Pillar Percorsi</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ count($snapshot['percorsi_pillar_issues']) }}</div>
    <span style="font-size:.78rem;color:#6b7280;">Pillar incoerenti</span>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Sequenza Percorsi</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['percorsi_order_health']['structural_error_count'] + $snapshot['percorsi_order_health']['publication_warning_count'] }}</div>
    <span style="font-size:.78rem;color:#6b7280;">Errori/warning d'ordine</span>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">SEO</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['seo']['summary']['canonical_warnings'] }}</div>
    <span style="font-size:.78rem;color:#6b7280;">Canonical non valido</span>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Opportunità</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['opportunita']['total'] }}</div>
    <span style="font-size:.78rem;color:#6b7280;">Segnali Radar esplicabili</span>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Continua da qui</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ number_format($snapshot['second_read']['second_read_rate'] * 100, 1) }}%</div>
    <a href="{{ route('admin.second-read') }}" style="font-size:.78rem;color:#0d9488;">{{ number_format($snapshot['second_read']['second_reads']) }} seconde letture su {{ number_format($snapshot['second_read']['source_articles_engaged']) }} articoli sorgente — Dettaglio →</a>
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Search Console</div>
    @if($snapshot['search_console']['available'])
      <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['search_console']['days_since_last_import'] }}</div>
      <a href="{{ route('admin.search-opportunities') }}" style="font-size:.78rem;color:#0d9488;">{{ $snapshot['search_console']['days_since_last_import'] === 1 ? 'giorno dall\'ultimo import' : 'giorni dall\'ultimo import' }} — Dettaglio →</a>
    @else
      <div style="font-size:1.4rem;font-weight:700;margin:.35rem 0;color:#b45309;">Mai importato</div>
      <a href="{{ route('admin.search-opportunities.import-form') }}" style="font-size:.78rem;color:#0d9488;">Importa un export CSV →</a>
    @endif
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Ritmo di pubblicazione</div>
    @if($snapshot['ritmo_pubblicazione']['available'])
      <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['ritmo_pubblicazione']['days_since_last_publication'] }}</div>
      <a href="{{ route('admin.articles.calendar') }}" style="font-size:.78rem;color:#0d9488;">{{ $snapshot['ritmo_pubblicazione']['days_since_last_publication'] === 1 ? 'giorno dall\'ultima pubblicazione' : 'giorni dall\'ultima pubblicazione' }} — Calendario →</a>
    @else
      <div style="font-size:1.4rem;font-weight:700;margin:.35rem 0;color:#b45309;">Mai pubblicato</div>
      <a href="{{ route('admin.articles.calendar') }}" style="font-size:.78rem;color:#0d9488;">Calendario articoli →</a>
    @endif
  </div>

  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Da aggiornare</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ count($snapshot['contenuti_da_aggiornare']) }}</div>
    <a href="{{ route('admin.verification') }}" style="font-size:.78rem;color:#0d9488;">Aggiornamento necessario — Verifica →</a>
  </div>

  {{-- Cantiere 86 (programma "100 cantieri Kairus"): coda di manutenzione
       editoriale (Cantiere 77) integrata nell'unica vista editoriale. --}}
  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Manutenzione editoriale</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['manutenzione_editoriale']['pending_count'] }}</div>
    <a href="{{ $snapshot['manutenzione_editoriale']['tool_url'] }}" style="font-size:.78rem;color:#0d9488;">Candidati alla revisione stagionale — Coda →</a>
  </div>

  {{-- Cantiere 86: bozze di distribuzione (Cantiere 85) integrate
       nell'unica vista editoriale. --}}
  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Bozze distribuzione</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['distribuzione']['in_progress_count'] }}</div>
    <a href="{{ $snapshot['distribuzione']['tool_url'] }}" style="font-size:.78rem;color:#0d9488;">In corso (bozza/revisionata/approvata) — Bozze →</a>
  </div>

  {{-- Cantiere 88 (programma "100 cantieri Kairus"): inbox interna issue
       editoriali/tecniche integrata nell'unica vista editoriale, fin dal
       proprio PR (stesso principio del Cantiere 86). --}}
  <div style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
    <div style="font-family:var(--font-ui);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#6b7280;">Inbox interna</div>
    <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;">{{ $snapshot['inbox_interna']['pending_count'] }}</div>
    <a href="{{ $snapshot['inbox_interna']['tool_url'] }}" style="font-size:.78rem;color:#0d9488;">Aperte/in lavorazione — Inbox →</a>
  </div>

</div>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Da pubblicare</h2>
  @if(empty($snapshot['da_pubblicare']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessun articolo programmato in attesa.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['da_pubblicare'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.articles.edit', $row['article_id']) }}">{{ $row['title'] }}</a>
          <span style="color:#6b7280;"> — {{ \Illuminate\Support\Carbon::parse($row['published_at'])->timezone('Europe/Rome')->translatedFormat('d M Y, H:i') }}</span>
          @if($row['overdue'])
            <span style="color:#b91c1c;font-weight:600;"> · in ritardo</span>
          @endif
          @if($row['collision'])
            <span style="color:#b91c1c;font-weight:600;"> · stesso orario di un altro articolo</span>
          @endif
          @unless($row['ready'])
            <span style="color:#b45309;font-weight:600;"> · non pronto</span>
          @endunless
        </li>
      @endforeach
    </ul>
  @endif
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Programmati non assegnati a un Percorso</h2>
  <p style="font-size:.82rem;color:#6b7280;">Dato informativo: un articolo può essere programmato anche senza Percorso.</p>
  @if(empty($snapshot['programmati_non_assegnati']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Ogni articolo programmato è già collegato ad almeno un Percorso.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['programmati_non_assegnati'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.articles.edit', $row['id']) }}">{{ $row['title'] }}</a>
          @if($row['published_at'])
            <span style="color:#6b7280;"> — previsto per il {{ \Illuminate\Support\Carbon::parse($row['published_at'])->timezone('Europe/Rome')->translatedFormat('d M Y, H:i') }}</span>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Da sistemare</h2>
  @if(empty($snapshot['da_sistemare']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessun warning di contenuto o attribuzione aperto.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['da_sistemare'] as $row)
        <li style="font-size:.85rem;">
          <span style="font-weight:600;color:{{ $row['priority'] === 'HIGH' ? '#b91c1c' : '#92400e' }};">{{ $row['priority'] }}</span>
          <a href="{{ route('admin.articles.edit', $row['article_id']) }}">{{ $row['title'] }}</a>
          <div style="font-size:.72rem;color:#9ca3af;margin-top:.1rem;"><x-admin.analysis-detail label="Dettaglio del rilievo" :action="route('admin.articles.edit', $row['article_id'])"><p>{{ implode(' · ', $row['reason_summary']) }}</p><p>Verifica le segnalazioni della scheda prima di modificare il contenuto o assegnare un Percorso.</p></x-admin.analysis-detail></div>
        </li>
      @endforeach
    </ul>
  @endif
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Pubblicati senza Percorso</h2>
  <p style="font-size:.82rem;color:#6b7280;">Dato informativo: un articolo può restare autonomo.</p>
  @if(empty($snapshot['contenuti_isolati']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Ogni articolo pubblicato appartiene ad almeno un Percorso.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['contenuti_isolati'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.articles.edit', $row['id']) }}">{{ $row['title'] }}</a>
          @if($row['published_at'])
            <span style="color:#6b7280;"> — pubblicato il {{ \Illuminate\Support\Carbon::parse($row['published_at'])->timezone('Europe/Rome')->translatedFormat('d M Y') }}</span>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>

{{-- Cantiere 86 (programma "100 cantieri Kairus"): coda di manutenzione
     editoriale (Cantiere 77) integrata nell'unica vista editoriale — sola
     lettura, nessuna azione qui: la stessa pagina dedicata resta l'unico
     posto per assegnare responsabile/priorità/stato. --}}
<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Manutenzione editoriale</h2>
  @if(empty($snapshot['manutenzione_editoriale']['items']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessun candidato in coda per la revisione stagionale.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['manutenzione_editoriale']['items'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.articles.edit', $row['article_id']) }}">{{ $row['title'] }}</a>
          <span style="color:#6b7280;"> — {{ $row['tier'] }} mesi · priorità {{ \App\Models\ArticleMaintenanceTask::priorityOptions()[$row['priority']] ?? $row['priority'] }}</span>
        </li>
      @endforeach
    </ul>
  @endif
  <a href="{{ $snapshot['manutenzione_editoriale']['tool_url'] }}" style="font-size:.78rem;color:#0d9488;display:inline-block;margin-top:.6rem;">Apri la coda di manutenzione →</a>
</section>

{{-- Cantiere 88 (programma "100 cantieri Kairus"): inbox interna issue
     editoriali/tecniche integrata nell'unica vista editoriale — sola
     lettura, nessuna azione qui: la pagina dedicata resta l'unico posto
     per assegnare responsabile/priorità/stato. --}}
<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Inbox interna</h2>
  @if(empty($snapshot['inbox_interna']['items']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessuna segnalazione aperta o in lavorazione.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['inbox_interna']['items'] as $row)
        <li style="font-size:.85rem;">
          <span style="font-weight:600;color:{{ $row['priority'] === 'high' ? '#b91c1c' : '#374151' }};">{{ \App\Models\InternalIssueReport::typeOptions()[$row['type']] ?? $row['type'] }}</span>
          {{ $row['title'] }}
          @if($row['article_title'])
            <a href="{{ route('admin.articles.edit', $row['article_id']) }}" style="color:#0d9488;"> — {{ $row['article_title'] }}</a>
          @endif
          <span style="color:#6b7280;"> · {{ \App\Models\InternalIssueReport::statusOptions()[$row['status']] ?? $row['status'] }}</span>
        </li>
      @endforeach
    </ul>
  @endif
  <a href="{{ $snapshot['inbox_interna']['tool_url'] }}" style="font-size:.78rem;color:#0d9488;display:inline-block;margin-top:.6rem;">Apri l'inbox interna →</a>
</section>

{{-- Cantiere 86: bozze di distribuzione (Cantiere 85) integrate
     nell'unica vista editoriale — sola lettura, il ciclo
     bozza→revisionata→approvata→programmata resta gestito solo dalla
     pagina dedicata. --}}
<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Bozze di distribuzione</h2>
  @if(empty($snapshot['distribuzione']['items']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessuna bozza in corso (bozza/revisionata/approvata).</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['distribuzione']['items'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.content-distribution-drafts.show', $row['draft_id']) }}">{{ $row['title'] }}</a>
          <span style="color:#6b7280;"> — {{ \App\Models\ContentDistributionDraft::channelOptions()[$row['channel']] ?? $row['channel'] }} · {{ \App\Models\ContentDistributionDraft::statusOptions()[$row['status']] ?? $row['status'] }}</span>
        </li>
      @endforeach
    </ul>
  @endif
  <a href="{{ $snapshot['distribuzione']['tool_url'] }}" style="font-size:.78rem;color:#0d9488;display:inline-block;margin-top:.6rem;">Apri le bozze di distribuzione →</a>
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Pubblicati senza Concept</h2>
  @if(empty($snapshot['contenuti_senza_concept']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Ogni articolo pubblicato è collegato ad almeno un Concept del Content Graph.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['contenuti_senza_concept'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.articles.edit', $row['id']) }}">{{ $row['title'] }}</a>
          @if($row['published_at'])
            <span style="color:#6b7280;"> — pubblicato il {{ \Illuminate\Support\Carbon::parse($row['published_at'])->timezone('Europe/Rome')->translatedFormat('d M Y') }}</span>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .35rem;">Content Graph da verificare</h2>
  <p style="font-size:.75rem;color:#6b7280;margin:0 0 .75rem;">
    Incoerenze actionable non già presenti nelle altre code. Per ciascuna voce: cosa, perché e dove correggere.
  </p>
  @if(empty($snapshot['content_graph_actionable']['items']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessun problema Content Graph aggiuntivo rilevato.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.65rem;">
      @foreach($snapshot['content_graph_actionable']['items'] as $row)
        <li style="font-size:.85rem;border-bottom:1px solid #f3f4f6;padding-bottom:.55rem;">
          <div><code style="font-size:.7rem;overflow-wrap:anywhere;">{{ $row['code'] }}</code> · <strong>{{ $row['what'] }}</strong></div>
          <div style="font-size:.75rem;color:#6b7280;margin:.15rem 0;">{{ $row['why'] }}</div>
          <a href="{{ $row['target_url'] }}" style="font-size:.75rem;color:#0d9488;">{{ $row['target_label'] }} →</a>
        </li>
      @endforeach
    </ul>
    @if($snapshot['content_graph_actionable']['items_truncated'])
      <p style="font-size:.75rem;color:#92400e;margin:.75rem 0 0;">La lista mostra i primi 50 problemi. Apri Concetti per il dettaglio completo.</p>
    @endif
  @endif
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Da aggiornare</h2>
  @if(empty($snapshot['contenuti_da_aggiornare']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessun articolo pubblicato o programmato è segnato "Aggiornamento necessario".</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['contenuti_da_aggiornare'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.articles.edit', $row['article_id']) }}">{{ $row['title'] }}</a>
          @if($row['published_at'])
            <span style="color:#6b7280;"> — pubblicato il {{ \Illuminate\Support\Carbon::parse($row['published_at'])->timezone('Europe/Rome')->translatedFormat('d M Y') }}</span>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
  <a href="{{ route('admin.verification') }}" style="font-size:.78rem;color:#0d9488;">Gestisci stato di verifica →</a>
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Problemi Percorsi actionable</h2>
  @if(empty($snapshot['percorsi_operativi']['actionable']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessun Percorso richiede una correzione immediata.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['percorsi_operativi']['actionable'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.content-clusters.edit', $row['cluster_id']) }}">{{ $row['name'] }}</a>
          @if(! empty($row['actionable_codes']))
            <div style="font-size:.72rem;color:#b91c1c;margin-top:.15rem;">{{ implode(' · ', $row['actionable_codes']) }}</div>
          @endif
          <div style="font-size:.72rem;color:#6b7280;margin-top:.15rem;">Audit tecnico: {{ $row['technical_status'] ?? 'segnalato' }} · Priorità operativa: ACTIONABLE</div>
          @if($row['also_in_order_health'])
            <div style="font-size:.72rem;color:#b45309;margin-top:.15rem;">Segnalato anche in Sequenza Percorsi qui sotto — probabilmente la stessa causa.</div>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>

<section style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:var(--radius);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;color:#075985;margin:0 0 .4rem;">Attese programmate dei Percorsi</h2>
  <p style="font-size:.8rem;color:#0369a1;margin:0 0 .75rem;">
    Diagnostica conservata integralmente: queste condizioni dipendono da date future valide o da un ordine narrativo intenzionale e non richiedono una correzione adesso.
  </p>
  @if(empty($snapshot['percorsi_operativi']['scheduled_waits']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessuna attesa programmata rilevata.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.65rem;">
      @foreach($snapshot['percorsi_operativi']['scheduled_waits'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.content-clusters.edit', $row['cluster_id']) }}">{{ $row['name'] }}</a>
          <div style="font-size:.72rem;color:#0369a1;margin-top:.15rem;">{{ implode(' · ', $row['informative_codes']) }}</div>
          <div style="font-size:.72rem;color:#475569;margin-top:.15rem;">Audit tecnico: {{ $row['technical_status'] ?? 'segnalato' }} · Priorità operativa: ATTESA PROGRAMMATA</div>
          @if($row['blocking_article'])
            <div style="font-size:.78rem;color:#475569;margin-top:.15rem;">
              Articolo bloccante: {{ $row['blocking_article']['title'] }}
              @if($row['expected_at'])
                · previsto il {{ \Illuminate\Support\Carbon::parse($row['expected_at'])->timezone('Europe/Rome')->translatedFormat('d M Y, H:i') }}
              @endif
            </div>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>

<details style="background:#f9fafb;border:1px dashed #d1d5db;border-radius:var(--radius);padding:1rem;margin-bottom:1.25rem;">
  <summary style="cursor:pointer;font-size:.85rem;font-weight:600;">Diagnostica tecnica readiness completa ({{ count($snapshot['percorsi_readiness']) }})</summary>
  <ul style="list-style:none;padding:0;margin:.75rem 0 0;display:flex;flex-direction:column;gap:.4rem;">
    @foreach($snapshot['percorsi_readiness'] as $row)
      <li style="font-size:.8rem;">
        <a href="{{ route('admin.content-clusters.edit', $row['cluster_id']) }}">{{ $row['name'] }}</a>
        <span style="color:#6b7280;"> — {{ $row['status'] }}</span>
        @if(! empty($row['codes']))
          <div style="font-size:.72rem;color:#9ca3af;">{{ implode(' · ', $row['codes']) }}</div>
        @endif
      </li>
    @endforeach
  </ul>
</details>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Pillar Percorsi</h2>
  @if(empty($snapshot['percorsi_pillar_issues']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Ogni pillar assegnato è coerente con il proprio Percorso.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['percorsi_pillar_issues'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.content-clusters.edit', $row['cluster_id']) }}">{{ $row['name'] }}</a>
          <span style="color:#6b7280;"> — {{ $row['pillar_issue_label'] }}</span>
        </li>
      @endforeach
    </ul>
  @endif
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Percorsi con membri non pubblicabili</h2>
  @if(empty($snapshot['percorsi_non_publishable_members']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessun Percorso elenca un articolo ancora in bozza o revisione come membro.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['percorsi_non_publishable_members'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.content-clusters.edit', $row['cluster_id']) }}">{{ $row['name'] }}</a>
          <span style="color:#6b7280;"> —
            @foreach($row['members'] as $member)
              {{ $member['title'] }} ({{ ucfirst($member['status']) }}){{ ! $loop->last ? ', ' : '' }}
            @endforeach
          </span>
        </li>
      @endforeach
    </ul>
  @endif
</section>

@if($snapshot['articles_in_multiple_paths'] !== [])
<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Contenuti in più Percorsi</h2>
  <p style="font-size:.82rem;color:#6b7280;margin:0 0 .6rem;">
    Informativo, non un'anomalia: un articolo può legittimamente appartenere a più Percorsi.
  </p>
  <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
    @foreach($snapshot['articles_in_multiple_paths'] as $row)
      <li style="font-size:.85rem;">
        <a href="{{ route('admin.articles.edit', $row['id']) }}">{{ $row['title'] }}</a>
        <span style="color:#6b7280;"> — {{ $row['path_count'] }} Percorsi ({{ implode(', ', $row['paths']) }})</span>
      </li>
    @endforeach
  </ul>
</section>
@endif

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-bottom:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .25rem;">Diagnostica tecnica Sequenza Percorsi</h2>
  <p style="font-size:.78rem;color:#6b7280;margin:0 0 .75rem;">I codici canonici restano visibili anche quando la dashboard li classifica come attese informative.</p>
  @php
    $gapArticleCount = $snapshot['percorsi_order_health']['published_beyond_gap_article_count'];
    $gapClusterCount = $snapshot['percorsi_order_health']['published_beyond_gap_cluster_count'];
  @endphp
  @if($gapArticleCount > 0)
    <p style="font-size:.82rem;color:#b91c1c;margin:0 0 .75rem;font-weight:600;">{{ $gapArticleCount }} {{ $gapArticleCount === 1 ? 'articolo pubblicato resta invisibile' : 'articoli pubblicati restano invisibili' }} in {{ $gapClusterCount }} {{ $gapClusterCount === 1 ? 'Percorso, bloccato' : 'Percorsi, bloccati' }} dietro un gap nel prefisso pubblico.</p>
  @endif
  @if(empty($snapshot['percorsi_order_health']['clusters_with_issues']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessuna anomalia di sequenza o posizione rilevata.</p>
  @else
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
      @foreach($snapshot['percorsi_order_health']['clusters_with_issues'] as $row)
        <li style="font-size:.85rem;">
          <a href="{{ route('admin.content-clusters.edit', $row['cluster_id']) }}">{{ $row['name'] }}</a>
          @if(! empty($row['codes']))
            <div style="font-size:.72rem;color:#9ca3af;margin-top:.15rem;">{{ implode(' · ', $row['codes']) }}</div>
          @endif
        </li>
      @endforeach
    </ul>
  @endif

  @if(! empty($snapshot['percorsi_order_health']['clusters_with_advisories_only']))
    <div style="margin-top:1rem;padding-top:.85rem;border-top:1px dashed #e5e7eb;">
      <div style="font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#92400e;margin-bottom:.4rem;">
        Segnali editoriali ({{ $snapshot['percorsi_order_health']['editorial_advisory_count'] }}) — informativi, non bloccanti
      </div>
      <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.4rem;">
        @foreach($snapshot['percorsi_order_health']['clusters_with_advisories_only'] as $row)
          <li style="font-size:.85rem;color:#92400e;">
            <a href="{{ route('admin.content-clusters.edit', $row['cluster_id']) }}">{{ $row['name'] }}</a>
            @if(! empty($row['codes']))
              <div style="font-size:.72rem;margin-top:.15rem;">{{ implode(' · ', $row['codes']) }}</div>
            @endif
          </li>
        @endforeach
      </ul>
    </div>
  @endif
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">SEO</h2>
  @if(empty($snapshot['seo']['articles']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessun articolo in archivio.</p>
  @else
    <p style="font-size:.82rem;color:#6b7280;">
      {{ $snapshot['seo']['summary']['analyzed'] }} articoli analizzati —
      {{ $snapshot['seo']['summary']['canonical_warnings'] }} con canonical non valido,
      {{ $snapshot['seo']['summary']['duplicate_effective_titles'] }} con titolo effettivo duplicato,
      {{ $snapshot['seo']['summary']['duplicate_effective_descriptions'] }} con description effettiva duplicata.
      Dettaglio completo nella pagina di modifica di ciascun articolo.
    </p>
    @if(! empty($snapshot['seo']['violations']))
      <ul style="list-style:none;padding:0;margin:.75rem 0 0;display:flex;flex-direction:column;gap:.4rem;">
        @foreach($snapshot['seo']['violations'] as $row)
          <li style="font-size:.85rem;">
            <span style="font-weight:600;color:{{ $row['priority'] === 'HIGH' ? '#b91c1c' : '#92400e' }};">{{ $row['priority'] }}</span>
            <a href="{{ route('admin.articles.edit', $row['article_id']) }}">{{ $row['title'] }}</a>
            <div style="font-size:.72rem;color:#9ca3af;margin-top:.1rem;">{{ implode(' · ', $row['reasons']) }}</div>
          </li>
        @endforeach
      </ul>
    @endif
  @endif
</section>

<section style="background:var(--color-white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.25rem;margin-top:1.25rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Opportunità</h2>
  @if(empty($snapshot['opportunita']['items']))
    <p style="font-size:.82rem;color:#6b7280;margin:0;">Nessuna opportunità editoriale rilevata al momento.</p>
  @else
    <p style="font-size:.78rem;color:#6b7280;margin:0 0 .6rem;">
      {{ $snapshot['opportunita']['total'] }} opportunità rilevate — le prime {{ count($snapshot['opportunita']['items']) }} in ordine di priorità.
    </p>
    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.55rem;">
      @foreach($snapshot['opportunita']['items'] as $row)
        <li style="font-size:.85rem;">
          @if($row['article_id'])
            <a href="{{ route('admin.articles.edit', $row['article_id']) }}">{{ $row['title'] }}</a>
          @else
            <span>{{ $row['title'] }}</span>
          @endif
          <span style="color:#6b7280;"> — {{ $row['priority'] }} · {{ $row['detected'] }}</span>
          <div style="font-size:.72rem;color:#9ca3af;margin-top:.1rem;">{{ $row['why'] }}</div>
        </li>
      @endforeach
    </ul>
  @endif
</section>

@endsection
