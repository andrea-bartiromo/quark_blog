@push('scripts')
    <script defer src="{{ \App\Support\VersionedAsset::url('js/electricity-bill-exercise.js') }}"></script>
@endpush

<section class="article-data-exercise electricity-bill" data-electricity-bill aria-labelledby="electricity-bill-title" data-interactive-id="electricity-bill">
    <h3 id="electricity-bill-title">Controlla l’unità</h3>
    <p class="electricity-bill__intro">Un apparecchio da 2 kW acceso per mezz’ora e uno da 1 kW acceso per un’ora consumano la stessa energia? Cambia potenza e durata, poi osserva quali righe cambiano nella bolletta simulata.</p>
    <h4>Simula un utilizzo</h4>
    <div class="electricity-bill__options" hidden>
      <label for="electricity-bill-power">Potenza assorbita
        <select id="electricity-bill-power">
          <option value="500">0,5 kW</option>
          <option value="1000">1 kW</option>
          <option value="2000" selected>2 kW</option>
        </select>
      </label>
      <label for="electricity-bill-minutes">Durata
        <select id="electricity-bill-minutes">
          <option value="0">0 minuti</option>
          <option value="15">15 minuti</option>
          <option value="30" selected>30 minuti</option>
          <option value="60">1 ora</option>
          <option value="120">2 ore</option>
        </select>
      </label>
    </div>
    <noscript><p>I valori qui sotto mostrano l’esempio fisso di 2 kW per 30 minuti. Per ricalcolarli dal menu serve JavaScript.</p></noscript>
    <p class="electricity-bill__result" id="electricity-bill-result" role="status" aria-atomic="true">L’apparecchio aggiunge <strong>1 kWh</strong> ai consumi del mese, per <strong>0,25 €</strong> nella quota consumi.</p>

    <h4>Bolletta simulata</h4>
    <p class="electricity-bill__note">Periodo di un mese, con 120 kWh di consumi di base. Prezzi fittizi, senza imposte e altre voci.</p>
    <div class="electricity-bill__receipt">
      <dl class="electricity-bill__lines">
        <div class="electricity-bill__line">
          <dt>Quota consumi <span id="electricity-bill-usage-calculation">121 kWh × 0,25 €/kWh</span></dt>
          <dd id="electricity-bill-usage-cost">30,25 €</dd>
        </div>
        <div class="electricity-bill__line">
          <dt>Quota fissa mensile <span>1 mese × 8,00 €/mese</span></dt>
          <dd>8,00 €</dd>
        </div>
        <div class="electricity-bill__line">
          <dt>Quota potenza <span>1 mese × 3 kW × 2,00 € per kW al mese</span></dt>
          <dd>6,00 €</dd>
        </div>
      </dl>
      <p class="electricity-bill__subtotal"><span>Subtotale dell’esempio</span><strong id="electricity-bill-subtotal">44,25 €</strong></p>
    </div>
    <details>
      <summary>Perché cambiano solo i consumi?</summary>
      <p>L’energia si calcola moltiplicando la potenza assorbita per le ore di utilizzo, qui assunta costante. Perciò 2 kW × 0,5 ore e 1 kW × 1 ora danno entrambi 1 kWh. La quota potenza usa invece i 3 kW impegnati a contratto, che in questa simulazione sono fissi.</p>
    </details>
    <p class="electricity-bill__note"><a href="https://www.arera.it/bolletta/bolletta-dellelettricita/lo-scontrino-dellenergia">ARERA, come leggere lo Scontrino dell’energia</a></p>
</section>
