{{--
    Cantiere 85 (programma "100 cantieri Kairus"): elenco delle bozze di
    distribuzione (newsletter/social) — nessuno stato "pubblicato", nessun
    invio da qui. Si legga il docblock del modello ContentDistributionDraft.
--}}
@extends('layouts.admin')
@section('title', 'Bozze distribuzione')

@section('content')

<div class="admin-topbar">
  <h1 class="admin-page-title">Bozze distribuzione</h1>
  <a href="{{ route('admin.content-distribution-drafts.create') }}" class="btn btn--primary btn--sm">Nuova bozza</a>
</div>

<div style="background:#f0fdfa;border:1px solid #99f6e4;border-radius:8px;
            padding:.85rem 1.1rem;margin-bottom:1.25rem;font-size:.82rem;color:#0f766e;">
  ℹ️ Solo la fase di stesura/approvazione del contenuto per newsletter o social, a
  partire da un articolo già pubblicato. Stati: bozza → revisionata → approvata →
  programmata — nessuno stato "inviato/pubblicato" e nessuna chiamata a un
  provider parte mai da qui.
</div>

<div style="margin-bottom:1rem;display:flex;gap:.5rem;flex-wrap:wrap;">
  <a href="{{ route('admin.content-distribution-drafts.index') }}"
     class="btn btn--sm {{ $statusFilter ? 'btn--secondary' : 'btn--primary' }}">Tutte</a>
  @foreach($statusOptions as $value => $label)
  <a href="{{ route('admin.content-distribution-drafts.index', ['status' => $value]) }}"
     class="btn btn--sm {{ $statusFilter === $value ? 'btn--primary' : 'btn--secondary' }}">{{ $label }}</a>
  @endforeach
</div>

@if($drafts->isEmpty())
<div style="background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08);
            padding:3rem;text-align:center;color:#6b7280;">
  <p style="font-size:1.5rem;margin-bottom:.5rem;">🗒️</p>
  <p>Nessuna bozza {{ $statusFilter ? 'in questo stato' : 'ancora creata' }}.</p>
</div>
@else
<div style="background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);overflow-x:auto;">
  <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
    <thead>
      <tr style="text-align:left;border-bottom:1px solid #e5e7eb;">
        <th style="padding:.75rem 1rem;">Articolo</th>
        <th style="padding:.75rem 1rem;">Canale</th>
        <th style="padding:.75rem 1rem;">Stato</th>
        <th style="padding:.75rem 1rem;">Autore</th>
        <th style="padding:.75rem 1rem;">Revisore</th>
        <th style="padding:.75rem 1rem;">Creata</th>
      </tr>
    </thead>
    <tbody>
      @foreach($drafts as $draft)
      <tr style="border-bottom:1px solid #f3f4f6;">
        <td style="padding:.75rem 1rem;">
          <a href="{{ route('admin.content-distribution-drafts.show', $draft) }}">{{ $draft->article->title }}</a>
        </td>
        <td style="padding:.75rem 1rem;">{{ $channelOptions[$draft->channel] ?? $draft->channel }}</td>
        <td style="padding:.75rem 1rem;">
          <span class="status">{{ $statusOptions[$draft->status] ?? $draft->status }}</span>
        </td>
        <td style="padding:.75rem 1rem;">{{ $draft->createdBy?->name ?? '—' }}</td>
        <td style="padding:.75rem 1rem;">{{ $draft->reviewedBy?->name ?? '—' }}</td>
        <td style="padding:.75rem 1rem;">{{ $draft->created_at->toDateString() }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endif

@endsection
