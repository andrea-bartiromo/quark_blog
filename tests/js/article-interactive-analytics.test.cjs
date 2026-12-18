const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../public/js/article-interactive-analytics.js'), 'utf8');
const granted = 'other=abc; kairus_cookie_consent=' + encodeURIComponent('{"analytics":true,"ads":false}');
const denied = 'kairus_cookie_consent=' + encodeURIComponent('{"analytics":false}');

function fixture({ cookie = granted, analytics = true, requiresStart = false } = {}) {
    const listeners = new Map();
    const events = [];
    const heading = {};
    let observe;
    let disconnected = false;
    const block = {
        dataset: { interactiveId: 'test-block' },
        addEventListener(name, callback, options) {
            listeners.set(name, { callback, options });
        },
        hasAttribute: (name) => name === 'data-interactive-requires-start' && requiresStart,
        getAttribute: () => 'test-heading',
        contains: (element) => element === heading,
    };
    const article = {
        dataset: { interactiveArticle: '32' },
        querySelectorAll: () => [block],
    };
    const documentListeners = new Map();
    const document = {
        cookie,
        querySelector: () => article,
        getElementById: () => heading,
        addEventListener: (name, callback) => documentListeners.set(name, callback),
        removeEventListener: (name) => documentListeners.delete(name),
    };
    let observations = 0;
    class IntersectionObserver {
        constructor(callback) {
            observe = (ratio) => {
                if (!disconnected) callback([{ isIntersecting: ratio > 0, intersectionRatio: ratio }]);
            };
        }
        observe(element) {
            assert.equal(element, heading);
            disconnected = false;
            observations++;
        }
        takeRecords() { return []; }
        disconnect() {
            disconnected = true;
        }
    }
    const window = { IntersectionObserver };
    if (analytics) {
        window.gtag = (kind, name, parameters) => {
            events.push([kind, name, { ...parameters }]);
        };
    }
    vm.runInNewContext(source, { document, window, IntersectionObserver });

    const action = (event, selector, owner = block) => {
        listeners.get(event)?.callback({
            target: {
                closest: (candidate) => {
                    if (candidate === '[data-interactive-id]') return owner;
                    return candidate === selector ? {} : null;
                },
                matches: (candidate) => candidate === selector,
            },
        });
    };
    return {
        events,
        action,
        view: (ratio) => observe?.(ratio),
        customResult: () => listeners.get('kairus:interactive-result')?.callback({ target: block }),
        changeConsent: (value) => { document.cookie = value; },
        notifyConsentGranted: () => documentListeners.get('kairus:analytics-consent-granted')?.(),
        observationCount: () => observations,
        listensForToggleInCapture: () => listeners.get('toggle')?.options,
    };
}

const startClick = '[data-interactive-start-on-click]';
const radioChange = '[data-interactive-start-on-change] input[type="radio"]';
const openDetails = 'details[data-interactive-result-on-open][open]';
const names = (events) => events.map(([, name]) => name);

test('views are counted only at threshold and once per load', () => {
    const visit = fixture();
    visit.view(0.49);
    visit.view(0.5);
    visit.view(1);
    assert.deepEqual(visit.events, [
        ['event', 'article_interactive_view', { article_id: '32', interactive_id: 'test-block' }],
    ]);
});

test('accepting Analytics rechecks an already visible heading and counts it once', () => {
    const visit = fixture({ cookie: denied });
    visit.view(1);
    assert.deepEqual(visit.events, []);
    visit.changeConsent(granted);
    visit.notifyConsentGranted();
    assert.equal(visit.observationCount(), 2);
    visit.view(0);
    assert.deepEqual(visit.events, []);
    visit.view(1);
    visit.notifyConsentGranted();
    visit.view(1);
    assert.equal(visit.observationCount(), 2);
    assert.deepEqual(names(visit.events), ['article_interactive_view']);
});

test('native changes and details opening do not include answers or duplicate events', () => {
    const visit = fixture();
    assert.equal(visit.listensForToggleInCapture(), true);
    visit.action('change', radioChange, {});
    assert.deepEqual(visit.events, []);
    visit.action('change', radioChange);
    visit.action('change', radioChange);
    visit.action('toggle', 'details:not([open])');
    assert.deepEqual(names(visit.events), ['article_interactive_start']);
    visit.action('toggle', openDetails);
    visit.action('toggle', openDetails);
    assert.deepEqual(names(visit.events), ['article_interactive_start', 'article_interactive_result']);
    for (const [kind, , parameters] of visit.events) {
        assert.equal(kind, 'event');
        assert.deepEqual(parameters, { article_id: '32', interactive_id: 'test-block' });
    }
});

test('a direct reveal or calculation records both start and result', () => {
    for (const trigger of [
        (visit) => visit.action('toggle', openDetails),
        (visit) => visit.customResult(),
    ]) {
        const visit = fixture();
        trigger(visit);
        trigger(visit);
        assert.deepEqual(names(visit.events), ['article_interactive_start', 'article_interactive_result']);
    }
});

test('the quiz needs an observed start and rechecks consent at completion', () => {
    const visit = fixture({ requiresStart: true });
    visit.customResult();
    assert.deepEqual(visit.events, []);
    visit.action('click', startClick);
    visit.changeConsent(denied);
    visit.customResult();
    assert.deepEqual(names(visit.events), ['article_interactive_start']);
    visit.changeConsent(granted);
    visit.action('click', startClick);
    visit.customResult();
    visit.customResult();
    assert.deepEqual(names(visit.events), ['article_interactive_start', 'article_interactive_result']);
});

test('missing, denied or malformed consent and absent GA4 cannot send events', () => {
    for (const options of [{ cookie: '' }, { cookie: denied }, { cookie: 'kairus_cookie_consent=%' }, { analytics: false }]) {
        const visit = fixture(options);
        visit.view(1);
        visit.action('click', startClick);
        visit.customResult();
        assert.deepEqual(visit.events, []);
    }
});
