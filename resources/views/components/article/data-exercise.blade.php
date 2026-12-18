<section class="article-data-exercise" aria-labelledby="{{ $exercise['id'] }}-title" data-interactive-id="{{ $exercise['id'] }}">
    <h3 id="{{ $exercise['id'] }}-title">{{ $exercise['title'] }}</h3>
    <p>{{ $exercise['intro'] }}</p>

    <fieldset class="article-data-exercise__choices" data-interactive-start-on-change>
        <legend>{{ $exercise['legend'] }}</legend>
        @foreach($exercise['options'] as $option)
            <input id="{{ $exercise['id'] }}-option-{{ $loop->index }}"
                name="{{ $exercise['id'] }}-option"
                type="radio"
                class="article-data-exercise__choice--{{ $loop->index }}"
                @checked($loop->first)>
            <label for="{{ $exercise['id'] }}-option-{{ $loop->index }}">{{ $option['label'] }}</label>
        @endforeach

        @foreach($exercise['options'] as $option)
            <section class="article-data-exercise__result article-data-exercise__result--{{ $loop->index }}"
                aria-labelledby="{{ $exercise['id'] }}-result-{{ $loop->index }}">
                <h4 id="{{ $exercise['id'] }}-result-{{ $loop->index }}">{{ $option['heading'] }}</h4>
                <dl>
                    @foreach($option['values'] as $reading)
                        <div>
                            <dt>{{ $reading['label'] }}</dt>
                            <dd>
                                {{ $reading['value'] }}
                                @isset($reading['bar'])
                                    <div class="article-data-exercise__bar" style="--exercise-bar-width: {{ $reading['bar'] }}%" aria-hidden="true"></div>
                                @endisset
                            </dd>
                        </div>
                    @endforeach
                </dl>
                @isset($option['result'])
                    <p>{{ $option['result'] }}</p>
                @endisset
            </section>
        @endforeach
    </fieldset>

    <p><strong>{{ $exercise['question'] }}</strong></p>
    <details data-interactive-result-on-open>
        <summary>Mostra la spiegazione</summary>
        <p>{{ $exercise['explanation'] }}</p>
    </details>

    <div class="kairus-table-scroll">
        <table>
            <caption>Dati dell’esempio, interamente fittizi</caption>
            <thead>
                <tr>
                    @foreach($exercise['columns'] as $column)
                        <th scope="col">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($exercise['rows'] as $row)
                    <tr>
                        @foreach($row as $value)
                            @if($loop->first)
                                <th scope="row">{{ $value }}</th>
                            @else
                                <td>{{ $value }}</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
