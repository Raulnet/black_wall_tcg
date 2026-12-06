/*
 * THE « INTERACTIONS » TAB OF THE CYBERPUNK TCG BUILDER'S ANALYSIS DRAWER (cyberpunk E5/5.4) — against the real API.
 *
 * The parcours of the task: the reference list `gig control` pasted in a new deck; the drawer opens empty (no analysis
 * stored) and still offers « Interactions », which reads `GET …/interactions`; card, key, rule and group nodes are
 * drawn with their legend, the Street Cred key among them; the Gig group unfolds and folds on a click; a right-click
 * isolates a neighbourhood, Escape goes back without closing the drawer; the list says the same thing without a
 * drawing; a copy added, the tab reads the graph again on the next opening. Then two imported reference decks: one
 * whose demands are tags (OLA RRG), one whose colour is fed by more than six cards (IDEAL BLUE MONO, folded).
 *
 * It does NOT freeze the list of unread demands nor a number of nodes or edges: the compiler learns forms in parallel
 * (ADR 0602), and each one it learns moves them. What is held is the kinds of node, stable keys and the gestures.
 * It MEASURES the time to read the graph and to draw it (`data-fetch-ms`, `data-render-ms`, printed). Captures go to
 * `docs/tasks/cyberpunk/E5-analyse-de-deck/5.4-captures/`.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const REFERENCE = readFileSync(
    new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control.txt', import.meta.url),
    'utf8',
);
const CAPTURES = '../../docs/tasks/cyberpunk/E5-analyse-de-deck/5.4-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#cp-deckbuilder';
const DRAWER = '#cp-analysis';
const PANEL = `${DRAWER} [data-panel="interactions"]`;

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
}

/** Opens the drawer on the Interactions tab and waits for the graph it reads. */
async function openInteractions(page, viaTab = true) {
    const answer = page.waitForResponse((r) => r.url().endsWith('/interactions') && r.request().method() === 'GET');
    await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'GET'),
        page.locator('[data-analysis-open]').click(),
    ]);
    const drawer = page.locator(DRAWER);
    await expect(drawer).toBeVisible();
    if (viaTab) {
        await drawer.locator('[data-analysis-tabs] [data-tab="interactions"]').click();
    }
    expect((await answer).status()).toBe(200);
    const panel = page.locator(PANEL);
    await expect(panel).toHaveAttribute('data-state', 'ready');

    return panel;
}

async function openImported(page, name) {
    await page.goto(`/decks?game=0&q=${encodeURIComponent(name)}`);
    const href = await page.locator('a.rb-cell-link', { hasText: name }).first().getAttribute('href');
    await page.goto(`${href}/build`);
    await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
}

const timing = async (panel) => ({
    fetchMs: Number(await panel.getAttribute('data-fetch-ms')),
    renderMs: Number(await panel.getAttribute('data-render-ms')),
    nodes: Number(await panel.getAttribute('data-nodes')),
});

test('the Interactions tab: kinds of node, legend, a group unfolded, a neighbourhood isolated, the list, a reload',
    async ({ page }) => {
        test.setTimeout(180_000);
        await page.setViewportSize({ width: 1280, height: 900 });
        const timings = {};
        try {
            await createReferenceDeck(page);
            let panel = await openInteractions(page);
            const graph = panel.locator('[data-interactions-graph] svg');
            for (const kind of ['card', 'key', 'rule', 'group']) {
                expect(await graph.locator(`[data-kind="${kind}"]`).count(), kind).toBeGreaterThan(0);
            }
            await expect(graph.locator('[data-node="key:gig:street_cred"]')).toHaveCount(1);
            await expect(graph.locator('[data-node="group:gig"] text')).toHaveText(/^changes a Gig \(\d+\)$/);
            await expect(panel.locator('[data-interactions-legend]')).toContainText('against the opponent');
            await expect(graph.locator('[data-node-link="rule:8.6.5"]')).toHaveAttribute('href', /\/rules\/8\.6\.5\?game=\d+/);
            await expect(graph.locator('[data-node-link^="card:"]').first()).toHaveAttribute('href', /^\/cards\/\d+$/);
            timings.gigControl = await timing(panel);
            await page.screenshot({ path: `${CAPTURES}/1-gig-control.png`, style: HIDE_TOOLBAR });

            // The Gig group unfolds on a click, and folds again.
            const folded = await graph.locator('[data-kind="card"]').count();
            await graph.locator('[data-node="group:gig"]').click();
            await expect(graph.locator('[data-node="group:gig"]')).toHaveAttribute('data-expanded', '1');
            expect(await graph.locator('[data-kind="card"]').count()).toBeGreaterThan(folded);
            await page.screenshot({ path: `${CAPTURES}/2-un-groupe-deplie.png`, style: HIDE_TOOLBAR });

            // A right-click isolates the paths through a key; Escape goes back, the drawer stays open.
            await graph.locator('[data-node="key:gig:street_cred"]').click({ button: 'right' });
            await expect(graph).toHaveAttribute('data-isolated', 'key:gig:street_cred');
            expect(await graph.locator('.is-dim').count()).toBeGreaterThan(0);
            await expect(graph.locator('[data-node="key:gig:street_cred"]')).not.toHaveClass(/is-dim/);
            await page.screenshot({ path: `${CAPTURES}/3-un-voisinage-isole.png`, style: HIDE_TOOLBAR });
            await page.keyboard.press('Escape');
            await expect(graph).toHaveAttribute('data-isolated', '');
            await expect(page.locator(DRAWER)).toBeVisible();
            await graph.locator('[data-node="group:gig"]').click();
            await expect(graph.locator('[data-node="group:gig"]')).toHaveAttribute('data-expanded', '0');
            // A click on the background goes back too.
            await graph.locator('[data-node="key:gig:street_cred"]').click({ button: 'right' });
            await graph.locator('[data-graph-background]').click({ position: { x: 5, y: 5 } });
            await expect(graph).toHaveAttribute('data-isolated', '');

            // The same information, without a drawing.
            const list = panel.locator('[data-interactions-list]');
            await list.locator('> summary').click();
            const street = list.locator('[data-key="key:gig:street_cred"]');
            await street.locator('summary').click();
            await expect(street).toContainText('Provided by');
            await expect(street.locator('a[href*="/rules/8.6.5"]')).toHaveCount(1);
            await street.scrollIntoViewIfNeeded();
            await page.screenshot({ path: `${CAPTURES}/4-la-liste.png`, style: HIDE_TOOLBAR });

            // A copy added: the tab reads the graph of the deck as it is now on the next opening.
            const reads = Number(await panel.getAttribute('data-reads'));
            await page.locator(`${DRAWER} .btn-close`).click();
            await expect(page.locator(DRAWER)).toBeHidden();
            const line = page.locator('[data-deck-section="main"] [data-line]').first();
            await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/cards') && r.request().method() === 'POST'),
                line.locator('[data-step="1"]').click(),
            ]);
            panel = await openInteractions(page, false);
            await expect(panel).toHaveAttribute('data-reads', String(reads + 1));
            await expect(panel.locator('[data-interactions-graph] svg [data-node="key:gig:street_cred"]')).toHaveCount(1);

            // A deck whose demands are tags.
            await openImported(page, 'OLA RRG');
            panel = await openInteractions(page);
            expect(await panel.locator('[data-interactions-graph] [data-node^="key:tag:"]').count()).toBeGreaterThan(0);
            timings.olaRrg = await timing(panel);
            await page.screenshot({ path: `${CAPTURES}/5-un-deck-a-tags.png`, style: HIDE_TOOLBAR });

            // A colour fed by more than six cards: folded into « N cards », unfolded on a click.
            await openImported(page, 'IDEAL BLUE MONO');
            panel = await openInteractions(page);
            const group = panel.locator('[data-interactions-graph] [data-node^="group:providers:"]').first();
            await expect(group.locator('text')).toHaveText(/^\d+ cards$/);
            timings.idealBlueMono = await timing(panel);
            await page.screenshot({ path: `${CAPTURES}/6-ideal-blue-mono-replie.png`, style: HIDE_TOOLBAR });
            await group.click();
            await expect(panel.locator('[data-interactions-graph] [data-node^="group:providers:"]').first())
                .toHaveAttribute('data-expanded', '1');

            await openImported(page, 'Relic Smasher');
            panel = await openInteractions(page);
            timings.relicSmasher = await timing(panel);

            console.log(`interactions timings ${JSON.stringify(timings)}`);
        } finally {
            await page.goto('/decks?game=0');
        }
    });
