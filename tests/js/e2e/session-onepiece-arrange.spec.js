/*
 * RANGER SA MAIN ET SES PERSONNAGES (one-piece E6/4.25) — humain (siège 0, la liste Ace) contre CPU (la liste Luffy).
 *
 * Deux gestes d'affichage de l'épreuve (`op-dnd.js`, gestes 2 et 3) : rien n'est envoyé — aucun `POST`, ni `/action`
 * ni `/advance` —, l'ordre servi ne bouge pas, et le rangement tient au rechargement de la page (le stockage du
 * navigateur, par partie et par siège).
 *
 * La main : la graine 7, tour 2, demande `main` (le rang de la 4.6). Les Personnages : la partie est d'abord jouée PAR
 * LES ROUTES (la méthode de la 4.11) — jouer le premier Personnage offert, payer, finir sa phase, refuser chaque
 * question — jusqu'à la demande `main` où le joueur a deux Personnages ; puis la page s'ouvre et il range À L'ÉCRAN.
 * Masquer les mains et cliquer une DON!! dessous est le scénario de la 4.6.2 (`session-onepiece-give-don.spec.js`).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.25-captures';
const HUMAN = `${TAG}op-arrange human`;
const CPU = `${TAG}op-arrange cpu`;
const EVENTS = ['OP17-017', 'OP17-019'];
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

/** La graine où le joueur, par la politique des routes, tient deux Personnages à une demande `main` (fiche, mesures). */
const CHARS_SEED = 7;

test.setTimeout(600_000);

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function create(page, label, seed) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: decks[0], controller: 'human', name: HUMAN }, { deck: decks[1], controller: 'cpu', name: CPU }],
        seed,
        matchId: `${TAG}op-arrange ${label}`,
    });

    return created.sessionId;
}

/** Le premier Personnage offert à la demande `main`, ni Lieu ni Événement. */
function character(projection) {
    const zones = projection.state.seats[0].zones;

    return projection.legalActions.filter((one) => one.kind === 'play_card')
        .map((one) => ({ action: one, card: zones.hand.find((card) => card.id === one.designates[0]) }))
        .find(({ card }) => card && !EVENTS.includes(card.card) && card.card !== 'OP16-021') ?? null;
}

/** La partie jouée par les routes jusqu'à la demande `main` du joueur où `until(projection)` est vrai. */
async function drive(page, id, until) {
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        const asked = projection.awaiting;
        if (asked?.seat !== 0) {
            expect(projection.advance).toBe(true);
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        const acts = projection.legalActions;
        let actionId;
        if (asked.kind === 'main') {
            if (until(projection)) {
                return projection;
            }
            actionId = character(projection)?.action.id ?? acts.find((one) => one.kind === 'end_main_phase').id;
        } else if (asked.kind === 'pay') {
            actionId = 'pay_cost';
        } else if (asked.kind === 'discard_character') {
            actionId = acts.find((one) => one.kind === 'discard_character').id;
        } else {
            actionId = DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean)?.id ?? acts[0]?.id;
        }
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence, actionId });
    }
    throw new Error('the gesture never came');
}

/** La page ouverte, ses erreurs de console et TOUS ses `POST` relevés — les images refusées exceptées (4.5). */
async function open(page, id, errors, posts) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST') {
            posts.push(request.url());
        }
    });
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');
const handIds = (board) => board.locator('[data-hand="bottom"] > .op-card[data-id]')
    .evaluateAll((nodes) => nodes.map((node) => node.dataset.id));
const handCard = (board, id) => board.locator(`[data-hand="bottom"] > .op-card[data-id="${id}"]`);
const mySlots = (board) => board.locator('[data-half="bottom"] [data-zone="chars"] .op-slot');
const slotIds = (board) => mySlots(board).evaluateAll((slots) => slots
    .map((slot) => slot.querySelector(':scope > .op-card[data-id]')?.dataset.id ?? null));
/** La main gardée dans le stockage du navigateur, pour la seule partie ouverte. */
const kept = (page) => page.evaluate(() => {
    const key = Object.keys(localStorage).find((one) => one.startsWith('op-board-layout:'));

    return key ? JSON.parse(localStorage.getItem(key)).hand : null;
});
const served = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection.state.seats[0];

/** Le mulligan gardé, puis la demande `main` du tour 2. */
async function untilMain(page, board) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
}

/** Prend `from` à la souris par le haut de sa face (`dy` px sous son bord) et le mène à `to` par pas, bouton enfoncé. */
async function hold(page, from, to, dy = 30) {
    const box = await from.boundingBox();
    const a = { x: box.x + box.width / 2, y: box.y + dy };
    await page.mouse.move(a.x, a.y);
    await page.mouse.down();
    await page.mouse.move(a.x + 4, a.y);
    await page.mouse.move(to.x, to.y, { steps: 14 });
}

const centre = async (locator) => {
    const box = await locator.boundingBox();

    return { x: box.x + box.width / 2, y: box.y + box.height / 2 };
};

test('ranger deux cartes de la main — au glisser, puis Alt + ← — et recharger : l’ordre tient, rien n’est envoyé',
    async ({ page }) => {
        const errors = [];
        const posts = [];
        const id = await create(page, 'hand', 7);
        const board = await open(page, id, errors, posts);
        await untilMain(page, board);
        posts.splice(0);
        const before = await handIds(board);
        expect(before.length).toBeGreaterThanOrEqual(4);
        const servedBefore = (await served(page, id)).zones.hand.map((card) => card.id);

        // La première carte glissée à droite de la dernière : elle prend le dernier rang.
        const last = await handCard(board, before[before.length - 1]).boundingBox();
        await hold(page, handCard(board, before[0]), { x: last.x + last.width * 0.85, y: last.y + 40 });
        await expect(board.locator('[data-hand="bottom"]')).toHaveClass(/is-sorting/);
        await page.mouse.up();
        const dragged = [...before.slice(1), before[0]];
        await expect.poll(() => handIds(board)).toEqual(dragged);
        // Le trajet fini, le rangement est gardé (une touche pendant le trajet n'est pas prise, comme dans l'épreuve).
        await expect.poll(() => kept(page)).toEqual(dragged);

        // Au clavier : la carte du milieu, Alt + ←, un rang plus tôt.
        const middle = dragged[2];
        await handCard(board, middle).focus();
        await page.keyboard.press('Alt+ArrowLeft');
        const ranged = [dragged[0], middle, dragged[1], ...dragged.slice(3)];
        await expect.poll(() => handIds(board)).toEqual(ranged);
        await expect(handCard(board, middle)).toBeFocused();
        await expect.poll(() => kept(page)).toEqual(ranged);
        await shot(page, 'op-arrange-hand');

        expect(posts, 'un rangement n’envoie rien').toEqual([]);
        expect((await served(page, id)).zones.hand.map((card) => card.id), 'l’ordre servi ne bouge pas')
            .toEqual(servedBefore);

        await page.reload();
        await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });
        await expect.poll(() => handIds(board)).toEqual(ranged);
        expect(errors).toEqual([]);
    });

test('ranger ses Personnages — se poser sur un emplacement libre, échanger — et recharger : la rangée tient',
    async ({ page }) => {
        const errors = [];
        const posts = [];
        const id = await create(page, 'chars', CHARS_SEED);
        await drive(page, id, (projection) => projection.state.seats[0].zones.character.length >= 2);
        const board = await open(page, id, errors, posts);
        await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });
        const start = await slotIds(board);
        const [first, second] = start.filter(Boolean);
        expect(start.slice(0, 2)).toEqual([first, second]);
        const servedBefore = (await served(page, id)).zones.character.map((card) => card.id);

        // Le premier glissé de côté jusqu'au quatrième emplacement, libre : « Move here ».
        const fourth = mySlots(board).nth(3);
        await hold(page, mySlots(board).nth(0).locator('.op-card'), await centre(fourth), 60);
        await expect(fourth).toHaveClass(/fx-drop/);
        await expect(fourth).toHaveClass(/is-over/);
        await expect(fourth).toHaveAttribute('data-drop-label', 'Move here');
        await expect(mySlots(board).nth(1)).toHaveAttribute('data-drop-label', 'Swap');
        await shot(page, 'op-arrange-chars-held');
        await page.mouse.up();
        await expect.poll(() => slotIds(board)).toEqual([null, second, null, first, null]);
        await expect(mySlots(board).nth(0)).toHaveClass(/is-empty/);

        // Le second, au clavier sur l'emplacement du premier : Entrée le prend, → → parcourent, Entrée échange.
        await mySlots(board).nth(1).locator('.op-card').focus();
        await page.keyboard.press('Enter');
        await expect(mySlots(board).nth(0)).toHaveClass(/is-over/);
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('ArrowRight');
        await expect(fourth).toHaveClass(/is-over/);
        await page.keyboard.press('Enter');
        await expect.poll(() => slotIds(board)).toEqual([null, first, null, second, null]);
        await shot(page, 'op-arrange-chars-swapped');

        expect(posts, 'un rangement n’envoie rien').toEqual([]);
        expect((await served(page, id)).zones.character.map((card) => card.id)).toEqual(servedBefore);

        await page.reload();
        await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });
        await expect.poll(() => slotIds(board)).toEqual([null, first, null, second, null]);
        expect(errors).toEqual([]);
    });

test('le mouvement réduit : le trajet du rangement tombe à 1 ms, la carte tenue penche encore', async ({ page }) => {
    const errors = [];
    const posts = [];
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const id = await create(page, 'reduced', 7);
    const board = await open(page, id, errors, posts);
    await untilMain(page, board);
    posts.splice(0);
    expect(await board.evaluate((node) => getComputedStyle(node).getPropertyValue('--op-t-move').trim())).toBe('1ms');
    const before = await handIds(board);
    const last = await handCard(board, before[before.length - 1]).boundingBox();
    await hold(page, handCard(board, before[0]), { x: last.x + last.width * 0.85, y: last.y + 40 });
    const tilt = await page.locator('.op-drag-layer > .op-card.is-dragging')
        .evaluate((node) => getComputedStyle(node).rotate);
    await page.mouse.up();
    // Le trajet d'arrivée (`OpAnim.move`, `--op-t-move`) : posé sans attendre.
    await expect.poll(() => handIds(board), { timeout: 1_000 }).toEqual([...before.slice(1), before[0]]);
    await expect(board.locator('.op-anim-move')).toHaveCount(0, { timeout: 1_000 });
    test.info().annotations.push({ type: 'tilt', description: tilt });
    expect(posts).toEqual([]);
    expect(errors).toEqual([]);
});
