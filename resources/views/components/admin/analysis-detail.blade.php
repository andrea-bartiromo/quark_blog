@props(['label' => 'Dettaglio', 'action' => null, 'actionLabel' => 'Apri la correzione'])

<details>
    <summary style="cursor:pointer;">{{ $label }}</summary>
    <div>{{ $slot }}</div>
    @if($action)
        <p><a href="{{ $action }}">{{ $actionLabel }}</a></p>
    @endif
</details>
