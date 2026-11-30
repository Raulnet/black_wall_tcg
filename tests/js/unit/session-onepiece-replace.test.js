/*
 * Les remplacements et la protection qui joue, à l'écran (one-piece E6/4.21, lignes 5.2.15 et 5.2.18 de l'épreuve) :
 * `replace` et `prevent` (E5/4.27, `state.md#remplacement`) deviennent des appels du lecteur de pas, vus par les deux
 * sièges ; le premier trajet d'un remplacement se lit dans le plateau d'AVANT (`resolution.knockOut`, `battle`).
 *
 * Les formes sont celles de la section « Pour l'écran » de la fiche E5/4.27 : le dégât remplacé d'EB05-052, le K.O.
 * remplacé d'EB04-031 (une DON!! renvoyée), le K.O. remplacé en plusieurs demandes d'OP17-095, le refus suivi du K.O.,
 * et la protection qui joue en combat (`ko_in_battle`). Aucune partie du protocole ne fait jouer de protection : elle
 * se prouve ici. Le DOM n'est pas ici : l'e2e `session-onepiece-replace.spec.js` tient le remplacement du joueur.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { KNOWN_UNPLAYED, MOVE_KINDS, planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { firstOf } from '../../../public/js/session-onepiece/board-replace.js';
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
const FR = boardText(messages('fr'));

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });
const hidden = (seat, zone, n) => Array.from({ length: n }, (_, i) => ({ id: `s${seat}-${zone}-0${i}`, hidden: true }));
const mv = (id, from, to, extra = {}) => ({ kind: 'move', card: id, from: { seat: from[0], zone: from[1] },
    to: { seat: to[0], zone: to[1] }, faceDown: false, ...extra });

/** Un rang servi au siège `forSeat` : chaque siège a son Leader, sa Vie (cachée à l'autre) ; `zones` les remplace. */
function served({ forSeat = 0, sequence = 100, step = null, zones = [{}, {}], battle = null, resolution = {},
    effects = [], kind = 'respond_to_effect' } = {}) {
    const seat = (position) => ({ seat: position, don: [],
        zones: { deck: [], hand: [], trash: [], stage: [], character: [], life: hidden(position, 'life', 4),
            leader: [card(`s${position}-c00`, position === 0 ? 'OP16-001' : 'OP15-001')], ...zones[position] } });

    return {
        sequence,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat,
            sequence,
            state: { turn: 5, phase: 'main', activeSeat: 0, firstPlayer: 0, battle, resolution, effects,
                seats: [seat(0), seat(1)] },
            awaiting: null, advance: true, outcome: null,
            step: step === null ? null : { kind, seat: 1, sequence, ...step }, journal: [], legalActions: [], derived: {},
        },
    };
}

function plan(after, before = null) {
    const model = readBoard(after, after.projection.forSeat);
    const prior = before === null ? null : readBoard(before, before.projection.forSeat);

    return planStep(readStep(after), model, model.viewer, prior);
}

/** Les temps, sans la bande du combat (sa fermeture est la 4.8) : ce que la 4.21 ajoute se lit sans elle. */
const ops = (beats) => beats.map((beat) => beat.map((call) => call.op)).filter((beat) => beat[0] !== 'band');
const callOf = (beats, op) => beats.flat().find((call) => call.op === op) ?? null;

const BATTLE = { step: 'damage', attacker: 's0-c05', target: 's1-c00', replacement: 'asked' };
const ATTACKER = card('s0-c05', 'OP16-010', { power: 6000 });

/* --------------------------------------------------------------------------------------------------------- tests */

test('le vocabulaire : `replace` et `prevent` (E5/4.27) se jouent, aucun genre n’attend', () => {
    assert.ok(MOVE_KINDS.includes('replace'));
    assert.ok(MOVE_KINDS.includes('prevent'));
    assert.deepEqual(KNOWN_UNPLAYED, []);
});

test('la lecture : `instead` et `by` recopiés, `resolution.knockOut` lu au plateau', () => {
    const data = served({ resolution: { knockOut: { seat: 1, card: 's1-c21', byEffectOf: null, declined: [],
        to: 'hand' } }, step: { moves: [{ kind: 'replace', seat: 1, card: 's1-c21', effect: 't0', instead: 'leave' },
        { kind: 'prevent', seat: 1, card: 's1-c07', by: 'ko_in_battle' }] } });
    assert.deepEqual(readBoard(data, 0).knockOut, { card: 's1-c21', seat: 1, to: 'hand' });
    const [replace, prevent] = readStep(data).moves;
    assert.deepEqual([replace.instead, replace.effect, prevent.by], ['leave', 't0', 'ko_in_battle']);
    assert.equal(readBoard(served(), 0).knockOut, null, 'rien n’attend : `null`, jamais un objet vide');
});

test('5.2.18 un dégât remplacé (EB05-052) : l’effet, le dessus de la Vie à mi-course, puis la carte au Trash — deux sièges', () => {
    const moves = [{ kind: 'effect', seat: 1, card: 's1-c21', effect: 't0', window: 'replacement',
        outcome: 'executed' }, { kind: 'replace', seat: 1, card: 's1-c21', effect: 't0', instead: 'damage' },
    mv('s1-c21', [1, 'character'], [1, 'trash'])];
    for (const forSeat of [0, 1]) {
        const before = served({ forSeat, sequence: 99, battle: BATTLE, zones: [{ character: [ATTACKER] },
            { character: [card('s1-c21', 'EB05-052')] }] });
        const after = served({ forSeat, battle: { ...BATTLE, replacement: 'settled' }, step: { moves },
            zones: [{ character: [ATTACKER] }, { trash: [card('s1-c21', 'EB05-052')] }] });
        const beats = plan(after, before);
        assert.deepEqual(ops(beats), [['effect'], ['replace'], ['leave']], `siège ${forSeat}`);
        const replace = callOf(beats, 'replace');
        assert.deepEqual(replace.card, { id: 's1-c21', number: 'EB05-052' });
        assert.equal(replace.instead, 'damage');
        assert.deepEqual(replace.first, { card: null, at: 0, from: { seat: 1, zone: 'life' },
            to: { seat: 1, zone: 'hand' } }, 'le dégât allait du dessus de la Vie du Leader ciblé à sa main');
    }
});

test('5.2.18 un K.O. remplacé d’un coup (EB04-031) : la carte part au Trash, s’arrête, revient ; la DON!! est renvoyée', () => {
    const moves = [{ kind: 'effect', seat: 1, card: 's1-c21', effect: 't0', window: 'replacement',
        outcome: 'executed' }, { kind: 'replace', seat: 1, card: 's1-c21', effect: 't0', instead: 'ko' },
    { kind: 'don', seat: 1, count: 1, from: 'given', to: 'don_deck', card: 's1-c11' }];
    for (const forSeat of [0, 1]) {
        const zones = [{}, { character: [card('s1-c21', 'EB04-031'), card('s1-c11', 'OP15-020', { don: 1 })] }];
        const before = served({ forSeat, sequence: 99, zones, resolution: { knockOut: { seat: 1, card: 's1-c21' } } });
        const beats = plan(served({ forSeat, step: { moves }, zones }), before);
        assert.deepEqual(ops(beats), [['effect'], ['replace'], ['don']], `siège ${forSeat}`);
        assert.deepEqual(callOf(beats, 'replace').first, { card: 's1-c21', at: null,
            from: { seat: 1, zone: 'character' }, to: { seat: 1, zone: 'trash' } });
    }
});

test('5.2.18 un départ remplacé : le premier trajet va vers la destination servie (`knockOut.to`)', () => {
    const before = readBoard(served({ zones: [{ character: [card('s0-c09', 'OP09-090')] }, {}],
        resolution: { knockOut: { seat: 0, card: 's0-c09', to: 'hand' } } }), 0);
    const first = firstOf({ instead: 'leave', seat: 0 }, before);
    assert.deepEqual(first, { card: 's0-c09', at: null, from: { seat: 0, zone: 'character' },
        to: { seat: 0, zone: 'hand' } });
});

test('5.2.18 un K.O. remplacé en plusieurs demandes (OP17-095) : le rang `t1` ne sert que `replace`, joué seul', () => {
    const zones = [{}, { character: [card('s1-c07', 'OP17-095')] }];
    const before = served({ forSeat: 0, sequence: 99, zones, resolution: { knockOut: { seat: 1, card: 's1-c07' } } });
    const beats = plan(served({ step: { moves: [{ kind: 'replace', seat: 1, card: 's1-c07', effect: 't1',
        instead: 'ko' }] }, zones, resolution: { knockOut: { seat: 1, card: 's1-c07', applying: {} } } }), before);
    assert.deepEqual(ops(beats), [['replace']]);
    assert.equal(callOf(beats, 'replace').first.card, 's1-c07');
});

test('5.2.18 sans fait remplacé dans le plateau d’avant : `first` nul, seul le second trajet se joue', () => {
    const beats = plan(served({ step: { moves: [{ kind: 'replace', seat: 1, card: 's1-c21', effect: 't0',
        instead: 'ko' }] }, zones: [{}, { character: [card('s1-c21', 'EB04-031')] }] }));
    assert.equal(callOf(beats, 'replace').first, null);
    assert.equal(firstOf({ instead: 'damage', seat: 1 }, null), null);
});

test('6.8 un remplacement refusé, le K.O. a lieu : l’effet non activé, puis le tampon — aucun `replace`', () => {
    const moves = [{ kind: 'effect', seat: 1, card: 's1-c26', effect: 't1', window: 'replacement',
        outcome: 'not_activated' }, { kind: 'ko', card: 's1-c07' }, mv('s1-c07', [1, 'character'], [1, 'trash'])];
    for (const forSeat of [0, 1]) {
        const beats = plan(served({ forSeat, step: { moves },
            zones: [{}, { character: [card('s1-c26', 'OP17-095')], trash: [card('s1-c07', 'OP09-090')] }] }));
        assert.deepEqual(ops(beats), [['effect'], ['ko']], `siège ${forSeat}`);
    }
});

test('5.2.15 la protection qui joue en combat : le choc dit « Protected », puis le bouclier encaisse — deux sièges', () => {
    const target = card('s1-c07', 'OP09-090', { power: 5000 });
    const moves = [{ kind: 'clash', attacker: 's0-c05', target: 's1-c07', attack: 6000, defense: 5000, won: true },
        { kind: 'prevent', seat: 1, card: 's1-c07', by: 'ko_in_battle' }];
    for (const [forSeat, texts, word] of [[0, EN, 'Protected'], [1, FR, 'Protégé']]) {
        const before = served({ forSeat, sequence: 99, battle: { step: 'damage', attacker: 's0-c05', target: 's1-c07',
            replacement: null }, zones: [{ character: [ATTACKER] }, { character: [target] }] });
        const beats = plan(served({ forSeat, kind: 'imposed', step: { moves },
            zones: [{ character: [ATTACKER] }, { character: [target] }] }), before);
        assert.deepEqual(ops(beats), [['clash'], ['prevent']], `siège ${forSeat}`);
        const clash = callOf(beats, 'clash');
        assert.equal(clash.verdict.key, 'clash.protected');
        assert.equal(texts.html(clash.verdict.key), word);
        assert.deepEqual(callOf(beats, 'prevent'), { op: 'prevent', seat: 1, card: { id: 's1-c07', number: 'OP09-090' },
            by: 'ko_in_battle', index: 0 });
    }
});

test('5.2.15 la protection contre un effet : `prevent` est un temps à lui, après l’effet qui K.O.', () => {
    const moves = [{ kind: 'effect', seat: 0, card: 's0-c05', effect: 't0', window: 'on_play', outcome: 'executed' },
        { kind: 'prevent', seat: 1, card: 's1-c07', by: 'ko_by_opponents' }];
    const beats = plan(served({ kind: 'imposed', step: { moves },
        zones: [{ character: [ATTACKER] }, { character: [card('s1-c07', 'OP09-090')] }] }));
    assert.deepEqual(ops(beats), [['effect'], ['prevent']]);
});

test('le pas joué : `replace` et `prevent` appellent leurs primitives, puis la pose — aucune erreur', async () => {
    const calls = [];
    const note = (name) => (call) => { calls.push([name, call?.op ?? null]); };
    const prims = new Proxy({}, { get: (_, name) => (name === 'pose' ? () => calls.push(['pose'])
        : note(String(name))) });
    const moves = [{ kind: 'replace', seat: 1, card: 's1-c21', effect: 't0', instead: 'ko' },
        { kind: 'prevent', seat: 1, card: 's1-c07', by: 'ko' }];
    const after = served({ step: { moves }, zones: [{}, { character: [card('s1-c21', 'EB04-031'),
        card('s1-c07', 'OP09-090')] }] });
    const model = readBoard(after, 0);
    await playStep(readStep(after), model, 0, [], prims);
    assert.deepEqual(calls, [['replace', 'replace'], ['prevent', 'prevent'], ['pose']]);
});

test('les textes : « Protected » / « Protégé » dans le pool, en anglais et en français', () => {
    assert.equal(messages('en')['clash.protected'], 'Protected');
    assert.equal(messages('fr')['clash.protected'], 'Protégé');
});
