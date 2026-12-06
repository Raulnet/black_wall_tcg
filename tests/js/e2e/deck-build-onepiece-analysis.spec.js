/*
 * THE ANALYSIS IN THE ONE PIECE DECK BUILDER (one-piece E2/5.4) — against the real API.
 *
 * The parcours of the task: a deck without a Leader shows the analysis's refusal and its reason; with a Leader, the
 * analysis is run on demand and shows its KPI, each field situated as a rank and its denominator; a mutation makes it
 * « outdated » — the server says so on the next read —; re-running refreshes it. Two captures go to
 * `docs/tasks/one-piece/E2-construction-de-deck/5.4-captures/`.
 *
 * What it does not prove: which numbers — the e2e base has no CardAst artifacts, so the ten KPI that read the compiled
 * effect may say « not measured »; the screen recopies whatever the server serves. The current game is put back to
 * « all games » at the end (`?game=0`), as in `deck-build-onepiece.spec.js`.
 */

import { expect, test } from '@playwright/test';

const CAPTURES = '../../docs/tasks/one-piece/E2-construction-de-deck/5.4-captures';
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

    return drawer;
}

async function closeAnalysis(page) {
    await page.locator('#op-analysis .btn-close').click();
    await expect(page.locator('#op-analysis')).toBeHidden();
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
            const kpi = drawer.locator('[data-kpi="opening_hand"]');
            await kpi.locator('summary').click();
            await expect(kpi.locator('tbody tr').first().locator('td').nth(2))
                .toHaveText(new RegExp(`^\\d+ / \\d+`));
            await page.screenshot({ path: `${CAPTURES}/1-l-analyse-dans-le-constructeur.png`, style: HIDE_TOOLBAR });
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
