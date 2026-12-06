/*
 * THE ANALYSIS DRAWER OF THE CYBERPUNK TCG DECK BUILDER (cyberpunk E5/5.1) — against the real API.
 *
 * The parcours of the task: the reference list `gig control` (tracked in the plugin's `Resources/Decks/`, read here as
 * it is) pasted in a new deck; the drawer opens empty (the e2e base stores no analysis) and invites to run it; « Run »
 * stores it and draws the Draw tab, every value with its served rank; the seat select changes the €$ tables (the first
 * player exhausts two Legends on turn 1, 7.7.4: ceiling 2 against 4); the tabs draw on demand; a copy added makes the
 * analysis « outdated » because the server says so on the next read, the numbers staying; the deck cleared, a run is
 * refused with the server's reason, the outdated analysis still shown.
 *
 * It MEASURES what the fiche asks: the time to read the ~420 KB answer and to draw each tab, left by the module on the
 * drawer (`data-fetch-ms`, `data-render-ms`) and printed by the test; and the drawer at 1280 then 1024 px wide.
 * Captures go to `docs/tasks/cyberpunk/E5-analyse-de-deck/5.1-captures/`.
 *
 * The readability of the drawer (cyberpunk E5/5.6) is held on the same parcours: a probability as a percentage with
 * the served value in its title, a count as a number, the value outside the corpus marked, a card of a verb linked to
 * its page, no empty band under the drawer's title. The captures of 5.1 are redone by it.
 *
 * What it does not prove: the numbers themselves (the KPI tests, cyberpunk E5/5.3), nor a `401` (the e2e session is
 * logged in) or a `409` (a race between two tabs) — both are held by `deckbuilder-cyberpunk-analysis.test.js`.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const REFERENCE = readFileSync(
    new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control.txt', import.meta.url),
    'utf8',
);
const CAPTURES = '../../docs/tasks/cyberpunk/E5-analyse-de-deck/5.1-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#cp-deckbuilder';
const DRAWER = '#cp-analysis';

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

/** Opens the drawer and waits for THE read it triggers. */
async function openDrawer(page) {
    const drawer = page.locator(DRAWER);
    const reads = Number(await drawer.getAttribute('data-reads')) || 0;
    await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'GET'),
        page.locator('[data-analysis-open]').click(),
    ]);
    await expect(drawer).toBeVisible();
    await expect(drawer).toHaveAttribute('data-reads', String(reads + 1));

    return drawer;
}

async function closeDrawer(page) {
    await page.locator(`${DRAWER} .btn-close`).click();
    await expect(page.locator(DRAWER)).toBeHidden();
}

async function run(page, drawer, button = '[data-analysis-run]') {
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'POST'),
        drawer.locator(button).click(),
    ]);

    return answer;
}

async function tab(drawer, id) {
    await drawer.locator(`[data-analysis-tabs] [data-tab="${id}"]`).click();
    const panel = drawer.locator(`[data-panel="${id}"]`);
    await expect(panel).toBeVisible();

    return panel;
}

const ceilingT1 = (drawer) => drawer.locator('[data-kpi="budget_by_turn"] .rb-cp-analysis__pair > div').first()
    .locator('tbody tr').first().locator('td').nth(2).locator('.rb-cp-analysis__value');

test('the analysis drawer: empty, run, seats, tabs, outdated after a change, a refusal in the server\'s words',
    async ({ page }) => {
        test.setTimeout(180_000);
        await page.setViewportSize({ width: 1280, height: 900 });
        try {
            await createReferenceDeck(page);

            // Never analysed: an empty drawer that invites to run it.
            let drawer = await openDrawer(page);
            await expect(drawer).toHaveAttribute('data-state', 'empty');
            await expect(drawer.locator('[data-analysis-empty]')).toBeVisible();
            await page.screenshot({ path: `${CAPTURES}/1-le-tiroir-vide.png`, style: HIDE_TOOLBAR });

            const answer = await run(page, drawer, '[data-analysis-empty-run]');
            expect(answer.status()).toBe(200);
            const body = await answer.body();
            await expect(drawer).toHaveAttribute('data-state', 'ready');
            await expect(drawer.locator('[data-analysis-verdict]')).toHaveAttribute('data-state', 'pass');
            await expect(drawer.locator('[data-analysis-stale]')).toBeHidden();
            const draw = drawer.locator('[data-panel="draw"]');
            await expect(draw.locator('[data-kpi="opening_hand"]')).toBeVisible();
            await expect(draw.locator('[data-rank]').first()).toHaveAttribute('data-rank', /^\d+ \/ \d+$/);
            // 5.6: a probability is a percentage, its served value in the title; a count stays a number.
            const probability = draw.locator('[data-kpi="opening_hand"] .rb-cp-analysis__value[data-exact]').first();
            await expect(probability).toHaveText(/^\d{1,3}\.\d%$/);
            await expect(probability).toHaveAttribute('title', /^served value: 0?\.?\d/);
            await expect(draw.locator('[data-kpi="opening_hand"] tr', { hasText: 'Population' }).locator('td').first())
                .toHaveText('40');
            // 5.6: no empty band — the form bar follows the header.
            const header = await drawer.locator('.offcanvas-header').boundingBox();
            const bar = await drawer.locator('.rb-formbar').boundingBox();
            expect(bar.y - (header.y + header.height)).toBeLessThan(24);
            const timings = { answerBytes: body.length, renderMs: {} };
            timings.renderMs.draw = Number(await draw.getAttribute('data-render-ms'));
            await page.screenshot({ path: `${CAPTURES}/2-l-onglet-pioche.png`, style: HIDE_TOOLBAR });

            // €$: the two tables side by side, the seat select redraws them (7.7.4: 2 against 4 on turn 1).
            let eddies = await tab(drawer, 'eddies');
            timings.renderMs.eddies = Number(await eddies.getAttribute('data-render-ms'));
            await expect(ceilingT1(drawer)).toHaveText('2');
            await expect(eddies.locator('[data-kpi="budget_by_turn"]')).toContainText('no Legend of this deck has a cost');
            await drawer.locator('[data-analysis-seat]').selectOption('second');
            eddies = drawer.locator('[data-panel="eddies"]');
            await expect(ceilingT1(drawer)).toHaveText('4');
            await page.screenshot({ path: `${CAPTURES}/3-l-onglet-eddies-second-joueur.png`, style: HIDE_TOOLBAR });
            await drawer.locator('[data-analysis-seat]').selectOption('first');

            // Every other tab, drawn on demand, each timed.
            for (const id of ['sell', 'legends', 'composition', 'gigs', 'effects', 'attack', 'legality']) {
                const panel = await tab(drawer, id);
                timings.renderMs[id] = Number(await panel.getAttribute('data-render-ms'));
                if (id === 'gigs') {
                    await expect(panel.locator('[data-kpi="street_cred_by_turn"] caption'))
                        .toHaveText(['Ascending order — dice only', 'Descending order — dice only']);
                    // 5.6: a value outside the range of the corpus carries a visible mark.
                    await expect(panel.locator('[data-outside] .rb-cp-analysis__outside').first())
                        .toHaveText('outside the corpus');
                    await expect(panel.locator('[data-kpi="street_cred_by_turn"]')).toContainText('Not modelled');
                    await page.screenshot({ path: `${CAPTURES}/4-l-onglet-gigs.png`, style: HIDE_TOOLBAR });
                }
                if (id === 'effects') {
                    const verbs = panel.locator('[data-kpi="verbs"]');
                    const zero = verbs.locator('tr[data-zero]');
                    expect(await zero.count()).toBeGreaterThan(0);
                    await expect(zero.first()).toBeHidden();
                    await verbs.locator('[data-zero-toggle]').click();
                    await expect(zero.first()).toBeVisible();
                    await verbs.locator('[data-zero-toggle]').click();
                    await verbs.locator('tr[data-row="draw"] summary').click();
                    await expect(verbs.locator('tr[data-row="draw"] li').first()).toBeVisible();
                    // 5.6: a card's name leads to the page of its default printing.
                    await expect(verbs.locator('tr[data-row="draw"] li a[data-card-link]').first())
                        .toHaveAttribute('href', /^\/cards\/\d+$/);
                    await page.screenshot({ path: `${CAPTURES}/5-l-onglet-effets.png`, style: HIDE_TOOLBAR });
                }
            }
            await drawer.locator('[data-kpi="legality"] .rb-cp-analysis__grounds summary').click();
            await expect(drawer.locator('[data-kpi="legality"] .rb-cp-analysis__grounds a').first())
                .toHaveAttribute('href', /\/rules\/7\.3\?game=\d+/);

            // 1024 px: the same drawer, the same tab.
            await page.setViewportSize({ width: 1024, height: 800 });
            await tab(drawer, 'eddies');
            await page.screenshot({ path: `${CAPTURES}/6-l-onglet-eddies-a-1024.png`, style: HIDE_TOOLBAR });
            await page.setViewportSize({ width: 1280, height: 900 });

            // A copy added: the server says the analysis is outdated; nothing is cleared.
            await closeDrawer(page);
            const line = page.locator('[data-deck-section="main"] [data-line]').first();
            await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/cards') && r.request().method() === 'POST'),
                line.locator('[data-step="1"]').click(),
            ]);
            const started = Date.now();
            drawer = await openDrawer(page);
            timings.reopenMs = Date.now() - started;
            timings.fetchMs = Number(await drawer.getAttribute('data-fetch-ms'));
            await expect(drawer.locator('[data-analysis-stale]')).toBeVisible();
            await expect(drawer.locator('[data-analysis-stale]')).toHaveAttribute('data-causes', 'deck');
            await expect(drawer.locator('[data-panel="eddies"] [data-kpi="budget_by_turn"]')).toBeVisible();
            await page.screenshot({ path: `${CAPTURES}/7-l-analyse-perimee.png`, style: HIDE_TOOLBAR });

            // The deck cleared: the run is refused, in the server's words; the outdated analysis stays.
            await closeDrawer(page);
            await page.locator('[data-clear-deck]').click();
            await page.locator('.modal.show [data-confirm-accept]').click();
            await expect(page.locator('[data-deck-section="main"] [data-section-count]')).toHaveText('0 / 40–50');
            drawer = await openDrawer(page);
            const refused = await run(page, drawer);
            expect(refused.status()).toBe(422);
            const served = (await refused.json()).error;
            const message = drawer.locator('[data-analysis-message]');
            await expect(message).toHaveAttribute('data-kind', 'refused');
            await expect(message.locator('[data-diag-text]')).toHaveText(served.message);
            await expect(drawer.locator('[data-panel="eddies"] [data-kpi="budget_by_turn"]')).toBeVisible();
            await page.screenshot({ path: `${CAPTURES}/8-le-refus.png`, style: HIDE_TOOLBAR });

            console.log(`analysis timings ${JSON.stringify(timings)}`);
        } finally {
            await page.goto('/decks?game=0');
        }
    });
