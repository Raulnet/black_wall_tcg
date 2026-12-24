/*
 * THE « EDIT » BUTTON OF A DECK'S PAGE (ecrans E2/5.1, ADR 0623) — the reference Cyberpunk deck `gig control GGY`,
 * which `make db-e2e` imports, opened from its page into its builder.
 *
 * The deck is imported: the builder opens read-only (`data-deck-writable="0"`), as it does from its url — the button
 * changes nothing of what the builder does with a deck. The current game of the session is cleared at the end
 * (`?game=0`), so a parcours played after this one is not served Cyberpunk by default.
 *
 * One capture is written next to the task (`5.1-captures/`): the page of the deck, its « Edit » button in the header.
 *
 * ## What this file does NOT prove
 *
 * That a game without a builder shows no button, nor the other two games' buttons (`DeckShowPageTest`,
 * `DeckOnePiecePagesTest`).
 */

import { expect, test } from '@playwright/test';

const CAPTURES = '../../docs/tasks/ecrans/E2-fiche-de-deck/5.1-captures';
const HIDE_TOOLBAR = '.sf-toolbar { display: none !important; }';

test('the page of a deck opens its builder through « Edit »', async ({ page }) => {
    try {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/decks');
        const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
        expect(href).toMatch(/game=\d+/);
        await page.goto(href);
        await page.locator('[data-deck-list] a.rb-cell-link', { hasText: 'gig control GGY' }).click();
        await expect(page.locator('h1.rb-deckhead__title')).toHaveText('gig control GGY');

        const edit = page.locator('.rb-deckhead__actions a', { hasText: 'Edit' });
        await expect(edit).toHaveCount(1);
        await expect(edit).toHaveAttribute('href', /\/decks\/\d+\/build$/);
        await page.screenshot({ path: `${CAPTURES}/1-la-fiche-et-son-bouton-edit.png`, style: HIDE_TOOLBAR });

        await edit.click();
        await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
        await expect(page.locator('#cp-deckbuilder')).toHaveAttribute('data-deck-writable', '0');
        await expect(page.locator('.breadcrumb-item.active')).toHaveText('Building');
    } finally {
        await page.goto('/decks?game=0');
    }
});
