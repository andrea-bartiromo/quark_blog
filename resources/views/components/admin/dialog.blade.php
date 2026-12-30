@props(['id', 'title'])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class('admin-dialog') }}>
  <h2 id="{{ $id }}-title" tabindex="-1" data-dialog-heading>{{ $title }}</h2>
  {{ $slot }}
</dialog>
