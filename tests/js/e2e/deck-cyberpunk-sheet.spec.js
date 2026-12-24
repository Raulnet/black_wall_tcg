/*
 * THE SHEET OF A CYBERPUNK TCG DECK, AFTER THE DESIGN (cyberpunk E6/5.2, ADR 0629, ADR 0630, ADR 0643) — `/decks/{id}`
 * against the real server.
 *
 * The sheet arrives drawn; what is held here is what is left to the browser, on three parcours:
 *
 * 1. The reference list `gig control GGY` pasted in a new deck: its sheet has NO analysis (state `none`: no figure, the
 *    bar with « Interactions » alone); « Analyse » runs it and the page is reloaded with the drawing `current`; a copy
 *    added in the builder makes it `stale` on the sheet, the stored figures staying.
 * 2. Hanako Control BBG (imported, analysed here when it is not): the seat switch shows the other seat's families, a link
 *    of the bar and a line of « What stands out » lead to their family, « Analyse again » redraws it, the legality
 *    unfolds, a card hovered in a block lights up in the list, a chip opens the card preview, the matrix opens over
 *    the page and Escape closes it (cyberpunk E7/5.1, in place of the graph). Captures in
 *    `docs/tasks/cyberpunk/E6-design-de-l-analyse/5.2-captures/`: the whole sheet of Hanako Control BBG and of
 *    Relic Smasher YYY; the matrix open in `docs/tasks/cyberpunk/E7-vues-des-interactions/5.1-captures/`.
 * 4. The matrix of the largest list (YYR River, cyberpunk E7/5.1): opened by its button, nothing read; it
 *    scrolls in its frame with its header row and its column of names stuck; a cell's detail on hover and on focus by
 *    the keyboard; a card's preview over the window, Escape closing the preview then the window; « Close ».
 * 5. The Sankey (cyberpunk E7/5.2, ADR 0646, ADR 0648): Hanako Control BBG, then the largest list — opened by its own
 *    button, the matrix closed when it opens; three columns as served, a card on both sides, a key nothing provides
 *    in the middle with no link on its left, a `printed` link dashed, links of one width, the preview from a card
 *    node, « Close » and Escape with the focus back; no console error, no request to another host nor to
 *    `/interactions`. Captures in `docs/tasks/cyberpunk/E7-vues-des-interactions/5.2-captures/` (`3x-fiche-…`).
 * 3. Without an account: the analysis is read, « Analyse again » is disabled, and the server still refuses the run.
 *
 * It does not hold the figures (the PHP tests of the drawing, cyberpunk E6/3.2 to 3.4) nor a `409` (two tabs).
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

import { expectBothSidesAndUnfed, expectSankey, logged, readSankey, watchPage } from './_cyberpunk-sankey.js';

const REFERENCE = readFileSync(
    new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control_ggy.txt', import.meta.url),
    'utf8',
);
const CAPTURES = '../../docs/tasks/cyberpunk/E6-design-de-l-analyse/5.2-captures';
const MATRIX = '../../docs/tasks/cyberpunk/E7-vues-des-interactions/5.1-captures';
const SANKEY = '../../docs/tasks/cyberpunk/E7-vues-des-interactions/5.2-captures';
const MODAL = '#card-preview-modal';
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

test('Hanako Control BBG: seats, the bar, « What stands out », Analyse again, the legality, cited cards, the matrix',
    async ({ page }) => {
        try {
            await page.setViewportSize({ width: 1440, height: 900 });
            const id = await importedId(page, 'Hanako Control BBG');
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

            // The matrix opens over the page, as the server drew it (cyberpunk E7/5.1); Escape closes it.
            await expect(sheet.locator('[data-cp-graph-open]')).toHaveCount(0);
            const open = sheet.locator('[data-cp-view-open="matrix"]');
            await expect(open).toHaveText('Open the matrix');
            await open.scrollIntoViewIfNeeded();
            await open.click();
            const panel = sheet.locator('[data-cp-view="matrix"]');
            await expect(panel).toHaveClass(/rb-cp-graphview/);
            await expect(panel.locator('[data-cp-matrix] table')).toBeVisible();
            await expect(panel.locator('[data-cp-view-close]')).toBeFocused();
            await page.screenshot({ path: `${MATRIX}/20-fiche-hanako.png`, style: HIDE_TOOLBAR });
            await page.keyboard.press('Escape');
            await expect(panel).toBeHidden();
            await expect(open).toBeFocused();

            // « Analyse again » redraws the sheet.
            await expect(sheet.locator('[data-cp-run]')).toHaveText('Analyse again');
            await runFromSheet(page);

            const relic = await importedId(page, 'Relic Smasher YYY');
            await analysedSheet(page, relic);
            await page.screenshot({ path: `${CAPTURES}/02-fiche-relic-smasher.png`, fullPage: true, style: HIDE_TOOLBAR });
        } finally {
            await page.goto('/decks?game=0');
        }
    });

test('the matrix of the largest list: scrolled with its headers stuck, a cell\'s detail, the preview, the close',
    async ({ page }) => {
        test.setTimeout(120_000);
        await page.setViewportSize({ width: 1280, height: 900 });
        const graphReads = [];
        page.on('request', (request) => {
            if (request.url().endsWith('/interactions')) {
                graphReads.push(request.url());
            }
        });
        try {
            await page.goto(`/decks/${await importedId(page, 'YYR River')}`);
            const sheet = page.locator(SHEET);
            const open = sheet.locator('[data-cp-view-open="matrix"]');
            await open.scrollIntoViewIfNeeded();
            await open.click();
            const view = sheet.locator('[data-cp-view="matrix"]');
            await expect(view).toBeVisible();
            await expect(view).toHaveAttribute('role', 'dialog');
            await expect(view).toHaveAttribute('aria-label', 'Cards × keys');
            await expect(open).toHaveAttribute('aria-expanded', 'true');
            await page.screenshot({ path: `${MATRIX}/21-fiche-yyr-river.png`, style: HIDE_TOOLBAR });

            // The frame scrolls both ways; its corner and its column of names stay at its edge.
            const frame = view.locator('.rb-cp-matrix__frame');
            const measure = await frame.evaluate((node) => {
                node.scrollTo({ left: 420, top: 260 });
                const box = node.getBoundingClientRect();
                const corner = node.querySelector('.rb-cp-matrix__corner').getBoundingClientRect();
                const name = node.querySelector('th[scope="row"]').getBoundingClientRect();

                return { left: node.scrollLeft, top: node.scrollTop, cornerX: corner.left - box.left,
                    cornerY: corner.top - box.top, nameX: name.left - box.left };
            });
            expect(measure.left, JSON.stringify(measure)).toBeGreaterThan(0);
            expect(measure.top).toBeGreaterThan(0);
            expect(Math.abs(measure.cornerX)).toBeLessThanOrEqual(2);
            expect(Math.abs(measure.cornerY)).toBeLessThanOrEqual(2);
            expect(Math.abs(measure.nameX)).toBeLessThanOrEqual(2);
            await page.screenshot({ path: `${MATRIX}/22-fiche-yyr-river-defile.png`, style: HIDE_TOOLBAR });
            console.log(`sheet matrix scroll ${JSON.stringify(measure)}`);

            // A cell's detail on hover, then on focus by the keyboard.
            await frame.evaluate((node) => node.scrollTo({ left: 0, top: 0 }));
            const cell = view.locator('td.rb-cp-matrix__cell[tabindex="0"]').nth(2);
            await cell.hover();
            await expect(cell.locator('.rb-cp-matrix__tip')).toBeVisible();
            await page.screenshot({ path: `${MATRIX}/23-fiche-case-survolee.png`, style: HIDE_TOOLBAR });
            await page.mouse.move(0, 0);
            await expect(cell.locator('.rb-cp-matrix__tip')).toBeHidden();
            await frame.focus();
            let reached = false;
            for (let i = 0; i < 8 && !reached; i += 1) {
                await page.keyboard.press('Tab');
                reached = await page.evaluate(() => document.activeElement.matches('td.rb-cp-matrix__cell'));
            }
            expect(reached, 'a cell is reached by Tab from the frame').toBe(true);
            await expect(view.locator('td.rb-cp-matrix__cell:focus .rb-cp-matrix__tip')).toBeVisible();
            await page.screenshot({ path: `${MATRIX}/24-fiche-case-au-focus.png`, style: HIDE_TOOLBAR });

            // A card's preview over the window: Escape closes the preview, then the window.
            const card = view.locator('th[scope="row"] a[data-card-preview]').first();
            await card.click();
            await expect(page.locator(MODAL)).toBeVisible();
            await expect(page.locator(`${MODAL} [data-card-preview-title]`))
                .toHaveText(await card.getAttribute('data-card-name'));
            await page.waitForTimeout(400);
            await page.screenshot({ path: `${MATRIX}/25-fiche-apercu.png`, style: HIDE_TOOLBAR });
            await page.keyboard.press('Escape');
            await expect(page.locator(MODAL)).toBeHidden();
            await expect(view).toBeVisible();
            await page.keyboard.press('Escape');
            await expect(view).toBeHidden();
            await expect(open).toBeFocused();
            await expect(open).toHaveAttribute('aria-expanded', 'false');

            // Opened again by the keyboard (its button holds the focus); « Close » closes it too.
            await open.press('Enter');
            await expect(view).toBeVisible();
            await expect(view.locator('.rb-cp-graphview__head')).toBeInViewport();
            await view.locator('[data-cp-view-close]').click();
            await expect(view).toBeHidden();
            await expect(open).toBeFocused();
            expect(graphReads, 'the window reads nothing: the matrix is in the page').toEqual([]);
        } finally {
            await page.goto('/decks?game=0');
        }
    });

test('the Sankey: its own button, three columns, a card on both sides, a key nothing provides, the preview, the close',
    async ({ page, baseURL }) => {
        test.setTimeout(120_000);
        await page.setViewportSize({ width: 1280, height: 1000 });
        const seen = watchPage(page, baseURL);
        try {
            await page.goto(`/decks/${await importedId(page, 'Hanako Control BBG')}`);
            const sheet = page.locator(SHEET);
            const matrix = sheet.locator('[data-cp-view-open="matrix"]');
            const open = sheet.locator('[data-cp-view-open="sankey"]');
            await expect(open).toHaveText('Open the Sankey');
            await expect(open).toHaveAttribute('aria-controls', 'an-inter-sankey');
            const view = sheet.locator('[data-cp-view="sankey"]');
            await expect(view).toBeHidden();

            // One view at a time: the matrix open, the Sankey's button (under the window) closes it.
            await matrix.scrollIntoViewIfNeeded();
            await matrix.click();
            await expect(sheet.locator('[data-cp-view="matrix"]')).toBeVisible();
            await open.evaluate((button) => button.click());
            await expect(sheet.locator('[data-cp-view="matrix"]')).toBeHidden();
            await expect(matrix).toHaveAttribute('aria-expanded', 'false');
            await expect(view).toBeVisible();
            await expect(view).toHaveClass(/rb-cp-graphview/);
            await expect(view).toHaveAttribute('role', 'dialog');
            await expect(view).toHaveAttribute('aria-label', 'Cards → keys → cards');
            await expect(view.locator('[data-cp-view-close]')).toBeFocused();
            await expect(open).toHaveAttribute('aria-expanded', 'true');

            const measure = await readSankey(view);
            console.log(`sheet sankey Hanako ${logged(measure)}`);
            expectSankey(measure);
            expectBothSidesAndUnfed(measure);
            await page.screenshot({ path: `${SANKEY}/30-fiche-sankey-hanako.png`, style: HIDE_TOOLBAR });

            // A card node opens the preview; Escape closes the preview, then the window.
            const card = view.locator('a.rb-cp-sankey__node--card[data-card-preview]').first();
            const name = await card.getAttribute('data-card-name');
            await card.click();
            await expect(page.locator(MODAL)).toBeVisible();
            await expect(page.locator(`${MODAL} [data-card-preview-title]`)).toHaveText(name);
            await page.waitForTimeout(400);
            await page.screenshot({ path: `${SANKEY}/32-fiche-sankey-apercu.png`, style: HIDE_TOOLBAR });
            await page.keyboard.press('Escape');
            await expect(page.locator(MODAL)).toBeHidden();
            await expect(view).toBeVisible();
            await page.keyboard.press('Escape');
            await expect(view).toBeHidden();
            await expect(open).toBeFocused();
            await expect(open).toHaveAttribute('aria-expanded', 'false');

            // Opened again by the keyboard: drawn once; a rule is a link to `/rules`; « Close » closes it.
            await open.press('Enter');
            await expect(view).toBeVisible();
            await expect(view.locator('svg[role="img"]')).toHaveCount(1);
            await expect(view.locator('a.rb-cp-sankey__node--rule').first()).toHaveAttribute('href', /^\/rules/);
            await view.locator('[data-cp-view-close]').click();
            await expect(view).toBeHidden();
            await expect(open).toBeFocused();

            // The largest list.
            await page.goto(`/decks/${await importedId(page, 'YYR River')}`);
            await sheet.locator('[data-cp-view-open="sankey"]').scrollIntoViewIfNeeded();
            await sheet.locator('[data-cp-view-open="sankey"]').click();
            await expect(view).toBeVisible();
            const large = await readSankey(view);
            console.log(`sheet sankey YYR River ${logged(large)}`);
            expectSankey(large);
            await page.screenshot({ path: `${SANKEY}/31-fiche-sankey-yyr-river.png`, style: HIDE_TOOLBAR });

            expect(seen.errors, 'no console error').toEqual([]);
            expect(seen.foreign, 'no request leaves the site').toEqual([]);
            expect(seen.graph, 'nothing reads /interactions').toEqual([]);
        } finally {
            await page.goto('/decks?game=0');
        }
    });

test.describe('without an account', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    test('the analysis is read, « Analyse again » is disabled and the server refuses the run', async ({ page }) => {
        try {
            const id = await importedId(page, 'gig control GGY');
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
