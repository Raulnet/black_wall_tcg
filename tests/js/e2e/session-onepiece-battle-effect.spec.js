/*
 * LE COMBAT ET SON EFFET DANS UN MÊME RANG, À L'ÉCRAN (one-piece E6/4.40, E5/5.2.3, E5/5.2.4) — un humain (siège 0)
 * contre un CPU, sur les listes réelles du dossier `Resources/Decks/`.
 *
 * Les rangs relevés par la fiche 4.40 : un rang réel de chaque sous-cas de la E5/5.2.3 que la politique des routes
 * sert (le combat au repos à l'étape de Blocage ; un effet de la fenêtre d'attaque avant le `clash`, au joueur et au
 * CPU ; une puissance posée à l'étape de Blocage ; le K.O. et son `[En cas de KO]` ; le combat gardé à l'étape de Fin
 * puis levé ; le Dégât repris après un `[Déclenchement]`), et les trois coûts d'Événement de la E5/5.2.4 (la carte
 * défaussée d'OP06-115, la DON!! d'OP07-076, deux DON!! données d'OP15-078).
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, ADR 0492, 0494, `_fixture.js`) : il revient par retour
 * arrière au point nommé de son sous-cas — le rang d'avant celui qu'il affirme — de la copie de son worker, et la page
 * ouverte joue le rang affirmé, le premier après le point dont le rang servi et celui d'avant vérifient `at`. Chaque
 * partie est déclarée (graine nulle) ; sa déclaration a été relevée sur la partie à graine que ce fichier jouait
 * jusque-là par les routes, avec la politique `accept` de `-values` (jouer la première carte offerte, activer chaque
 * effet offert une fois par tour, attaquer le Leader adverse, accepter chaque effet, ne pas bloquer ni contrer), ou sa
 * variante `give` (donner chaque DON!! active, une carte après l'autre, avant de jouer OP15-078). Après le point, la
 * même politique répond par les routes quand le scénario le demande. Chaque attente de la page porte un rang PLANCHER
 * (`>=` le rang cherché), jamais « rang affiché = rang servi ».
 *
 * Un observateur posé avant le chargement note ce que l'écran joue, dans l'ordre : l'illumination d'un effet (`glow`),
 * la comparaison posée (`clash`), le tampon K.O. (`ko`), la flèche rétractée (`retract`), l'étape écrite au bout de la
 * phase (`step`), une carte entrée au panneau « En jeu » (`inplay`), un écart de puissance (`delta`). Les captures de
 * la fiche sont prises pendant que le rang se joue.
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.40-captures';
const ACCEPT = ['pay_cost', 'choose_target', 'apply_effect', 'choose_option', 'choose_value', 'reveal_trigger',
    'resolve_first', 'no_block', 'no_counter', 'keep_hand', 'play_first', 'decline_replacement', 'discard_character'];
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];
const MAMARAGAN = 'OP15-078';

const kinds = (projection) => (projection.step?.moves ?? []).map((one) => one.kind);
const imposed = (projection) => projection.step?.kind === 'imposed' && projection.step.partial !== true;
const stepOf = (projection) => projection?.state.battle?.step ?? null;
const before = (projection, kind) => kinds(projection).slice(0, kinds(projection).indexOf('clash')).includes(kind);
const fromHand = (projection) => (projection.step?.moves ?? []).filter((one) => one.kind === 'move'
    && one.from.zone === 'hand' && one.to.zone === 'trash');
const donDeck = (projection) => (projection.step?.moves ?? []).filter((one) => one.kind === 'don'
    && one.to === 'don_deck');

/**
 * Les sous-cas relevés : leur partie de fixture (son point porte le nom du sous-cas ; `attackMine` et `blockPower`
 * partagent la leur, deux points d'une même suite), la politique, et le contenu du rang cherché (`at(prev, rank)`).
 */
const CASES = {
    rest: { fixture: 'onepiece-battle-rest', policy: 'accept',
        at: (prev, cur) => imposed(cur) && kinds(cur)[0] === 'clash' && stepOf(prev) === 'block' && !stepOf(cur) },
    attackMine: { fixture: 'onepiece-battle-kaido-robin', policy: 'accept',
        at: (prev, cur) => imposed(cur) && stepOf(prev) === 'attack' && !stepOf(cur) && before(cur, 'effect')
            && cur.step.moves[0].seat === 0 },
    attackTheirs: { fixture: 'onepiece-battle-attack-theirs', policy: 'accept',
        at: (prev, cur) => imposed(cur) && stepOf(prev) === 'attack' && !stepOf(cur) && before(cur, 'effect')
            && cur.step.moves[0].seat === 1 },
    blockPower: { fixture: 'onepiece-battle-kaido-robin', policy: 'accept',
        at: (prev, cur) => imposed(cur) && stepOf(prev) === 'block' && !stepOf(cur) && before(cur, 'power') },
    onKo: { fixture: 'onepiece-battle-on-ko', policy: 'accept',
        at: (prev, cur) => imposed(cur) && !stepOf(cur) && kinds(cur)[0] === 'effect'
            && cur.step.moves[0].window === 'on_ko' && kinds(cur).includes('clash') && kinds(cur).includes('ko') },
    heldEnd: { fixture: 'onepiece-battle-held-end', policy: 'accept',
        at: (prev, cur) => imposed(cur) && stepOf(cur) === 'end' && kinds(cur).includes('clash')
            && kinds(cur).includes('ko') && !kinds(cur).includes('game_over') },
    damageResumed: { fixture: 'onepiece-battle-damage-resumed', policy: 'accept',
        at: (prev, cur) => imposed(cur) && stepOf(prev) === 'damage' && !stepOf(cur) && !kinds(cur).includes('clash')
            && kinds(cur).filter((kind) => kind === 'move').length >= 2 },
    counterDiscard: { fixture: 'onepiece-battle-counter-discard', policy: 'accept',
        at: (prev, cur) => cur.step?.kind === 'counter' && fromHand(cur).length >= 2 },
    counterDon: { fixture: 'onepiece-battle-counter-don', policy: 'accept',
        at: (prev, cur) => cur.step?.kind === 'counter' && donDeck(cur).length > 0 },
    mainTwoCards: { fixture: 'onepiece-battle-main-two-cards', policy: 'give',
        at: (prev, cur) => cur.step?.kind === 'play_card'
            && new Set(donDeck(cur).map((one) => one.card).filter(Boolean)).size >= 2 },
};

test.setTimeout(900_000);
test.describe.configure({ mode: 'parallel' });

function observe() {
    document.addEventListener('DOMContentLoaded', () => {
        const style = document.createElement('style');
        style.textContent = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
        document.head.appendChild(style);
    });
    window.__played = [];
    // Chaque note porte en dernier le rang POSÉ quand elle est jouée : le rang qui se joue est le suivant.
    const note = (...entry) => window.__played.push([...entry,
        Number(document.querySelector('[data-op-board]')?.dataset.sequence ?? NaN)]);
    let shownStep = null;
    new MutationObserver((mutations) => {
        if (!document.querySelector('[data-op-board]')?.dataset.sequence) {
            return;
        }
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            if (!target) {
                continue;
            }
            if (m.type === 'attributes') {
                const was = (m.oldValue ?? '').split(' ');
                const added = (cls) => target.classList.contains(cls) && !was.includes(cls);
                if (target.matches?.('.op-strike') && added('op-anim-retract')) {
                    note('retract');
                } else if (target.matches?.('.op-card') && added('op-anim-glow')) {
                    // L'illumination d'un effet (`glow`), avec ou sans mot-clef de fenêtre (« When… » n'en a pas).
                    note('glow', target.dataset.card ?? null);
                } else if (target.matches?.('.op-card') && added('op-anim-ko')) {
                    note('ko', target.dataset.id ?? null);
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.matches('.op-clash[data-clash-result]:not([data-held])')) {
                    note('clash', node.querySelector('.op-clash__verdict')?.textContent ?? null);
                } else if (node.classList.contains('op-delta')) {
                    note('delta', target.closest('.op-card')?.dataset.id ?? null, node.textContent);
                } else if (node.matches('.op-card') && target.closest('.op-side__sec')) {
                    note('inplay', node.dataset.card ?? null);
                }
            });
            const step = document.querySelector('[data-mid] .op-phase .is-current .op-phase__step b')?.textContent
                ?? null;
            if (step !== shownStep) {
                shownStep = step;
                note('step', step);
            }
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

function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

function arranged(projection) {
    const one = (projection.arrangements ?? []).find((it) => ['place_in_order', 'choose_target'].includes(it.kind));
    if (!one) {
        return null;
    }
    const side = one.kind === 'place_in_order' && one.sides ? '=0' : '';

    return `${one.kind}:${one.candidates.slice(0, one.sizes[0]).join(',')}${side}`;
}

const numberOf = (projection, id) => projection.state.seats.flatMap((seat) => Object.values(seat.zones).flat())
    .find((card) => card?.id === id)?.card ?? null;

/**
 * La politique : `accept` (celle de `-values`), ou `give` — tant qu'OP15-078 est offert, donner une DON!! active à
 * tour de rôle aux cartes offertes, puis le jouer. `used` porte les attaquants, les effets activés et les refus.
 */
function answerOf(projection, used, policy, gave) {
    const { awaiting: asked, legalActions: acts } = projection;
    if (asked.kind === 'main' && policy === 'give') {
        const event = acts.find((one) => one.kind === 'play_card' && !used.has(one.id)
            && numberOf(projection, one.designates?.[0]) === MAMARAGAN);
        const gives = acts.filter((one) => one.kind === 'give_don' && one.value === 1);
        if (event && gives.length > 0) {
            gave.n += 1;

            return gives[gave.n % gives.length].id;
        }
        if (event) {
            return event.id;
        }
    }
    if (asked.kind === 'main') {
        const play = acts.find((one) => one.kind === 'play_card' && !used.has(one.id));
        const act = acts.find((one) => one.kind === 'activate_effect' && !used.has(one.id));
        const attack = acts.find((one) => one.kind === 'declare_attack' && !used.has(one.designates[0]));
        const next = play ?? act ?? attack;
        if (act && next === act) {
            used.add(act.id);
        }
        if (attack && next === attack) {
            used.add(attack.designates[0]);
        }

        return (next ?? acts.find((one) => one.kind === 'end_main_phase')).id;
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
 * La partie jouée par les routes jusqu'au rang `until` (un numéro), ou jusqu'au premier rang dont la projection et
 * celle du rang d'avant vérifient `until(prev, cur)`.
 */
async function drive(page, id, until, policy) {
    let used = new Set();
    let turn = null;
    let prev = null;
    const gave = { n: 0 };
    for (let guard = 0; guard < 4000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        if (typeof until === 'function' && prev && prev.sequence < projection.sequence && until(prev, projection)) {
            return projection;
        }
        if (projection.sequence === until) {
            return projection;
        }
        if (prev?.sequence !== projection.sequence) {
            prev = projection;
        }
        if (projection.state.turn !== turn) {
            used = new Set();
            turn = projection.state.turn;
        }
        if (projection.awaiting?.seat !== 0) {
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        const actionId = answerOf(projection, used, policy, gave);
        const response = await page.request.post(`/api/sessions/${id}/action`,
            { data: { seq: projection.sequence, actionId } });
        if (!(await response.json()).success) {
            used.add(actionId);
        }
    }
    throw new Error('the rank never came');
}

/** Le premier rang écrit après `from` dont la projection et celle du rang d'avant vérifient `at`, ou `null`. */
async function firstAfter(page, id, from, at, seen) {
    const read = async (sequence) => {
        if (!seen.has(sequence)) {
            seen.set(sequence, await api(page, 'get', `/api/sessions/${id}/state?sequence=${sequence}`)
                .then((data) => data.projection));
        }

        return seen.get(sequence);
    };
    const now = (await api(page, 'get', `/api/sessions/${id}/state`)).projection.sequence;
    for (let sequence = from + 1; sequence <= now; sequence += 1) {
        if (at(await read(sequence - 1), await read(sequence))) {
            return read(sequence);
        }
    }

    return null;
}

/** Le rang du sous-cas, le premier après `from` qui vérifie `at`, attendu tant que la page le joue. */
async function served(page, id, from, scenario) {
    const seen = new Map();
    let found = null;
    await expect.poll(async () => (found = await firstAfter(page, id, from, scenario.at, seen)) !== null,
        { timeout: 120_000 }).toBe(true);

    return { ...scenario, rank: found.sequence, served: found };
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
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const played = (page) => page.evaluate(() => window.__played);
const sequenceOf = async (board) => Number(await board.getAttribute('data-sequence'));
const ops = async (page) => (await played(page)).map((entry) => entry[0]);

/** Attend qu'une note `kind` soit jouée, puis prend la capture `name` ; rien si la note ne vient pas. */
async function shotWhen(page, kind, name) {
    await expect.poll(async () => (await ops(page)).includes(kind), { timeout: 60_000, intervals: [25] }).toBe(true);
    await shot(page, name);
}

/**
 * Le rang du sous-cas joué par la page : la partie de fixture reprise à son point (`backTo`), la page ouverte ;
 * `shots` sont les notes qui déclenchent une capture pendant le rang. La pose attendue au rang PLANCHER (`>= rank`).
 */
async function playRank(page, name, shots, errors) {
    const { id, from } = await backTo(page, CASES[name].fixture, name);
    const board = await open(page, id, errors);
    for (const [kind, label] of shots) {
        await shotWhen(page, kind, `op-battle-effect-${name}-${label}`);
    }
    const scenario = await served(page, id, from, CASES[name]);
    await expect.poll(async () => sequenceOf(board), { timeout: 120_000 }).toBeGreaterThanOrEqual(scenario.rank);

    return { scenario, id, board };
}

/** Les notes jouées, réduites à leur genre, sans les étapes écrites. */
const beats = async (page) => (await ops(page)).filter((kind) => kind !== 'step');

/** Les genres joués PENDANT le rang `rank` : le rang posé était celui d'avant. */
const during = async (page, rank) => (await played(page)).filter((entry) => entry[entry.length - 1] === rank - 1
    && entry[0] !== 'step').map((entry) => entry[0]);

test('sous-cas 1 : le combat au repos à l’étape de Blocage — la comparaison, la Vie, la flèche rétractée', async ({
    page,
}) => {
    const errors = [];
    const { board, scenario } = await playRank(page, 'rest', [['clash', '1-clash']], errors);
    await expect.poll(async () => (await beats(page)).includes('retract'), { timeout: 30_000 }).toBe(true);
    await shot(page, 'op-battle-effect-rest-2-posed');
    const seen = await beats(page);
    expect(seen.filter((kind) => kind === 'clash')).toHaveLength(1);
    expect(seen.indexOf('clash')).toBeLessThan(seen.indexOf('retract'));
    expect(scenario.served.step.moves[0].kind).toBe('clash');
    expect(await sequenceOf(board)).toBeGreaterThanOrEqual(scenario.rank);
    expect(errors).toEqual([]);
});

for (const [name, seat] of [['attackMine', 'du joueur'], ['attackTheirs', 'du CPU']]) {
    test(`sous-cas 2 : l’effet de la fenêtre d’attaque ${seat} s’illumine avant la comparaison`, async ({ page }) => {
        const errors = [];
        await playRank(page, name, [['glow', '1-effect'], ['clash', '2-clash']], errors);
        await expect.poll(async () => (await beats(page)).includes('retract'), { timeout: 30_000 }).toBe(true);
        const seen = await beats(page);
        expect(seen.indexOf('glow')).toBeLessThan(seen.indexOf('clash'));
        expect(seen.filter((kind) => kind === 'clash')).toHaveLength(1);
        expect(errors).toEqual([]);
    });
}

test('sous-cas 3 : la puissance posée à l’étape de Blocage s’envole avant la comparaison', async ({ page }) => {
    const errors = [];
    await playRank(page, 'blockPower', [['delta', '1-power'], ['clash', '2-clash']], errors);
    await expect.poll(async () => (await beats(page)).includes('retract'), { timeout: 30_000 }).toBe(true);
    const seen = await beats(page);
    expect(seen.indexOf('delta')).toBeLessThan(seen.indexOf('clash'));
    expect(errors).toEqual([]);
});

test('sous-cas 5 : le K.O. et son `[En cas de KO]` — l’effet en tête du rang, puis la comparaison et le K.O.',
    async ({ page }) => {
        const errors = [];
        await playRank(page, 'onKo', [['glow', '1-effect'], ['clash', '2-clash'], ['ko', '3-ko']], errors);
        await expect.poll(async () => (await beats(page)).includes('retract'), { timeout: 30_000 }).toBe(true);
        await shot(page, 'op-battle-effect-onKo-4-posed');
        const seen = await beats(page);
        // L'ordre SERVI (`EffectSteps#ordre`, question 2 de la E5/5.2.3) : l'illumination précède la comparaison.
        expect(seen.indexOf('glow')).toBeLessThan(seen.indexOf('clash'));
        expect(seen.indexOf('clash')).toBeLessThan(seen.indexOf('ko'));
        expect(errors).toEqual([]);
    });

test('sous-cas 6 et 7 : le combat gardé à l’étape de Fin — la bande « Fin », puis le rang qui le lève la referme',
    async ({ page }) => {
        const errors = [];
        const { scenario, id, board } = await playRank(page, 'heldEnd',
            [['glow', '1-effect'], ['clash', '2-clash'], ['ko', '3-ko']], errors);
        // Le rang gardé : la bande écrit l'étape de Fin après le K.O., la flèche reste tracée.
        await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'step'
            && entry[1] === 'End of battle'), { timeout: 30_000 }).toBe(true);
        await shot(page, 'op-battle-effect-heldEnd-4-end');
        const held = await during(page, scenario.rank);
        expect(held.filter((kind) => kind === 'clash')).toHaveLength(1);
        // La cible mise K.O., la flèche se rétracte après le tampon (démo B6), la bande reste au combat gardé.
        expect(held.indexOf('ko')).toBeLessThan(held.indexOf('retract'));
        expect(scenario.served.state.battle.step).toBe('end');
        // La demande de l'effet est au joueur, une carte du dessus de son deck à désigner (fiche 4.40, le relevé) : il y
        // répond par la route, la politique de la partie, puis la page rouverte joue le rang qui lève le combat.
        const asked = await drive(page, id, scenario.rank, scenario.policy);
        expect(asked.awaiting).toMatchObject({ seat: 0, kind: 'target' });
        await expect(board.locator('[data-ask] .op-side__q')).toBeVisible();
        await shot(page, 'op-battle-effect-heldEnd-4b-asked');
        console.log('asked', JSON.stringify({
            question: await board.locator('[data-ask] .op-side__q').first().textContent(),
            answers: await board.locator('[data-ask] [data-answer]').count() }));
        const answered = await drive(page, id, (prev, cur) => cur.sequence > scenario.rank, scenario.policy);
        expect(answered.state.battle?.step).toBe('end');
        await page.goto('about:blank');
        const again = await open(page, id, errors);
        await expect.poll(async () => sequenceOf(again), { timeout: 120_000 })
            .toBeGreaterThanOrEqual(answered.sequence + 1);
        await shot(page, 'op-battle-effect-heldEnd-5-lifted');
        // Le rang qui lève le combat : aucun choc rejoué, aucune flèche à rétracter (elle l'a été au K.O.).
        const lifted = await during(page, answered.sequence + 1);
        expect(lifted).not.toContain('clash');
        expect(lifted).not.toContain('retract');
        expect(errors).toEqual([]);
    });

test('sous-cas 8 : le Dégât repris après un `[Déclenchement]` — la pioche, puis la flèche rétractée', async ({
    page,
}) => {
    const errors = [];
    await playRank(page, 'damageResumed', [['retract', '1-retract']], errors);
    const seen = await beats(page);
    expect(seen).not.toContain('clash');
    expect(errors).toEqual([]);
});

test('E5/5.2.4 sous-cas 1 : le `[Contre]` d’OP06-115 — l’Événement au panneau, la carte défaussée par son coût dessus',
    async ({ page }) => {
        const errors = [];
        const { scenario } = await playRank(page, 'counterDiscard', [['inplay', '1-event']], errors);
        await page.waitForTimeout(1500);
        await shot(page, 'op-battle-effect-counterDiscard-2-cost');
        expect(fromHand(scenario.served)).toHaveLength(2);
        const board = page.locator('[data-op-board]');
        await expect.poll(async () => sequenceOf(board), { timeout: 60_000 }).toBeGreaterThanOrEqual(scenario.rank);
        // Seul l'Événement passe par « En jeu » : la carte défaussée par le coût part au Trash par un simple départ.
        expect((await during(page, scenario.rank)).filter((kind) => kind === 'inplay')).toHaveLength(1);
        await expect(page.locator('.op-side')).not.toContainText('undefined');
        expect(errors).toEqual([]);
    });

test('E5/5.2.4 sous-cas 2 : le `[Contre]` d’OP07-076 — le paiement, l’Événement, puis la DON!! rendue au deck DON!!',
    async ({ page }) => {
        const errors = [];
        await playRank(page, 'counterDon', [['inplay', '1-event']], errors);
        await page.waitForTimeout(1500);
        await shot(page, 'op-battle-effect-counterDon-2-don');
        await expect(page.locator('.op-side')).not.toContainText('undefined');
        expect(errors).toEqual([]);
    });


test('E5/5.2.4 sous-cas 3 : OP15-078, deux DON!! données à renvoyer — la demande au joueur, puis le rang rendu',
    async ({ page }) => {
        const errors = [];
        // Le rang du sous-cas, d'abord joué par les routes depuis le point ; puis la partie reprise au point, la page
        // ouverte, le joueur le joue lui-même.
        const start = await backTo(page, CASES.mainTwoCards.fixture, 'mainTwoCards');
        const found = await drive(page, start.id, CASES.mainTwoCards.at, CASES.mainTwoCards.policy);
        const scenario = { ...CASES.mainTwoCards, served: found };
        const { id, from } = await backTo(page, scenario.fixture, 'mainTwoCards');
        scenario.rank = from + 1;
        const ready = (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
        const event = ready.legalActions.find((one) => one.kind === 'play_card'
            && numberOf(ready, one.designates?.[0]) === MAMARAGAN).designates[0];
        const board = await open(page, id, errors);
        const card = board.locator(`[data-hand="bottom"] > .op-card[data-id="${event}"]`);
        await expect(card).toBeVisible({ timeout: 60_000 });
        await card.hover();
        await card.click({ position: { x: (await card.boundingBox()).width / 2, y: 40 } });
        const pay = board.locator('[data-ask] [data-ask-kind="pay"]');
        await expect(pay.locator('.op-side__q')).toHaveText('Return 2 DON!!', { timeout: 60_000 });
        await shot(page, 'op-battle-effect-mainTwoCards-1-pay');
        // Ce que le serveur offre de renvoyer : des DON!! DONNÉES, qu'aucune DON!! de la zone de Coût ne dessine.
        const { projection: asked } = await api(page, 'get', `/api/sessions/${id}/state`);
        const back = asked.legalActions.filter((one) => one.kind === 'return_don').map((one) => one.designates[0]);
        const given = asked.state.seats[0].don.filter((one) => one.state === 'given').map((one) => one.id);
        expect(back.length).toBeGreaterThan(0);
        expect(back.every((one) => given.includes(one))).toBe(true);
        await expect(board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card[data-don].fx-select'))
            .toHaveCount(0);
        // Le rang joué par la route, la politique de la partie ; la page rouverte au rang le rend posé.
        await page.goto('about:blank');
        const played = await drive(page, id, (prev, cur) => cur.sequence >= scenario.rank, scenario.policy);
        expect(played.step.moves).toEqual(scenario.served.step.moves);
        const posed = await open(page, id, errors, scenario.rank);
        await expect(posed).toHaveAttribute('data-sequence', String(scenario.rank), { timeout: 60_000 });
        await shot(page, 'op-battle-effect-mainTwoCards-2-posed');
        expect(errors).toEqual([]);
    });
