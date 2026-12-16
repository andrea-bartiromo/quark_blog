{{--
    Cantiere D — Home + Percorsi Visual Adoption (Prompt 45-50). Il Prompt
    46 chiede esplicitamente page-shell + section-heading (non form-shell,
    che imporrebbe un contenitore a riquadro incoerente con questa banda
    orizzontale sottile).
--}}
<div class="container container--wide kairus-page-shell">
  <section class="home-newsletter-band kairus-newsletter-band">
    <div class="home-newsletter-band__icon" aria-hidden="true">✉</div>
    <x-kairus.section-heading
      eyebrow="Newsletter intelligence"
      title="La settimana scientifica, filtrata dalla redazione."
      description="Gli invii della newsletter sono temporaneamente sospesi. Puoi comunque iscriverti. Per completare l’iscrizione, apri l’email di Kairus e clicca su «Conferma l’iscrizione». Se non la trovi nella Posta in arrivo, controlla anche Spam."
    />
    <form action="{{ route('newsletter.subscribe') }}" method="POST" style="flex-wrap:wrap;">
      @csrf
      <input type="hidden" name="source" value="homepage">
      <label class="sr-only" for="home-newsletter-email">La tua email</label>
      <input id="home-newsletter-email" type="email" name="email" placeholder="La tua email" required autocomplete="email" class="kairus-focusable">
      <button type="submit" class="kairus-focusable">Iscriviti gratis</button>
      <button type="submit" formaction="{{ route('newsletter.resend-confirmation') }}" class="kairus-focusable"
              style="flex:0 0 100%;background:transparent;color:inherit;border:0;text-decoration:underline;box-shadow:none;">
        Richiedi una nuova conferma
      </button>
    </form>
  </section>
</div>
