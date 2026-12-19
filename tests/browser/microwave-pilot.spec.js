import { test, expect } from '@playwright/test';

const articlePath = '/articolo/perche-il-microonde-scalda-il-cibo-2';

for (const width of [390, 1440]) {
    test(`microwave pilot complete flow at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.addInitScript(() => {
            localStorage.setItem('newsletter_dismissed', String(Date.now() + 6 * 24 * 60 * 60 * 1000));
        });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));

        await page.goto(articlePath);
        await page.getByRole('button', { name: 'Solo essenziali', exact: true }).click();
        await expect(page.locator('#cookie-bar')).toBeHidden();
        const pilot = page.locator('[data-microwave-pilot]');
        await expect(pilot).toHaveCount(1);
        await expect(pilot.locator('[data-pilot-intro]')).toBeVisible();

        await pilot.locator('[data-pilot-skip]').click();
        await expect(page.locator('#microwave-pilot-resume + h2')).toBeFocused();

        await pilot.locator('[data-pilot-start]').click();

        // Prima risposta volutamente errata; poi C e A corrette.
        for (const [index, choice] of [0, 2, 0].entries()) {
            const question = pilot.locator('[data-pilot-question]').nth(index);
            await expect(question).toBeVisible();
            await expect(question.locator('[data-pilot-confirm]')).toBeDisabled();

            await question.getByRole('radio').nth(choice).check();
            await question.locator('[data-pilot-confirm]').click();

            const feedback = question.locator('[data-pilot-feedback]');
            await expect(feedback).toBeVisible();
            await expect(feedback).toBeFocused();
            await expect(question.getByRole('radio').first()).toBeDisabled();
            await expect(question.locator('[data-pilot-result]')).toHaveText(
                index === 0
                    ? 'La tua scelta non coincide con la risposta corretta.'
                    : 'La tua scelta coincide con la risposta corretta.'
            );
            await expect(feedback.getByRole('link')).toHaveAttribute('href', /^https:\/\//);

            if (index < 2) {
                await question.locator('[data-pilot-next]').click();
            }
        }

        await expect(pilot.locator('[data-pilot-closing]')).toBeVisible();
        await pilot.locator('[data-pilot-resume]').click();
        await expect(page.locator('#microwave-pilot-resume + h2')).toBeFocused();
        await expect(page.locator('[data-pilot-resume-note]')).toBeVisible();

        await pilot.locator('[data-pilot-restart]').click();
        await expect(pilot.locator('[data-pilot-intro]')).toBeVisible();
        await pilot.locator('[data-pilot-start]').click();
        const first = pilot.locator('[data-pilot-question]').first();
        await expect(first.locator('[data-pilot-confirm]')).toBeDisabled();
        await expect(first.getByRole('radio').first()).not.toBeChecked();
        await expect(first.getByRole('radio').first()).toBeEnabled();

        expect(await page.evaluate(() =>
            document.documentElement.scrollWidth <= document.documentElement.clientWidth
        )).toBe(true);
        expect(errors).toEqual([]);
    });
}

test('microwave pilot explanations remain available without JavaScript', async ({ browser, baseURL }) => {
    const context = await browser.newContext({
        baseURL,
        javaScriptEnabled: false,
        viewport: { width: 390, height: 900 },
    });
    try {
        const page = await context.newPage();
        await page.goto(articlePath);
        const questions = page.locator('[data-pilot-question]');
        await expect(questions).toHaveCount(3);

        for (let index = 0; index < 3; index++) {
            const question = questions.nth(index);
            await expect(question).toBeVisible();
            const details = question.locator('details');
            await details.locator('summary').click();
            await expect(details.getByRole('link')).toBeVisible();
            await expect(details).toContainText(
                `Risposta corretta: ${['B', 'C', 'A'][index]}.`
            );
        }
    } finally {
        await context.close();
    }
});