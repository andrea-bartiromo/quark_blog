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

  // Finding Codex (P2, PR #640): lettura, scrittura e cancellazione sono
  // wrappate CIASCUNA nel proprio try/catch, senza un'unica sonda iniziale
  // che le disabiliti tutte in blocco. Con la quota dell'origine piena, un
  // browser può rifiutare la scrittura di una chiave NUOVA (come lo era la
  // vecchia sonda quota-test) pur continuando a permettere normalmente
  // getItem/removeItem sulla chiave esistente: un'unica sonda in scrittura
  // avrebbe nascosto gli articoli già salvati (readAll bloccata) e reso
  // impossibile liberare spazio rimuovendoli (clearAll bloccata) — esattamente
  // l'opposto di quello che serve in quel momento.
  function readAll() {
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
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));

      return true;
    } catch (e) {
      // QuotaExceededError o storage disabilitato a metà sessione: mai
      // un'eccezione al chiamante, solo un esito negativo da mostrare.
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
    try {
      window.localStorage.removeItem(STORAGE_KEY);

      return true;
    } catch (e) {
      return false;
    }
  }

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

  // API condivisa tra il pulsante "Salva per dopo" (pagina articolo) e la
  // pagina /articoli-salvati (che legge/rimuove/svuota la stessa lista).
  // refreshBadge: esposta perché una mutazione fatta da QUESTO documento
  // (es. il pulsante "Rimuovi" o "Svuota tutti" in /articoli-salvati) non fa
  // scattare l'evento 'storage' qui sotto — quell'evento arriva solo alle
  // ALTRE schede, mai al documento che ha scritto (Finding Codex P2, PR
  // #640): senza questa funzione esposta, il badge nell'header di quella
  // stessa pagina resterebbe con il conteggio vecchio fino a un reload.
  window.KairusSavedArticles = {
    readAll: readAll,
    isSaved: isSaved,
    save: save,
    remove: remove,
    clearAll: clearAll,
    refreshBadge: updateBadge,
  };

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

    // Nessuna disabilitazione preventiva basata su una sonda iniziale
    // (Finding Codex P2, PR #640): il pulsante resta sempre cliccabile,
    // ogni click tenta davvero l'operazione e mostra l'esito reale —
    // lettura/rimozione possono funzionare anche quando una scrittura di
    // una chiave nuova fallirebbe per quota piena.
    button.addEventListener('click', function () {
      const wasSaved = isSaved(slug);
      const succeeded = wasSaved
        ? remove(slug)
        : save({
          slug: slug,
          title: button.dataset.saveTitle,
          category: button.dataset.saveCategory,
          categoryLabel: button.dataset.saveCategoryLabel,
          url: button.dataset.saveUrl,
        });

      render();
      updateBadge();

      if (statusEl) {
        if (! succeeded) {
          statusEl.textContent = 'Salvataggio locale non riuscito in questo browser (spazio esaurito o non disponibile).';
        } else {
          statusEl.textContent = wasSaved
            ? 'Articolo rimosso dai salvati.'
            : 'Articolo salvato per dopo, in questo browser.';
        }
      }
    });
  });
})();
</script>
