/*
 * THE « INTERACTIONS » TAB OF THE ONE PIECE BUILDER'S ANALYSIS DRAWER (one-piece E8/5.2) — against the real API.
 *
 * The parcours of the task: a demonstration list and a tournament list (both imported by `make db-e2e`) open their
 * drawer on « Interactions », which reads `GET …/interactions`; card, key and rule nodes are drawn with the Leader
 * distinguished and the legend; a group of more than six providers unfolds and folds on a click; a right-click isolates
 * a neighbourhood, Escape gives the whole graph back without closing the drawer, a click on the background too; the
 * list says the same thing without a drawing; what is set aside is listed under it with its served reason. Then a new
 * deck: refused without a Leader (`422`), read again once the drawer reopens after a mutation; and the state « not
 * measured », whose answer is ROUTED by Playwright (`page.route`) — the e2e server reads the artifacts on disk, so
 * a real `not_measured` would mean removing them for one test.
 *
 * It does NOT freeze a number of nodes, keys or set-aside rows: the compiler and the index move them (the 2.3 fiche
 * carries the counts). What is held is the kinds of node, the gestures and the states. It MEASURES the time to read the
 * graph and to draw it (`data-fetch-ms`, `data-render-ms`, printed). Captures go to
 * `docs/tasks/one-piece/E8-graphe-d-interaction/5.2-captures/`.
 */

import { expect, test } from '@playwright/test';

const CAPTURES = '../../docs/tasks/one-piece/E8-graphe-d-interaction/5.2-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#op-deckbuilder';
const DRAWER = '#op-analysis';
const PANEL = `${DRAWER} [data-analysis-panel="interactions"]`;

async function openImported(page, name) {
    await page.goto(`/decks?game=0&q=${encodeURIComponent(name)}`);
    const href = await page.locator('a.rb-cell-link', { hasText: name }).first().getAttribute('href');
    expect(href, `the e2e base carries « ${name} » (\`make db-e2e\`)`).toBeTruthy();
    await page.goto(`${href}/build`);
    await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
}

/** Opens the drawer, then the Interactions tab, and waits for the graph it reads. */
async function openInteractions(page, state = 'ready') {
    const drawer = page.locator(DRAWER);
    if (!(await drawer.isVisible())) {
        await page.locator('[data-analysis-handle]').click();
    }
    await expect(page.locator(`${DRAWER}.show:not(.showing)`)).toBeVisible();
    const tab = drawer.locator('[data-analysis-tab="interactions"]');
    await expect(tab).toHaveText('Interactions');
    if ((await tab.getAttribute('aria-selected')) !== 'true') {
        const [answer] = await Promise.all([
            page.waitForResponse((r) => r.url().endsWith('/interactions') && r.request().method() === 'GET'),
            tab.click(),
        ]);
        expect([200, 422]).toContain(answer.status());
    }
    const panel = page.locator(PANEL);
    await expect(panel).toHaveAttribute('data-state', state);

    return panel;
}

async function closeDrawer(page) {
    await page.locator(`${DRAWER} .btn-close`).click();
    await expect(page.locator(DRAWER)).toBeHidden();
}

const timing = async (panel) => ({
    fetchMs: Number(await panel.getAttribute('data-fetch-ms')),
    renderMs: Number(await panel.getAttribute('data-render-ms')),
    nodes: Number(await panel.getAttribute('data-nodes')),
});

test('the Interactions tab: a demonstration list, a tournament list, a group, a neighbourhood, the list, the aside',
    async ({ page }) => {
        test.setTimeout(180_000);
        await page.setViewportSize({ width: 1280, height: 900 });
        const timings = {};
        try {
            await openImported(page, 'Démonstration — Portgas D. Ace, rouge');
            let panel = await openInteractions(page);
            let graph = panel.locator('[data-interactions-graph] svg');
            for (const kind of ['card', 'key', 'rule']) {
                expect(await graph.locator(`[data-kind="${kind}"]`).count(), kind).toBeGreaterThan(0);
            }
            await expect(graph.locator('.rb-op-graph__node--leader')).toHaveCount(1);
            await expect(graph.locator('.rb-op-graph__node--leader text')).toHaveText(/^◆ /);
            await expect(graph.locator('[data-node-link^="rule:"]').first()).toHaveAttribute('href', /\/rules\/[\d.]+\?game=\d+/);
            await expect(graph.locator('[data-node-link^="card:"]').first()).toHaveAttribute('href', /^\/cards\/\d+$/);
            await expect(panel.locator('[data-interactions-legend]')).toContainText('◆ The Leader');
            timings.demonstration = await timing(panel);
            await page.screenshot({ path: `${CAPTURES}/1-une-liste-de-demonstration.png`, style: HIDE_TOOLBAR });
            await closeDrawer(page);

            await openImported(page, 'robin_dalen_11_12_2026');
            panel = await openInteractions(page);
            graph = panel.locator('[data-interactions-graph] svg');
            await expect(panel.locator('[data-interactions-legend]')).toContainText('⚔ Key: Against the opponent');
            timings.tournament = await timing(panel);
            await page.screenshot({ path: `${CAPTURES}/2-une-liste-de-tournoi.png`, style: HIDE_TOOLBAR });

            // A group of more than six providers: folded, then unfolded on a click, then folded again.
            const group = graph.locator('[data-kind="group"]').first();
            await expect(group).toHaveAttribute('data-expanded', '0');
            await expect(group.locator('text')).toHaveText(/^▸ \d+ cards$/);
            await group.scrollIntoViewIfNeeded();
            await page.screenshot({ path: `${CAPTURES}/3-un-groupe-replie.png`, style: HIDE_TOOLBAR });
            const folded = await graph.locator('[data-edge]').count();
            const groupId = await group.getAttribute('data-node');
            await group.click();
            const opened = graph.locator(`[data-node="${groupId}"]`);
            await expect(opened).toHaveAttribute('data-expanded', '1');
            expect(await graph.locator('[data-edge]').count()).toBeGreaterThan(folded);
            await page.screenshot({ path: `${CAPTURES}/4-le-groupe-deplie.png`, style: HIDE_TOOLBAR });
            await opened.click();
            await expect(opened).toHaveAttribute('data-expanded', '0');

            // A right-click isolates the paths through a key; Escape goes back, the drawer stays open.
            const key = graph.locator('[data-kind="key"]').first();
            const keyId = await key.getAttribute('data-node');
            await key.click({ button: 'right' });
            await expect(graph).toHaveAttribute('data-isolated', keyId);
            expect(await graph.locator('.is-dim').count()).toBeGreaterThan(0);
            await expect(key).not.toHaveClass(/is-dim/);
            await page.screenshot({ path: `${CAPTURES}/5-un-voisinage-isole.png`, style: HIDE_TOOLBAR });
            await page.keyboard.press('Escape');
            await expect(graph).toHaveAttribute('data-isolated', '');
            await expect(page.locator(DRAWER)).toBeVisible();
            // A click on the background goes back too.
            await key.click({ button: 'right' });
            await expect(graph).toHaveAttribute('data-isolated', keyId);
            await graph.locator('[data-graph-background]').click({ position: { x: 2, y: 2 } });
            await expect(graph).toHaveAttribute('data-isolated', '');
            await expect(graph.locator('.is-dim')).toHaveCount(0);

            // The list: the same keys without a drawing, under their families.
            const list = panel.locator('[data-interactions-list]');
            await list.locator('summary').first().click();
            expect(await list.locator('[data-key]').count()).toBe(await graph.locator('[data-kind="key"]').count());
            await list.locator('[data-key] > summary').first().click();
            await list.scrollIntoViewIfNeeded();
            await page.screenshot({ path: `${CAPTURES}/6-la-liste.png`, style: HIDE_TOOLBAR });

            // What is set aside, each part under the reason the server states.
            const aside = panel.locator('[data-interactions-aside]');
            expect(await aside.locator('[data-reason]').count()).toBeGreaterThan(0);
            await aside.locator('[data-reason]').first().scrollIntoViewIfNeeded();
            await page.screenshot({ path: `${CAPTURES}/7-les-mises-a-part.png`, style: HIDE_TOOLBAR });
        } finally {
            console.log(`interactions timings ${JSON.stringify(timings)}`);
            await page.goto('/decks?game=0');
        }
    });

test('the Interactions tab: refused without a Leader, read again after a mutation, and « not measured »',
    async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 900 });
        try {
            await page.goto('/decks');
            const item = page.locator('.dropdown-menu a.dropdown-item', { hasText: 'One Piece Card Game' }).first();
            await page.goto(await item.getAttribute('href'));
            await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
            await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
            await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();

            // No Leader: the only tab is Interactions, read when the drawer opens on it, and refused.
            await page.locator('[data-analysis-handle]').click();
            let panel = await openInteractions(page, 'refused');
            await expect(page.locator(`${DRAWER} [data-analysis-tabs] [role="tab"]`)).toHaveText(['Interactions']);
            await expect(panel.locator('[data-interactions-status]')).not.toBeEmpty();
            await closeDrawer(page);

            // A Leader chosen: reopening the drawer reads the graph again.
            await page.locator('[data-catalogue-grid] [data-choose]').first().click();
            await expect(page.locator('[data-analysis-handle]')).toHaveText('Analysis not computed');
            const reads = Number(await panel.getAttribute('data-reads'));
            await page.locator('[data-analysis-handle]').click();
            panel = page.locator(PANEL);
            await expect(panel).toHaveAttribute('data-reads', String(reads + 1));
            await expect(panel).not.toHaveAttribute('data-state', /refused|loading/);
            await closeDrawer(page);

            // « Not measured »: the server's reason, said as such — the answer routed (see the header).
            await page.route('**/interactions', (route) => route.fulfill({
                status: 200, contentType: 'application/json',
                body: JSON.stringify({ success: true, data: { status: 'not_measured',
                    reason: 'artefacts absents : lancer make onepiece-ast-generate', leader: '', nodes: {}, edges: 0,
                    families: [], cards: [], keys: [], rules: [], aside: [], outside: [] }, meta: {} }),
            }));
            await page.locator('[data-analysis-handle]').click();
            await expect(panel).toHaveAttribute('data-state', 'not-measured');
            await expect(panel.locator('[data-interactions-status]'))
                .toHaveText('Not measured — artefacts absents : lancer make onepiece-ast-generate');
            await expect(panel.locator('[data-interactions-graph] svg')).toHaveCount(0);
            await expect(page.locator(`${DRAWER}.show:not(.showing)`)).toBeVisible();
            await page.screenshot({ path: `${CAPTURES}/8-non-mesure.png`, style: HIDE_TOOLBAR });
        } finally {
            await page.goto('/decks?game=0');
        }
    });
