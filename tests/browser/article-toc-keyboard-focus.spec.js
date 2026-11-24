import { expect, test } from '@playwright/test';

const articleRoute = '/articolo/browser-turing-article';
const targetId = 'toc-destinazione-browser';
const targetHash = `#${targetId}`;
const targetLinkText = 'Destinazione dell’indice';
const nestedTargetId = 'un-contratto-stabile';
const nestedTargetHash = `#${nestedTargetId}`;
const nestedTargetLinkText = 'Un contratto stabile';

async function reachVisibleTocTargetWithTab(page, expectedHash) {
    for (let presses = 0; presses < 120; presses++) {
        await page.keyboard.press('Tab');

        const reached = await page.evaluate(hash => {
            const active = document.activeElement;
            const panel = active?.closest('.toc-panel');

            return active instanceof HTMLAnchorElement
                && active.getAttribute('href') === hash
                && panel !== null
                && panel.getClientRects().length > 0;
        }, expectedHash);

        if (reached) {
            return;
        }
    }

    throw new Error('Il link dell’indice visibile non è stato raggiunto con Tab.');
}

async function expectTargetIsVisibleBelowHeader(page, id) {
    await expect.poll(async () => page.evaluate(targetId => {
        const target = document.getElementById(targetId);
        const header = document.querySelector('.site-header');

        if (!target || !header) {
            return false;
        }

        const targetRect = target.getBoundingClientRect();
        const headerRect = header.getBoundingClientRect();

        return targetRect.top >= headerRect.bottom - 1
            && targetRect.top >= 0
            && targetRect.bottom <= window.innerHeight;
    }, id)).toBe(true);
}

for (const width of [390, 768, 1440]) {
    test(`indice articolo: Enter porta focus e Tab nel contenuto a ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto(articleRoute);

        await reachVisibleTocTargetWithTab(page, targetHash);
        await expect(page.locator('.toc-panel:visible').getByRole('link', { name: targetLinkText })).toBeFocused();

        await page.keyboard.press('Enter');

        const target = page.locator(`#${targetId}`);
        await expect(target).toBeFocused();
        await expect.poll(() => new URL(page.url()).hash).toBe(targetHash);
        await expectTargetIsVisibleBelowHeader(page, targetId);

        const focusStyle = await target.evaluate(element => {
            const style = getComputedStyle(element);

            return {
                outlineStyle: style.outlineStyle,
                outlineWidth: style.outlineWidth,
            };
        });
        expect(focusStyle.outlineStyle).not.toBe('none');
        expect(focusStyle.outlineWidth).not.toBe('0px');

        await page.keyboard.press('Tab');
        await expect(page.locator('.article-premium__body').getByRole('link', {
            name: 'Collegamento nel contenuto dopo il titolo',
        })).toBeFocused();
    });
}

test('indice articolo: una voce h3 annidata riceve focus da tastiera', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 900 });
    await page.goto(articleRoute);

    await reachVisibleTocTargetWithTab(page, nestedTargetHash);
    await expect(page.locator('.toc-panel--mobile').getByRole('link', {
        name: nestedTargetLinkText,
    })).toBeFocused();

    await page.keyboard.press('Enter');

    await expect(page.locator(`#${nestedTargetId}`)).toBeFocused();
    await expect.poll(() => new URL(page.url()).hash).toBe(nestedTargetHash);
    await expectTargetIsVisibleBelowHeader(page, nestedTargetId);
});

test('indice articolo: preserva un tabindex editoriale già presente', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 900 });
    await page.goto(articleRoute);

    await page.locator(`#${targetId}`).evaluate(element => element.setAttribute('tabindex', '0'));
    await reachVisibleTocTargetWithTab(page, targetHash);
    await page.keyboard.press('Enter');

    await expect(page.locator(`#${targetId}`)).toBeFocused();
    await expect(page.locator(`#${targetId}`)).toHaveAttribute('tabindex', '0');
});

test('indice articolo: reduced motion neutralizza smooth e ripristina lo stile inline', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.setViewportSize({ width: 390, height: 900 });
    await page.goto(articleRoute);

    const instrumentation = await page.evaluate(id => {
        const root = document.documentElement;

        if (!root || typeof Element.prototype.scrollIntoView !== 'function') {
            throw new Error('Strumentazione scrollIntoView non installabile.');
        }

        window.__tocScrollCalls = [];
        root.style.setProperty('scroll-behavior', 'smooth', 'important');

        const original = Element.prototype.scrollIntoView;
        Element.prototype.scrollIntoView = function (options) {
            if (this.id === id) {
                const calls = window.__tocScrollCalls;

                if (!Array.isArray(calls)) {
                    throw new Error('Raccolta chiamate scroll non inizializzata.');
                }

                calls.push({
                    behavior: options?.behavior ?? null,
                    rootComputedScrollBehavior: getComputedStyle(root).scrollBehavior,
                    rootInlineScrollBehavior: root.style.getPropertyValue('scroll-behavior'),
                    rootInlineScrollBehaviorPriority: root.style.getPropertyPriority('scroll-behavior'),
                });
            }

            return original.call(this, options);
        };

        return {
            callsReady: Array.isArray(window.__tocScrollCalls),
            rootInlineScrollBehavior: root.style.getPropertyValue('scroll-behavior'),
            rootInlineScrollBehaviorPriority: root.style.getPropertyPriority('scroll-behavior'),
        };
    }, targetId);

    expect(instrumentation).toEqual({
        callsReady: true,
        rootInlineScrollBehavior: 'smooth',
        rootInlineScrollBehaviorPriority: 'important',
    });

    await reachVisibleTocTargetWithTab(page, targetHash);
    await page.keyboard.press('Enter');

    await expect(page.locator(`#${targetId}`)).toBeFocused();
    await expect.poll(() => page.evaluate(() => {
        const calls = window.__tocScrollCalls;

        if (!Array.isArray(calls)) {
            throw new Error('Raccolta chiamate scroll non disponibile.');
        }

        return calls[calls.length - 1] ?? null;
    })).toEqual({
        behavior: 'auto',
        rootComputedScrollBehavior: 'auto',
        rootInlineScrollBehavior: 'auto',
        rootInlineScrollBehaviorPriority: 'important',
    });
    await expectTargetIsVisibleBelowHeader(page, targetId);

    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
    await expect.poll(() => page.evaluate(() => {
        const root = document.documentElement;

        return {
            value: root.style.getPropertyValue('scroll-behavior'),
            priority: root.style.getPropertyPriority('scroll-behavior'),
        };
    })).toEqual({
        value: 'smooth',
        priority: 'important',
    });
});

test.describe('indice articolo senza JavaScript', () => {
    test.use({ javaScriptEnabled: false, viewport: { width: 390, height: 900 } });

    test('il link nativo mantiene hash e destinazione raggiungibile', async ({ page }) => {
        await page.goto(articleRoute);

        await page.locator(`.toc-panel--mobile a[href="${targetHash}"]`).click();

        await expect.poll(() => new URL(page.url()).hash).toBe(targetHash);
        await expect(page.locator(`#${targetId}`)).toBeVisible();
    });
});
