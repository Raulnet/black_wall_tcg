/*
 * THE CYBERPUNK TCG DECK BUILDER (cyberpunk E4/5.2) — a deck composed in the browser, against the real API.
 *
 * The parcours of the task: create a deck under Cyberpunk TCG, see the checklist red, put the three Legends of the
 * reference deck `gig control` (tracked in the plugin's `Resources/Decks/`, read here as it is), meet a card the deck's
 * RAM refuses — Adam Smasher, Yellow 6 against a Yellow limit of 2 — and one that prints no RAM — Guts (ADR 0571) —,
 * both SHOWN refused with the server's reason; then compose the forty cards of the main deck, card by card, through the
 * filter bar of `/cards`, and watch the checklist turn green. Adding the refused card anyway is written and turns the
 * RAM line red (ADR 0567); removing it gives the green back. Renaming, then « Clear », close the parcours.
 *
 * Two captures are written next to the task (`5.2-captures/`): the refused card, and the deck green.
 *
 * ## What this file does NOT prove
 *
 * That the other games' builders render as before (`DeckBuilderHtmlUnchangedTest`), nor every line of the checklist
 * (`CyberpunkDeckLegalityTest`). The e2e base imports the corpus without images: a tile shows its name.
 *
 * The current game of the session is cleared at the end (`?game=0`), so a parcours played after this one is not
 * served Cyberpunk by default.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const REFERENCE = new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control.txt', import.meta.url);
const CAPTURES = '../../docs/tasks/cyberpunk/E4-construction-de-deck/5.2-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#cp-deckbuilder';

/** The reference list as `[section, quantity, name]`, read from the tracked file. */
function referenceLines() {
    const lines = [];
    let section = null;
    for (const raw of readFileSync(REFERENCE, 'utf8').split('\n')) {
        const heading = raw.match(/^\/\/\s*(\w+)/);
        if (heading) {
            section = heading[1] === 'Legends' ? 'legends' : 'main';
            continue;
        }
        const card = raw.match(/^(\d+) (.+)$/);
        if (card && section) {
            lines.push([section, Number(card[1]), card[2].trim()]);
        }
    }

    return lines;
}

async function openCyberpunkDecks(page) {
    await page.goto('/decks');
    const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
    expect(href, 'the e2e base carries Cyberpunk TCG (`make db-e2e`)').toMatch(/game=\d+/);
    await page.goto(href);
}

/** Types a name in the filter bar's search and waits for THE catalogue answer that carries it. */
async function search(page, name) {
    const field = page.locator(`${BUILDER} form#card-filters input[name="q"]`);
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().includes('/catalog') && new URL(r.url()).searchParams.get('q') === name),
        field.fill(name),
    ]);
    expect(answer.ok()).toBeTruthy();

    return page.locator(`${BUILDER} [data-catalogue-grid] [data-entry]`)
        .filter({ has: page.locator('[data-entry-name]', { hasText: new RegExp(`^${escape(name)}$`) }) });
}

function escape(text) {
    return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/** Adds `quantity` copies of a card to a section, one click at a time, each one written before the next. */
async function add(page, name, section, quantity) {
    const entry = await search(page, name);
    await expect(entry).toHaveCount(1);
    const button = entry.locator(`[data-add][data-section="${section}"]`);
    const before = Number(await button.getAttribute('data-quantity'));
    for (let copy = 1; copy <= quantity; copy += 1) {
        await button.click();
        await expect(entry.locator(`[data-add][data-section="${section}"]`))
            .toHaveAttribute('data-quantity', String(before + copy));
    }
}

test('a Cyberpunk TCG deck is composed card by card: refused cards shown, the checklist from red to green',
    async ({ page }) => {
        test.setTimeout(240_000);
        await page.setViewportSize({ width: 1440, height: 1000 });
        try {
            await openCyberpunkDecks(page);
            await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
            await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
            await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();

            // An empty deck: red, the Legends 0 / 3 red because the server's 7.3 line fails.
            const verdict = page.locator('[data-verdict]');
            await expect(verdict).toHaveAttribute('data-state', 'fail');
            await expect(page.locator('[data-deck-section="legends"] [data-section-count]')).toHaveText('0 / 3');
            await expect(page.locator('[data-deck-section="legends"] .rb-deckgroup__count--bad')).toHaveCount(1);
            await expect(page.locator('[data-checklist] [data-check][data-subject="legends"]'))
                .toHaveAttribute('data-status', 'fail');

            const lines = referenceLines();
            for (const [section, quantity, name] of lines.filter(([s]) => s === 'legends')) {
                await add(page, name, section, quantity);
            }
            await expect(page.locator('[data-ram-limit] [data-ram-value]')).toHaveText(['0', '4', '0', '2']);

            // Refused by the RAM, and without RAM: shown refused, with the server's words, and still offered.
            const adam = await search(page, 'Adam Smasher: Metal Over Meat');
            await expect(adam).toHaveAttribute('data-admitted', '0');
            await expect(adam.locator('[data-entry-refusal-text]'))
                .toHaveText('RAM 6 Yellow au-dessus de la limite Yellow 2 (règle 3.20.5.2)');
            await expect(adam.locator('[data-add][data-section="main"]')).toBeEnabled();
            await page.screenshot({ path: `${CAPTURES}/1-une-carte-refusee-par-la-ram.png`, style: HIDE_TOOLBAR });
            const guts = await search(page, "Guts: Rebecca's Carnage");
            await expect(guts.locator('[data-entry-refusal-text]')).toContainText('Aucune RAM imprimée');

            for (const [section, quantity, name] of lines.filter(([s]) => s === 'main')) {
                await add(page, name, section, quantity);
            }
            await expect(page.locator('[data-deck-section="main"] [data-section-count]')).toHaveText('40 / 40–50');
            await expect(verdict).toHaveAttribute('data-state', 'pass');
            await expect(page.locator('[data-checklist] [data-check]')).toHaveCount(7);
            await expect(page.locator('[data-checklist] [data-check][data-status="pass"]')).toHaveCount(7);
            await Promise.all([
                page.waitForResponse((r) => r.url().includes('/catalog') && !new URL(r.url()).searchParams.has('q')),
                page.locator('form#card-filters input[name="q"]').fill(''),
            ]);
            await expect(page.locator('[data-catalogue-grid] [data-entry]')).not.toHaveCount(1);
            await expect(page.locator('.toast')).toHaveCount(0);
            await page.locator('[data-checklist]').scrollIntoViewIfNeeded();
            await page.screenshot({ path: `${CAPTURES}/2-le-deck-de-reference-vert.png`, style: HIDE_TOOLBAR });

            // ADR 0567: the refused card is written, the RAM line turns red and accuses it; « − » gives the green back.
            await add(page, 'Adam Smasher: Metal Over Meat', 'main', 1);
            await expect(page.locator('[data-checklist] [data-check][data-subject="ramLimits"]'))
                .toHaveAttribute('data-status', 'fail');
            const accused = page.locator('[data-deck-section="main"] [data-line][data-failing="1"]');
            await expect(accused).toHaveCount(1);
            await accused.locator('[data-step="-1"]').click();
            await expect(verdict).toHaveAttribute('data-state', 'pass');

            // Renamed in place, then cleared through the destructive confirmation.
            await page.locator('[data-rename-trigger]').click();
            await page.locator('[data-rename-input]').fill('gig control (by hand)');
            await page.locator('[data-rename-input]').press('Enter');
            await expect(page.locator('[data-rename-trigger]')).toHaveText('gig control (by hand)');
            await page.locator('[data-clear-deck]').click();
            await page.locator('.modal.show [data-confirm-accept]').click();
            await expect(page.locator('[data-deck-section="main"] [data-section-count]')).toHaveText('0 / 40–50');
            await expect(verdict).toHaveAttribute('data-state', 'fail');
        } finally {
            await page.goto('/decks?game=0');
        }
    });
