/*
 * THE ANALYSIS DRAWER OF THE CYBERPUNK TCG DECK BUILDER, AFTER THE DESIGN (cyberpunk E6/5.1, ADR 0628, ADR 0633) —
 * against the real API.
 *
 * The drawer inserts the drawing of `GET …/analysis/drawing` (E6/4.1) as it is served; what is held here is what is
 * left to the browser, on two parcours:
 *
 * 1. The reference list `gig control GGY` pasted in a new deck: the drawer opens on a deck WITHOUT analysis (state
 *    `none`: Summary, Interactions, Legality, no seat switch); « Analyse » stores one and reads the drawing again (state
 *    `current`, nine tabs, the switch shown); a copy added makes it `stale` because the server says so on the next
 *    read, the figures staying; the deck cleared, the drawing and the run are refused in the server's words, the last
 *    drawing staying shown.
 * 2. Hanako Control BBG (imported by `make db-e2e`, analysed here): each tab shows its part alone — a family tab shows that
 *    family, in the seat shown, and nothing of another —, the seat switch shows the other seat's families, a line of
 *    « What stands out » leads to its tab. Each tab is captured, at 1280 px, in
 *    `docs/tasks/cyberpunk/E6-design-de-l-analyse/5.1-captures/`.
 *
 * It does not hold the numbers (the drawing's PHP tests, cyberpunk E6/3.2 to 3.4) nor a `401` or a `409` (the e2e
 * session is logged in, a race needs two tabs) — both held by `deckbuilder-cyberpunk-analysis.test.js`. The matrix
 * opened by its button is `deck-build-cyberpunk-interactions.spec.js` (cyberpunk E7/5.1).
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const REFERENCE = readFileSync(
    new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control_ggy.txt', import.meta.url),
    'utf8',
);
const CAPTURES = '../../docs/tasks/cyberpunk/E6-design-de-l-analyse/5.1-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#cp-deckbuilder';
const DRAWER = '#cp-analysis';
const DRAWING = `${DRAWER} [data-analysis-body] [data-cp-drawing]`;
const FAMILIES = ['draw', 'cost', 'legends', 'gigs', 'effects', 'attack', 'inter'];

async function createReferenceDeck(page) {
    await page.goto('/decks');
    const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
    expect(href, 'the e2e base carries Cyberpunk TCG (`make db-e2e`)').toMatch(/game=\d+/);
    await page.goto(href);
    await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
    await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
    await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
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
}

async function openImported(page, name) {
    await page.goto(`/decks?game=0&q=${encodeURIComponent(name)}`);
    const href = await page.locator('a.rb-cell-link', { hasText: name }).first().getAttribute('href');
    await page.goto(`${href}/build`);
    await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
}

/** Opens the drawer and waits for THE read of the drawing it triggers; returns that answer's status. */
async function openDrawer(page) {
    const drawer = page.locator(DRAWER);
    const reads = Number(await drawer.getAttribute('data-reads')) || 0;
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/analysis/drawing') && r.request().method() === 'GET'),
        page.locator('[data-analysis-open]').click(),
    ]);
    await expect(drawer).toBeVisible();
    await expect(drawer).toHaveAttribute('data-reads', String(reads + 1));

    return answer.status();
}

async function closeDrawer(page) {
    await page.locator(`${DRAWER} .btn-close`).click();
    await expect(page.locator(DRAWER)).toBeHidden();
}

/** « Analyse »: the `POST`, then the read of the drawing it triggers when it succeeds. */
async function run(page) {
    const drawer = page.locator(DRAWER);
    const reads = Number(await drawer.getAttribute('data-reads')) || 0;
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'POST'),
        drawer.locator('[data-analysis-run]').click(),
    ]);
    if (answer.ok()) {
        await expect(drawer).toHaveAttribute('data-reads', String(reads + 1));
    }

    return answer;
}

const tabIds = (page) => page.locator(`${DRAWING} [data-cp-tabs] [data-goto]`)
    .evaluateAll((links) => links.map((link) => link.dataset.goto));

/** Shows tab `id` and holds that its part is shown ALONE. */
async function tab(page, id) {
    const drawing = page.locator(DRAWING);
    await drawing.locator(`[data-cp-tabs] [data-goto="${id}"]`).click();
    await expect(drawing).toHaveAttribute('data-cp-tab-shown', id);
    await expect(drawing.locator(`[data-cp-tabs] [data-goto="${id}"]`)).toHaveClass(/active/);
    const panel = ['summary', 'legal'].includes(id) ? id : 'families';
    await expect(drawing.locator('[data-cp-tab]:visible')).toHaveCount(1);
    await expect(drawing.locator(`[data-cp-tab="${panel}"]`)).toBeVisible();
    if (panel === 'families') {
        await expect(drawing.locator('[data-cp-family]:visible')).toHaveCount(1);
        const seat = await drawing.getAttribute('data-cp-seat');
        const family = id === 'inter'
            ? drawing.locator('[data-cp-family="inter"]')
            : drawing.locator(`[data-cp-analysis] > [data-cp-seat="${seat}"] [data-cp-family="${id}"]`);
        await expect(family).toBeVisible();
        await expect(drawing.locator('.rb-cp-anhead:visible')).toHaveCount(id === 'inter' ? 0 : 1);
    }
}

test('the drawer after the design: no analysis, Analyse, outdated after a change, a refusal in the server\'s words',
    async ({ page }) => {
        test.setTimeout(180_000);
        await page.setViewportSize({ width: 1280, height: 900 });
        try {
            await createReferenceDeck(page);
            const drawer = page.locator(DRAWER);
            const drawing = page.locator(DRAWING);

            // Never analysed: Summary, Interactions, Legality; no seat to switch.
            expect(await openDrawer(page)).toBe(200);
            await expect(drawer).toHaveAttribute('data-state', 'none');
            await expect(drawing).toHaveAttribute('data-cp-state', 'none');
            expect(await tabIds(page)).toEqual(['summary', 'inter', 'legal']);
            await expect(drawer.locator('[data-analysis-seat]')).toBeHidden();
            await expect(drawer.locator('[data-analysis-freshness]')).toHaveText('No stored analysis');
            await expect(drawing.locator('[data-cp-tab="summary"]')).toContainText('No analysis is stored');
            await tab(page, 'inter');
            await tab(page, 'legal');

            // « Analyse »: stored, read again — nine tabs, the switch shown, the tab shown kept.
            expect((await run(page)).status()).toBe(200);
            await expect(drawer).toHaveAttribute('data-state', 'current');
            await expect(drawer.locator('[data-analysis-freshness]')).toHaveText('Up to date with the deck');
            expect(await tabIds(page)).toEqual(['summary', ...FAMILIES, 'legal']);
            await expect(drawing).toHaveAttribute('data-cp-tab-shown', 'legal');
            await expect(drawer.locator('[data-analysis-seat]')).toBeVisible();
            await expect(drawer.locator('[data-seat="first"]')).toHaveAttribute('aria-pressed', 'true');
            await tab(page, 'cost');

            // A copy added: the server says the analysis is outdated; the stored figures stay.
            await closeDrawer(page);
            const line = page.locator('[data-deck-section="main"] [data-line]').first();
            await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/cards') && r.request().method() === 'POST'),
                line.locator('[data-step="1"]').click(),
            ]);
            await openDrawer(page);
            await expect(drawer).toHaveAttribute('data-state', 'stale');
            await expect(drawer).toHaveAttribute('data-stale', '1');
            await expect(drawing).toHaveAttribute('data-cp-stale-because', 'deck');
            await expect(drawer.locator('[data-analysis-freshness]'))
                .toHaveText('Outdated — the deck changed since it was analysed');
            await expect(drawing).toHaveAttribute('data-cp-tab-shown', 'cost');
            await expect(drawing.locator('[data-cp-family="cost"]:visible .rb-cp-block').first()).toBeVisible();
            await page.screenshot({ path: `${CAPTURES}/11-gig-control-perimee.png`, style: HIDE_TOOLBAR });

            // A write while the drawer is open reads the drawing again.
            const reads = Number(await drawer.getAttribute('data-reads'));
            await page.evaluate(() => document.querySelector('[data-deck-section="main"] [data-line] [data-step="1"]')
                .click());
            await expect(drawer).toHaveAttribute('data-reads', String(reads + 1));

            // The deck cleared: the drawing and the run are refused in the server's words; the last drawing stays.
            await closeDrawer(page);
            await page.locator('[data-clear-deck]').click();
            await page.locator('.modal.show [data-confirm-accept]').click();
            await expect(page.locator('[data-deck-section="main"] [data-section-count]')).toHaveText('0 / 40–50');
            expect(await openDrawer(page)).toBe(422);
            const message = drawer.locator('[data-analysis-message]');
            await expect(message).toBeVisible();
            const refused = await run(page);
            expect(refused.status()).toBe(422);
            const served = (await refused.json()).error;
            await expect(message).toHaveAttribute('data-kind', 'refused');
            await expect(message.locator('[data-diag-text]')).toHaveText(served.message);
            await expect(drawing.locator('[data-cp-family="cost"]')).toHaveCount(2);
        } finally {
            await page.goto('/decks?game=0');
        }
    });

test('Hanako Control BBG: each tab, the seat switch, a line of « What stands out » leads to its tab', async ({ page }) => {
    test.setTimeout(180_000);
    await page.setViewportSize({ width: 1280, height: 900 });
    await openImported(page, 'Hanako Control BBG');
    await openDrawer(page);
    const drawer = page.locator(DRAWER);
    const drawing = page.locator(DRAWING);
    if ((await drawer.getAttribute('data-state')) !== 'current') {
        expect((await run(page)).status()).toBe(200);
        await expect(drawer).toHaveAttribute('data-state', 'current');
    }
    expect(await tabIds(page)).toEqual(['summary', ...FAMILIES, 'legal']);

    const timings = { fetchMs: Number(await drawer.getAttribute('data-fetch-ms')),
        renderMs: Number(await drawer.getAttribute('data-render-ms')) };
    const names = { summary: '01-summary', draw: '02-draw', cost: '03-eddies-and-cost', legends: '04-legends',
        gigs: '05-gigs', effects: '06-effects', attack: '07-attack', inter: '08-interactions', legal: '09-legality' };
    for (const id of ['summary', ...FAMILIES, 'legal']) {
        await tab(page, id);
        await drawer.locator('.offcanvas-body').evaluate((body) => body.scrollTo({ top: 0 }));
        await page.screenshot({ path: `${CAPTURES}/${names[id]}-hanako.png`, style: HIDE_TOOLBAR });
    }
    // « Open the matrix »: the matrix in large over the drawer (cyberpunk E7/5.1, in place of the graph, ADR 0657).
    await tab(page, 'inter');
    await expect(drawing.locator('[data-cp-graph-open]')).toHaveCount(0);
    await drawing.locator('[data-cp-view-open="matrix"]').click();
    await expect(drawing.locator('[data-cp-view="matrix"].rb-cp-graphview [data-cp-matrix] table')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(drawing.locator('[data-cp-view="matrix"]')).toBeHidden();
    await tab(page, 'legal');
    await drawing.locator('[data-cp-tab="legal"] summary').click();
    await expect(drawing.locator('[data-cp-tab="legal"] .rb-legality__rule').first()).toBeVisible();

    // The seat: the second seat's families shown, the first's hidden — nothing read again.
    const reads = await drawer.getAttribute('data-reads');
    await tab(page, 'cost');
    await drawer.locator('[data-seat="second"]').click();
    await expect(drawing).toHaveAttribute('data-cp-seat', 'second');
    await expect(drawer.locator('[data-seat="second"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(drawing.locator('[data-cp-analysis] > [data-cp-seat="second"]')).toBeVisible();
    await expect(drawing.locator('[data-cp-analysis] > [data-cp-seat="first"]')).toBeHidden();
    await tab(page, 'cost');
    await page.screenshot({ path: `${CAPTURES}/10-eddies-and-cost-second-seat-hanako.png`, style: HIDE_TOOLBAR });
    await expect(drawer).toHaveAttribute('data-reads', reads);
    await drawer.locator('[data-seat="first"]').click();
    await expect(drawing).toHaveAttribute('data-cp-seat', 'first');

    // A line of « What stands out » leads to the tab of its family.
    await tab(page, 'summary');
    const signal = drawing.locator('[data-cp-tab="summary"] .rb-cp-signal[data-goto]').first();
    const goto = await signal.getAttribute('data-goto');
    await signal.click();
    await expect(drawing).toHaveAttribute('data-cp-tab-shown', goto);
    await expect(page).toHaveURL(/\/decks\/\d+\/build$/);

    console.log(`drawer timings ${JSON.stringify(timings)}`);
});
