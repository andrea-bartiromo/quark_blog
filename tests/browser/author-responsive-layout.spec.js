import { expect, test } from '@playwright/test';

const viewports = [
    { name: 'mobile', width: 390, expectedTracks: 1 },
    { name: 'tablet', width: 768, expectedTracks: 1 },
    { name: 'desktop', width: 1440, expectedTracks: 2 },
];

for (const viewport of viewports) {
    test(`author archive uses ${viewport.expectedTracks} layout track(s) at ${viewport.width}px`, async ({ page }) => {
        await page.setViewportSize({ width: viewport.width, height: 900 });

        const response = await page.goto('/autore/1', { waitUntil: 'domcontentloaded' });

        expect(response).not.toBeNull();
        expect(response.status()).toBeLessThan(400);

        const layout = page.locator('.public-premium-layout--content-first');
        await expect(layout).toBeVisible();

        const dimensions = await layout.evaluate(element => ({
            gridTemplateColumns: getComputedStyle(element).gridTemplateColumns,
            pageClientWidth: document.documentElement.clientWidth,
            pageScrollWidth: document.documentElement.scrollWidth,
        }));
        const tracks = dimensions.gridTemplateColumns.trim().split(/\s+/).filter(Boolean);

        expect(tracks, `author layout tracks at ${viewport.width}px`).toHaveLength(viewport.expectedTracks);
        expect(dimensions.pageScrollWidth, `author page overflows at ${viewport.width}px`).toBeLessThanOrEqual(
            dimensions.pageClientWidth,
        );
    });
}
