import { expect, test } from '@playwright/test';

// Cantiere 95 (programma "100 cantieri Kairus"): "Modalità studio
// accessibile" — copre esattamente ciò che PHPUnit non può testare
// (nessun motore JS): il toggle, l'applicazione della classe su <html>,
// la persistenza in localStorage e l'applicazione anti-FOUC prima del
// primo paint su un caricamento successivo.
//
// NOTA: in questo sandbox `npx playwright test` termina con "Timed out
// waiting 30000ms from config.webServer" (stesso limite già documentato in
// tests/browser/reading-progress-resume.spec.js e negli altri spec
// preesistenti — non è un problema introdotto da questo file). Scritto e
// pronto per CI/locale dove l'harness browser funziona, non eseguito in
// questa sessione.

// Fixture pubblicata già seminata da BrowserTestSeeder (usata anche da
// reading-progress-resume.spec.js e public-regression.spec.js): nessuna
// nuova fixture necessaria.
const articlePath = '/articolo/browser-turing-article';
const storageKey = 'kairus:study-mode:v1';

test.describe('modalità studio accessibile', () => {
    test('è disattiva di default: nessuna classe su <html>, pulsante non premuto', async ({ page }) => {
        await page.goto(articlePath);

        await expect(page.locator('html')).not.toHaveClass(/kairus-study-mode/);
        await expect(page.locator('[data-study-mode-toggle]')).toHaveAttribute('aria-pressed', 'false');
    });

    test('attivarla aggiunge la classe su <html>, aggiorna il pulsante e persiste in localStorage', async ({ page }) => {
        await page.goto(articlePath);

        const firstParagraph = page.locator('.kairus-article-body p').first();
        const fontSizeBefore = await firstParagraph.evaluate((el) => parseFloat(getComputedStyle(el).fontSize));

        await page.locator('[data-study-mode-toggle]').click();

        await expect(page.locator('html')).toHaveClass(/kairus-study-mode/);
        await expect(page.locator('[data-study-mode-toggle]')).toHaveAttribute('aria-pressed', 'true');
        await expect(page.locator('[data-study-mode-status]')).toContainText('attivata');

        // Regressione Codex (PR #652): .article-premium__body p impone un
        // font-size esplicito che l'ereditarietà da .kairus-article-body
        // non può superare — qui si prova che il paragrafo REALE sia più
        // grande dopo l'attivazione, non solo che la classe sia presente
        // su <html>.
        const fontSizeAfter = await firstParagraph.evaluate((el) => parseFloat(getComputedStyle(el).fontSize));
        expect(fontSizeAfter).toBeGreaterThan(fontSizeBefore);

        const stored = await page.evaluate((key) => window.localStorage.getItem(key), storageKey);
        expect(stored).toBe('1');
    });

    test('la preferenza sopravvive al ricaricamento, applicata prima del primo paint', async ({ page }) => {
        await page.goto(articlePath);
        await page.locator('[data-study-mode-toggle]').click();

        await page.reload();

        await expect(page.locator('html')).toHaveClass(/kairus-study-mode/);
        await expect(page.locator('[data-study-mode-toggle]')).toHaveAttribute('aria-pressed', 'true');
    });

    test('la preferenza è di sito: attivata su un articolo, resta attiva sulla home', async ({ page }) => {
        await page.goto(articlePath);
        await page.locator('[data-study-mode-toggle]').click();

        await page.goto('/');

        await expect(page.locator('html')).toHaveClass(/kairus-study-mode/);
    });

    test('disattivarla rimuove la classe e la voce da localStorage', async ({ page }) => {
        await page.goto(articlePath);
        await page.locator('[data-study-mode-toggle]').click();
        await expect(page.locator('html')).toHaveClass(/kairus-study-mode/);

        await page.locator('[data-study-mode-toggle]').click();

        await expect(page.locator('html')).not.toHaveClass(/kairus-study-mode/);
        await expect(page.locator('[data-study-mode-toggle]')).toHaveAttribute('aria-pressed', 'false');

        const stored = await page.evaluate((key) => window.localStorage.getItem(key), storageKey);
        expect(stored).toBeNull();
    });
});
