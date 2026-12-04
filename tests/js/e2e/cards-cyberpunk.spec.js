/*
 * `/cards` FILTERS THE CYBERPUNK TCG CORPUS (cyberpunk E2/5.1, ADR 0546) — the catalogue `make db-e2e` imports, read in
 * a browser.
 *
 * The game is reached through the navbar, as a reader does. The bar is the plugin's: every criterion with several
 * values is a `<select multiple>` (never a checkbox), the form submits the query string without any script of ours,
 * the criteria come back selected and as chips, and « More filters » unfolds the classifications and the CardAst
 * criteria. « Reset » (cyberpunk E2/5.2) then takes three criteria away at once and keeps the game. An effect group
 * (cyberpunk E2/5.3) selects its verbs on screen, filters the list by them, is one chip, and « Reset » clears it.
 * The current game of the session is cleared at the end (`?game=0`), so a parcours played after this one is not served
 * Cyberpunk by default.
 *
 * Two captures are written next to the task (`5.1-captures/`): the folded bar, and the bar with three criteria set; a
 * third next to the 5.2 (`5.2-captures/`): the bar with its « Reset ».
 *
 * ## What this file does NOT prove
 *
 * That each criterion counts what the corpus says (`CyberpunkCardCatalogTest`), nor that the other games render as
 * before (the HTML comparison of the task's measurements).
 */

import { expect, test } from '@playwright/test';

const CAPTURES = '../../docs/tasks/cyberpunk/E2-compilateur/5.1-captures';
const CAPTURES_RESET = '../../docs/tasks/cyberpunk/E2-compilateur/5.2-captures';
const CAPTURES_GROUPS = '../../docs/tasks/cyberpunk/E2-compilateur/5.3-captures';

test('the Cyberpunk TCG cards: multiple selectors, chips, more filters', async ({ page }) => {
    try {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/cards');
        const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
        expect(href).toMatch(/game=\d+/);
        await page.goto(href);

        const form = page.locator('form#card-filters.rb-cp-filters');
        await expect(form).toBeVisible();
        await expect(form.locator('input[type="checkbox"]')).toHaveCount(0);
        await expect(form.locator('select[multiple][name="color[]"]')).toBeVisible();
        await expect(page.locator('.rb-pagehead__count')).toHaveText(/^\s*154\s*$/);
        await expect(page.locator('#card-filters-more')).toBeHidden();
        await page.screenshot({ path: `${CAPTURES}/1-barre-repliee.png` });

        await form.locator('select[name="color[]"]').selectOption(['red', 'blue']);
        await form.locator('select[name="type[]"]').selectOption(['unit']);
        await form.locator('button', { hasText: 'More filters' }).click();
        await expect(page.locator('#card-filters-more')).toBeVisible();
        await form.locator('select[name="verb[]"]').selectOption(['draw']);
        await form.locator('.rb-cp-filters__actions button[type="submit"]').click();

        await expect(page).toHaveURL(/color%5B%5D=blue&color%5B%5D=red&type%5B%5D=unit&verb%5B%5D=draw|color/);
        await expect(page.locator('.rb-pagehead__count')).toHaveText(/\d+\s+of 154/);
        await expect(page.locator('.rb-filter-chip')).toHaveCount(4);
        await expect(form.locator('select[name="color[]"] option:checked')).toHaveCount(2);
        await expect(form.locator('select[name="verb[]"] option:checked')).toHaveText(/draw \(\d+\)/);
        await expect(form.locator('.rb-cp-filters__actions .rb-num')).toHaveText('1');

        await form.locator('button', { hasText: 'More filters' }).click();
        // The collapse animates its height: the capture waits for Bootstrap's end state, `.show` without `.collapsing`.
        await expect(page.locator('#card-filters-more')).toHaveClass(/\bshow\b/);
        await page.screenshot({ path: `${CAPTURES}/2-trois-criteres.png`, fullPage: true });

        await page.locator('.rb-filter-chip', { hasText: 'Red' }).locator('.rb-filter-chip__x').click();
        await expect(page.locator('.rb-filter-chip')).toHaveCount(3);
        await expect(form.locator('select[name="color[]"] option:checked')).toHaveText(/Blue/);

        // cyberpunk E2/5.2 — three criteria still set (Blue, Unit, draw): « Reset » keeps the game alone.
        await expect(page.locator('.rb-filter-chip')).toHaveCount(3);
        const reset = form.locator('.rb-cp-filters__actions a#card-filters-reset');
        await expect(reset).toHaveText('Reset');
        const clearAll = await page.locator('.rb-filterbar__row a.btn-link', { hasText: 'Clear all' })
            .getAttribute('href');
        await expect(reset).toHaveAttribute('href', clearAll);
        await page.screenshot({ path: `${CAPTURES_RESET}/1-reset-trois-criteres.png` });
        await reset.click();
        await expect(page).toHaveURL(/\/cards\?game=\d+$/);
        await expect(page.locator('.rb-pagehead__count')).toHaveText(/^\s*154\s*$/);
        await expect(page.locator('.rb-filter-chip')).toHaveCount(0);
        await expect(form.locator('select option:checked[value]:not([value=""])')).toHaveCount(0);
        await expect(form.locator('a#card-filters-reset')).toHaveCount(0);
        await expect(page.locator('.rb-gamepick')).toContainText('Cyberpunk TCG');

        // cyberpunk E2/5.3 (ADR 0550) — choosing an effect group selects its verbs on screen before the form is sent,
        // the list is filtered by them, the group is one chip, and « Reset » takes it away.
        await form.locator('button', { hasText: 'More filters' }).click();
        await expect(page.locator('#card-filters-more')).toHaveClass(/\bshow\b/);
        await form.locator('select[name="group[]"]').selectOption(['hand']);
        await expect(form.locator('select[name="verb[]"] option:checked')).toHaveCount(3);
        await expect(form.locator('select[name="verb[]"] option:checked')).toHaveText([/draw/, /add/, /return/]);
        await form.locator('.rb-cp-filters__foot button[type="submit"]').click();

        await expect(page.locator('.rb-pagehead__count')).toHaveText(/^\s*\d+\s+of 154\s*$/);
        await expect(page.locator('.rb-filter-chip')).toHaveCount(1);
        await expect(page.locator('.rb-filter-chip')).toContainText('Draw and hand');
        await expect(form.locator('select[name="group[]"] option:checked')).toHaveText(/Draw and hand/);
        await expect(form.locator('select[name="verb[]"] option:checked')).toHaveCount(3);
        await form.locator('button', { hasText: 'More filters' }).click();
        await expect(page.locator('#card-filters-more')).toHaveClass(/\bshow\b/);
        // Symfony's debug toolbar would sit over the group selector in a full-page capture.
        await page.screenshot({
            path: `${CAPTURES_GROUPS}/1-un-groupe-choisi.png`,
            fullPage: true,
            style: '.sf-toolbar { display: none !important; }',
        });

        await form.locator('a#card-filters-reset').click();
        await expect(page).toHaveURL(/\/cards\?game=\d+$/);
        await expect(page.locator('.rb-pagehead__count')).toHaveText(/^\s*154\s*$/);
        await expect(form.locator('select[name="group[]"] option:checked')).toHaveCount(0);
    } finally {
        await page.goto('/cards?game=0');
    }
});
