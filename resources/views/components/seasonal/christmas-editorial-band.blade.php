{{-- The public layout always includes this partial; only the resolved Christmas presentation emits markup. --}}
@if(($seasonalTheme['class'] ?? null) === 'seasonal-theme--christmas')
  <section class="seasonal-christmas-band" aria-labelledby="seasonal-christmas-title">
    <div class="container seasonal-christmas-band__inner">
      <span class="seasonal-christmas-band__sparkle" aria-hidden="true">✦</span>
      <div>
        <p class="seasonal-christmas-band__eyebrow">Kairus a dicembre</p>
        <h2 id="seasonal-christmas-title">Il Natale della curiosità</h2>
        <p>Le domande migliori restano accese: osserviamo, capiamo, scopriamo.</p>
      </div>
      <span class="seasonal-christmas-band__sparkle" aria-hidden="true">✦</span>
    </div>
  </section>
@endif
