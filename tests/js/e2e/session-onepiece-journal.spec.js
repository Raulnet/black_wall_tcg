/*
 * LE JOURNAL QUI DÉFILE (one-piece E6/4.6.2) — humain (siège 0) contre CPU, les deux listes de démonstration, graine 7 :
 * le CPU commence, le joueur arrive à sa phase Principale du tour 2 après la mise en place et le tour 1 adverse.
 *
 * Le défilement est celui de l'épreuve (`OpAnim.log`, `OpAnim.logReady`, `op-anim.js` chargé tel quel) : calé en bas,
 * remonté il ne bouge plus et le bouton « ↓ N nouveaux » compte les lignes arrivées — dans la langue rendue (ADR 0387).
 * Le plateau garde les lignes qu'il a lues : une pose n'en retire aucune du haut, et ne remet pas le défilement à zéro.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const HUMAN = `${TAG}op-journal human`;
const CPU = `${TAG}op-journal cpu`;

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed,
            matchId: `${TAG}op-journal ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

/** La page ouverte, ses erreurs de console relevées — les images de carte refusées exceptées (4.5). */
async function open(page, id, errors) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');
const log = (board) => board.locator('[data-log]');
const jump = (board) => board.locator('.op-side__sec--log .op-log__jump');

async function untilMain(page, board) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText('Turn 2');
}

/**
 * L'écran au repos : il attend le joueur — sa phase Principale, ou une question qu'il ne sait pas encore poser (un
 * Contre pendant l'attaque adverse) et qu'il imprime.
 */
async function idle(board) {
    const stopped = board.locator('[data-ask] .op-side__ask:not(.is-theirs):not([data-ask-kind="main"])'
        + ':not([data-ask-kind="mulligan"]):not([data-ask-kind="first_or_second"])');
    await expect(endTurn(board).or(stopped).first()).toBeVisible({ timeout: 120_000 });
}

/** Ce que la liste montre : ses lignes, la première et la dernière visibles dans sa boîte, son défilement. */
const reading = (board) => log(board).evaluate((list) => {
    const box = list.getBoundingClientRect();
    const inside = (li) => {
        const r = li.getBoundingClientRect();

        return r.top >= box.top - 1 && r.bottom <= box.bottom + 1;
    };
    const items = [...list.children];
    const side = list.closest('.op-side').getBoundingClientRect();

    return {
        lines: items.length,
        shown: items.filter(inside).length,
        firstShown: items.length > 0 && inside(items[0]),
        lastShown: items.length > 0 && inside(items.at(-1)),
        top: list.scrollTop,
        atBottom: list.scrollHeight - list.scrollTop - list.clientHeight < 8,
        faded: list.classList.contains('is-scrolled'),
        newTurns: items.filter((li) => li.classList.contains('op-log__newturn')).length,
        quarter: list.closest('.op-side__sec--log').getBoundingClientRect().height <= side.height / 4 + 1,
    };
});

test('plusieurs tours : le journal garde tout et défile ; remonté, il ne bouge plus et le bouton compte',
    async ({ page }) => {
        const errors = [];
        const id = await create(page, 7, 'scroll');
        const board = await open(page, id, errors);
        await untilMain(page, board);

        // Calé sur la plus récente, plus de lignes qu'il n'en montre, le quart du panneau au plus, le fondu du haut.
        await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
        const opened = await reading(board);
        console.log(`partie #${id} : ${opened.lines} lignes, ${opened.shown} montrées`);
        expect(opened.lines).toBeGreaterThan(opened.shown);
        expect(opened.lastShown).toBe(true);
        expect(opened.firstShown).toBe(false);
        expect(opened.faded).toBe(true);
        expect(opened.quarter).toBe(true);
        expect(opened.newTurns).toBeGreaterThanOrEqual(2);
        await expect(log(board).locator('li').first().locator('.op-log__turn')).toHaveText('—');

        // La liste prend le focus : Début rejoint la première ligne, sans fondu au-dessus.
        await log(board).focus();
        await page.keyboard.press('Home');
        await expect.poll(async () => (await reading(board)).top).toBe(0);
        const up = await reading(board);
        expect(up.firstShown).toBe(true);
        expect(up.faded).toBe(false);
        await expect(jump(board)).toBeHidden();

        // Un rang neuf arrive (le tour fini, le CPU joue) : le journal n'a pas bougé, le bouton compte, en anglais.
        await endTurn(board).click();
        await expect(jump(board)).toBeVisible({ timeout: 60_000 });
        await expect(jump(board)).toHaveText(/^↓ \d+ new$/);
        await expect.poll(async () => Number(/\d+/.exec(await jump(board).textContent())[0]),
            { timeout: 60_000 }).toBeGreaterThan(1);
        // L'écran au repos : un clic pendant l'arrivée des lignes lance un défilement doux que la ligne suivante
        // interrompt (fiche 4.6.2, question 3).
        await idle(board);
        const still = await reading(board);
        expect(still.top).toBe(0);
        expect(still.firstShown).toBe(true);
        expect(still.lines).toBeGreaterThan(up.lines);
        await shot(page, 'op-log-jump');

        // Un clic ramène en bas, le bouton s'efface.
        await jump(board).click();
        await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
        await expect(jump(board)).toBeHidden();
        expect(errors).toEqual([]);
    });

test('une page rechargée s’ouvre calée en bas, ses traits de tour posés', async ({ page }) => {
    const errors = [];
    const id = await create(page, 7, 'reload');
    const board = await open(page, id, errors);
    await untilMain(page, board);
    await log(board).focus();
    await page.keyboard.press('Home');
    await expect.poll(async () => (await reading(board)).top).toBe(0);

    await page.reload();
    await expect(endTurn(board)).toBeVisible({ timeout: 30_000 });
    await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
    const again = await reading(board);
    expect(again.lastShown).toBe(true);
    expect(again.lines).toBeGreaterThan(0);
    await expect(jump(board)).toBeHidden();
    expect(errors).toEqual([]);
});
