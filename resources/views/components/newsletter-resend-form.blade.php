<details style="margin-top:12px;">
  <summary class="kairus-focusable" style="cursor:pointer;font-size:.875rem;text-decoration:underline;">
    Hai già richiesto l’iscrizione?
  </summary>
  <p style="margin:8px 0;font-size:.875rem;">
    Se aspetti la conferma, controlla anche Spam. Se hai già confermato, la tua iscrizione è completa.
  </p>
  <form method="POST" action="{{ route('newsletter.resend-confirmation') }}" style="display:grid;gap:8px;">
    @csrf
    <label for="{{ $resendInputId }}">Email usata per l’iscrizione</label>
    <input id="{{ $resendInputId }}" type="email" name="email" autocomplete="email" maxlength="150" required
           class="kairus-focusable"
           style="width:100%;padding:10px 12px;border:1px solid #94a3b8;border-radius:8px;color:#0f172a;background:#fff;">
    <button type="submit" class="kairus-focusable"
            style="justify-self:start;padding:8px 12px;border:1px solid currentColor;border-radius:8px;background:transparent;color:inherit;">
      Richiedi una nuova conferma
    </button>
  </form>
</details>
