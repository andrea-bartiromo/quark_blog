@extends('layouts.admin')
@section('title', 'Registro delle modifiche ai collegamenti')
@section('content')
<div class="admin-topbar"><h1 class="admin-page-title">Registro delle modifiche ai collegamenti</h1></div>
<p>
  <a href="{{ route('admin.public-health') }}">Torna a Salute pubblica</a>
  @if($batch) · <a href="{{ route('admin.public-health.link-repair.history') }}">Tutte le modifiche</a> @endif
</p>
<section class="admin-card">
  @if($repairs->isEmpty())
    <p>Nessuna correzione registrata.</p>
  @else
    <div style="overflow-x:auto">
      <table class="admin-table">
        <thead><tr><th>Data e attore</th><th>URL e modifica prevista</th><th>Prova</th><th>Esito della verifica</th></tr></thead>
        <tbody>
          @foreach($repairs as $repair)
            <tr>
              <td>{{ $repair->created_at->copy()->timezone('Europe/Rome')->format('d/m/Y H:i:s') }} · {{ $repair->user?->name ?? 'Account rimosso' }}</td>
              <td>
                <code>{{ $repair->details['path'] }}</code> → <code>{{ $repair->details['after'] ?? $repair->details['target'] }}</code>
                @if($repair->details['source']) <br>Corpo di <code>{{ $repair->details['source'] }}</code> @endif
              </td>
              <td>{{ $repair->details['proof'] }}</td>
              <td>
                <strong>{{ ['verified' => 'Verificato', 'pending' => 'In attesa di verifica', 'skipped' => 'Saltato'][$repair->outcome] }}</strong>
                <p>{{ $repair->details['result'] }}</p>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $repairs->links() }}
  @endif
</section>
@endsection
