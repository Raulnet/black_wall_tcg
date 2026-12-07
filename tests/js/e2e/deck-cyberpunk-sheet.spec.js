/*
 * THE SHEET OF A CYBERPUNK TCG DECK, AFTER THE DESIGN (cyberpunk E6/5.2, ADR 0629, ADR 0630, ADR 0643) — `/decks/{id}`
 * against the real server.
 *
 * The sheet arrives drawn; what is held here is what is left to the browser, on three parcours:
 *
 * 1. The reference list `gig control` pasted in a new deck: its sheet has NO analysis (state `none`: no figure, the
 *    bar with « Interactions » alone); « Analyse » runs it and the page is reloaded with the drawing `current`; a copy
 *    added in the builder makes it `stale` on the sheet, the stored figures staying.
 * 2. Hanako Control (imported, analysed here when it is not): the seat switch shows the other seat's families, a link
 *    of the bar and a line of « What stands out » lead to their family, « Analyse again » redraws it, the legality
 *    unfolds, a card hovered in a block lights up in the list, a chip opens the card preview, the graph opens over the
 *    page and Escape closes it. Captures in `docs/tasks/cyberpunk/E6-design-de-l-analyse/5.2-captures/`: the whole
 *    sheet of Hanako Control and of Relic Smasher, and the graph open.
 * 3. Without an account: the analysis is read, « Analyse again » is disabled, and the server still refuses the run.
 *
 * It does not hold the figures (the PHP tests of the drawing, cyberpunk E6/3.2 to 3.4) nor a `409` (two tabs).
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const REFERENCE = readFileSync(
    new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control.txt', import.meta.url),
    'utf8',
);
const CAPTURES = '../../docs/tasks/cyberpunk/E6-design-de-l-analyse/5.2-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const SHEET = '[data-cp-sheet]';
const FAMILIES = ['draw', 'cost', 'legends', 'gigs', 'effects', 'attack', 'inter'];

/** A new deck holding the reference list, through the builder; returns its id. */
async function createReferenceDeck(page) {
    await page.goto('/decks');
    const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
    expect(href, 'the e2e base carries Cyberpunk TCG (`make db-e2e`)').toMatch(/game=\d+/);
    await page.goto(href);
    await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
    await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
    await expect(page.locator('#cp-deckbuilder[data-ready="1"]')).toBeVisible();
    await page.locator('[data-import-open]').click();
    const zone = page.locator('#cp-import');
    await zone.locator('[data-import-text]').fill(REFERENCE);
    await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/import') && r.request().method() === 'POST'),
        zone.locator('[data-import-review]').click(),
    ]);
    await zone.locator('[data-import-apply="replace"]').click();
    await expect(zone).toBeHidden();
    await expect(page.locator('[data-verdict]')).toHaveAttribute('data-state', 'pass');

    return Number(page.url().match(/\/decks\/(\d+)\/build$/)[1]);
}

async function importedId(page, name) {
    await page.goto(`/decks?game=0&q=${encodeURIComponent(name)}`);
    const href = await page.locator('a.rb-cell-link', { hasText: name }).first().getAttribute('href');

    return Number(href.match(/\/decks\/(\d+)/)[1]);
}

/** Clicks the run of the head; the page reloads on success and comes back `current`. */
async function runFromSheet(page) {
    const button = page.locator(`${SHEET} [data-cp-run]`);
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'POST'),
        page.waitForEvent('load'),
        button.click(),
    ]);
    expect(answer.status()).toBe(200);
    await expect(page.locator(SHEET)).toHaveAttribute('data-cp-state', 'current');
}

/** Opens a sheet and analyses it when the e2e base holds no current analysis of it. */
async function analysedSheet(page, id) {
    await page.goto(`/decks/${id}`);
    if (await page.locator(SHEET).getAttribute('data-cp-state') !== 'current') {
        await runFromSheet(page);
    }
}

async function inView(page, selector) {
    await expect.poll(() => page.evaluate((sel) => {
        const node = document.querySelector(sel);
        if (!node) {
            return null;
        }
        const box = node.getBoundingClientRect();

        return box.top >= 0 && box.top < window.innerHeight;
    }, selector)).toBe(true);
}

test('a deck without analysis, « Analyse » from the sheet, then outdated after a change in the builder', async ({ page }) => {
    try {
        await page.setViewportSize({ width: 1440, height: 900 });
        const id = await createReferenceDeck(page);
        await page.goto(`/decks/${id}`);

        const sheet = page.locator(SHEET);
        await expect(sheet).toHaveAttribute('data-cp-state', 'none');
        await expect(sheet.locator('[data-cp-head]')).toContainText('No analysis is stored for this deck');
        await expect(sheet.locator('[data-cp-family="inter"]')).toHaveCount(1);
        await expect(page.locator('[data-annav] .rb-cp-annav__link')).toHaveCount(2);
        await expect(page.locator('.rb-deck-aside [data-cp-synthesis="none"]')).toBeVisible();
        await expect(page.locator('.rb-stat__value')).toHaveCount(0);
        await expect(sheet.locator('[data-cp-seat-switch]')).toHaveCount(0);

        await runFromSheet(page);
        await expect(sheet.locator('[data-cp-seat-switch]')).toBeVisible();
        await expect(page.locator('[data-annav] .rb-cp-annav__link')).toHaveCount(8);
        await expect(page.locator('.rb-deck-aside .rb-stat__value')).toHaveCount(4);

        await page.goto(`/decks/${id}/build`);
        await expect(page.locator('#cp-deckbuilder[data-ready="1"]')).toBeVisible();
        const line = page.locator('[data-deck-section="main"] [data-line]').first();
        await Promise.all([
            page.waitForResponse((r) => r.url().endsWith('/cards') && r.request().method() === 'POST'),
            line.locator('[data-step="1"]').click(),
        ]);
        await page.goto(`/decks/${id}`);
        await expect(sheet).toHaveAttribute('data-cp-state', 'stale');
        await expect(sheet.locator('[data-cp-head]').first()).toContainText('Outdated analysis');
        await expect(page.locator('.rb-deck-aside [data-cp-synthesis="stale"] .rb-stat__value')).toHaveCount(4);
    } finally {
        await page.goto('/decks?game=0');
    }
});

test('Hanako Control: seats, the bar, « What stands out », Analyse again, the legality, cited cards, the graph',
    async ({ page }) => {
        try {
            await page.setViewportSize({ width: 1440, height: 900 });
            const id = await importedId(page, 'Hanako Control');
            await analysedSheet(page, id);
            const sheet = page.locator(SHEET);

            // The bar: « Deck list », then the seven families, each leading to its part.
            const bar = page.locator('[data-annav] .rb-cp-annav__link');
            await expect(bar).toHaveCount(8);
            for (const family of FAMILIES) {
                await expect(page.locator(`[data-annav] [data-goto="${family}"]`)).toHaveCount(1);
            }
            await page.locator('[data-annav] [data-goto="cost"]').click();
            await inView(page, '[data-cp-seat="first"] [data-cp-family="cost"]');
            await expect(page).toHaveURL(/#an-cost$/);
            await expect(page.locator('[data-annav] [data-goto="cost"]')).toHaveClass(/active/);

            // The seat: the second seat's families shown, the first's hidden; a link follows the seat shown.
            await sheet.locator('[data-cp-seat-switch] [data-seat="second"]').click();
            await expect(sheet).toHaveAttribute('data-cp-seat', 'second');
            await expect(sheet.locator('[data-cp-seat="second"]')).toBeVisible();
            await expect(sheet.locator('[data-cp-seat="first"]')).toBeHidden();
            await page.locator('[data-annav] [data-goto="draw"]').click();
            await inView(page, '[data-cp-seat="second"] [data-cp-family="draw"]');
            await sheet.locator('[data-cp-seat-switch] [data-seat="first"]').click();
            await expect(sheet.locator('[data-cp-seat="first"]')).toBeVisible();

            // A line of « What stands out » leads to its family.
            const signal = page.locator('.rb-deck-aside .rb-cp-signal[data-goto]').first();
            const family = await signal.getAttribute('data-goto');
            await page.evaluate(() => window.scrollTo(0, 0));
            await signal.click();
            const target = family === 'legal' ? '#an-legal'
                : (family === 'inter' ? '[data-cp-family="inter"]' : `[data-cp-seat="first"] [data-cp-family="${family}"]`);
            await inView(page, target);

            // The legality, folded, unfolds.
            await page.evaluate(() => window.scrollTo(0, 0));
            const legality = page.locator('.rb-deck-aside details.rb-cp-legalsum');
            await expect(legality.locator('.rb-legality__row').first()).toBeHidden();
            await legality.locator('summary').click();
            await expect(legality.locator('.rb-legality__row')).toHaveCount(8);
            await expect(legality.locator('.rb-legality__row').first()).toBeVisible();
            await legality.locator('summary').click();

            // A card hovered in a block lights up in the list.
            const chip = sheet.locator('[data-cp-seat="first"] .rb-cp-cardchip[data-card-id]').first();
            const cardId = await chip.getAttribute('data-card-id');
            await chip.scrollIntoViewIfNeeded();
            await chip.hover();
            await expect(page.locator(`[data-deck-line][data-cp-card="${cardId}"]`)).toHaveClass(/is-cited/);
            await expect(chip).toHaveClass(/is-cited/);
            await page.mouse.move(0, 0);
            await expect(page.locator(`[data-deck-line][data-cp-card="${cardId}"]`)).not.toHaveClass(/is-cited/);

            // A chip opens the card preview (`card-modal.js`, the sheet's own modal).
            const named = sheet.locator('[data-cp-seat="first"] .rb-cp-cardchip[data-card-preview]').first();
            await named.click();
            await expect(page.locator('#card-preview-modal')).toBeVisible();
            await expect(page.locator('#card-preview-modal [data-card-preview-title]'))
                .toHaveText(await named.getAttribute('data-card-name'));
            await page.locator('#card-preview-modal .btn-close').click();
            await expect(page.locator('#card-preview-modal')).toBeHidden();

            await page.evaluate(() => window.scrollTo(0, 0));
            await page.screenshot({ path: `${CAPTURES}/01-fiche-hanako-control.png`, fullPage: true, style: HIDE_TOOLBAR });

            // The graph opens over the page, reading `/interactions`; Escape closes it.
            const open = sheet.locator('[data-cp-graph-open]');
            await open.scrollIntoViewIfNeeded();
            const [graphAnswer] = await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/interactions') && r.request().method() === 'GET'),
                open.click(),
            ]);
            expect(graphAnswer.status()).toBe(200);
            const panel = sheet.locator('[data-cp-graph]');
            await expect(panel).toHaveClass(/rb-cp-graphview/);
            await expect(panel).toHaveAttribute('data-state', 'ready');
            await expect(panel.locator('[data-interactions-graph] svg')).toBeVisible();
            await page.screenshot({ path: `${CAPTURES}/03-graphe-ouvert-hanako-control.png`, style: HIDE_TOOLBAR });
            await page.keyboard.press('Escape');
            await expect(panel).toBeHidden();
            await expect(open).toBeFocused();

            // « Analyse again » redraws the sheet.
            await expect(sheet.locator('[data-cp-run]')).toHaveText('Analyse again');
            await runFromSheet(page);

            const relic = await importedId(page, 'Relic Smasher');
            await analysedSheet(page, relic);
            await page.screenshot({ path: `${CAPTURES}/02-fiche-relic-smasher.png`, fullPage: true, style: HIDE_TOOLBAR });
        } finally {
            await page.goto('/decks?game=0');
        }
    });

test.describe('without an account', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    test('the analysis is read, « Analyse again » is disabled and the server refuses the run', async ({ page }) => {
        try {
            const id = await importedId(page, 'gig control');
            await page.goto(`/decks/${id}`);
            const sheet = page.locator(SHEET);
            await expect(sheet).toBeVisible();
            const run = sheet.locator('[data-cp-run]');
            await expect(run).toBeDisabled();
            await expect(run).toHaveAttribute('title', 'Run again — with an account');
            const revision = Number(await sheet.getAttribute('data-cp-revision'));
            const answer = await page.request.post(`/api/cyberpunk/decks/${id}/analysis`, { data: { revision } });
            expect(answer.status()).toBe(401);
            await expect(page.locator('.rb-deck-aside details.rb-cp-legalsum')).toHaveCount(1);
        } finally {
            await page.goto('/decks?game=0');
        }
    });
});
