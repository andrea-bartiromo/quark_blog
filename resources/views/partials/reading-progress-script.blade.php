{{--
  Cantiere 94 (programma "100 cantieri Kairus"): "Ripresa di lettura
  locale accessibile/cancellabile" — un visitatore che lascia un articolo
  a metà ritrova, al ritorno su quello STESSO articolo in questo STESSO
  browser, un banner per riprendere da dove era rimasto. Interamente
  locale (localStorage): nessuna scrittura sul server, nessun cookie,
  nessun account. Cancellabile: il banner offre sempre un'azione
  "Elimina" esplicita, oltre alla scadenza automatica.

  Namespace chiave dedicato (kairus:reading-progress:v1), distinto da
  kairus:editor: (bozze redazione) e da kairus:saved-articles:v1 (Cantiere
  93, salvataggio intenzionale "Salva per dopo" — qui invece è un
  tracciamento incidentale dello scroll, per questo con TTL, a differenza
  di kairus:saved-articles:v1 che non ne ha).

  Incluso solo nella pagina articolo (non globalmente): a differenza del
  badge dei salvati (Cantiere 93), qui non c'è alcun indicatore da
  mostrare altrove nel sito.
--}}
<script>
(function () {
  'use strict';

  const STORAGE_KEY = 'kairus:reading-progress:v1';
  const TTL_DAYS = 30;
  const TTL_MS = TTL_DAYS * 24 * 60 * 60 * 1000;
  const DEBOUNCE_MS = 800;

  // Sotto questa soglia non vale la pena offrire una ripresa (si è appena
  // iniziato); sopra la soglia superiore si considera l'articolo
  // sostanzialmente concluso, la posizione salvata viene scartata invece
  // di proporre di "riprendere" a due righe dalla fine.
  const MIN_RESUMABLE_PERCENT = 8;
  const MAX_RESUMABLE_PERCENT = 92;

  const articleRoot = document.querySelector('[data-reading-progress-banner]');
  const slug = articleRoot ? articleRoot.dataset.articleSlug : null;

  if (! articleRoot || ! slug) {
    return;
  }

  function readAll() {
    try {
      const raw = window.localStorage.getItem(STORAGE_KEY);

      return raw ? JSON.parse(raw) : {};
    } catch (e) {
      return {};
    }
  }

  function writeAll(entries) {
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(entries));

      return true;
    } catch (e) {
      return false;
    }
  }

  function sweepExpired(entries) {
    const now = Date.now();
    let changed = false;

    Object.keys(entries).forEach(function (key) {
      const entry = entries[key];
      if (! entry || now - entry.savedAtMs > TTL_MS) {
        delete entries[key];
        changed = true;
      }
    });

    return changed;
  }

  function savePosition(percent) {
    const entries = readAll();

    if (percent < MIN_RESUMABLE_PERCENT || percent > MAX_RESUMABLE_PERCENT) {
      // Troppo presto per salvare, o l'articolo è di fatto concluso: se
      // esisteva una posizione precedente per questo slug, non ha più
      // senso riproporla al prossimo giro.
      if (entries[slug]) {
        delete entries[slug];
        writeAll(entries);
      }

      return;
    }

    entries[slug] = {percent: percent, savedAtMs: Date.now()};
    writeAll(entries);
  }

  function clearPosition() {
    const entries = readAll();
    delete entries[slug];
    writeAll(entries);
  }

  function currentScrollPercent() {
    const scrollTop = window.scrollY || document.documentElement.scrollTop;
    const docHeight = document.documentElement.scrollHeight - window.innerHeight;

    return docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
  }

  // --- Banner ------------------------------------------------------------

  const messageEl = articleRoot.querySelector('[data-reading-progress-message]');
  const resumeButton = articleRoot.querySelector('[data-reading-progress-resume]');
  const ignoreButton = articleRoot.querySelector('[data-reading-progress-ignore]');
  const clearButton = articleRoot.querySelector('[data-reading-progress-clear]');
  const statusEl = document.querySelector('[data-reading-progress-status]');

  function hideBanner() {
    articleRoot.hidden = true;
  }

  function showBanner(percent) {
    if (messageEl) {
      messageEl.textContent = 'Avevi letto circa il ' + Math.round(percent) + '% di questo articolo.';
    }

    articleRoot.hidden = false;

    if (resumeButton) {
      // preventScroll: senza, il focus programmatico farebbe scrollare il
      // browser fino al pulsante (spesso vicino alla cima della pagina),
      // il listener di scroll qui sotto registrerebbe quella posizione e,
      // dopo il debounce, sovrascriverebbe (o cancellerebbe, se sotto
      // MIN_RESUMABLE_PERCENT) la posizione salvata prima ancora che il
      // lettore clicchi "Riprendi" (Codex #645, P1).
      resumeButton.focus({preventScroll: true});
    }
  }

  if (resumeButton) {
    resumeButton.addEventListener('click', function () {
      const entries = readAll();
      const entry = entries[slug];

      hideBanner();

      if (! entry) {
        return;
      }

      const docHeight = document.documentElement.scrollHeight - window.innerHeight;
      window.scrollTo({top: docHeight * (entry.percent / 100), behavior: 'smooth'});

      if (statusEl) {
        statusEl.textContent = 'Lettura ripresa dalla posizione salvata.';
      }
    });
  }

  if (ignoreButton) {
    ignoreButton.addEventListener('click', function () {
      // Ignora NON cancella la posizione salvata: resta disponibile a un
      // prossimo caricamento della pagina, stesso principio già stabilito
      // per il banner di recovery bozze editor.
      hideBanner();
    });
  }

  if (clearButton) {
    clearButton.addEventListener('click', function () {
      clearPosition();
      hideBanner();

      if (statusEl) {
        statusEl.textContent = 'Posizione di lettura salvata eliminata.';
      }
    });
  }

  // --- Bootstrap -----------------------------------------------------------

  const entries = readAll();
  if (sweepExpired(entries)) {
    writeAll(entries);
  }

  const existing = entries[slug];
  if (existing && existing.percent >= MIN_RESUMABLE_PERCENT && existing.percent <= MAX_RESUMABLE_PERCENT) {
    showBanner(existing.percent);
  }

  // --- Tracciamento scroll (indipendente dalla barra visiva già esistente
  // in articles/partials/scripts.blade.php: stessa formula, nessuna
  // modifica a quel listener già in uso) ------------------------------------

  let debounceTimer = null;

  window.addEventListener('scroll', function () {
    if (debounceTimer) {
      window.clearTimeout(debounceTimer);
    }

    debounceTimer = window.setTimeout(function () {
      debounceTimer = null;
      savePosition(currentScrollPercent());
    }, DEBOUNCE_MS);
  });

  // Se il lettore lascia la pagina entro il debounce, il timeout sopra non
  // farà mai in tempo a scattare: la posizione andrebbe persa (Codex #645,
  // P2). pagehide scatta anche su chiusura tab/navigazione e su bfcache.
  window.addEventListener('pagehide', function () {
    if (debounceTimer) {
      window.clearTimeout(debounceTimer);
      debounceTimer = null;
      savePosition(currentScrollPercent());
    }
  });
})();
</script>
