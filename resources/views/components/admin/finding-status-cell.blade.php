@props(['domain', 'findingKey', 'status', 'statusOptions', 'reason' => null])

<form method="POST" action="{{ route('admin.public-health.update-status') }}">
  @csrf
  <input type="hidden" name="domain" value="{{ $domain }}">
  <input type="hidden" name="finding_key" value="{{ $findingKey }}">
  <label class="sr-only" for="finding-status-{{ Str::slug($findingKey) }}">Stato per {{ $findingKey }}</label>
  <select id="finding-status-{{ Str::slug($findingKey) }}" name="status" class="form-select">
    @foreach($statusOptions as $value => $label)
      <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
    @endforeach
  </select>
  <label class="sr-only" for="finding-reason-{{ Str::slug($findingKey) }}">Motivazione della presa in carico o esclusione</label>
  <input id="finding-reason-{{ Str::slug($findingKey) }}" name="reason" class="form-control" value="{{ $reason }}" maxlength="2000" placeholder="Motivazione (facoltativa)">
  <button type="submit" class="btn btn-sm btn-outline-secondary">Salva triage</button>
</form>
