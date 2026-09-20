{{--
    Cantiere 94 (programma "100 cantieri Kairus"): "Ripresa di lettura
    locale accessibile/cancellabile". Markup nascosto di default (hidden):
    mostrato via JS da partials/reading-progress-script.blade.php solo se
    esiste una posizione di lettura salvata per QUESTO articolo in questo
    browser — il server non può saperlo (nessuna scrittura sul server).

    Stesso schema a tre azioni già stabilito per il banner di recovery
    bozze (partials/article-autosave-banner.blade.php): Riprendi (applica),
    Ignora (nasconde senza cancellare), Elimina (cancella la posizione
    salvata — il requisito "cancellabile" del cantiere).
--}}
<div class="reading-progress-banner" data-reading-progress-banner data-article-slug="{{ $article->slug }}" role="region" aria-live="polite" aria-label="Ripresa lettura" hidden>
  <p data-reading-progress-message></p>
  <div class="reading-progress-banner__actions">
    <button type="button" class="kairus-focusable btn-save-for-later" data-reading-progress-resume>Riprendi da dove eri rimasto</button>
    <button type="button" class="kairus-focusable btn-outline-plain" data-reading-progress-ignore>Ignora</button>
    <button type="button" class="kairus-focusable btn-outline-plain" data-reading-progress-clear>Elimina</button>
  </div>
</div>
<p class="sr-only" role="status" aria-live="polite" data-reading-progress-status></p>
