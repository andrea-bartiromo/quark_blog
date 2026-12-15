@if(request('newsletter') === 'ok')
  <div id="newsletter-alert" class="newsletter-alert newsletter-alert--success" role="status" tabindex="-1">
    <strong>Iscrizione ricevuta.</strong> Apri l’email di Kairus e clicca su «Conferma l’iscrizione».
    Se non la trovi nella Posta in arrivo, controlla anche Spam.
  </div>
@endif

@if(isset($errors) && $errors->has('email'))
  <div id="newsletter-alert" class="newsletter-alert newsletter-alert--error">
    ❌ {{ $errors->first('email') }}
  </div>
@endif
