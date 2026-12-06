/*
 * THE ANALYSIS IN THE ONE PIECE DECK BUILDER (one-piece E2/5.4) — against the real API.
 *
 * The parcours of the task: a deck without a Leader shows the analysis's refusal and its reason; with a Leader, the
 * analysis is run on demand and shows its KPI, each field situated as a rank and its denominator; a mutation makes it
 * « outdated » — the server says so on the next read —; re-running refreshes it. Two captures go to
 * `docs/tasks/one-piece/E2-construction-de-deck/5.4-captures/`.
 *
 * The tabs (one-piece E8/5.1): one per family the server serves, under its label; the state (freshness, the re-run,
 * the refusal) stays in sight whatever the tab; the tab chosen survives the re-read a mutation triggers. Two captures
 * go to `docs/tasks/one-piece/E8-graphe-d-interaction/5.1-captures/`.
 *
 * What it does not prove: which numbers — the e2e base has no CardAst artifacts, so the ten KPI that read the compiled
 * effect may say « not measured »; the screen recopies whatever the server serves. The current game is put back to
 * « all games » at the end (`?game=0`), as in `deck-build-onepiece.spec.js`.
 */

import { expect, test } from '@playwright/test';

const CAPTURES = '../../docs/tasks/one-piece/E2-construction-de-deck/5.4-captures';
const TABS = '../../docs/tasks/one-piece/E8-graphe-d-interaction/5.1-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#op-deckbuilder';

async function createDeck(page) {
    await page.goto('/decks');
    const item = page.locator('.dropdown-menu a.dropdown-item', { hasText: 'One Piece Card Game' }).first();
    const href = await item.getAttribute('href');
    expect(href, 'the e2e base carries One Piece (`make db-e2e`)').toBeTruthy();
    await page.goto(href);
    await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
    await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
    await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
}

async function openAnalysis(page) {
    const drawer = page.locator('#op-analysis');
    if (!(await drawer.isVisible())) {
        await page.locator('[data-analysis-handle]').click();
        await expect(drawer).toBeVisible();
    }
    // Bootstrap's slide-in done (`.showing` dropped), so a capture shows the drawer in place.
    await expect(page.locator('#op-analysis.show:not(.showing)')).toBeVisible();

    return drawer;
}

async function closeAnalysis(page) {
    await page.locator('#op-analysis .btn-close').click();
    await expect(page.locator('#op-analysis')).toBeHidden();
}

async function chooseTab(drawer, label) {
    const tab = drawer.locator(`[data-analysis-tabs] [role="tab"][data-analysis-tab="family:${label}"]`);
    await expect(tab).toHaveText(label);
    await tab.click();
    await expect(tab).toHaveAttribute('aria-selected', 'true');

    return drawer.locator(`[data-analysis-panel="family:${label}"]`);
}

async function run(page, drawer) {
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'POST'),
        drawer.locator('[data-analysis-run]').click(),
    ]);
    expect(answer.status()).toBe(200);

    return answer.json();
}

test('the builder shows the analysis, says it outdated after a mutation, and a re-run refreshes it',
    async ({ page }) => {
        try {
            await createDeck(page);
            const handle = page.locator('[data-analysis-handle]');

            // No Leader: the analysis refuses the deck, and says why — never empty numbers.
            await expect(handle).toHaveText('Analysis refused');
            let drawer = await openAnalysis(page);
            await expect(drawer.locator('[data-analysis-refusal]')).toContainText('5.1.2');
            await expect(drawer.locator('[data-kpi]')).toHaveCount(0);
            // No family tab: the bar holds only the tab that reads its own route (E8/5.2).
            await expect(drawer.locator('[data-analysis-tabs] [role="tab"]')).toHaveText(['Interactions']);
            await closeAnalysis(page);

            const [placed] = await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'GET'),
                page.locator('[data-catalogue-grid] [data-choose]').first().click(),
            ]);
            expect((await placed.json()).data.status).toBe('never');
            await expect(handle).toHaveText('Analysis not computed');

            drawer = await openAnalysis(page);
            const first = await run(page, drawer);
            expect(first.data.status).toBe('analysed');
            await expect(handle).toHaveText('Analysis up to date');
            await expect(drawer.locator('[data-analysis-freshness="fresh"]')).toBeVisible();
            await expect(drawer.locator('[data-kpi]')).toHaveCount(
                first.data.families.reduce((n, family) => n + family.kpis.length, 0),
            );
            // One tab per family the server serves, under its label and in its order, then « Interactions »
            // (E8/5.2); the first one is shown.
            const tabs = drawer.locator('[data-analysis-tabs] [role="tab"]');
            await expect(tabs).toHaveText([...first.data.families.map((family) => family.label), 'Interactions']);
            await expect(tabs.first()).toHaveAttribute('aria-selected', 'true');
            const kpi = drawer.locator('[data-kpi="opening_hand"]');
            await kpi.locator('summary').click();
            await expect(kpi.locator('tbody tr').first().locator('td').nth(2))
                .toHaveText(new RegExp(`^\\d+ / \\d+`));
            await page.screenshot({ path: `${CAPTURES}/1-l-analyse-dans-le-constructeur.png`, style: HIDE_TOOLBAR });

            // Another family: its KPI in sight, the first family's out of it, the state still above the bar.
            const defense = await chooseTab(drawer, 'Defense');
            await expect(defense.locator('[data-kpi="counter_density"]')).toBeVisible();
            await expect(kpi).toBeHidden();
            await expect(drawer.locator('[data-analysis-freshness="fresh"]')).toBeVisible();
            await expect(drawer.locator('[data-analysis-run]')).toBeVisible();
            await defense.locator('[data-kpi="counter_density"] summary').click();
            await page.screenshot({ path: `${TABS}/1-un-onglet-par-famille.png`, style: HIDE_TOOLBAR });
            // The arrow keys walk the bar, as on the builder's Catalogue / Deck tabs.
            await drawer.locator('[data-analysis-tab="family:Defense"]').press('ArrowRight');
            await expect(tabs.nth(3)).toHaveAttribute('aria-selected', 'true');
            await drawer.locator('[data-analysis-tab="family:Life"]').press('ArrowLeft');
            await expect(drawer.locator('[data-analysis-tab="family:Defense"]')).toBeFocused();
            await closeAnalysis(page);

            // A mutation: the next read of the analysis says it outdated, the numbers stay shown.
            const tile = page.locator(`${BUILDER} [data-catalogue-grid] [data-tile]`).first();
            const [read] = await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'GET'),
                tile.locator('[data-step="1"]').click(),
            ]);
            expect((await read.json()).data.analysis.stale).toBe(true);
            await expect(handle).toHaveText('Analysis outdated');
            drawer = await openAnalysis(page);
            await expect(drawer.locator('[data-analysis-freshness="stale"]'))
                .toHaveText('Outdated — the deck changed since');
            // The tab chosen survives the re-read, and the outdated mark stays in sight above it.
            await expect(drawer.locator('[data-analysis-tab="family:Defense"]'))
                .toHaveAttribute('aria-selected', 'true');
            await expect(drawer.locator('[data-kpi="counter_density"]')).toBeVisible();
            await page.screenshot({ path: `${TABS}/2-l-onglet-garde-apres-une-mutation.png`, style: HIDE_TOOLBAR });
            await chooseTab(drawer, 'Draw');
            await expect(drawer.locator('[data-kpi]').first()).toBeVisible();
            await page.screenshot({ path: `${CAPTURES}/2-l-analyse-perimee-apres-une-mutation.png`,
                style: HIDE_TOOLBAR });

            const second = await run(page, drawer);
            expect(second.data.analysis.stale).toBe(false);
            expect(second.data.analysis.analysedRevision).toBe(second.data.revision);
            expect(second.data.revision).toBeGreaterThan(first.data.revision);
            await expect(drawer.locator('[data-analysis-freshness="fresh"]')).toHaveText('Up to date');
            await expect(handle).toHaveText('Analysis up to date');
        } finally {
            await page.goto('/decks?game=0');
        }
    });
