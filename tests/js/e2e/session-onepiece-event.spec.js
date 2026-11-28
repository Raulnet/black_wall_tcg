/*
 * JOUER UN ÉVÉNEMENT ET CONTRER PAR UN ÉVÉNEMENT À L'ÉCRAN (one-piece E6/4.19) — humain (siège 0, la liste Ace : ses
 * Événements `OP17-019`, `[Principale]`, et `OP17-017`, `[Contre]`) contre CPU (la liste Luffy : `OP16-058`, joué en
 * `[Contre]`).
 *
 * Ce qui précède le geste éprouvé se joue PAR LES ROUTES (la méthode de la 4.10) : une politique fixe — jouer le
 * premier Personnage offert hors Événement, attaquer le Leader adverse avec chaque attaquant offert une fois par tour,
 * payer, finir sa phase, refuser chaque question —, rejouée à l'identique à graine égale, jusqu'au rang où le geste se
 * présente ; puis la page s'ouvre et le joueur joue — ou regarde — À L'ÉCRAN.
 *
 * Un observateur posé avant le chargement note ce que l'écran joue : une carte qui entre dans le panneau « En jeu »,
 * le mot-clef de son illumination (`.op-anim-kw`), et l'étiquette que le panneau porte à ce moment.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.19-captures';
const HUMAN = `${TAG}op-event human`;
const CPU = `${TAG}op-event cpu`;
const MAIN_EVENT = 'OP17-019';
const EVENTS = ['OP17-017', 'OP17-019'];
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

/**
 * Les graines relevées par la même politique jouée par les routes (sonde non suivie, fiche 4.19, mesures) : la 8 offre
 * `OP17-019` au tour 2 ; la 1 voit le CPU contrer par `OP16-058` au rang 34 (tour 5, le Leader du joueur attaquant le
 * sien) ; la 6 offre au joueur `counter_event` (`OP17-017`) au tour 8, pendant une attaque du CPU.
 */
const EVENT_SEED = 8;
const CPU_COUNTER_SEED = 1;
const CPU_COUNTER_RANK = 34;
const MY_COUNTER_SEED = 6;

test.setTimeout(600_000);

function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                // `OpAnim.present` réécrit le panneau puis y pose la carte, dans sa pile (`.op-side__stack`).
                if (node.classList.contains('op-card') && target.classList?.contains('op-side__stack')) {
                    note('shown', node.dataset.id ?? null,
                        target.closest('.op-side__sec')?.querySelector('.op-side__hint')?.textContent ?? null);
                } else if (node.classList.contains('op-anim-kw')) {
                    note('glow', target.dataset?.id ?? null, node.textContent);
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

async function create(page, label, seed) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: decks[0], controller: 'human', name: HUMAN }, { deck: decks[1], controller: 'cpu', name: CPU }],
        seed,
        matchId: `${TAG}op-event ${label}`,
    });

    return created.sessionId;
}

function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

/** Ce que la politique répond à la demande `main` : un Personnage hors Événement, sinon une attaque, sinon la fin. */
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
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const endTurn = (board) => ask(board, 'main').locator('[data-answer="end_main_phase"]');
const handCard = (board, id) => board.locator(`[data-hand="bottom"] > .op-card[data-id="${id}"]`);
const mySlots = (board) => board.locator('[data-half="bottom"] [data-zone="chars"] .op-slot');
const trashCount = (board, half) => board.locator(`[data-half="${half}"] [data-zone="trash"] .op-zone__n`);
const panel = (board) => board.locator('.op-side__sec:has([data-in-play])');
const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;

/** Le premier `[Principale]` offert : `OP17-019`, à la demande `main` du joueur. */
const eventOffered = (projection) => projection.awaiting?.kind === 'main' && projection.awaiting.seat === 0
    && projection.legalActions.some((one) => one.kind === 'play_card' && projection.state.seats[0].zones.hand
        .find((card) => card.id === one.designates[0])?.card === MAIN_EVENT);

function eventId(projection) {
    return projection.state.seats[0].zones.hand.find((card) => card.card === MAIN_EVENT
        && projection.legalActions.some((one) => one.id === `play_card:${card.id}`)).id;
}

/**
 * Le fait joué : « En jeu », « Event », l'illumination « Main », la carte au Trash (le compteur +1), la ligne ; puis
 * l'écran arrêté sur la question que son effet pose, imprimée par son genre (4.17), au rang servi.
 */
async function eventPlayed(page, board, id, event, trashed) {
    await expect(trashCount(board, 'bottom')).toHaveText(String(trashed + 1), { timeout: 30_000 });
    // Le nom de la carte est celui que le journal sert (E5/4.25), jamais composé ici.
    await expect.poll(async () => (await logTexts(board)).filter((line) => line.startsWith(`${HUMAN} play `)
        && line.endsWith(' (1)')).length, { timeout: 30_000 }).toBeGreaterThan(0);
    const seen = await played(page);
    expect(seen).toEqual(expect.arrayContaining([['shown', event, 'Event'], ['glow', event, 'Main']]));
    const at = (what) => seen.findIndex((entry) => entry[0] === what);
    expect(at('shown')).toBeLessThan(at('glow'));
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.awaiting?.seat === 0 && served.awaiting.kind !== 'main'
            && Number(await board.getAttribute('data-sequence')) === served.sequence
            && await ask(board, served.awaiting.kind).isVisible();
    }, { timeout: 60_000 }).toBe(true);
    const after = await state(page, id);
    expect(after.state.seats[0].zones.trash.map((card) => card.id)).toContain(event);
    expect(after.state.seats[0].zones.hand.map((card) => card.id)).not.toContain(event);
}

test('jouer un Événement au clic : le tampon, « En jeu », l’illumination, le Trash, sa ligne', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'click', EVENT_SEED);
    const projection = await drive(page, id, eventOffered);
    const event = eventId(projection);
    const trashed = projection.state.seats[0].zones.trash.length;
    const board = await open(page, id, errors, sent);
    await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });

    await expect(handCard(board, event)).not.toHaveClass(/is-unplayable/);
    const card = handCard(board, event);
    await card.hover();
    await card.click({ position: { x: (await card.boundingBox()).width / 2, y: 40 } });
    await expect(handCard(board, event)).toHaveClass(/is-peek/);
    await expect(ask(board, 'pay').locator('.op-side__why')).toContainText('To play ');
    await shot(page, 'op-event-pay');
    await page.keyboard.press('Enter');
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'glow'), { timeout: 30_000 })
        .toBe(true);
    await shot(page, 'op-event-shown');
    await eventPlayed(page, board, id, event, trashed);
    expect(sent).toEqual([`play_card:${event}`, 'pay_cost']);
    await shot(page, 'op-event-played');
    expect(errors).toEqual([]);
});

test('jouer un Événement au glisser : le panneau « En jeu » seul s’ouvre, « Play the Event » ; payé, il passe', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'drag', EVENT_SEED);
    const projection = await drive(page, id, eventOffered);
    const event = eventId(projection);
    const trashed = projection.state.seats[0].zones.trash.length;
    const board = await open(page, id, errors, sent);
    await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });

    const card = handCard(board, event);
    await card.hover();
    const a = await card.boundingBox();
    const b = await panel(board).boundingBox();
    await page.mouse.move(a.x + a.width / 2, a.y + 40);
    await page.mouse.down();
    await page.mouse.move(a.x + a.width / 2 + 3, a.y + 37);
    await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 12 });
    await expect(panel(board)).toHaveClass(/fx-drop/);
    await expect(panel(board)).toHaveAttribute('data-drop-label', 'Play the Event');
    await expect(mySlots(board).and(board.locator('.fx-drop'))).toHaveCount(0);
    await expect(board.locator('[data-half="bottom"] [data-zone="stage"] .op-slot.fx-drop')).toHaveCount(0);
    await shot(page, 'op-event-drag');
    await page.mouse.up();

    await expect(ask(board, 'pay')).toBeVisible({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await eventPlayed(page, board, id, event, trashed);
    expect(sent).toEqual([`play_card:${event}`, 'pay_cost']);
    expect(errors).toEqual([]);
});

test('le CPU contre par un Événement : sa carte passe par « En jeu », retournée, « Counter », puis au Trash', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'cpu-counter', CPU_COUNTER_SEED);
    const before = await drive(page, id, (projection) => projection.sequence === CPU_COUNTER_RANK - 1);
    expect(before.awaiting?.seat ?? null).not.toBe(0);
    const trashed = before.state.seats[1].zones.trash.length;
    const board = await open(page, id, errors, sent);

    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'shown' && entry[2] === 'Counter'),
        { timeout: 60_000 }).toBe(true);
    await shot(page, 'op-event-cpu-counter');
    await expect.poll(async () => (await logTexts(board)).some((line) => line.startsWith(`${CPU} counter with `)),
        { timeout: 60_000 }).toBe(true);
    const counter = (await api(page, 'get', `/api/sessions/${id}/state?sequence=${CPU_COUNTER_RANK}`)).projection;
    const moved = counter.step.moves.find((move) => move.kind === 'move');
    expect(counter.step.kind).toBe('counter');
    expect(counter.step.moves.some((move) => move.kind === 'power')).toBe(false);
    expect(moved.revealed).toMatch(/^s1-hand-\d+$/);
    const number = counter.state.seats[1].zones.trash.find((card) => card.id === moved.card).card;
    expect(number).toBe('OP16-058');
    // La carte de dos de la main adverse, prise à sa place servie (`revealed`), montrée « Counter » puis retournée.
    expect((await played(page)).filter((entry) => entry[0] === 'shown' && entry[2] === 'Counter')).toHaveLength(1);
    // L'Événement se montre sans s'illuminer (démo B5) ; seule l'issue de son effet, servie au rang suivant, l'illumine
    // au panneau « En jeu » (E6/4.12).
    const seen = await played(page);
    const effect = seen.findIndex((entry) => entry[0] === 'shown' && entry[2] === 'Effect · Counter');
    expect(seen.slice(0, effect < 0 ? seen.length : effect).some((entry) => entry[0] === 'glow')).toBe(false);
    await expect(trashCount(board, 'top')).not.toHaveText(String(trashed), { timeout: 30_000 });
    expect(errors).toEqual([]);
});

test('le joueur attaqué : un Événement `[Contre]` offert s’allume, son tampon étant servi (E6/4.30)', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'my-counter', MY_COUNTER_SEED);
    const projection = await drive(page, id, (served) => served.awaiting?.kind === 'counter'
        && served.awaiting.seat === 0 && served.legalActions.some((one) => one.kind === 'counter_event'));
    const offered = projection.legalActions.filter((one) => one.kind === 'counter_event')
        .map((one) => one.designates[0]);
    const board = await open(page, id, errors, sent);

    await expect(ask(board, 'counter')).toBeVisible({ timeout: 60_000 });
    for (const card of offered) {
        await expect(handCard(board, card)).toHaveClass(/fx-select/);
        await expect(handCard(board, card)).not.toHaveClass(/is-unplayable/);
    }
    expect(sent).toEqual([]);
    expect(errors).toEqual([]);
});
