/*
 * LE SIXIÈME PERSONNAGE AU PANNEAU (one-piece E6/4.31, ADR 0429) — humain (siège 0, la liste Ace) contre CPU (la liste
 * Luffy). Entre le paiement et la défausse, la carte payée est montrée dans le panneau « En jeu », de face, au joueur
 * comme à l'adversaire, et quitte la main à l'écran ; la Demande dit de défausser avant de la poser — ou, chez
 * l'adversaire, qu'il attend cette défausse ; la défausse jouée, le Personnage part au Trash par un simple trajet, puis
 * la carte va du panneau à l'emplacement libéré ; une page rechargée entre les deux rangs la repose au panneau.
 *
 * Ce qui précède se joue PAR LES ROUTES (la méthode des 4.10 et 4.11) : la politique fixe de
 * `session-onepiece-stage.spec.js` — le Lieu offert, sinon le premier Personnage offert hors Événement, payer, finir sa
 * phase, refuser chaque question —, rejouée à l'identique à graine égale. Un observateur posé avant le chargement note
 * une carte posée dans un emplacement, une carte entrée dans le panneau, et tout tampon de K.O. (`.op-ko`).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.31-captures';
const HUMAN = `${TAG}op-sixth human`;
const CPU = `${TAG}op-sixth cpu`;
const STAGE = 'OP16-021';
const EVENTS = ['OP17-017', 'OP17-019'];
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

/**
 * Les graines relevées par cette politique (sonde non suivie, fiche 4.31, mesures) : la 11 pose le sixième Personnage
 * du joueur au tour 6 (fiche 4.11) ; `CPU_SEED` est la première où le CPU joue un sixième Personnage.
 */
const SIXTH_SEED = 11;
const CPU_SEED = 9;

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
                } else if (node.classList.contains('op-card') && target.closest?.('.op-side')) {
                    note('panel', node.dataset.id ?? null);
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
        matchId: `${TAG}op-sixth ${label}`,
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
 * La partie jouée par les routes, avec la politique fixe, jusqu'au premier rang où `until(projection, chosen)` est
 * vrai — `chosen` : ce que la politique jouerait à la demande `main` du joueur, `null` hors d'elle ; rend ce rang.
 */
async function drive(page, id, until) {
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        const asked = projection.awaiting;
        const mine = asked?.seat === 0;
        const chosen = mine && asked.kind === 'main' ? choice(projection) : null;
        if (until(projection, chosen)) {
            return { projection, chosen };
        }
        if (!mine) {
            expect(projection.advance).toBe(true);
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        const acts = projection.legalActions;
        let actionId;
        if (asked.kind === 'main') {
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
    throw new Error('the awaited rank never came');
}

/** La page ouverte, ses erreurs de console et ses envois `/action` relevés — les images refusées exceptées (4.5). */
async function open(page, url, errors, sent, ready) {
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
    await page.goto(url);
    const board = page.locator('[data-op-board]');
    await expect(ready(board)).toBeVisible({ timeout: 60_000 });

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
const panelCard = (board, id) => board.locator(`[data-in-play] [data-in-play-discard] .op-card[data-id="${id}"]`);
const mySlots = (board) => board.locator('[data-half="bottom"] [data-zone="chars"] .op-slot');
const myChar = (board, id) => board.locator(`[data-half="bottom"] [data-zone="chars"] .op-card[data-id="${id}"]`);
const theirChar = (board, id) => board.locator(`[data-half="top"] [data-zone="chars"] .op-card[data-id="${id}"]`);
const handCount = (board, side) => board.locator(`[data-hand="${side}"] > .op-card`);

async function clickHand(board, id) {
    const card = handCard(board, id);
    await card.hover();
    // Au milieu de son bord haut : la dernière carte de l'éventail penche, le coin de sa boîte tombe sur sa voisine.
    const box = await card.boundingBox();
    await card.click({ position: { x: box.width / 2, y: 40 } });
}

/** Le panneau et la Demande du joueur interrogé, la carte sortie de sa main dessinée (livrables 1 et 2). */
async function waitsInPanel(board, sixth, handSize) {
    const discard = ask(board, 'discard_character');
    await expect(discard).toBeVisible({ timeout: 30_000 });
    await expect(panelCard(board, sixth)).toBeVisible();
    await expect(board.locator('[data-in-play] [data-in-play-discard="mine"]')).toHaveCount(1);
    await expect(panelCard(board, sixth)).not.toHaveClass(/is-facedown/);
    await expect(board.locator('[data-in-play] .op-side__text'))
        .toHaveText('Paid. It is played once you trash one of your Characters.');
    await expect(discard.locator('.op-side__q')).toHaveText('Trash a Character');
    await expect(discard.locator('.op-side__why')).toContainText('trash one of your Characters before playing ');
    await expect(handCard(board, sixth)).toHaveCount(0);
    await expect(handCount(board, 'bottom')).toHaveCount(handSize - 1);
    await expect(board.locator('[data-half="bottom"] [data-zone="chars"] .op-card.fx-select')).toHaveCount(5);
}

test('le sixième Personnage du joueur : payé, il attend au panneau ; rechargée, la page l’y repose ; '
    + 'la défausse, puis du panneau à l’emplacement libéré', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'mine', SIXTH_SEED);
    const { projection, chosen } = await drive(page, id, (served, next) => next !== null && next.card.card !== STAGE
        && served.state.seats[0].zones.character.length === 5);
    const five = projection.state.seats[0].zones.character.map((card) => card.id);
    const handSize = projection.state.seats[0].zones.hand.length;
    const board = await open(page, `/sessions/${id}`, errors, sent, endTurn);
    const sixth = chosen.card.id;

    await clickHand(board, sixth);
    await expect(ask(board, 'pay')).toBeVisible();
    await page.keyboard.press('Enter');
    await waitsInPanel(board, sixth, handSize);
    expect(await played(page)).toEqual(expect.arrayContaining([['panel', sixth]]));
    await shot(page, 'op-sixth-panel');
    const between = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(between.projection.state.seats[0].zones.hand.map((card) => card.id)).toContain(sixth);

    // Livrable 4 : la page rechargée entre les deux rangs repose la carte au panneau, la Demande, les cinq offerts.
    await page.reload();
    await waitsInPanel(board, sixth, handSize);

    const victim = five[1];
    const at = await mySlots(board).evaluateAll((slots, wanted) => slots.findIndex((slot) =>
        slot.querySelector(`.op-card[data-id="${wanted}"]`)), victim);
    const start = (await played(page)).length;
    await myChar(board, victim).click();
    await expect(mySlots(board).nth(at).locator(`.op-card[data-id="${sixth}"]`)).toHaveCount(1, { timeout: 30_000 });
    await expect(myChar(board, victim)).toHaveCount(0);
    await expect(myChar(board, sixth).locator('.op-card__flag')).toHaveText('Played this turn');
    await expect(board.locator('[data-in-play] [data-in-play-discard]')).toHaveCount(0);
    await expect(handCount(board, 'bottom')).toHaveCount(handSize - 1);
    await expect.poll(async () => (await logTexts(board)).some((line) => line.startsWith(`${HUMAN} trash `)
        && line.endsWith(' to make room')), { timeout: 30_000 }).toBe(true);
    const seen = (await played(page)).slice(start);
    expect(seen.filter(([what]) => what === 'ko')).toEqual([]);
    expect(seen).toEqual(expect.arrayContaining([['land', 'bottom', 'chars', sixth]]));
    expect(sent).toEqual([`play_card:${sixth}`, 'pay_cost', `discard_character:${victim}`]);
    await shot(page, 'op-sixth-posed');
    expect(errors).toEqual([]);
});

test('le sixième Personnage du CPU : le joueur voit la carte au panneau, de face, et l’attente ; '
    + 'puis la défausse adverse et la pose', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'cpu', CPU_SEED);
    const asked = (served) => served.awaiting?.seat === 1 && served.awaiting.kind === 'discard_character';
    const { projection } = await drive(page, id, asked);
    const paid = projection.awaiting.about[0];
    const rank = projection.sequence;
    const handSize = projection.state.seats[1].zones.hand.length;
    expect(projection.state.seats[1].zones.hand.find((card) => card.id === paid)?.card).toBeTruthy();

    // Le rang servi, relu tel quel (`?sequence=`, lecture seule) : la carte au panneau, l'attente dans la Demande.
    const board = await open(page, `/sessions/${id}?sequence=${rank}`, errors, sent,
        (one) => one.locator('[data-in-play] [data-in-play-discard="theirs"]'));
    await expect(panelCard(board, paid)).toBeVisible();
    await expect(panelCard(board, paid)).not.toHaveClass(/is-facedown/);
    await expect(board.locator('[data-in-play] .op-side__text'))
        .toHaveText('Paid by your opponent. It is played once they trash one of their Characters.');
    const waits = ask(board, 'discard_character');
    await expect(waits).toHaveClass(/is-theirs/);
    await expect(waits.locator('.op-side__q')).toHaveText('Waiting for your opponent');
    await expect(waits.locator('.op-side__why').first()).toContainText('they trash one of their Characters before playing ');
    await expect(handCount(board, 'top')).toHaveCount(handSize - 1);
    await shot(page, 'op-sixth-opponent-panel');

    // Joué : une seconde partie, même graine, menée au rang d'avant ; la page avance, la carte entre au panneau, puis
    // la défausse adverse la pose sur le terrain du CPU.
    const replay = await create(page, 'cpu live', CPU_SEED);
    await drive(page, replay, (served) => served.sequence === rank - 1);
    await page.goto(`/sessions/${replay}`);
    await expect(theirChar(board, paid)).toHaveCount(1, { timeout: 60_000 });
    await expect(board.locator('[data-in-play] [data-in-play-discard]')).toHaveCount(0);
    const seen = await played(page);
    // Chez le joueur, la carte payée du CPU part de dos de sa place servie (sans identité dessinée) et se retourne au
    // panneau : l'observateur la note `panel` sans identité.
    const entered = seen.findIndex(([what]) => what === 'panel');
    const landed = seen.findIndex(([what, half, zone, card]) => what === 'land' && half === 'top' && zone === 'chars'
        && card === paid);
    expect(entered, JSON.stringify(seen)).toBeGreaterThanOrEqual(0);
    expect(landed).toBeGreaterThan(entered);
    expect(seen.filter(([what]) => what === 'ko')).toEqual([]);
    const done = await api(page, 'get', `/api/sessions/${replay}/state`);
    expect(done.projection.sequence).toBeGreaterThan(rank);
    expect(sent).toEqual([]);
    expect(errors).toEqual([]);
});
