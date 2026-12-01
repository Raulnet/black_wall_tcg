/*
 * LES DON!! PAR EFFET, À L'ÉCRAN (one-piece E6/4.15) — un humain (siège 0) contre un CPU, sur les listes réelles du
 * dossier `Resources/Decks/`.
 *
 * Ce qui précède le rang se joue PAR LES ROUTES, par la politique de la 4.14 (`accept` : jouer la première carte
 * offerte, activer chaque effet offert une fois par tour, attaquer le Leader adverse, payer, accepter chaque effet),
 * rejouée à l'identique à graine égale ; la page ouverte au rang d'avant joue elle-même le rang nommé. Les rangs
 * viennent d'une sonde non suivie (fiche 4.15, mesures) :
 *
 *   - 5.3.1, une DON!! AJOUTÉE REDRESSÉE par un effet du joueur : Kaido contre Ace, graine 1, rang 21 ;
 *   - 5.3.1, une DON!! AJOUTÉE ÉPUISÉE par un effet du joueur : Kaido contre Ace, graine 1, rang 107 ;
 *   - 5.3.4, une DON!! épuisée DONNÉE à son Leader par un effet du joueur : Robin contre Ace, graine 3, rang 27 ;
 *   - 5.3.3, un `DON!! −1` du CPU, la DON!! repartie DEPUIS SA CARTE : Ace contre Kaido, graine 2, rang 25, puis
 *     DEPUIS SA ZONE de Coût au premier rang qui la sert après lui — TROUVÉ par son contenu sur une première partie de
 *     même graine (la méthode de `session-onepiece-values.spec.js`) : le rang 72 figé jusqu'ici a cessé de la servir à
 *     la E5/4.24.1, le CPU refusant de payer pendant les cartes d'un coût (fiche E6/4.18.2).
 *
 * Un observateur posé avant le chargement note ce que l'écran joue sur les DON!! : chaque DON!! qui entre dans une
 * zone de Coût (`op-anim-move`), chaque DON!! qui la quitte (`op-anim-leave`), chaque DON!! qui se couche ou se
 * redresse, chaque languette posée sur une carte, avec la moitié du plateau et l'état de la DON!!. Puis le plateau
 * posé est comparé au rendu direct du même rang (`?sequence=`) : le bilan de la zone de Coût et le compte du deck DON!!.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.15-captures';
const ACCEPT = ['pay_cost', 'choose_target', 'apply_effect', 'choose_option', 'choose_value', 'reveal_trigger',
    'resolve_first', 'no_block', 'no_counter', 'keep_hand', 'play_first', 'decline_replacement', 'discard_character'];
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];
const ACE = 'Démonstration — Portgas D. Ace, rouge';
const KAIDO = 'purple_kaido_shimomon_11_12_2026';
const ROBIN = 'robin_dalen_11_12_2026';

const ADD_ACTIVE = { decks: [KAIDO, ACE], seed: 1, rank: 21, policy: 'accept' };
const ADD_RESTED = { decks: [KAIDO, ACE], seed: 1, rank: 107, policy: 'accept' };
const GIVE_RESTED = { decks: [ROBIN, ACE], seed: 3, rank: 27, policy: 'accept' };
const BACK = { decks: [ACE, KAIDO], seed: 2, rank: 25, policy: 'accept',
    // Le `DON!! −1` du CPU depuis sa zone de Coût : un seul `don`, de ses DON!! actives au deck DON!!.
    zone: (projection) => projection.sequence > BACK.rank && !(projection.step?.partial ?? false)
        && dons(projection).length === 1 && dons(projection).every((one) => one.from === 'active'
            && one.to === 'don_deck' && one.seat === 1) };

test.setTimeout(600_000);

function observe() {
    if (window.__observing) {
        return;
    }
    window.__observing = true;
    document.addEventListener('DOMContentLoaded', () => {
        const style = document.createElement('style');
        style.textContent = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
        document.head.appendChild(style);
    });
    window.__played = [];
    // Une mutation de classe peut en porter deux (`play()` retire puis remet la classe) : un genre par DON!! au plus.
    const seen = new WeakMap();
    const once = (node, kind) => {
        const kinds = seen.get(node) ?? new Set();
        seen.set(node, kinds);
        if (kinds.has(kind)) {
            return false;
        }
        kinds.add(kind);

        return true;
    };
    // Chaque entrée porte le rang POSÉ quand elle est jouée : celui d'avant le rang qui l'anime.
    const note = (...entry) => window.__played.push([...entry,
        Number(document.querySelector('[data-op-board]')?.dataset.sequence ?? -1)]);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const node = m.target;
            if (m.type !== 'attributes' || node.nodeType !== 1 || (m.oldValue ?? '') === node.className) {
                continue;
            }
            const half = node.closest('[data-half]')?.dataset.half ?? null;
            const had = (cls) => (m.oldValue ?? '').split(/\s+/).includes(cls);
            const has = (cls) => node.classList.contains(cls);
            if (node.matches('.op-don__card') && has('op-anim-move') && !had('op-anim-move')
                && once(node, 'enter')) {
                note('enter', half, has('is-rested'));
            } else if (node.matches('.op-don__card') && has('op-anim-leave') && !had('op-anim-leave')
                && once(node, 'leave')) {
                note('leave', half, has('is-rested'));
            } else if (node.matches('.op-don__card') && had('is-rested') !== has('is-rested') && once(node, 'turn')) {
                note('turn', half, has('is-rested'));
            } else if (node.matches('.op-card__don') && has('op-anim-badge-in') && !had('op-anim-badge-in')
                && once(node, 'badge')) {
                note('badge', node.closest('.op-card')?.dataset.id ?? null, node.textContent);
            } else if (node.matches('.op-card__don') && has('op-anim-badge-out') && !had('op-anim-badge-out')
                && once(node, 'unbadge')) {
                note('unbadge', node.closest('.op-card')?.dataset.id ?? null);
            }
        }
    }).observe(document, { subtree: true, attributes: true, attributeFilter: ['class'], attributeOldValue: true });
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
        seats: [{ deck: ids[0], controller: 'human', name: `${TAG}op-don human` },
            { deck: ids[1], controller: 'cpu', name: `${TAG}op-don cpu` }],
        seed,
        matchId: `${TAG}op-don ${label}`,
    });

    return created.sessionId;
}

function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

/** La politique `accept` de la 4.14 ; `used` porte les attaquants, les effets activés ce tour et les gestes refusés. */
function answerOf(projection, used) {
    const { awaiting: asked, legalActions: acts } = projection;
    if (asked.kind === 'main') {
        const play = acts.find((one) => one.kind === 'play_card');
        const act = acts.find((one) => one.kind === 'activate_effect' && !used.has(one.id));
        const attack = acts.find((one) => one.kind === 'declare_attack' && !used.has(one.designates[0]));
        const pick = play ?? act ?? null;
        if (pick) {
            if (pick === act) {
                used.add(act.id);
            }

            return pick.id;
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
        ?? acts[0]?.id ?? inOrder(projection);
}

/**
 * La partie jouée par les routes jusqu'au rang `until` (ou au premier rang dont la projection vérifie `until`) ; il
 * n'attend pas le joueur au rang `until`.
 */
async function drive(page, id, until) {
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
        const actionId = answerOf(projection, used);
        const response = await page.request.post(`/api/sessions/${id}/action`,
            { data: { seq: projection.sequence, actionId } });
        if (!(await response.json()).success) {
            // Un geste refusé : retiré, la politique repasse.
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

const state = async (page, id, sequence) => (await api(page, 'get',
    `/api/sessions/${id}/state${sequence ? `?sequence=${sequence}` : ''}`)).projection;
/** Ce que l'écran a joué en animant le rang `rank` (posé sur `rank - 1`), réduit aux genres `kinds`. */
const played = async (page, rank, kinds) => (await page.evaluate(() => window.__played))
    .filter((entry) => entry[entry.length - 1] === rank - 1 && kinds.includes(entry[0]))
    .map((entry) => entry.slice(0, -1));
const dons = (served) => (served.step?.moves ?? []).filter((one) => one.kind === 'don');
const halfOf = (seat) => (seat === 0 ? 'bottom' : 'top');

/** Le rang `scenario.rank` joué par la page ouverte au rang d'avant : sa projection servie, puis le plateau posé. */
async function playRank(page, scenario, label, errors) {
    const id = await create(page, scenario.decks, scenario.seed, label);
    await drive(page, id, scenario.rank - 1);
    const board = await open(page, id, errors);
    await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 120_000 })
        .toBeGreaterThanOrEqual(scenario.rank);

    return { id, board, served: await state(page, id, scenario.rank) };
}

/** Le bilan de la zone de Coût d'une moitié et le compte du deck DON!!, tels que le plateau les montre. */
async function tally(board, half) {
    const cost = board.locator(`[data-half="${half}"] [data-zone="cost"]`);

    return {
        sum: (await cost.locator('.op-don__sum').textContent()).replace(/\s+/g, ' ').trim(),
        active: await cost.locator('.op-don__card:not(.is-rested)').count(),
        rested: await cost.locator('.op-don__card.is-rested').count(),
        deck: (await board.locator(`[data-half="${half}"] [data-zone="dond"] .op-zone__n`).innerText()).trim(),
    };
}

/**
 * Le plateau posé au rang `served` — ce que la page a joué jusqu'à lui (relu au rendu direct du même rang, la page
 * ouverte ayant pu avancer au-delà) — égal à ce que l'état sert de la moitié `half`.
 */
async function settled(page, id, served, half, errors) {
    const again = await open(page, id, errors, served.sequence);
    await expect(again).toHaveAttribute('data-sequence', String(served.sequence), { timeout: 60_000 });
    const shown = await tally(again, half);
    const mine = served.state.seats[half === 'bottom' ? 0 : 1].don;
    const count = (what) => mine.filter((one) => one.state === what).length;
    expect([shown.active, shown.rested, shown.deck]).toEqual([count('active'), count('rested'), String(count('deck'))]);
    expect(shown.sum).toContain(`${count('given')} given · ${count('deck')} in deck`);

    return again;
}

/** Le seul `don` du rang servi : sa route et son siège. */
function onlyDon(served, from, to, seat) {
    expect(served.step.partial ?? false).toBe(false);
    const moves = dons(served);
    expect(moves.map((one) => [one.from, one.to, one.seat])).toEqual([[from, to, seat]]);

    return moves[0];
}

test('5.3.1 une DON!! ajoutée redressée par un effet : du deck DON!! vers la zone, le deck descend, la ligne', async ({
    page,
}) => {
    const errors = [];
    const { id, board, served } = await playRank(page, ADD_ACTIVE, 'add-active', errors);
    const move = onlyDon(served, 'don_deck', 'active', 0);
    await expect.poll(async () => played(page, ADD_ACTIVE.rank, ['enter']), { timeout: 60_000, intervals: [50] })
        .toEqual([['enter', 'bottom', false]]);
    expect(move.count).toBe(1);
    await expect(board.locator('.op-log')).toContainText(`add ${move.count} DON!!`);
    await shot(page, 'op-don-add-active');
    await settled(page, id, served, 'bottom', errors);
    expect(errors).toEqual([]);
});

test('5.3.1 une DON!! ajoutée épuisée par un effet : couchée d’emblée, à la fin de la zone', async ({ page }) => {
    test.setTimeout(900_000);
    const errors = [];
    const { id, board, served } = await playRank(page, ADD_RESTED, 'add-rested', errors);
    onlyDon(served, 'don_deck', 'rested', 0);
    await expect.poll(async () => played(page, ADD_RESTED.rank, ['enter']), { timeout: 60_000, intervals: [50] })
        .toEqual([['enter', 'bottom', true]]);
    // Aucune DON!! ne se couche en route : elle entre couchée.
    expect(await played(page, ADD_RESTED.rank, ['turn'])).toEqual([]);
    await expect(board.locator('.op-log')).toContainText('add 1 DON!!');
    await shot(page, 'op-don-add-rested');
    const again = await settled(page, id, served, 'bottom', errors);
    await expect(again.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card').last()).toHaveClass(/is-rested/);
    expect(errors).toEqual([]);
});

test('5.3.4 une DON!! épuisée donnée à son Leader : elle quitte les épuisées, la languette, la puissance servie',
    async ({ page }) => {
        const errors = [];
        const { id, board, served } = await playRank(page, GIVE_RESTED, 'give-rested', errors);
        const move = onlyDon(served, 'rested', 'given', 0);
        await expect.poll(async () => played(page, GIVE_RESTED.rank, ['leave', 'badge']),
            { timeout: 60_000, intervals: [50] }).toEqual([['leave', 'bottom', true],
            ['badge', move.card, `DON!! ×${served.derived[move.card].don}`]]);
        await expect(board.locator('.op-log')).toContainText('rested DON!! to');
        await shot(page, 'op-don-give-rested');
        const again = await settled(page, id, served, 'bottom', errors);
        const holder = again.locator(`.op-card[data-id="${move.card}"]`).first();
        await expect(holder.locator('.op-card__don b')).toHaveText(`×${served.derived[move.card].don}`);
        await expect(holder.locator('.op-card__pow')).toHaveText(String(served.derived[move.card].power));
        expect(errors).toEqual([]);
    });

test('5.3.3 le `DON!! −1` du CPU : depuis sa carte (la languette s’efface), puis depuis sa zone, le deck DON!! monte',
    async ({ page }) => {
        test.setTimeout(1_200_000);
        const errors = [];
        const { id, served } = await playRank(page, BACK, 'back', errors);
        const fromCard = onlyDon(served, 'given', 'don_deck', 1);
        const left = served.derived[fromCard.card]?.don ?? 0;
        // Plus aucune DON!! sur la carte : sa languette s'efface ; sinon elle descend au nombre servi.
        await expect.poll(async () => played(page, BACK.rank, ['unbadge', 'leave']),
            { timeout: 60_000, intervals: [50] }).toEqual(left > 0 ? [] : [['unbadge', fromCard.card]]);
        await expect.poll(async () => Number(await page.locator('[data-op-board]').getAttribute('data-sequence')),
            { timeout: 60_000 }).toBeGreaterThanOrEqual(BACK.rank);
        await shot(page, 'op-don-back-card');
        await settled(page, id, served, 'top', errors);
        // Le même `DON!! −1` plus tard, depuis la zone de Coût : son rang trouvé sur une première partie de même graine,
        // puis la page rouverte au rang d'avant le joue.
        await page.goto('about:blank');
        const zone = (await drive(page, await create(page, BACK.decks, BACK.seed, 'back survey'), BACK.zone)).sequence;
        await drive(page, id, zone - 1);
        const board = await open(page, id, errors);
        await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 120_000 })
            .toBeGreaterThanOrEqual(zone);
        const later = await state(page, id, zone);
        onlyDon(later, 'active', 'don_deck', 1);
        await expect.poll(async () => played(page, zone, ['leave', 'unbadge']),
            { timeout: 60_000, intervals: [50] }).toEqual([['leave', halfOf(1), false]]);
        await shot(page, 'op-don-back-zone');
        await settled(page, id, later, 'top', errors);
        expect(errors).toEqual([]);
    });
