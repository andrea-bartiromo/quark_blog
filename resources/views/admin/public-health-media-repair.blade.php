@extends('layouts.admin')
@section('title', 'Anteprima correzioni Media')
@section('content')
<div class="admin-topbar">
    <h1 class="admin-page-title">Anteprima correzioni Media</h1>
</div>

<p><a href="{{ route('admin.public-health') }}">Torna a Salute pubblica</a></p>

@if($errors->any())
    <p role="alert">{{ $errors->first() }}</p>
@endif

@if($plan === [])
    <p>Nessun campo può essere compilato dai dati della copertina associata.</p>
@else
    <p>Verranno compilati solo i campi vuoti delle schede Media elencate.</p>
    @php($fieldLabels = [
        'alt_text' => 'Testo alternativo', 'credit' => 'Credito',
        'source' => 'Fonte', 'source_url' => 'URL della fonte',
    ])
    @foreach($plan as $row)
        <section class="admin-card" style="margin-bottom:1rem;">
            <h2>{{ $row['media']->filename }}</h2>
            <p>Copertina dell’articolo «{{ $row['article_title'] }}»</p>
            <dl>
                @foreach($row['changes'] as $field => $value)
                    <dt>{{ $fieldLabels[$field] }}</dt>
                    <dd>{{ $value }}</dd>
                @endforeach
            </dl>
        </section>
    @endforeach
    <form method="post" action="{{ route('admin.public-health.media-repair.apply') }}">
        @csrf
        @if($mediaId !== null)
            <input type="hidden" name="media" value="{{ $mediaId }}">
        @endif
        <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
        <button type="submit">Conferma e applica</button>
    </form>
@endif
@endsection
