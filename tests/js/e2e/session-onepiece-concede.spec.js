/*
 * CONCÉDER ET LA FIN DE PARTIE À L'ÉCRAN (one-piece E6/4.22) — humain (siège 0) contre CPU, les deux listes de
 * démonstration, la graine 3 (le joueur joue en premier). Concéder se confirme en modale (ligne 3.14), puis la
 * bannière qui reste dit la défaite et sa cause (7.4, 7.5) ; une page rechargée s'ouvre sur la même fin, sans la
 * rejouer. Ce que l'écran joue se LIT pendant qu'il le joue : un observateur note chaque bannière posée.
 *
 * Le second scénario concède pendant le tour du CPU, quand la page avance la partie d'elle-même (`/advance`) : la
 * concession part à tout moment (E5/4.35), la boucle lâche ce qu'elle attendait et joue la fin.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const HUMAN = `${TAG}op-concede human`;
const CPU = `${TAG}op-concede cpu`;

function observe() {
    window.__banners = [];
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            m.addedNodes.forEach((node) => {
                if (node.nodeType === 1 && node.classList.contains('op-banner')) {
                    window.__banners.push({ text: node.textContent, end: node.classList.contains('op-banner--end'),
                        still: node.style.animation === 'none' || node.style.animationName === 'none' });
                }
            });
        }
    }).observe(document, { subtree: true, childList: true });
}

async function create(page, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed: 3,
            matchId: `${TAG}op-concede ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

async function open(page, id, errors) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

async function firstAndKeep(page, board) {
    await board.locator('[data-answer="play_first"]').click();
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
}

const state = async (page, id) => (await (await page.request.get(`/api/sessions/${id}/state`)).json()).data;
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');

/** La fin concédée par le joueur du bas, telle que l'écran la pose. */
async function expectConceded(page, board, id) {
    const banner = board.locator('.op-bd > .op-banner--end');
    await expect(banner).toHaveCount(1, { timeout: 60_000 });
    await expect(banner).toHaveClass(/is-defeat/);
    await expect(banner).toHaveText('DefeatYou conceded');
    await expect(board.locator('[data-half="bottom"]')).toHaveClass(/is-out/);
    await expect(board.locator('[data-half="bottom"] .op-bp__end')).toHaveText('DefeatConceded');
    await expect(board.locator('[data-half="top"]')).not.toHaveClass(/is-out/);
    await expect(board.locator('[data-half="top"] .op-bp__end')).toHaveCount(0);
    await expect(board.locator('.op-ko')).toHaveCount(0, 'une concession ne frappe aucun Leader');
    const over = board.locator('[data-ask] [data-ask-kind="outcome"]');
    await expect(over.locator('.op-side__q')).toHaveText('Game over.');
    await expect(over.locator('.op-side__why')).toHaveText('Defeat: You conceded.');
    await expect(board.locator('[data-tool="concede"]')).toBeHidden();
    const logs = await logTexts(board);
    expect(logs.slice(-2)).toEqual([`${HUMAN} concede`, `${CPU} win the game`]);
    const served = await state(page, id);
    expect(served.projection.outcome).toEqual({ result: 'victory', winner: 1, causes: ['concession', null] });
    expect(served.projection.step.kind).toBe('concede');
}

test('concéder au tour 1 : pas de bouton à la mise en place, la confirmation, Échap et « Cancel » n’envoient rien,'
    + ' puis la défaite et sa cause ; rechargée, la même fin sans la rejouer', async ({ page }) => {
    const errors = [];
    const id = await create(page, 'turn 1');
    const board = await open(page, id, errors);
    const button = board.locator('[data-tool="concede"]');
    const veil = board.locator('[data-concede]');

    // La mise en place : le serveur refuse (`game_not_started`), l'écran ne l'offre pas.
    await expect(board.locator('[data-answer="play_first"]')).toBeVisible({ timeout: 30_000 });
    await expect(button).toBeHidden();
    await firstAndKeep(page, board);
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(button).toBeVisible();
    await expect(button).toHaveAttribute('title', 'Concede the game');
    const rank = await board.getAttribute('data-sequence');

    // Échap referme la confirmation et ne répond à rien d'autre (la demande `main` reste posée).
    await button.click();
    await expect(veil).toBeVisible();
    await expect(veil.locator('.op-modal__title')).toHaveText('Concede the game?');
    await expect(veil.locator('[data-concede-cancel].op-btn')).toBeFocused();
    await shot(page, 'op-concede-confirm');
    await page.keyboard.press('f');
    await page.keyboard.press('Escape');
    await expect(veil).toBeHidden();
    await expect(button).toBeFocused();
    // « Annuler » aussi.
    await button.click();
    await veil.locator('[data-concede-cancel].op-btn').click();
    await expect(veil).toBeHidden();
    await page.waitForTimeout(500);
    await expect(board).toHaveAttribute('data-sequence', rank);
    expect((await state(page, id)).projection.sequence, 'rien n’est parti, pas même le F tapé sous la modale')
        .toBe(Number(rank));
    await expect(endTurn(board)).toBeVisible();

    // Confirmée : la défaite, posée.
    await button.click();
    await veil.locator('[data-concede-confirm]').click();
    await expectConceded(page, board, id);
    const played = await page.evaluate(() => window.__banners.filter((one) => one.end));
    expect(played).toEqual([{ text: 'DefeatYou conceded', end: true, still: false }], 'la bannière déroulée, une fois');
    await page.waitForTimeout(1500);
    await shot(page, 'op-concede-defeat');

    // Rechargée : la même fin, la bannière posée sans son déroulé ; aucun geste n'est plus offert.
    await page.reload();
    await expectConceded(page, board, id);
    const again = await page.evaluate(() => window.__banners);
    expect(again).toEqual([{ text: 'DefeatYou conceded', end: true, still: true }], 'posée, pas rejouée');
    await expect(board.locator('[data-answer]')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('concéder pendant le tour du CPU : la page qui avance la partie lâche le pas en cours et joue la fin',
    async ({ page }) => {
        const errors = [];
        const id = await create(page, 'cpu turn');
        const board = await open(page, id, errors);
        await firstAndKeep(page, board);
        await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
        await endTurn(board).click();
        await expect(board.locator('[data-ask] .op-side__ask.is-theirs .op-side__q'))
            .toHaveText("Opponent's turn", { timeout: 60_000 });
        await board.locator('[data-tool="concede"]').click();
        await board.locator('[data-concede] [data-concede-confirm]').click();
        await expectConceded(page, board, id);
        // La boucle est arrêtée : plus aucun pas ne part, le rang servi reste celui de la concession.
        const rank = Number(await board.getAttribute('data-sequence'));
        await page.waitForTimeout(1500);
        expect((await state(page, id)).projection.sequence).toBe(rank);
        expect(errors).toEqual([]);
    });
