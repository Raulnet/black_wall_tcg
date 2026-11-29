/*
 * LA CARTE RÉVÉLÉE PART DE SA ZONE ET VA DU PANNEAU À LA MAIN (one-piece E6/4.13.1, ADR 0457 points 2 et 3) — un humain
 * (siège 0) contre un CPU, sur les listes réelles du dossier `Resources/Decks/`.
 *
 * Ce qui précède le rang se joue PAR LES ROUTES, avec la politique fixe de `session-onepiece-moved.spec.js` (jouer la
 * première carte offerte, attaquer le Leader adverse avec chaque attaquant offert une fois par tour, payer, refuser
 * chaque question), rejouée à l'identique à graine égale. Les rangs viennent d'une sonde non suivie qui a joué cette
 * politique sur les graines 1 à 6 de huit paires de listes (fiche 4.13.1, mesures) :
 *
 *   - le CPU CHERCHE : Barbe Noire contre Koala, graine 5, rang 54 — `OP17-080` révélée du deck du CPU, servie au
 *     joueur sous la place de main `s1-hand-02` dans le `reveal` ET dans le `move` caché qui suit ;
 *   - le JOUEUR CHERCHE : écrit si la sonde en trouve un (fiche 4.13.1, écarts) — sinon tenu par les tests unitaires
 *     (`session-onepiece-revealed.test.js`).
 *
 * Un observateur posé avant le chargement note ce que l'écran joue : le panneau « Revealed », chaque carte qui arrive
 * dans une main ou une zone pendant le pas (de face ou de dos), et chaque carte d'une main qui se retourne.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const BLACK = 'black_teach_sabotee_yp_11_08_2026';
const KOALA = 'koala_hand_cream_11_10_2026';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.13.1-captures';
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

const CPU_SEARCH = { decks: [BLACK, KOALA], seed: 5, rank: 54 };

test.setTimeout(600_000);

function observe() {
    document.addEventListener('DOMContentLoaded', () => {
        const style = document.createElement('style');
        style.textContent = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
        document.head.appendChild(style);
    });
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            if (m.type === 'attributes') {
                const turned = target.classList.contains('is-facedown') && !/\bis-facedown\b/.test(m.oldValue ?? '');
                if (turned && target.classList.contains('op-card') && target.closest('[data-hand]')) {
                    note('facedown', target.dataset.id ?? null, target.closest('[data-hand]').dataset.hand);
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1 || !target) {
                    return;
                }
                if (node.classList.contains('op-side__head')) {
                    note('panel', node.querySelector('.op-side__hint')?.textContent ?? null);
                } else if (node.classList.contains('op-card') && node.classList.contains('op-anim-move')) {
                    // une carte qui ARRIVE pendant le pas : sa zone d'arrivée (le panneau : `null`), sa face
                    note('born', target.closest('[data-hand]')?.dataset.hand ?? target.closest('[data-zone]')?.dataset.zone
                        ?? null, node.classList.contains('is-facedown') ? null : node.dataset.card ?? null,
                    node.dataset.id ?? null);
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

async function create(page, decks, seed, label) {
    const ids = [await deckId(page, decks[0]), await deckId(page, decks[1])];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: ids[0], controller: 'human', name: `${TAG}op-revealed human` },
            { deck: ids[1], controller: 'cpu', name: `${TAG}op-revealed cpu` }],
        seed,
        matchId: `${TAG}op-revealed ${label}`,
    });

    return created.sessionId;
}

function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

/** La politique de la sonde : la première carte offerte, une attaque par attaquant et par tour, payer, refuser. */
function answerOf(projection, attacked) {
    const { awaiting: asked, legalActions: acts } = projection;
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
    if (asked.kind === 'discard_character') {
        return acts.find((one) => one.kind === 'discard_character').id;
    }

    return DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean)?.id
        ?? acts[0]?.id ?? inOrder(projection);
}

/** La partie jouée par les routes, avec la politique fixe, jusqu'au rang `until` ; il n'attend pas le joueur. */
async function drive(page, id, until) {
    let attacked = new Set();
    let turn = null;
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        if (projection.sequence === until) {
            expect(projection.awaiting?.seat, 'le rang d’avant n’attend pas le joueur : la page joue le suivant')
                .not.toBe(0);

            return projection;
        }
        if (projection.state.turn !== turn) {
            attacked = new Set();
            turn = projection.state.turn;
        }
        if (projection.awaiting?.seat !== 0) {
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence,
            actionId: answerOf(projection, attacked) });
    }
    throw new Error('the rank never came');
}

async function open(page, id, errors) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const played = (page) => page.evaluate(() => window.__played);
const state = async (page, id, sequence) => (await api(page, 'get',
    `/api/sessions/${id}/state${sequence ? `?sequence=${sequence}` : ''}`)).projection;

async function playRank(page, scenario, label, errors) {
    const id = await create(page, scenario.decks, scenario.seed, label);
    await drive(page, id, scenario.rank - 1);
    const board = await open(page, id, errors);
    await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 120_000 })
        .toBeGreaterThanOrEqual(scenario.rank);
    const served = await state(page, id, scenario.rank);
    expect(served.step.partial ?? false, 'un rang servi en entier').toBe(false);

    return { id, board, served };
}

async function settled(page, board, id) {
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.awaiting?.seat === 0 && Number(await board.getAttribute('data-sequence')) === served.sequence;
    }, { timeout: 120_000 }).toBe(true);
}

test('5.1.8 le CPU cherche : la carte révélée part de son deck, va du panneau à sa main et s’y retourne', async ({
    page,
}) => {
    const errors = [];
    const { id, board, served } = await playRank(page, CPU_SEARCH, 'cpu-search', errors);
    const shown = served.step.moves.find((one) => one.kind === 'reveal');
    const move = served.step.moves.find((one) => one.kind === 'move');
    // Le contrat servi (E5/4.20.1) : la zone de départ, et le MÊME nom de carte dans le `reveal` et le `move` caché.
    expect(shown.from).toEqual({ seat: 1, zone: 'deck' });
    expect([move.card, move.hidden, move.from.zone, move.to.zone]).toEqual([shown.cards[0].card, true, 'deck', 'hand']);
    const { card: name, number } = shown.cards[0];
    // La carte tenue au panneau « Revealed » : la capture part dès que le panneau est réécrit.
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'panel' && entry[1] === 'Revealed'),
        { timeout: 60_000, intervals: [20] }).toBe(true);
    await shot(page, 'op-revealed-cpu-panel');
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'facedown' && entry[1] === name),
        { timeout: 60_000, intervals: [50] }).toBe(true);
    await shot(page, 'op-revealed-cpu-search');
    const seen = await played(page);
    expect(seen.some((entry) => entry[0] === 'panel' && entry[1] === 'Revealed')).toBe(true);
    const born = seen.filter((entry) => entry[0] === 'born');
    // Née sur le deck, montrée au panneau (zone `null`), puis la MÊME carte, de face, entrée dans la main du CPU :
    // aucune carte née de dos depuis le deck, donc aucune pioche d'une carte rendue au deck.
    expect(born.filter((entry) => entry[3] === name).map((entry) => [entry[1], entry[2]]))
        .toEqual([[null, number], ['top', number]]);
    expect(born.some((entry) => entry[1] === 'top' && entry[2] === null), 'aucune pioche de dos').toBe(false);
    await settled(page, board, id);
    const posed = await state(page, id);
    await expect(board.locator('[data-handbar="top"]')).toContainText(String(posed.state.seats[1].zones.hand.length));
    await expect(board.locator(`[data-hand="top"] .op-card[data-card="${number}"]`)).toHaveCount(0);
    expect(errors).toEqual([]);
});
