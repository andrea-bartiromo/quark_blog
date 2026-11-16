{{-- The resolver explicitly marks only the Christmas presentation for this band. --}}
@if(($seasonalTheme['editorial_band'] ?? false) === true)
  <section class="seasonal-christmas-band" aria-labelledby="seasonal-christmas-title">
    <div class="container seasonal-christmas-band__inner">
      <span class="seasonal-christmas-band__sparkle" aria-hidden="true">✦</span>
      <div>
        <p class="seasonal-christmas-band__eyebrow">Edizione di Natale</p>
        <h2 id="seasonal-christmas-title">Il Natale della curiosità</h2>
        <p>Le domande migliori restano accese: osserviamo, capiamo, scopriamo.</p>
      </div>
      <span class="seasonal-christmas-band__sparkle" aria-hidden="true">✦</span>
    </div>
  </section>
@endif
