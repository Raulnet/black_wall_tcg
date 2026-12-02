/*
 * LES RANGS DE REMPLACEMENT, DE [DÉCLENCHEMENT] ET DE FIN DE PARTIE, À L'ÉCRAN (one-piece E6/4.41, E5/5.2.5, E5/5.2.6,
 * E5/5.2.7) — un humain (siège 0) contre un CPU, sur les listes réelles du dossier `Resources/Decks/`.
 *
 * Les rangs relevés par la fiche 4.41 : un rang réel de chaque sous-cas que la politique des routes sert — la demande
 * d'un remplacement de dégât posée (R1), sa réponse et la fin du combat appliquée (R5) ; le dégât repris sur une
 * carte de Vie à `[Déclenchement]` (R3), son activation au clavier, l'effet appliqué et la carte partie au Trash
 * (D1a, le remplacement réglé) ; l'effet d'un `[Déclenchement]` qui défausse (D1c), remet au fond du deck (D1a), ajoute
 * une DON!! (D1a), s'exécute en file (D2) ; « Play this card » (D3), avec et sans le « quand » d'OP12-081 ; le rang
 * final où un effet se clôt avant le coup final ; le K.O. d'EB05-010 parti de l'étape de Contre.
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, ADR 0492, 0494, 0508, `_fixture.js`) : il revient par
 * retour arrière au point nommé de son sous-cas — le rang d'avant celui qu'il affirme — de la copie de son worker, et
 * la page ouverte joue le rang affirmé, le rang qui suit le point, dont le contenu vérifie `at`. Chaque partie est
 * déclarée (graine nulle) ; sa déclaration a été relevée sur la partie à graine que ce fichier jouait jusque-là par
 * les routes (la politique `accept` de `-battle-effect`, corrigée par l'instruction E5/5.3 ; sa variante `keep` ne
 * révèle aucun `[Déclenchement]`) — la provenance de chaque fixture nomme sa session et sa graine. Chaque attente de
 * la page porte un rang PLANCHER (`>=`).
 *
 * Un observateur posé avant le chargement note ce que l'écran joue, chaque note portant en dernier le rang POSÉ :
 * l'illumination (`glow`), la comparaison et son verdict (`clash`), le K.O. (`ko`), la flèche rétractée (`retract`),
 * l'étape écrite (`step`), une carte au panneau « En jeu » (`inplay`), un trajet (`move`, sa zone d'arrivée), un départ
 * (`leave`, parti du panneau ou non), la bannière de fin (`end`), le remplacement (`replace`).
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.41-captures';
const moves = (projection) => projection.step?.moves ?? [];
const kinds = (projection) => moves(projection).map((one) => one.kind);
const imposed = (projection) => projection.step?.kind === 'imposed' && projection.step.partial !== true;
const routed = (projection, from, to) => moves(projection).some((one) => one.kind === 'move'
    && one.from?.zone === from && one.to?.zone === to);
const outside = (projection) => projection.state.resolution?.outside ?? [];
const released = (prev, cur) => imposed(cur) && outside(prev).length > 0 && routed(cur, 'outside', 'trash');

/** Les sous-cas relevés : leur partie de fixture (son point porte le nom du sous-cas), le contenu du rang cherché. */
const CASES = {
    replaceAsked: { fixture: 'onepiece-trigger-ranks-replace-asked',
        at: (prev, cur) => imposed(cur) && kinds(cur).join() === 'clash' && cur.state.battle?.replacement === 'asked' },
    triggerAfterReplace: { fixture: 'onepiece-trigger-ranks-trigger-after-replace',
        at: (prev, cur) => imposed(cur) && kinds(cur).length === 0 && prev.state.battle?.replacement === 'settled'
            && cur.awaiting?.kind === 'trigger' && cur.awaiting.seat === 0 },
    releasedAfterReplace: { fixture: 'onepiece-trigger-ranks-released-after-replace',
        at: (prev, cur) => released(prev, cur) && prev.state.battle?.replacement === 'settled' },
    declinedChain: { fixture: 'onepiece-trigger-ranks-declined-chain',
        at: (prev, cur) => imposed(cur) && kinds(cur).join() === 'clash' && cur.state.battle?.replacement === 'asked'
            && cur.awaiting?.seat === 0 },
    mill: { fixture: 'onepiece-trigger-ranks-mill',
        at: (prev, cur) => released(prev, cur) && routed(cur, 'deck', 'trash') },
    discard: { fixture: 'onepiece-trigger-ranks-discard',
        at: (prev, cur) => released(prev, cur) && routed(cur, 'hand', 'trash') },
    toDeck: { fixture: 'onepiece-trigger-ranks-to-deck',
        at: (prev, cur) => released(prev, cur) && routed(cur, 'deck', 'deck') },
    addDon: { fixture: 'onepiece-trigger-ranks-add-don',
        at: (prev, cur) => released(prev, cur) && kinds(cur).includes('don') },
    queued: { fixture: 'onepiece-trigger-ranks-queued',
        at: (prev, cur) => released(prev, cur) && kinds(cur).filter((kind) => kind === 'effect').length >= 2 },
    playThis: { fixture: 'onepiece-trigger-ranks-play-this',
        at: (prev, cur) => imposed(cur) && routed(cur, 'outside', 'character') && kinds(cur)[0] === 'move' },
    playThisWhen: { fixture: 'onepiece-trigger-ranks-play-this-when',
        at: (prev, cur) => imposed(cur) && routed(cur, 'outside', 'character') && kinds(cur)[0] === 'effect' },
    finalEffect: { fixture: 'onepiece-trigger-ranks-final-effect',
        at: (prev, cur) => imposed(cur) && kinds(cur).includes('game_over') && kinds(cur)[0] === 'effect' },
    finalClosed: { fixture: 'onepiece-trigger-ranks-final-closed',
        at: (prev, cur) => imposed(cur) && kinds(cur).includes('game_over') && kinds(cur)[0] === 'effect' },
    koFromCounter: { fixture: 'onepiece-trigger-ranks-ko-from-counter',
        at: (prev, cur) => imposed(cur) && prev.state.battle?.step === 'counter' && cur.state.battle?.step === 'end'
            && kinds(cur).includes('ko') && kinds(cur)[0] === 'effect' },
};

test.setTimeout(1_200_000);
test.describe.configure({ mode: 'parallel' });

function observe() {
    document.addEventListener('DOMContentLoaded', () => {
        const style = document.createElement('style');
        style.textContent = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
        document.head.appendChild(style);
    });
    window.__played = [];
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
                    note('glow', target.dataset.card ?? null);
                } else if (target.matches?.('.op-card') && added('op-anim-ko')) {
                    note('ko', target.dataset.id ?? null);
                } else if (target.matches?.('.op-card') && added('op-anim-move')) {
                    note('move', target.dataset.card ?? null, target.closest('[data-zone]')?.dataset.zone
                        ?? (target.closest('[data-hand]') ? 'hand' : null));
                } else if (target.matches?.('.op-card') && added('op-anim-leave')) {
                    note('leave', target.dataset.card ?? null, target.closest('.op-side') ? 'panel' : 'board');
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.matches('.op-clash[data-clash-result]:not([data-held])')) {
                    note('clash', node.querySelector('.op-clash__verdict')?.textContent ?? null);
                } else if (node.matches('.op-banner--end')) {
                    note('end');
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
            return { ...(await read(sequence)), previous: await read(sequence - 1) };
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
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const played = (page) => page.evaluate(() => window.__played);
const sequenceOf = async (board) => Number(await board.getAttribute('data-sequence'));

/** Les notes jouées PENDANT le rang `rank` (le rang posé était celui d'avant), sans les étapes écrites. */
const during = async (page, rank) => (await played(page)).filter((entry) => entry[entry.length - 1] === rank - 1
    && entry[0] !== 'step').map((entry) => entry.slice(0, -1));
const opsDuring = async (page, rank) => (await during(page, rank)).map((entry) => entry[0]);

/** Attend une note `kind` jouée pendant le rang `rank`, puis prend la capture `name`. */
async function shotWhen(page, rank, kind, name) {
    await expect.poll(async () => (await opsDuring(page, rank)).includes(kind),
        { timeout: 90_000, intervals: [25] }).toBe(true);
    await shot(page, `op-trigger-ranks-${name}`);
}

/**
 * Le rang joué par la page : la partie de fixture reprise au point du sous-cas (`backTo`), la page ouverte ; le rang
 * affirmé est celui qui suit le point, les captures prises pendant qu'il se joue, puis son contenu vérifié (`at`).
 */
async function playRank(page, name, shots, errors) {
    const { id, from } = await backTo(page, CASES[name].fixture, name);
    const board = await open(page, id, errors);
    for (const [kind, label] of shots) {
        await shotWhen(page, from + 1, kind, `${name}-${label}`);
    }
    const scenario = await served(page, id, from, CASES[name]);
    expect(scenario.rank, `le rang de ${name} suit son point`).toBe(from + 1);
    await expect.poll(async () => sequenceOf(board), { timeout: 120_000 }).toBeGreaterThanOrEqual(scenario.rank);

    return { scenario, id, board };
}

/** Le relevé d'un rang, écrit en console : ce que le serveur sert et ce que l'écran a joué. */
async function report(page, name, scenario, rank = scenario.rank) {
    console.log(`MOVES ${name}`, JSON.stringify({ moves: scenario.served.step.moves,
        battle: scenario.served.state.battle, outside: scenario.served.state.resolution?.outside ?? null,
        before: { battle: scenario.served.previous?.state.battle ?? null,
            outside: scenario.served.previous?.state.resolution?.outside ?? null } }));
    console.log(`RELEVE ${name}`, JSON.stringify({ fixture: scenario.fixture, rank,
        served: scenario.served.step.moves.map((one) => `${one.kind}${one.from?.zone ? `:${one.from.zone}>${one.to.zone}`
            : ''}`), played: await during(page, rank) }));
}

test('R1, R5 : la demande d’un remplacement de dégât, la comparaison gagnée, la réponse du CPU, la fin du combat',
    async ({ page }) => {
        const errors = [];
        const { scenario, board } = await playRank(page, 'replaceAsked', [['clash', '1-clash']], errors);
        await page.waitForTimeout(1500);
        await shot(page, 'op-trigger-ranks-replaceAsked-2-asked');
        await report(page, 'replaceAsked', scenario);
        const asked = await during(page, scenario.rank);
        expect(asked.filter((one) => one[0] === 'clash')).toHaveLength(1);
        expect(asked.map((one) => one[0])).not.toContain('retract');
        // La réponse du CPU (le remplacement) puis la fin du combat, jouées par la page qui avance seule.
        await expect.poll(async () => sequenceOf(board), { timeout: 120_000 })
            .toBeGreaterThanOrEqual(scenario.rank + 2);
        await shot(page, 'op-trigger-ranks-replaceAsked-3-settled');
        console.log('RELEVE replaceAsked+1', JSON.stringify(await during(page, scenario.rank + 1)));
        console.log('RELEVE replaceAsked+2', JSON.stringify(await during(page, scenario.rank + 2)));
        expect(errors).toEqual([]);
    });

test('R3, R4 : la carte de Vie à [Déclenchement] après le remplacement réglé, puis son activation au clavier',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        page.on('request', (request) => {
            if (request.method() === 'POST' && /\/action$/.test(request.url())) {
                sent.push(request.postDataJSON().actionId);
            }
        });
        const { scenario, board } = await playRank(page, 'triggerAfterReplace', [], errors);
        const ask = board.locator('[data-ask] [data-ask-kind="trigger"]');
        await expect(ask).toBeVisible({ timeout: 60_000 });
        await shot(page, 'op-trigger-ranks-triggerAfterReplace-1-asked');
        await report(page, 'triggerAfterReplace', scenario);
        await page.keyboard.press('Enter');
        await expect.poll(() => sent.at(-1)).toMatch(/^reveal_trigger:/);
        await expect.poll(async () => sequenceOf(board), { timeout: 60_000 })
            .toBeGreaterThanOrEqual(scenario.rank + 1);
        await page.waitForTimeout(2500);
        await shot(page, 'op-trigger-ranks-triggerAfterReplace-2-revealed');
        console.log('RELEVE triggerAfterReplace+1', JSON.stringify(await during(page, scenario.rank + 1)));
        expect(errors).toEqual([]);
    });

test('R5 et D1a : l’effet du [Déclenchement] appliqué dans un combat au remplacement réglé, la carte au Trash, la '
    + 'fin du combat', async ({ page }) => {
    const errors = [];
    const { scenario } = await playRank(page, 'releasedAfterReplace', [['leave', '1-release']], errors);
    await page.waitForTimeout(1500);
    await shot(page, 'op-trigger-ranks-releasedAfterReplace-2-posed');
    await report(page, 'releasedAfterReplace', scenario);
    expect(await during(page, scenario.rank)).toContainEqual(['leave', expect.anything(), 'panel']);
    expect(errors).toEqual([]);
});

test('R1 au joueur, puis R3, R4 refusé, R5 : il refuse le remplacement à l’écran, garde sa carte de Vie, le combat '
    + 'se ferme', async ({ page }) => {
    const errors = [];
    const sent = [];
    page.on('request', (request) => {
        if (request.method() === 'POST' && /\/action$/.test(request.url())) {
            sent.push(request.postDataJSON().actionId);
        }
    });
    const { scenario, board } = await playRank(page, 'declinedChain', [['clash', '1-clash']], errors);
    const choice = board.locator('[data-ask] [data-answer^="decline_replacement"]');
    await expect(choice).toBeVisible({ timeout: 60_000 });
    await shot(page, 'op-trigger-ranks-declinedChain-2-asked');
    await report(page, 'declinedChain', scenario);
    await choice.click();
    await expect.poll(() => sent.at(-1)).toMatch(/^decline_replacement/);
    const trigger = board.locator('[data-ask] [data-ask-kind="trigger"]');
    await expect(trigger).toBeVisible({ timeout: 60_000 });
    await shot(page, 'op-trigger-ranks-declinedChain-3-trigger');
    await page.keyboard.press('Escape');
    await expect.poll(() => sent.at(-1)).toMatch(/^add_to_hand:/);
    await expect.poll(async () => (await played(page)).some((one) => one[0] === 'retract'
        && one[one.length - 1] > scenario.rank), { timeout: 60_000 }).toBe(true);
    await page.waitForTimeout(800);
    await shot(page, 'op-trigger-ranks-declinedChain-4-closed');
    console.log('RELEVE declinedChain+', JSON.stringify((await played(page)).filter((one) => one[one.length - 1]
        >= scenario.rank && one[0] !== 'step')));
    expect(errors).toEqual([]);
});

for (const [name, label] of [['mill', 'D1b'], ['discard', 'D1c'], ['toDeck', 'D1a'], ['addDon', 'D1a DON!!'], ['queued', 'D2']]) {
    test(`${label} : l’effet du [Déclenchement] s’applique, puis sa carte part du panneau au Trash`, async ({ page }) => {
        const errors = [];
        const { scenario } = await playRank(page, name, [['leave', '1-release']], errors);
        await page.waitForTimeout(800);
        await shot(page, `op-trigger-ranks-${name}-2-posed`);
        await report(page, name, scenario);
        const seen = await during(page, scenario.rank);
        expect(seen).toContainEqual(['leave', expect.anything(), 'panel']);
        if (name === 'queued') {
            // L'effet d'une carte hors de toute zone s'illumine au panneau (E6/4.41, point 2 du relevé).
            expect(seen.map((one) => one[0])).toContain('glow');
        }
        expect(errors).toEqual([]);
    });
}

for (const [name, label] of [['playThis', 'sans « quand »'], ['playThisWhen', 'avec le « quand » d’OP12-081']]) {
    test(`D3 ${label} : « Play this card », la carte du panneau jouée sur le terrain`, async ({ page }) => {
        const errors = [];
        const { scenario } = await playRank(page, name, [['inplay', '1-effect']], errors);
        await page.waitForTimeout(2500);
        await shot(page, `op-trigger-ranks-${name}-2-posed`);
        await report(page, name, scenario);
        // La carte du `[Déclenchement]` va du panneau « En jeu » à son emplacement (démo B7, point 3 du relevé), et
        // son effet exécuté s'illumine sur le terrain.
        const seen = await during(page, scenario.rank);
        expect(seen).toContainEqual(['move', 'EB05-056', expect.any(String)]);
        expect(seen).toContainEqual(['glow', 'EB05-056']);
        expect(errors).toEqual([]);
    });
}

test('le rang final : l’effet qui se clôt, la comparaison, puis le tampon de fin', async ({ page }) => {
    const errors = [];
    const { scenario } = await playRank(page, 'finalEffect',
        [['glow', '1-effect'], ['clash', '2-clash'], ['end', '3-end']], errors);
    await report(page, 'finalEffect', scenario);
    expect(errors).toEqual([]);
});

test('le rang final : l’effet adverse qui se clôt sans s’appliquer, la comparaison, puis le tampon de fin',
    async ({ page }) => {
        const errors = [];
        const { scenario } = await playRank(page, 'finalClosed',
            [['inplay', '1-effect'], ['clash', '2-clash'], ['end', '3-end']], errors);
        await report(page, 'finalClosed', scenario);
        expect(errors).toEqual([]);
    });

test('EB05-010 : le K.O. parti de l’étape de Contre, l’effet que le K.O. ouvre, le combat gardé à la Fin',
    async ({ page }) => {
        const errors = [];
        const { scenario } = await playRank(page, 'koFromCounter',
            [['glow', '1-effect'], ['clash', '2-clash'], ['ko', '3-ko']], errors);
        await page.waitForTimeout(1500);
        await shot(page, 'op-trigger-ranks-koFromCounter-4-end');
        await report(page, 'koFromCounter', scenario);
        expect(errors).toEqual([]);
    });
