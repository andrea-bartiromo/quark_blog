@if(isset($repairableLinks[$row['id']]))
  <p><a href="{{ route('admin.public-health.link-repair.preview', ['hit' => $row['id']]) }}">Risolvi problema</a></p>
@elseif($row['classification'] === \App\Services\PublicPages\NotFoundEvidence::VERIFIED)
  <p>
    @if(isset($row['target_article']))
      Correzione automatica indisponibile. Il controllo richiede una destinazione pubblica, un riferimento univoco o uno slug libero con storico verificato.
    @else
      Manca una prova che identifichi la destinazione corretta.
    @endif
  </p>
@endif
@if($row['source_article'])
  <p><a href="{{ route('admin.articles.edit', $row['source_article']).'#body' }}">Apri il corpo dell’articolo sorgente</a></p>
@elseif(isset($row['target_article']))
  <p><a href="{{ route('admin.articles.edit', $row['target_article']) }}">Apri l’articolo documentato</a></p>
@endif
