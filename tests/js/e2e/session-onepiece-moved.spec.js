/*
 * LES CARTES DÉPLACÉES PAR UN EFFET, À L'ÉCRAN (one-piece E6/4.13) — un humain (siège 0) contre un CPU, sur les listes
 * réelles du dossier `Resources/Decks/`.
 *
 * Ce qui précède le rang se joue PAR LES ROUTES (la méthode des 4.10, 4.12 et 4.20) : la politique fixe — jouer la
 * première carte offerte, attaquer le Leader adverse avec chaque attaquant offert une fois par tour, payer, refuser
 * chaque question —, rejouée à l'identique à graine égale. Les rangs viennent d'une sonde non suivie qui a joué cette
 * politique sur les graines 1 à 6, huit paires de listes (fiche 4.13, mesures) ; chaque rang est un rang imposé, non
 * `partial`, que la page ouverte au rang d'avant joue elle-même :
 *
 *   - une PIOCHE par effet : Barbe Noire contre Kaido, graine 6, rang 9 — une carte du deck à la main du joueur ;
 *   - une DÉFAUSSE du dessus du deck : Barbe Noire contre Koala, graine 3, rang 21 — trois cartes au Trash du joueur ;
 *   - une RECHERCHE : Barbe Noire contre Koala, graine 5, rang 21 — une carte du deck adverse à la main du CPU, de dos
 *     (révélée au panneau d'abord depuis la E5/4.20.1, puis du panneau à la main : E6/4.13.1) ;
 *   - un K.O. par un effet : Barbe Noire contre Koala, graine 2, rang 71 — un Personnage du joueur, le tampon « KO! » ;
 *   - des cartes REPOSÉES sous le deck : Luffy contre Ace, graine 2, rang 13 — « Bottom of deck » sur le deck du joueur ;
 *   - une carte JOUÉE par un effet depuis le Trash : Barbe Noire contre Koala, graine 6, rang 110 (le CPU).
 *
 * Le RETOUR EN MAIN et le mélange après une recherche ne se jouent dans aucune de ces parties : ils sont nommés dans
 * la fiche et tenus par les tests unitaires (`session-onepiece-moved.test.js`).
 *
 * Un observateur posé avant le chargement note ce que l'écran joue : le tampon « KO! », la marque de position du
 * deck, chaque carte neuve dessinée dans une main ou une zone pendant le pas (de face ou de dos), le panneau.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const BLACK = 'black_teach_sabotee_yp_11_08_2026';
const KAIDO = 'purple_kaido_shimomon_11_12_2026';
const KOALA = 'koala_hand_cream_11_10_2026';
const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.13-captures';
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

const DRAW = { decks: [BLACK, KAIDO], seed: 6, rank: 9 };
const MILL = { decks: [BLACK, KOALA], seed: 3, rank: 21 };
const SEARCH = { decks: [BLACK, KOALA], seed: 5, rank: 21 };
const KO = { decks: [BLACK, KOALA], seed: 2, rank: 71 };
const BOTTOM = { decks: [LUFFY, ACE], seed: 2, rank: 13 };
const FROM_TRASH = { decks: [BLACK, KOALA], seed: 6, rank: 110 };

test.setTimeout(600_000);

function observe() {
    // La barre de Symfony cachée dès le chargement : la capture n'attend pas une feuille ajoutée après coup.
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
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1 || !target) {
                    return;
                }
                if (node.classList.contains('op-ko')) {
                    note('ko', target.dataset?.id ?? null, target.closest('[data-half]')?.dataset.half ?? null);
                } else if (node.matches?.('[data-placed]')) {
                    note('placed', node.textContent, target.closest('[data-half]')?.dataset.half ?? null);
                } else if (node.classList.contains('op-side__head')) {
                    note('panel', node.querySelector('.op-side__hint')?.textContent ?? null);
                } else if (node.classList.contains('op-card') && node.classList.contains('op-anim-move')) {
                    // une carte NÉE pendant le pas (`enter`) : sa zone d'arrivée, sa face
                    note('born', target.closest('[data-hand]')?.dataset.hand ?? target.closest('[data-zone]')?.dataset.zone
                        ?? null, node.classList.contains('is-facedown') ? null : node.dataset.card ?? null);
                } else if (node.classList.contains('op-card__flag')) {
                    note('flag', target.dataset?.id ?? null);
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

async function create(page, decks, seed, label) {
    const ids = [await deckId(page, decks[0]), await deckId(page, decks[1])];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: ids[0], controller: 'human', name: `${TAG}op-moved human` },
            { deck: ids[1], controller: 'cpu', name: `${TAG}op-moved cpu` }],
        seed,
        matchId: `${TAG}op-moved ${label}`,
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

/** La page ouverte, ses erreurs de console relevées — les images refusées exceptées (4.5). */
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
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();

/** Le rang `scenario.rank` joué par la page ouverte au rang d'avant : sa projection servie, puis le plateau posé. */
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

/** Le plateau posé : un rang que la page a fini de jouer, arrêtée sur la demande servie au joueur. */
async function settled(page, board, id) {
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.awaiting?.seat === 0 && Number(await board.getAttribute('data-sequence')) === served.sequence;
    }, { timeout: 120_000 }).toBe(true);
}

test('5.1.1 piocher par un effet : la carte née sur le deck entre de face dans la main du joueur', async ({ page }) => {
    const errors = [];
    const { id, board, served } = await playRank(page, DRAW, 'draw', errors);
    const moves = served.step.moves.filter((one) => one.kind === 'move');
    expect(moves.map((one) => `${one.from.zone}>${one.to.zone}`)).toEqual(['deck>hand']);
    const number = served.state.seats[0].zones.hand.find((one) => one.id === moves[0].card).card;
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'born' && entry[1] === 'bottom'
        && entry[2] === number), { timeout: 60_000, intervals: [50] }).toBe(true);
    await shot(page, 'op-moved-draw');
    await settled(page, board, id);
    const posed = await state(page, id);
    await expect(board.locator('[data-handbar="bottom"]')).toContainText(String(posed.state.seats[0].zones.hand.length));
    expect(served.journal.some((line) => line.key === 'effect.draw' && line.sequence === DRAW.rank)).toBe(true);
    expect(errors).toEqual([]);
});

test('5.1.4 défausser du dessus du deck : trois cartes nées de dos sur le deck, retournées au Trash du joueur', async ({
    page,
}) => {
    const errors = [];
    const { id, board, served } = await playRank(page, MILL, 'mill', errors);
    const moves = served.step.moves.filter((one) => one.kind === 'move');
    expect(moves.map((one) => `${one.from.zone}>${one.to.zone}`)).toEqual(['deck>trash', 'deck>trash', 'deck>trash']);
    await expect.poll(async () => (await played(page)).filter((entry) => entry[0] === 'born' && entry[1] === 'trash')
        .length, { timeout: 60_000, intervals: [50] }).toBe(3);
    await shot(page, 'op-moved-mill');
    const born = (await played(page)).filter((entry) => entry[0] === 'born' && entry[1] === 'trash');
    expect(born.every((entry) => entry[2] === null), 'nées de dos : elles se retournent au Trash').toBe(true);
    await settled(page, board, id);
    const posed = await state(page, id);
    await expect(board.locator('[data-half="bottom"] [data-zone="trash"] .op-zone__n'))
        .toHaveText(String(posed.state.seats[0].zones.trash.length));
    expect(errors).toEqual([]);
});

test('5.1.8 une recherche du CPU : la carte révélée entre dans la main adverse, puis y est de dos', async ({ page }) => {
    const errors = [];
    const { id, board, served } = await playRank(page, SEARCH, 'search', errors);
    const moves = served.step.moves.filter((one) => one.kind === 'move');
    expect(moves.map((one) => `${one.from.seat}${one.from.zone}>${one.to.zone}`)).toEqual(['1deck>hand']);
    expect(moves[0].hidden).toBe(true);
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'born' && entry[1] === 'top'),
        { timeout: 60_000, intervals: [50] }).toBe(true);
    await shot(page, 'op-moved-search');
    // Depuis la E5/4.20.1 ce rang sert le `reveal` de sa carte, relié au `move` par son nom : la carte entre dans la
    // main DEPUIS le panneau, de face — elle est révélée à tous — et s'y retourne (E6/4.13.1).
    const shown = served.step.moves.find((one) => one.kind === 'reveal');
    expect(shown?.cards[0].card).toBe(moves[0].card);
    const born = (await played(page)).filter((entry) => entry[0] === 'born' && entry[1] === 'top');
    expect(born.map((entry) => entry[2])).toEqual([shown.cards[0].number]);
    await settled(page, board, id);
    await expect(board.locator(`[data-hand="top"] .op-card[data-card="${shown.cards[0].number}"]`)).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('5.2.1 un K.O. par un effet : le tampon « KO! » sur le Personnage du joueur, puis le Trash', async ({ page }) => {
    const errors = [];
    const { id, board, served } = await playRank(page, KO, 'ko', errors);
    const ko = served.step.moves.find((one) => one.kind === 'ko');
    expect(ko).toBeTruthy();
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'ko' && entry[1] === ko.card),
        { timeout: 60_000, intervals: [50] }).toBe(true);
    await shot(page, 'op-moved-ko');
    expect((await played(page)).find((entry) => entry[0] === 'ko')).toEqual(['ko', ko.card, 'bottom']);
    await settled(page, board, id);
    await expect(board.locator(`[data-half="bottom"] [data-zone="chars"] .op-card[data-id="${ko.card}"]`))
        .toHaveCount(0);
    expect(served.journal.some((line) => line.key === 'effect.ko' && line.sequence === KO.rank)).toBe(true);
    expect(errors).toEqual([]);
});

test('5.1.7 des cartes reposées sous le deck : le deck du joueur dit « Bottom of deck »', async ({ page }) => {
    const errors = [];
    const { id, board, served } = await playRank(page, BOTTOM, 'bottom', errors);
    const moves = served.step.moves.filter((one) => one.kind === 'move');
    expect(moves.length).toBeGreaterThan(0);
    expect(moves.every((one) => one.from.zone === 'deck' && one.to.zone === 'deck' && one.position === 'bottom'))
        .toBe(true);
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'placed'
        && entry[1] === 'Bottom of deck' && entry[2] === 'bottom'), { timeout: 60_000, intervals: [50] }).toBe(true);
    await shot(page, 'op-moved-bottom');
    expect((await played(page)).filter((entry) => entry[0] === 'placed').length, 'une seule marque par deck').toBe(1);
    await settled(page, board, id);
    expect(errors).toEqual([]);
});

test('5.2.9 une carte jouée par un effet depuis le Trash du CPU : née sur le Trash, posée, « Played this turn »', async ({
    page,
}) => {
    const errors = [];
    const { id, board, served } = await playRank(page, FROM_TRASH, 'from-trash', errors);
    const move = served.step.moves.find((one) => one.kind === 'move' && one.from.zone === 'trash');
    expect(`${move.from.seat}${move.to.zone}`).toBe('1character');
    const number = served.state.seats[1].zones.character.find((one) => one.id === move.card).card;
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'born' && entry[2] === number),
        { timeout: 60_000, intervals: [50] }).toBe(true);
    await shot(page, 'op-moved-from-trash');
    await settled(page, board, id);
    await expect(board.locator(`[data-half="top"] .op-card[data-id="${move.card}"]`)).toHaveCount(1);
    expect(await logTexts(board)).not.toEqual([]);
    expect(errors).toEqual([]);
});
