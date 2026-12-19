@props([
    'sources' => [],
    'supplementary' => false,
])

@if(!empty($sources))
<section class="article-premium__panel kairus-primary-sources article-primary-sources" aria-labelledby="article-primary-sources-heading">
  <h3 id="article-primary-sources-heading">{{ $supplementary ? 'Riferimenti aggiuntivi' : 'Fonti primarie' }}</h3>
  @foreach(collect($sources)->chunkWhile(fn ($source, $key, $chunk) => ($source['group'] ?? null) === ($chunk->last()['group'] ?? null)) as $group)
    @if(!empty($group->first()['group']))
      <h4>{{ $group->first()['group'] }}</h4>
    @endif
    <ul class="article-primary-sources__list">
      @foreach($group as $source)
        <li>
          @if(in_array($source['type'], ['link', 'citation'], true))
            <a href="{{ $source['url'] }}" target="_blank" rel="nofollow noopener noreferrer" class="kairus-focusable">{{ $source['text'] }}</a>
            <span class="sr-only">(fonte esterna, apre in una nuova scheda)</span>
          @else
            {{ $source['text'] }}
          @endif
          @if($source['type'] === 'citation')
            <br>{{ $source['note'] }}
            @if($source['alternate'])
              <br><a href="{{ $source['alternate']['url'] }}" target="_blank" rel="nofollow noopener noreferrer" class="kairus-focusable">{{ $source['alternate']['text'] }}</a>
              <span class="sr-only">(fonte esterna, apre in una nuova scheda)</span>
            @endif
          @endif
        </li>
      @endforeach
    </ul>
  @endforeach
</section>
@endif
