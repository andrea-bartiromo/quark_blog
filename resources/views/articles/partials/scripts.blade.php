<script>
function copyArticleLink(url) {
  if (navigator.clipboard) {
    navigator.clipboard.writeText(url).then(() => alert('Link copiato negli appunti'));
  }
}

window.addEventListener('scroll', () => {
  const progress = document.getElementById('reading-progress');
  if (!progress) return;
  const scrollTop = window.scrollY || document.documentElement.scrollTop;
  const docHeight = document.documentElement.scrollHeight - window.innerHeight;
  progress.style.width = docHeight > 0 ? ((scrollTop / docHeight) * 100) + '%' : '0%';
});

// Indice articolo: scroll fluido con offset per l'header sticky, e
// evidenziazione del titolo corrente durante lo scroll. Nessuna libreria
// esterna: solo scrollIntoView + IntersectionObserver nativi.
(function () {
  const tocLinks = document.querySelectorAll('.toc-nav a[href^="#"]');
  if (!tocLinks.length) return;

  function targetIdFor(link) {
    const hash = link.hash;
    if (!hash || hash === '#') return null;

    try {
      return decodeURIComponent(hash.slice(1));
    } catch (_) {
      return hash.slice(1);
    }
  }

  function isPlainActivation(event) {
    return !event.defaultPrevented
      && event.button === 0
      && !event.metaKey
      && !event.ctrlKey
      && !event.shiftKey
      && !event.altKey;
  }

  function scrollToTarget(target) {
    const reducedMotion = window.matchMedia
      && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!reducedMotion) {
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });

      return;
    }

    // `behavior: 'auto'` da solo può ereditare scroll-behavior: smooth dal
    // CSS globale. L'override inline è limitato a questa singola operazione,
    // poi viene ripristinato prima del frame seguente.
    const root = document.documentElement;
    const previousValue = root.style.getPropertyValue('scroll-behavior');
    const previousPriority = root.style.getPropertyPriority('scroll-behavior');

    root.style.setProperty('scroll-behavior', 'auto', 'important');
    target.scrollIntoView({ behavior: 'auto', block: 'start' });

    window.requestAnimationFrame(() => {
      if (previousValue) {
        root.style.setProperty('scroll-behavior', previousValue, previousPriority);
      } else {
        root.style.removeProperty('scroll-behavior');
      }
    });
  }

  function focusTarget(target) {
    // tabindex=-1 rende il titolo focalizzabile solo via script: non entra
    // nella normale sequenza Tab. Un tabindex editoriale già presente resta
    // invece intatto.
    if (!target.hasAttribute('tabindex')) {
      target.setAttribute('tabindex', '-1');
    }

    // scrollIntoView ha già applicato scroll-margin-top. preventScroll evita
    // un secondo salto quando il browser trasferisce il focus al titolo.
    target.focus({ preventScroll: true });
  }

  tocLinks.forEach((link) => {
    link.addEventListener('click', (event) => {
      if (!isPlainActivation(event)) return;

      const id = targetIdFor(link);
      const target = id ? document.getElementById(id) : null;
      if (!target) return;

      event.preventDefault();
      scrollToTarget(target);
      focusTarget(target);

      if (window.history && window.history.pushState) {
        window.history.pushState(null, '', '#' + encodeURIComponent(id));
      } else {
        window.location.hash = id;
      }
    });
  });

  if (typeof IntersectionObserver === 'undefined') return;

  const seenIds = new Set();
  const headings = [];
  tocLinks.forEach((link) => {
    const id = link.getAttribute('href').slice(1);
    if (seenIds.has(id)) return;
    seenIds.add(id);
    const heading = document.getElementById(id);
    if (heading) headings.push(heading);
  });
  if (!headings.length) return;

  const activeClass = 'toc-link--active';

  function setActive(id) {
    tocLinks.forEach((link) => {
      const isActive = link.getAttribute('href') === '#' + id;
      link.classList.toggle(activeClass, isActive);
      if (isActive) {
        link.setAttribute('aria-current', 'true');
      } else {
        link.removeAttribute('aria-current');
      }
    });
  }

  const header = document.querySelector('.site-header');
  const headerOffset = header ? header.offsetHeight + 24 : 96;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) setActive(entry.target.id);
    });
  }, {
    rootMargin: '-' + headerOffset + 'px 0px -70% 0px',
    threshold: 0,
  });

  headings.forEach((heading) => observer.observe(heading));
})();
</script>
