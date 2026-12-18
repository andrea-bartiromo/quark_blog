<section class="article-data-exercise one-sensor-exercise" aria-labelledby="one-sensor-exercise-title" data-interactive-id="one-sensor">
    <h3 id="one-sensor-exercise-title">Hai un solo sensore. Dove lo metti?</h3>
    <p class="article-data-exercise__intro">Sono le 16 di un pomeriggio d’estate. Hai un solo sensore e vuoi misurare la temperatura dell’aria in un quartiere immaginario. Dove lo metteresti per descrivere l’aria intorno a chi aspetta l’autobus?</p>
    <p>Nei tre scenari cambiamo soltanto il punto di misura. Usiamo lo stesso sensore schermato dal sole diretto, alla stessa altezza e alla stessa ora.</p>

    <fieldset class="article-data-exercise__choices" data-interactive-start-on-change>
        <legend>Scegli dove mettere il sensore</legend>

        <input type="radio" name="one-sensor-location" id="one-sensor-piazza"
            class="article-data-exercise__choice--0" aria-controls="one-sensor-risultato-piazza">
        <label for="one-sensor-piazza">Piazza</label>

        <input type="radio" name="one-sensor-location" id="one-sensor-strada"
            class="article-data-exercise__choice--1" aria-controls="one-sensor-risultato-strada">
        <label for="one-sensor-strada">Strada tra i palazzi</label>

        <input type="radio" name="one-sensor-location" id="one-sensor-parco"
            class="article-data-exercise__choice--2" aria-controls="one-sensor-risultato-parco">
        <label for="one-sensor-parco">Parco alberato</label>

        <section id="one-sensor-risultato-piazza" aria-labelledby="one-sensor-titolo-piazza" tabindex="0"
            class="one-sensor-exercise__location article-data-exercise__result article-data-exercise__result--0">
            <h4 id="one-sensor-titolo-piazza">La piazza pavimentata vicino alla fermata</h4>
            <dl>
                <dt>Che cosa osservi</dt>
                <dd>La temperatura dell’aria vicino alla fermata, in una piazza aperta con poca ombra.</dd>
                <dt>Che cosa resta fuori</dt>
                <dd>Il sentiero sotto gli alberi e la strada tra i palazzi. Anche altre fermate del quartiere possono avere condizioni diverse.</dd>
            </dl>
        </section>

        <section id="one-sensor-risultato-strada" aria-labelledby="one-sensor-titolo-strada" tabindex="0"
            class="one-sensor-exercise__location article-data-exercise__result article-data-exercise__result--1">
            <h4 id="one-sensor-titolo-strada">La strada tra i palazzi</h4>
            <dl>
                <dt>Che cosa osservi</dt>
                <dd>La temperatura dell’aria lungo un tratto di marciapiede dove gli edifici, a quell’ora, fanno ombra.</dd>
                <dt>Che cosa resta fuori</dt>
                <dd>L’aria vicino alla fermata nella piazza aperta e quella sotto gli alberi nel parco.</dd>
            </dl>
        </section>

        <section id="one-sensor-risultato-parco" aria-labelledby="one-sensor-titolo-parco" tabindex="0"
            class="one-sensor-exercise__location article-data-exercise__result article-data-exercise__result--2">
            <h4 id="one-sensor-titolo-parco">Il parco alberato</h4>
            <dl>
                <dt>Che cosa osservi</dt>
                <dd>La temperatura dell’aria lungo un vialetto sotto la chioma degli alberi.</dd>
                <dt>Che cosa resta fuori</dt>
                <dd>Le condizioni a bordo strada, nelle piazze pavimentate e nelle parti del parco esposte al sole.</dd>
            </dl>
        </section>
    </fieldset>

    <details data-interactive-result-on-open>
        <summary>Perché conta il punto di misura?</summary>
        <p>Per descrivere l’aria alla fermata, la piazza è il punto più pertinente. Se volessi descrivere l’aria lungo il vialetto alberato, sceglieresti il parco. Con un solo punto puoi riferire come sono le condizioni lì e a quell’ora. Per confrontare le tre zone servono letture in più punti, raccolte in condizioni comparabili.</p>
    </details>

    <h4>Fonti</h4>
    <ul>
      <li><a href="https://www.epa.gov/heatislands/measuring-heat-islands">US EPA, Measuring Heat Islands</a></li>
      <li><a href="https://urban-climate.org/wp-content/uploads/2023/10/WMO_2023_1292_en.pdf#page=42">Organizzazione meteorologica mondiale, guida alla misura dell’isola di calore urbana, § 5.4.2 (PDF)</a></li>
    </ul>
</section>
