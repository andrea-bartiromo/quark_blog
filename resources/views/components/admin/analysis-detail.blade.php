@props(['label' => 'Dettaglio', 'action' => null, 'actionLabel' => 'Risolvi problema · intervento guidato'])

<details>
    <summary style="cursor:pointer;">{{ $label }}</summary>
    <div>{{ $slot }}</div>
    @if($action)
        <p>Apri il controllo o la scheda collegata per verificare e applicare la modifica.</p>
        <p><a href="{{ $action }}">{{ $actionLabel }}</a></p>
    @else
        <p>Per questo rilievo non è disponibile una correzione automatica. Usa l’indicazione qui sopra per decidere come intervenire.</p>
    @endif
</details>
