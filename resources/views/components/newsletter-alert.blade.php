@if(session('newsletter_resend'))
  <div id="newsletter-alert" class="newsletter-alert newsletter-alert--success" role="status" tabindex="-1">
    <strong>Richiesta ricevuta.</strong> Se l’indirizzo è in attesa di conferma e il reinvio è disponibile, riceverai una nuova email.
    Controlla la Posta in arrivo e la cartella Spam.
  </div>
@elseif(request('newsletter') === 'ok')
  <div id="newsletter-alert" class="newsletter-alert newsletter-alert--success" role="status" tabindex="-1">
    <strong>Ti manca un passaggio: conferma la tua email</strong> Apri l’email di Kairus e clicca su «Conferma l’iscrizione».
    Se non la trovi nella Posta in arrivo, controlla anche Spam.
  </div>
@elseif(isset($errors) && $errors->has('email'))
  <div id="newsletter-alert" class="newsletter-alert newsletter-alert--error">
    ❌ {{ $errors->first('email') }}
  </div>
@endif
