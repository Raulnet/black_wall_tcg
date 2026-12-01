/*
 * LES VALEURS, LES MARQUES ET LES DURÉES, À L'ÉCRAN (one-piece E6/4.14) — un humain (siège 0) contre un CPU, sur les
 * listes réelles du dossier `Resources/Decks/`.
 *
 * Ce qui précède le rang se joue PAR LES ROUTES (la méthode des 4.10, 4.12, 4.13 et 4.20), par une politique fixe
 * rejouée à l'identique à graine égale : jouer la première carte offerte, activer chaque effet offert une fois par
 * tour, attaquer le Leader adverse avec chaque attaquant offert une fois par tour, payer, accepter chaque effet, ne
 * pas bloquer ni contrer — un geste refusé (un paiement que les routes ne servent pas) est retiré, puis refusé. Les
 * rangs viennent d'une sonde non suivie qui a joué cette politique sur les graines 1 à 6, huit paires de listes (fiche
 * 4.14, mesures) ; la page ouverte au rang d'avant joue elle-même le rang nommé :
 *
 *   - une PUISSANCE −2000 « ce tour » posée par le CPU sur une carte qui imprime sa puissance : Barbe Noire contre
 *     Kaido, graine 2 (la politique des 4.10 à 4.13, `decline`), retombée à la fin du tour — la graine 3 ne la sert
 *     plus que sur Doc Q (`OP09-090`, puissance « - », fiche E6/4.18.2) ;
 *   - un COÛT −3 « ce tour » sur un Personnage adverse : Barbe Noire contre Kaido, graine 4 ;
 *   - une INTERDICTION d'attaquer posée par le CPU : Barbe Noire contre Robin, graine 3 (Kaido contre Robin, graine 1,
 *     se termine avant elle depuis la E5/4.24.1, et les graines 2 à 9 aussi — fiche E6/4.18.2) ;
 *   - les `[Jouée]` du CPU ANNULÉS, une marque sur un joueur : Barbe Noire contre Kaido, graine 2 ;
 *   - un `[Une fois par tour]` UTILISÉ par le CPU : Kaido contre Koala, graine 2 (Barbe Noire contre Koala n'en sert
 *     plus sur les graines 1 à 6).
 *
 * Aucun scénario ne fige plus de numéro : la puissance, figée aux rangs 185 et 191 jusqu'à la E5/4.24.1 (le CPU qui
 * refuse de payer pendant les cartes d'un coût joue une autre partie, fiche E6/4.18.2), est trouvée comme les quatre
 * autres — une première partie, conduite par les routes, TROUVE le rang par son contenu (le premier pas qui sert ce
 * mouvement — et, pour le coût, le premier qui sert son `expire`), puis une seconde partie de même graine, rejouée à
 * l'identique, est conduite jusqu'au rang d'avant et la page joue le rang trouvé. Les rangs figés de la 4.14 (88 et
 * 105, 102, 123, 107) ont cessé de venir à la E5/4.24 (`66289a26`) : le coût d'une activation, refusé jusque-là
 * (`payment_not_served`), se paie, et la politique joue une autre partie dès le tour 1 — jusqu'à une demande servie en
 * arrangements seuls, qu'elle range désormais (`arranged`).
 *
 * Un MOT-CLEF gagné ne se joue dans aucune des parties sondées : il est tenu par les tests unitaires
 * (`session-onepiece-values.test.js`), comme `can`, une carte annulée et une puissance fixée.
 *
 * Un observateur posé avant le chargement note ce que l'écran joue : chaque étiquette posée sur une carte ou un
 * joueur (`data-mark-key`), chaque durée écrite sur une carte (`data-until`), chaque écart qui s'envole
 * (`.op-delta`), chaque ligne de calcul du panneau. Puis la page RECHARGÉE au même rang (`?sequence=`, le rendu direct)
 * pose les mêmes étiquettes.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.14-captures';
const ACCEPT = ['pay_cost', 'choose_target', 'apply_effect', 'choose_option', 'choose_value', 'reveal_trigger',
    'resolve_first', 'no_block', 'no_counter', 'keep_hand', 'play_first', 'decline_replacement', 'discard_character'];
const BLACK = 'black_teach_sabotee_yp_11_08_2026';
const KAIDO = 'purple_kaido_shimomon_11_12_2026';
const KOALA = 'koala_hand_cream_11_10_2026';
const ROBIN = 'robin_dalen_11_12_2026';

// Les cartes des listes dont le corpus n'imprime pas de puissance (« - », `power: null`) : la puce n'a rien à quoi se
// comparer, la question de la puissance non imprimée est ouverte (E5/3.1 `#la-puissance-non-imprimee`).
const UNPRINTED_POWER = ['OP09-089', 'OP09-090', 'OP09-106', 'EB05-056', 'EB05-057', 'OP16-034', 'OP16-049'];
const numberIn = (projection, id) => projection.state.seats.flatMap((seat) => Object.values(seat.zones)
    .filter(Array.isArray).flat()).find((one) => one?.id === id)?.card ?? null;
const POWER = { decks: [BLACK, KAIDO], seed: 2, policy: 'decline',
    // `projection` : le rang qui sert le mouvement — la carte baissée a une puissance imprimée (fiche E6/4.18.2).
    at: (move, projection) => move.kind === 'power' && move.amount === -2000 && move.until === 'this_turn'
        && move.seat === 1 && !UNPRINTED_POWER.includes(numberIn(projection, move.card)),
    ends: (move, power) => move.kind === 'expire' && move.modifies === 'power' && move.cards?.includes(power.card) };
// `at` : le mouvement que le rang cherché sert ; `ends` : celui qui le fait retomber (son `expire`).
const COST = { decks: [BLACK, KAIDO], seed: 4, policy: 'accept',
    at: (move) => move.kind === 'cost' && move.amount === -3 && move.until === 'this_turn'
        && move.card?.startsWith('s1-'),
    ends: (move, cost) => move.kind === 'expire' && move.modifies === 'cost' && move.cards?.includes(cost.card) };
const CANNOT = { decks: [BLACK, ROBIN], seed: 3, policy: 'accept',
    at: (move) => move.kind === 'mark' && move.modifies === 'cannot' && move.name === 'attack' && move.seat === 1 };
const NEGATE = { decks: [BLACK, KAIDO], seed: 2, policy: 'accept',
    at: (move) => move.kind === 'mark' && move.modifies === 'negate' && move.name === 'on_play' && move.player === 1 };
const ONCE = { decks: [KAIDO, KOALA], seed: 2, policy: 'accept',
    at: (move) => move.kind === 'mark' && move.modifies === 'once_per_turn' && move.seat === 1 };
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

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
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1 || !target || !document.querySelector('[data-op-board]')?.dataset.sequence) {
                    return;
                }
                const half = target.closest('[data-half]')?.dataset.half ?? null;
                if (node.matches?.('.op-card__flag[data-mark-key]') && node.classList.contains('op-anim-badge-in')) {
                    note('mark', target.dataset?.id ?? null, node.dataset.markKey, node.textContent);
                } else if (node.matches?.('[data-player-mark]') && node.classList.contains('op-anim-badge-in')) {
                    note('player', half, node.dataset.markKey, node.textContent);
                } else if (node.matches?.('[data-until]') && node.classList.contains('op-anim-badge-in')) {
                    note('until', target.dataset?.id ?? null, node.textContent);
                } else if (node.classList?.contains('op-delta')) {
                    note('delta', target.closest('.op-card')?.dataset.id ?? null, node.textContent);
                } else if (node.classList?.contains('op-side__calc')) {
                    note('calc', node.textContent);
                }
            });
            if (m.type === 'attributes' && m.attributeName === 'class' && target?.classList.contains('op-anim-badge-out')
                && target.dataset.markKey) {
                note('unmark', target.closest('.op-card')?.dataset.id ?? null, target.dataset.markKey);
            }
        }
    }).observe(document, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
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
        seats: [{ deck: ids[0], controller: 'human', name: `${TAG}op-values human` },
            { deck: ids[1], controller: 'cpu', name: `${TAG}op-values cpu` }],
        seed,
        matchId: `${TAG}op-values ${label}`,
    });

    return created.sessionId;
}

function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

/**
 * Une demande servie en arrangements seuls (`legalActions` vide, E6/4.17) : un rangement du reste, ou plusieurs cibles
 * — les N premiers candidats dans l'ordre servi, la méthode des specs `-look` et `-activate`.
 */
function arranged(projection) {
    const one = (projection.arrangements ?? []).find((it) => ['place_in_order', 'choose_target'].includes(it.kind));
    if (!one) {
        return null;
    }
    const side = one.kind === 'place_in_order' && one.sides ? '=0' : '';

    return `${one.kind}:${one.candidates.slice(0, one.sizes[0]).join(',')}${side}`;
}

/**
 * La politique de la sonde ; `used` porte les attaquants, les effets activés ce tour et les gestes refusés. `decline`
 * est celle des 4.10 à 4.13 (aucun effet activé, chaque question refusée), `accept` celle de cette fiche.
 */
function answerOf(projection, used, policy) {
    const { awaiting: asked, legalActions: acts } = projection;
    if (policy === 'decline' && !['main', 'attack_target', 'pay', 'discard_character'].includes(asked.kind)) {
        return DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean)?.id
            ?? acts[0]?.id ?? inOrder(projection) ?? arranged(projection);
    }
    if (policy === 'decline' && ['pay', 'discard_character'].includes(asked.kind)) {
        return asked.kind === 'pay' ? 'pay_cost' : acts.find((one) => one.kind === 'discard_character').id;
    }
    if (asked.kind === 'main') {
        const play = acts.find((one) => one.kind === 'play_card');
        const act = policy === 'accept'
            ? acts.find((one) => one.kind === 'activate_effect' && !used.has(one.id)) : null;
        const attack = acts.find((one) => one.kind === 'declare_attack' && !used.has(one.designates[0]));
        if (play) {
            return play.id;
        }
        if (act) {
            used.add(act.id);

            return act.id;
        }
        if (attack) {
            used.add(attack.designates[0]);

            return attack.id;
        }

        return acts.find((one) => one.kind === 'end_main_phase').id;
    }
    if (asked.kind === 'attack_target') {
        const leader = projection.state.seats[1].zones.leader[0].id;

        return (acts.find((one) => one.designates?.[0] === leader) ?? acts[0]).id;
    }

    return ACCEPT.map((kind) => acts.find((one) => one.kind === kind && !used.has(one.id))).find(Boolean)?.id
        ?? DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean)?.id
        ?? acts[0]?.id ?? inOrder(projection) ?? arranged(projection);
}

/**
 * La partie jouée par les routes, avec la politique fixe, jusqu'au rang `until` (ou au premier rang dont la projection
 * vérifie `until`) ; il n'attend pas le joueur au rang `until`.
 */
async function drive(page, id, until, policy) {
    let used = new Set();
    let turn = null;
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        if (typeof until === 'function' && until(projection)) {
            return projection;
        }
        if (projection.sequence === until) {
            expect(projection.awaiting?.seat, 'le rang d’avant n’attend pas le joueur : la page joue le suivant')
                .not.toBe(0);

            return projection;
        }
        if (projection.state.turn !== turn) {
            used = new Set();
            turn = projection.state.turn;
        }
        if (projection.awaiting?.seat !== 0) {
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        const actionId = answerOf(projection, used, policy);
        const response = await page.request.post(`/api/sessions/${id}/action`,
            { data: { seq: projection.sequence, actionId } });
        const body = await response.json();
        if (!body.success) {
            // Un geste refusé (un paiement que les routes ne servent pas encore) : retiré, la politique repasse.
            used.add(actionId);
        }
    }
    throw new Error('the rank never came');
}

/** La page ouverte, ses erreurs de console relevées — les images refusées exceptées (4.5). */
async function open(page, id, errors, sequence = null) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}${sequence ? `?sequence=${sequence}` : ''}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const played = (page) => page.evaluate(() => window.__played);
const state = async (page, id, sequence) => (await api(page, 'get',
    `/api/sessions/${id}/state${sequence ? `?sequence=${sequence}` : ''}`)).projection;

/**
 * Les rangs d'un scénario TROUVÉS par leur contenu sur une première partie de sa graine : `rank`, le premier pas qui
 * sert un mouvement vérifiant `at`, et — si le scénario a un `ends` — `fall`, le premier pas suivant qui sert le
 * mouvement qui le fait retomber. La politique étant rejouée à l'identique à graine égale, une seconde partie les sert
 * aux mêmes rangs.
 */
async function survey(page, scenario, label) {
    const id = await create(page, scenario.decks, scenario.seed, `${label} survey`);
    const serves = (test) => (projection) => (projection.step?.moves ?? []).some(test);
    const found = await drive(page, id, (projection) => (projection.step?.moves ?? [])
        .some((move) => scenario.at(move, projection)), scenario.policy);
    if (!scenario.ends) {
        return { ...scenario, rank: found.sequence };
    }
    const hit = found.step.moves.find((move) => scenario.at(move, found));
    const ended = await drive(page, id, serves((move) => scenario.ends(move, hit)), scenario.policy);

    return { ...scenario, rank: found.sequence, fall: ended.sequence };
}

/** Le rang `scenario.rank` joué par la page ouverte au rang d'avant : sa projection servie, puis le plateau posé. */
async function playRank(page, scenario, label, errors) {
    const id = await create(page, scenario.decks, scenario.seed, label);
    await drive(page, id, scenario.rank - 1, scenario.policy);
    const board = await open(page, id, errors);
    await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 120_000 })
        .toBeGreaterThanOrEqual(scenario.rank);
    const served = await state(page, id, scenario.rank);

    return { id, board, served };
}

/** Le rendu direct d'un rang : la page rechargée à `?sequence=`, ses étiquettes posées sans animation. */
async function direct(page, id, sequence, errors) {
    const board = await open(page, id, errors, sequence);
    await expect(board).toHaveAttribute('data-sequence', String(sequence), { timeout: 60_000 });

    return board;
}

/**
 * Le rang `rank` joué par une page vivante : celle qui est ouverte s'il l'atteint d'elle-même, sinon — elle s'est
 * arrêtée sur une demande au joueur — la partie est conduite par les routes jusqu'au rang d'avant et la page rouverte.
 */
async function reach(page, board, id, rank, policy, errors) {
    const shown = async () => Number(await board.getAttribute('data-sequence'));
    const stopped = async () => {
        const served = await state(page, id);

        return served.awaiting?.seat === 0 && await shown() === served.sequence;
    };
    await expect.poll(async () => await shown() >= rank || await stopped(), { timeout: 180_000 }).toBe(true);
    if (await shown() >= rank) {
        return board;
    }
    await page.goto('about:blank');
    await drive(page, id, rank - 1, policy);
    const next = await open(page, id, errors);
    await expect.poll(async () => Number(await next.getAttribute('data-sequence')), { timeout: 120_000 })
        .toBeGreaterThanOrEqual(rank);

    return next;
}

/** Le premier rang après `from` dont la projection vérifie `test` : relu s'il est déjà écrit, conduit sinon. */
async function findRank(page, id, from, test, policy) {
    await page.goto('about:blank');
    const now = (await state(page, id)).sequence;
    for (let sequence = from + 1; sequence <= now; sequence += 1) {
        const served = await state(page, id, sequence);
        if (test(served)) {
            return served;
        }
    }

    return drive(page, id, test, policy);
}

const card = (board, id) => board.locator(`.op-card[data-id="${id}"]`).first();


const marks = async (page, kind) => (await played(page)).filter((entry) => entry[0] === kind);

/** Le rang servi, son mouvement du genre `kind`. */
const moveOf = (served, kind) => served.step.moves.find((one) => one.kind === kind);

test('5.2.10 une puissance −2000 « ce tour » : la puce baisse, l’écart s’envole, la durée au panneau ; elle retombe à la fin du tour',
    async ({ page }) => {
        test.setTimeout(1_200_000);
        const errors = [];
        const scenario = await survey(page, POWER, 'power');
        const { id, board, served } = await playRank(page, scenario, 'power', errors);
        const power = served.step.moves.find((move) => scenario.at(move, served));
        expect([power.amount, power.until]).toEqual([-2000, 'this_turn']);
        await expect.poll(async () => (await marks(page, 'delta')).some((entry) => entry[1] === power.card
            && entry[2] === '−2000'), { timeout: 60_000, intervals: [50] }).toBe(true);
        expect((await marks(page, 'calc')).some((entry) => /−2000 · this turn$/.test(entry[1]))).toBe(true);
        await shot(page, 'op-values-power');
        // La fin du tour : la page joue l'`expire`, la puissance remonte de l'écart.
        await reach(page, board, id, scenario.fall, scenario.policy, errors);
        const end = await state(page, id, scenario.fall);
        expect(moveOf(end, 'expire')).toMatchObject({ modifies: 'power', cards: [power.card] });
        await expect.poll(async () => (await marks(page, 'delta')).some((entry) => entry[1] === power.card
            && entry[2] === '+2000'), { timeout: 60_000, intervals: [50] }).toBe(true);
        await shot(page, 'op-values-power-fall');
        // Le rendu direct du rang de la puissance posée : la même puce, « en baisse », sans animation.
        const again = await direct(page, id, scenario.rank, errors);
        await expect(card(again, power.card).locator('.op-card__pow'))
            .toHaveText(String(served.derived[power.card].power));
        await expect(card(again, power.card).locator('.op-card__pow')).toHaveClass(/is-down/);
        const later = await direct(page, id, scenario.fall, errors);
        await expect(card(later, power.card).locator('.op-card__pow')).not.toHaveClass(/is-down/);
        expect(errors).toEqual([]);
    });

test('2.9 et 5.2.12 un coût −3 « ce tour » sur un Personnage adverse : « Cost N » sur la carte, puis il retombe',
    async ({ page }) => {
        test.setTimeout(1_200_000);
        const errors = [];
        const scenario = await survey(page, COST, 'cost');
        const { id, board, served } = await playRank(page, scenario, 'cost', errors);
        const cost = served.step.moves.find(scenario.at);
        expect([cost.amount, cost.until]).toEqual([-3, 'this_turn']);
        await expect.poll(async () => (await marks(page, 'calc')).some((entry) => /Cost −3 · this turn$/
            .test(entry[1])), { timeout: 60_000, intervals: [50] }).toBe(true);
        await shot(page, 'op-values-cost');
        await reach(page, board, id, scenario.fall, scenario.policy, errors);
        expect(moveOf(await state(page, id, scenario.fall), 'expire')).toMatchObject({ modifies: 'cost',
            cards: [cost.card] });
        const again = await direct(page, id, scenario.rank, errors);
        await expect(card(again, cost.card).locator('[data-cost] b')).toHaveText(
            String(served.derived[cost.card].cost));
        const later = await direct(page, id, scenario.fall, errors);
        await expect(card(later, cost.card).locator('[data-cost]')).toHaveCount(0);
        expect(errors).toEqual([]);
    });

test('5.2.16 une interdiction « ne peut pas attaquer » posée par le CPU : le verrou sur le Personnage du joueur',
    async ({ page }) => {
        test.setTimeout(1_200_000);
        const errors = [];
        const scenario = await survey(page, CANNOT, 'cannot');
        const { id, served } = await playRank(page, scenario, 'cannot', errors);
        const mark = served.step.moves.find(scenario.at);
        expect([mark.modifies, mark.name]).toEqual(['cannot', 'attack']);
        const target = mark.cards[0].card;
        await expect.poll(async () => (await marks(page, 'mark')).some((entry) => entry[1] === target
            && entry[2] === 'cannot:attack'), { timeout: 60_000, intervals: [50] }).toBe(true);
        await shot(page, 'op-values-cannot');
        const lock = (await marks(page, 'mark')).find((entry) => entry[2] === 'cannot:attack');
        expect(lock[3]).toBe('Lock · cannot attack');
        const again = await direct(page, id, scenario.rank, errors);
        await expect(card(again, target).locator('[data-mark="lock"]')).toHaveText('Lock · cannot attack');
        expect(served.journal.some((line) => line.key === 'effect.cannot' && line.sequence === scenario.rank))
            .toBe(true);
        expect(errors).toEqual([]);
    });

test('ADR 0456 point 3 : les `[Jouée]` d’un joueur annulés — la marque sur son Leader, gardée tout le tour adverse',
    async ({ page }) => {
        test.setTimeout(1_200_000);
        const errors = [];
        const scenario = await survey(page, NEGATE, 'negate');
        const { id, board, served } = await playRank(page, scenario, 'negate', errors);
        const mark = served.step.moves.find(scenario.at);
        expect([mark.modifies, mark.name, mark.player, mark.until, mark.cards]).toEqual(['negate', 'on_play', 1,
            'until_end_of_opponents_next_turn', []]);
        await expect.poll(async () => (await marks(page, 'player')).some((entry) => entry[1] === 'top'
            && entry[2] === 'negate:on_play'), { timeout: 60_000, intervals: [50] }).toBe(true);
        await shot(page, 'op-values-negate-player');
        await expect(board.locator('[data-half="top"] [data-zone="lead"] [data-player-mark="negate"]'))
            .toContainText('until the end of your opponent');
        // Le tour adverse suivant : le rendu direct d'un de ses rangs porte encore la marque.
        const turn = served.state.turn;
        const next = await findRank(page, id, scenario.rank, (projection) => projection.state.turn === turn + 1
            && projection.state.activeSeat === 1, scenario.policy);
        const again = await direct(page, id, next.sequence, errors);
        await expect(again.locator('[data-half="top"] [data-zone="lead"] [data-player-mark="negate"]')).toHaveCount(1);
        await shot(page, 'op-values-negate-player-next-turn');
        expect(errors).toEqual([]);
    });

test('3.12 un `[Une fois par tour]` utilisé par le CPU : « 1×/turn · used » sur sa carte, retiré en fin de tour',
    async ({ page }) => {
        test.setTimeout(1_200_000);
        const errors = [];
        const scenario = await survey(page, ONCE, 'once');
        const { id, served } = await playRank(page, scenario, 'once', errors);
        const mark = served.step.moves.find(scenario.at);
        expect(mark.modifies).toBe('once_per_turn');
        const holder = mark.cards[0].card;
        await expect.poll(async () => (await marks(page, 'mark')).some((entry) => entry[1] === holder
            && entry[2].startsWith('once_per_turn:')), { timeout: 60_000, intervals: [50] }).toBe(true);
        await shot(page, 'op-values-once');
        expect((await marks(page, 'mark')).find((entry) => entry[1] === holder)[3]).toBe('1×/turn · used');
        const again = await direct(page, id, scenario.rank, errors);
        await expect(card(again, holder).locator('[data-mark="once"]')).toHaveCount(1);
        const ended = await findRank(page, id, scenario.rank, (projection) => projection.step?.moves?.some((one) =>
            one.kind === 'expire' && one.modifies === 'once_per_turn' && one.cards.includes(holder)), scenario.policy);
        const after = await direct(page, id, ended.sequence, errors);
        await expect(card(after, holder).locator('[data-mark="once"]')).toHaveCount(0);
        expect(errors).toEqual([]);
    });
