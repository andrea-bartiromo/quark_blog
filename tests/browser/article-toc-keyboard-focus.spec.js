import { expect, test } from '@playwright/test';

const articleRoute = '/articolo/browser-turing-article';
const targetId = 'toc-destinazione-browser';
const targetHash = `#${targetId}`;
const targetLinkText = 'Destinazione dell’indice';

async function reachVisibleTocTargetWithTab(page) {
    for (let presses = 0; presses < 120; presses++) {
        await page.keyboard.press('Tab');

        const reached = await page.evaluate(({ expectedHash }) => {
            const active = document.activeElement;
            const panel = active?.closest('.toc-panel');

            return active instanceof HTMLAnchorElement
                && active.getAttribute('href') === expectedHash
                && panel !== null
                && panel.getClientRects().length > 0;
        }, { expectedHash: targetHash });

        if (reached) {
            return;
        }
    }

    throw new Error('Il link dell’indice visibile non è stato raggiunto con Tab.');
}

async function expectTargetIsNotCoveredByHeader(page) {
    await expect.poll(async () => page.evaluate(id => {
        const target = document.getElementById(id);
        const header = document.querySelector('.site-header');

        if (!target || !header) {
            return false;
        }

        return target.getBoundingClientRect().top >= header.getBoundingClientRect().bottom - 1;
    }, targetId)).toBe(true);
}

for (const width of [390, 768, 1440]) {
    test(`indice articolo: Enter porta focus e Tab nel contenuto a ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto(articleRoute);

        await reachVisibleTocTargetWithTab(page);
        await expect(page.locator('.toc-panel:visible').getByRole('link', { name: targetLinkText })).toBeFocused();

        await page.keyboard.press('Enter');

        const target = page.locator(`#${targetId}`);
        await expect(target).toBeFocused();
        await expect.poll(() => new URL(page.url()).hash).toBe(targetHash);
        await expectTargetIsNotCoveredByHeader(page);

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

test('indice articolo: preserva un tabindex editoriale già presente', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 900 });
    await page.goto(articleRoute);

    await page.locator(`#${targetId}`).evaluate(element => element.setAttribute('tabindex', '0'));
    await reachVisibleTocTargetWithTab(page);
    await page.keyboard.press('Enter');

    await expect(page.locator(`#${targetId}`)).toBeFocused();
    await expect(page.locator(`#${targetId}`)).toHaveAttribute('tabindex', '0');
});

test('indice articolo: reduced motion forza lo scroll immediato via tastiera', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.addInitScript(id => {
        const original = Element.prototype.scrollIntoView;
        window.__tocScrollCalls = [];

        Element.prototype.scrollIntoView = function (options) {
            if (this.id === id) {
                window.__tocScrollCalls.push(options);
            }

            return original.call(this, options);
        };
    }, targetId);

    await page.setViewportSize({ width: 390, height: 900 });
    await page.goto(articleRoute);

    await reachVisibleTocTargetWithTab(page);
    await page.keyboard.press('Enter');

    await expect(page.locator(`#${targetId}`)).toBeFocused();
    await expect.poll(() => page.evaluate(() => window.__tocScrollCalls.at(-1)?.behavior ?? null))
        .toBe('auto');
    await expectTargetIsNotCoveredByHeader(page);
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
