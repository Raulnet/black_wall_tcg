/*
 * LA FENÊTRE DE CONSULTATION BRANCHÉE (one-piece E6/4.17) — humain (siège 0) contre CPU, sur des parties réelles.
 *
 * Ce qui précède la demande se joue PAR LES ROUTES, avec la politique de la 4.16 (jouer la première carte offerte,
 * attaquer le Leader adverse une fois par attaquant et par tour, payer, désigner la première cible offerte, refuser le
 * reste, ranger les premières candidates) ; les graines viennent d'une sonde non suivie qui l'a jouée (fiche 4.17,
 * mesures) :
 *
 *   - la liste Luffy contre elle-même, graine 2 : `OP16-034`, « [On Play] Look at 3 cards from the top of your deck;
 *     reveal up to 1 … and add it to your hand. Then, place the rest at the bottom of your deck in any order » — au
 *     rang 9 la demande `target` dont les candidates sont au deck (regarder, garder), au rang 11 le rangement des deux
 *     autres (`place_in_order`) ;
 *   - la liste Ace contre la liste Koala, graine 2 : `OP16-118`, « Look at 5 cards … » — au rang 119 le rangement des
 *     cinq cartes regardées.
 *
 * L'ordre des effets (`order`) n'est posé par aucune partie de ces listes (E5/4.23) : il n'est tenu que par le test
 * unitaire. Défausser N cartes de sa main (Sanji) se pose dans la fenêtre de défausse (ADR 0479, E6/4.16.1) : son
 * parcours est celui de `session-onepiece-request.spec.js`.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const KOALA = 'koala_hand_cream_11_10_2026';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.17-captures';
const HUMAN = `${TAG}op-look human`;
const CPU = `${TAG}op-look cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first', 'discard_character', 'choose_option'];

test.setTimeout(1_200_000);

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function create(page, decks, seed, label) {
    const ids = [await deckId(page, decks[0]), await deckId(page, decks[1])];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: ids[0], controller: 'human', name: HUMAN }, { deck: ids[1], controller: 'cpu', name: CPU }],
        seed,
        matchId: `${TAG}op-look ${label}`,
    });

    return created.sessionId;
}

/** La politique de la sonde (celle de la 4.16). */
function answerOf(projection, attacked) {
    const { awaiting: asked, legalActions: acts, arrangements: arranged } = projection;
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
    if (asked.kind === 'target') {
        const pick = acts.find((one) => one.kind === 'choose_target');
        const many = arranged.find((one) => one.kind === 'choose_target');
        if (pick) {
            return pick.id;
        }
        if (many) {
            return `choose_target:${many.candidates.slice(0, many.sizes[0]).join(',')}`;
        }
    }
    const declined = DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean);
    if (declined || acts[0]) {
        return (declined ?? acts[0]).id;
    }
    const ranged = arranged.find((one) => one.kind === 'place_in_order');

    return `place_in_order:${ranged.candidates.slice(0, ranged.sizes[0]).join(',')}${ranged.sides ? '=0' : ''}`;
}

/** Le numéro de la carte d'une demande d'effet, lu dans l'état servi au joueur. */
function sourceNumber(projection) {
    const id = projection.awaiting?.source?.card ?? null;
    const zones = projection.state.seats.flatMap((seat) => Object.values(seat.zones).filter(Array.isArray).flat());

    return zones.find((one) => one?.id === id)?.card ?? null;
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
    throw new Error('the request never came');
}

async function open(page, id, errors, sent) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST' && /\/action$/.test(request.url())) {
            sent.push(request.postDataJSON().actionId);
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

const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
const rankOf = async (board) => Number(await board.getAttribute('data-sequence'));
const veilOf = (board) => board.locator('.op-look-veil');
const items = (veil, zone) => veil.locator(`.op-look__zone[data-zone="${zone}"] .op-look__item`);
const idsIn = (veil, zone) => items(veil, zone).evaluateAll((nodes) => nodes.map((node) => node
    .querySelector('.op-card').dataset.id));
const item = (veil, id) => veil.locator('.op-look__item')
    .filter({ has: veil.page().locator(`.op-card[data-id="${id}"]`) });

/** La boîte d'un élément une fois immobile : la fenêtre s'ouvre en fondu et ses cartes naissent du deck. */
async function stableBox(locator) {
    let last = null;
    for (let i = 0; i < 40; i += 1) {
        const box = await locator.boundingBox();
        if (last && box && Math.abs(box.x - last.x) < 0.5 && Math.abs(box.y - last.y) < 0.5) {
            return box;
        }
        last = box;
        await locator.page().waitForTimeout(100);
    }

    return last;
}

/** La demande d'effet `target` de la carte `number` posée au joueur, telle que `test` la reconnaît. */
const askedBy = (number, test) => (projection) => projection.awaiting?.seat === 0
    && projection.awaiting.kind === 'target' && sourceNumber(projection) === number && test(projection);
const picking = (projection) => projection.arrangements.length === 0;
const ranging = (projection) => projection.arrangements.some((one) => one.kind === 'place_in_order');

test('`OP16-034` : regarder 3 cartes du deck, en garder une, puis ranger les deux autres — un envoi chacun', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [LUFFY, LUFFY], 2, 'pick');
    const before = await drive(page, id, askedBy('OP16-034', picking));
    const offered = before.legalActions.filter((one) => one.kind === 'choose_target').map((one) => one.designates[0]);
    expect(before.legalActions.some((one) => one.kind === 'choose_nothing')).toBe(true);
    const deck = before.state.seats[0].zones.deck.filter((one) => one.card).map((one) => one.id);
    expect(offered.every((one) => deck.includes(one))).toBe(true);
    const board = await open(page, id, errors, sent);
    const veil = veilOf(board);
    await expect(veil).toBeVisible({ timeout: 90_000 });
    await expect(board).toHaveAttribute('data-sequence', String(before.sequence));
    // La Demande dit de répondre dans la fenêtre ; la fenêtre, la carte qui demande et le texte servi de l'effet.
    await expect(board.locator('[data-ask] [data-ask-kind="target"] .op-side__q')).toHaveText('Answer in the window');
    await expect(veil.locator('.op-modal__title')).toHaveText('The cards looked at');
    await expect(veil.locator('.op-modal__lead')).toContainText('Look at 3 cards from the top of your deck');
    // Les cartes regardées : celles du deck servies de face, aucune autre ; celles que l'offre nomme peuvent partir.
    await expect(veil.locator('[data-act="ok"]')).toBeEnabled({ timeout: 30_000 });
    expect((await idsIn(veil, 'looked')).sort()).toEqual([...deck].sort());
    for (const card of deck) {
        const button = item(veil, card).locator('[data-to="chosen"]');
        await (offered.includes(card) ? expect(button).toBeEnabled() : expect(button).toBeDisabled());
    }
    await expect(veil.locator('[data-count="chosen"]')).toHaveText('0 / 1');
    const kept = offered[0];
    await item(veil, kept).locator('[data-to="chosen"]').click();
    await expect(veil.locator('[data-count="chosen"]')).toHaveText('1 / 1');
    expect(await idsIn(veil, 'chosen')).toEqual([kept]);
    await shot(page, 'op-look-pick');
    const rank = await rankOf(board);
    await veil.locator('[data-act="ok"]').click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual([`choose_target:${kept}`]);

    // Le rangement qui suit : une case de rangs, les deux cartes que l'arrangement sert ; Alt + → échange leurs rangs.
    await expect.poll(async () => ranging(await state(page, id)), { timeout: 90_000 }).toBe(true);
    const ranged = await state(page, id);
    const rest = ranged.arrangements[0].candidates;
    // La case sert sa destination et le sens de son ordre depuis la E5/4.23.1 : la forme entière d'aujourd'hui.
    expect(ranged.awaiting.zones).toEqual([{ key: 'chosen', min: 2, max: 2, ranked: true, destination: 'deck_bottom',
        order: 'last_at_bottom' }]);
    await expect(veil.locator('.op-modal__title')).toHaveText('Place the cards in order', { timeout: 90_000 });
    await expect(veil.locator('[data-act="ok"]')).toBeEnabled({ timeout: 30_000 });
    // La fenêtre écrit où vont les cartes et le sens de leurs rangs (ADR 0485 point 3, E6/4.16.1).
    const chosen = veil.locator('.op-look__zone[data-zone="chosen"]');
    await expect(chosen.locator('.op-look__tag')).toHaveText('Bottom of the deck');
    await expect(chosen.locator('.op-look__rule')).toHaveText('the last goes to the very bottom');
    expect(await idsIn(veil, 'chosen')).toEqual(rest);
    await item(veil, rest[0]).focus();
    await page.keyboard.press('Alt+ArrowRight');
    await expect.poll(() => idsIn(veil, 'chosen')).toEqual([rest[1], rest[0]]);
    await expect(items(veil, 'chosen').locator('.op-look__pos')).toHaveText(['1', '2']);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/op-range-destination.png` });
    await page.screenshot({ path: '../../docs/tasks/one-piece/E6-plateau/4.16.1-captures/op-range-destination.png' });
    const second = await rankOf(board);
    await page.keyboard.press('Enter');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(second);
    expect(sent).toEqual([`choose_target:${kept}`, `place_in_order:${rest[1]},${rest[0]}`]);
    await expect(veil).toHaveCount(0, { timeout: 30_000 });
    // Le serveur a jugé les deux réponses : la carte gardée est en main.
    await expect.poll(async () => (await state(page, id)).state.seats[0].zones.hand.map((one) => one.id))
        .toContain(kept);
    await shot(page, 'op-look-kept');
    expect(errors).toEqual([]);
});

test('`OP16-118` : ranger les cinq cartes regardées au glisser, « Valider » envoie l’ordre rendu', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [ACE, KOALA], 2, 'range');
    const before = await drive(page, id, askedBy('OP16-118', ranging));
    const [arranged] = before.arrangements;
    expect([arranged.sizes, arranged.sides, arranged.candidates.length]).toEqual([[5], false, 5]);
    const board = await open(page, id, errors, sent);
    const veil = veilOf(board);
    await expect(veil.locator('[data-act="ok"]')).toBeEnabled({ timeout: 90_000 });
    expect(await idsIn(veil, 'chosen')).toEqual(arranged.candidates);
    // Le glisser : la première carte lâchée après la dernière.
    const first = item(veil, arranged.candidates[0]).locator('.op-card');
    const last = item(veil, arranged.candidates[4]).locator('.op-card');
    const from = await stableBox(first);
    const to = await stableBox(last);
    await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
    await page.mouse.down();
    await page.mouse.move(from.x + from.width / 2 + 20, from.y + from.height / 2, { steps: 4 });
    await page.mouse.move(to.x + to.width + 40, to.y + to.height / 2, { steps: 12 });
    await page.mouse.move(to.x + to.width + 60, to.y + to.height / 2, { steps: 4 });
    await page.mouse.up();
    const order = [...arranged.candidates.slice(1), arranged.candidates[0]];
    await expect.poll(() => idsIn(veil, 'chosen')).toEqual(order);
    await shot(page, 'op-look-range-five');
    const rank = await rankOf(board);
    await veil.locator('[data-act="ok"]').click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual([`place_in_order:${order.join(',')}`]);
    await expect(veil).toHaveCount(0, { timeout: 30_000 });
    expect(errors).toEqual([]);
});
