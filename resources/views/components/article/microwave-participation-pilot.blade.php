<section class="microwave-pilot" data-microwave-pilot aria-labelledby="microwave-pilot-title">
  <div class="microwave-pilot__intro" data-pilot-intro>
    <p class="microwave-pilot__eyebrow">Pilot partecipativo</p>
    <h2 id="microwave-pilot-title">Secondo te cosa succede?</h2>
    <p>Usiamo il microonde quasi senza pensarci. Ma sapremmo prevedere come scalda davvero?</p>
    <p>Tre domande, circa due minuti. Scegli una risposta prima di leggere la spiegazione. Puoi anche saltare direttamente all’articolo.</p>
    <div class="microwave-pilot__actions">
      <button type="button" class="microwave-pilot__button microwave-pilot__button--primary kairus-focusable" data-pilot-start>Inizia</button>
      <a class="microwave-pilot__skip kairus-focusable" href="#microwave-pilot-resume" data-pilot-skip>Salta alla lettura</a>
    </div>
  </div>

  <div class="microwave-pilot__questions" data-pilot-questions>
    @php
      $questions = [
        [
          'question' => 'Un alimento molto spesso si scalda necessariamente prima al centro?',
          'options' => [
            'Sì: le microonde attraversano gli strati esterni e raggiungono direttamente il centro.',
            'No: penetrano per una profondità limitata e il calore si trasferisce anche tra zone dell’alimento.',
            'Sì, purché il piatto ruoti.',
          ],
          'correct' => 1,
          'explanation' => 'Le microonde possono depositare energia sotto la superficie, ma non raggiungono liberamente qualsiasi profondità. Negli alimenti spessi, il centro può scaldarsi soprattutto grazie al calore che arriva dalle zone circostanti. Non esiste una regola generale secondo cui il microonde cuoce “da dentro verso fuori”.',
          'source' => ['FDA — Microwave Ovens', 'https://www.fda.gov/radiation-emitting-products/resources-you-radiation-emitting-products/microwave-ovens'],
        ],
        [
          'question' => 'Il piatto gira, ma un boccone è bollente e quello accanto è tiepido. Quale spiegazione è più completa?',
          'options' => [
            'La rotazione rende uniforme l’energia: se ci sono differenze, il forno è necessariamente guasto.',
            'Le microonde scaldano soltanto gli ingredienti liquidi.',
            'Il campo nel forno e le proprietà del cibo non sono uniformi; la rotazione attenua le differenze senza eliminarle.',
          ],
          'correct' => 2,
          'explanation' => 'Nella cavità del forno l’energia non si distribuisce allo stesso modo ovunque. Inoltre, composizione, forma e spessore dell’alimento influenzano l’assorbimento e il trasferimento di calore. Il piatto rotante aiuta, ma non garantisce una temperatura identica in ogni punto.',
          'source' => ['Virginia Tech — How is Microwave Technology Used to Process Foods?', 'https://www.vt.edu/content/pubs_ext_vt_edu/en/FST/FST-324/FST-324.html'],
        ],
        [
          'question' => 'Il magnetron ha smesso di produrre microonde. Perché una zona più fredda del cibo può continuare a scaldarsi?',
          'options' => [
            'Riceve calore dalle zone più calde dell’alimento.',
            'Le microonde restano intrappolate nel cibo per alcuni minuti.',
            'Il cibo è diventato una piccola sorgente radioattiva.',
          ],
          'correct' => 0,
          'explanation' => 'L’energia assorbita è stata trasformata in calore. Anche dopo lo spegnimento, questo può trasferirsi dalle zone più calde a quelle più fredde. Non sono microonde rimaste nel cibo, e il riscaldamento non lo rende radioattivo.',
          'source' => ['Health Canada — Microwave ovens', 'https://www.canada.ca/en/health-canada/services/health-risks-safety/radiation/everyday-things-emit-radiation/microwave-ovens.html'],
        ],
      ];
    @endphp

    @foreach($questions as $index => $question)
      <section class="microwave-pilot__question" data-pilot-question data-index="{{ $index }}">
        <p class="microwave-pilot__progress">Domanda {{ $index + 1 }} di {{ count($questions) }}</p>
        <fieldset>
          <legend>{{ $question['question'] }}</legend>
          @foreach($question['options'] as $optionIndex => $option)
            <label class="microwave-pilot__option">
              <input type="radio" name="microwave-question-{{ $index }}" value="{{ $optionIndex }}" data-correct="{{ $optionIndex === $question['correct'] ? 'true' : 'false' }}">
              <span>{{ chr(65 + $optionIndex) }}. {{ $option }}</span>
            </label>
          @endforeach
        </fieldset>
        <p class="microwave-pilot__validation" data-pilot-validation aria-live="polite"></p>
        <button type="button" class="microwave-pilot__button microwave-pilot__button--primary kairus-focusable" data-pilot-confirm disabled>Conferma risposta</button>
        <div class="microwave-pilot__feedback" data-pilot-feedback hidden aria-live="polite" tabindex="-1">
          <p data-pilot-result></p>
          <p><strong>Risposta corretta: {{ chr(65 + $question['correct']) }}.</strong> {{ $question['options'][$question['correct']] }}</p>
          <p>{{ $question['explanation'] }}</p>
          <p class="microwave-pilot__source">Fonte: <a class="kairus-focusable" href="{{ $question['source'][1] }}" target="_blank" rel="noopener noreferrer">{{ $question['source'][0] }}</a></p>
          @if($index + 1 < count($questions))
            <button type="button" class="microwave-pilot__button kairus-focusable" data-pilot-next>Continua</button>
          @endif
        </div>
        <noscript>
          <details class="microwave-pilot__noscript">
            <summary>Mostra risposta e spiegazione</summary>
            <p><strong>Risposta corretta: {{ chr(65 + $question['correct']) }}.</strong> {{ $question['options'][$question['correct']] }}</p>
            <p>{{ $question['explanation'] }}</p>
            <p>Fonte: <a href="{{ $question['source'][1] }}" target="_blank" rel="noopener noreferrer">{{ $question['source'][0] }}</a></p>
          </details>
        </noscript>
      </section>
    @endforeach

    <section class="microwave-pilot__closing" data-pilot-closing hidden tabindex="-1">
      <p class="microwave-pilot__eyebrow">Una cosa da portare con te</p>
      <p>Scaldare un alimento significa trasferire energia: conta dove viene assorbita e come si redistribuisce. Il suono del timer non racconta tutta la storia.</p>
      <div class="microwave-pilot__actions">
        <a class="microwave-pilot__button microwave-pilot__button--primary kairus-focusable" href="#microwave-pilot-resume" data-pilot-resume>Continua la lettura: scopri che cosa accade dentro il forno</a>
        <button type="button" class="microwave-pilot__button kairus-focusable" data-pilot-restart>Riprova</button>
      </div>
    </section>
  </div>
</section>
<div id="microwave-pilot-resume" class="microwave-pilot__resume" tabindex="-1"></div>
