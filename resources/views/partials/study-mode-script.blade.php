{{--
    Cantiere 95 (programma "100 cantieri Kairus"): "Modalità studio
    accessibile" — wiring del pulsante. La classe su <html> è già stata
    applicata (se necessario) dallo script anti-FOUC in
    layouts/partials/head.blade.php, prima del primo paint: qui si
    allineano solo aria-pressed/etichetta del pulsante allo stato reale,
    e si gestisce il click. Interamente locale (localStorage): nessuna
    scrittura sul server, nessun cookie, nessun account.
--}}
<script>
(function () {
  'use strict';

  const STORAGE_KEY = 'kairus:study-mode:v1';

  const toggle = document.querySelector('[data-study-mode-toggle]');

  if (! toggle) {
    return;
  }

  const statusEl = document.querySelector('[data-study-mode-status]');
  const labelActive = toggle.dataset.labelActive || toggle.textContent;
  const labelInactive = toggle.dataset.labelInactive || toggle.textContent;

  function isActive() {
    return document.documentElement.classList.contains('kairus-study-mode');
  }

  function syncButton() {
    const active = isActive();

    toggle.setAttribute('aria-pressed', active ? 'true' : 'false');
    toggle.textContent = active ? labelActive : labelInactive;
  }

  function persist(active) {
    try {
      if (active) {
        window.localStorage.setItem(STORAGE_KEY, '1');
      } else {
        window.localStorage.removeItem(STORAGE_KEY);
      }
    } catch (e) {}
  }

  // Lo script anti-FOUC in <head> ha già applicato (o meno) la classe
  // corretta prima del primo paint leggendo localStorage: qui ci si
  // limita a sincronizzare gli attributi accessibili del pulsante con
  // quello stato, senza rileggere localStorage una seconda volta.
  syncButton();

  toggle.addEventListener('click', function () {
    const next = ! isActive();

    document.documentElement.classList.toggle('kairus-study-mode', next);
    persist(next);
    syncButton();

    if (statusEl) {
      statusEl.textContent = next
        ? 'Modalità studio attivata: testo più grande e più spazioso su ogni articolo.'
        : 'Modalità studio disattivata.';
    }
  });
})();
</script>
