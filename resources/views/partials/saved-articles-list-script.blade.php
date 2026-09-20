{{--
  Cantiere 93 (programma "100 cantieri Kairus"): rendering della lista in
  /articoli-salvati. Usa esclusivamente l'API condivisa esposta da
  partials/saved-articles-script.blade.php (già incluso globalmente in
  layouts/app.blade.php prima di @stack('scripts'), quindi già disponibile
  qui) — nessuna lettura diretta di localStorage duplicata.
--}}
<script>
(function () {
  'use strict';

  if (typeof window.KairusSavedArticles === 'undefined') {
    return;
  }

  const api = window.KairusSavedArticles;

  const emptyEl = document.querySelector('[data-saved-articles-empty]');
  const controlsEl = document.querySelector('[data-saved-articles-controls]');
  const listEl = document.querySelector('[data-saved-articles-list]');
  const statusEl = document.querySelector('[data-saved-articles-status]');
  const clearButton = document.querySelector('[data-saved-articles-clear]');
  const template = document.querySelector('[data-saved-articles-item-template]');

  if (! listEl || ! template) {
    return;
  }

  function formatDate(ms) {
    return new Date(ms).toLocaleDateString('it-IT', {day: 'numeric', month: 'long', year: 'numeric'});
  }

  function render() {
    const items = api.readAll();

    listEl.innerHTML = '';

    if (items.length === 0) {
      listEl.hidden = true;
      if (controlsEl) controlsEl.hidden = true;
      if (emptyEl) emptyEl.hidden = false;

      return;
    }

    if (emptyEl) emptyEl.hidden = true;
    if (controlsEl) controlsEl.hidden = false;
    listEl.hidden = false;

    items.forEach(function (item) {
      const node = template.content.cloneNode(true);

      const link = node.querySelector('[data-field="link"]');
      const categoryEl = node.querySelector('[data-field="category"]');
      const titleEl = node.querySelector('[data-field="title"]');
      const savedAtEl = node.querySelector('[data-field="saved-at"]');
      const removeButton = node.querySelector('[data-saved-articles-remove]');

      if (link) {
        link.href = item.url || '#';
      }
      if (categoryEl) {
        categoryEl.textContent = item.categoryLabel || item.category || '';
      }
      if (titleEl) {
        titleEl.textContent = item.title || item.slug;
      }
      if (savedAtEl) {
        savedAtEl.textContent = item.savedAtMs ? ('Salvato il ' + formatDate(item.savedAtMs)) : '';
      }
      if (removeButton) {
        removeButton.setAttribute('aria-label', 'Rimuovi "' + (item.title || item.slug) + '" dai salvati');
        removeButton.dataset.slug = item.slug;
        removeButton.dataset.title = item.title || item.slug;
        removeButton.addEventListener('click', function () {
          api.remove(item.slug);
          if (statusEl) {
            statusEl.textContent = '"' + (item.title || item.slug) + '" rimosso dai salvati.';
          }
          render();
          // Finding Codex (P2, PR #640): l'evento 'storage' (usato per
          // aggiornare il badge nell'header) scatta solo sulle ALTRE
          // schede, mai su questo stesso documento — senza questa
          // chiamata esplicita il badge qui sopra resterebbe con il
          // conteggio precedente fino a un reload.
          api.refreshBadge();
        });
      }

      listEl.appendChild(node);
    });
  }

  render();

  if (clearButton) {
    clearButton.addEventListener('click', function () {
      api.clearAll();
      if (statusEl) {
        statusEl.textContent = 'Tutti gli articoli salvati sono stati rimossi.';
      }
      render();
      api.refreshBadge();
    });
  }

  // Multi-tab: una rimozione/salvataggio in un'altra scheda aggiorna
  // questa lista senza richiedere un reload manuale.
  window.addEventListener('storage', function (event) {
    if (event.key === 'kairus:saved-articles:v1') {
      render();
    }
  });
})();
</script>
