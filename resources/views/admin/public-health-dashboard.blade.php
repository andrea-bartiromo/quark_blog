@extends('layouts.admin')
@section('title', 'Salute pubblica')
@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Salute pubblica</h1>
  <a class="btn btn--secondary btn--sm" href="{{ route('admin.editorial-alerts.index') }}">Avvisi editoriali</a>
</div>

<p style="color:var(--admin-muted);font-size:.85rem;margin-bottom:1rem;max-width:70ch;">
  Riepilogo degli audit tecnici delle pagine pubbliche (SEO/canonical,
  redirect, 404 reali, collegamenti, media, accessibilità WCAG statica) —
  apri i dettagli dei rilievi e le anteprime delle correzioni disponibili. Ogni card rimanda
  al comando Artisan corrispondente per il dettaglio completo. Ogni riga
  segnalata ha una gravità (Alta/Media) e può essere presa in carico o
  ignorata: un finding ignorato resta visibile ma esce dai conteggi "da
  rivedere" qui sotto.
</p>

@php $status = $snapshot['status']; @endphp
<div style="display:flex;align-items:center;gap:.85rem;padding:.85rem 1.1rem;border-radius:var(--radius);margin-bottom:1.25rem;background:{{ $status === 'SANA' ? '#ecfdf5' : '#fffbeb' }};border:1px solid {{ $status === 'SANA' ? '#a7f3d0' : '#fde68a' }};">
  <span aria-hidden="true" style="font-size:1.4rem;">{{ $status === 'SANA' ? '✅' : '⚠️' }}</span>
  <div>
    <strong style="color:{{ $status === 'SANA' ? '#065f46' : '#92400e' }};">
      @if($status === 'SANA')
        Nessun finding aperto sulle pagine pubbliche verificate.
      @else
        {{ $snapshot['open_findings_total'] }} {{ $snapshot['open_findings_total'] === 1 ? 'finding aperto' : 'finding aperti' }} da rivedere.
      @endif
    </strong>
    @if($snapshot['high_severity_open_total'] > 0)
      <div style="font-size:.78rem;color:#b91c1c;font-weight:600;margin-top:.15rem;">{{ $snapshot['high_severity_open_total'] }} a gravità alta.</div>
    @endif
    @if($snapshot['dismissed_findings_total'] > 0)
      <div style="font-size:.78rem;color:#6b7280;margin-top:.15rem;">{{ $snapshot['dismissed_findings_total'] }} {{ $snapshot['dismissed_findings_total'] === 1 ? 'finding ignorato' : 'finding ignorati' }} — non contati sopra.</div>
    @endif
  </div>
</div>

@php
  $available = collect($snapshot['domains'])->filter(fn ($d) => $d['available']);
  $unavailable = collect($snapshot['domains'])->reject(fn ($d) => $d['available']);
@endphp

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;margin-bottom:1.5rem;">
  @foreach($available as $domainKey => $domain)
    <div class="admin-card" style="margin:0;">
      <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--admin-muted);">{{ $domain['label'] }}</div>
      <div style="font-size:1.9rem;font-weight:700;margin:.35rem 0;color:{{ $domain['open_count'] > 0 ? '#b91c1c' : '#059669' }};">{{ number_format($domain['open_count']) }}</div>
      <span style="font-size:.78rem;color:var(--admin-muted);">
        aperti su {{ number_format($domain['finding_count']) }}
        @if($domain['dismissed_count'] > 0)
          ({{ $domain['dismissed_count'] }} ignorati)
        @endif
        · <code style="font-size:.72rem;">{{ $domain['cli_hint'] }}</code>
      </span>
      {{--
          Cantiere 35 — confronto SOLO con la baseline precedente dello
          STESSO dominio (mai un totale tra domini diversi: ognuno ha un
          proprio universo di "verificati", vedi PublicHealthBaselineService).
          Assente finché il comando schedulato non ha ancora registrato
          almeno un mese precedente.
      --}}
      @if(($trends[$domainKey] ?? null) !== null)
        @php $trend = $trends[$domainKey]; @endphp
        <div style="font-size:.72rem;margin-top:.4rem;color:{{ $trend['open_count_delta'] > 0 ? '#b91c1c' : ($trend['open_count_delta'] < 0 ? '#059669' : 'var(--admin-muted)') }};">
          {{ $trend['open_count_delta'] > 0 ? '+' : '' }}{{ $trend['open_count_delta'] }} vs {{ $trend['period'] }} ({{ $trend['previous_open_count'] }} aperti allora)
        </div>
      @endif
    </div>
  @endforeach
</div>

@if($unavailable->isNotEmpty())
<section class="admin-card" style="margin-bottom:1.5rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Non aggregabili qui</h2>
  <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.6rem;">
    @foreach($unavailable as $domain)
      <li style="font-size:.85rem;">
        <strong>{{ $domain['label'] }}</strong>
        <p style="margin:.2rem 0 0;color:var(--admin-muted);font-size:.8rem;">{{ $domain['reason'] }}</p>
        <code style="font-size:.72rem;">{{ $domain['cli_hint'] }}</code>
      </li>
    @endforeach
  </ul>
</section>
@endif

@php
  $seo = $snapshot['domains']['seo'];
  $redirectsCanonical = $snapshot['domains']['redirects_canonical'];
  $notFound = $snapshot['domains']['not_found'];
  $links = $snapshot['domains']['links'];
  $media = $snapshot['domains']['media'];
  $wcag = $snapshot['domains']['wcag'];
  $severityBadge = fn (string $severity) => sprintf(
      '<span style="font-size:.72rem;font-weight:700;padding:.1rem .5rem;border-radius:999px;background:%s;color:%s;">%s</span>',
      $severity === 'HIGH' ? '#fee2e2' : '#fef3c7',
      $severity === 'HIGH' ? '#991b1b' : '#92400e',
      $severity === 'HIGH' ? 'Alta' : 'Media',
  );
@endphp

<section class="admin-card" style="margin-bottom:1.5rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">SEO/canonical/JSON-LD</h2>
  @if($seo['flagged'] === [])
    <p style="font-size:.82rem;color:var(--admin-muted);margin:0;">Nessun finding — {{ $seo['checked_count'] }}/{{ $seo['total_count'] }} pagine verificate.</p>
  @else
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead><tr><th scope="col">Gravità</th><th scope="col">Pagina</th><th scope="col">URL</th><th scope="col">Finding</th><th scope="col">Stato</th></tr></thead>
        <tbody>
          @foreach($seo['flagged'] as $row)
            <tr>
              <td>{!! $severityBadge($row['severity']) !!}</td>
              <td>{{ $row['label'] }}</td>
              <td>{{ $row['sample_url'] ?? '—' }}</td>
              <td>
                <details>
                  <summary style="cursor:pointer;">{{ $row['findings'][0] }}</summary>
                  <ul>
                    @foreach($row['findings'] as $finding)
                      <li>{{ $finding }}</li>
                    @endforeach
                  </ul>
                </details>
              </td>
              <td><x-admin.finding-status-cell domain="seo" :finding-key="$row['finding_key']" :status="$row['status']" :status-options="$statusOptions" /></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="admin-card" style="margin-bottom:1.5rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Redirect vecchi slug e coerenza canonical</h2>
  @if($redirectsCanonical['flagged'] === [])
    <p style="font-size:.82rem;color:var(--admin-muted);margin:0;">Nessun finding — {{ $redirectsCanonical['checked_count'] }} elementi verificati.</p>
  @else
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead><tr><th scope="col">Gravità</th><th scope="col">Tipo</th><th scope="col">Riferimento</th><th scope="col">Stato HTTP</th><th scope="col">Finding</th><th scope="col">Stato</th></tr></thead>
        <tbody>
          @foreach($redirectsCanonical['flagged'] as $row)
            <tr>
              <td>{!! $severityBadge($row['severity']) !!}</td>
              @if($row['kind'] === 'redirect')
                <td>Redirect</td>
                <td>{{ $row['old_slug'] }} (articolo #{{ $row['article_id'] }})</td>
              @else
                <td>Canonical ({{ $row['type'] }})</td>
                <td>{{ $row['url'] }}</td>
              @endif
              <td>{{ $row['http_status'] }}</td>
              <td>
                <details>
                  <summary style="cursor:pointer;">{{ $row['findings'][0] }}</summary>
                  <ul>
                    @foreach($row['findings'] as $finding)
                      <li>{{ $finding }}</li>
                    @endforeach
                  </ul>
                </details>
              </td>
              <td><x-admin.finding-status-cell domain="redirects_canonical" :finding-key="$row['finding_key']" :status="$row['status']" :status-options="$statusOptions" /></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="admin-card" style="margin-bottom:1.5rem;">
  <h2>404 con impatto verificato</h2>
  <p>Controllo degli ultimi {{ $notFound['review_limit'] }} URL distinti osservati. <a href="{{ route('admin.public-health.not-found') }}">Apri il Registro 404 completo</a></p>
  <p>
    @if($repairableLinks !== [])
      <a href="{{ route('admin.public-health.link-repair.preview') }}">Risolvi tutto · Collegamenti</a> ·
    @endif
    <a href="{{ route('admin.public-health.link-repair.history') }}">Registro delle modifiche ai collegamenti</a>
  </p>
  @forelse($notFound['flagged'] as $row)
    <details>
      <summary>{{ $row['path'] }} · HTTP {{ $row['http_status'] ?? '—' }} · {{ $row['hits'] }} richieste</summary>
      <p>{{ $row['proof'] }}</p>
      @if($row['source']) <p>Pagina sorgente <code>{{ $row['source'] }}</code></p> @endif
      <p>Ultimo controllo {{ $row['checked_at']?->copy()->timezone('Europe/Rome')->format('d/m/Y H:i:s') }}</p>
      @include('admin.partials.public-link-repair-action')
      <x-admin.finding-status-cell domain="not_found" :finding-key="$row['finding_key']" :status="$row['status']" :status-options="$statusOptions" />
    </details>
  @empty
    <p>Nessun 404 con impatto verificato nel campione.</p>
  @endforelse
</section>

<section class="admin-card" style="margin-bottom:1.5rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Collegamenti interni (oltre /articolo/)</h2>
  <p style="font-size:.78rem;color:var(--admin-muted);margin:0 0 .5rem;">
    {{ $links['external_links_found'] }} {{ $links['external_links_found'] === 1 ? 'collegamento esterno trovato' : 'collegamenti esterni trovati' }},
    non verificati di default (vedi <code style="font-size:.72rem;">--check-external</code> del comando).
  </p>
  @if($links['flagged'] === [])
    <p style="font-size:.82rem;color:var(--admin-muted);margin:0;">Nessun finding — {{ $links['checked_count'] }} collegamenti interni verificati.</p>
  @else
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead><tr><th scope="col">Gravità</th><th scope="col">URL</th><th scope="col">Articoli</th><th scope="col">Finding</th><th scope="col">Stato</th></tr></thead>
        <tbody>
          @foreach($links['flagged'] as $row)
            <tr>
              <td>{!! $severityBadge($row['severity']) !!}</td>
              <td>{{ $row['url'] }}</td>
              <td>{{ implode(', ', $row['articles']) }}</td>
              <td>
                <details>
                  <summary style="cursor:pointer;">{{ $row['findings'][0] }}</summary>
                  <ul>
                    @foreach($row['findings'] as $finding)
                      <li>{{ $finding }}</li>
                    @endforeach
                  </ul>
                </details>
              </td>
              <td><x-admin.finding-status-cell domain="links" :finding-key="$row['finding_key']" :status="$row['status']" :status-options="$statusOptions" /></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="admin-card" style="margin-bottom:1.5rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Media (alt/crediti/peso/formato/file mancanti)</h2>
  @if($repairableMedia !== [])
    <p><a href="{{ route('admin.public-health.media-repair.preview') }}">Risolvi tutto · Metadati Media</a></p>
  @else
    <p>Nessuna correzione automatica disponibile per i rilievi Media aperti.</p>
  @endif
  @if($media['flagged'] === [])
    <p style="font-size:.82rem;color:var(--admin-muted);margin:0;">Nessun finding — {{ $media['checked_count'] }} media analizzati.</p>
  @else
    <p style="font-size:.78rem;color:var(--admin-muted);margin:0 0 .5rem;">
      Alt mancante: {{ $media['breakdown']['missing_alt'] }} · Credito incompleto: {{ $media['breakdown']['missing_credit'] }} ·
      File mancante: {{ $media['breakdown']['missing_file'] }} · Peso elevato: {{ $media['breakdown']['oversized'] }} ·
      Formato non ottimale: {{ $media['breakdown']['non_optimal_format'] }}
    </p>
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead><tr><th scope="col">Gravità</th><th scope="col">File</th><th scope="col">Finding</th><th scope="col">Stato</th></tr></thead>
        <tbody>
          @foreach($media['flagged'] as $row)
            <tr>
              <td>{!! $severityBadge($row['severity']) !!}</td>
              <td><a href="{{ route('admin.media') }}">{{ $row['filename'] }}</a></td>
              <td>
                <details>
                  <summary style="cursor:pointer;">{{ $row['findings'][0] }}</summary>
                  <ul>
                    @foreach($row['findings'] as $finding)
                      @php
                        $manual = match (true) {
                            str_starts_with($finding, 'Testo alternativo mancante') => 'Apri la scheda nella Libreria media e aggiungi un testo alternativo che descriva ciò che l’immagine comunica.',
                            str_starts_with($finding, 'Credito e fonte non completi') => 'Apri la scheda e aggiungi il credito e almeno una fonte documentata o il suo URL.',
                            str_starts_with($finding, 'Peso elevato') => 'La sincronizzazione modifica solo i metadati. Ottimizza il file dopo aver verificato qualità e riferimenti all’immagine.',
                            str_starts_with($finding, 'Formato non ottimale') => 'La sincronizzazione non converte il file. Verifica una conversione WebP e i riferimenti esistenti prima di sostituirlo.',
                            str_starts_with($finding, 'File assente ') => 'I metadati non ripristinano un file mancante. Recupera il file originale o sostituiscilo aggiornando i riferimenti.',
                            default => 'Apri la Libreria media e verifica il file e i suoi metadati.',
                        };
                      @endphp
                      <li>{{ $finding }} <span>{{ $manual }}</span></li>
                    @endforeach
                  </ul>
                  @if(in_array((int) $row['id'], $repairableMedia, true))
                    <p>I campi mancanti possono essere recuperati dall’articolo che usa questo file come copertina.</p>
                    <a href="{{ route('admin.public-health.media-repair.preview', ['media' => $row['id']]) }}">Risolvi problema</a>
                  @else
                    @if($row['status'] === \App\Models\AuditFindingStatus::STATUS_DISMISSED)
                      <p>Il rilievo è ignorato. Riportalo tra quelli aperti per rivalutare le correzioni disponibili.</p>
                    @else
                      <p>Nessuna correzione automatica per questa scheda. La sincronizzazione richiede un file leggibile, una sola copertina associata e almeno un valore valido da copiare in un campo vuoto.</p>
                    @endif
                    <a href="{{ route('admin.media') }}">Apri Libreria media</a>
                  @endif
                </details>
              </td>
              <td><x-admin.finding-status-cell domain="media" :finding-key="$row['finding_key']" :status="$row['status']" :status-options="$statusOptions" /></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="admin-card" style="margin-bottom:1.5rem;">
  <h2 style="font-size:1rem;margin:0 0 .75rem;">Accessibilità WCAG statica</h2>
  @if($wcag['flagged'] === [])
    <p style="font-size:.82rem;color:var(--admin-muted);margin:0;">Nessun finding — {{ $wcag['checked_count'] }}/{{ $wcag['total_count'] }} pagine verificate.</p>
  @else
    <div style="overflow-x:auto;">
      <table class="admin-table">
        <thead><tr><th scope="col">Gravità</th><th scope="col">Pagina</th><th scope="col">URL</th><th scope="col">Finding</th><th scope="col">Stato</th></tr></thead>
        <tbody>
          @foreach($wcag['flagged'] as $row)
            <tr>
              <td>{!! $severityBadge($row['severity']) !!}</td>
              <td>{{ $row['label'] }}</td>
              <td>{{ $row['url'] ?? '—' }}</td>
              <td>
                <details>
                  <summary style="cursor:pointer;">{{ $row['findings'][0] }}</summary>
                  <ul>
                    @foreach($row['findings'] as $finding)
                      <li>{{ $finding }}</li>
                    @endforeach
                  </ul>
                </details>
              </td>
              <td><x-admin.finding-status-cell domain="wcag" :finding-key="$row['finding_key']" :status="$row['status']" :status-options="$statusOptions" /></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

@endsection
