{{--
    Cantiere 95 (programma "100 cantieri Kairus"): "Modalità studio
    accessibile" — wiring del pulsante. La classe su <html> è già stata
    applicata (se necessario) dallo script anti-FOUC in
    layouts/partials/head.blade.php, prima del primo paint: qui si
    allineano solo aria-pressed/etichetta del pulsante allo stato reale,
    e si gestisce il click. Interamente locale (localStorage): nessuna
    scrittura sul server, nessun cookie, nessun account.

    Due istanze del pulsante sulla pagina (mobile+desktop, vedi
    study-mode-toggle.blade.php): querySelectorAll invece di
    querySelector, stesso pattern già in uso da
    saved-articles-script.blade.php per data-save-for-later. Un solo
    stato condiviso (la classe su <html>): un click su UNA istanza
    aggiorna la classe e risincronizza ENTRAMBE, così restano coerenti
    anche se il lettore cambia larghezza finestra senza ricaricare.
--}}
<script>
(function () {
  'use strict';

  const STORAGE_KEY = 'kairus:study-mode:v1';

  const toggles = document.querySelectorAll('[data-study-mode-toggle]');

  if (! toggles.length) {
    return;
  }

  function isActive() {
    return document.documentElement.classList.contains('kairus-study-mode');
  }

  function statusElFor(toggle) {
    const panel = toggle.closest('[data-study-mode-panel]');

    return panel ? panel.querySelector('[data-study-mode-status]') : null;
  }

  function syncButton(toggle) {
    const active = isActive();
    const labelActive = toggle.dataset.labelActive || toggle.textContent;
    const labelInactive = toggle.dataset.labelInactive || toggle.textContent;

    toggle.setAttribute('aria-pressed', active ? 'true' : 'false');
    toggle.textContent = active ? labelActive : labelInactive;
  }

  function syncAll() {
    toggles.forEach(syncButton);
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
  // limita a sincronizzare gli attributi accessibili dei pulsanti con
  // quello stato, senza rileggere localStorage una seconda volta.
  syncAll();

  toggles.forEach(function (toggle) {
    toggle.disabled = false;
    toggle.addEventListener('click', function () {
      const next = ! isActive();

      document.documentElement.classList.toggle('kairus-study-mode', next);
      persist(next);
      syncAll();

      const message = next
        ? 'Modalità studio attivata: testo più grande e più spazioso su ogni articolo.'
        : 'Modalità studio disattivata.';

      toggles.forEach(function (t) {
        const statusEl = statusElFor(t);

        if (statusEl) {
          statusEl.textContent = message;
        }
      });
    });
  });
})();
</script>
