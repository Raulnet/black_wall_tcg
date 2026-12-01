/*
 * LES DEMANDES D'EFFET À L'ÉCRAN (one-piece E6/4.16) — humain (siège 0) contre CPU, sur des parties réelles.
 *
 * Ce qui précède la demande se joue PAR LES ROUTES (la méthode des 4.10, 4.12 et 4.20) : une politique fixe — jouer la
 * première carte offerte, attaquer le Leader adverse avec chaque attaquant offert une fois par tour, payer, désigner la
 * première cible offerte (ou les premières candidates d'une désignation de N), refuser toute autre question —,
 * rejouée à l'identique à graine égale. Les graines viennent d'une sonde non suivie qui a joué cette politique
 * (fiche 4.16, mesures) :
 *
 *   - la liste Koala, graine 1 : Sanji (`OP17-082`), « [On Play] Draw 2 cards and trash 2 cards from your hand » — la
 *     partie de Raulnet arrêtée : la demande `target` (2) servie SANS action, une désignation de 2 cartes de la main
 *     en `arrangements`, `verb: trash` — posée dans la fenêtre de défausse depuis la E6/4.16.1 (ADR 0479) ;
 *   - la liste Koala, graine 2 : `OP17-086`, « You may trash 1 {Elbaph} type card from your hand: Draw 2 cards » —
 *     la demande `choice`, oui ou non ;
 *   - la liste Ace, graine 4 : Haruta (`OP17-009`) — « K.O. up to 1 of your opponent's Characters … », un Personnage
 *     adverse à cibler ;
 *   - la liste Ace, graine 1 : `OP18-014` — « Up to 1 of your {Alabasta} type Characters gains [Rush] », ne rien
 *     choisir ;
 *   - la liste Ace, graine 2 : `OP16-118` — « … or … », choisir une option.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const KOALA = 'koala_hand_cream_11_10_2026';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.16-captures';
const CAPTURES_161 = '../../docs/tasks/one-piece/E6-plateau/4.16.1-captures';
const HUMAN = `${TAG}op-request human`;
const CPU = `${TAG}op-request cpu`;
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
        matchId: `${TAG}op-request ${label}`,
    });

    return created.sessionId;
}

/** La politique de la sonde. */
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

/** La demande `kind` de la carte `number` posée au joueur. */
const askedBy = (kind, number) => (projection) => projection.awaiting?.seat === 0
    && projection.awaiting.kind === kind && sourceNumber(projection) === number;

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

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

/** Les captures de la E6/4.16.1 : la fenêtre de défausse, le texte au bouton d'une option. */
async function shot161(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES_161}/${name}.png` });
}

const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
const offered = (board) => board.locator('.op-card.fx-select').evaluateAll((nodes) => nodes.map((n) => n.dataset.id)
    .sort());
const rankOf = async (board) => Number(await board.getAttribute('data-sequence'));
const nameOf = async (board, number) => JSON.parse(await board.getAttribute('data-cards'))[number].name;

/** La demande posée à l'écran au rang servi : ses candidates surlignées sont exactement celles de l'offre. */
async function posed(page, board, id, kind) {
    const served = await state(page, id);
    await expect(ask(board, kind).locator('[data-request-by]')).toBeVisible({ timeout: 90_000 });
    await expect(board).toHaveAttribute('data-sequence', String(served.sequence));

    return served;
}

const candidatesOf = (served) => [...new Set([
    ...served.legalActions.filter((one) => one.kind === 'choose_target').flatMap((one) => one.designates),
    ...served.arrangements.flatMap((one) => one.candidates)])].sort();

test('Sanji (`OP17-082`) : la fenêtre de défausse — deux cartes de SA main rangées dans la Défausse, « Confirm »', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KOALA, ACE], 1, 'sanji');
    const before = await drive(page, id, askedBy('target', 'OP17-082'));
    expect(before.legalActions).toEqual([]);
    expect(before.arrangements.map((one) => [one.kind, one.sizes])).toEqual([['choose_target', [2]]]);
    // La demande dit qu'elle défausse (E5/4.23.1) : le verbe, et la case avec sa destination et son ordre.
    expect(before.awaiting.verb).toBe('trash');
    expect(before.awaiting.zones).toEqual([{ key: 'chosen', min: 2, max: 2, ranked: true, destination: 'trash',
        order: 'last_on_top' }]);
    const board = await open(page, id, errors, sent);
    const served = await posed(page, board, id, 'target');
    const target = ask(board, 'target');
    // La Demande dit de défausser dans la fenêtre (B16) ; plus rien n'est désigné dans la main.
    await expect(target.locator('.op-side__q')).toHaveText('Trash 2 card(s)');
    await expect(target.locator('[data-request-by]')).toContainText(await nameOf(board, 'OP17-082'));
    await expect(board.locator('[data-hand="bottom"] .op-card.fx-select')).toHaveCount(0);
    const veil = board.locator('.op-look-veil');
    await expect(veil.locator('.op-modal__title')).toHaveText('Trash 2 card(s)');
    await expect(veil.locator('.op-modal__lead')).toHaveText('Choose 2 card(s) from your hand.');
    const zone = (key) => veil.locator(`.op-look__zone[data-zone="${key}"]`);
    await expect(zone('hand').locator('.op-look__tag')).toHaveText('Your hand');
    await expect(zone('trash').locator('.op-look__tag')).toHaveText('Trash');
    await expect(zone('trash').locator('.op-look__rule')).toHaveText('No. 1 placed first · the last ends up on top');
    // Toute la main est dans la fenêtre, venue de la main ; seules les candidates servies peuvent partir.
    const hand = served.state.seats[0].zones.hand.map((one) => one.id);
    const inWindow = (key) => zone(key).locator('.op-look__item .op-card').evaluateAll((nodes) => nodes
        .map((node) => node.dataset.id));
    await expect.poll(async () => (await inWindow('hand')).sort(), { timeout: 30_000 }).toEqual([...hand].sort());
    const candidates = candidatesOf(served);
    const item = (card) => veil.locator('.op-look__item').filter({ has: page.locator(`.op-card[data-id="${card}"]`) });
    for (const card of hand) {
        const button = item(card).locator('[data-to="trash"]');
        await (candidates.includes(card) ? expect(button).toBeEnabled() : expect(button).toBeDisabled());
    }
    await expect(veil.locator('[data-count="trash"]')).toHaveText('0 / 2');
    await expect(veil.locator('[data-act="ok"]')).toBeDisabled();
    const [first, second] = served.arrangements[0].candidates;
    await item(first).locator('[data-to="trash"]').click();
    await item(second).locator('[data-to="trash"]').click();
    await expect(veil.locator('[data-count="trash"]')).toHaveText('2 / 2');
    expect(await inWindow('trash')).toEqual([first, second]);
    await expect(veil.locator('[data-act="ok"]')).toBeEnabled();
    await shot161(page, 'op-discard-window');
    const rank = await rankOf(board);
    await veil.locator('[data-act="ok"]').click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual([`choose_target:${first},${second}`]);
    await expect(veil).toHaveCount(0, { timeout: 30_000 });
    // Le serveur l'a jugée : les deux cartes quittent la main pour le Trash.
    await expect.poll(async () => {
        const trash = (await state(page, id)).state.seats[0].zones.trash.map((one) => one.id);

        return trash.includes(first) && trash.includes(second);
    }, { timeout: 90_000 }).toBe(true);
    await shot161(page, 'op-discard-trashed');
    expect(errors).toEqual([]);
});

test('`OP17-086` « You may … » : « Don’t pay » (Échap) refuse, l’identifiant servi ; « Pay the cost » est offert', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KOALA, ACE], 2, 'may');
    await drive(page, id, askedBy('choice', 'OP17-086'));
    const board = await open(page, id, errors, sent);
    await posed(page, board, id, 'choice');
    const choice = ask(board, 'choice');
    // Le « oui ou non » d'un effet dont un coût précède l'effet le nomme (`awaiting.cost`, E6/4.18.2) ; un « You may »
    // sans coût garde « Apply this effect? », « Yes » et « No » (tests unitaires `session-onepiece-request.test.js`).
    await expect(choice.locator('.op-side__q')).toHaveText('Pay the cost?');
    await expect(choice.locator('[data-answer="apply_effect"]')).toHaveText('Pay the cost Enter');
    await expect(choice.locator('[data-answer="decline_effect"]')).toHaveText('Don\'t pay Esc');
    await expect(board.locator('.op-card.fx-select')).toHaveCount(0);
    await shot(page, 'op-request-may');
    const rank = await rankOf(board);
    await page.keyboard.press('Escape');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual(['decline_effect']);
    expect(errors).toEqual([]);
});

test('Haruta (`OP17-009`) : le seul Personnage adverse offert s’allume, les mains s’abaissent, un clic l’envoie', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [ACE, LUFFY], 4, 'haruta');
    await drive(page, id, askedBy('target', 'OP17-009'));
    const board = await open(page, id, errors, sent);
    const served = await posed(page, board, id, 'target');
    const target = ask(board, 'target');
    await expect(target.locator('.op-side__q')).toHaveText('Choose up to 1 card(s)');
    await expect(target.locator('[data-answer="choose_nothing"]')).toBeVisible();
    const [candidate] = candidatesOf(served);
    expect(await offered(board)).toEqual([candidate]);
    await expect(board.locator(`[data-half="top"] .op-card[data-id="${candidate}"]`)).toHaveClass(/fx-select/);
    await expect(board).toHaveAttribute('data-hands', 'lowered');
    await shot(page, 'op-request-target-opponent');
    const rank = await rankOf(board);
    await board.locator(`[data-half="top"] .op-card[data-id="${candidate}"]`).click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual([`choose_target:${candidate}`]);
    await expect(board).not.toHaveAttribute('data-hands', 'lowered');
    // La suite de l'effet : le Personnage visé part au Trash adverse.
    await expect.poll(async () => (await state(page, id)).state.seats[1].zones.trash.some((one) => one.id === candidate),
        { timeout: 90_000 }).toBe(true);
    expect(errors).toEqual([]);
});

test('`OP18-014` « Up to 1 … » : « Choose nothing » (Échap) envoie `choose_nothing`', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [ACE, LUFFY], 1, 'nothing');
    await drive(page, id, askedBy('target', 'OP18-014'));
    const board = await open(page, id, errors, sent);
    const served = await posed(page, board, id, 'target');
    expect(await offered(board)).toEqual(candidatesOf(served));
    await shot(page, 'op-request-nothing');
    const rank = await rankOf(board);
    await page.keyboard.press('Escape');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent[0]).toBe('choose_nothing');
    await expect(board.locator('.op-card.fx-select')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('`OP16-118` « … or … » : les options côte à côte en modale, la touche 2 envoie `choose_option=1`', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [ACE, LUFFY], 2, 'option');
    const before = await drive(page, id, askedBy('choice', 'OP16-118'));
    // Le texte de chaque option, servi par la projection (E5/4.23.1) : le bouton le porte (ADR 0480, E6/4.16.1).
    expect(before.awaiting.options).toEqual([{ id: 'choose_option=0', text: 'reveal up to 1 [Monkey.D.Luffy]' },
        { id: 'choose_option=1', text: 'up to 1 card with a type including "Whitebeard Pirates"' }]);
    const board = await open(page, id, errors, sent);
    await posed(page, board, id, 'choice');
    await expect(ask(board, 'choice').locator('.op-side__q')).toHaveText('Choose an option');
    const veil = board.locator('.op-veil[data-request="options"]');
    await expect(veil.locator('.op-choice__opt')).toHaveCount(2);
    await expect(veil.locator('[data-request-text]')).toContainText('Look at 5 cards');
    await expect(veil.locator('.op-choice__opt').nth(0)).toHaveAttribute('data-answer', 'choose_option=0');
    await expect(veil.locator('.op-choice__opt b')).toHaveText(['reveal up to 1 [Monkey.D.Luffy]',
        'up to 1 card with a type including "Whitebeard Pirates"']);
    await shot161(page, 'op-option-text');
    const rank = await rankOf(board);
    await page.keyboard.press('2');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual(['choose_option=1']);
    await expect(veil).toHaveCount(0);
    // La demande suivante range les cartes regardées : elle s'ouvre dans la fenêtre de consultation (E6/4.17).
    await expect(board.locator('[data-ask] [data-ask-kind="target"] .op-side__q')).toHaveText('Answer in the window',
        { timeout: 90_000 });
    await expect(board.locator('.op-look-veil')).toBeVisible();
    expect(errors).toEqual([]);
});

test('`OP17-119` « K.O. … with a total cost of 4 or less » : une cible exacte, puis « jusqu’à » une autre', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KOALA, ACE], 8, 'total');
    await drive(page, id, askedBy('target', 'OP17-119'));
    const board = await open(page, id, errors, sent);
    const served = await posed(page, board, id, 'target');
    const target = ask(board, 'target');
    await expect(target.locator('.op-side__q')).toHaveText('Choose 1 card(s)');
    await expect(target.locator('[data-answer="choose_nothing"]')).toHaveCount(0);
    const candidates = candidatesOf(served);
    expect(await offered(board)).toEqual(candidates);
    await shot(page, 'op-request-total-cost');
    const rank = await rankOf(board);
    const [first] = served.legalActions.map((one) => one.designates[0]);
    await board.locator(`[data-half="top"] .op-card[data-id="${first}"]`).click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent[0]).toBe(`choose_target:${first}`);
    // Le reste du total : la même carte demande « jusqu'à » une autre, que l'écran pose aussi.
    await expect.poll(async () => {
        const now = await state(page, id);

        return askedBy('target', 'OP17-119')(now) && now.awaiting.upTo === true
            && Number(await board.getAttribute('data-sequence')) === now.sequence;
    }, { timeout: 90_000 }).toBe(true);
    await expect(ask(board, 'target').locator('[data-answer="choose_nothing"]')).toBeVisible();
    const again = await rankOf(board);
    await page.keyboard.press('Escape');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(again);
    expect(sent).toEqual([`choose_target:${first}`, 'choose_nothing']);
    expect(errors).toEqual([]);
});

test('un remplacement (6.8) : « Replace with … » et « Don’t replace » (Échap), chacun l’identifiant servi', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KOALA, ACE], 1, 'replace');
    await drive(page, id, (projection) => projection.awaiting?.seat === 0 && projection.awaiting.kind === 'choice'
        && projection.legalActions.some((one) => one.kind === 'apply_replacement'));
    const board = await open(page, id, errors, sent);
    const served = await state(page, id);
    const choice = ask(board, 'choice');
    await expect(choice.locator('.op-side__q')).toHaveText('Apply a replacement?', { timeout: 90_000 });
    const apply = served.legalActions.find((one) => one.kind === 'apply_replacement');
    await expect(choice.locator(`[data-answer="${apply.id}"]`)).toContainText('Replace with');
    await expect(choice.locator('[data-answer="decline_replacement"]')).toBeVisible();
    await shot(page, 'op-request-replacement');
    const rank = await rankOf(board);
    await page.keyboard.press('Escape');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual(['decline_replacement']);
    expect(errors).toEqual([]);
});
