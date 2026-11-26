/*
 * LE CONTRE AU DOUBLE CLIC, ÉCHAP REFUSE, LE CONTRE PAR UN ÉVÉNEMENT (one-piece E6/4.30, ADR 0427, 0428, 0434, 0450) —
 * humain (siège 0, la liste Ace, son Événement `[Contre]` `OP17-017`) contre CPU (la liste Luffy), graine 6.
 *
 * Ce qui précède le geste se joue PAR LES ROUTES (la méthode des 4.10 et 4.19) : une politique fixe — le premier
 * Personnage offert hors Événement, une attaque du Leader adverse par chaque attaquant offert une fois par tour, payer,
 * finir sa phase, refuser chaque question —, rejouée à l'identique à graine égale ; puis la page s'ouvre. Relevé par une
 * sonde non suivie (fiche 4.30, mesures) : à la graine 6, le CPU attaque au tour 4 (la demande `block`, puis
 * `counter`) et au tour 8 (`counter`, `counter_event:{OP17-017}` offert, trois DON!! redressées).
 *
 * Aucune ligne de journal n'est tenue mot pour mot : leur libellé appartient au moteur, qui le reprend en parallèle.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.30-captures';
const HUMAN = `${TAG}op-counter human`;
const CPU = `${TAG}op-counter cpu`;
const SEED = 6;
const COUNTER_EVENT = 'OP17-017';
const EVENTS = ['OP17-017', 'OP17-019'];
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];
const ON_DON = { position: { x: 30, y: 8 } };

test.setTimeout(600_000);

/** L'observateur : chaque carte posée dans le panneau « En jeu », avec l'étiquette du panneau à ce moment. */
function observe() {
    window.__played = [];
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            m.addedNodes.forEach((node) => {
                if (node.nodeType === 1 && node.classList.contains('op-card')
                    && target.classList?.contains('op-side__stack')) {
                    window.__played.push(['shown', node.dataset.id ?? null,
                        target.closest('.op-side__sec')?.querySelector('.op-side__hint')?.textContent ?? null]);
                }
            });
        }
    }).observe(document, { subtree: true, childList: true });
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function create(page, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: decks[0], controller: 'human', name: HUMAN }, { deck: decks[1], controller: 'cpu', name: CPU }],
        seed: SEED,
        matchId: `${TAG}op-counter ${label}`,
    });

    return created.sessionId;
}

function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

function mainAnswer(projection, attacked) {
    const acts = projection.legalActions;
    const hand = projection.state.seats[0].zones.hand;
    const num = (id) => hand.find((card) => card.id === id)?.card;
    const play = acts.find((one) => one.kind === 'play_card' && !EVENTS.includes(num(one.designates[0])));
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

function answerOf(projection, attacked) {
    const { awaiting: asked, legalActions: acts } = projection;
    if (asked.kind === 'main') {
        return mainAnswer(projection, attacked);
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

/** La partie jouée par les routes, avec la politique fixe, jusqu'au rang où `until(projection)` est vrai. */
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

/** La page ouverte, ses erreurs de console et ses envois `/action` relevés — les images refusées exceptées (4.5). */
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
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const played = (page) => page.evaluate(() => window.__played);
const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const handCard = (board, id) => board.locator(`[data-hand="bottom"] > .op-card[data-id="${id}"]`);
const don = (board, id) => board.locator(`[data-half="bottom"] [data-zone="cost"] .op-don__card[data-don="${id}"]`);
const restedDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card.is-rested');
const trashCount = (board) => board.locator('[data-half="bottom"] [data-zone="trash"] .op-zone__n');
const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;

/** La demande dite posée par l'écran au rang que le serveur sert : la Demande d'avant reste affichée pendant le pas. */
async function posed(page, board, id, kind) {
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.awaiting?.kind === kind && await ask(board, kind).isVisible()
            && Number(await board.getAttribute('data-sequence')) === served.sequence;
    }, { timeout: 60_000 }).toBe(true);
}

/** La première demande `counter` du joueur où le serveur offre l'Événement `[Contre]` (tour 8). */
const eventOffered = (served) => served.awaiting?.kind === 'counter' && served.awaiting.seat === 0
    && served.legalActions.some((one) => one.kind === 'counter_event');

test('« Don’t block » sur Échap ; puis un clic simple n’envoie rien, le double clic contre vers la carte attaquée', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'double');
    await drive(page, id, (served) => served.awaiting?.kind === 'block' && served.awaiting.seat === 0);
    const board = await open(page, id, errors, sent);

    // La demande `block` : « Don't block Esc », et `Entrée` ne refuse rien.
    const block = ask(board, 'block');
    await posed(page, board, id, 'block');
    await expect(block.locator('[data-answer="no_block"]')).toHaveText("Don't block Esc");
    await expect(block.locator('[data-key="enter"]')).toHaveCount(0);
    await shot(page, 'op-counter-no-block');
    await page.keyboard.press('Enter');
    await page.waitForTimeout(600);
    expect(sent).toEqual([]);
    await page.keyboard.press('Escape');
    await expect.poll(() => sent.at(-1)).toBe('no_block');

    // La demande `counter` : les Personnages offerts vers la carte attaquée, marqués ; l'indication du double clic.
    const counter = ask(board, 'counter');
    await posed(page, board, id, 'counter');
    const served = await state(page, id);
    const target = served.state.battle.target;
    const offers = served.legalActions.filter((one) => one.kind === 'counter_character' && one.designates[1] === target);
    const card = offers[0].designates[0];
    await expect(handCard(board, card)).toHaveClass(/fx-select/);
    await expect(counter.locator('[data-counter-hint]')).toHaveText(
        'Double click: counter, the bonus goes to the attacked card.');
    await shot(page, 'op-counter-double');
    const before = sent.length;
    await handCard(board, card).click();
    await page.waitForTimeout(600);
    expect(sent.length, 'un clic simple n’envoie rien').toBe(before);
    const trash = served.state.seats[0].zones.trash.length;
    await handCard(board, card).dblclick();
    await expect.poll(() => sent.at(-1)).toBe(`counter_character:${card},${target}`);
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'shown' && entry[1] === card),
        { timeout: 30_000 }).toBe(true);
    await posed(page, board, id, 'counter');
    expect((await state(page, id)).state.seats[0].zones.trash).toHaveLength(trash + 1);

    // `Échap` : « Don't counter ».
    await page.keyboard.press('Escape');
    await expect.poll(() => sent.at(-1)).toBe('no_counter');
    expect(sent.filter((one) => one.startsWith('counter_character:'))).toHaveLength(1);
    expect(errors).toEqual([]);
});

test('contrer par un Événement : le tampon s’ouvre, « Cancel » annule (`decline_cost`), puis rouvert et payé', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'event');
    const projection = await drive(page, id, eventOffered);
    const offer = projection.legalActions.find((one) => one.kind === 'counter_event');
    const [card] = offer.designates;
    const hand = projection.state.seats[0].zones.hand;
    expect(hand.find((one) => one.id === card).card).toBe(COUNTER_EVENT);
    const board = await open(page, id, errors, sent);

    const counter = ask(board, 'counter');
    await posed(page, board, id, 'counter');
    await expect(handCard(board, card)).toHaveClass(/fx-select/);
    await expect(handCard(board, card)).not.toHaveClass(/is-unplayable/);

    // Le double clic : `counter_event`, le tampon de la 4.7 — la carte levée, « Pay 1 DON!! », « Cancel » sur Échap.
    await handCard(board, card).dblclick();
    await expect.poll(() => sent.at(-1)).toBe(offer.id);
    const pay = ask(board, 'pay');
    await posed(page, board, id, 'pay');
    const paying = await state(page, id);
    expect(paying.sequence, 'le tampon : le même rang').toBe(projection.sequence);
    expect(paying.payment).toMatchObject({ seat: 0, for: { kind: 'counter', card } });
    await expect(pay.locator('.op-side__q')).toHaveText(`Pay ${paying.payment.due.rest} DON!!`);
    await expect(pay.locator('[data-answer="decline_cost"]')).toHaveText('Cancel Esc');
    await expect(handCard(board, card)).toHaveClass(/is-peek/);
    await shot(page, 'op-counter-event-pay');
    await page.keyboard.press('Escape');
    await expect.poll(() => sent.at(-1)).toBe('decline_cost');
    await posed(page, board, id, 'counter');
    const declined = await state(page, id);
    expect(declined.sequence).toBe(projection.sequence);
    expect(declined.payment).toBeNull();
    await expect(handCard(board, card)).toHaveClass(/fx-select/);

    // Rouvert, payé (`Entrée`) : les DON!! couchées, la carte dans « En jeu » (« Counter »), puis au Trash.
    const trashed = Number(await trashCount(board).textContent());
    const rested = await restedDons(board).count();
    await handCard(board, card).dblclick();
    await posed(page, board, id, 'pay');
    await page.keyboard.press('Enter');
    await expect.poll(() => sent.at(-1)).toBe('pay_cost');
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'shown' && entry[1] === card
        && entry[2] === 'Counter'), { timeout: 30_000 }).toBe(true);
    await shot(page, 'op-counter-event-shown');
    await expect(trashCount(board)).toHaveText(String(trashed + 1), { timeout: 30_000 });
    await expect(restedDons(board)).toHaveCount(rested + paying.payment.due.rest, { timeout: 30_000 });
    const after = await state(page, id);
    expect(after.sequence).toBeGreaterThan(projection.sequence);
    expect(after.state.seats[0].zones.trash.map((one) => one.id)).toContain(card);
    expect(sent).toEqual([offer.id, 'decline_cost', offer.id, 'pay_cost']);
    expect(errors).toEqual([]);
});

test('contrer par un Événement avec une DON!! inclinée d’avance pendant la demande : posé sans tampon', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'ahead');
    const projection = await drive(page, id, eventOffered);
    const offer = projection.legalActions.find((one) => one.kind === 'counter_event');
    const [card] = offer.designates;
    const engage = projection.legalActions.find((one) => one.kind === 'engage_don');
    expect(engage, 'une DON!! offerte d’avance pendant `counter` (E5/4.30)').toBeTruthy();
    const [dId] = engage.designates;
    const board = await open(page, id, errors, sent);

    const counter = ask(board, 'counter');
    await posed(page, board, id, 'counter');
    await don(board, dId).dblclick(ON_DON);
    await expect.poll(() => sent.at(-1)).toBe(engage.id);
    await expect(don(board, dId)).toHaveClass(/is-chosen/);
    await expect(counter.locator('[data-ahead="1"]')).toBeVisible();
    const ahead = await state(page, id);
    expect(ahead.sequence).toBe(projection.sequence);
    expect(ahead.payment).toMatchObject({ seat: 0, for: null, engaged: [dId] });
    await shot(page, 'op-counter-ahead');

    // L'Événement : le coût couvert, aucun tampon — un rang écrit, la carte au Trash.
    const trashed = Number(await trashCount(board).textContent());
    await handCard(board, card).dblclick();
    await expect.poll(() => sent.at(-1)).toBe(offer.id);
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'shown' && entry[1] === card),
        { timeout: 30_000 }).toBe(true);
    await expect(trashCount(board)).toHaveText(String(trashed + 1), { timeout: 30_000 });
    await expect(ask(board, 'pay')).toHaveCount(0);
    expect((await state(page, id)).sequence).toBeGreaterThan(projection.sequence);
    expect(sent).toEqual([engage.id, offer.id]);
    expect(errors).toEqual([]);
});
