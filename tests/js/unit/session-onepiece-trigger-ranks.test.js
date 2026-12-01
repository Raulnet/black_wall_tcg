/*
 * Les rangs de remplacement, de `[Déclenchement]` et de fin de partie, à l'écran (one-piece E6/4.41, E5/5.2.5, E5/5.2.6,
 * E5/5.2.7) : les temps que le lecteur de pas donne aux rangs RÉELS des fiches moteur. Les mouvements sont recopiés de
 * ces rangs, servis au siège 0 et au siège 1, relevés par une sonde jetée après lecture (`StepMoves::served()` sur les
 * parties du protocole CPU contre CPU, `DraftRanks`) ; la partie, la graine et le rang sont nommés à chaque fois. Les
 * sous-cas qu'aucune partie humain contre CPU sondée n'a servis à l'écran (R2, D1d, D1e) ne sont tenus qu'ici.
 *
 * Le DOM n'est pas ici : l'e2e (`session-onepiece-trigger-ranks.spec.js`) le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { planStep } from '../../../public/js/session-onepiece/board-step.js';

const TURN = 8;
const card = (id, number, arrived = 0) => ({ id, card: number, arrived });
const hidden = (id) => ({ id, hidden: true });

/**
 * Un rang servi au siège `forSeat` : Leaders, Personnages, mains, Défausses, la Vie (cachée), le combat, les cartes
 * hors de toute zone (`resolution.outside`) et l'issue donnés ; une carte d'une main est vue de son seul siège.
 */
function served({ forSeat, battle = null, moves = [], kind = 'imposed', sequence = 100, seats, outside = [],
    outcome = null, partial = false }) {
    const zones = (position) => {
        const own = seats[position];
        const hand = (own.hand ?? []).map(([id, number], at) => (position === forSeat ? card(id, number)
            : hidden(`s${position}-hand-${String(at).padStart(2, '0')}`)));

        return { leader: [card(`s${position}-c00`, own.leader)], character: (own.characters ?? [])
            .map(([id, number, arrived]) => card(id, number, arrived ?? 0)), hand,
        trash: (own.trash ?? []).map(([id, number]) => card(id, number)), deck: [], stage: [],
        life: (own.life ?? []).map((id) => hidden(id)) };
    };
    const step = { sequence, kind, seat: kind === 'imposed' ? null : 0, moves, ...(partial ? { partial } : {}) };

    return {
        sequence,
        status: outcome ? 'finished' : 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat, sequence,
            state: { turn: TURN, phase: 'main', activeSeat: 0, firstPlayer: 0, battle,
                resolution: outside.length > 0 ? { outside: outside.map(([id, number]) => card(id, number)) } : null,
                seats: [0, 1].map((position) => ({ seat: position, zones: zones(position), don: [] })) },
            awaiting: null, advance: false, outcome, step, journal: [], legalActions: [], derived: {},
        },
    };
}

function plan(after, before, viewer) {
    const model = readBoard(after, viewer);

    return planStep(readStep(after), model, model.viewer, before ? readBoard(before, viewer) : null);
}

/** Un temps réduit à ce qu'on compare : la primitive, et l'étape d'une bande (`+` quand la flèche s'y rétracte). */
const brief = (beats) => beats.map((beat) => beat.map((call) => (call.op === 'band'
    ? `band:${call.battle?.step ?? 'null'}${call.retract ? '+' : ''}` : call.op)));

const battle = (step, attacker, target, extra = {}) => ({ step, attacker, target, damages: null, replacement: null,
    ...extra });

// BLACK contre ROBIN, graine 2, rang 30 (protocole ; à l'écran : Kaido contre Robin, graine 1, rang 47) : le
// `[Déclenchement]` d'EB05-056 « Play this card » — la carte d'aucune zone jouée sur le terrain, son `[Jouée]` qui
// s'ouvre et demande, puis le `[Déclenchement]` exécuté ; le combat reste à l'étape de Dégât.
const PLAY_THIS = [
    { kind: 'move', card: 's1-c09', from: { seat: 1, zone: 'outside' }, to: { seat: 1, zone: 'character' },
        faceDown: false },
    { kind: 'effect', seat: 1, card: 's1-c09', effect: 't0', window: 'on_play', outcome: null },
    { kind: 'effect', seat: 1, card: 's1-c09', effect: 'g0', window: 'trigger', outcome: 'executed' },
];
const AT_DAMAGE = battle('damage', 's0-c00', 's1-c00', { damages: 0 });
const PLAY_SEATS = [{ leader: 'OP09-081' }, { leader: 'EB05-010', characters: [['s1-c09', 'EB05-056', TURN]] }];

test('D3 : « Play this card » — la carte va du panneau « En jeu » à son emplacement, puis ses effets — deux sièges',
    () => {
        for (const viewer of [0, 1]) {
            const after = served({ forSeat: viewer, moves: PLAY_THIS, seats: PLAY_SEATS, battle: AT_DAMAGE,
                sequence: 30 });
            const before = served({ forSeat: viewer, sequence: 29, battle: AT_DAMAGE, outside: [['s1-c09', 'EB05-056']],
                seats: [PLAY_SEATS[0], { leader: 'EB05-010' }] });
            const beats = plan(after, before, viewer);
            assert.deepEqual(brief(beats), [['move'], ['effect'], ['effect']], `siège ${viewer}`);
            const [play] = beats[0];
            assert.deepEqual([play.from.zone, play.to.zone, play.card.id], ['outside', 'character', 's1-c09']);
            // Publique avant comme après : ni retournement, ni carte cachée ; « Played this turn » à l'arrivée.
            assert.equal(play.flip, false);
            assert.equal(play.card.hidden, false);
            assert.equal(play.played, true);
        }
    });

// KOALA contre ROBIN, graine 2, rang 24 (protocole ; à l'écran : graine 1, rang 53) : le « quand » d'OP12-081 servi
// AVANT la pose qui l'ouvre (question 1 de la E5/5.2.6, l'ordre servi), puis la carte jouée, puis son
// `[Déclenchement]`.
test('D3 avec le « quand » d’OP12-081 : l’ordre servi est joué tel quel, la carte voyage entre les deux effets', () => {
    const moves = [{ kind: 'effect', seat: 0, card: 's0-c00', effect: 't1', window: 'when', outcome: null },
        PLAY_THIS[0], PLAY_THIS[2]];
    const seats = [{ leader: 'OP12-081' }, PLAY_SEATS[1]];
    const after = served({ forSeat: 0, moves, seats, battle: AT_DAMAGE, sequence: 24 });
    const before = served({ forSeat: 0, sequence: 23, battle: AT_DAMAGE, outside: [['s1-c09', 'EB05-056']],
        seats: [seats[0], { leader: 'EB05-010' }] });
    assert.deepEqual(brief(plan(after, before, 0)), [['effect'], ['move'], ['effect']]);
});

test('D3 dans un rang resté `partial` (Barbe Noire contre Robin, graine 1, rang 45) : la carte posée sans voyage',
    () => {
        const after = served({ forSeat: 0, moves: PLAY_THIS, seats: PLAY_SEATS, partial: true, sequence: 45 });
        const before = served({ forSeat: 0, sequence: 44, battle: AT_DAMAGE, outside: [['s1-c09', 'EB05-056']],
            seats: [PLAY_SEATS[0], { leader: 'EB05-010' }] });
        const ops = plan(after, before, 0).flat().map((call) => call.op);
        assert.ok(!ops.includes('move'), 'aucun trajet dans un rang `partial`');
        assert.ok(ops.includes('effect'));
    });

// KAIDO contre ROBIN, graine 2, rang 186 : le `[Déclenchement]` d'OP07-076 en file, exécuté dans le rang, puis sa
// carte du panneau au Trash, puis la fin du combat.
test('D2 : l’effet en file, puis la carte du panneau au Trash, puis la flèche rétractée — deux sièges', () => {
    const moves = [{ kind: 'effect', seat: 0, card: 's0-c44', effect: 'g0', window: 'trigger', outcome: 'executed' },
        { kind: 'move', card: 's0-c44', from: { seat: 0, zone: 'outside' }, to: { seat: 0, zone: 'trash' },
            faceDown: false }];
    for (const viewer of [0, 1]) {
        const seats = [{ leader: 'OP09-081', trash: [['s0-c44', 'OP07-076']] }, { leader: 'EB05-010' }];
        const after = served({ forSeat: viewer, moves, seats, sequence: 186 });
        const before = served({ forSeat: viewer, sequence: 185, battle: battle('damage', 's1-c00', 's0-c00',
            { damages: 0 }), outside: [['s0-c44', 'OP07-076']], seats: [{ leader: 'OP09-081' }, seats[1]] });
        assert.deepEqual(brief(plan(after, before, viewer)), [['effect'], ['release'], ['band:null']],
            `siège ${viewer}`);
    }
});

// BLACK contre ROBIN, graine 1, rang 398 : le `[Déclenchement]` d'OP14-108 met un Personnage adverse K.O.
test('D1d : le K.O. de l’effet, la carte du panneau au Trash, la flèche, puis la valeur qui retombe — deux sièges',
    () => {
        const moves = [{ kind: 'ko', card: 's0-c06' },
            { kind: 'move', card: 's0-c06', from: { seat: 0, zone: 'character' }, to: { seat: 0, zone: 'trash' },
                faceDown: false },
            { kind: 'move', card: 's1-c29', from: { seat: 1, zone: 'outside' }, to: { seat: 1, zone: 'trash' },
                faceDown: false },
            { kind: 'expire', seat: 1, cards: ['s1-c26'], modifies: 'power' }];
        for (const viewer of [0, 1]) {
            const seats = [{ leader: 'OP09-081', trash: [['s0-c06', 'OP09-090']] },
                { leader: 'EB05-010', characters: [['s1-c26', 'EB05-050']], trash: [['s1-c29', 'OP14-108']] }];
            const after = served({ forSeat: viewer, moves, seats, sequence: 398 });
            const before = served({ forSeat: viewer, sequence: 397, battle: battle('damage', 's0-c00', 's1-c00',
                { damages: 0 }), outside: [['s1-c29', 'OP14-108']], seats: [
                { leader: 'OP09-081', characters: [['s0-c06', 'OP09-090']] }, { ...seats[1], trash: [] }] });
            assert.deepEqual(brief(plan(after, before, viewer)), [['ko'], ['release'], ['band:null'], ['expire']],
                `siège ${viewer}`);
        }
    });

// KAIDO contre ROBIN, graine 6, rang 68 : le `[Déclenchement]` d'OP14-118 joue un Personnage de la main du CPU.
test('D1e : le Personnage joué de la main, retourné chez l’adversaire, puis la carte du panneau au Trash', () => {
    for (const viewer of [0, 1]) {
        const moves = [{ kind: 'move', card: 's1-c18', ...(viewer === 0 ? { revealed: 's1-hand-02' } : {}),
            from: { seat: 1, zone: 'hand' }, to: { seat: 1, zone: 'character' }, faceDown: false },
        { kind: 'move', card: 's1-c49', from: { seat: 1, zone: 'outside' }, to: { seat: 1, zone: 'trash' },
            faceDown: false }];
        const seats = [{ leader: 'OP17-058' },
            { leader: 'EB05-010', characters: [['s1-c18', 'EB05-050', TURN]], trash: [['s1-c49', 'OP14-118']] }];
        const after = served({ forSeat: viewer, moves, seats, sequence: 68 });
        const before = served({ forSeat: viewer, sequence: 67, battle: battle('damage', 's0-c00', 's1-c00',
            { damages: 0 }), outside: [['s1-c49', 'OP14-118']], seats: [seats[0], { leader: 'EB05-010',
            hand: [['s1-c40', 'OP14-108'], ['s1-c41', 'OP14-108'], ['s1-c18', 'EB05-050']] }] });
        const beats = plan(after, before, viewer);
        assert.deepEqual(brief(beats), [['move'], ['release'], ['band:null']], `siège ${viewer}`);
        assert.equal(beats[0][0].card.reveal ?? null, viewer === 0 ? 'EB05-050' : null);
    }
});

// BLACK contre KOALA, graine 1, rang 146 : le reste d'un « regarder 3 » d'OP09-096 à la défausse.
test('D1b : les trois cartes du deck au Trash, puis la carte du panneau', () => {
    const mill = (id) => ({ kind: 'move', card: id, from: { seat: 0, zone: 'deck' }, to: { seat: 0, zone: 'trash' },
        faceDown: false });
    const moves = [mill('s0-c10'), mill('s0-c39'), mill('s0-c05'), { kind: 'move', card: 's0-c43',
        from: { seat: 0, zone: 'outside' }, to: { seat: 0, zone: 'trash' }, faceDown: false }];
    const seats = [{ leader: 'OP09-081', trash: [['s0-c10', 'OP09-090'], ['s0-c39', 'ST27-003'],
        ['s0-c05', 'OP09-089'], ['s0-c43', 'OP09-096']] }, { leader: 'OP12-081' }];
    const after = served({ forSeat: 0, moves, seats, sequence: 146 });
    const before = served({ forSeat: 0, sequence: 145, battle: battle('damage', 's1-c00', 's0-c00', { damages: 0 }),
        outside: [['s0-c43', 'OP09-096']], seats: [{ leader: 'OP09-081' }, seats[1]] });
    const ops = brief(plan(after, before, 0)).flat();
    assert.deepEqual(ops.slice(-2), ['release', 'band:null']);
    assert.equal(ops.filter((op) => op === 'mill').length, 3);
});

// BLACK contre ROBIN, graine 1, rang 90 (à l'écran : graine 2, rang 144) : la demande du remplacement d'un dégât.
test('R1 : la comparaison gagnée dit « touché » sans compter de Vie, la bande reste au Dégât, la flèche aussi — deux '
    + 'sièges', () => {
    for (const viewer of [0, 1]) {
        const moves = [{ kind: 'clash', attacker: 's0-c00', target: 's1-c00', attack: 5000, defense: 5000, won: true }];
        const seats = [{ leader: 'OP09-081' }, { leader: 'EB05-010', characters: [['s1-c20', 'EB05-052']],
            life: ['s1-life-00', 's1-life-01'] }];
        const after = served({ forSeat: viewer, moves, seats, sequence: 90, battle: battle('damage', 's0-c00',
            's1-c00', { damages: 1, replacement: 'asked' }) });
        const before = served({ forSeat: viewer, sequence: 89, seats, battle: battle('damage', 's0-c00', 's1-c00') });
        const beats = plan(after, before, viewer);
        assert.deepEqual(brief(beats), [['clash']], `siège ${viewer}`);
        assert.deepEqual(beats[0][0].verdict, { key: 'clash.hit', holes: {} });
    }
});

// KAIDO contre ROBIN, graine 7, rangs 321 et 322 : la demande du remplacement d'un K.O. en combat (le défenseur est le
// siège 0), puis son refus — le K.O. part, le combat reste à la Fin.
const R2_SEATS = [{ leader: 'OP09-081', characters: [['s0-c27', 'EB05-052']] }, { leader: 'OP12-081' }];
const AT_END = battle('end', 's1-c00', 's0-c27');

test('R2 : la comparaison gagnée sur un Personnage, sans K.O. — « touché », la bande à la Fin, la flèche reste — deux '
    + 'sièges', () => {
    for (const viewer of [0, 1]) {
        const moves = [{ kind: 'clash', attacker: 's1-c00', target: 's0-c27', attack: 13000, defense: 9000,
            won: true }];
        const after = served({ forSeat: viewer, moves, seats: R2_SEATS, sequence: 321, battle: AT_END });
        const before = served({ forSeat: viewer, sequence: 320, seats: R2_SEATS,
            battle: battle('damage', 's1-c00', 's0-c27') });
        const beats = plan(after, before, viewer);
        assert.deepEqual(brief(beats), [['clash'], ['band:end']], `siège ${viewer}`);
        assert.deepEqual(beats[0][0].verdict, { key: 'clash.hit', holes: {} });
    }
});

test('R2 refusé : l’effet de remplacement refusé, le K.O., puis la flèche rétractée sur la bande déjà à la Fin — deux '
    + 'sièges', () => {
    for (const viewer of [0, 1]) {
        const moves = [{ kind: 'effect', seat: 0, card: 's0-c27', effect: 't0', window: 'replacement',
            outcome: 'not_activated' }, { kind: 'ko', card: 's0-c27' }, { kind: 'move', card: 's0-c27',
            from: { seat: 0, zone: 'character' }, to: { seat: 0, zone: 'trash' }, faceDown: false }];
        const seats = [{ leader: 'OP09-081', trash: [['s0-c27', 'EB05-052']] }, R2_SEATS[1]];
        const after = served({ forSeat: viewer, kind: 'respond_to_effect', moves, seats, sequence: 322,
            battle: AT_END });
        const before = served({ forSeat: viewer, sequence: 321, seats: R2_SEATS, battle: AT_END });
        // La bande est déjà à « Fin » : rien à écrire, mais la cible mise K.O. dans ce rang rétracte la flèche (B6).
        assert.deepEqual(brief(plan(after, before, viewer)), [['effect'], ['ko'], ['band:end+']], `siège ${viewer}`);
    }
});

test('R5 appliqué (Barbe Noire contre Robin, graine 1, rang 94) : rien ne bouge que la flèche rétractée', () => {
    const seats = [{ leader: 'OP09-081' }, { leader: 'EB05-010' }];
    const after = served({ forSeat: 0, seats, sequence: 94 });
    const before = served({ forSeat: 0, sequence: 93, seats, battle: battle('damage', 's0-c00', 's1-c00',
        { damages: 0, replacement: 'settled' }) });
    assert.deepEqual(brief(plan(after, before, 0)), [['band:null']]);
});

test('R5, un `[Déclenchement]` fini (Barbe Noire contre Robin, graine 7, rang 485) : la carte du panneau au Trash, '
    + 'puis la flèche', () => {
    const moves = [{ kind: 'move', card: 's1-c24', from: { seat: 1, zone: 'outside' }, to: { seat: 1, zone: 'trash' },
        faceDown: false }];
    const seats = [{ leader: 'OP09-081' }, { leader: 'EB05-010', trash: [['s1-c24', 'EB05-055']] }];
    const after = served({ forSeat: 0, moves, seats, sequence: 485 });
    const before = served({ forSeat: 0, sequence: 484, outside: [['s1-c24', 'EB05-055']], seats: [seats[0],
        { leader: 'EB05-010' }], battle: battle('damage', 's0-c27', 's1-c00', { damages: 0, replacement: 'settled' }) });
    assert.deepEqual(brief(plan(after, before, 0)), [['release'], ['band:null']]);
});

const OVER = { result: 'victory', winner: 0, causes: [null, 'no_life'] };

for (const [label, rank, head] of [
    ['KOALA contre KAIDO, graine 10, rang 479 : l’`[Attaque adverse]` clos sans cible', 479, []],
    ['KOALA contre ROBIN, graine 3, rang 206 : le « quand » d’OP12-081 exécuté', 206,
        [{ kind: 'effect', seat: 0, card: 's0-c00', effect: 't0', window: 'when', outcome: 'executed' }]],
]) {
    test(`le rang final, ${label} — l’effet, la comparaison, la flèche, puis le tampon de fin — deux sièges`, () => {
        for (const viewer of [0, 1]) {
            const moves = [...head, { kind: 'clash', attacker: 's0-c00', target: 's1-c00', attack: 5000,
                defense: 5000, won: true }, { kind: 'game_over', ...OVER }];
            const seats = [{ leader: 'OP12-081' }, { leader: 'OP17-058' }];
            const after = served({ forSeat: viewer, moves, seats, sequence: rank, outcome: OVER,
                battle: battle('end', 's0-c00', 's1-c00', { damages: 0 }) });
            const before = served({ forSeat: viewer, sequence: rank - 1, seats,
                battle: battle(head.length > 0 ? 'attack' : 'block', 's0-c00', 's1-c00') });
            const beats = plan(after, before, viewer);
            const expected = [...head.map(() => ['effect']), ['clash'], ['band:null'], ['end']];
            assert.deepEqual(brief(beats), expected, `siège ${viewer}`);
            assert.equal(beats[head.length][0].verdict.key, 'clash.final');
        }
    });
}

// KAIDO contre ROBIN, graine 4, rang 167 : parti de l'étape de Contre, le `[Contre]` d'OP14-118 (son `mark`), le K.O.
// qui ouvre le « quand » d'EB05-010, le combat gardé à la Fin.
test('EB05-010 : l’effet et ses deux marques, la comparaison, le K.O., la flèche rétractée sur la bande « Fin »', () => {
    const moves = [{ kind: 'effect', seat: 1, card: 's1-c00', effect: 't0', window: 'when', outcome: 'executed' },
        { kind: 'mark', seat: 1, cards: [{ card: 's1-c00' }], modifies: 'once_per_turn', name: 't0',
            until: 'this_turn' },
        { kind: 'mark', seat: 1, cards: [{ card: 's0-c15' }], modifies: 'cannot', name: 'attack', until: 'this_turn' },
        { kind: 'clash', attacker: 's0-c08', target: 's1-c01', attack: 2000, defense: 1000, won: true },
        { kind: 'ko', card: 's1-c01' },
        { kind: 'move', card: 's1-c01', from: { seat: 1, zone: 'character' }, to: { seat: 1, zone: 'trash' },
            faceDown: false }];
    for (const viewer of [0, 1]) {
        const seats = [{ leader: 'OP09-081', characters: [['s0-c08', 'OP09-090'], ['s0-c15', 'OP09-089']] },
            { leader: 'EB05-010', trash: [['s1-c01', 'EB05-050']] }];
        const after = served({ forSeat: viewer, moves, seats, sequence: 167, battle: battle('end', 's0-c08', 's1-c01') });
        const before = served({ forSeat: viewer, sequence: 166, battle: battle('counter', 's0-c08', 's1-c01'),
            seats: [seats[0], { leader: 'EB05-010', characters: [['s1-c01', 'EB05-050']] }] });
        assert.deepEqual(brief(plan(after, before, viewer)),
            [['effect'], ['mark'], ['mark'], ['clash'], ['ko'], ['band:end+']], `siège ${viewer}`);
    }
});
