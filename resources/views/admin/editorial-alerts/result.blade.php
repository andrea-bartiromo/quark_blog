@extends('layouts.admin')
@section('title', 'Esito delle correzioni')
@section('content')
<h1>Esito delle correzioni editoriali</h1>
<p><a href="{{ route('admin.editorial-alerts.index') }}">Torna agli avvisi editoriali</a></p>
<div class="editorial-alert-table">
  <table class="admin-table">
    <thead><tr><th>Rilievo</th><th>Esito</th><th>Azione</th></tr></thead>
    <tbody>
      @foreach($results as $result)
        <tr>
          <th scope="row">{{ $result['title'] }}</th>
          <td>{{ $result['outcome'] }}</td>
          <td>
            @if($result['open'])
              <a href="{{ route('admin.editorial-alerts.preview', ['alert' => $result['id']]) }}">Riapri l’anteprima</a>
            @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection
