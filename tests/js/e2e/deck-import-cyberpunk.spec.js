/*
 * « IMPORT A LIST » IN THE CYBERPUNK TCG DECK BUILDER (cyberpunk E4/5.3) — against the real API.
 *
 * Two parcours. The reference list `gig control GGY`, read from the plugin's `Resources/Decks/` as it is tracked,
 * pasted in an empty deck: the served review shows what enters (3 / 40 / 0), « Replace » applies it, the checklist is
 * green, and the deck's page reads exactly as the page of the reference deck that `make db-e2e` imports — its Text
 * view, the list format, line for line under the title. Then a list with refused lines — a Legend under `Sideboard`
 * (ADR 0566) and a name of no card — shows each refusal at its line, keeps « Replace » and « Merge » closed, and writes
 * nothing: the deck's revision is unchanged, a forced `POST …/import` included (`422 LIST_NOT_APPLICABLE`).
 *
 * Two captures are written next to the task (`5.3-captures/`): the review of the reference list, and the refusals.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const REFERENCE = readFileSync(
    new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control_ggy.txt', import.meta.url),
    'utf8',
);
const FAULTY = '# faulty\n\n// Legends (1)\n1 Padre: Man of the Cross\n\n// Units (3)\n3 Not A Card Of This Game\n\n'
    + '// Sideboard (1)\n1 Hanako Arasaka: Daughter of the Emperor\n';
const CAPTURES = '../../docs/tasks/cyberpunk/E4-construction-de-deck/5.3-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#cp-deckbuilder';

async function openCyberpunkDecks(page) {
    await page.goto('/decks');
    const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
    expect(href, 'the e2e base carries Cyberpunk TCG (`make db-e2e`)').toMatch(/game=\d+/);
    await page.goto(href);
}

async function review(page, text) {
    const zone = page.locator('#cp-import');
    if (!(await zone.isVisible())) {
        await page.locator('[data-import-open]').click();
        await expect(zone).toBeVisible();
    }
    await zone.locator('[data-import-text]').fill(text);
    await expect(zone.locator('[data-import-apply="replace"]')).toBeDisabled();
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/import') && r.request().method() === 'POST'),
        zone.locator('[data-import-review]').click(),
    ]);
    expect(answer.ok()).toBeTruthy();

    return zone;
}

/** The deck page's Text view, without its first line (the title, which differs). */
async function textView(page, deckId) {
    await page.goto(`/decks/${deckId}?view=text`);
    const text = await page.locator('[data-deck-text]').innerText();

    return text.split('\n').slice(1).join('\n').trim();
}

test('the reference list pasted in an empty deck gives the reference deck; a refused list writes nothing',
    async ({ page }) => {
        test.setTimeout(120_000);
        await page.setViewportSize({ width: 1440, height: 1000 });
        try {
            await openCyberpunkDecks(page);
            const referenceHref = await page.locator('[data-deck-list] a.rb-cell-link', { hasText: 'gig control GGY' })
                .first().getAttribute('href');
            const referenceId = referenceHref.match(/\/decks\/(\d+)/)[1];

            await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
            await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
            const deckId = page.url().match(/\/decks\/(\d+)\/build$/)[1];
            await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
            await expect(page.locator('[data-verdict]')).toHaveAttribute('data-state', 'fail');

            // The reference list: the served review, then « Replace ».
            let zone = await review(page, REFERENCE);
            await expect(zone.locator('[data-import-report]')).toHaveAttribute('data-ok', '1');
            await expect(zone.locator('[data-import-section] [data-import-section-count]')).toHaveText(['3', '40', '0']);
            await expect(zone.locator('[data-import-apply="replace"]')).toBeEnabled();
            await expect(zone.locator('[data-import-apply="merge"]')).toBeEnabled();
            await page.screenshot({ path: `${CAPTURES}/1-la-revue-de-la-liste-de-reference.png`, style: HIDE_TOOLBAR });
            await zone.locator('[data-import-apply="replace"]').click();
            await expect(zone).toBeHidden();
            await expect(page.locator('[data-verdict]')).toHaveAttribute('data-state', 'pass');
            await expect(page.locator('[data-deck-section="legends"] [data-section-count]')).toHaveText('3 / 3');
            await expect(page.locator('[data-deck-section="main"] [data-section-count]')).toHaveText('40 / 40–50');

            // The deck's page is the reference deck's, line for line.
            expect(await textView(page, deckId)).toBe(await textView(page, referenceId));

            // A list with refused lines: each at its line, nothing written, a forced apply refused.
            await page.goto(`/decks/${deckId}/build`);
            await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
            const before = await page.request.get(`/api/cyberpunk/decks/${deckId}`).then((r) => r.json());
            zone = await review(page, FAULTY);
            await expect(zone.locator('[data-import-report]')).toHaveAttribute('data-ok', '0');
            await expect(zone.locator('[data-import-diag]')).toHaveCount(2);
            await expect(zone.locator('[data-import-diag][data-line="7"]')).toContainText('no card of the game');
            await expect(zone.locator('[data-import-diag][data-line="10"]')).toContainText('ADR 0566');
            await expect(zone.locator('[data-import-apply="replace"]')).toBeDisabled();
            await expect(zone.locator('[data-import-apply="merge"]')).toBeDisabled();
            await page.screenshot({ path: `${CAPTURES}/2-une-liste-refusee.png`, style: HIDE_TOOLBAR });

            const forced = await page.request.post(`/api/cyberpunk/decks/${deckId}/import`, {
                data: { text: FAULTY, dryRun: false, mode: 'replace' },
            });
            expect(forced.status()).toBe(422);
            expect((await forced.json()).error.code).toBe('LIST_NOT_APPLICABLE');
            const after = await page.request.get(`/api/cyberpunk/decks/${deckId}`).then((r) => r.json());
            expect(after.data.etag).toBe(before.data.etag);
            expect(after.data.deck.revision).toBe(before.data.deck.revision);
            expect(after.data.status).toBe('pass');
        } finally {
            await page.goto('/decks?game=0');
        }
    });
