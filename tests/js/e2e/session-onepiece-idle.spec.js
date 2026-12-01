/*
 * LES TOURS PASSÉS À L'ÉCRAN (one-piece E6/4.38, ADR 0472 ; E6/4.38.1, ADR 0481 et 0483) — humain (siège 0, Ace) contre
 * CPU (siège 1, Luffy), les deux listes de démonstration.
 *
 * POURQUOI UNE NULLE EST POSSIBLE CONTRE UN CPU : face à un siège humain, le CPU ne prend jamais l'action qui remet le
 * compte à zéro (ADR 0481, point 2) — un humain qui passe ses tours obtient la nulle. Entre deux CPU, il la prend au
 * dernier tour avant la nulle ; c'est tenu par les tests PHP du plugin, pas ici.
 *
 * Trois scénarios :
 *
 *   1. le compte qui monte et « Keep playing » qui le remet à zéro SANS finir la phase — une partie montée à la graine
 *      11 et jouée depuis l'ouverture (le CPU, désigné, joue premier et passe ses tours 1, 3 et 5 : le tirage de sa
 *      politique à cette graine), pour lire le compte à « 1 / 3 » au tour 2 ;
 *   2. la nulle et l'écran de fin, depuis le plateau pré-monté `onepiece-idle-nulle` (ADR 0483, point 3) : la même
 *      partie, jouée par le moteur à `make db-e2e` jusqu'au tour 6 du joueur et affirmée à son point de contrôle
 *      (« 2 / 3 » contre « 3 / 3 ») ;
 *   3. le CPU laisse venir la nulle, depuis le plateau pré-monté `onepiece-idle-cpu-laisse-venir` (graine 19 : le
 *      joueur, désigné, joue second ; au tour 6, « 2 / 3 » contre « 2 / 3 », la part seule et sans marque — un seul
 *      avertissement, ADR 0483 point 1) : le joueur passe, le CPU passe son tour 7, le dernier avant la nulle, sans
 *      remettre le compte à zéro, et la partie finit nulle.
 *
 * UN PLATEAU PRÉ-MONTÉ PAR SCÉNARIO : un plateau se reprend par retour arrière (`resume()`), c'est donc un état
 * partagé. Chacun des deux n'est nommé que par UN scénario de ce fichier (`tests/js/unit/e2e-onepiece-staged.test.js`
 * le garde), si bien que `make js-e2e-onepiece` à quatre workers ne fait jamais reprendre la même partie par deux tests.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId, stagedEntry } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.38-captures';
const CAPTURES_1 = '../../docs/tasks/one-piece/E6-plateau/4.38.1-captures';
const HUMAN = `${TAG}op-idle human`;

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: `${TAG}op-idle cpu` }],
            seed,
            matchId: `${TAG}op-idle ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

/** Les erreurs de console notées (une image manquante exceptée), chaque `actionId` envoyé aussi. */
function listen(page, errors, sent) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST' && request.url().endsWith('/action')) {
            sent.push(JSON.parse(request.postData() ?? '{}').actionId);
        }
    });
}

/** Ouvre la partie, les écouteurs posés avant. */
async function open(page, id, errors, sent) {
    listen(page, errors, sent);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

const state = async (page, id) => (await (await page.request.get(`/api/sessions/${id}/state`)).json()).data;

/**
 * Reprend un plateau pré-monté (`tests/js/e2e/scenarios/{nom}.json`, joué à `make db-e2e`) et l'ouvre : le retour
 * arrière vers l'état nommé se fait AVANT d'ouvrir la page, si bien qu'aucun écran ne demande de pas pendant la
 * reprise. Le `409 ALREADY_AT_TARGET` dit « déjà en place » (le premier passage après `make db-e2e`), comme dans
 * `resumeStaged()` de `_game.js`, qui attend l'écran de Riftbound ; tout autre refus est un échec.
 */
async function resume(page, name, errors, sent) {
    const staged = stagedEntry(name);
    const { sequence } = await state(page, staged.sessionId);
    const response = await page.request.post(`/api/sessions/${staged.sessionId}/rollback`,
        { data: { seq: sequence, target: staged.sequence } });
    const body = await response.json();
    const alreadyThere = response.status() === 409 && body?.error?.code === 'ALREADY_AT_TARGET';
    expect(response.status() === 200 || alreadyThere, `reprise de « ${name} » : ${JSON.stringify(body)}`).toBe(true);

    return { board: await open(page, staged.sessionId, errors, sent), id: staged.sessionId };
}

async function shot(page, path, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${path}/${name}.png` });
}

async function keep(page) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 60_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
}

const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const main = (board) => board.locator('[data-ask] [data-ask-kind="main"]');
const endTurn = (board) => main(board).locator('[data-answer="end_main_phase"]');
const keepPlaying = (board) => main(board).locator('[data-keep-playing]');
const idle = (board, side) => board.locator(`[data-mid] .op-score__row[data-side="${side}"] .op-score__idle`);

/** Le joueur attend sa demande `main` du tour donné. */
async function mainOfTurn(board, turn) {
    await expect(endTurn(board)).toBeVisible({ timeout: 120_000 });
    await expect(board.locator('[data-mid] .op-turn')).toHaveAttribute('data-turn', String(turn));
}

/** Le joueur passe ses tours 2 et 4 ; au tour 2, la capture du compte à « 1 / 3 ». */
async function passToSix(page, board) {
    await keep(page);
    await mainOfTurn(board, 2);
    await expect(idle(board, 'opp')).toHaveText('1 / 3');
    await expect(idle(board, 'me')).toHaveText('0 / 3');
    await expect(board.locator('[data-mid] .op-score__idle.is-warn')).toHaveCount(0);
    await expect(keepPlaying(board)).toBeVisible();
    await page.waitForTimeout(800);
    await shot(page, CAPTURES, 'op-idle-count');
    await endTurn(board).click();
    await mainOfTurn(board, 4);
    await expect(idle(board, 'opp')).toHaveText('2 / 3');
    await expect(idle(board, 'me')).toHaveText('1 / 3');
    await endTurn(board).click();
    await mainOfTurn(board, 6);
}

/** Le tour 6 : la part du joueur à « 2 / 3 », l'avertissement en texte, l'adversaire à « 3 / 3 », le bouton. */
async function expectWarned(board) {
    await expect(idle(board, 'opp')).toHaveText('3 / 3');
    await expect(idle(board, 'opp')).not.toHaveClass(/is-warn/);
    const mine = idle(board, 'me');
    await expect(mine).toHaveClass(/is-warn/);
    await expect(mine).toHaveText('2 / 3Last turn before the draw');
    await expect(mine).toHaveAttribute('title',
        'Turns passed in a row: 2 of 3. At 3 for each player, the game is a draw.');
    await expect(keepPlaying(board)).toHaveText('Keep playing');
    await expect(keepPlaying(board)).toHaveAttribute('title', 'Resets the count of turns passed to zero');
}

/** La nulle par tours passés, à l'écran de fin et dans l'état servi. */
async function expectDraw(page, board, id) {
    const banner = board.locator('.op-bd > .op-banner--end');
    await expect(banner).toHaveCount(1, { timeout: 120_000 });
    await expect(banner).toHaveClass(/is-draw/);
    await expect(banner).toHaveText('DrawEach player passed three turns in a row');
    for (const half of ['top', 'bottom']) {
        await expect(board.locator(`[data-half="${half}"]`)).toHaveClass(/is-out/);
        await expect(board.locator(`[data-half="${half}"] .op-bp__end`)).toHaveText('DrawThree turns passed');
    }
    const over = board.locator('[data-ask] [data-ask-kind="outcome"]');
    await expect(over.locator('.op-side__why')).toHaveText('Draw: Each player passed three turns in a row.');
    expect((await logTexts(board)).at(-1)).toBe('The game is a draw: each player passed three turns in a row');
    const served = await state(page, id);
    expect(served.projection.outcome).toEqual({ result: 'draw', winner: null, causes: ['idle_turns', 'idle_turns'] });
    expect(served.projection.idleTurns).toEqual({ turns: 6, limit: 6, seats: [3, 3], seatLimit: 3 });

    return served;
}

test('le compte monte tour après tour, l’avertissement au dernier tour ; « Keep playing » le remet à zéro et ne finit'
    + ' jamais la phase', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 11, 'reset');
    const board = await open(page, id, errors, sent);
    // Au début, rien : le compte n'a pas commencé.
    await expect(board.locator('[data-mid] .op-score')).toBeVisible({ timeout: 60_000 });
    await expect(board.locator('[data-mid] .op-score__idle')).toHaveCount(0);
    await passToSix(page, board);
    await expectWarned(board);
    const served = await state(page, id);
    expect(served.projection.idleTurns).toEqual({ turns: 5, limit: 6, seats: [2, 3], seatLimit: 3 });
    // L'identifiant nu, sans le compte ni `value` (E5/4.36.2, ADR 0481 point 3) : le compte se lit dans `idleTurns`.
    const offered = served.projection.legalActions.find((action) => action.kind === 'reset_idle_turns');
    expect(offered).toMatchObject({ id: 'reset_idle_turns', value: null });
    await page.waitForTimeout(800);
    await shot(page, CAPTURES, 'op-idle-warn');

    // Le clic : l'identifiant servi part tel quel, et rien d'autre ; la phase reste la Principale.
    const before = sent.length;
    await keepPlaying(board).click();
    await expect(board.locator('[data-mid] .op-score__idle')).toHaveCount(0);
    await expect(keepPlaying(board)).toHaveCount(0);
    await expect(endTurn(board)).toBeVisible();
    expect(sent.slice(before)).toEqual(['reset_idle_turns']);
    const after = await state(page, id);
    expect(after.projection.state.phase).toBe('main');
    expect(after.projection.state.turn).toBe(6);
    expect(after.projection.awaiting).toMatchObject({ kind: 'main', seat: 0 });
    expect(after.projection.step.kind).toBe('reset_idle_turns');
    expect(after.projection.idleTurns).toEqual({ turns: 0, limit: 6, seats: [0, 0], seatLimit: 3 });
    expect(after.projection.legalActions.some((action) => action.kind === 'end_main_phase')).toBe(true);
    expect((await logTexts(board)).at(-1)).toBe(`${HUMAN} reset the count of turns passed`);
    await expect(board.locator('.op-bd > .op-banner--end')).toHaveCount(0);

    // Rechargée : le même rang, le compte toujours absent.
    await page.reload();
    await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });
    await expect(board.locator('[data-mid] .op-score__idle')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('la partie nulle, depuis le plateau pré-monté : le joueur passe son tour 6, l’écran de fin dit la nulle par tours'
    + ' passés, sans numéro de règle', async ({ page }) => {
    const errors = [];
    const sent = [];
    const { board, id } = await resume(page, 'onepiece-idle-nulle', errors, sent);
    await mainOfTurn(board, 6);
    await expectWarned(board);
    await endTurn(board).click();

    await expectDraw(page, board, id);
    expect(sent.filter((one) => one.startsWith('reset_idle_turns'))).toEqual([]);
    const shown = await board.locator('.op-bd > .op-banner--end, .op-bp__end, [data-ask]').allTextContents();
    expect(shown.join(' '), 'aucun numéro de règle, aucune boucle').not.toMatch(/\d+\.\d|ADR|loop/i);
    await page.waitForTimeout(1500);
    await shot(page, CAPTURES, 'op-idle-draw');
    expect(errors).toEqual([]);
});

test('le CPU laisse venir la nulle face au joueur, depuis le plateau pré-monté : à « 2 / 3 » contre « 2 / 3 », la part'
    + ' seule ; à son tour 7, aucune remise à zéro, et la partie finit nulle', async ({ page }) => {
    const errors = [];
    const sent = [];
    const name = 'onepiece-idle-cpu-laisse-venir';
    const { board, id } = await resume(page, name, errors, sent);
    await mainOfTurn(board, 6);
    // Un seul avertissement (ADR 0483, point 1) : passer ce tour ne fait pas la nulle, donc la part seule, sans marque.
    await expect(idle(board, 'me')).toHaveText('2 / 3');
    await expect(idle(board, 'opp')).toHaveText('2 / 3');
    await expect(board.locator('[data-mid] .op-score__idle.is-warn, [data-mid] .op-score__warn')).toHaveCount(0);
    await expect(keepPlaying(board)).toBeVisible();
    await page.waitForTimeout(800);
    await shot(page, CAPTURES_1, 'op-idle-even');
    await endTurn(board).click();

    // Le tour 7 du CPU, à « 2 / 3 » contre « 3 / 3 » : l'action lui est offerte, il ne la prend pas — la nulle.
    const served = await expectDraw(page, board, id);
    expect(served.projection.state.turn).toBe(7);
    const texts = await logTexts(board);
    expect(texts.filter((text) => /reset the count of turns passed/.test(text)), 'aucune remise à zéro').toEqual([]);
    expect(sent.filter((one) => one.startsWith('reset_idle_turns')), 'le joueur n’a rien envoyé').toEqual([]);
    await page.waitForTimeout(1500);
    await shot(page, CAPTURES_1, 'op-idle-cpu-draw');
    expect(errors).toEqual([]);
});
