/*
 * L'étape du combat franchie, à l'écran (one-piece E6/4.39, E5/5.2.2, ADR 0477) : le mouvement `battle_step {step,
 * from}`, le dernier d'un rang imposé qui passe de l'Attaque au Blocage ou au Contre, ou du Blocage au Contre, est
 * joué par la bande du combat — une seule, à l'étape servie —, et les mouvements d'effet du même rang (l'effet qui
 * s'ouvre, la puissance posée d'un effet qui se clôt, l'issue, la pioche) se jouent avant elle par leurs genres : le
 * rang n'est plus `partial`. Les mouvements sont ceux que le serveur sert, recopiés des premiers rangs de chaque
 * sous-cas de `BattleStepStepsTest` (black_teach contre koala, graines 1 et 2), aux deux sièges.
 *
 * Le DOM n'est pas ici : les e2e de combat (`-attacked`, `-counter`, `-damage`…) le tiennent.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { phasesHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { BATTLE_STEP, MOVE_KINDS, planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { boardText } from '../../../public/js/session-onepiece/board-text.js';

function messages(locale) {
    const file = new URL(`../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_board+intl-icu.${locale}`
        + '.yaml', import.meta.url);
    const out = {};
    for (const line of readFileSync(file, 'utf8').split('\n')) {
        const match = line.match(/^([a-z_.]+): "(.*)"$/);
        if (match) {
            out[match[1]] = match[2].replace(/\\(["\\])/g, '$1');
        }
    }

    return out;
}

const EN = boardText(messages('en'));

const card = (id, number) => ({ id, card: number, arrived: 0 });

/**
 * Un tour du CPU (siège 1) servi au siège `forSeat`, le combat `battle` : les deux Leaders (`s0-c00`, `s1-c00`), un
 * Personnage de chaque côté (`s0-c24`, `s1-c18`) et un second chez le CPU (`s1-c34`) ; la carte piochée par l'effet
 * (`s1-c41`) est dans la main du CPU, vue par lui seul.
 */
function served({ forSeat = 0, battle, step = null, derived = {} }) {
    const hand1 = forSeat === 1 ? [card('s1-c41', 'OP12-081')] : [{ id: 's1-hand-06', hidden: true }];
    const seat = (position, zones) => ({
        seat: position,
        zones: { deck: [], trash: [], stage: [], life: [], ...zones },
        don: [],
    });

    return {
        sequence: step?.sequence ?? 47,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat,
            sequence: step?.sequence ?? 47,
            state: { turn: 4, phase: 'main', activeSeat: 1, firstPlayer: 0, battle,
                seats: [
                    seat(0, { leader: [card('s0-c00', 'OP16-001')], character: [card('s0-c24', 'OP17-058')],
                        hand: [] }),
                    seat(1, { leader: [card('s1-c00', 'OP12-081')],
                        character: [card('s1-c18', 'OP09-090'), card('s1-c34', 'OP15-020')], hand: hand1 }),
                ] },
            awaiting: null, advance: false, outcome: null, step, journal: [], legalActions: [],
            derived: { 's0-c00': { power: 5000 }, 's1-c00': { power: 5000 }, ...derived },
        },
    };
}

/** Le rang reçu et le plateau d'avant (le combat à l'étape quittée), au siège `viewer`. */
function plan({ moves, from, to, attacker = 's1-c00', target = 's0-c00', derived = {} }, viewer) {
    const step = { sequence: 47, kind: 'imposed', seat: null, moves };
    const after = served({ forSeat: viewer, battle: { step: to, attacker, target }, step, derived });
    const before = served({ forSeat: viewer, battle: { step: from, attacker, target },
        step: { sequence: 46, kind: 'imposed', seat: null, moves: [] } });
    const model = readBoard(after, viewer);

    return planStep(readStep(after), model, model.viewer, readBoard(before, viewer));
}

/** Un temps réduit à ce qu'on compare : la primitive et ce qu'elle vise. */
const brief = (beats) => beats.map((beat) => beat.map((call) => [call.op, call.op === 'band' ? call.battle?.step ?? null
    : call.card?.id ?? call.card ?? call.attacker ?? call.cards?.join(' ')]));

const bands = (beats) => beats.flat().filter((call) => call.op === 'band');

const crossed = (step, from) => ({ kind: BATTLE_STEP, step, from });

// Les mouvements servis, recopiés de `BattleStepStepsTest` (E5/5.2.2) : identiques aux deux sièges, sauf la pioche.
const OPENS = [
    { kind: 'effect', seat: 1, card: 's1-c00', effect: 't0', window: 'when', outcome: 'executed' },
    { kind: 'effect', seat: 0, card: 's0-c24', effect: 't1', window: 'on_opponents_attack', outcome: null },
];
const DRAWN = [
    { kind: 'move', card: 's1-hand-06', hidden: true, from: { seat: 1, zone: 'deck' }, to: { seat: 1, zone: 'hand' },
        faceDown: false },
    { kind: 'move', card: 's1-c41', from: { seat: 1, zone: 'deck' }, to: { seat: 1, zone: 'hand' }, faceDown: false },
];

test('`battle_step` est un genre connu ; lu, il garde l’étape atteinte servie', () => {
    assert.ok(MOVE_KINDS.includes('battle_step'));
    const step = readStep({ projection: { step: { sequence: 89, kind: 'imposed', seat: null,
        moves: [crossed('counter', 'attack')] } } });
    assert.equal(step.partial, false);
    assert.equal(step.moves[0].kind, 'battle_step');
    assert.equal(step.moves[0].step, 'counter');
});

test('l’étape seule : une bande, une seule, à l’étape servie — les trois passages, les deux sièges', () => {
    for (const [from, to] of [['attack', 'block'], ['attack', 'counter'], ['block', 'counter']]) {
        for (const viewer of [0, 1]) {
            const beats = plan({ moves: [crossed(to, from)], from, to }, viewer);
            assert.deepEqual(brief(beats), [[['band', to]]], `${from} → ${to}, siège ${viewer}`);
            assert.deepEqual(bands(beats)[0].battle, { step: to, attacker: 's1-c00', target: 's0-c00' });
        }
    }
});

test('l’étape seule, sans plateau d’avant (la page rechargée en cours de pas) : toujours une seule bande', () => {
    const step = { sequence: 89, kind: 'imposed', seat: null, moves: [crossed('counter', 'attack')] };
    const data = served({ battle: { step: 'counter', attacker: 's0-c24', target: 's1-c18' }, step });
    const model = readBoard(data, 0);
    assert.deepEqual(brief(planStep(readStep(data), model, model.viewer)), [[['band', 'counter']]]);
    // La pose de la bande et le rendu direct du même état écrivent la même étape (« › Battle › Counter »).
    assert.match(phasesHtml(model, EN), /Counter/);
});

test('un effet qui s’ouvre : les deux `effect` dans l’ordre servi, puis la bande au Blocage — les deux sièges', () => {
    for (const viewer of [0, 1]) {
        const beats = plan({ moves: [...OPENS, crossed('block', 'attack')], from: 'attack', to: 'block' }, viewer);
        assert.deepEqual(brief(beats), [[['effect', 's1-c00']], [['effect', 's0-c24']], [['band', 'block']]],
            `siège ${viewer}`);
        assert.equal(bands(beats).length, 1);
    }
});

test('un effet qui se clôt : la puissance posée se joue (`power`, `set`), puis la bande au Contre — les deux sièges', () => {
    for (const viewer of [0, 1]) {
        const moves = [{ kind: 'power', seat: 0, card: 's0-c00', set: 7000, until: 'this_turn' },
            crossed('counter', 'block')];
        const beats = plan({ moves, from: 'block', to: 'counter', attacker: 's1-c34',
            derived: { 's0-c00': { power: 7000 } } }, viewer);
        assert.deepEqual(brief(beats), [[['power', 's0-c00']], [['band', 'counter']]], `siège ${viewer}`);
        const power = beats[0][0];
        assert.equal(power.set, 7000);
        assert.equal(power.power, 7000, 'la puissance que l’état reçu sert');
        assert.equal(power.until, 'this_turn');
    }
});

test('une issue : l’`effect` de « quand … attaque », puis la bande au Contre — les deux sièges', () => {
    for (const viewer of [0, 1]) {
        const beats = plan({ moves: [OPENS[0], crossed('counter', 'attack')], from: 'attack', to: 'counter' },
            viewer);
        assert.deepEqual(brief(beats), [[['effect', 's1-c00']], [['band', 'counter']]], `siège ${viewer}`);
    }
});

test('une carte bouge : la pioche de l’effet VOYAGE (le rang n’est plus `partial`), de dos chez l’adversaire', () => {
    for (const viewer of [0, 1]) {
        const moves = [...OPENS, DRAWN[viewer], crossed('block', 'attack')];
        const beats = plan({ moves, from: 'attack', to: 'block' }, viewer);
        assert.deepEqual(brief(beats).map((beat) => beat[0][0]), ['effect', 'effect', 'enter', 'band'],
            `siège ${viewer}`);
        const drawn = beats[2][0];
        assert.deepEqual([drawn.from.zone, drawn.to.zone], ['deck', 'hand']);
        assert.equal(drawn.card.faceDown, viewer === 0, 'la main adverse est de dos');
        assert.equal(drawn.card.number, viewer === 1 ? 'OP12-081' : null);
    }
    const issue = plan({ moves: [OPENS[0], DRAWN[1], crossed('counter', 'attack')], from: 'attack', to: 'counter' },
        1);
    assert.deepEqual(brief(issue).map((beat) => beat[0][0]), ['effect', 'enter', 'band'], 'une issue et une carte');
});

test('un pas joué : ni erreur ni seconde bande, la pose en dernier', async () => {
    const step = { sequence: 47, kind: 'imposed', seat: null, moves: [...OPENS, crossed('block', 'attack')] };
    const data = served({ battle: { step: 'block', attacker: 's1-c00', target: 's0-c00' }, step });
    const before = readBoard(served({ battle: { step: 'attack', attacker: 's1-c00', target: 's0-c00' } }), 0);
    const calls = [];
    const prims = new Proxy({}, { get: (_, op) => (arg) => {
        calls.push(op === 'band' ? [op, arg.battle.step] : [op]);

        return Promise.resolve();
    } });
    const model = readBoard(data, 0);
    await playStep(readStep(data), model, model.viewer, [], prims, before);
    assert.deepEqual(calls, [['effect'], ['effect'], ['band', 'block'], ['pose']]);
});
