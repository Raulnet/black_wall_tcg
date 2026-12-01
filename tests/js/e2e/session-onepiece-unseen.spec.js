/*
 * UNE CANDIDATE QUE L'ÉCRAN NE DESSINE PAS EST POSÉE DE DOS ET DÉSIGNÉE (one-piece E6/4.17.2, ADR 0485 point 2) —
 * humain (siège 0) contre CPU, sur des parties réelles.
 *
 * Ce qui précède la demande se joue PAR LES ROUTES, avec la politique de la sonde du relevé (fiche 4.17.2) : jouer
 * chaque carte offerte une fois, attaquer le Leader adverse une fois par attaquant et par tour, accepter chaque effet,
 * désigner la première cible offerte ; sans `legalActions`, la réponse vient d'`arrangements` seul (jamais de
 * `state.resolution.current.designated`), une réponse refusée ne se renvoie pas, deux refus au même rang échouent.
 * Les rangs se trouvent PAR LEUR CONTENU (la carte qui demande, une candidate absente de toute zone dessinée), les
 * graines sont figées :
 *
 *   - Robin contre Barbe Noire, graine 2 : `EB05-010` (le Leader), après le K.O. d'un Personnage, « add up to 1 card
 *     from the top of your deck to the top of your Life cards » — désignée ;
 *   - Robin contre Barbe Noire, graine 1 : `EB05-055`, la même phrase — refusée à Échap ;
 *   - Kaido contre Robin, graine 1 : `OP17-073`, « add up to 1 DON!! card as active from your DON!! deck » — désignée ;
 *   - Koala contre Robin, graine 2 : `OP17-081`, « Add up to 1 Character card … from your trash to your hand » — deux
 *     cartes de sa Défausse, posées de face, l'une désignée.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const BLACK = 'black_teach_sabotee_yp_11_08_2026';
const KAIDO = 'purple_kaido_shimomon_11_12_2026';
const KOALA = 'koala_hand_cream_11_10_2026';
const ROBIN = 'robin_dalen_11_12_2026';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.17.2-captures';
const ACCEPT = ['pay_cost', 'choose_target', 'apply_effect', 'choose_option', 'choose_value', 'reveal_trigger',
    'resolve_first', 'no_block', 'no_counter', 'keep_hand', 'play_first', 'decline_replacement', 'discard_character'];
const DRAWN = ['leader', 'stage', 'character'];

test.setTimeout(900_000);

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);

    return response.json();
};

const ok = async (page, method, url, data) => {
    const body = await api(page, method, url, data);
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

/** Où une identité est servie au joueur : `{seat, zone, number}`, une DON!! `{zone: 'don:…'}`, `null` nulle part. */
function whereIs(projection, id) {
    for (const [position, seat] of projection.state.seats.entries()) {
        for (const [zone, list] of Object.entries(seat.zones ?? {})) {
            const one = Array.isArray(list) ? list.find((card) => card?.id === id) : null;
            if (one) {
                return { seat: position, zone, number: one.card ?? null };
            }
        }
        const don = (seat.don ?? []).find((one) => one?.id === id);
        if (don) {
            return { seat: position, zone: `don:${don.state}`, number: null };
        }
    }

    return null;
}

/** Une candidate que le plateau dessine : le terrain des deux sièges, la main et les cartes regardées du joueur. */
function drawn(where) {
    return where !== null && where.number !== null
        && (DRAWN.includes(where.zone) || (where.seat === 0 && ['hand', 'deck'].includes(where.zone)));
}

const candidates = (projection) => [...new Set([
    ...(projection.legalActions ?? []).flatMap((one) => one.designates ?? []),
    ...(projection.arrangements ?? []).flatMap((one) => one.candidates ?? []),
])];

function sourceNumber(projection) {
    const id = projection.awaiting?.source?.card ?? null;

    return id === null ? null : whereIs(projection, id)?.number ?? null;
}

/** La demande `target` de la carte `number` au joueur, dont une candidate n'est dessinée nulle part. */
const unseenBy = (number) => (projection) => projection.awaiting?.seat === 0 && projection.awaiting.kind === 'target'
    && sourceNumber(projection) === number && candidates(projection).some((id) => !drawn(whereIs(projection, id)));

/** Les réponses de la politique, dans l'ordre, celles déjà jouées ou refusées ce tour retirées. */
function answers(projection, attacked, used) {
    const { awaiting: asked, legalActions: acts = [], arrangements: arranged = [] } = projection;
    const list = [];
    if (asked.kind === 'main') {
        list.push(...acts.filter((one) => one.kind === 'play_card').map((one) => one.id));
        list.push(...acts.filter((one) => one.kind === 'declare_attack' && !attacked.has(one.designates[0]))
            .map((one) => one.id));
        list.push(acts.find((one) => one.kind === 'end_main_phase')?.id);
    } else if (asked.kind === 'attack_target') {
        const leader = projection.state.seats[1].zones.leader[0].id;
        list.push((acts.find((one) => one.designates?.[0] === leader) ?? acts[0])?.id);
    } else {
        ACCEPT.forEach((kind) => list.push(...acts.filter((one) => one.kind === kind).map((one) => one.id)));
        list.push(...acts.map((one) => one.id));
        for (const one of arranged) {
            const ids = one.candidates.slice(0, one.sizes[0]).join(',');
            if (one.kind === 'choose_target') {
                list.push(`choose_target:${ids}`);
            } else if (one.kind === 'place_in_order') {
                list.push(`place_in_order:${ids}${one.sides ? '=0' : ''}`);
            }
        }
    }

    return list.filter((id) => id && !used.has(id));
}

async function create(page, decks, seed, label) {
    const ids = [await deckId(page, decks[0]), await deckId(page, decks[1])];
    const created = await ok(page, 'post', '/api/sessions', {
        seats: [{ deck: ids[0], controller: 'human', name: `${TAG}op-unseen human` },
            { deck: ids[1], controller: 'cpu', name: `${TAG}op-unseen cpu` }],
        seed,
        matchId: `${TAG}op-unseen ${label}`,
    });

    return created.sessionId;
}

async function drive(page, id, until) {
    let attacked = new Set();
    let used = new Set();
    let turn = null;
    let refused = null;
    for (let guard = 0; guard < 4000; guard += 1) {
        const { projection } = await ok(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        if (until(projection)) {
            return projection;
        }
        if (projection.state.turn !== turn) {
            attacked = new Set();
            used = new Set();
            turn = projection.state.turn;
        }
        if (projection.awaiting?.seat !== 0) {
            expect(projection.advance).toBe(true);
            await ok(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        const [answer] = answers(projection, attacked, used);
        expect(answer, JSON.stringify(projection.awaiting)).toBeTruthy();
        const body = await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence,
            actionId: answer });
        if (!body.success) {
            // Une réponse refusée ne se renvoie pas ; deux refus de suite au même rang échouent bruyamment (5.3).
            expect(refused, `${answer} refused twice at ${projection.sequence}`).not.toBe(projection.sequence);
            refused = projection.sequence;
            used.add(answer);
            continue;
        }
        refused = null;
        const played = (projection.legalActions ?? []).find((one) => one.id === answer);
        if (played?.kind === 'declare_attack') {
            attacked.add(played.designates[0]);
        } else if (projection.awaiting.kind === 'main') {
            used.add(answer);
        }
    }
    throw new Error('the request never came');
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
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const state = async (page, id) => (await ok(page, 'get', `/api/sessions/${id}/state`)).projection;
const rankOf = async (board) => Number(await board.getAttribute('data-sequence'));
const veilOf = (board) => board.locator('.op-look-veil');
const unseenCard = (veil, id) => veil.locator(`.op-look__item .op-card[data-id="${id}"]`);
const lifeOf = (projection) => projection.state.seats[0].zones.life.length;

/**
 * La fenêtre posée sur la demande servie : une carte par candidate, de dos (`face` : `back`, `don`) ou de face (`null`),
 * le refus servi à son bouton.
 */
async function posed(page, board, before, face) {
    const veil = veilOf(board);
    await expect(veil).toBeVisible({ timeout: 90_000 });
    expect(await rankOf(board)).toBe(before.sequence);
    const offered = before.legalActions.filter((one) => one.kind === 'choose_target').map((one) => one.designates[0]);
    const [candidate] = offered;
    // La Demande dit de répondre dans la fenêtre — plus « Your decision: target » sans bouton.
    await expect(board.locator('[data-ask] [data-ask-kind="target"] .op-side__q')).toHaveText('Answer in the window');
    await expect(veil.locator('.op-modal__title')).toHaveText('Cards not on the board');
    await expect(veil.locator('.op-modal__lead')).toHaveText(before.awaiting.source.text);
    await expect(veil.locator('.op-look__zone[data-zone="unseen"] .op-look__tag')).toHaveText('Offered');
    // Les candidates, dans l'ordre servi, et elles seules.
    await expect(veil.locator('.op-look__item .op-card')).toHaveCount(offered.length);
    expect(await veil.locator('.op-look__item .op-card').evaluateAll((nodes) => nodes.map((node) => node.dataset.id)))
        .toEqual(offered);
    const card = unseenCard(veil, candidate);
    if (face === null) {
        // Une carte servie de face (sa Défausse) : sa face, son numéro servi.
        await expect(card).not.toHaveClass(/is-facedown/);
        await expect(card).toHaveAttribute('data-card', whereIs(before, candidate).number);
    } else {
        // De dos : l'identifiant servi, aucune face, la classe de dos rendue après le rangement d'`OpLook`.
        await expect(card).toHaveClass(/is-facedown/);
        await expect(card).toHaveClass(face === 'don' ? /op-card--don/ : /op-card/);
        await expect(card).not.toHaveAttribute('data-card', /./);
    }
    // Le refus servi a son bouton, à côté de « Confirm ».
    await expect(veil.locator('[data-act="nothing"]')).toHaveText(/Choose nothing/);
    await expect(veil.locator('[data-act="ok"]')).toBeEnabled({ timeout: 30_000 });

    return { veil, candidate, offered };
}

test('`EB05-010` : la carte du dessus du deck, posée de dos, désignée — l’identifiant servi envoyé', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [ROBIN, BLACK], 2, 'top');
    const before = await drive(page, id, unseenBy('EB05-010'));
    expect(before.awaiting.verb).toBe('add');
    expect(before.arrangements).toEqual([]);
    const board = await open(page, id, errors, sent);
    const { veil, candidate } = await posed(page, board, before, 'back');
    expect(whereIs(before, candidate)).toBeNull();
    await shot(page, 'op-unseen-top');
    await veil.locator('.op-look__item').locator('[data-to="chosen"]').click();
    await expect(veil.locator('[data-count="chosen"]')).toHaveText('1 / 1');
    await shot(page, 'op-unseen-top-chosen');
    const rank = await rankOf(board);
    await veil.locator('[data-act="ok"]').click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual([`choose_target:${candidate}`]);
    await expect(veil).toHaveCount(0, { timeout: 30_000 });
    // Le serveur a jugé la réponse : une carte de plus dans la Vie du joueur.
    await expect.poll(async () => lifeOf(await state(page, id))).toBe(lifeOf(before) + 1);
    expect(errors).toEqual([]);
});

test('`EB05-055` : la même demande refusée à Échap — « Choose nothing » envoyé', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [ROBIN, BLACK], 1, 'refuse');
    const before = await drive(page, id, unseenBy('EB05-055'));
    const board = await open(page, id, errors, sent);
    const { veil } = await posed(page, board, before, 'back');
    const rank = await rankOf(board);
    await veil.locator('.op-look__item').focus();
    await page.keyboard.press('Escape');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual(['choose_nothing']);
    await expect(veil).toHaveCount(0, { timeout: 30_000 });
    expect(lifeOf(await state(page, id))).toBe(lifeOf(before));
    expect(errors).toEqual([]);
});

test('`OP17-073` : une DON!! du deck DON!!, posée de dos, désignée — l’identifiant servi envoyé', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KAIDO, ROBIN], 1, 'don');
    const before = await drive(page, id, unseenBy('OP17-073'));
    const board = await open(page, id, errors, sent);
    const { veil, candidate } = await posed(page, board, before, 'don');
    expect(whereIs(before, candidate)).toEqual({ seat: 0, zone: 'don:deck', number: null });
    await shot(page, 'op-unseen-don');
    const active = (projection) => projection.state.seats[0].don.filter((one) => one.state === 'active').length;
    await veil.locator('.op-look__item').focus();
    await page.keyboard.press('c');
    await expect(veil.locator('[data-count="chosen"]')).toHaveText('1 / 1');
    const rank = await rankOf(board);
    await page.keyboard.press('Enter');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual([`choose_target:${candidate}`]);
    await expect(veil).toHaveCount(0, { timeout: 30_000 });
    await expect.poll(async () => active(await state(page, id))).toBe(active(before) + 1);
    expect(errors).toEqual([]);
});

test('`OP17-081` : deux cartes de sa Défausse posées de face, la seconde désignée — l’identifiant servi envoyé', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, [KOALA, ROBIN], 2, 'trash');
    const before = await drive(page, id, unseenBy('OP17-081'));
    expect(before.awaiting.verb).toBe('add');
    const board = await open(page, id, errors, sent);
    const { veil, offered } = await posed(page, board, before, null);
    expect(offered.map((one) => whereIs(before, one).zone)).toEqual(offered.map(() => 'trash'));
    const kept = offered[1];
    await unseenCard(veil, kept).locator('xpath=..').locator('[data-to="chosen"]').click();
    await expect(veil.locator('[data-count="chosen"]')).toHaveText('1 / 1');
    await shot(page, 'op-unseen-trash');
    const rank = await rankOf(board);
    await veil.locator('[data-act="ok"]').click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(rank);
    expect(sent).toEqual([`choose_target:${kept}`]);
    await expect(veil).toHaveCount(0, { timeout: 30_000 });
    await expect.poll(async () => (await state(page, id)).state.seats[0].zones.hand.map((one) => one.id))
        .toContain(kept);
    expect(errors).toEqual([]);
});
