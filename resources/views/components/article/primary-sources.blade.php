@props([
    'sources' => [],
    'supplementary' => false,
])

@if(!empty($sources))
<section class="article-premium__panel kairus-primary-sources article-primary-sources" aria-labelledby="article-primary-sources-heading">
  <h3 id="article-primary-sources-heading">{{ $supplementary ? 'Riferimenti aggiuntivi' : 'Fonti primarie' }}</h3>
  <ul class="article-primary-sources__list">
    @foreach($sources as $source)
      <li>
        @if($source['type'] === 'link')
          <a href="{{ $source['url'] }}" target="_blank" rel="nofollow noopener noreferrer" class="kairus-focusable">{{ $source['text'] }}</a>
          <span class="sr-only">(fonte esterna, apre in una nuova scheda)</span>
        @else
          {{ $source['text'] }}
        @endif
      </li>
    @endforeach
  </ul>
</section>
@endif
