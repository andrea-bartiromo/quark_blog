<section class="article-data-exercise zero-axis" aria-labelledby="zero-axis-title" data-interactive-id="zero-axis">
    <h3 id="zero-axis-title">Lo zero sull’asse</h3>
    <fieldset class="article-data-exercise__choices" data-interactive-start-on-change>
        <legend>Scegli da dove parte l’asse verticale</legend>
        <input class="article-data-exercise__choice--0" type="radio" name="zero-axis-scale" id="zero-axis-from-zero" aria-controls="zero-axis-zero-view" checked>
        <label for="zero-axis-from-zero">Da 0 kWh</label>
        <input class="article-data-exercise__choice--1" type="radio" name="zero-axis-scale" id="zero-axis-from-48" aria-controls="zero-axis-cropped-view">
        <label for="zero-axis-from-48">Da 48 kWh</label>

        <figure id="zero-axis-zero-view" class="article-data-exercise__result article-data-exercise__result--0">
          <div aria-hidden="true">
            <div class="zero-axis__plot">
              <div class="zero-axis__tick" style="--pos:0%"><span>0</span></div>
              <div class="zero-axis__tick" style="--pos:25%"><span>15</span></div>
              <div class="zero-axis__tick" style="--pos:50%"><span>30</span></div>
              <div class="zero-axis__tick" style="--pos:75%"><span>45</span></div>
              <div class="zero-axis__tick" style="--pos:100%"><span>60</span></div>
              <div class="zero-axis__bars">
                <div class="zero-axis__bar" data-value="50" style="--bar-height:83.333333%"><strong>50</strong></div>
                <div class="zero-axis__bar" data-value="54" style="--bar-height:90%"><strong>54</strong></div>
              </div>
            </div>
            <div class="zero-axis__labels"><span>Lunedì</span><span>Martedì</span></div>
          </div>
          <figcaption><strong>Asse da 0 a 60 kWh.</strong> Lunedì 50 kWh, martedì 54 kWh.</figcaption>
        </figure>

        <figure id="zero-axis-cropped-view" class="article-data-exercise__result article-data-exercise__result--1">
          <div aria-hidden="true">
            <div class="zero-axis__plot">
              <div class="zero-axis__tick" style="--pos:0%"><span>48</span></div>
              <div class="zero-axis__tick" style="--pos:25%"><span>51</span></div>
              <div class="zero-axis__tick" style="--pos:50%"><span>54</span></div>
              <div class="zero-axis__tick" style="--pos:75%"><span>57</span></div>
              <div class="zero-axis__tick" style="--pos:100%"><span>60</span></div>
              <div class="zero-axis__bars">
                <div class="zero-axis__bar" data-value="50" style="--bar-height:16.666667%"><strong>50</strong></div>
                <div class="zero-axis__bar" data-value="54" style="--bar-height:50%"><strong>54</strong></div>
              </div>
            </div>
            <div class="zero-axis__labels"><span>Lunedì</span><span>Martedì</span></div>
          </div>
          <figcaption><strong>Esempio di asse tagliato, da 48 a 60 kWh.</strong> Lunedì 50 kWh, martedì 54 kWh.</figcaption>
        </figure>
    </fieldset>

    <p><strong>I valori sono cambiati o è cambiato il modo in cui li vediamo?</strong></p>
    <details data-interactive-result-on-open>
      <summary>Mostra la spiegazione</summary>
      <p>Il consumo aumenta di 4 kWh in entrambe le viste, pari all’8% rispetto a lunedì. Con l’asse che parte da 48, le parti visibili delle colonne misurano 2 e 6 kWh. Per questo la seconda sembra tre volte la prima, anche se il consumo effettivo è passato da 50 a 54 kWh. Per confrontare i totali con le colonne, fai partire l’asse da zero.</p>
    </details>

    <div class="kairus-table-scroll">
        <table>
            <caption>Consumi elettrici della sala studio, dati fittizi</caption>
            <thead><tr><th scope="col">Giorno</th><th scope="col">Consumo (kWh)</th></tr></thead>
            <tbody>
                <tr><th scope="row">Lunedì</th><td>50</td></tr>
                <tr><th scope="row">Martedì</th><td>54</td></tr>
            </tbody>
        </table>
    </div>

    <p>Fonte: <a href="https://service-manual.ons.gov.uk/data-visualisation/guidance/axes-and-gridlines">Office for National Statistics, guida agli assi e alle griglie</a>.</p>
</section>
