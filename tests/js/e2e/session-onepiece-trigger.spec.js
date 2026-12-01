/*
 * LE [DÉCLENCHEMENT] À L'ÉCRAN (one-piece E6/4.20) — humain (siège 0, liste Ace) contre CPU (liste Luffy).
 *
 * Ce qui précède le geste se joue PAR LES ROUTES (la méthode des 4.10 et 4.11) : une politique fixe — une attaque du
 * Leader par tour quand elle est offerte, sur le Leader adverse ; payer ; refuser chaque question —, rejouée à
 * l'identique à graine égale. Les graines viennent d'une sonde non suivie qui a joué cette politique sur les graines 1 à
 * 28 (fiche 4.20, mesures) :
 *
 *   - graine 2 : au tour 10, le CPU attaque le Leader du joueur ; sa demande `counter` est au rang 62 ; « Don't
 *     counter » (à l'écran), puis le rang 64 coupe le dégât sur la demande `trigger` (`OP17-019`) ; activée, son effet
 *     s'applique au rang suivant, dit en entier depuis la E5/5.2.6, la carte partant du panneau au Trash (E6/4.41) ;
 *   - graine 4 : au tour 5, le joueur attaque le Leader du CPU (à l'écran) ; la carte de Vie du CPU (`OP16-039`) a un
 *     `[Déclenchement]`, que le CPU active (rang 37), puis la carte part au Trash (rang 38, servi en entier) ;
 *   - graine 17 : au tour 7, la même attaque ; le CPU REFUSE son `[Déclenchement]` (rang 46 la demande, 47 le refus) —
 *     LE SECRET : l'écran du joueur le joue comme un dégât simple.
 *
 * Un observateur posé avant le chargement note ce que l'écran joue : la comparaison (ses totaux, son verdict), la carte
 * montrée au panneau « En jeu » (`data-in-play-trigger`), et la flèche tracée ou rétractée.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.20-captures';
const HUMAN = `${TAG}op-trigger human`;
const CPU = `${TAG}op-trigger cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

const MINE = { seed: 2, counter: 62, card: 'OP17-019' };
const THEIRS = { seed: 4, turn: 5, card: 'OP16-039' };
const SECRET = { seed: 17, turn: 7, card: 'OP16-039' };
const mainAt = (turn) => (projection) => projection.awaiting.kind === 'main' && projection.state.turn === turn;

test.setTimeout(600_000);

function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target;
            if (m.type === 'attributes') {
                const was = (m.oldValue ?? '').split(' ');
                const added = (cls) => target.classList.contains(cls) && !was.includes(cls);
                if (target.matches?.('.op-strike') && added('op-anim-retract')) {
                    note('retract');
                } else if (target.matches?.('[data-in-play] .op-card') && added('op-anim-leave')) {
                    // La carte du `[Déclenchement]` qui quitte le panneau « En jeu » pour le Trash (E6/4.41).
                    note('release', target.dataset.card ?? null);
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.matches('.op-clash[data-clash-result]:not([data-held])')) {
                    note('clash', node.querySelector('.op-clash__verdict')?.textContent ?? null);
                }
                const shown = node.matches('[data-in-play-trigger]') ? node
                    : node.querySelector?.('[data-in-play-trigger]');
                if (shown) {
                    note('panel', shown.dataset.inPlayTrigger, shown.querySelector('.op-card')?.dataset.card ?? null);
                }
                if (node.matches('.op-side__card') && node.querySelector('.op-anim-slot')) {
                    note('present');
                }
            });
        }
    }).observe(document, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'],
        attributeOldValue: true });
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: decks[0], controller: 'human', name: HUMAN }, { deck: decks[1], controller: 'cpu', name: CPU }],
        seed,
        matchId: `${TAG}op-trigger ${label}`,
    });

    return created.sessionId;
}

/** La partie jouée par les routes avec la politique fixe, jusqu'à la demande du joueur où `until()` est vrai. */
async function drive(page, id, until) {
    const attacked = new Set();
    let aimed = null;
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        const asked = projection.awaiting;
        if (asked?.seat !== 0) {
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        if (until(projection)) {
            return projection;
        }
        const acts = projection.legalActions;
        let actionId;
        if (asked.kind === 'main') {
            const offer = acts.find((one) => one.kind === 'declare_attack' && one.targets?.length > 0);
            if (offer && !attacked.has(projection.state.turn)) {
                attacked.add(projection.state.turn);
                aimed = offer.targets.find((one) => one === 's1-c00') ?? offer.targets[0];
                actionId = offer.id;
            } else {
                actionId = acts.find((one) => one.kind === 'end_main_phase').id;
            }
        } else if (asked.kind === 'attack_target' && aimed) {
            actionId = acts.find((one) => one.designates?.includes(aimed))?.id ?? acts[0].id;
            aimed = null;
        } else if (asked.kind === 'pay') {
            actionId = 'pay_cost';
        } else {
            actionId = DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean)?.id ?? acts[0]?.id;
        }
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence, actionId });
    }
    throw new Error('the rank never came');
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
const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
const stateAt = async (page, id, sequence) => (await api(page, 'get', `/api/sessions/${id}/state?sequence=${sequence}`))
    .projection;
const panel = (board) => board.locator('[data-in-play] [data-in-play-trigger]');
const nameOf = async (board, number) => JSON.parse(await board.getAttribute('data-cards'))[number].name;
const rank = async (board) => Number(await board.getAttribute('data-sequence'));

/** La demande `trigger` posée par l'écran, au rang que le serveur sert. */
async function asked(page, board, id) {
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.awaiting?.kind === 'trigger' && await ask(board, 'trigger').isVisible()
            && await rank(board) === served.sequence;
    }, { timeout: 60_000 }).toBe(true);
}

/** Le joueur ne contre pas l'attaque du CPU : la comparaison se joue, puis la demande `trigger` s'ouvre. */
async function untilTrigger(page, board, id, sent) {
    await expect(ask(board, 'counter')).toBeVisible({ timeout: 60_000 });
    await ask(board, 'counter').locator('[data-answer="no_counter"]').click();
    await asked(page, board, id);
    expect(sent).toEqual(['no_counter']);
    const served = await state(page, id);
    const [card] = served.awaiting.about;
    expect(served.state.seats[0].zones.life[0]).toMatchObject({ id: card, card: MINE.card });

    return { card, served };
}

test('le joueur garde sa carte de Vie : la Demande, la carte au panneau, puis la main — comme un dégât', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, MINE.seed, 'declined');
    await drive(page, id, (projection) => projection.sequence === MINE.counter);
    const board = await open(page, id, errors, sent);
    const { card, served } = await untilTrigger(page, board, id, sent);
    const life = served.state.seats[0].zones.life.length;
    const name = await nameOf(board, MINE.card);

    // La comparaison du rang coupé dit le dégât ; la Demande et la carte au panneau, au joueur seul.
    expect(await played(page)).toContainEqual(['clash', '1 damage']);
    await expect(ask(board, 'trigger').locator('.op-side__q')).toHaveText(`Activate the [Trigger] of ${name}?`);
    await expect(ask(board, 'trigger').locator(`[data-answer="reveal_trigger:${card}"]`)).toHaveText('Activate Enter');
    await expect(ask(board, 'trigger').locator(`[data-answer="add_to_hand:${card}"]`))
        .toHaveText('Don\'t activate — keep it Esc');
    await expect(panel(board)).toHaveAttribute('data-in-play-trigger', 'asked');
    await expect(panel(board).locator('.op-card')).toHaveAttribute('data-card', MINE.card);
    await expect(board.locator('[data-half="bottom"] .op-life .op-card.is-facedown')).toHaveCount(life);
    await expect(board.locator('[data-mid] .op-clash[data-clash-result]')).toBeVisible();
    await shot(page, 'op-trigger-asked');

    await page.keyboard.press('Escape');
    await expect.poll(() => sent.at(-1)).toBe(`add_to_hand:${card}`);
    await expect(board.locator(`[data-hand="bottom"] > .op-card[data-id="${card}"]`)).toBeVisible({ timeout: 30_000 });
    await expect(board.locator(`[data-hand="bottom"] > .op-card[data-id="${card}"]`)).not.toHaveClass(/is-facedown/);
    await expect(panel(board)).toHaveCount(0);
    await expect(board.locator('[data-half="bottom"] .op-life__n')).toHaveText(new RegExp(`^${life - 1}`));
    await expect.poll(() => logTexts(board)).toContain(`${HUMAN} take 1 damage`);
    expect((await logTexts(board)).some((line) => /Trigger/.test(line))).toBe(false);
    // C : le combat levé, la flèche rétractée comme après un dégât simple.
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'retract'), { timeout: 30_000 })
        .toBe(true);
    await expect.poll(async () => (await state(page, id)).state.battle).toBeNull();
    await shot(page, 'op-trigger-declined');
    expect(errors).toEqual([]);
});

test('le joueur active sa carte de Vie : au panneau, révélée, son effet, puis du panneau au Trash', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, MINE.seed, 'activated');
    await drive(page, id, (projection) => projection.sequence === MINE.counter);
    const board = await open(page, id, errors, sent);
    const { card, served } = await untilTrigger(page, board, id, sent);
    const trash = served.state.seats[0].zones.trash.length;
    const at = served.sequence;

    await page.keyboard.press('Enter');
    await expect.poll(() => sent.at(-1)).toBe(`reveal_trigger:${card}`);
    // B : la carte va au panneau et s'y retourne, à son numéro servi.
    await expect.poll(async () => (await played(page)).filter((entry) => entry[0] === 'panel'
        && entry[1] === 'revealed')).toContainEqual(['panel', 'revealed', MINE.card]);
    const revealed = await stateAt(page, id, at + 1);
    expect(revealed.step).toMatchObject({ kind: 'respond_to_trigger', seat: 0 });
    expect(revealed.state.resolution.outside.map((one) => one.id)).toEqual([card]);
    // La ligne du serveur nomme la carte par son nom anglais (le journal), l'écran par son catalogue.
    await expect.poll(async () => (await logTexts(board)).some((line) => line
        .startsWith(`${HUMAN} activate the [Trigger] of `)), { timeout: 30_000 }).toBe(true);
    // C : l'effet s'applique, dit en entier depuis la E5/5.2.6 — ses mouvements, puis la carte qui part du panneau
    // « En jeu » au Trash par son trajet (`release`), joué par l'écran.
    await expect.poll(async () => (await state(page, id)).state.seats[0].zones.trash.map((one) => one.id),
        { timeout: 60_000 }).toContain(card);
    const applied = await stateAt(page, id, at + 2);
    expect(applied.step.partial ?? false).toBe(false);
    expect(applied.step.moves).toContainEqual(expect.objectContaining({ kind: 'move', card,
        from: expect.objectContaining({ zone: 'outside' }), to: expect.objectContaining({ zone: 'trash' }) }));
    // (un `play()` du kit retire puis repose sa classe : un départ peut se noter deux fois.)
    await expect.poll(async () => (await played(page)).filter((entry) => entry[0] === 'release'), { timeout: 60_000 })
        .toContainEqual(['release', MINE.card]);
    await expect.poll(async () => (await board.locator('[data-half="bottom"] [data-zone="trash"] .op-zone__n')
        .textContent()).trim(), { timeout: 60_000 }).toBe(String(trash + 1));
    await expect(panel(board)).toHaveCount(0);
    await shot(page, 'op-trigger-activated');
    expect(errors).toEqual([]);
});

/**
 * Le joueur attaque le Leader du CPU À L'ÉCRAN, à son tour `turn` : le Leader, la cible, « Attack » ; puis la page
 * avance seule jusqu'à la demande `main` qui suit le combat. Rend ce que l'écran a joué depuis l'attaque.
 */
async function attackOnScreen(page, id, board, main) {
    const offer = main.legalActions.find((one) => one.kind === 'declare_attack' && one.targets?.includes('s1-c00'));
    await expect(ask(board, 'main').locator('[data-answer="end_main_phase"]')).toBeVisible({ timeout: 60_000 });
    const start = (await played(page)).length;
    const from = board.locator(`[data-half="bottom"] .op-card[data-id="${offer.designates[0]}"]`);
    const to = board.locator('[data-half="top"] .op-card[data-id="s1-c00"]');
    await expect(from).toHaveClass(/fx-select/);
    await from.click();
    await expect(to).toHaveClass(/fx-drop/);
    await to.click();
    await board.locator('[data-ask] [data-ask-kind="attack"] [data-attack="go"]').click();
    // Au rang de l'attaque, sans combat et la demande `main` posée, la condition est déjà vraie : tant que la
    // déclaration n'est pas arrivée au serveur, elle se lit AVANT le combat (mesuré : lue au premier essai, rien de
    // joué). Le rang posé doit être plus récent que celui où le joueur a attaqué.
    await expect.poll(async () => {
        const served = await state(page, id);
        const shown = await rank(board);

        return served.state.battle === null && served.awaiting?.kind === 'main' && shown === served.sequence
            && shown > main.sequence;
    }, { timeout: 120_000 }).toBe(true);

    return (await played(page)).slice(start);
}

/** Les rangs du combat, relus par les routes pour le joueur : le genre servi, ses mouvements. */
async function ranks(page, id, from, to) {
    const out = [];
    for (let sequence = from; sequence <= to; sequence += 1) {
        const { step } = await stateAt(page, id, sequence);
        out.push({ sequence, kind: step.kind, seat: step.seat, moves: step.moves.map((move) => move.kind
            + (move.from?.zone ? `:${move.from.zone}>${move.to.zone}` : '')) });
    }

    return out;
}

test('le joueur attaque, le CPU active : la carte de Vie adverse au panneau, révélée, puis au Trash', async ({
    page,
}) => {
    const errors = [];
    const id = await create(page, THEIRS.seed, 'theirs');
    const main = await drive(page, id, mainAt(THEIRS.turn));
    const board = await open(page, id, errors, []);
    const trash = main.state.seats[1].zones.trash.length;
    const seen = await attackOnScreen(page, id, board, main);

    expect(seen).toContainEqual(['clash', '1 damage']);
    expect(seen).toContainEqual(['panel', 'revealed', THEIRS.card]);
    expect(seen.slice(seen.findIndex((entry) => entry[0] === 'clash'))).toContainEqual(['retract']);
    await expect(board.locator('[data-half="top"] [data-zone="trash"] .op-zone__n')).toHaveText(String(trash + 1));
    await expect(panel(board)).toHaveCount(0);
    await expect.poll(() => logTexts(board)).toEqual(expect.arrayContaining([
        expect.stringMatching(new RegExp(`^${CPU} activate the \\[Trigger\\] of `))]));
    await shot(page, 'op-trigger-theirs');
    expect(errors).toEqual([]);
});

test('LE SECRET : le CPU refuse son [Déclenchement] — l’écran du joueur joue un dégât simple, rien de plus', async ({
    page,
}) => {
    const errors = [];
    const id = await create(page, SECRET.seed, 'secret');
    const main = await drive(page, id, mainAt(SECRET.turn));
    const board = await open(page, id, errors, []);
    const theirs = main.state.seats[1].zones;
    const seen = await attackOnScreen(page, id, board, main);
    const served = await ranks(page, id, main.sequence + 1, (await state(page, id)).sequence);

    // Servis au joueur : la comparaison seule (A), puis le refus en `imposed` sans siège (B), puis la fin (C).
    const cut = served.findIndex((one) => one.moves.join() === 'clash');
    expect(cut).toBeGreaterThan(0);
    expect(served[cut + 1]).toMatchObject({ kind: 'imposed', seat: null, moves: ['move:life>hand'] });
    expect(served.some((one) => one.kind === 'respond_to_trigger')).toBe(false);
    // Joués : la comparaison d'un dégât, la flèche rétractée ; aucune carte au panneau, rien qui dise une question.
    // (un `play()` du kit retire puis repose sa classe : une rétractation peut se noter plusieurs fois.)
    expect(seen.filter((entry) => entry[0] === 'clash')).toEqual([['clash', '1 damage']]);
    expect(seen.filter((entry) => !['clash', 'retract'].includes(entry[0]))).toEqual([]);
    expect(seen.findIndex((entry) => entry[0] === 'retract')).toBeGreaterThan(0);
    await expect(board.locator('[data-half="top"] .op-life__n')).toHaveText(new RegExp(`^${theirs.life.length - 1}`));
    await expect(board.locator('[data-hand="top"] > .op-card')).toHaveCount(theirs.hand.length + 1);
    const lines = await logTexts(board);
    expect(lines).toContain(`${CPU} take 1 damage`);
    expect(lines.some((line) => /Trigger/.test(line))).toBe(false);
    await shot(page, 'op-trigger-secret');
    expect(errors).toEqual([]);
});
