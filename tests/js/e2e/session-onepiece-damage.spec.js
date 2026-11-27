/*
 * LE DÉGÂT, LE K.O. ET LA FIN DU COMBAT À L'ÉCRAN (one-piece E6/4.9) — humain (siège 0, liste Ace) contre CPU (liste
 * Luffy), les graines des scénarios de la 4.8 :
 *
 *   - graine 5 : le CPU attaque le Leader du joueur au tour 3 ; le joueur ne contre pas — la comparaison, une carte de
 *     Vie dans sa main, la Vie d'une carte de moins, la ligne du journal ;
 *   - graine 5 encore : le joueur contre jusqu'à ce que la puissance servie de son Leader dépasse celle de l'attaquant,
 *     puis ne contre plus — l'attaque ratée (la valeur de l'attaquant rebondit, la flèche se rétracte), la puissance du
 *     Leader revenue à la fin du combat ;
 *   - graine 6, le joueur sur la liste Luffy : Emporio Ivankov (`[Bloqueur]`) bloque l'attaque du CPU, le joueur ne
 *     contre pas — Ivankov est mis K.O., au Trash.
 *
 * Ce que l'écran joue se LIT pendant qu'il le joue (la méthode des 4.4 à 4.8) : un observateur posé avant le chargement
 * note la comparaison affichée (ses deux totaux, son signe), chaque rebond, chaque tampon K.O., chaque tracé et chaque
 * rétractation de la flèche. Les deux puissances comparées se lisent aussi dans le pas servi (`clash`).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.9-captures';
const HUMAN = `${TAG}op-damage human`;
const CPU = `${TAG}op-damage cpu`;
const IVANKOV = 'OP16-044';

/** L'observateur : ce que l'écran a joué, dans l'ordre (`window.__played`). */
function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target;
            if (m.type === 'attributes') {
                const was = (m.oldValue ?? '').split(' ');
                const added = (cls) => target.classList.contains(cls) && !was.includes(cls);
                if (target.matches?.('.op-strike')) {
                    if (added('op-anim-draw')) {
                        note('strike');
                    }
                    if (added('op-anim-retract')) {
                        note('retract');
                    }
                } else if (target.matches?.('.op-clash__total') && added('op-anim-rebound')) {
                    note('rebound', target.textContent);
                } else if (target.matches?.('.op-card') && added('op-anim-ko')) {
                    note('ko', target.dataset.id ?? null);
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType === 1 && node.matches('.op-clash[data-clash-result]:not([data-held])')) {
                    note('clash', [...node.querySelectorAll('.op-clash__total')].map((one) => one.textContent),
                        node.querySelector('.op-clash__sign')?.textContent ?? null,
                        node.querySelector('.op-clash__verdict')?.textContent ?? null);
                }
            });
        }
    }).observe(document, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'],
        attributeOldValue: true });
}

async function create(page, seed, label, lists = [ACE, LUFFY]) {
    const decks = [await deckId(page, lists[0]), await deckId(page, lists[1])];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed,
            matchId: `${TAG}op-damage ${label}`,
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

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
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
const handCard = (board, id) => board.locator(`[data-hand="bottom"] > .op-card[data-id="${id}"]`);
const boardCard = (board, id) => board.locator(`[data-half] .op-card[data-id="${id}"]`);
const arrow = (board) => board.locator('.op-bd > .op-strike');
const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
const result = (board) => board.locator('[data-mid] .op-clash[data-clash-result]');

/** La mise en place : « premier » si l'écran le demande, puis garder la main. */
async function setUp(page, board) {
    const first = board.locator('[data-answer="play_first"]');
    const look = page.locator('.op-look-veil [data-act="keep"]');
    await expect(first.or(look).first()).toBeVisible({ timeout: 30_000 });
    if (await first.isVisible()) {
        await first.click();
    }
    await expect(look).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(page.locator('.op-look-veil')).toHaveCount(0);
}

/** La demande `main` du joueur au tour dit, POSÉE au rang que le serveur sert (le garde de la 4.8). */
async function untilMain(page, board, id, turn) {
    await expect.poll(async () => (await endTurn(board).isVisible())
        && (await board.locator('[data-mid] .op-turn').textContent()).includes(`Turn ${turn}`)
        && Number(await board.getAttribute('data-sequence')) === (await state(page, id)).sequence,
    { timeout: 120_000 }).toBe(true);
}

/** La demande dite posée par l'écran au rang que le serveur sert. */
async function posed(page, board, id, kind) {
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.awaiting?.kind === kind && await ask(board, kind).isVisible()
            && Number(await board.getAttribute('data-sequence')) === served.sequence;
    }, { timeout: 60_000 }).toBe(true);
}

/** Le combat levé et son rang posé par l'écran : le serveur ne sert plus `battle`, l'écran montre ce rang. */
async function settled(page, board, id) {
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.state.battle === null && Number(await board.getAttribute('data-sequence')) === served.sequence;
    }, { timeout: 60_000 }).toBe(true);
}

/** Le rang qui a servi la comparaison, relu par les routes en remontant depuis le rang servi, et son `clash`. */
async function clashRank(page, id) {
    const top = (await state(page, id)).sequence;
    for (let sequence = top; sequence > top - 12; sequence -= 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state?sequence=${sequence}`);
        const clash = projection.step?.moves?.find((move) => move.kind === 'clash');
        if (clash) {
            return { sequence, step: projection.step, clash };
        }
    }
    throw new Error('aucun clash servi');
}

/**
 * L'état AU RANG DE LA COMPARAISON (`?sequence=`) : la Vie, la main, la puissance et le Trash que le dégât a écrits.
 * Le dernier rang ne convient pas — la partie a pu avancer depuis (la fin du tour du CPU, le début du tour du joueur et
 * sa pioche), et sa main porterait alors aussi la carte piochée.
 */
const stateAt = async (page, id, sequence) => (await api(page, 'get', `/api/sessions/${id}/state?sequence=${sequence}`))
    .projection;

const drawnShown = (board) => arrow(board).evaluate((svg) => svg.style.display !== 'none'
    && (svg.querySelector('path')?.getAttribute('d') ?? '') !== '');

test('le CPU attaque le Leader, le joueur ne contre pas : la comparaison, une carte de Vie de face dans sa main', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 5, 'damage');
    const board = await open(page, id, errors, sent);
    await setUp(page, board);
    await untilMain(page, board, id, 2);
    await endTurn(board).click();

    await posed(page, board, id, 'counter');
    const before = await state(page, id);
    const life = before.state.seats[0].zones.life.length;
    const hand = before.state.seats[0].zones.hand.map((one) => one.id);
    const start = (await played(page)).length;
    await ask(board, 'counter').locator('[data-answer="no_counter"]').click();
    await expect.poll(() => sent.at(-1)).toBe('no_counter');

    // La comparaison affichée pendant le pas : les deux totaux servis, le signe, le verdict.
    await expect(result(board)).toBeVisible({ timeout: 60_000 });
    await shot(page, 'op-damage-clash');
    await settled(page, board, id);
    const { clash, step, sequence } = await clashRank(page, id);
    expect(clash).toMatchObject({ target: 's0-c00', won: true });
    const seen = (await played(page)).slice(start);
    expect(seen).toContainEqual(['clash', [String(clash.attack), String(clash.defense)], '≥', '1 damage']);
    expect(seen.filter((entry) => entry[0] === 'rebound')).toEqual([]);
    const lifeMove = step.moves.find((move) => move.kind === 'move' && move.from.zone === 'life');
    expect(lifeMove).toMatchObject({ to: { seat: 0, zone: 'hand' } });

    // Posé : la carte de Vie dans la main, de face ; la Vie d'une carte de moins, à l'écran comme au serveur.
    const after = await stateAt(page, id, sequence);
    expect(after.state.seats[0].zones.life).toHaveLength(life - 1);
    const arrived = after.state.seats[0].zones.hand.map((one) => one.id).filter((one) => !hand.includes(one));
    expect(arrived).toEqual([lifeMove.card]);
    await expect(handCard(board, lifeMove.card)).toBeVisible();
    await expect(handCard(board, lifeMove.card)).not.toHaveClass(/is-facedown/);
    await expect(board.locator('[data-half="bottom"] .op-life__n')).toHaveText(new RegExp(`^${life - 1}`));
    await expect(board.locator('[data-mid] .op-score__row[data-side="me"] .op-score__n'))
        .toHaveText(new RegExp(`^${life - 1}`));
    expect(seen.slice(seen.findIndex((entry) => entry[0] === 'clash'))).toContainEqual(['retract']);
    expect(await drawnShown(board)).toBe(false);
    await expect(board.locator('[data-mid] .op-clash')).toHaveCount(0);
    await expect.poll(() => logTexts(board)).toContain(`${HUMAN} take 1 damage`);
    await shot(page, 'op-damage-life');
    expect(errors).toEqual([]);
});

test('l’attaque ratée après un Contre : la valeur de l’attaquant rebondit, la flèche se rétracte, le Contre retombe', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 5, 'failed');
    const board = await open(page, id, errors, sent);
    await setUp(page, board);
    await untilMain(page, board, id, 2);
    await endTurn(board).click();

    // Contrer tant que la puissance servie du Leader ne dépasse pas celle de l'attaquant et qu'un Contre est offert.
    const counter = ask(board, 'counter');
    let base = null;
    for (let guard = 0; guard < 6; guard += 1) {
        await posed(page, board, id, 'counter');
        const served = await state(page, id);
        base ??= served.derived['s0-c00'].power;
        const attack = served.derived[served.state.battle.attacker].power;
        const offer = served.legalActions.find((one) => one.kind === 'counter_character');
        if (served.derived['s0-c00'].power > attack || !offer) {
            break;
        }
        await handCard(board, offer.designates[0]).dblclick();
        await expect.poll(() => sent.at(-1)).toBe(offer.id);
        await expect.poll(async () => (await state(page, id)).sequence).toBeGreaterThan(served.sequence);
    }
    await posed(page, board, id, 'counter');
    const served = await state(page, id);
    expect(served.derived['s0-c00'].power, 'le Contre a dépassé l’attaque').toBeGreaterThan(
        served.derived[served.state.battle.attacker].power);
    const start = (await played(page)).length;
    await counter.locator('[data-answer="no_counter"]').click();

    await expect(result(board)).toHaveClass(/is-losing/, { timeout: 60_000 });
    await expect.poll(async () => (await played(page)).slice(start).some((entry) => entry[0] === 'rebound'),
        { timeout: 30_000 }).toBe(true);
    await shot(page, 'op-damage-failed');
    await settled(page, board, id);
    const { clash, step, sequence } = await clashRank(page, id);
    expect(clash.won).toBe(false);
    const seen = (await played(page)).slice(start);
    const at = seen.findIndex((entry) => entry[0] === 'clash');
    expect(seen[at]).toEqual(['clash', [String(clash.attack), String(clash.defense)], '<', 'Nothing happens']);
    expect(seen.slice(at).map((entry) => entry[0])).toEqual(expect.arrayContaining(['rebound', 'retract']));
    expect(seen.findIndex((entry) => entry[0] === 'rebound')).toBeLessThan(
        seen.findIndex((entry, i) => i > at && entry[0] === 'retract'));
    expect(seen.filter((entry) => entry[0] === 'ko')).toEqual([]);
    expect(step.moves.some((move) => move.kind === 'expire'), 'le Contre tombe à la fin du combat').toBe(true);

    // La puissance du receveur revient à sa valeur, servie et affichée ; aucune carte de Vie prise.
    const after = await stateAt(page, id, sequence);
    expect(after.derived['s0-c00'].power).toBe(base);
    await expect(boardCard(board, 's0-c00').locator('.op-card__pow')).toHaveText(String(base));
    expect(after.state.seats[0].zones.life).toHaveLength(served.state.seats[0].zones.life.length);
    await expect.poll(() => logTexts(board))
        .toContain(`The attack fails (${clash.attack} against ${clash.defense})`);
    expect(errors).toEqual([]);
});

test('Ivankov bloque, le joueur ne contre pas : Ivankov est mis K.O. — le tampon, puis le Trash', async ({ page }) => {
    // Le joueur prend la liste Luffy : Emporio Ivankov est un `[Bloqueur]` sans `[En cas de KO]` ; celui de la liste Ace,
    // Blenheim, en porte un, si bien que son K.O. ouvre une demande et reste un rang `partial` (fiche, écarts).
    test.setTimeout(600_000);
    const errors = [];
    const sent = [];
    const id = await create(page, 6, 'ko', [LUFFY, ACE]);
    const board = await open(page, id, errors, sent);
    await setUp(page, board);

    // Chaque tour du joueur : Ivankov joué dès qu'il est offert, puis « End turn » — jusqu'à la demande `block`.
    const block = ask(board, 'block');
    for (let guard = 0; guard < 12; guard += 1) {
        await expect(endTurn(board).or(block).first()).toBeVisible({ timeout: 180_000 });
        const served = await state(page, id);
        if (served.awaiting?.kind === 'block') {
            break;
        }
        await expect.poll(async () => Number(await board.getAttribute('data-sequence')) === (await state(page, id)).sequence
            && await endTurn(board).isVisible(), { timeout: 60_000 }).toBe(true);
        const now = await state(page, id);
        const ivankovs = now.state.seats[0].zones.hand.filter((one) => one.card === IVANKOV).map((one) => one.id);
        const play = now.legalActions.find((one) => one.kind === 'play_card' && ivankovs.includes(one.designates[0]));
        if (play) {
            await handCard(board, play.designates[0]).click();
            await expect(ask(board, 'pay')).toBeVisible({ timeout: 30_000 });
            await page.keyboard.press('Enter');
            await expect(boardCard(board, play.designates[0])).toBeVisible({ timeout: 30_000 });
            await expect.poll(async () => Number(await board.getAttribute('data-sequence'))
                === (await state(page, id)).sequence && await endTurn(board).isVisible(), { timeout: 60_000 }).toBe(true);
        }
        const rank = Number(await board.getAttribute('data-sequence'));
        await endTurn(board).click();
        await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 60_000 })
            .toBeGreaterThan(rank);
    }
    await posed(page, board, id, 'block');
    const offered = (await state(page, id)).legalActions.find((one) => one.kind === 'block');
    const ivankov = offered.designates[0];
    await boardCard(board, ivankov).click();
    await expect.poll(() => sent.at(-1)).toBe(`block:${ivankov}`);
    await posed(page, board, id, 'counter');
    const trash = (await state(page, id)).state.seats[0].zones.trash.length;
    const start = (await played(page)).length;
    await ask(board, 'counter').locator('[data-answer="no_counter"]').click();

    await expect(boardCard(board, ivankov).locator('.op-ko')).toBeVisible({ timeout: 60_000 });
    await shot(page, 'op-damage-ko');
    await settled(page, board, id);
    const { clash, step, sequence } = await clashRank(page, id);
    expect(clash).toMatchObject({ target: ivankov, won: true });
    expect(step.partial ?? false).toBe(false);
    const seen = (await played(page)).slice(start);
    expect(seen).toContainEqual(['clash', [String(clash.attack), String(clash.defense)], '≥', 'K.O.']);
    expect(seen).toContainEqual(['ko', ivankov]);
    const after = await stateAt(page, id, sequence);
    expect(after.state.seats[0].zones.trash.map((one) => one.id)).toContain(ivankov);
    expect(after.state.seats[0].zones.trash).toHaveLength(trash + 1);
    await expect(boardCard(board, ivankov)).toHaveCount(0);
    await expect(board.locator('[data-half="bottom"] [data-zone="trash"] .op-zone__n')).toHaveText(String(trash + 1));
    await expect.poll(async () => (await logTexts(board)).some((line) => /Ivankov is K\.O\.'d$/.test(line))).toBe(true);
    expect(errors).toEqual([]);
});
