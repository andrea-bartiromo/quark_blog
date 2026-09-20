{{--
  Cantiere 93 (programma "100 cantieri Kairus"): "Salva per dopo" — un
  visitatore può segnare un articolo per ritrovarlo in un secondo momento
  SENZA creare un account. Interamente locale (localStorage del browser):
  nessuna scrittura sul server, nessun cookie, nessun tracciamento
  cross-dispositivo — un salvataggio fatto su un browser non è visibile su
  un altro.

  Incluso globalmente in layouts/app.blade.php (non solo nella pagina
  articolo) perché il badge conteggio nell'header deve aggiornarsi su ogni
  pagina, non solo su quella dell'articolo appena salvato.

  Namespace distinto da kairus:editor: (partials/article-autosave-script.blade.php,
  bozze di redazione dietro login) — questa è una lista pubblica lato
  visitatore, nessuna sovrapposizione di chiave possibile.
--}}
<script>
(function () {
  'use strict';

  const STORAGE_KEY = 'kairus:saved-articles:v1';
  const MAX_ITEMS = 200;

  function testStorage() {
    try {
      const testKey = STORAGE_KEY + ':quota-test';
      window.localStorage.setItem(testKey, '1');
      window.localStorage.removeItem(testKey);

      return true;
    } catch (e) {
      return false;
    }
  }

  const storageAvailable = testStorage();

  function readAll() {
    if (! storageAvailable) {
      return [];
    }

    try {
      const raw = window.localStorage.getItem(STORAGE_KEY);
      if (! raw) {
        return [];
      }

      const parsed = JSON.parse(raw);

      return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
      return [];
    }
  }

  function writeAll(items) {
    if (! storageAvailable) {
      return false;
    }

    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));

      return true;
    } catch (e) {
      // QuotaExceededError o storage disabilitato a metà sessione: il
      // pulsante resta cliccabile, semplicemente il salvataggio non ha
      // effetto — nessuna eccezione deve mai raggiungere il chiamante.
      return false;
    }
  }

  function isSaved(slug) {
    return readAll().some(function (item) { return item && item.slug === slug; });
  }

  function save(item) {
    if (! item || ! item.slug) {
      return false;
    }

    const items = readAll().filter(function (existing) { return existing.slug !== item.slug; });

    items.unshift({
      slug: item.slug,
      title: item.title || '',
      category: item.category || '',
      categoryLabel: item.categoryLabel || '',
      url: item.url || '',
      savedAtMs: Date.now(),
    });

    // Tetto di sicurezza sulla quota (localStorage: tipicamente 5-10MB):
    // oltre MAX_ITEMS elementi, si scarta il salvataggio più vecchio.
    if (items.length > MAX_ITEMS) {
      items.length = MAX_ITEMS;
    }

    return writeAll(items);
  }

  function remove(slug) {
    return writeAll(readAll().filter(function (existing) { return existing.slug !== slug; }));
  }

  function clearAll() {
    if (! storageAvailable) {
      return false;
    }

    try {
      window.localStorage.removeItem(STORAGE_KEY);

      return true;
    } catch (e) {
      return false;
    }
  }

  // API condivisa tra il pulsante "Salva per dopo" (pagina articolo) e la
  // pagina /articoli-salvati (che legge/rimuove/svuota la stessa lista).
  window.KairusSavedArticles = {
    isAvailable: function () { return storageAvailable; },
    readAll: readAll,
    isSaved: isSaved,
    save: save,
    remove: remove,
    clearAll: clearAll,
  };

  // --- Badge conteggio nell'header, su ogni pagina -----------------------

  function updateBadge() {
    const badge = document.querySelector('[data-saved-articles-count]');
    if (! badge) {
      return;
    }

    const count = readAll().length;

    if (count > 0) {
      badge.textContent = String(count);
      badge.hidden = false;
    } else {
      badge.hidden = true;
    }
  }

  updateBadge();

  // Multi-tab: un salvataggio/rimozione in un'altra scheda aggiorna il
  // badge qui, stesso pattern già in uso per le bozze di redazione
  // (partials/article-autosave-script.blade.php).
  window.addEventListener('storage', function (event) {
    if (event.key === STORAGE_KEY) {
      updateBadge();
    }
  });

  // --- Pulsante toggle "Salva per dopo" (pagina articolo) -----------------

  document.querySelectorAll('[data-save-for-later]').forEach(function (button) {
    const slug = button.dataset.saveForLater;
    if (! slug) {
      return;
    }

    const statusEl = button.closest('[data-save-for-later-panel]')
      ? button.closest('[data-save-for-later-panel]').querySelector('[data-save-for-later-status]')
      : null;

    function render() {
      const saved = isSaved(slug);
      button.setAttribute('aria-pressed', saved ? 'true' : 'false');
      button.textContent = saved ? button.dataset.labelSaved : button.dataset.labelUnsaved;
    }

    render();

    if (! storageAvailable) {
      button.disabled = true;
      if (statusEl) {
        statusEl.textContent = 'Salvataggio locale non disponibile in questo browser.';
      }

      return;
    }

    button.addEventListener('click', function () {
      const wasSaved = isSaved(slug);

      if (wasSaved) {
        remove(slug);
      } else {
        save({
          slug: slug,
          title: button.dataset.saveTitle,
          category: button.dataset.saveCategory,
          categoryLabel: button.dataset.saveCategoryLabel,
          url: button.dataset.saveUrl,
        });
      }

      render();
      updateBadge();

      if (statusEl) {
        statusEl.textContent = wasSaved
          ? 'Articolo rimosso dai salvati.'
          : 'Articolo salvato per dopo, in questo browser.';
      }
    });
  });
})();
</script>
