{{--
    Cantiere 93 (programma "100 cantieri Kairus"): "Salva per dopo" — nessun
    account, nessuna scrittura sul server. Lo stato iniziale del pulsante è
    sempre "Salva per dopo" lato server (il server non può sapere cosa c'è
    nel localStorage del visitatore): partials/saved-articles-script.blade.php
    lo corregge subito dopo il caricamento, se l'articolo risulta già
    salvato in questo browser.
--}}
<div class="article-premium__panel" data-save-for-later-panel>
  <h3>Salva per dopo</h3>
  <button type="button"
          class="kairus-focusable btn-save-for-later"
          aria-pressed="false"
          data-save-for-later="{{ $article->slug }}"
          data-save-title="{{ $article->title }}"
          data-save-category="{{ $article->category }}"
          data-save-category-label="{{ $categoryOptions[$article->category] ?? $article->category }}"
          data-save-url="{{ route('articolo', $article->slug) }}"
          data-label-saved="Salvato ✓"
          data-label-unsaved="Salva per dopo">
    Salva per dopo
  </button>
  <p class="sr-only" role="status" aria-live="polite" data-save-for-later-status></p>
  <noscript>
    <p class="form-hint">Richiede JavaScript attivo nel browser: il salvataggio resta solo su questo dispositivo, nessun account necessario.</p>
  </noscript>
</div>
