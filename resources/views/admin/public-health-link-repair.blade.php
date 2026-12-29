@extends('layouts.admin')
@section('title', 'Anteprima correzioni collegamenti')
@section('content')
<div class="admin-topbar"><h1 class="admin-page-title">Anteprima correzioni collegamenti</h1></div>
<p><a href="{{ route('admin.public-health') }}">Torna a Salute pubblica</a></p>
<section class="admin-card">
  <h2>Azioni applicabili · {{ count($plans) }}</h2>
  @if($plans === [])
    <p>Nessun intervento verificato da applicare.</p>
  @else
    <table class="admin-table">
      <thead><tr><th>Intervento</th><th>Riferimento</th><th>Destinazione</th><th>Prova</th></tr></thead>
      <tbody>
        @foreach($plans as $plan)
          <tr>
            <td>{{ $plan['kind'] === 'redirect' ? 'Redirect 301' : 'Sostituzione nel corpo' }}</td>
            <td><code>{{ $plan['path'] }}</code> @if($plan['source']) da <code>{{ $plan['source'] }}</code> @endif</td>
            <td><code>{{ $plan['after'] ?? $plan['target'] }}</code></td>
            <td>{{ $plan['proof'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <form method="POST" action="{{ route('admin.public-health.link-repair.apply') }}">
      @csrf
      <input type="hidden" name="batch" value="{{ $batch }}">
      <button type="submit" class="btn-primary">Conferma correzioni</button>
    </form>
  @endif
  @error('batch') <p role="alert">{{ $message }}</p> @enderror
</section>
@endsection
