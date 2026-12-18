<section class="article-data-exercise tree-scale" aria-labelledby="tree-scale-title" data-interactive-id="tree-cover-scale">
    <h3 id="tree-scale-title">Dove cambia il quadro</h3>
    <p>Un rapporto dice che le chiome degli alberi coprono il 35% della regione. Se vuoi capire quanto è alberato il tuo quartiere, quale scala scegli?</p>
    <p>La copertura arborea è la percentuale di superficie coperta dalle chiome, viste dall’alto. I dati sono fittizi. Il quartiere è dentro la città e la città è dentro la regione.</p>

    <fieldset class="article-data-exercise__choices" data-interactive-start-on-change>
      <legend>Scegli il territorio</legend>
      <input class="article-data-exercise__choice--0" id="tree-scale-quartiere" type="radio" name="tree-scale-territory" value="quartiere" aria-controls="tree-scale-result-quartiere" checked>
      <label for="tree-scale-quartiere">Quartiere</label>
      <input class="article-data-exercise__choice--1" id="tree-scale-citta" type="radio" name="tree-scale-territory" value="citta" aria-controls="tree-scale-result-citta">
      <label for="tree-scale-citta">Città</label>
      <input class="article-data-exercise__choice--2" id="tree-scale-regione" type="radio" name="tree-scale-territory" value="regione" aria-controls="tree-scale-result-regione">
      <label for="tree-scale-regione">Regione</label>

      <section class="article-data-exercise__result article-data-exercise__result--0" id="tree-scale-result-quartiere" aria-labelledby="tree-scale-heading-quartiere">
        <h4 id="tree-scale-heading-quartiere">Quartiere · 8% di copertura</h4>
        <figure>
          <div class="tree-scale__bar" aria-hidden="true"><div class="tree-scale__fill" style="--coverage: 8%"></div></div>
          <figcaption>8 ettari coperti dalle chiome su 100 ettari di superficie.</figcaption>
        </figure>
        <p>Questo dato descrive il quartiere. Da solo non dice in quali strade o piazze trovi gli alberi.</p>
      </section>
      <section class="article-data-exercise__result article-data-exercise__result--1" id="tree-scale-result-citta" aria-labelledby="tree-scale-heading-citta">
        <h4 id="tree-scale-heading-citta">Città · 24% di copertura</h4>
        <figure>
          <div class="tree-scale__bar" aria-hidden="true"><div class="tree-scale__fill" style="--coverage: 24%"></div></div>
          <figcaption>240 ettari coperti dalle chiome su 1.000 ettari di superficie.</figcaption>
        </figure>
        <p>Il dato comprende il quartiere e il resto della città. Non significa che ogni quartiere abbia il 24% di copertura.</p>
      </section>
      <section class="article-data-exercise__result article-data-exercise__result--2" id="tree-scale-result-regione" aria-labelledby="tree-scale-heading-regione">
        <h4 id="tree-scale-heading-regione">Regione · 35% di copertura</h4>
        <figure>
          <div class="tree-scale__bar" aria-hidden="true"><div class="tree-scale__fill" style="--coverage: 35%"></div></div>
          <figcaption>3.500 ettari coperti dalle chiome su 10.000 ettari di superficie.</figcaption>
        </figure>
        <p>Il dato comprende la città e le aree esterne, che possono includere boschi o terreni agricoli. Riassume l’intera regione.</p>
      </section>
    </fieldset>

    <details data-interactive-result-on-open>
      <summary>Confronta le tre scale</summary>
      <div class="kairus-table-scroll">
        <table class="tree-scale__table">
          <caption>Superficie delle chiome per territorio</caption>
          <thead>
            <tr><th scope="col">Territorio</th><th scope="col">Chiome (ha)</th><th scope="col">Area (ha)</th><th scope="col">Copertura</th></tr>
          </thead>
          <tbody>
            <tr><th scope="row">Quartiere</th><td>8</td><td>100</td><td>8%</td></tr>
            <tr><th scope="row">Città</th><td>240</td><td>1.000</td><td>24%</td></tr>
            <tr><th scope="row">Regione</th><td>3.500</td><td>10.000</td><td>35%</td></tr>
          </tbody>
        </table>
      </div>
      <p>Per confrontare i quartieri, servono dati a scala di quartiere. Per cercare ombra lungo un tragitto, servono anche informazioni su dove si trovano le chiome. I tre territori si sovrappongono, quindi le superfici della tabella non vanno sommate.</p>
    </details>
</section>
