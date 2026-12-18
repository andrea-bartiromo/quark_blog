<section class="time-dilation-simulator" aria-labelledby="time-dilation-title" data-interactive-id="time-dilation">
  <h2 id="time-dilation-title">Quanto tempo passa?</h2>
  <p class="time-dilation-simulator__intro">Nel sistema di riferimento dell’osservatore trascorrono sempre <strong>10 secondi</strong>. Cambia la velocità relativa. Il risultato indica il <strong>tempo proprio segnato dall’orologio in moto</strong> tra gli stessi due eventi.</p>
  <div data-time-dilation-controls hidden>
  <label for="time-dilation-speed">Velocità relativa (% della velocità della luce)</label>
  <input id="time-dilation-speed" type="range" min="0" max="99" step="1" value="60">
  <output data-time-dilation-result aria-live="polite" aria-atomic="true" for="time-dilation-speed">Tempo proprio dell’orologio in moto al 60% di c: 8,00 secondi</output>
  </div>
  <div class="time-dilation-simulator__table">
  <h3>Valori di riferimento</h3>
  <table aria-label="Tempo misurato dall’orologio in movimento">
  <thead><tr><th scope="col">Velocità relativa</th><th scope="col">Tempo misurato</th></tr></thead>
  <tbody><tr><td>0%</td><td>10,00 s</td></tr><tr><td>60%</td><td>8,00 s</td></tr><tr><td>80%</td><td>6,00 s</td></tr><tr><td>99%</td><td>1,41 s</td></tr></tbody>
  </table>
  </div>
  <h3>Come leggere il risultato</h3>
  <p>Confrontiamo due eventi sulla traiettoria dell’orologio in movimento. Nel riferimento dell’osservatore sono separati da 10 secondi. Il tempo misurato dall’orologio è 10 s × √(1 − (v/c)²), dove v è la velocità relativa e c quella della luce nel vuoto. Il modello assume moto rettilineo uniforme e trascura la gravità.</p>
</section>
