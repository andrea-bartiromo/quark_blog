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
            // behavior: 'instant' bypassa il CSS `html{scroll-behavior:smooth}`
            // globale del sito (public/css/style.css): senza, lo scroll
            // programmatico anima su più frame, ognuno dei quali fa
            // ripartire il debounce di 800ms nello script sotto test — su
            // una pagina lunga l'animazione può superare l'attesa qui
            // sotto e il salvataggio non arriva mai in tempo.
            window.scrollTo({top: docHeight * 0.5, left: 0, behavior: 'instant'});
        });

        // Debounce del salvataggio: 800ms + margine.
        await page.waitForTimeout(1200);

        const entries = await readEntries(page);
        expect(entries[articleSlug]).toBeTruthy();
        expect(entries[articleSlug].percent).toBeGreaterThan(0);
    });

    test('la posizione viene salvata anche navigando via prima dello scadere del debounce', async ({ page }) => {
        // Codex #645 (P2): senza il flush su `pagehide`, chi naviga via
        // entro 800ms dall'ultimo scroll perdeva la posizione, perché il
        // timeout del debounce non fa in tempo a scattare prima che la
        // pagina venga distrutta.
        await page.goto(articlePath);

        await page.evaluate(() => {
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            window.scrollTo({top: docHeight * 0.5, left: 0, behavior: 'instant'});
        });

        // Abbastanza per far scattare il listener di scroll e avviare il
        // debounce, ben al di sotto degli 800ms che lo farebbero scadere
        // naturalmente.
        await page.waitForTimeout(150);

        await page.goto('/');
        await page.goto(articlePath);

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
