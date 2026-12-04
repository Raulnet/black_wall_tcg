/*
 * THE CYBERPUNK TCG RULEBOOK ON `/rules` (cyberpunk E0/4.1) — the rulebook `make db-e2e` imports, read in a browser.
 *
 * A chapter shows an intertitle where the table-of-contents title changes (ADR 0531) and the title of a numbered
 * subtitle (`3.9 NAME`); a citation of an unnumbered title (« See 4 CARD TYPES > Gears », ADR 0535) is a link that
 * opens chapter 4 at the `GEARS` intertitle. The game is reached through the navbar, as a reader does, and the
 * current game of the session is cleared at the end (`?game=0`), so a parcours played after this one is not served
 * Cyberpunk by default.
 *
 * ## What this file does NOT prove
 *
 * That the three other rulebooks render as before: that is the HTML comparison of the task's measurements, and the
 * PHP tests of `tests/Api/Rulebook*`.
 */

import { expect, test } from '@playwright/test';

test('the Cyberpunk TCG rulebook: intertitles, a numbered subtitle, a citation of a title', async ({ page }, info) => {
    try {
        await page.goto('/rules');
        const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
        expect(href).toMatch(/game=\d+/);

        await page.goto(`${href}&section=3`);
        await expect(page.locator('h1.rb-pagehead__title')).toHaveText('Cyberpunk TCG rules');
        await expect(page.locator('#h-3-card-data')).toHaveText('CARD DATA');
        await expect(page.locator('#r-3-9 .rb-rule__body strong')).toHaveText('NAME');
        await page.screenshot({ path: info.outputPath('rules-cyberpunk-chapter-3.png'), fullPage: false });

        const citation = page.locator('#r-3-18-3 a.rb-rule__xref', { hasText: '4 CARD TYPES > Gears' });
        await expect(citation).toHaveCount(1);
        await citation.click();

        await expect(page).toHaveURL(/section=4#h-4-gears$/);
        await expect(page.locator('#h-4-gears')).toBeInViewport();
        await page.screenshot({ path: info.outputPath('rules-cyberpunk-gears.png'), fullPage: false });
    } finally {
        await page.goto('/rules?game=0');
    }
});
