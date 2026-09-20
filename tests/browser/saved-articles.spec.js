import { expect, test } from '@playwright/test';

// Cantiere 93 (programma "100 cantieri Kairus"): "Salva per dopo" — salvataggio
// locale di un articolo, senza account, e pagina /articoli-salvati che lo
// elenca/rimuove. Copre esattamente ciò che PHPUnit non può testare (nessun
// motore JS): il comportamento reale del pulsante e della lista in browser.
//
// NOTA: in questo sandbox `npx playwright test` termina con "Timed out
// waiting 30000ms from config.webServer" (stesso limite già documentato in
// tests/browser/editor-autosave.spec.js e negli altri spec preesistenti —
// non è un problema introdotto da questo file). Scritto e pronto per
// CI/locale dove l'harness browser funziona, non eseguito in questa sessione.

// Fixture pubblicata già seminata da BrowserTestSeeder (usata anche da
// public-regression.spec.js e public-primary-sources.spec.js): nessuna
// nuova fixture necessaria.
const articlePath = '/articolo/browser-turing-article';
const articleTitle = 'Turing e il browser regression harness';
const savedArticlesPath = '/articoli-salvati';
const storageKey = 'kairus:saved-articles:v1';

async function readSaved(page) {
    return page.evaluate((key) => {
        const raw = window.localStorage.getItem(key);

        return raw ? JSON.parse(raw) : [];
    }, storageKey);
}

test.describe('salvataggi locali senza account', () => {
    test('il pulsante "Salva per dopo" salva e rimuove l\'articolo dal localStorage', async ({ page }) => {
        await page.goto(articlePath);

        const button = page.locator('[data-save-for-later]');
        await expect(button).toHaveAttribute('aria-pressed', 'false');
        await expect(button).toHaveText('Salva per dopo');

        await button.click();

        await expect(button).toHaveAttribute('aria-pressed', 'true');
        await expect(button).toHaveText('Salvato ✓');

        const saved = await readSaved(page);
        expect(saved).toHaveLength(1);
        expect(saved[0].slug).toBe('browser-turing-article');

        await button.click();

        await expect(button).toHaveAttribute('aria-pressed', 'false');
        expect(await readSaved(page)).toHaveLength(0);
    });

    test('un articolo salvato resta segnato come tale dopo un reload', async ({ page }) => {
        await page.goto(articlePath);
        await page.locator('[data-save-for-later]').click();

        await page.reload();

        await expect(page.locator('[data-save-for-later]')).toHaveAttribute('aria-pressed', 'true');
    });

    test('il badge nell\'header mostra il conteggio dei salvati su ogni pagina', async ({ page }) => {
        await page.goto(articlePath);

        const badge = page.locator('[data-saved-articles-count]');
        await expect(badge).toBeHidden();

        await page.locator('[data-save-for-later]').click();
        await expect(badge).toBeVisible();
        await expect(badge).toHaveText('1');

        await page.goto('/');
        await expect(page.locator('[data-saved-articles-count]')).toHaveText('1');
    });

    test('la pagina /articoli-salvati elenca, rimuove e svuota i salvati', async ({ page }) => {
        await page.goto(articlePath);
        await page.locator('[data-save-for-later]').click();

        await page.goto(savedArticlesPath);

        await expect(page.locator('[data-saved-articles-empty]')).toBeHidden();
        const item = page.locator('.saved-articles-list__item');
        await expect(item).toHaveCount(1);
        await expect(item.getByRole('link')).toContainText(articleTitle);

        await item.getByRole('button', { name: /Rimuovi/ }).click();

        await expect(page.locator('[data-saved-articles-empty]')).toBeVisible();
        await expect(page.locator('.saved-articles-list__item')).toHaveCount(0);
    });

    test('"Svuota tutti i salvati" rimuove ogni articolo salvato in una volta', async ({ page }) => {
        await page.goto(articlePath);
        await page.locator('[data-save-for-later]').click();

        await page.goto(savedArticlesPath);
        await page.locator('[data-saved-articles-clear]').click();

        await expect(page.locator('[data-saved-articles-empty]')).toBeVisible();
        expect(await readSaved(page)).toHaveLength(0);
    });
});
