/*
 * JOUER UN LIEU ET LE SIXIÈME PERSONNAGE À L'ÉCRAN (one-piece E6/4.11) — humain (siège 0, la liste Ace, seule à porter
 * un Lieu : Moby Dick, `OP16-021`) contre CPU (la liste Luffy).
 *
 * Ce qui précède le geste éprouvé se joue PAR LES ROUTES (la méthode de la 4.10) : une politique fixe — jouer le Lieu
 * offert, sinon le premier Personnage offert, payer, finir sa phase, refuser chaque question —, rejouée à l'identique à
 * graine égale, jusqu'à la demande `main` où le geste se présente ; puis la page s'ouvre et le joueur joue À L'ÉCRAN.
 * L'effet `[Jouée]` de Moby Dick (regarder 3 cartes) pose ensuite une question que l'écran ne sait pas encore poser
 * (E6/4.17) : il s'arrête dessus, imprimée par son genre, et le scénario n'en lit que ce qui précède.
 *
 * Un observateur posé avant le chargement note ce que l'écran joue : une carte qui se pose dans un emplacement, une
 * marque « Played this turn », et tout tampon de K.O. (`.op-ko`) — la défausse du sixième n'en pose aucun.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.11-captures';
const HUMAN = `${TAG}op-stage human`;
const CPU = `${TAG}op-stage cpu`;
const STAGE = 'OP16-021';
const EVENTS = ['OP17-017', 'OP17-019'];
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

/**
 * Les graines relevées par la même politique jouée par les routes (sonde non suivie, fiche 4.11, mesures) : la 7 joue
 * le premier Lieu au tour 2 (rang 9) ; la 5 joue le second Moby Dick au tour 2 (rang 19), sur le premier ; la 11
 * pose son sixième Personnage au tour 6 (rang 27), sans question après la défausse.
 */
const REPLACE_SEED = 5;
const SIXTH_SEED = 11;

test.setTimeout(600_000);

function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    const half = (node) => node.closest?.('[data-half]')?.dataset.half ?? null;
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.classList.contains('op-ko')) {
                    note('ko', half(target));
                } else if (node.classList.contains('op-card') && target.classList?.contains('op-slot')) {
                    note('land', half(target), target.closest('[data-zone]')?.dataset.zone ?? null,
                        node.dataset.id ?? null);
                } else if (node.classList.contains('op-card__flag')) {
                    note('flag', half(target), node.textContent);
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
        matchId: `${TAG}op-stage ${label}`,
    });

    return created.sessionId;
}

/** Ce que la politique joue à la demande `main` : le Lieu offert, sinon le premier Personnage offert. */
function choice(projection) {
    const zones = projection.state.seats[0].zones;
    const plays = projection.legalActions.filter((one) => one.kind === 'play_card')
        .map((one) => ({ action: one, card: zones.hand.find((card) => card.id === one.designates[0]) }))
        .filter(({ card }) => card && !EVENTS.includes(card.card));

    return plays.find(({ card }) => card.card === STAGE) ?? plays[0] ?? null;
}

/** L'ordre servi à une demande `target` qui n'offre aucune réponse listée (« dans l'ordre de votre choix »). */
function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

/**
 * La partie jouée par les routes, avec la politique fixe, jusqu'à la demande `main` du joueur où `until(projection,
 * chosen)` est vrai ; rend cette projection.
 */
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
            const chosen = choice(projection);
            if (until(projection, chosen)) {
                return { projection, chosen };
            }
            actionId = chosen?.action.id ?? acts.find((one) => one.kind === 'end_main_phase').id;
        } else if (asked.kind === 'pay') {
            actionId = 'pay_cost';
        } else if (asked.kind === 'discard_character') {
            actionId = acts.find((one) => one.kind === 'discard_character').id;
        } else {
            actionId = DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean)?.id
                ?? acts[0]?.id ?? inOrder(projection);
        }
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence, actionId });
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
    const board = page.locator('[data-op-board]');
    await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });

    return board;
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
const stageSlot = (board) => board.locator('[data-half="bottom"] [data-zone="stage"] .op-slot');
const mySlots = (board) => board.locator('[data-half="bottom"] [data-zone="chars"] .op-slot');
const myChar = (board, id) => board.locator(`[data-half="bottom"] [data-zone="chars"] .op-card[data-id="${id}"]`);
const trashCount = (board) => board.locator('[data-half="bottom"] [data-zone="trash"] .op-zone__n');

async function clickHand(board, id) {
    const card = handCard(board, id);
    await card.hover();
    // Au milieu de son bord haut : la dernière carte de l'éventail penche, le coin de sa boîte tombe sur sa voisine.
    const box = await card.boundingBox();
    await card.click({ position: { x: box.width / 2, y: 40 } });
}

/** Le paiement ouvert pour `name`, confirmé à `Entrée`. */
async function pay(board, page, name) {
    await expect(ask(board, 'pay')).toBeVisible();
    await expect(ask(board, 'pay').locator('.op-side__why')).toContainText(`To play ${name}.`);
    await page.keyboard.press('Enter');
}

/** Le Lieu posé, sa marque, sa ligne ; puis l'écran arrêté sur la question de son `[Jouée]`, imprimée. */
async function stagePosed(page, board, id, stage) {
    await expect(stageSlot(board).locator(`.op-card[data-id="${stage}"]`)).toHaveCount(1, { timeout: 30_000 });
    await expect(stageSlot(board).locator('.op-card__flag')).toHaveText('Played this turn');
    await expect.poll(async () => (await logTexts(board)).filter((line) => line === `${HUMAN} play Moby Dick (1)`)
        .length, { timeout: 30_000 }).toBeGreaterThan(0);
    await expect(board.locator('[data-ask] [data-ask-kind="target"]')).toBeVisible({ timeout: 30_000 });
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(projection.state.seats[0].zones.stage.map((card) => card.id)).toEqual([stage]);
}

/** Le premier Lieu offert sur une zone de Lieu vide : la graine 7, tour 2 (fiche 4.7, mesures). */
const firstStage = (projection, chosen) => chosen?.card.card === STAGE && projection.state.seats[0].zones.stage.length === 0;

test('jouer un Lieu au clic : le tampon, la carte de la main à la zone de Lieu, sa marque, sa ligne', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'click', 7);
    const { chosen } = await drive(page, id, firstStage);
    const board = await open(page, id, errors, sent);
    const moby = chosen.card.id;

    await expect(handCard(board, moby)).not.toHaveClass(/is-unplayable/);
    await clickHand(board, moby);
    await expect(handCard(board, moby)).toHaveClass(/is-peek/);
    await pay(board, page, 'Moby Dick');
    await stagePosed(page, board, id, moby);
    expect(sent).toEqual([`play_card:${moby}`, 'pay_cost']);
    expect(await played(page)).toEqual(expect.arrayContaining([['land', 'bottom', 'stage', moby],
        ['flag', 'bottom', 'Played this turn']]));
    await shot(page, 'op-stage-played');
    expect(errors).toEqual([]);
});

test('jouer un Lieu au glisser : l’emplacement de Lieu et le panneau s’ouvrent, « Play the Stage » ; la carte posée', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'drag', 7);
    const { chosen } = await drive(page, id, firstStage);
    const board = await open(page, id, errors, sent);
    const moby = chosen.card.id;

    const card = handCard(board, moby);
    await card.hover();
    const a = await card.boundingBox();
    const b = await stageSlot(board).boundingBox();
    await page.mouse.move(a.x + a.width / 2, a.y + 40);
    await page.mouse.down();
    await page.mouse.move(a.x + a.width / 2 + 3, a.y + 37);
    await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 12 });
    await expect(stageSlot(board)).toHaveClass(/fx-drop/);
    await expect(stageSlot(board)).toHaveAttribute('data-drop-label', 'Play the Stage');
    await expect(board.locator('.op-side__sec.fx-drop')).toHaveAttribute('data-drop-label', 'Play the Stage');
    await expect(mySlots(board).and(board.locator('.fx-drop'))).toHaveCount(0);
    await shot(page, 'op-stage-drag');
    await page.mouse.up();

    await pay(board, page, 'Moby Dick');
    await stagePosed(page, board, id, moby);
    expect(sent).toEqual([`play_card:${moby}`, 'pay_cost']);
    expect(errors).toEqual([]);
});

test('remplacer un Lieu : l’ancien part au Trash par un simple trajet, puis le nouveau se pose', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'replace', REPLACE_SEED);
    const { projection, chosen } = await drive(page, id, (served, next) => next?.card.card === STAGE
        && served.state.seats[0].zones.stage.length === 1);
    const old = projection.state.seats[0].zones.stage[0].id;
    const trashed = projection.state.seats[0].zones.trash.length;
    const board = await open(page, id, errors, sent);
    const moby = chosen.card.id;
    await expect(stageSlot(board).locator(`.op-card[data-id="${old}"]`)).toHaveCount(1);

    const start = (await played(page)).length;
    await clickHand(board, moby);
    await pay(board, page, 'Moby Dick');
    await stagePosed(page, board, id, moby);
    await expect(trashCount(board)).toHaveText(String(trashed + 1));
    const after = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(after.projection.state.seats[0].zones.trash.map((card) => card.id)).toContain(old);
    const seen = (await played(page)).slice(start);
    expect(seen.filter(([what]) => what === 'ko')).toEqual([]);
    expect(seen).toEqual(expect.arrayContaining([['land', 'bottom', 'stage', moby]]));
    expect(errors).toEqual([]);
});

test('jouer un sixième Personnage : payé, il attend au panneau ; la Demande dit quoi défausser, un clic ; jamais de K.O.', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'sixth', SIXTH_SEED);
    const { projection, chosen } = await drive(page, id, (served, next) => next !== null && next.card.card !== STAGE
        && served.state.seats[0].zones.character.length === 5);
    const five = projection.state.seats[0].zones.character.map((card) => card.id);
    const board = await open(page, id, errors, sent);
    const sixth = chosen.card.id;

    await clickHand(board, sixth);
    await expect(ask(board, 'pay')).toBeVisible();
    await page.keyboard.press('Enter');

    // Entre les deux rangs : la carte payée attend au panneau « En jeu » (E6/4.31) ; les cinq Personnages offerts.
    const discard = ask(board, 'discard_character');
    await expect(discard).toBeVisible({ timeout: 30_000 });
    await expect(discard.locator('.op-side__q')).toHaveText('Trash a Character');
    await expect(discard.locator('.op-side__why')).toContainText('Your Character area is full: trash one of ');
    await expect(discard.locator('.op-side__why')).toContainText('This is not a K.O.');
    await expect(handCard(board, sixth)).toHaveCount(0);
    await expect(board.locator(`[data-in-play] .op-card[data-id="${sixth}"]`)).toBeVisible();
    await expect(board.locator('[data-half="bottom"] [data-zone="chars"] .op-card.fx-select')).toHaveCount(5);
    await shot(page, 'op-sixth-discard');
    const between = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(between.projection.state.seats[0].zones.hand.map((card) => card.id)).toContain(sixth);

    // Le clic : la carte défaussée part au Trash, la carte payée se pose à l'emplacement libéré.
    const victim = five[1];
    const at = await mySlots(board).evaluateAll((slots, wanted) => slots.findIndex((slot) =>
        slot.querySelector(`.op-card[data-id="${wanted}"]`)), victim);
    const start = (await played(page)).length;
    await myChar(board, victim).click();
    await expect(myChar(board, sixth)).toHaveCount(1, { timeout: 30_000 });
    await expect(myChar(board, victim)).toHaveCount(0);
    await expect(mySlots(board).nth(at).locator(`.op-card[data-id="${sixth}"]`)).toHaveCount(1);
    await expect(myChar(board, sixth).locator('.op-card__flag')).toHaveText('Played this turn');
    await expect.poll(async () => (await logTexts(board)).some((line) => line.startsWith(`${HUMAN} trash `)
        && line.endsWith(' to make room')), { timeout: 30_000 }).toBe(true);
    const seen = (await played(page)).slice(start);
    expect(seen.filter(([what]) => what === 'ko')).toEqual([]);
    expect(seen).toEqual(expect.arrayContaining([['land', 'bottom', 'chars', sixth]]));
    expect(sent).toEqual([`play_card:${sixth}`, 'pay_cost', `discard_character:${victim}`]);
    const done = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(done.projection.state.seats[0].zones.trash.map((card) => card.id)).toContain(victim);
    await shot(page, 'op-sixth-posed');
    expect(errors).toEqual([]);
});
