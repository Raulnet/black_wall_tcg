/*
 * « RESET » IN THE FILTER BARS OF THE OTHER GAMES (cyberpunk E2/5.4, ADR 0575) — `/cards` of Riftbound (the default
 * bar) and of One Piece, read in a browser, on the corpus `make db-e2e` imports.
 *
 * Each game is reached through the navbar, as a reader does. With criteria set, « Reset » sits next to the button
 * that applies the filters; one click leaves the game alone in the url, every other criterion gone, and the game of
 * the navbar unchanged. The current game of the session is cleared at the end (`?game=0`), so a parcours played after
 * this one is not served a game by default.
 *
 * One capture per game is written next to the task (`5.4-captures/`).
 *
 * ## What this file does NOT prove
 *
 * That the bars render the same HTML as before without criteria (the HTML comparison of the task's measurements), nor
 * Cyberpunk's « Reset » (`cards-cyberpunk.spec.js`).
 */

import { expect, test } from '@playwright/test';

const CAPTURES = '../../docs/tasks/cyberpunk/E2-compilateur/5.4-captures';

/** The url of `/cards` for the game the navbar names. */
async function gameUrl(page, name) {
    await page.goto('/cards');
    const href = await page.locator('a.dropdown-item', { hasText: name }).first().getAttribute('href');
    expect(href).toMatch(/game=\d+/);

    return href;
}

test('« Reset » keeps the game in the bars of Riftbound and One Piece', async ({ page }) => {
    try {
        await page.setViewportSize({ width: 1440, height: 900 });

        // Riftbound: the default bar, folded behind « Filters »; the game is one of its chips.
        const riftbound = await gameUrl(page, 'Riftbound');
        await page.goto(`${riftbound}&q=a&sort=name_desc`);
        await page.locator('button', { hasText: 'Filters' }).first().click();
        await expect(page.locator('form#card-filters')).toHaveClass(/\bshow\b/);
        const rbReset = page.locator('form#card-filters a#card-filters-reset');
        await expect(rbReset).toHaveText('Reset');
        await expect(rbReset).toHaveAttribute('href', /^\/cards\?game=\d+$/);
        await page.screenshot({ path: `${CAPTURES}/1-riftbound.png` });
        await rbReset.click();
        await expect(page).toHaveURL(/\/cards\?game=\d+$/);
        await expect(page.locator('.rb-filter-chip')).toHaveCount(1);
        await expect(page.locator('.rb-filter-chip')).toContainText('Riftbound');
        await expect(page.locator('a#card-filters-reset')).toHaveCount(0);
        await expect(page.locator('.rb-gamepick')).toContainText('Riftbound');

        // One Piece: its own bar, always visible; the game is never one of its criteria.
        const onePiece = await gameUrl(page, 'One Piece');
        await page.goto(`${onePiece}&q=a&cost_min=2&cost_max=4`);
        const form = page.locator('form#card-filters');
        await expect(page.locator('.rb-filter-chip')).toHaveCount(2);
        const opReset = form.locator('.rb-op-filters__actions a#card-filters-reset');
        await expect(opReset).toHaveText('Reset');
        await page.screenshot({ path: `${CAPTURES}/2-one-piece.png` });
        await opReset.click();
        await expect(page).toHaveURL(/\/cards\?game=\d+$/);
        await expect(page.locator('.rb-filter-chip')).toHaveCount(0);
        await expect(form.locator('a#card-filters-reset')).toHaveCount(0);
        await expect(page.locator('.rb-gamepick')).toContainText('One Piece');
    } finally {
        await page.goto('/cards?game=0');
    }
});
