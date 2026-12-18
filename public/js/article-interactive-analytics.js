(() => {
    'use strict';

    const article = document.querySelector('[data-interactive-article]');
    if (!article || typeof window.gtag !== 'function') return;

    const articleId = article.dataset.interactiveArticle;
    if (!/^[1-9]\d*$/.test(articleId)) return;

    function send(eventName, parameters) {
        try {
            const consent = document.cookie.match(/(?:^|;\s*)kairus_cookie_consent=([^;]+)/);
            if (!consent || JSON.parse(decodeURIComponent(consent[1]))?.analytics !== true) return false;

            window.gtag('event', eventName, parameters);
            return true;
        } catch (_) {
            return false;
        }
    }

    article.querySelectorAll('[data-interactive-id]').forEach((block) => {
        const interactiveId = block.dataset.interactiveId;
        if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(interactiveId)) return;

        const parameters = { article_id: articleId, interactive_id: interactiveId };
        let started = false;
        let resultRecorded = false;

        function start() {
            if (!started) started = send('article_interactive_start', parameters);
        }

        function result() {
            if (resultRecorded) return;
            if (!block.hasAttribute('data-interactive-requires-start')) start();
            if (started) resultRecorded = send('article_interactive_result', parameters);
        }

        block.addEventListener('click', (event) => {
            if (event.target.closest('[data-interactive-id]') !== block) return;
            if (event.target.closest('[data-interactive-start-on-click]')) start();
        });

        block.addEventListener('change', (event) => {
            if (event.target.closest('[data-interactive-id]') !== block) return;
            if (event.target.matches('[data-interactive-start-on-change] input[type="radio"]')) start();
        });

        // The native details toggle does not bubble.
        block.addEventListener('toggle', (event) => {
            if (event.target.closest('[data-interactive-id]') !== block) return;
            if (event.target.matches('details[data-interactive-result-on-open][open]')) result();
        }, true);

        block.addEventListener('kairus:interactive-result', (event) => {
            if (event.target === block) result();
        });

        const heading = document.getElementById(block.getAttribute('aria-labelledby'));
        if (!heading || !block.contains(heading) || !('IntersectionObserver' in window)) return;

        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting && entry.intersectionRatio >= 0.5)
                && send('article_interactive_view', parameters)) {
                observer.disconnect();
                document.removeEventListener('kairus:analytics-consent-granted', observeHeading);
            }
        }, { threshold: 0.5 });

        function observeHeading() {
            observer.takeRecords();
            observer.disconnect();
            observer.observe(heading);
        }

        document.addEventListener('kairus:analytics-consent-granted', observeHeading);
        observer.observe(heading);
    });
})();
