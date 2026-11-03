@extends('layouts.admin')
@section('title','Importa Search Console')
@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Importa dati Search Console</h1>
  <a href="{{ route('admin.search-opportunities') }}" class="btn btn--outline">← Opportunità di ricerca</a>
</div>

<div style="background:#f0fdfa;border:1px solid #99f6e4;border-radius:8px;
            padding:.85rem 1.1rem;margin-bottom:1.25rem;font-size:.82rem;color:#0f766e;">
  ℹ️ Carica il file <strong>Query.csv</strong> esportato direttamente da
  Google Search Console. Sono riconosciute automaticamente anche le
  intestazioni italiane delle Query (<code>Query più frequenti, Clic, Impressioni, CTR,
  Posizione</code>) e il foglio nativo Pagine (<code>Pagine principali, Clic,
  Impressioni, CTR, Posizione</code>). Resta supportato anche il formato combinato
  <code>query, page, clicks, impressions, ctr, position</code>.
  Un secondo import per stesso periodo e stesso dispositivo sostituisce solo il proprio segmento e tipo di report. Il dispositivo è metadato scelto qui, non è letto dal nome o dal contenuto del CSV.
</div>

@if($errors->any())
<div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;
            padding:.75rem 1rem;margin-bottom:1rem;color:#991b1b;font-size:.85rem;">
  @foreach($errors->all() as $e) <p>{{ $e }}</p> @endforeach
</div>
@endif

<div style="max-width:600px;">
  <div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:1.5rem;">
    <form method="POST" action="{{ route('admin.search-opportunities.import') }}" enctype="multipart/form-data">
      @csrf

      <div class="form-group">
        <label class="form-label">File CSV *</label>
        <input type="file" name="csv" accept=".csv,.txt" required class="form-input">
      </div>

      <div class="form-group">
        <label class="form-label">Inizio periodo *</label>
        <input type="date" name="period_start" value="{{ old('period_start') }}" required class="form-input">
      </div>

      <div class="form-group">
        <label class="form-label">Fine periodo *</label>
        <input type="date" name="period_end" value="{{ old('period_end') }}" required class="form-input">
      </div>

      <div class="form-group">
        <label class="form-label" for="device">Dispositivo *</label>
        <select id="device" name="device" required class="form-input">
          @foreach (['all' => 'Aggregato (senza filtro dispositivo)', 'mobile' => 'Mobile', 'desktop' => 'Desktop', 'tablet' => 'Tablet'] as $value => $label)
            <option value="{{ $value }}" @selected(old('device', 'all') === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <p style="color:var(--admin-muted);font-size:.78rem;margin-top:.35rem;">Non sommare mai export aggregato e segmentati: carica ogni CSV con il dispositivo con cui è stato filtrato in Search Console.</p>
      </div>

      <div class="form-group">
        <label class="form-label" for="property">Property (opzionale)</label>
        <input type="text" id="property" name="property" value="{{ old('property') }}" class="form-input"
               placeholder="{{ config('search-console.default_property') ?: config('app.url') }}">
        <p style="color:var(--admin-muted);font-size:.78rem;margin-top:.35rem;">
          Il sito verificato in Search Console da cui proviene l'export. Se lasciato vuoto viene usato il default sopra.
        </p>
      </div>

      <button type="submit" class="btn btn--primary">Importa</button>
    </form>
  </div>
</div>

@endsection
