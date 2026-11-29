/*
 * LE MENU CONTEXTUEL D'UNE CARTE, ET SON DÉTAIL EN FENÊTRE (one-piece E6/4.37, ADR 0461) — humain (siège 0, liste
 * Ace) contre CPU (liste Luffy).
 *
 * Quatre scénarios, une capture par geste dans `4.37-captures/` :
 *   - le clic droit sur une carte de la main, puis « Details » : la fenêtre au centre montre la carte en grand, son
 *     nom, son numéro, son texte — ceux du catalogue servi ; puis sur un Personnage adverse, pendant que l'effet de
 *     Haruta attend sa cible (la partie de la 4.12.1) : la question garde ses gestes, l'effet reste au panneau ; une
 *     carte de dos n'a pas de menu ;
 *   - dans la fenêtre du mulligan : la fenêtre de détail passe au-dessus d'elle, et la rend telle quelle ;
 *   - au clavier seul : `Maj` + `F10` sur la carte qui a le focus, `Entrée`, puis `Échap` rend le focus à la carte ;
 *     `Échap` sur le menu le ferme et rend aussi le focus.
 *
 * Ce qui précède le geste se joue PAR LES ROUTES, la politique fixe de `session-onepiece-detail.spec.js`.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.37-captures';
const HUMAN = `${TAG}op-card-menu human`;
const CPU = `${TAG}op-card-menu cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];
const ON_PLAY = { seed: 4, card: 'OP17-009' };

test.setTimeout(600_000);

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: decks[0], controller: 'human', name: HUMAN }, { deck: decks[1], controller: 'cpu', name: CPU }],
        seed,
        matchId: `${TAG}op-card-menu ${label}`,
    });

    return created.sessionId;
}

function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

/** La politique de la sonde de la 4.12, recopiée : mêmes gestes, même partie à graine égale. */
function answerOf(projection, attacked) {
    const { awaiting: asked, legalActions: acts } = projection;
    if (asked.kind === 'main') {
        const play = acts.find((one) => one.kind === 'play_card');
        const attack = acts.find((one) => one.kind === 'declare_attack' && !attacked.has(one.designates[0]));
        if (play) {
            return play.id;
        }
        if (attack) {
            attacked.add(attack.designates[0]);

            return attack.id;
        }

        return acts.find((one) => one.kind === 'end_main_phase').id;
    }
    if (asked.kind === 'attack_target') {
        const leader = projection.state.seats[1].zones.leader[0].id;

        return (acts.find((one) => one.designates?.[0] === leader) ?? acts[0]).id;
    }
    if (asked.kind === 'pay') {
        return 'pay_cost';
    }
    if (asked.kind === 'discard_character') {
        return acts.find((one) => one.kind === 'discard_character').id;
    }

    return DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean)?.id
        ?? acts[0]?.id ?? inOrder(projection);
}

async function drive(page, id, until) {
    let attacked = new Set();
    let turn = null;
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        if (until(projection)) {
            return projection;
        }
        if (projection.state.turn !== turn) {
            attacked = new Set();
            turn = projection.state.turn;
        }
        if (projection.awaiting?.seat !== 0) {
            expect(projection.advance).toBe(true);
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence,
            actionId: answerOf(projection, attacked) });
    }
    throw new Error('the gesture never came');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

function watchErrors(page) {
    const errors = [];
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));

    return errors;
}

const menuOf = (board) => board.locator('[data-card-menu]');
const windowOf = (board) => board.locator('[data-card-window]');

/** La fenêtre ouverte montre le numéro, composé du catalogue servi : la carte, son nom, son numéro, son texte. */
async function expectWindowOf(board, number) {
    const printed = JSON.parse(await board.getAttribute('data-cards'))[number];
    const veil = windowOf(board);
    await expect(veil).toBeVisible();
    await expect(veil.locator('.op-side__name span')).toHaveText(number);
    await expect(veil.locator('.op-side__name strong')).toHaveText(printed.name);
    await expect(veil.locator(`.op-side__card .op-card[data-card="${number}"]`)).toHaveCount(1);
    if (printed.text) {
        await expect(veil.locator('.op-side__text [data-card-text]')).toHaveText(printed.text);
    }
}

/** Le clic droit sur une carte, puis « Details ». */
async function details(page, board, card) {
    await card.click({ button: 'right' });
    const menu = menuOf(board);
    await expect(menu).toBeVisible();
    await expect(menu.locator('[data-menu-entry]')).toHaveText(['Details']);
    await menu.locator('[data-menu-entry="details"]').click();
    await expect(menu).toHaveCount(0);
}

test('le clic droit sur une carte de la main puis sur un Personnage adverse : « Details » ouvre la fenêtre',
    async ({ page }) => {
        const errors = watchErrors(page);
        const id = await create(page, ON_PLAY.seed, 'effect');
        await drive(page, id, (projection) => projection.awaiting?.kind === 'target'
            && projection.awaiting.seat === 0
            && projection.state.seats[0].zones.character.some((one) => one.card === ON_PLAY.card));
        await page.goto(`/sessions/${id}`);
        const board = page.locator('[data-op-board]');
        const ask = board.locator('[data-ask] [data-ask-kind="target"]');
        await expect(ask).toBeVisible({ timeout: 60_000 });

        const hand = board.locator('[data-hand="bottom"] > .op-card[data-card]').first();
        await hand.click({ button: 'right' });
        await expect(menuOf(board)).toBeVisible();
        await shot(page, 'op-menu-hand');
        await menuOf(board).locator('[data-menu-entry="details"]').click();
        await expectWindowOf(board, await hand.getAttribute('data-card'));
        await shot(page, 'op-menu-hand-details');
        await windowOf(board).locator('[data-card-window-close]').click();
        await expect(windowOf(board)).toBeHidden();

        const theirs = board.locator('[data-half="top"] [data-zone="chars"] .op-card[data-card]').first();
        await expect(theirs).toHaveCount(1);
        await details(page, board, theirs);
        await expectWindowOf(board, await theirs.getAttribute('data-card'));
        await shot(page, 'op-menu-theirs-details');
        // Un clic sur le voile ferme la fenêtre ; rien n'a été envoyé, la question attend toujours, l'effet est au panneau.
        await windowOf(board).click({ position: { x: 4, y: 4 } });
        await expect(windowOf(board)).toBeHidden();
        await expect(ask).toBeVisible();
        await expect(board.locator('[data-in-play] [data-in-play-effect] .op-card')).toHaveCount(1);

        // Une carte de dos n'a pas de menu : la main adverse.
        await board.locator('[data-hand="top"] > .op-card').first().click({ button: 'right' });
        await expect(menuOf(board)).toHaveCount(0);
        expect(errors).toEqual([]);
    });

test('dans la fenêtre du mulligan : la fenêtre de détail passe au-dessus, puis la rend', async ({ page }) => {
    const errors = watchErrors(page);
    const id = await create(page, 3, 'mulligan');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    const first = board.locator('[data-ask] .op-side__ask[data-ask-kind="first_or_second"]');
    await expect(first).toBeVisible({ timeout: 60_000 });
    await first.locator('[data-answer="play_first"]').click();
    const look = page.locator('.op-look-veil');
    await expect(look.locator('.op-look__item .op-card')).toHaveCount(5);
    // La fenêtre posée : ses cartes venues, elle donne le focus à « Keep » (`op-look.js`).
    await expect(look.locator('[data-act="keep"]')).toBeFocused();

    const card = look.locator('.op-look__item .op-card').nth(2);
    await details(page, board, card);
    await expectWindowOf(board, await card.getAttribute('data-card'));
    // La croix de la fenêtre est la cible du pointeur : la fenêtre de détail est au-dessus du mulligan.
    const close = windowOf(board).locator('[data-card-window-close]');
    await expect(close).toBeFocused();
    await shot(page, 'op-menu-mulligan-details');
    await close.click();
    await expect(windowOf(board)).toBeHidden();
    await expect(look.locator('.op-look__item .op-card')).toHaveCount(5);
    await expect(look.locator('[data-act="keep"]')).toBeVisible();
    expect(errors).toEqual([]);
});

test('au clavier seul : Maj + F10, Entrée, puis Échap rend le focus à la carte', async ({ page }) => {
    const errors = watchErrors(page);
    const id = await create(page, ON_PLAY.seed, 'key');
    await drive(page, id, (projection) => projection.awaiting?.kind === 'main' && projection.awaiting.seat === 0
        && projection.legalActions.some((one) => one.kind === 'play_card'));
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible({ timeout: 60_000 });
    await page.mouse.move(2, 2);
    const card = board.locator('[data-hand="bottom"] > .op-card[tabindex="0"]').first();
    await expect(card).toHaveCount(1, { timeout: 30_000 });
    const number = await card.getAttribute('data-card');
    await card.focus();

    // `Échap` sur le menu le ferme et rend le focus.
    await page.keyboard.press('Shift+F10');
    const entry = menuOf(board).locator('[data-menu-entry="details"]');
    await expect(entry).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(menuOf(board)).toHaveCount(0);
    await expect(card).toBeFocused();

    // La touche du menu contextuel, les flèches, `Entrée`.
    await page.keyboard.press('ContextMenu');
    await expect(entry).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(entry).toBeFocused();
    await shot(page, 'op-menu-key');
    await page.keyboard.press('Enter');
    await expectWindowOf(board, number);
    await expect(windowOf(board).locator('[data-card-window-close]')).toBeFocused();
    await shot(page, 'op-menu-key-details');

    // `Échap` ferme la fenêtre et rend le focus à la carte ; la partie attend toujours le joueur.
    await page.keyboard.press('Escape');
    await expect(windowOf(board)).toBeHidden();
    await expect(card).toBeFocused();
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible();
    expect(errors).toEqual([]);
});
