import { expect, test } from '@playwright/test';

const typo = 'come funziona il micoronde';

function searchUrl(params) {
    return '/ricerca?' + new URLSearchParams(params);
}

for (const width of [320, 390, 1440]) {
    test.describe(`search suggestion at ${width}px`, () => {
        test.use({ viewport: { width, height: 900 }, javaScriptEnabled: false });

        test('keeps the filtered URL through keyboard navigation and browser history', async ({ page }) => {
            await page.goto('/ricerca');
            const author = await page.locator('#search-author option').filter({ hasText: 'Browser Test Author' }).getAttribute('value');
            expect(author).toMatch(/^\d+$/);

            const filters = {
                categoria: 'intelligenza-artificiale',
                autore: author,
                da: '2000-01-01',
                a: '2000-01-02',
            };
            const original = searchUrl({ q: typo, ...filters, page: '3' });
            await page.goto(original);
            await expect(page.locator('#premium-search-input')).toHaveValue(typo);
            await expect(page.getByText('Nessun risultato trovato')).toBeVisible();

            const link = page.getByText('Forse cercavi', { exact: false }).getByRole('link', { name: 'microonde', exact: true });
            await expect(link).toBeVisible();
            await link.focus();
            await expect(link).toBeFocused();
            await link.press('Enter');

            const destination = searchUrl({ q: 'microonde', ...filters });
            const origin = new URL(page.url()).origin;
            await expect(page).toHaveURL(origin + destination);
            await expect(page.locator('#premium-search-input')).toHaveValue('microonde');
            await expect(page.locator('#search-category')).toHaveValue(filters.categoria);
            await expect(page.locator('#search-author')).toHaveValue(filters.autore);
            await expect(page.locator('#search-from')).toHaveValue(filters.da);
            await expect(page.locator('#search-to')).toHaveValue(filters.a);
            await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', origin + '/ricerca');
            await expect(link).toHaveCount(0);

            await page.goBack();
            await expect(page).toHaveURL(origin + original);
            await expect(link).toBeVisible();

            await page.goForward();
            await expect(page).toHaveURL(origin + destination);
            await expect(link).toHaveCount(0);
        });
    });
}

test('typos outside the observed query do not show the suggestion', async ({ page }) => {
    for (const q of ['come funziona il mciroonde', 'come funziona il microodne', 'come funziona il micrronde']) {
        await page.goto(searchUrl({ q }));
        await expect(page.locator('#premium-search-input')).toHaveValue(q);
        await expect(page.getByText('Forse cercavi', { exact: false })).toHaveCount(0);
    }
});
