/*
 * ACTIVER UN EFFET ET PAYER SON COÛT, À L'ÉCRAN (one-piece E6/4.18) — humain (siège 0) contre CPU, sur des parties
 * réelles.
 *
 * Ce qui précède la demande se joue PAR LES ROUTES, avec la politique de la 4.16 (jouer la première carte offerte,
 * attaquer le Leader adverse avec chaque attaquant offert une fois par tour, payer, désigner la première cible offerte,
 * refuser toute autre question — et n'activer aucun effet), rejouée à l'identique à graine égale. Les cartes viennent
 * d'une sonde non suivie (fiche 4.18, mesures) :
 *
 *   - la liste Teach, graine 1 : le Leader `OP09-081`, `[Activate: Main]` dont le coût fait défausser une carte de la
 *     main — la demande `target` du paiement (`due.cards`) ;
 *   - la liste Teach, graine 1 : `OP09-095`, ① et « ce Personnage » — le tampon `due.rest` ;
 *   - la liste Koala, graine 2 : `OP17-086`, « You may trash 1 {Elbaph} type card from your hand: Draw 2 cards » — le
 *     « Yes » d'un coût facultatif, refusé par les routes jusqu'à la E5/4.24, le cas qui a motivé la fiche ;
 *   - la liste Kaido, graine 1 : `OP17-058`, « [When Attacking] [Once Per Turn] DON!! −1: … » — le tampon
 *     `due.return`.
 *
 * ACTIVER PAR LE MENU DE LA CARTE (E6/4.18.1, ADR 0487 point 1) : une entrée par activation offerte au menu
 * contextuel de la carte ; le bouton « Activate X » de la Demande reste (fiche 4.18.1, écart 1). Le Leader `OP09-081`,
 * qui n'attaque pas au tour 1, ouvre ce menu au clic simple, puis au toucher (un tap) ; `OP09-095` par le clic droit,
 * puis au clavier seul (`Maj` + `F10` sur la carte qui a le focus, `Entrée`). Leurs captures vont sous
 * `4.18.1-captures`.
 *
 * LE COÛT FACULTATIF À L'ÉCRAN (E6/4.18.2, E5/4.24.1) : la question d'un « You may … : » nomme son coût servi
 * (`awaiting.cost`) — « Pay DON!! −1? », « Pay the cost? » et « Cost: … » —, et la désignation des cartes d'un coût
 * offre « Don't pay » (`decline_cost`, Échap : le coût abandonné, et pour un « You may … : » le « Non » d'un geste)
 * et « Back » (`choose_nothing` : la question reposée), dans l'ordre servi. Leurs captures vont sous `4.18.2-captures`.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const KOALA = 'koala_hand_cream_11_10_2026';
const TEACH = 'black_teach_sabotee_yp_11_08_2026';
const KAIDO = 'purple_kaido_shimomon_11_12_2026';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.18-captures';
const CAPTURES_COST = '../../docs/tasks/one-piece/E6-plateau/4.18.2-captures';
const CAPTURES_MENU = '../../docs/tasks/one-piece/E6-plateau/4.18.1-captures';
const HUMAN = `${TAG}op-activate human`;
const CPU = `${TAG}op-activate cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first', 'discard_character', 'choose_option'];

test.setTimeout(600_000);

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
        matchId: `${TAG}op-activate ${label}`,
    });

    return created.sessionId;
}

/** La politique de la 4.16 : aucune activation n'est prise. */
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
        return (acts.find((one) => one.id === 'pay_cost') ?? acts.find((one) => one.kind === 'pay_cost')
            ?? acts.find((one) => one.kind.startsWith('decline'))).id;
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

const zonesOf = (projection) => projection.state.seats.flatMap((seat) => Object.values(seat.zones)
    .filter(Array.isArray).flat());
const numberOf = (projection, id) => zonesOf(projection).find((one) => one?.id === id)?.card ?? null;

/** La demande `main` du joueur où l'activation de la carte `number` est offerte. */
const activable = (number) => (projection) => projection.awaiting?.seat === 0 && projection.awaiting.kind === 'main'
    && projection.legalActions.some((one) => one.kind === 'activate_effect'
        && numberOf(projection, one.designates[0]) === number);

/** La demande `kind` de la carte `number` posée au joueur. */
const askedBy = (kind, number) => (projection) => projection.awaiting?.seat === 0
    && projection.awaiting.kind === kind && numberOf(projection, projection.awaiting.source?.card) === number;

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
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name, captures = CAPTURES) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${captures}/${name}.png` });
}

const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
const offered = (board) => board.locator('.op-card.fx-select').evaluateAll((nodes) => nodes.map((n) => n.dataset.id)
    .sort());
const rankOf = async (board) => Number(await board.getAttribute('data-sequence'));
const nameOf = async (board, number) => JSON.parse(await board.getAttribute('data-cards'))[number].name;
const activation = (served, number) => served.legalActions.find((one) => one.kind === 'activate_effect'
    && numberOf(served, one.designates[0]) === number);
const choices = (served) => served.legalActions.filter((one) => one.kind === 'choose_target')
    .map((one) => one.designates[0]).sort();
/** Les refus servis d'une désignation (E5/4.24.1). */
const refusals = (served) => served.legalActions.filter((one) => ['choose_nothing', 'decline_cost'].includes(one.kind))
    .map((one) => one.id);
/** Le menu contextuel ouvert, et l'entrée de cette activation dedans (E6/4.18.1). */
const menu = (board) => board.locator('[data-card-menu]');
const entry = (board, id) => menu(board).locator(`[data-menu-answer="${id}"]`);
/** Le bouton « Activate X » de la Demande `main`, gardé à côté du menu (fiche 4.18.1, écart 1). */
const button = (board, id) => board.locator(`[data-ask] [data-ask-kind="main"] [data-activate][data-answer="${id}"]`);

/** Un tap au toucher (`touchstart` puis `touchend`, l'événement tactile de Chromium, pas une souris). */
async function tap(page, locator) {
    const box = await locator.boundingBox();
    const cdp = await page.context().newCDPSession(page);
    const at = { x: box.x + box.width / 2, y: box.y + box.height / 2 };
    await cdp.send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [at] });
    await cdp.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
    await cdp.detach();
}

/** Un rang lu tel qu'il est servi. */
const rankAt = async (page, id, sequence) => (await api(page, 'get', `/api/sessions/${id}/state?sequence=${sequence}`))
    .projection;

test('le Leader `OP09-081` : son clic ouvre le menu, « Activate », le coût d’une carte de la main, « Don’t pay », « Back », puis payé', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [TEACH, ACE], 1, 'teach-leader');
    const before = await drive(page, id, activable('OP09-081'));
    const offer = activation(before, 'OP09-081');
    const leader = offer.designates[0];
    const board = await open(page, id, errors, sent);
    const main = ask(board, 'main');
    const card = board.locator(`[data-half="bottom"] .op-card[data-id="${leader}"]`);
    await expect(button(board, offer.id)).toContainText(`Activate ${await nameOf(board, 'OP09-081')}`,
        { timeout: 90_000 });
    await expect(board).toHaveAttribute('data-sequence', String(before.sequence));
    // Aucune attaque n'est offerte au premier tour : le Leader activable est marqué, et lui seul de son terrain.
    expect(before.legalActions.some((one) => one.kind === 'declare_attack')).toBe(false);
    await expect(card).toHaveClass(/fx-select/);
    await shot(page, 'op-activate-offered');
    // Le clic simple d'une carte activable qui n'attaque pas ouvre son menu, sous elle : « Activate », puis « Details ».
    await card.click();
    await expect(entry(board, offer.id)).toHaveText('Activate');
    expect(await menu(board).locator('[data-menu-entry]').evaluateAll((all) => all
        .map((one) => one.dataset.menuAnswer ?? one.dataset.menuEntry))).toEqual([
        ...before.legalActions.filter((one) => one.kind === 'activate_effect' && one.designates[0] === leader)
            .map((one) => one.id), 'details']);
    await shot(page, 'op-activate-menu-click', CAPTURES_MENU);
    // `Échap` le ferme sans rien envoyer ; un tap au toucher l'ouvre de même (le `click` du tap).
    await page.keyboard.press('Escape');
    await expect(menu(board)).toHaveCount(0);
    await tap(page, card);
    await expect(entry(board, offer.id)).toBeVisible({ timeout: 10_000 });
    await shot(page, 'op-activate-menu-touch', CAPTURES_MENU);
    expect(sent).toEqual([]);
    await entry(board, offer.id).click();
    // Le coût : une carte de la main à défausser, la demande `target` du paiement, dite comme un paiement.
    const target = ask(board, 'target');
    await expect(target.locator('.op-side__q')).toHaveText('Pay the cost: choose 1 card(s)', { timeout: 60_000 });
    const paying = await state(page, id);
    expect(paying.sequence).toBe(before.sequence);
    expect(paying.payment.for.kind).toBe('activate_effect');
    expect(paying.payment.due.cards).toBe(1);
    await expect(target.locator('[data-request-by]')).toHaveText(`To pay for ${await nameOf(board, 'OP09-081')}.`);
    // Les deux refus servis, chacun nommé par ce qu'il fait : « Don't pay » (Échap) et « Back ».
    expect(refusals(paying).sort()).toEqual(['choose_nothing', 'decline_cost']);
    await expect(target.locator('[data-answer="decline_cost"]')).toContainText('Don\'t pay');
    await expect(target.locator('[data-answer="choose_nothing"]')).toHaveText('Back');
    expect(await offered(board)).toEqual(choices(paying));
    await shot(page, 'op-activate-cost-card');
    await shot(page, 'op-cost-card-refusals', CAPTURES_COST);
    // « Don't pay » (Échap) : le coût abandonné, la Demande `main` reposée, aucun rang.
    await page.keyboard.press('Escape');
    await expect(main.locator('[data-answer="end_main_phase"]')).toBeVisible({ timeout: 60_000 });
    await expect(card).toHaveClass(/fx-select/);
    expect((await state(page, id)).payment).toBeNull();
    expect(await rankOf(board)).toBe(before.sequence);
    // « Back » : pour une activation, le même retour à la Demande `main`, aucun rang.
    await card.click();
    await entry(board, offer.id).click();
    await expect(target.locator('[data-answer="choose_nothing"]')).toHaveText('Back', { timeout: 60_000 });
    await target.locator('[data-answer="choose_nothing"]').click();
    await expect(main.locator('[data-answer="end_main_phase"]')).toBeVisible({ timeout: 60_000 });
    await expect(card).toHaveClass(/fx-select/);
    expect((await state(page, id)).payment).toBeNull();
    expect(await rankOf(board)).toBe(before.sequence);
    // Activée de nouveau, la carte choisie paie : un rang, la carte de la main au Trash.
    await card.click();
    await entry(board, offer.id).click();
    await expect(target.locator('.op-side__q')).toHaveText('Pay the cost: choose 1 card(s)', { timeout: 60_000 });
    const [paid] = choices(await state(page, id));
    await board.locator(`[data-hand="bottom"] .op-card[data-id="${paid}"]`).click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(before.sequence);
    expect(sent).toEqual([offer.id, 'decline_cost', offer.id, 'choose_nothing', offer.id, `choose_target:${paid}`]);
    const after = await state(page, id);
    expect(after.state.seats[0].zones.trash.map((one) => one.id)).toContain(paid);
    expect(after.payment).toBeNull();
    expect(errors).toEqual([]);
});

test('`OP09-095` (①) : « Activate » au clic droit, « Don’t pay », puis au clavier, une DON!! engagée, la page rechargée, payée', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [TEACH, ACE], 1, 'teach-095');
    const before = await drive(page, id, activable('OP09-095'));
    const offer = activation(before, 'OP09-095');
    const character = offer.designates[0];
    const board = await open(page, id, errors, sent);
    const main = ask(board, 'main');
    const card = board.locator(`[data-half="bottom"] .op-card[data-id="${character}"]`);
    await expect(button(board, offer.id)).toBeVisible({ timeout: 90_000 });
    // Le clic droit sur la carte : son menu, « Activate » (ou « Activate · effect n » si elle en offre plusieurs).
    await card.click({ button: 'right' });
    await expect(entry(board, offer.id)).toContainText('Activate');
    await shot(page, 'op-activate-menu-right', CAPTURES_MENU);
    await entry(board, offer.id).click();
    const pay = ask(board, 'pay');
    await expect(pay.locator('.op-side__q')).toHaveText('Pay 1 DON!!', { timeout: 60_000 });
    await expect(pay).toContainText(`To activate ${await nameOf(board, 'OP09-095')}.`);
    await expect(pay.locator('[data-answer="pay_cost"]')).toContainText('Confirm');
    await expect(pay.locator('[data-answer="decline_cost"]')).toContainText('Don\'t pay');
    const served = await state(page, id);
    const engage = served.legalActions.filter((one) => one.kind === 'engage_don').map((one) => one.designates[0]);
    await expect(board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card.fx-select'))
        .toHaveCount(engage.length);
    await shot(page, 'op-activate-pay');
    // « Don't pay » : le tampon vidé, la Demande `main` reposée, aucun rang.
    await page.keyboard.press('Escape');
    await expect(main.locator('[data-answer="end_main_phase"]')).toBeVisible({ timeout: 60_000 });
    expect((await state(page, id)).payment).toBeNull();
    // Au clavier seul : la carte a le focus (attaquant offert ou carte activable), `Maj` + `F10` ouvre son menu, la
    // première entrée prend le focus, `Entrée` la choisit.
    await card.focus();
    await page.keyboard.press('Shift+F10');
    await expect(menu(board).locator('[data-menu-entry]').first()).toBeFocused();
    const first = before.legalActions.find((one) => one.kind === 'activate_effect' && one.designates[0] === character);
    await expect(entry(board, first.id)).toBeFocused();
    await shot(page, 'op-activate-menu-key', CAPTURES_MENU);
    for (const one of before.legalActions.filter((act) => act.kind === 'activate_effect'
        && act.designates[0] === character)) {
        if (one.id === offer.id) {
            break;
        }
        await page.keyboard.press('ArrowDown');
    }
    await page.keyboard.press('Enter');
    await expect(pay.locator('.op-side__q')).toHaveText('Pay 1 DON!!', { timeout: 60_000 });
    const don = engage[0];
    // La DON!! cliquée par son bord haut : la main du joueur couvre le bas de la zone de Coût (session-onepiece-play).
    await board.locator(`[data-half="bottom"] [data-zone="cost"] .op-don__card[data-don="${don}"]`)
        .click({ position: { x: 30, y: 8 } });
    await expect(board.locator(`[data-zone="cost"] .op-don__card[data-don="${don}"]`)).toHaveClass(/is-chosen/,
        { timeout: 60_000 });
    // La page rechargée pendant le paiement : le tampon servi est reposé, la DON!! engagée marquée.
    await page.reload();
    await expect(pay.locator('.op-side__q')).toHaveText('Pay 1 DON!!', { timeout: 90_000 });
    await expect(board.locator(`[data-zone="cost"] .op-don__card[data-don="${don}"]`)).toHaveClass(/is-chosen/);
    await shot(page, 'op-activate-pay-reloaded');
    const rested = served.state.seats[0].don.filter((one) => one.state === 'rested').length;
    await page.keyboard.press('Enter');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(before.sequence);
    expect(sent).toEqual([offer.id, 'decline_cost', offer.id, `engage_don:${don}`, 'pay_cost']);
    const after = await state(page, id);
    expect(after.payment).toBeNull();
    expect(after.state.seats[0].don.filter((one) => one.state === 'rested').length).toBeGreaterThan(rested);
    const played = after.state.seats[0].zones.character.find((one) => one.id === character);
    expect(played?.state).toBe('rested');
    await expect(board.locator('.op-log')).toContainText(await nameOf(board, 'OP09-095'));
    await shot(page, 'op-activate-paid');
    expect(errors).toEqual([]);
});

test('`OP17-086` : « Pay the cost? » nomme le coût servi, le « Yes », la carte {Elbaph} choisie paie : le coût, puis l’effet', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KOALA, ACE], 2, 'koala-086');
    const before = await drive(page, id, askedBy('choice', 'OP17-086'));
    expect(before.awaiting.cost).toEqual({ due: { rest: 0, return: 0, cards: 1 },
        parts: [{ kind: 'trash_hand', count: 1 }] });
    const board = await open(page, id, errors, sent);
    const choice = ask(board, 'choice');
    await expect(choice.locator('[data-request-text]')).toContainText('You may trash 1 {Elbaph} type card',
        { timeout: 90_000 });
    // La question nomme le coût servi, jamais lu du texte de la carte (ADR 0487 point 3, B14).
    await expect(choice.locator('.op-side__q')).toHaveText('Pay the cost?');
    await expect(choice.locator('[data-request-cost]')).toHaveText('Cost: trash 1 card(s) from your hand.');
    await expect(choice.locator('[data-answer="apply_effect"]')).toContainText('Pay the cost');
    await expect(choice.locator('[data-answer="decline_effect"]')).toContainText('Don\'t pay');
    await shot(page, 'op-activate-may');
    await shot(page, 'op-cost-may-named', CAPTURES_COST);
    await page.keyboard.press('Enter');
    const target = ask(board, 'target');
    await expect(target.locator('.op-side__q')).toHaveText('Pay the cost: choose 1 card(s)', { timeout: 60_000 });
    const paying = await state(page, id);
    expect(paying.payment.for.kind).toBe('respond_to_effect');
    expect(refusals(paying).sort()).toEqual(['choose_nothing', 'decline_cost']);
    expect(await offered(board)).toEqual(choices(paying));
    await shot(page, 'op-activate-may-cost');
    const [paid] = choices(paying);
    await board.locator(`[data-hand="bottom"] .op-card[data-id="${paid}"]`).click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(before.sequence);
    expect(sent).toEqual(['apply_effect', `choose_target:${paid}`]);
    const after = await state(page, id);
    expect(after.state.seats[0].zones.trash.map((one) => one.id)).toContain(paid);
    // Le rang du « Oui » payé, tel qu'il est servi : le mouvement du coût, PUIS l'`effect` de la carte (ADR 0484 point 5).
    const yes = await rankAt(page, id, before.sequence + 1);
    const kinds = yes.step.moves.map((one) => one.kind);
    const effectAt = yes.step.moves.findIndex((one) => one.kind === 'effect' && one.card === before.awaiting.source.card);
    expect(effectAt).toBeGreaterThan(0);
    expect(kinds.slice(0, effectAt)).toContain('move');
    expect(errors).toEqual([]);
});

test('`OP17-086` : pendant la carte du coût, « Back » repose la question, « Don’t pay » vaut « Non » d’un geste', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KOALA, ACE], 2, 'koala-086-refusals');
    const before = await drive(page, id, askedBy('choice', 'OP17-086'));
    const board = await open(page, id, errors, sent);
    const choice = ask(board, 'choice');
    const target = ask(board, 'target');
    await expect(choice.locator('.op-side__q')).toHaveText('Pay the cost?', { timeout: 90_000 });
    await page.keyboard.press('Enter');
    await expect(target.locator('[data-answer="choose_nothing"]')).toHaveText('Back', { timeout: 60_000 });
    // « Back » : le tampon vidé, la même question reposée, aucun rang.
    await target.locator('[data-answer="choose_nothing"]').click();
    await expect(choice.locator('.op-side__q')).toHaveText('Pay the cost?', { timeout: 60_000 });
    expect((await state(page, id)).payment).toBeNull();
    expect(await rankOf(board)).toBe(before.sequence);
    await page.keyboard.press('Enter');
    await expect(target.locator('[data-answer="decline_cost"]')).toContainText('Don\'t pay', { timeout: 60_000 });
    // « Don't pay » (Échap) : le « Non » d'un geste — un rang, l'effet non activé, la question ne revient pas.
    await page.keyboard.press('Escape');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(before.sequence);
    expect(sent).toEqual(['apply_effect', 'choose_nothing', 'apply_effect', 'decline_cost']);
    const no = await rankAt(page, id, before.sequence + 1);
    expect(no.step.moves.find((one) => one.kind === 'effect' && one.card === before.awaiting.source.card)?.outcome)
        .toBe('not_activated');
    expect(askedBy('choice', 'OP17-086')(no)).toBe(false);
    await expect(choice).toHaveCount(0);
    await shot(page, 'op-cost-declined', CAPTURES_COST);
    expect(errors).toEqual([]);
});

test('`OP17-058` (`DON!! −1`) : le « Yes », « Return 1 DON!! », la DON!! désignée marquée, « Confirm » la renvoie', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KAIDO, ACE], 1, 'kaido-058');
    const before = await drive(page, id, askedBy('choice', 'OP17-058'));
    const board = await open(page, id, errors, sent);
    const choice = ask(board, 'choice');
    await expect(choice.locator('[data-request-text]')).toContainText('DON!! −1', { timeout: 90_000 });
    // « Pay DON!! −1? » : un coût payé en DON!! se dit par son symbole (B14).
    expect(before.awaiting.cost.parts).toEqual([{ kind: 'return_don', count: 1 }]);
    await expect(choice.locator('.op-side__q')).toHaveText('Pay DON!! −1?');
    await expect(choice.locator('[data-answer="apply_effect"]')).toContainText('Pay DON!! −1');
    await shot(page, 'op-cost-may-don', CAPTURES_COST);
    await page.keyboard.press('Enter');
    const pay = ask(board, 'pay');
    await expect(pay.locator('.op-side__q')).toHaveText('Return 1 DON!!', { timeout: 60_000 });
    const served = await state(page, id);
    expect(served.payment.for.kind).toBe('respond_to_effect');
    expect(served.payment.due.return).toBe(1);
    // Aucune répartition choisie pour le joueur : « Confirm » n'est pas offert tant que la DON!! n'est pas désignée.
    await expect(pay.locator('[data-answer^="pay_cost"]')).toHaveCount(0);
    await expect(pay.locator('[data-answer="decline_cost"]')).toContainText('Don\'t pay');
    const back = served.legalActions.filter((one) => one.kind === 'return_don').map((one) => one.designates[0]);
    const drawn = await board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card[data-don]')
        .evaluateAll((nodes) => nodes.map((node) => node.dataset.don));
    const don = back.find((one) => drawn.includes(one));
    // La DON!! cliquée par son bord haut : la main du joueur couvre le bas de la zone de Coût (session-onepiece-play).
    await board.locator(`[data-half="bottom"] [data-zone="cost"] .op-don__card[data-don="${don}"]`)
        .click({ position: { x: 30, y: 8 } });
    await expect(board.locator(`[data-zone="cost"] .op-don__card[data-don="${don}"]`)).toHaveAttribute(
        'data-returning', '', { timeout: 60_000 });
    await expect(pay.locator('[data-answer="pay_cost"]')).toBeVisible();
    await shot(page, 'op-activate-don-minus');
    const deck = served.state.seats[0].don.filter((one) => one.state === 'deck').length;
    await page.keyboard.press('Enter');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(before.sequence);
    expect(sent).toEqual(['apply_effect', `return_don:${don}`, 'pay_cost']);
    const after = await state(page, id);
    expect(after.state.seats[0].don.filter((one) => one.state === 'deck').length).toBe(deck + 1);
    expect(after.payment).toBeNull();
    expect(errors).toEqual([]);
});
