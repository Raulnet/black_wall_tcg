/*
 * JOUER UN PERSONNAGE À L'ÉCRAN, ET LE TAMPON DE PAIEMENT (one-piece E6/4.7) — humain (siège 0) contre CPU, les deux
 * listes de démonstration, graine 7 : le CPU commence ; au tour 2, le joueur a deux DON!! redressées et, en main, deux
 * Namur (coût 1) que le serveur offre de jouer, un Lieu offert (Moby Dick, jouable depuis la 4.11), Marco et deux Ace
 * trop chers.
 *
 * Ce que l'écran joue se LIT pendant qu'il le joue (la méthode des 4.4 à 4.6) : un observateur posé avant le chargement
 * note chaque carte qui se pose dans un emplacement, de dos ou de face, chaque carte qui se retourne, chaque marque
 * « Played this turn » qui se pose.
 *
 * Le tour 3 est celui du CPU : son attaque peut poser au joueur une question que l'écran ne sait pas encore poser. Le
 * scénario y répond alors PAR LES ROUTES — le refus offert —, puis recharge la page (fiche 4.6, écarts au cadrage).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.7-captures';
const HUMAN = `${TAG}op-play human`;
const CPU = `${TAG}op-play cpu`;
const NAMUR = 'OP16-010';

/** L'observateur : ce que l'écran a joué, dans l'ordre (`window.__played`). */
function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    const half = (node) => node.closest?.('[data-half]')?.dataset.half ?? null;
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            if (m.type === 'attributes') {
                const was = (m.oldValue ?? '').split(' ').includes('is-facedown');
                if (target.classList.contains('op-card') && target.closest('.op-slot') && was
                    && !target.classList.contains('is-facedown')) {
                    note('faceup', half(target), target.dataset.card ?? null);
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.classList.contains('op-card') && target.classList?.contains('op-slot')
                    && !target.closest('[data-zone="lead"]')) {
                    note('land', half(target), node.classList.contains('is-facedown') ? 'facedown' : 'faceup');
                } else if (node.classList.contains('op-card__flag')) {
                    note('flag', half(target), node.textContent);
                }
            });
        }
    }).observe(document, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'],
        attributeOldValue: true });
}

async function create(page, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed: 7,
            matchId: `${TAG}op-play ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

/** La page ouverte, ses erreurs de console et ses envois `/action` relevés — les images refusées exceptées (4.5). */
async function open(page, id, errors, sent = []) {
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

async function shot(page, name, capture = false) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    if (capture) {
        await page.screenshot({ path: `${CAPTURES}/${name}.png` });
    }
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

const played = (page) => page.evaluate(() => window.__played);
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const endTurn = (board) => ask(board, 'main').locator('[data-answer="end_main_phase"]');
const myDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card');
const activeDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card:not(.is-rested)');
const restedDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card.is-rested');
const handCard = (board, id) => board.locator(`[data-hand="bottom"] > .op-card[data-id="${id}"]`);
const myHand = (board) => board.locator('[data-hand="bottom"] > .op-card');
const mySlots = (board) => board.locator('[data-half="bottom"] [data-zone="chars"] .op-slot');
const myChar = (board, id) => board.locator(`[data-half="bottom"] [data-zone="chars"] .op-card[data-id="${id}"]`);
const rank = async (board) => Number(await board.getAttribute('data-sequence'));

async function keep(page) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
}

async function untilMain(board, turn) {
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText(`Turn ${turn}`);
}

/** Les deux Namur que le serveur offre au tour 2, et ce qu'il offre de jouer. */
async function offers(page, id) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
    const hand = projection.state.seats[0].zones.hand;

    return {
        namurs: hand.filter((card) => card.card === NAMUR).map((card) => card.id),
        stages: hand.filter((card) => card.card === 'OP16-021').map((card) => card.id),
        played: projection.legalActions.filter((action) => action.kind === 'play_card')
            .map((action) => action.designates[0]).sort(),
        hand: hand.map((card) => card.id),
    };
}

/** Le tampon ouvert, et tel que le serveur le sert. */
async function payment(page, id) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);

    return { payment: projection.payment, awaiting: projection.awaiting?.kind ?? null, sequence: projection.sequence };
}

/** Le paiement fait et la page revenue à la demande `main` au dernier rang du serveur. */
async function settled(page, board, id, before) {
    await expect.poll(async () => {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        const posedRank = await rank(board);

        return posedRank > before && posedRank === projection.sequence && projection.awaiting?.kind === 'main';
    }, { timeout: 30_000 }).toBe(true);
    await expect(endTurn(board)).toBeVisible();
}

/** Une carte de la main prise : relevée au survol, puis cliquée là où elle dépasse. */
async function clickHand(board, id) {
    const card = handCard(board, id);
    await card.hover();
    await card.click({ position: { x: 30, y: 20 } });
}

test('cliquer un Personnage, engager une DON!!, la reprendre, la ré-engager, confirmer : la carte posée, la marque',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        const id = await create(page, 'click');
        const board = await open(page, id, errors, sent);
        await keep(page);
        await untilMain(board, 2);
        sent.splice(0);
        const { namurs, stages, played: offered, hand } = await offers(page, id);
        expect(namurs).toHaveLength(2);
        expect(stages).toHaveLength(1);

        // Les cartes éteintes : toutes sauf les Personnages et le Lieu offerts (E6/4.11 ; la 4.7 éteignait le Lieu).
        const lit = await myHand(board).evaluateAll((nodes) => nodes.filter((node) =>
            !node.classList.contains('is-unplayable')).map((node) => node.dataset.id).sort());
        expect(lit).toEqual([...namurs, ...stages].sort());
        expect(offered).toEqual([...namurs, ...stages].sort());
        await expect(board.locator('[data-hand="bottom"] > .op-card.is-unplayable'))
            .toHaveCount(hand.length - namurs.length - stages.length);
        await shot(page, 'op-play-unplayable', true);

        // Le clic : le tampon s'ouvre, la carte reste levée, aucun rang de plus.
        const before = await rank(board);
        await clickHand(board, namurs[0]);
        await expect(ask(board, 'pay')).toBeVisible();
        await expect(ask(board, 'pay').locator('.op-side__q')).toHaveText('Pay 1 DON!!');
        await expect(ask(board, 'pay').locator('.op-side__why'))
            .toHaveText('To play Namule. Engaged DON!! are marked; a click releases them.');
        await expect(ask(board, 'pay').locator('[data-answer="pay_cost"]')).toContainText('Confirm');
        await expect(ask(board, 'pay').locator(`[data-answer="decline_play:${namurs[0]}"]`)).toContainText('Cancel');
        await expect(handCard(board, namurs[0])).toHaveClass(/is-peek/);
        expect(await rank(board)).toBe(before);
        await expect(activeDons(board).and(board.locator('.fx-select'))).toHaveCount(2);

        // Engager, reprendre, ré-engager : chaque fois la marque que le serveur sert.
        const first = await myDons(board).nth(0).getAttribute('data-don');
        await myDons(board).nth(0).click({ position: { x: 30, y: 8 } });
        await expect(board.locator(`.op-don__card.is-chosen[data-don="${first}"]`)).toHaveCount(1);
        expect((await payment(page, id)).payment.engaged).toEqual([first]);
        await shot(page, 'op-play-buffer', true);
        await board.locator(`.op-don__card[data-don="${first}"]`).click({ position: { x: 30, y: 8 } });
        await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(0);
        expect((await payment(page, id)).payment.engaged).toEqual([]);
        await board.locator(`.op-don__card[data-don="${first}"]`).click({ position: { x: 30, y: 8 } });
        await expect(board.locator(`.op-don__card.is-chosen[data-don="${first}"]`)).toHaveCount(1);

        // Confirmer : le paiement en lot, la carte posée, la marque, la ligne.
        const start = (await played(page)).length;
        await ask(board, 'pay').locator('[data-answer="pay_cost"]').click();
        await settled(page, board, id, before);
        expect(sent).toEqual([`play_card:${namurs[0]}`, `engage_don:${first}`, `disengage_don:${first}`,
            `engage_don:${first}`, 'pay_cost']);
        await expect(myChar(board, namurs[0])).toHaveCount(1);
        await expect(myChar(board, namurs[0]).locator('.op-card__flag')).toHaveText('Played this turn');
        await expect(restedDons(board)).toHaveCount(1);
        await expect(activeDons(board)).toHaveCount(1);
        expect((await played(page)).slice(start)).toEqual(expect.arrayContaining([['land', 'bottom', 'faceup'],
            ['flag', 'bottom', 'Played this turn']]));
        expect((await logTexts(board)).filter((line) => line.startsWith(`${HUMAN} play `)))
            .toEqual([expect.stringMatching(new RegExp(`^${HUMAN} play \\S.* \\(1\\)$`))]);
        await shot(page, 'op-play-posed', true);

        // La marque tient : la page rechargée la montre.
        await page.reload();
        await expect(endTurn(board)).toBeVisible();
        await expect(myChar(board, namurs[0]).locator('.op-card__flag')).toHaveText('Played this turn');
        expect(errors).toEqual([]);
    });

test('ouvrir un paiement, recharger : le tampon est là ; annuler — la carte en main, les DON!! redressées, rien au journal',
    async ({ page }) => {
        const errors = [];
        const id = await create(page, 'reload');
        const board = await open(page, id, errors);
        await keep(page);
        await untilMain(board, 2);
        const { namurs } = await offers(page, id);
        const before = await rank(board);

        await clickHand(board, namurs[1]);
        await expect(ask(board, 'pay')).toBeVisible();
        const first = await myDons(board).nth(1).getAttribute('data-don');
        await myDons(board).nth(1).click({ position: { x: 30, y: 8 } });
        await expect(board.locator(`.op-don__card.is-chosen[data-don="${first}"]`)).toHaveCount(1);

        await page.reload();
        await expect(ask(board, 'pay')).toBeVisible({ timeout: 30_000 });
        await expect(ask(board, 'pay').locator('.op-side__q')).toHaveText('Pay 1 DON!!');
        await expect(board.locator(`.op-don__card.is-chosen[data-don="${first}"]`)).toHaveCount(1);
        await expect(handCard(board, namurs[1])).toHaveClass(/is-peek/);
        const lines = await logTexts(board);

        await page.keyboard.press('Escape');
        await expect(endTurn(board)).toBeVisible();
        expect((await payment(page, id)).payment).toBeNull();
        expect(await rank(board)).toBe(before);
        await expect(handCard(board, namurs[1])).toHaveCount(1);
        await expect(handCard(board, namurs[1])).not.toHaveClass(/is-unplayable|is-peek/);
        await expect(activeDons(board)).toHaveCount(2);
        await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(0);
        expect(await logTexts(board)).toEqual(lines);
        expect(errors).toEqual([]);
    });

test('glisser un Personnage sur un emplacement libre : le tampon s’ouvre, Entrée confirme, la carte posée là', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'drag');
    const board = await open(page, id, errors, sent);
    await keep(page);
    await untilMain(board, 2);
    sent.splice(0);
    const { namurs } = await offers(page, id);
    const before = await rank(board);

    // Glissée sur le troisième emplacement : les destinations ouvertes, le cartouche « Play here ».
    const card = handCard(board, namurs[0]);
    await card.hover();
    const a = await card.boundingBox();
    const slot = mySlots(board).nth(2);
    const b = await slot.boundingBox();
    await page.mouse.move(a.x + 30, a.y + 20);
    await page.mouse.down();
    await page.mouse.move(a.x + 33, a.y + 17);
    await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 12 });
    await expect(slot).toHaveClass(/fx-drop/);
    await expect(slot).toHaveAttribute('data-drop-label', 'Play here');
    await expect(board.locator('.op-side__sec.fx-drop')).toHaveCount(1);
    await page.mouse.up();

    await expect(ask(board, 'pay')).toBeVisible();
    await expect(handCard(board, namurs[0])).toHaveClass(/is-peek/);
    await page.keyboard.press('Enter');
    await settled(page, board, id, before);
    expect(sent).toEqual([`play_card:${namurs[0]}`, 'pay_cost']);
    await expect(mySlots(board).nth(2).locator(`.op-card[data-id="${namurs[0]}"]`)).toHaveCount(1);
    await expect(mySlots(board).nth(0)).toHaveClass(/is-empty/);
    await expect(restedDons(board)).toHaveCount(1);
    expect(errors).toEqual([]);
});

/** Le refus offert à une question que l'écran ne sait pas encore poser. */
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement'];

test('le CPU joue un Personnage : il part de sa main de dos et se pose de face, sa marque, sa ligne', async ({ page }) => {
    const errors = [];
    const id = await create(page, 'cpu');
    const board = await open(page, id, errors);
    await keep(page);
    await untilMain(board, 2);
    // Le joueur finit ses tours 2 et 4 ; le CPU joue un Personnage au tour 5 (rang 16, E5/4.12), avant d'attaquer.
    const answered = [];
    await endTurn(board).click();
    await untilOwn(page, board, id, 4, answered);
    const start = (await played(page)).length;
    await endTurn(board).click();
    await expect.poll(async () => (await played(page)).slice(start)
        .some(([what, half]) => what === 'flag' && half === 'top'), { timeout: 120_000 }).toBe(true);
    const seen = (await played(page)).slice(start).filter(([, half]) => half === 'top');
    const landed = seen.findIndex(([what]) => what === 'land');
    expect(seen[landed]).toEqual(['land', 'top', 'facedown']);
    expect(seen.slice(landed)).toEqual(expect.arrayContaining([['faceup', 'top', expect.any(String)],
        ['flag', 'top', 'Played this turn']]));
    await expect.poll(async () => (await logTexts(board)).some((line) => line.startsWith(`${CPU} play `)),
        { timeout: 60_000 }).toBe(true);
    test.info().annotations.push({ type: 'answered', description: answered.join(', ') || 'none' });
    expect(errors).toEqual([]);
});

/** Le tour du CPU joué par la page jusqu'à la demande `main` du joueur au tour `turn` (la méthode de la 4.6). */
async function untilOwn(page, board, id, turn, answered) {
    const stopped = board.locator('[data-ask] .op-side__ask:not(.is-theirs):not([data-ask-kind="main"])'
        + ':not([data-ask-kind="mulligan"]):not([data-ask-kind="first_or_second"])');
    const mine = board.locator(`[data-mid] .op-turn[data-turn="${turn}"]`);
    for (let guard = 0; guard < 40; guard += 1) {
        await expect.poll(async () => ((await mine.count()) > 0 && (await endTurn(board).isVisible()))
            || stopped.isVisible(), { timeout: 120_000 }).toBe(true);
        if (!(await stopped.isVisible())) {
            return;
        }
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        const action = DECLINES.map((kind) => projection.legalActions.find((one) => one.kind === kind))
            .find(Boolean) ?? projection.legalActions[0];
        answered.push(`${projection.awaiting.kind}→${action.kind}`);
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence, actionId: action.id });
        await page.reload();
    }
    throw new Error(`no main request on turn ${turn}`);
}
