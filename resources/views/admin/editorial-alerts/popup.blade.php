@php
  $query = \App\Models\EditorialAlert::unseenBy(auth()->user());
  $unseen = $query->count();
  $single = $unseen === 1 ? $query->first() : null;
@endphp

@if($unseen > 0)
  @php($acknowledgement = $single ? ['revision' => $single->revision] : ['up_to' => now()->toDateTimeString()])
  <button type="button" class="btn btn--secondary btn--sm admin-alert-trigger" aria-haspopup="dialog"
          data-dialog-open="editorial-alert-dialog" data-dialog-auto>
    Avvisi editoriali ({{ $unseen }})
  </button>
  <x-admin.dialog id="editorial-alert-dialog" :title="$single ? 'Nuovo avviso editoriale' : 'Nuovi avvisi editoriali'">
    @if($single)
      <h3>{{ $single->finding['title'] }}</h3>
      <p>{{ $single->finding['reason'] }}</p>
      @include('admin.editorial-alerts.proof', ['proof' => $single->finding['proof']])
      <p>{{ $single->finding['action'] }}</p>
    @else
      <p>{{ $unseen }} rilievi verificati richiedono attenzione. L’anteprima mostra le azioni proposte e le voci da rivedere a mano.</p>
    @endif
    <div class="admin-dialog__actions">
      @if(! $single)
        <a class="btn btn--primary btn--sm" href="{{ route('admin.editorial-alerts.preview') }}">Rivedi e correggi in blocco</a>
      @else
        @if($single->finding['changes'] !== [])
          <a class="btn btn--primary btn--sm" href="{{ route('admin.editorial-alerts.preview', ['alert' => $single->id]) }}">Correggi automaticamente</a>
        @endif
        <form method="POST" action="{{ route('admin.editorial-alerts.manual', $single) }}">
          @csrf
          <button type="submit" class="btn btn--secondary btn--sm">Correggi manualmente</button>
        </form>
      @endif
      <form method="POST" action="{{ route('admin.editorial-alerts.defer') }}" data-dialog-receipt="{{ route('admin.editorial-alerts.seen') }}">
        @csrf
        @foreach($acknowledgement as $key => $value)
          <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <button type="submit" class="btn btn--secondary btn--sm">Rivedi più tardi</button>
      </form>
    </div>
  </x-admin.dialog>
@endif
