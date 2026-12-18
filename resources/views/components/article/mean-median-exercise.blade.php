<section class="article-data-exercise mean-median" aria-labelledby="mean-median-title" data-interactive-id="mean-median">
    <h3 id="mean-median-title">La media nasconde qualcosa</h3>
    <p>Hai cinque rilevazioni dei tempi di attesa per ciascuna di due caffetterie. In entrambe la media è di 12 minuti. Se hai poco tempo, quale sceglieresti? Prima di rispondere, guarda come si distribuiscono le singole attese.</p>
    <figure>
      <figcaption>Tempi di attesa in minuti, su una scala da 0 a 36. Ogni punto corrisponde a una rilevazione. I dati sono fittizi.</figcaption>
      <div class="mean-median__chart">
        <h4>Caffetteria A</h4>
        <p class="mean-median__samples">10, 11, 12, 13 e 14 minuti</p>
        <div class="mean-median__plot" aria-hidden="true">
          <div class="mean-median__track">
            <span class="mean-median__point" style="--position:27.7778%"></span>
            <span class="mean-median__point" style="--position:30.5556%"></span>
            <span class="mean-median__point" style="--position:33.3333%"></span>
            <span class="mean-median__point" style="--position:36.1111%"></span>
            <span class="mean-median__point" style="--position:38.8889%"></span>
          </div>
          <div class="mean-median__ticks"><span>0</span><span>9</span><span>18</span><span>27</span><span>36</span></div>
        </div>
      </div>
      <div class="mean-median__chart">
        <h4>Caffetteria B</h4>
        <p class="mean-median__samples">5, 6, 7, 8 e 34 minuti</p>
        <div class="mean-median__plot" aria-hidden="true">
          <div class="mean-median__track">
            <span class="mean-median__point" style="--position:13.8889%"></span>
            <span class="mean-median__point" style="--position:16.6667%"></span>
            <span class="mean-median__point" style="--position:19.4444%"></span>
            <span class="mean-median__point" style="--position:22.2222%"></span>
            <span class="mean-median__point" style="--position:94.4444%"></span>
          </div>
          <div class="mean-median__ticks"><span>0</span><span>9</span><span>18</span><span>27</span><span>36</span></div>
        </div>
      </div>
    </figure>
    <details data-interactive-result-on-open>

      <summary>Confronta media e mediana</summary>
      <div class="mean-median__answer">
        <table class="mean-median__table">
          <caption>Riepilogo delle cinque rilevazioni per caffetteria</caption>
          <thead>
            <tr><th scope="col">Caffetteria</th><th scope="col">Media</th><th scope="col">Mediana</th><th scope="col">Min–max</th></tr>
          </thead>
          <tbody>
            <tr><th scope="row">A</th><td>12 min</td><td>12 min</td><td>10–14 min</td></tr>
            <tr><th scope="row">B</th><td>12 min</td><td>7 min</td><td>5–34 min</td></tr>
          </tbody>
        </table>
        <p><strong>La media</strong> è 12 minuti in entrambi i casi perché ogni serie somma 60 minuti in cinque rilevazioni. Nella caffetteria B, l’attesa di 34 minuti pesa abbastanza da portare la media sopra le altre quattro attese.</p>
        <p><strong>La mediana</strong> è il valore centrale delle cinque attese ordinate. Vale 12 minuti per A e 7 per B. Il grafico mostra anche quanto varia l’attesa. In questo campione B è stata più rapida in quattro rilevazioni su cinque, mentre A è stata più regolare.</p>
      </div>
    </details>
</section>
