/*
 * Le dégât, le K.O. et la fin du combat à l'écran (one-piece E6/4.9). Le rang imposé qui finit un combat sert `clash`,
 * puis la carte de Vie prise ou le Personnage mis K.O. (ses DON!! d'abord), puis les `expire` « pendant ce combat »
 * (E5/4.16, `state.md#step`) : chaque fois la suite de primitives attendue, dans l'ordre servi, et ce que la pose
 * laisse égal au rendu direct. Les formes sont celles que le serveur sert, réduites à ce qu'on éprouve.
 *
 * Le DOM n'est pas ici : l'e2e `session-onepiece-damage.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { clashHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { clashResultHtml } from '../../../public/js/session-onepiece/board-battle.js';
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

const CATALOGUE = {
    'OP16-001': { name: 'Ace', category: 'leader', life: 5, power: 5000 },
    'OP15-001': { name: 'Luffy', category: 'leader', life: 4, power: 5000 },
    'OP09-090': { name: 'Marco', category: 'personnage', cost: 2, power: 3000, counter: 2000 },
    'OP09-096': { name: 'Fire Fist', category: 'evenement', cost: 1 },
    'OP15-020': { name: 'Usopp', category: 'personnage', cost: 2, power: 2000 },
};

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });
const hiddenCards = (seat, zone, n) => Array.from({ length: n }, (_, i) => ({ id: `s${seat}-${zone}-${i}`, hidden: true }));
const life = (seat, from, to, cardId, hidden = false) => ({ kind: 'move', card: cardId, hidden,
    from: { seat, zone: 'life' }, to: { seat, zone: to }, faceDown: false });
const clash = (target, attack, defense, won, attacker = 's1-c03') => ({ kind: 'clash', attacker, target, attack,
    defense, won });

/**
 * Le rang reçu : le CPU (siège 1, `s1-c03` Marco) a attaqué ; servi au siège `forSeat`. `zones0`, `zones1` remplacent
 * les zones servies de chaque siège ; `battle` est levé par défaut (le rang qui finit le combat).
 */
function served({ forSeat = 0, step, battle = null, zones0 = {}, zones1 = {}, derived = {}, outcome = null,
    don0 = [] } = {}) {
    const seat = (position, zones, don = []) => ({ seat: position, don,
        zones: { deck: [], hand: [], trash: [], stage: [], life: hiddenCards(position, 'life', 3), ...zones } });

    return {
        sequence: step.sequence,
        status: outcome ? 'finished' : 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat,
            sequence: step.sequence,
            state: { turn: 6, phase: 'main', activeSeat: 1, firstPlayer: 0, battle,
                seats: [
                    seat(0, { leader: [card('s0-c00', 'OP16-001')], character: [card('s0-c05', 'OP15-020')],
                        ...zones0 }, don0),
                    seat(1, { leader: [card('s1-c00', 'OP15-001')],
                        character: [card('s1-c03', 'OP09-090', { state: 'rested' })], ...zones1 }),
                ] },
            awaiting: null, advance: true, outcome, step, journal: [], legalActions: [],
            derived: { 's0-c00': { power: 5000 }, 's1-c03': { power: 3000 }, ...derived },
        },
    };
}

function plan(data, viewer = 0) {
    const model = readBoard(data, viewer);

    return planStep(readStep(data), model, model.viewer);
}

const ops = (beats) => beats.map((beat) => beat.map((call) => call.op));

test('le dégât au Leader du joueur, lu par lui : la comparaison, la carte de Vie de face dans sa main, le score servi', () => {
    const step = { sequence: 39, kind: 'imposed', seat: null,
        moves: [clash('s0-c00', 7000, 5000, true), life(0, 'life', 'hand', 's0-c12')] };
    const data = served({ step, zones0: { hand: [card('s0-c12', 'OP09-096')], life: hiddenCards(0, 'life', 2) } });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['clash'], ['life'], ['score'], ['band']]);
    const [compared] = beats[0];
    assert.deepEqual({ attack: compared.attack, defense: compared.defense, won: compared.won }, { attack: 7000,
        defense: 5000, won: true }, 'les deux puissances et l’issue SERVIES, recopiées');
    assert.deepEqual(compared.verdict, { key: 'clash.damage', holes: { count: 1 } });
    assert.deepEqual([compared.attacker.number, compared.target.number], ['OP09-090', 'OP16-001']);
    assert.deepEqual(beats[1][0].card, { id: 's0-c12', number: 'OP09-096' }, 'vue : elle se retourne dans la main');
    assert.equal(beats[1][0].to.zone, 'hand');
    assert.deepEqual({ ...beats[2][0], index: 0 }, { op: 'score', seat: 0, n: 2, index: 0 },
        'le score au nombre SERVI, égal au rendu direct');
    assert.equal(beats[3][0].battle, null, 'la flèche se rétracte, le combat levé');
});

test('le même dégât lu par l’attaquant : la carte nommée par sa place reste de dos', () => {
    const step = { sequence: 39, kind: 'imposed', seat: null,
        moves: [clash('s0-c00', 7000, 5000, true), life(0, 'life', 'hand', 's0-hand-03', true)] };
    const data = served({ forSeat: 1, step, zones0: { hand: hiddenCards(0, 'hand', 4),
        life: hiddenCards(0, 'life', 2) } });
    const beats = plan(data, 1);
    assert.deepEqual(ops(beats), [['clash'], ['life'], ['score'], ['band']]);
    assert.deepEqual(beats[1][0].card, { id: 's0-hand-03', number: null }, 'privée : aucun numéro, de dos');
    assert.equal(beats[2][0].n, 2);
});

test('le dégât au Leader adverse, lu par le joueur (sa 4.10) : la carte entre de dos dans la main adverse', () => {
    const step = { sequence: 60, kind: 'imposed', seat: null, moves: [
        clash('s1-c00', 6000, 5000, true, 's0-c00'), life(1, 'life', 'hand', 's1-hand-02', true)] };
    const data = served({ step, zones1: { hand: hiddenCards(1, 'hand', 3), life: hiddenCards(1, 'life', 1) } });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['clash'], ['life'], ['score'], ['band']]);
    assert.deepEqual(beats[1][0].card.number, null);
    assert.deepEqual([beats[2][0].seat, beats[2][0].n], [1, 1]);
});

test('le Personnage mis K.O. sans DON!! : la comparaison dit K.O., le tampon, puis le Trash', () => {
    // Le `ko` servi (E5/4.20) dit le K.O. depuis la 4.13, au combat comme par un effet : le `clash` ne le devine plus.
    const step = { sequence: 269, kind: 'imposed', seat: null, moves: [clash('s0-c05', 3000, 2000, true),
        { kind: 'ko', card: 's0-c05' }, { kind: 'move', card: 's0-c05', from: { seat: 0, zone: 'character' }, to: { seat: 0, zone: 'trash' },
            faceDown: false }] };
    const data = served({ step, zones0: { character: [], trash: [card('s0-c05', 'OP15-020')] } });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['clash'], ['ko'], ['band']]);
    assert.deepEqual(beats[0][0].verdict.key, 'clash.ko');
    assert.equal(beats[0][0].target.number, 'OP15-020', 'la carte K.O. nommée par l’état reçu, au Trash');
    assert.deepEqual({ ...beats[1][0], index: 0 }, { op: 'ko', card: { id: 's0-c05' },
        from: { seat: 0, zone: 'character' }, to: { seat: 0, zone: 'trash' }, returning: null, index: 0 });
});

test('le Personnage mis K.O. avec ses DON!! : elles reviennent épuisées PENDANT le K.O. (B13, 5.3.9), un seul temps', () => {
    const step = { sequence: 69, kind: 'imposed', seat: null, moves: [clash('s0-c05', 3000, 2000, true),
        { kind: 'ko', card: 's0-c05' }, { kind: 'don', seat: 0, count: 2, from: 'given', to: 'rested', card: 's0-c05' },
        { kind: 'move', card: 's0-c05', from: { seat: 0, zone: 'character' }, to: { seat: 0, zone: 'trash' },
            faceDown: false }] };
    const data = served({ step, zones0: { character: [], trash: [card('s0-c05', 'OP15-020')] },
        don0: [{ id: 's0-d00', state: 'rested' }, { id: 's0-d01', state: 'rested' }] });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['clash'], ['ko'], ['band']]);
    const back = beats[1][0].returning;
    assert.deepEqual([back.op, back.from, back.to, back.count, back.card], ['don', 'given', 'rested', 2, 's0-c05']);
});

test('l’attaque ratée : la comparaison perdue, la flèche se rétracte, puis le Contre tombe à la puissance servie', () => {
    const step = { sequence: 32, kind: 'imposed', seat: null, moves: [clash('s0-c00', 3000, 7000, false),
        { kind: 'expire', seat: 0, cards: ['s0-c00'] }] };
    const data = served({ step });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['clash'], ['band'], ['expire']], 'B5 : rebond, rétractée, puis les bonus');
    assert.equal(beats[0][0].won, false);
    assert.deepEqual(beats[0][0].verdict.key, 'clash.failed');
    assert.deepEqual(beats[2][0].cards, [{ id: 's0-c00', power: 5000 }], 'la puissance SERVIE revenue');
    assert.equal(clashHtml(readBoard(data, 0), CATALOGUE, EN), '', 'posé : plus de combat compact');
});

test('la fin du combat après un dégât : la flèche, puis les `expire` de chaque siège, chacun son temps', () => {
    const step = { sequence: 41, kind: 'imposed', seat: null, moves: [clash('s0-c00', 7000, 5000, true),
        life(0, 'life', 'hand', 's0-c12'), { kind: 'expire', seat: 1, cards: ['s1-c03'] },
        { kind: 'expire', seat: 0, cards: ['s0-c00'] }] };
    const data = served({ step, zones0: { hand: [card('s0-c12', 'OP09-096')], life: hiddenCards(0, 'life', 2) } });
    assert.deepEqual(ops(plan(data)), [['clash'], ['life'], ['score'], ['band'], ['expire'], ['expire']]);
});

test('`[Double attaque]` : deux cartes de Vie, une par temps, dans l’ordre servi, puis le score', () => {
    const step = { sequence: 77, kind: 'imposed', seat: null, moves: [clash('s0-c00', 7000, 5000, true),
        life(0, 'life', 'hand', 's0-c12'), life(0, 'life', 'hand', 's0-c13')] };
    const data = served({ step, zones0: { hand: [card('s0-c12', 'OP09-096'), card('s0-c13', 'OP09-090')],
        life: hiddenCards(0, 'life', 1) } });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['clash'], ['life'], ['life'], ['score'], ['band']]);
    assert.deepEqual(beats[0][0].verdict, { key: 'clash.damage', holes: { count: 2 } });
    assert.deepEqual(beats.slice(1, 3).map((beat) => beat[0].card.id), ['s0-c12', 's0-c13']);
    assert.equal(beats[3][0].n, 1);
});

test('`[Exil]` : la carte de Vie part au Trash, publique, retournée', () => {
    const step = { sequence: 78, kind: 'imposed', seat: null, moves: [clash('s0-c00', 7000, 5000, true),
        life(0, 'life', 'trash', 's0-c12')] };
    const data = served({ step, zones0: { trash: [card('s0-c12', 'OP09-096')], life: hiddenCards(0, 'life', 2) } });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['clash'], ['life'], ['score'], ['band']]);
    assert.deepEqual([beats[1][0].to.zone, beats[1][0].card.number], ['trash', 'OP09-096']);
});

test('un `[Déclenchement]` refusé : la carte va en main comme un dégât simple, sans comparaison, le combat continue', () => {
    const battle = { step: 'damage', attacker: 's1-c03', target: 's0-c00' };
    const step = { sequence: 44, kind: 'respond_to_trigger', seat: 0, moves: [life(0, 'life', 'hand', 's0-c12')] };
    const data = served({ step, battle, zones0: { hand: [card('s0-c12', 'OP09-096')], life: hiddenCards(0, 'life', 2) } });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['life'], ['score'], ['band']]);
    assert.equal(beats[2][0].battle.step, 'damage');
});

test('un rang `partial` : la comparaison se joue, aucune carte ne voyage', () => {
    const step = { sequence: 179, kind: 'imposed', seat: null, partial: true, moves: [clash('s0-c05', 3000, 2000, true),
        { kind: 'move', card: 's0-c05', from: { seat: 0, zone: 'character' }, to: { seat: 0, zone: 'trash' },
            faceDown: false }] };
    assert.deepEqual(ops(plan(served({ step, zones0: { character: [], trash: [card('s0-c05', 'OP15-020')] } }))),
        [['clash'], ['band']]);
});

test('le coup final : la comparaison, la flèche rétractée, puis la fin — `battle` resté à `end`, sans `expire`', () => {
    const step = { sequence: 90, kind: 'imposed', seat: null, moves: [clash('s0-c00', 7000, 5000, true),
        { kind: 'game_over', result: 'victory', winner: 1, causes: ['no_life', null] }] };
    const data = served({ step, battle: { step: 'end', attacker: 's1-c03', target: 's0-c00' },
        zones0: { life: [] }, outcome: { result: 'victory', winner: 1 } });
    const beats = plan(data);
    // La démo B10 : `unstrike`, PUIS le tampon sur le Leader et la bannière (E6/4.22).
    assert.deepEqual(ops(beats), [['clash'], ['band'], ['end']]);
    assert.deepEqual(beats[0][0].verdict.key, 'clash.final');
    assert.equal(beats[1][0].battle, null);
    assert.deepEqual(beats[2][0], { op: 'end', result: 'victory', winner: 1, causes: ['no_life', null], index: 0 });
});

test('un rang joué : la comparaison, la Vie, le score, la flèche, les bonus, le journal, puis la pose', async () => {
    const step = { sequence: 41, kind: 'imposed', seat: null, moves: [clash('s0-c00', 7000, 5000, true),
        life(0, 'life', 'hand', 's0-c12'), { kind: 'expire', seat: 1, cards: ['s1-c03'] }] };
    const data = served({ step, zones0: { hand: [card('s0-c12', 'OP09-096')], life: hiddenCards(0, 'life', 2) } });
    const calls = [];
    const prims = new Proxy({}, { get: (_, op) => (op === 'pose' ? () => calls.push('pose')
        : (call) => calls.push(op === 'log' ? `log:${call.map((line) => line.id)}` : op)) });
    await playStep(readStep(data), readBoard(data, 0), 0, [{ id: '41:0' }], prims);
    assert.deepEqual(calls, ['clash', 'life', 'score', 'band', 'expire', 'log:41:0', 'pose']);
});

test('la comparaison affichée : les deux puissances servies, le signe de l’issue, le verdict — deux langues', () => {
    const won = plan(served({ step: { sequence: 39, kind: 'imposed', seat: null,
        moves: [clash('s0-c00', 7000, 5000, true), life(0, 'life', 'hand', 's0-c12')] },
    zones0: { hand: [card('s0-c12', 'OP09-096')] } }))[0][0];
    const html = clashResultHtml(won, CATALOGUE, EN);
    assert.match(html, /op-clash__side--atk.*Marco.*op-clash__total">7000/);
    assert.match(html, /op-clash__side--def.*Ace.*op-clash__total">5000/);
    assert.match(html, /op-clash__sign">≥<.*op-clash__verdict">1 damage</);
    assert.doesNotMatch(html, /is-losing/);
    assert.match(clashResultHtml(won, CATALOGUE, FR), /op-clash__verdict">Dégâts : 1</);

    const lost = plan(served({ step: { sequence: 32, kind: 'imposed', seat: null,
        moves: [clash('s0-c00', 3000, 7000, false)] } }))[0][0];
    const failed = clashResultHtml(lost, CATALOGUE, EN);
    assert.match(failed, /class="op-clash is-losing"/);
    assert.match(failed, /op-clash__sign">&lt;<.*op-clash__verdict">Nothing happens</);
    assert.match(clashResultHtml(lost, CATALOGUE, FR), /Rien ne se passe/);
});
