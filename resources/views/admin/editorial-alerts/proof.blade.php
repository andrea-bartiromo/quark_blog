<ul>
  @foreach($proof as $line)
    <li>
      @if(isset($line['url']))
        <a href="{{ $line['url'] }}" data-dialog-jump>{{ $line['text'] }}</a>
      @else
        {{ $line['text'] }}
      @endif
    </li>
  @endforeach
</ul>
