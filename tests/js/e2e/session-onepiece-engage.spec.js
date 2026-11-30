/*
 * INCLINER SES DON!! PUIS JOUER, À L'ÉCRAN (one-piece E6/4.29, ADR 0424, ADR 0435) — humain (siège 0) contre CPU, les
 * deux listes de démonstration, graine 7 : le CPU commence ; au tour 2, le joueur a deux DON!! redressées (`s0-d01`,
 * `s0-d02`) et, en main, deux Namur (coût 1) et Moby Dick (coût 1) offerts ; au tour 4, quatre DON!! et deux Ace
 * (`OP18-014`, coût 3) offerts. Un scénario par réponse de l'ADR 0424 — assez, pas assez, trop, redresser sans jouer —,
 * et un rechargement avec des DON!! inclinées.
 *
 * Le geste est celui de la fiche (option A, question 1) : le DOUBLE CLIC sur une DON!! redressée l'incline, le CLIC sur
 * une DON!! inclinée la reprend. La marque vient du serveur (`payment.engaged`), relue par les routes à chaque geste.
 *
 * Le tour 3 est celui du CPU : son attaque peut poser au joueur une question que l'écran ne sait pas encore poser. Le
 * scénario y répond alors PAR LES ROUTES — le refus offert —, puis recharge la page (la méthode de la 4.7).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.29-captures';
const HUMAN = `${TAG}op-engage human`;
const CPU = `${TAG}op-engage cpu`;
const NAMUR = 'OP16-010';
const ACE_THREE = 'OP18-014';
/** Le point où un clic tombe sur une DON!! de la zone de Coût (la 4.7). */
const ON_DON = { position: { x: 30, y: 8 } };

async function create(page, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed: 7,
            matchId: `${TAG}op-engage ${label}`,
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

const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const endTurn = (board) => ask(board, 'main').locator('[data-answer="end_main_phase"]');
const don = (board, id) => board.locator(`[data-half="bottom"] [data-zone="cost"] .op-don__card[data-don="${id}"]`);
const activeDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card:not(.is-rested)');
const restedDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card.is-rested');
const markedDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card.is-chosen');
const handCard = (board, id) => board.locator(`[data-hand="bottom"] > .op-card[data-id="${id}"]`);
const myChar = (board, id) => board.locator(`[data-half="bottom"] [data-zone="chars"] .op-card[data-id="${id}"]`);
const leader = (board) => board.locator('[data-half="bottom"] [data-zone="lead"] .op-card[data-id]');
const rank = async (board) => Number(await board.getAttribute('data-sequence'));

/** Les marques posées, dans l'ordre de la zone. */
const marks = (board) => markedDons(board).evaluateAll((nodes) => nodes.map((node) => node.dataset.don));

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

/** Ce que le serveur sert à l'instant : le paiement, la demande, le rang, la main du joueur. */
async function served(page, id) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);

    return { payment: projection.payment, awaiting: projection.awaiting?.kind ?? null, sequence: projection.sequence,
        hand: projection.state.seats[0].zones.hand, actions: projection.legalActions.map((action) => action.id) };
}

/** Le rang écrit et la page revenue à la demande `main` au dernier rang du serveur. */
async function settled(page, board, id, before) {
    await expect.poll(async () => {
        const now = await served(page, id);
        const posedRank = await rank(board);

        return posedRank > before && posedRank === now.sequence && now.awaiting === 'main';
    }, { timeout: 30_000 }).toBe(true);
    await expect(endTurn(board)).toBeVisible();
}

/** Une carte de la main prise : relevée au survol, puis cliquée là où elle dépasse. */
async function clickHand(board, id) {
    const card = handCard(board, id);
    await card.hover();
    await card.click({ position: { x: 30, y: 20 } });
}

/** Incliner une DON!! d'avance : le double clic, puis la marque servie. */
async function engage(board, id) {
    await don(board, id).dblclick(ON_DON);
    await expect(don(board, id)).toHaveClass(/is-chosen/);
}

const numbered = (hand, number) => hand.filter((card) => card.card === number).map((card) => card.id);

test('assez : une DON!! inclinée au double clic, Namur cliqué — posé sans tampon, la DON!! couchée', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'enough');
    const board = await open(page, id, errors, sent);
    await keep(page);
    await untilMain(board, 2);
    sent.splice(0);
    const [namur] = numbered((await served(page, id)).hand, NAMUR);
    const before = await rank(board);
    const lines = await logTexts(board);

    await engage(board, 's0-d01');
    expect(await rank(board)).toBe(before);
    expect((await served(page, id)).payment).toEqual({ seat: 0, for: null, due: null, engaged: ['s0-d01'] });
    expect(await marks(board)).toEqual(['s0-d01']);
    await expect(ask(board, 'main').locator('[data-ahead]'))
        .toHaveText('1 DON!! engaged: they pay for the next card you play. A click releases one.');
    // Le don ne prend plus que la DON!! libre : un seul `give_don` de valeur 1 offert.
    expect((await served(page, id)).actions.filter((action) => action.startsWith('give_don:')))
        .toEqual(['give_don:s0-c00=1']);
    expect(await logTexts(board)).toEqual(lines);
    await shot(page, 'op-engage-ahead', true);

    await clickHand(board, namur);
    await settled(page, board, id, before);
    await expect(ask(board, 'pay')).toHaveCount(0);
    expect(sent).toEqual(['engage_don:s0-d01', `play_card:${namur}`]);
    await expect(myChar(board, namur)).toHaveCount(1);
    await expect(restedDons(board)).toHaveCount(1);
    await expect(activeDons(board)).toHaveCount(1);
    await expect(markedDons(board)).toHaveCount(0);
    expect((await served(page, id)).payment).toBeNull();
    expect((await logTexts(board)).filter((line) => line.startsWith(`${HUMAN} play `)))
        .toEqual([expect.stringMatching(new RegExp(`^${HUMAN} play \\S.* \\(1\\)$`))]);
    await shot(page, 'op-engage-direct', true);
    expect(errors).toEqual([]);
});

test('trop : deux DON!! inclinées, Namur joué — la DON!! en trop reste inclinée, puis se reprend d’un clic', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 'excess');
    const board = await open(page, id, errors, sent);
    await keep(page);
    await untilMain(board, 2);
    sent.splice(0);
    const [namur] = numbered((await served(page, id)).hand, NAMUR);
    const before = await rank(board);

    await engage(board, 's0-d01');
    await engage(board, 's0-d02');
    expect(await marks(board)).toEqual(['s0-d01', 's0-d02']);
    await expect(ask(board, 'main').locator('[data-ahead]')).toHaveAttribute('data-ahead', '2');
    expect((await served(page, id)).actions.some((action) => action.startsWith('give_don:'))).toBe(false);

    await clickHand(board, namur);
    await settled(page, board, id, before);
    expect(sent).toEqual(['engage_don:s0-d01', 'engage_don:s0-d02', `play_card:${namur}`]);
    await expect(myChar(board, namur)).toHaveCount(1);
    await expect(restedDons(board)).toHaveCount(1);
    await expect(activeDons(board)).toHaveCount(1);
    // La marque restante est celle que le serveur sert, sur la DON!! redressée qui reste.
    const left = (await served(page, id)).payment;
    expect(left).toEqual({ seat: 0, for: null, due: null, engaged: [expect.any(String)] });
    expect(await marks(board)).toEqual(left.engaged);
    await expect(activeDons(board)).toHaveClass(/is-chosen/);
    await expect(ask(board, 'main').locator('[data-ahead]')).toHaveAttribute('data-ahead', '1');
    await shot(page, 'op-engage-excess', true);

    const after = await rank(board);
    await don(board, left.engaged[0]).click(ON_DON);
    await expect(markedDons(board)).toHaveCount(0);
    expect(sent.at(-1)).toBe(`disengage_don:${left.engaged[0]}`);
    expect((await served(page, id)).payment).toBeNull();
    expect(await rank(board)).toBe(after);
    await expect(ask(board, 'main').locator('[data-ahead]')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('redresser sans jouer : inclinée puis reprise d’un clic ; donner l’autre DON!! au clic marche comme avant',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        const id = await create(page, 'release');
        const board = await open(page, id, errors, sent);
        await keep(page);
        await untilMain(board, 2);
        sent.splice(0);
        const before = await rank(board);
        const lines = await logTexts(board);

        await engage(board, 's0-d02');
        await don(board, 's0-d02').click(ON_DON);
        await expect(markedDons(board)).toHaveCount(0);
        expect((await served(page, id)).payment).toBeNull();
        expect(sent).toEqual(['engage_don:s0-d02', 'disengage_don:s0-d02']);
        expect(await rank(board)).toBe(before);
        expect(await logTexts(board)).toEqual(lines);

        // Inclinée à nouveau, puis l'autre DON!! donnée au Leader au clic (E6/4.6) : la marque tient, la sélection aussi.
        await engage(board, 's0-d02');
        await don(board, 's0-d01').click(ON_DON);
        await expect(don(board, 's0-d01')).toHaveClass(/is-chosen/);
        await expect(don(board, 's0-d02')).toHaveClass(/is-chosen/);
        await expect(leader(board)).toHaveClass(/fx-drop/);
        await leader(board).click();
        await expect.poll(async () => rank(board), { timeout: 30_000 }).toBeGreaterThan(before);
        await expect(endTurn(board)).toBeVisible();
        expect(sent).toEqual(['engage_don:s0-d02', 'disengage_don:s0-d02', 'engage_don:s0-d02', 'give_don:s0-c00=1']);
        await expect(leader(board).locator('.op-card__don')).toContainText('1');
        await expect(activeDons(board)).toHaveCount(1);
        expect((await served(page, id)).payment).toEqual({ seat: 0, for: null, due: null, engaged: [expect.any(String)] });
        await expect(markedDons(board)).toHaveCount(1);
        expect(errors).toEqual([]);
    });

test('recharger avec deux DON!! inclinées : la page les retrouve marquées, et la Demande les compte', async ({ page }) => {
    const errors = [];
    const id = await create(page, 'reload');
    const board = await open(page, id, errors);
    await keep(page);
    await untilMain(board, 2);
    await engage(board, 's0-d01');
    await engage(board, 's0-d02');

    await page.reload();
    await expect(endTurn(board)).toBeVisible({ timeout: 30_000 });
    expect(await marks(board)).toEqual(['s0-d01', 's0-d02']);
    await expect(ask(board, 'main').locator('[data-ahead]'))
        .toHaveText('2 DON!! engaged: they pay for the next card you play. A click releases one.');
    await don(board, 's0-d01').click(ON_DON);
    await expect(don(board, 's0-d01')).not.toHaveClass(/is-chosen/);
    expect(await marks(board)).toEqual(['s0-d02']);
    expect((await served(page, id)).payment.engaged).toEqual(['s0-d02']);
    expect(errors).toEqual([]);
});

/** L'observateur : les DON!! du joueur que l'écran couche, par l'identité qu'elles portaient (`window.__rested`). */
function observeRest() {
    window.__rested = [];
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const was = (m.oldValue ?? '').split(' ').includes('is-rested');
            if (m.target.classList?.contains('op-don__card') && !was && m.target.classList.contains('is-rested')
                && m.target.closest('[data-half="bottom"]')) {
                window.__rested.push(m.target.dataset.don ?? null);
            }
        }
    }).observe(document, { subtree: true, attributes: true, attributeFilter: ['class'], attributeOldValue: true });
}

/** Le refus offert à une question que l'écran ne sait pas encore poser. */
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement'];

/** Le tour du CPU joué par la page jusqu'à la demande `main` du joueur au tour `turn` (la méthode de la 4.6). */
async function untilOwn(page, board, id, turn) {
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
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence, actionId: action.id });
        await page.reload();
    }
    throw new Error(`no main request on turn ${turn}`);
}

test('pas assez : une DON!! inclinée, un Ace de coût 3 — le tampon s’ouvre, elle comptée ; Cancel la garde, Confirm paie',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        const id = await create(page, 'short');
        const board = await open(page, id, errors, sent);
        await keep(page);
        await untilMain(board, 2);
        await endTurn(board).click();
        await untilOwn(page, board, id, 4);
        await expect(activeDons(board)).toHaveCount(4);
        sent.splice(0);
        const [ace] = numbered((await served(page, id)).hand, ACE_THREE);
        expect(ace).toBeTruthy();
        const before = await rank(board);
        const free = await activeDons(board).evaluateAll((nodes) => nodes.map((node) => node.dataset.don));

        await engage(board, free[2]);
        await clickHand(board, ace);
        await expect(ask(board, 'pay')).toBeVisible();
        await expect(ask(board, 'pay').locator('.op-side__q')).toHaveText('Pay 3 DON!!');
        expect(await marks(board)).toEqual([free[2]]);
        const paying = await served(page, id);
        // La forme servie depuis la E5/4.24 : `due` porte aussi `return` et `cards`, et `returning`, `chosen` (E6/4.18).
        expect(paying.payment).toEqual({ seat: 0, for: { kind: 'play_card', card: ace },
            due: { rest: 3, return: 0, cards: 0 }, engaged: [free[2]], returning: [], chosen: [] });
        expect(paying.sequence).toBe(before);
        await expect(handCard(board, ace)).toHaveClass(/is-peek/);
        await shot(page, 'op-engage-short', true);

        // Cancel : la carte revient en main, la DON!! inclinée d'avance reste inclinée (E5/4.29, `decline_play`).
        await page.keyboard.press('Escape');
        await expect(endTurn(board)).toBeVisible();
        expect(await marks(board)).toEqual([free[2]]);
        expect((await served(page, id)).payment).toEqual({ seat: 0, for: null, due: null, engaged: [free[2]] });
        await expect(ask(board, 'main').locator('[data-ahead]')).toHaveAttribute('data-ahead', '1');

        // Rejouée : le tampon rouvert avec elle, Entrée paie — le serveur complète.
        await clickHand(board, ace);
        await expect(ask(board, 'pay')).toBeVisible();
        await page.keyboard.press('Enter');
        await settled(page, board, id, before);
        expect(sent).toEqual([`engage_don:${free[2]}`, `play_card:${ace}`, `decline_play:${ace}`, `play_card:${ace}`,
            'pay_cost']);
        await expect(myChar(board, ace)).toHaveCount(1);
        await expect(restedDons(board)).toHaveCount(3);
        await expect(activeDons(board)).toHaveCount(1);
        await expect(markedDons(board)).toHaveCount(0);
        expect((await served(page, id)).payment).toBeNull();
        expect(errors).toEqual([]);
    });

test('trop, la marque sans saut : la quatrième puis la troisième DON!! inclinées, Namur joué — la marque reste en place',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        const id = await create(page, 'identity');
        await page.addInitScript(observeRest);
        const board = await open(page, id, errors, sent);
        await keep(page);
        await untilMain(board, 2);
        await endTurn(board).click();
        await untilOwn(page, board, id, 4);
        await expect(activeDons(board)).toHaveCount(4);
        sent.splice(0);
        // La dernière Namur de la main : la première, au bord de l'éventail de sept cartes, passe sous la zone de Coût.
        const namur = numbered((await served(page, id)).hand, NAMUR).at(-1);
        const before = await rank(board);
        const free = await activeDons(board).evaluateAll((nodes) => nodes.map((node) => node.dataset.don));

        // Inclinées dans l'ordre d04, d03 : le tampon compte la première inclinée, la règle épuise la première active
        // par identité (ADR 0435, réponse 3) — l'identité restée inclinée peut changer.
        await engage(board, free[3]);
        await engage(board, free[2]);
        await page.evaluate(() => { window.__rested = []; });
        await clickHand(board, namur);
        await settled(page, board, id, before);
        // La DON!! que l'écran couche est la première inclinée, `free[3]` ; la troisième reste marquée.
        expect(await page.evaluate(() => [...new Set(window.__rested)])).toEqual([free[3]]);
        expect(sent).toEqual([`engage_don:${free[3]}`, `engage_don:${free[2]}`, `play_card:${namur}`]);
        await expect(restedDons(board)).toHaveCount(1);
        const left = (await served(page, id)).payment;
        expect(left).toEqual({ seat: 0, for: null, due: null, engaged: [expect.any(String)] });
        expect(await marks(board)).toEqual(left.engaged);
        // La marque est restée à la place où le paiement l'a laissée : la troisième des trois DON!! redressées.
        const shown = await activeDons(board).evaluateAll((nodes) => nodes.map((node) =>
            node.classList.contains('is-chosen')));
        expect(shown).toEqual([false, false, true]);
        const rested = await restedDons(board).evaluateAll((nodes) => nodes.map((node) => node.dataset.don));
        const order = await activeDons(board).evaluateAll((nodes) => nodes.map((node) => node.dataset.don));
        test.info().annotations.push({ type: 'identity', description: `engaged ${free[3]} then ${free[2]}; `
            + `rested ${rested.join(', ')}; shown ${order.join(', ')}; left ${left.engaged[0]}` });
        console.log(`IDENTITY ${test.info().annotations.at(-1).description}`);
        expect(errors).toEqual([]);
    });
