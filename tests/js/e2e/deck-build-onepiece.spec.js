/*
 * THE ONE PIECE DECK BUILDER (one-piece E2/5.2) — a deck composed in the browser, against the real API.
 *
 * The parcours of the task: create a deck under One Piece, choose a Leader, put cards until 50, watch the verdict
 * go from « Not legal » to « Construction holds », meet a fifth copy refused by the step, and « Done ». Since E2/5.2.1,
 * between the Leader and the first card: filter by the first Set of the served list, then « Change Leader » and
 * renounce — the original Leader is still there, on screen and in the API's state.
 *
 * <a id="ce-qui-nest-pas-eprouve"></a>
 * ## What this file does NOT prove
 *
 * Which Leader or which cards: it takes the first ones the catalogue serves, and asserts only what the screen must
 * do with whatever comes — the server decides, the screen recopies. No image is loaded (the e2e base imports the
 * corpus without them) : the tiles show their number, which is the design's placeholder. « Legal » is never
 * reached — format legality stays open by construction (design spec §5.1), so « Construction holds » is the end.
 *
 * <a id="le-contexte-de-jeu"></a>
 * ## The current game is in the SESSION, and it is put back
 *
 * Creating a deck under One Piece makes One Piece the current game of the server session — the same cookie every
 * other file of this suite reuses (`.auth/player.json`). The `finally` clears it (`?game=0`), so a Riftbound
 * parcours played after this one is not served One Piece by default.
 *
 * <a id="import-et-onglets"></a>
 * ## « Import a list » and the tabs under 1200 px (E2/5.3)
 *
 * The second parcours pastes a REAL list — `koala_hand_cream_11_10_2026`, the JSON array of onepiecetopdecks (ADR
 * 0198), read from the plugin's `Resources/Decks/` as it is tracked —, sees the served preview, applies it and finds
 * 50 / 50; then pastes a faulty array (a printing id, an unknown number), sees each diagnostic at its `element N`,
 * and checks through the API that nothing was written, the forced `POST …/import` included. At 1000 px wide, the two
 * panels become two tabs and the verdict stays visible on both.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const KOALA = new URL(
    '../../../src/Plugin/OnePieceCardGame/Resources/Decks/koala_hand_cream_11_10_2026.txt',
    import.meta.url,
);
const FAULTY = '["faulty","OP12-081","OP16-001_p1","OP99-999"]';

const GAME = 'One Piece Card Game';
const BUILDER = '#op-deckbuilder';

/**
 * The Symfony debug toolbar of the `dev` server is fixed at the bottom of the window: a tile scrolled to the bottom
 * edge sits under it, and Playwright then waits for a click the toolbar intercepts (measured on the first passes of
 * this file). Hidden for this parcours only, by a style the test adds — the screen is not changed for it.
 */
async function hideDebugToolbar(page) {
    await page.addInitScript(() => {
        document.addEventListener('DOMContentLoaded', () => {
            const style = document.createElement('style');
            style.textContent = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
            document.head.append(style);
        });
    });
}

async function openOnePieceDecks(page) {
    await page.goto('/decks');
    const item = page.locator('.dropdown-menu a.dropdown-item', { hasText: GAME }).first();
    const href = await item.getAttribute('href');
    expect(href, 'the e2e base carries One Piece (`make db-e2e`)').toBeTruthy();
    await page.goto(href);
}

async function createDeck(page) {
    await openOnePieceDecks(page);
    await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
    await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
    await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();

    return page.url().match(/\/decks\/(\d+)\/build$/)[1];
}

async function review(page, text) {
    const zone = page.locator('#op-import');
    if (!(await zone.isVisible())) {
        await page.locator('[data-import-open]').click();
        await expect(zone).toBeVisible();
    }
    await zone.locator('[data-import-text]').fill(text);
    await expect(zone.locator('[data-import-apply]')).toBeDisabled();
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/import/review')),
        zone.locator('[data-import-review]').click(),
    ]);

    return { zone, body: await answer.json() };
}

async function addOne(page, number, expected) {
    const tile = page.locator(`${BUILDER} [data-catalogue-grid] [data-tile][data-number="${number}"]`);
    await tile.locator('[data-step="1"]').click();
    await expect(tile.locator(`[data-quantity="${expected}"]`)).toBeVisible();
}

test('a One Piece deck is built to 50 cards, its verdict follows the server, and the step stops at its limit',
    async ({ page }) => {
        await hideDebugToolbar(page);
        try {
            await openOnePieceDecks(page);
            await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
            await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
            const deckId = page.url().match(/\/decks\/(\d+)\/build$/)[1];

            const builder = page.locator(`${BUILDER}[data-ready="1"]`);
            await expect(builder).toBeVisible();
            const verdict = page.locator('[data-verdict]');

            // Step zero: no Leader, the catalogue offers Leaders only, and the verdict fails.
            await expect(page.locator('[data-leader-empty]')).toBeVisible();
            await expect(verdict).toHaveAttribute('data-state', 'fail');
            await expect(page.locator('[data-catalogue-count]')).toHaveText(/Leaders?$/);

            await page.locator('[data-catalogue-grid] [data-choose]').first().click();
            await expect(page.locator('[data-leader-slot] [data-leader]')).toBeVisible();
            await expect(page.locator('[data-catalogue-count]')).toHaveText(/cards?$/);
            await expect(page.locator('[data-hidden-label]')).toHaveText(/cards? hidden: /);
            await expect(page.locator('[data-save-state]')).toHaveAttribute('data-state', 'saved');
            const leader = await page.locator('[data-leader-slot] [data-leader]').getAttribute('data-leader');

            // E2/5.2.1 — the Set list is the served vocabulary; choosing one asks the server, which filters.
            const setSelect = page.locator('[data-filter="set"]');
            const setCount = await setSelect.locator('option').count();
            expect(setCount, 'the Sets of the game, after « All Sets »').toBeGreaterThan(1);
            const firstSet = await setSelect.locator('option').nth(1).getAttribute('value');
            const [filtered] = await Promise.all([
                page.waitForResponse((r) => r.url().includes('/catalog?') && r.url().includes(`set=${firstSet}`)),
                setSelect.selectOption(firstSet),
            ]);
            const filteredBody = await filtered.json();
            expect(filteredBody.data.criteria.set).toBe(firstSet);
            await expect(page.locator('[data-catalogue-grid] [data-tile]')).toHaveCount(filteredBody.data.entries.length);
            await Promise.all([
                page.waitForResponse((r) => r.url().includes('/catalog') && !r.url().includes('set=')),
                setSelect.selectOption(''),
            ]);

            // E2/5.2.1 — « Change Leader » offers the Leaders without removing the one in place; renouncing keeps it.
            await page.locator('[data-change-leader]').click();
            await expect(page.locator('[data-catalogue-count]')).toHaveText(/Leaders?$/);
            await expect(page.locator('[data-keep-leader]')).toBeVisible();
            await expect(page.locator('[data-leader-slot] [data-leader]')).toHaveAttribute('data-leader', leader);
            const during = await (await page.request.get(`/api/onepiece/decks/${deckId}`)).json();
            expect(during.data.leader.number, 'opening the choice writes nothing').toBe(leader);
            await page.locator('[data-keep-leader]').click();
            await expect(page.locator('[data-catalogue-count]')).toHaveText(/cards?$/);
            await expect(page.locator('[data-change-leader]')).toBeVisible();
            const after = await (await page.request.get(`/api/onepiece/decks/${deckId}`)).json();
            expect(after.data.leader.number, 'renouncing keeps the original Leader').toBe(leader);

            const numbers = await page.locator('[data-catalogue-grid] [data-tile]')
                .evaluateAll((tiles) => tiles.slice(0, 13).map((tile) => tile.dataset.number));
            expect(numbers.length, 'at least 13 card numbers in the Leader’s colours').toBe(13);

            // 12 × 4 + 2 = 50, each click answered by the complete state.
            for (const [index, number] of numbers.entries()) {
                const copies = index < 12 ? 4 : 2;
                for (let copy = 1; copy <= copies; copy += 1) {
                    await addOne(page, number, copy);
                }
            }

            await expect(page.locator('[data-buildcount] [data-count-n]')).toHaveText('50');
            await expect(page.locator('[data-save-state]')).toHaveAttribute('data-state', 'saved');
            await expect(verdict).toHaveAttribute('data-state', 'open');
            await expect(page.locator('[data-verdict-label]')).toHaveText(/^Construction holds/);

            // A fifth copy: the « + » of a number at its limit is closed, and its title cites the rule.
            const first = page.locator(`${BUILDER} [data-catalogue-grid] [data-tile][data-number="${numbers[0]}"]`);
            const plus = first.locator('[data-step="1"]');
            const max = await first.locator('.rb-quota__n small').textContent();
            if (max.includes('∞')) {
                test.info().annotations.push({ type: 'note', description: `${numbers[0]} has no limit` });
            } else {
                await expect(plus).toBeDisabled();
                await expect(plus).toHaveAttribute('title', /rule 5\.1\.2\.3/);
                await plus.click({ force: true });
                await expect(first.locator('[data-quantity="4"]')).toBeVisible();
                await expect(page.locator('[data-buildcount] [data-count-n]')).toHaveText('50');
            }

            // The deck line carries the same step; the Text view is the import format.
            const line = page.locator(`[data-deck-list] [data-line="${numbers[0]}"]`);
            await expect(line).toBeVisible();
            await page.locator('[data-deck-view="text"]').click();
            await expect(page.locator('[data-deck-text]')).toContainText(`4x${numbers[0]}`);

            // The drawer holds the checklist; format legality carries §20, never a rule.
            await page.getByRole('button', { name: 'Deck status' }).click();
            await expect(page.locator('[data-check="formatLegality"] .rb-legality__rule')).toHaveText('§20');
            await expect(page.locator('[data-check="deckSize"]')).toHaveAttribute('data-status', 'pass');
            await page.locator('#op-deck-status .btn-close').click();

            await page.locator('[data-done]').click();
            await expect(page).toHaveURL(new RegExp(`/decks/${deckId}$`));
        } finally {
            await page.goto('/decks?game=0');
        }
    });

test('a real list is reviewed then applied, a faulty one is placed and writes nothing, and under 1200 px the panels '
    + 'are tabs', async ({ page }) => {
    await hideDebugToolbar(page);
    try {
        const deckId = await createDeck(page);
        const stateOf = async () => (await page.request.get(`/api/onepiece/decks/${deckId}`)).json();

        // The zone warns before anything: the list REPLACES the deck in progress.
        await page.locator('[data-import-open]').click();
        await expect(page.locator('#op-import [data-import-warning]')).toContainText('replaces');

        const koala = readFileSync(KOALA, 'utf8').trim();
        const clean = await review(page, koala);
        expect(clean.body.data.ok, 'the tracked list applies to the e2e corpus').toBe(true);
        await expect(clean.zone.locator('[data-import-verdict]')).toHaveAttribute('data-import-verdict', 'ok');
        await expect(clean.zone.locator('[data-import-leader]')).toHaveAttribute('data-import-leader', 'OP12-081');
        await expect(clean.zone.locator('[data-import-summary]')).toHaveText(/^Leader OP12-081 · 50 cards · /);
        await expect(clean.zone.locator('[data-import-gutter]')).toHaveText('1');
        const before = await stateOf();
        expect(before.data.leader, 'the review wrote nothing').toBeNull();

        // Apply: the composition is replaced and the screen re-renders from the answer.
        await clean.zone.locator('[data-import-apply]').click();
        await expect(page.locator('[data-leader-slot] [data-leader]')).toHaveAttribute('data-leader', 'OP12-081');
        await expect(page.locator('[data-buildcount] [data-count-n]')).toHaveText('50');
        await expect(page.locator('[data-buildcount] [data-count-target]')).toHaveText(/\/ 50/);
        await expect(page.locator('[data-save-state]')).toHaveAttribute('data-state', 'saved');
        await expect(page.locator('#op-import')).toBeHidden();
        const applied = await stateOf();
        expect(applied.data.leader.number).toBe('OP12-081');
        expect(applied.data.counter.count).toBe(50);

        // A faulty array: each diagnostic at its served place, « Apply » closed.
        const faulty = await review(page, FAULTY);
        expect(faulty.body.data.ok).toBe(false);
        await expect(faulty.zone.locator('[data-import-verdict]')).toHaveAttribute('data-import-verdict', 'blocked');
        const printing = faulty.zone.locator('[data-diagnostic="printing_id"]');
        await expect(printing).toHaveAttribute('data-locus', 'element 3');
        await expect(printing).toContainText('✕ Blocking');
        await expect(printing).toContainText('OP16-001_p1');
        await expect(faulty.zone.locator('[data-diagnostic="unknown_card"]')).toHaveAttribute('data-locus', 'element 4');
        await expect(faulty.zone.locator('[data-import-apply]')).toBeDisabled();

        // Forced past the screen, the server refuses with the review, and nothing was written.
        const forced = await page.request.post(`/api/onepiece/decks/${deckId}/import`, { data: { text: FAULTY } });
        expect(forced.status()).toBe(422);
        const refusal = await forced.json();
        expect(refusal.error.code).toBe('LIST_NOT_APPLICABLE');
        expect(refusal.data.ok).toBe(false);
        const after = await stateOf();
        expect(after.data.leader.number).toBe('OP12-081');
        expect(after.data.counter.count).toBe(50);
        expect(after.meta.revision, 'no write since the apply').toBe(applied.meta.revision);
        await page.locator('#op-import .btn-close').click();
        await expect(page.locator('#op-import')).toBeHidden();

        // At 1000 px: two tabs, one panel at a time, the verdict visible on both.
        const catalogue = page.locator('[data-panel="catalogue"]');
        const deck = page.locator('[data-panel="deck"]');
        const verdict = page.locator('[data-verdict]');
        await expect(page.locator('[data-tabs]')).toBeHidden();
        await page.setViewportSize({ width: 1000, height: 900 });
        await expect(page.locator('[data-tabs]')).toBeVisible();
        await expect(catalogue).toBeVisible();
        await expect(deck).toBeHidden();
        await expect(verdict).toBeVisible();
        await expect(page.locator('[data-tab-count="deck"]')).toHaveText('50');
        await page.locator('[data-tab="deck"]').click();
        await expect(page.locator('[data-tab="deck"]')).toHaveAttribute('aria-selected', 'true');
        await expect(deck).toBeVisible();
        await expect(catalogue).toBeHidden();
        await expect(verdict).toBeVisible();
        await page.locator('[data-tab="deck"]').press('ArrowLeft');
        await expect(page.locator('[data-tab="catalogue"]')).toHaveAttribute('aria-selected', 'true');
        await expect(catalogue).toBeVisible();
        await page.setViewportSize({ width: 1400, height: 900 });
        await expect(page.locator('[data-tabs]')).toBeHidden();
        await expect(deck).toBeVisible();
        await expect(catalogue).toBeVisible();
    } finally {
        await page.goto('/decks?game=0');
    }
});
