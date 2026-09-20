import { expect, test } from '@playwright/test';

// Cantiere 94 (programma "100 cantieri Kairus"): "Ripresa di lettura locale
// accessibile/cancellabile" — copre esattamente ciò che PHPUnit non può
// testare (nessun motore JS): il tracciamento dello scroll, il banner di
// ripresa e le sue tre azioni (Riprendi/Ignora/Elimina).
//
// NOTA: in questo sandbox `npx playwright test` termina con "Timed out
// waiting 30000ms from config.webServer" (stesso limite già documentato in
// tests/browser/editor-autosave.spec.js e negli altri spec preesistenti —
// non è un problema introdotto da questo file). Scritto e pronto per
// CI/locale dove l'harness browser funziona, non eseguito in questa sessione.

// Fixture pubblicata già seminata da BrowserTestSeeder (usata anche da
// saved-articles.spec.js e public-regression.spec.js): nessuna nuova
// fixture necessaria.
const articlePath = '/articolo/browser-turing-article';
const articleSlug = 'browser-turing-article';
const storageKey = 'kairus:reading-progress:v1';

async function readEntries(page) {
    return page.evaluate((key) => {
        const raw = window.localStorage.getItem(key);

        return raw ? JSON.parse(raw) : {};
    }, storageKey);
}

async function seedPosition(page, percent) {
    await page.evaluate(({ key, slug, percent }) => {
        window.localStorage.setItem(key, JSON.stringify({
            [slug]: { percent, savedAtMs: Date.now() },
        }));
    }, { key: storageKey, slug: articleSlug, percent });
}

test.describe('ripresa di lettura locale', () => {
    test('scrollare per un po\' salva una posizione resumibile', async ({ page }) => {
        await page.goto(articlePath);

        await page.evaluate(() => {
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            window.scrollTo(0, docHeight * 0.5);
        });

        // Debounce del salvataggio: 800ms + margine.
        await page.waitForTimeout(1200);

        const entries = await readEntries(page);
        expect(entries[articleSlug]).toBeTruthy();
        expect(entries[articleSlug].percent).toBeGreaterThan(0);
    });

    test('una posizione salvata mostra il banner al ricaricamento', async ({ page }) => {
        await page.goto(articlePath);
        await seedPosition(page, 40);

        await page.reload();

        const banner = page.locator('[data-reading-progress-banner]');
        await expect(banner).toBeVisible();
        await expect(banner).toContainText('40%');
    });

    test('"Riprendi" nasconde il banner e annuncia lo stato', async ({ page }) => {
        await page.goto(articlePath);
        await seedPosition(page, 40);
        await page.reload();

        await page.locator('[data-reading-progress-resume]').click();

        await expect(page.locator('[data-reading-progress-banner]')).toBeHidden();
        await expect(page.locator('[data-reading-progress-status]')).toContainText('ripresa');
    });

    test('"Ignora" nasconde il banner ma non cancella la posizione salvata', async ({ page }) => {
        await page.goto(articlePath);
        await seedPosition(page, 40);
        await page.reload();

        await page.locator('[data-reading-progress-ignore]').click();
        await expect(page.locator('[data-reading-progress-banner]')).toBeHidden();

        await page.reload();
        await expect(page.locator('[data-reading-progress-banner]')).toBeVisible();
    });

    test('"Elimina" cancella la posizione: il banner non riappare al ricaricamento', async ({ page }) => {
        await page.goto(articlePath);
        await seedPosition(page, 40);
        await page.reload();

        await page.locator('[data-reading-progress-clear]').click();
        await expect(page.locator('[data-reading-progress-banner]')).toBeHidden();

        const entries = await readEntries(page);
        expect(entries[articleSlug]).toBeUndefined();

        await page.reload();
        await expect(page.locator('[data-reading-progress-banner]')).toBeHidden();
    });

    test('una posizione troppo vicina alla fine non genera un banner', async ({ page }) => {
        await page.goto(articlePath);
        await seedPosition(page, 97);

        await page.reload();

        await expect(page.locator('[data-reading-progress-banner]')).toBeHidden();
    });
});
