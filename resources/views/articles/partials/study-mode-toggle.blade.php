{{--
    Cantiere 95 (programma "100 cantieri Kairus"): "Modalità studio
    accessibile" — un lettore attiva un testo più grande, con più
    interlinea e colonna più stretta, per leggere con più agio (bassa
    vista, dislessia, o semplice preferenza). Nessun account, nessuna
    scrittura sul server: la preferenza vive solo in localStorage su
    questo browser, ed è di SITO (non per-articolo, a differenza del
    ripristino di lettura del Cantiere 94) — attiva su un articolo,
    resta attiva sul prossimo.

    Lo stato iniziale del pulsante è sempre "Modalità studio" lato server
    (il server non può sapere cosa c'è nel localStorage del visitatore):
    partials/study-mode-script.blade.php lo corregge subito dopo il
    caricamento, stesso principio già stabilito da save-for-later.blade.php
    — qui però lo script anti-FOUC in layouts/partials/head.blade.php ha
    già applicato la classe su <html> PRIMA del primo paint, quindi il
    testo è già nell'aspetto corretto: solo l'aria-pressed/etichetta del
    pulsante restano da allineare.
--}}
<div class="article-premium__panel" data-study-mode-panel>
  <h3>Modalità studio</h3>
  <button type="button"
          class="kairus-focusable btn-save-for-later"
          aria-pressed="false"
          data-study-mode-toggle
          data-label-active="Modalità studio attiva ✓"
          data-label-inactive="Modalità studio">
    Modalità studio
  </button>
  <p class="sr-only" role="status" aria-live="polite" data-study-mode-status></p>
  <noscript>
    <p class="form-hint">Richiede JavaScript attivo nel browser: la preferenza resta solo su questo dispositivo, nessun account necessario.</p>
  </noscript>
</div>
