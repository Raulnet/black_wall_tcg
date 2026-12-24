/*
 * `/decks` READS A CYBERPUNK TCG DECK (cyberpunk E4/5.1) — the reference deck `gig control GGY`, which `make db-e2e`
 * imports, read in a browser.
 *
 * The game is reached through the navbar, as a reader does. The list names the deck; its page shows the three Legends,
 * the RAM Limits they give colour by colour (Red 0, Green 4, Blue 0, Yellow 2), the main deck under the headings of the
 * official list (Units, Gears, Programs) and the checklist, all green, every rule a link that opens the rulebook. The
 * current game of the session is cleared at the end (`?game=0`), so a parcours played after this one is not served
 * Cyberpunk by default.
 *
 * Two captures are written next to the task (`5.1-captures/`): the list of the game's decks, and the page of the deck.
 *
 * ## What this file does NOT prove
 *
 * That the other games render their deck pages as before (`DeckLegalityRuleOtherGamesTest`, and the HTML comparison
 * of the task's measurements), nor every line of the checklist (`DeckCyberpunkPagesTest`).
 */

import { expect, test } from '@playwright/test';

const CAPTURES = '../../docs/tasks/cyberpunk/E4-construction-de-deck/5.1-captures';
const HIDE_TOOLBAR = '.sf-toolbar { display: none !important; }';

test('a Cyberpunk TCG deck: Legends, RAM Limits, main deck by type, a linked checklist', async ({ page }) => {
    try {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/decks');
        const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
        expect(href).toMatch(/game=\d+/);
        await page.goto(href);

        const list = page.locator('[data-deck-list]');
        await expect(list).toContainText('gig control GGY');
        await page.screenshot({ path: `${CAPTURES}/1-la-liste-des-decks.png`, style: HIDE_TOOLBAR });

        await list.locator('a.rb-cell-link', { hasText: 'gig control GGY' }).click();
        await expect(page.locator('h1.rb-deckhead__title')).toHaveText('gig control GGY');
        await expect(page.locator('[data-deck-section="legends"] [data-deck-line]')).toHaveCount(3);
        await expect(page.locator('[data-ram-limit] .rb-num')).toHaveText(['0', '4', '0', '2']);
        await expect(page.locator('[data-deck-section="main"] [data-deck-type]'))
            .toHaveText([/Units\s*15/, /Gears\s*12/, /Programs\s*13/]);

        const rows = page.locator('.rb-legality .rb-legality__row');
        await expect(rows).toHaveCount(7);
        await expect(page.locator('.rb-legality__row--fail, .rb-legality__row--warn')).toHaveCount(0);
        await expect(page.locator('.rb-legality a.rb-legality__rule')).toHaveCount(7);
        await page.screenshot({ path: `${CAPTURES}/2-la-page-du-deck.png`, fullPage: true, style: HIDE_TOOLBAR });

        // The checklist is folded in the column since cyberpunk E6/5.2 (ADR 0643): unfolded, a rule leads to its page.
        await page.locator('details.rb-cp-legalsum > summary').click();
        await page.locator('.rb-legality a.rb-legality__rule', { hasText: '7.3.4' }).click();
        await expect(page).toHaveURL(/\/rules/);
        await expect(page.locator('main')).toContainText('RAM Limits');
    } finally {
        await page.goto('/decks?game=0');
    }
});

/*
 * A deck of the reference pool (cyberpunk E4/4.3) with its sideboard of seven cards: the section counted against 0 to
 * 7, not red, and the checklist eight lines, all green.
 */
test('a Cyberpunk TCG deck with a sideboard: seven cards out of 0 to 7, eight green lines', async ({ page }) => {
    try {
        await page.goto('/decks');
        const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
        await page.goto(href);

        await page.locator('[data-deck-list] a.rb-cell-link', { hasText: 'Hanako Control BBG' }).click();
        await expect(page.locator('h1.rb-deckhead__title')).toHaveText('Hanako Control BBG');
        const sideboard = page.locator('[data-deck-section="sideboard"]');
        await expect(sideboard.locator('.rb-deckgroup__count')).toHaveText('7 / 0–7');
        await expect(sideboard.locator('.rb-deckgroup__count--bad')).toHaveCount(0);
        await expect(sideboard.locator('[data-deck-line]')).toHaveCount(3);
        await expect(page.locator('.rb-legality .rb-legality__row')).toHaveCount(8);
        await expect(page.locator('.rb-legality__row--fail, .rb-legality__row--warn')).toHaveCount(0);
    } finally {
        await page.goto('/decks?game=0');
    }
});
