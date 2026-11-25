/*
 * Le [Déclenchement], [Double attaque] et [Exil] à l'écran (one-piece E6/4.20). Un `[Déclenchement]` écrit trois rangs
 * (E5/4.26, relevé) : A, la comparaison seule, la demande `trigger` posée au défenseur sur le dessus de sa Vie ; B, le
 * fait `respond_to_trigger` — refusé `life → hand`, activé `life → outside` ; C, l'étape de Dégât reprise et la Fin,
 * précédées d'`outside → trash` quand rien de l'effet ne reste. Chaque fois la suite de primitives attendue, pour les
 * deux sièges, et LE SECRET : chez l'adversaire, un refus joue la suite exacte d'un dégât simple.
 *
 * Les formes sont celles que le serveur sert (`TriggerStepsTest`, `GameSessionOnePieceTriggerTest`), réduites à ce
 * qu'on éprouve. Le DOM n'est pas ici : l'e2e `session-onepiece-trigger.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml, inPlayHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { triggerAnswers, triggerCard } from '../../../public/js/session-onepiece/board-trigger.js';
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
    'OP17-019': { name: 'Snot-Nosed Brats', category: 'evenement', cost: 1 },
};

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });
const hidden = (seat, zone, n, from = 0) => Array.from({ length: n },
    (_, i) => ({ id: `s${seat}-${zone}-${String(i + from).padStart(2, '0')}`, hidden: true }));
const move = (cardId, seat, from, to, extra = {}) => ({ kind: 'move', card: cardId, hidden: false,
    from: { seat, zone: from }, to: { seat, zone: to }, faceDown: false, ...extra });
const clash = (attacker, target, attack = 6000, defense = 5000) => ({ kind: 'clash', attacker, target, attack,
    defense, won: true });

/** Le CPU (siège 1) attaque le Leader du joueur (`s0-c00`) avec Marco (`s1-c03`). */
const AT_PLAYER = { step: 'damage', attacker: 's1-c03', target: 's0-c00' };
/** Le joueur (siège 0) attaque le Leader du CPU (`s1-c00`) avec son Leader. */
const AT_CPU = { step: 'damage', attacker: 's0-c00', target: 's1-c00' };

/**
 * Un rang servi au siège `forSeat`. `zones0`, `zones1` remplacent les zones servies ; `outside`, les cartes hors de
 * toute zone (`resolution.outside`) ; `awaiting` et `actions`, la demande et ses réponses servies à ce siège.
 */
function served({ forSeat = 0, step, battle = null, zones0 = {}, zones1 = {}, outside = [], awaiting = null,
    actions = [], journal = [] } = {}) {
    const seat = (position, zones) => ({ seat: position, don: [],
        zones: { deck: [], hand: [], trash: [], stage: [], character: [], life: hidden(position, 'life', 3),
            ...zones } });

    return {
        sequence: step?.sequence ?? 10,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat,
            sequence: step?.sequence ?? 10,
            state: { turn: 6, phase: 'main', activeSeat: battle?.attacker?.startsWith('s0') ? 0 : 1, firstPlayer: 0,
                battle, resolution: outside.length > 0 ? { outside } : null,
                seats: [
                    seat(0, { leader: [card('s0-c00', 'OP16-001')], ...zones0 }),
                    seat(1, { leader: [card('s1-c00', 'OP15-001')],
                        character: [card('s1-c03', 'OP09-090', { state: 'rested' })], ...zones1 }),
                ] },
            awaiting, advance: awaiting === null, outcome: null, step, journal, legalActions: actions,
            derived: { 's0-c00': { power: 5000 }, 's1-c00': { power: 5000 }, 's1-c03': { power: 6000 } },
        },
    };
}

/** Les temps d'un rang, lu par `viewer`, sur le plateau `before` posé avant lui. */
function plan(data, viewer, before = null) {
    const model = readBoard(data, viewer);

    return planStep(readStep(data), model, model.viewer, before === null ? null : readBoard(before, viewer));
}

const ops = (beats) => beats.map((beat) => beat.map((call) => call.op));

/** Le plateau posé pendant le combat, au rang d'avant (l'étape de Contre réglée). */
const counterRank = (battle, forSeat) => served({ forSeat, battle: { ...battle, step: 'counter' },
    step: { sequence: 9, kind: 'no_counter', seat: 1, moves: [] } });

const ASKED = { kind: 'trigger', seat: 0, about: ['s0-c12'] };
const ANSWERS = [{ id: 'reveal_trigger:s0-c12', kind: 'reveal_trigger', designates: ['s0-c12'] },
    { id: 'add_to_hand:s0-c12', kind: 'add_to_hand', designates: ['s0-c12'] }];
/** La Vie du joueur pendant sa demande : le dessus lui est servi face visible, le reste caché. */
const ASKED_LIFE = [card('s0-c12', 'OP09-090'), ...hidden(0, 'life', 2, 1)];

test('la demande `trigger` posée au joueur : la carte au panneau, la question, « Activate » et « keep it » servis', () => {
    const data = served({ battle: AT_PLAYER, awaiting: ASKED, actions: ANSWERS, zones0: { life: ASKED_LIFE },
        step: { sequence: 10, kind: 'imposed', seat: null, moves: [clash('s1-c03', 's0-c00')] } });
    const model = readBoard(data, 0);
    assert.equal(triggerCard(model).number, 'OP09-090', 'la carte que la demande nomme, lue dans la Vie servie');
    assert.deepEqual(triggerAnswers(model.actions), { activate: 'reveal_trigger:s0-c12', keep: 'add_to_hand:s0-c12' });
    const ask = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(ask, /data-ask-kind="trigger"/);
    assert.match(ask, /<p class="op-side__q">Activate the \[Trigger\] of <b>Marco<\/b>\?<\/p>/);
    assert.match(ask, /Only you see this card\. Declined, it goes to your hand without being shown\./);
    assert.match(ask, /data-answer="reveal_trigger:s0-c12" data-key="enter">Activate <kbd>Enter<\/kbd>/);
    assert.match(ask, /data-answer="add_to_hand:s0-c12" data-key="escape">Don&#39;t activate — keep it <kbd>Esc<\/kbd>/);
    const fr = askHtml(model, FR, { live: true, catalogue: CATALOGUE });
    assert.match(fr, /Activer le \[Déclenchement\] de <b>Marco<\/b> \?/);
    assert.match(fr, /Ne pas activer — la garder <kbd>Échap<\/kbd>/);
    const panel = inPlayHtml(model, CATALOGUE, EN);
    assert.match(panel, /data-in-play-trigger="asked"/);
    assert.match(panel, /data-card="OP09-090"/);
    assert.match(panel, /A Life card with \[Trigger\]: only you see it\./);
});

test('la même demande, chez l’adversaire : rien — ni la carte, ni la question, le panneau garde l’attaquant', () => {
    const data = served({ forSeat: 1, battle: AT_PLAYER, zones0: { life: hidden(0, 'life', 3) },
        step: { sequence: 10, kind: 'imposed', seat: null, moves: [clash('s1-c03', 's0-c00')] } });
    const model = readBoard(data, 1);
    assert.equal(triggerCard(model), null);
    assert.doesNotMatch(askHtml(model, EN, { live: true, catalogue: CATALOGUE }), /Trigger|trigger/);
    const panel = inPlayHtml(model, CATALOGUE, EN);
    assert.doesNotMatch(panel, /data-in-play-trigger/);
    assert.match(panel, /data-card="OP09-090"/, 'Marco, qui attaque');
});

test('le rang coupé (A), pour les deux sièges : la comparaison dit le dégât, la bande ne se rejoue pas', () => {
    const step = { sequence: 10, kind: 'imposed', seat: null, moves: [clash('s1-c03', 's0-c00')] };
    for (const viewer of [0, 1]) {
        const data = served({ forSeat: viewer, battle: AT_PLAYER, step, awaiting: viewer === 0 ? ASKED : null });
        const beats = plan(data, viewer, counterRank(AT_PLAYER, viewer));
        assert.deepEqual(ops(beats), [['clash']], `siège ${viewer}`);
        assert.deepEqual(beats[0][0].verdict, { key: 'clash.damage', holes: { count: 1 } });
        assert.deepEqual(ops(plan(data, viewer)), [['clash'], ['band']], 'sans le plateau d’avant, la bande d’avant');
    }
    const double = served({ battle: { ...AT_PLAYER, damages: 1 }, step, awaiting: ASKED });
    assert.deepEqual(plan(double, 0)[0][0].verdict.holes, { count: 2 }, '`[Double attaque]` : le dégât restant compté');
    const replaced = served({ battle: { ...AT_PLAYER, replacement: 'asked' }, step });
    assert.equal(plan(replaced, 0)[0][0].verdict.key, 'clash.hit', 'un remplacement demandé : aucun dégât annoncé');
});

test('activé, lu par le joueur (B) : la carte de Vie au panneau, retournée, puis le score', () => {
    const data = served({ battle: AT_PLAYER, outside: [card('s0-c12', 'OP09-090')],
        zones0: { life: hidden(0, 'life', 2, 1) },
        step: { sequence: 11, kind: 'respond_to_trigger', seat: 0, moves: [move('s0-c12', 0, 'life', 'outside')] } });
    const before = served({ battle: AT_PLAYER, awaiting: ASKED, zones0: { life: ASKED_LIFE },
        step: { sequence: 10, kind: 'imposed', seat: null, moves: [] } });
    const beats = plan(data, 0, before);
    assert.deepEqual(ops(beats), [['trigger'], ['score']]);
    assert.deepEqual(beats[0][0].card, { id: 's0-c12', number: 'OP09-090', at: null });
    assert.equal(beats[1][0].n, 2, 'le score au nombre servi');
    const panel = inPlayHtml(readBoard(data, 0), CATALOGUE, EN);
    assert.match(panel, /data-in-play-trigger="revealed"/, 'la pose la laisse au panneau, révélée');
    assert.match(panel, /\[Trigger\] revealed: its effect, then the Trash\./);
});

test('activé, lu par l’adversaire (B) : la carte part du dessus nommé, se retourne au panneau, à son numéro servi', () => {
    const data = served({ forSeat: 1, battle: AT_PLAYER, outside: [card('s0-c12', 'OP09-090')],
        zones0: { life: hidden(0, 'life', 2) }, step: { sequence: 11, kind: 'respond_to_trigger', seat: 0,
            moves: [move('s0-c12', 0, 'life', 'outside', { revealed: 's0-life-00' })] } });
    const beats = plan(data, 1, served({ forSeat: 1, battle: AT_PLAYER, step: { sequence: 10, kind: 'imposed',
        seat: null, moves: [] } }));
    assert.deepEqual(ops(beats), [['trigger'], ['score']]);
    assert.deepEqual(beats[0][0].card, { id: 's0-c12', number: 'OP09-090', at: 0 });
    assert.match(inPlayHtml(readBoard(data, 1), CATALOGUE, EN), /data-in-play-trigger="revealed"/);
});

test('activé, l’effet fini (C) : du panneau au Trash, puis la flèche, puis les bonus — `partial`, posé sans voyage', () => {
    const before = served({ battle: AT_PLAYER, outside: [card('s0-c12', 'OP09-090')],
        step: { sequence: 11, kind: 'respond_to_trigger', seat: 0, moves: [] } });
    const step = { sequence: 12, kind: 'imposed', seat: null, moves: [move('s0-c12', 0, 'outside', 'trash'),
        { kind: 'expire', seat: 1, cards: ['s1-c03'] }] };
    for (const viewer of [0, 1]) {
        const data = served({ forSeat: viewer, step, zones0: { trash: [card('s0-c12', 'OP09-090')] } });
        const beats = plan(data, viewer, { ...before, projection: { ...before.projection, forSeat: viewer } });
        assert.deepEqual(ops(beats), [['release'], ['band'], ['expire']], `siège ${viewer}`);
        assert.deepEqual(beats[0][0].card, { id: 's0-c12', number: 'OP09-090' });
        assert.equal(beats[1][0].battle, null, 'le combat levé sans `clash` : la flèche se rétracte');
        const partial = served({ forSeat: viewer, step: { ...step, partial: true },
            zones0: { trash: [card('s0-c12', 'OP09-090')] } });
        assert.deepEqual(ops(plan(partial, viewer, before)), [['band']], 'l’effet appliqué : la carte posée sans voyage');
    }
});

test('refusé, lu par le joueur (B) : la carte de Vie en main, de face — la 4.9 ; par l’adversaire, de dos', () => {
    const before = served({ battle: AT_PLAYER, awaiting: ASKED, zones0: { life: ASKED_LIFE },
        step: { sequence: 10, kind: 'imposed', seat: null, moves: [] } });
    const mine = served({ battle: AT_PLAYER, zones0: { hand: [card('s0-c12', 'OP09-090')],
        life: hidden(0, 'life', 2, 1) }, step: { sequence: 11, kind: 'respond_to_trigger', seat: 0,
        moves: [move('s0-c12', 0, 'life', 'hand')] } });
    const beats = plan(mine, 0, before);
    assert.deepEqual(ops(beats), [['life'], ['score']]);
    assert.deepEqual(beats[0][0].card, { id: 's0-c12', number: 'OP09-090' });
    assert.doesNotMatch(inPlayHtml(readBoard(mine, 0), CATALOGUE, EN), /data-in-play-trigger/, 'le panneau la rend');
    const theirs = served({ forSeat: 1, battle: AT_PLAYER, zones0: { hand: hidden(0, 'hand', 1),
        life: hidden(0, 'life', 2) }, step: { sequence: 11, kind: 'imposed', seat: null,
        moves: [move('s0-hand-00', 0, 'life', 'hand', { hidden: true })] } });
    const seen = plan(theirs, 1, served({ forSeat: 1, battle: AT_PLAYER, step: { sequence: 10, kind: 'imposed',
        seat: null, moves: [] } }));
    assert.deepEqual(ops(seen), [['life'], ['score']]);
    assert.deepEqual(seen[0][0].card, { id: 's0-hand-00', number: null });
});

/**
 * LE SECRET (livrable 3, critère « un test de secret ») : le joueur attaque, le CPU (siège 1) subit. Un dégât simple
 * écrit UN rang ; un `[Déclenchement]` refusé en écrit TROIS, que le joueur lit comme le CPU les lui sert (B en
 * `imposed`, sans siège, E5/4.26). Joués chacun sur le plateau posé avant lui, ils donnent la même suite de primitives,
 * appel par appel, à l'identité de la carte près — et la même ligne de journal.
 */
test('LE SECRET : chez l’adversaire, un `[Déclenchement]` refusé et un dégât simple jouent la même suite', async () => {
    const life = (n) => hidden(1, 'life', n);
    const hand = (n) => hidden(1, 'hand', n);
    const damage = { journal: [{ sequence: 0, turn: 6, seat: 1, key: 'battle.damage', text: 'Player 2 take 1 damage' }] };
    const counter = counterRank(AT_CPU, 0);
    const lifeMove = (id) => move(id, 1, 'life', 'hand', { hidden: true });
    const expire = { kind: 'expire', seat: 0, cards: ['s0-c00'] };

    const simple = served({ step: { sequence: 10, kind: 'imposed', seat: null,
        moves: [clash('s0-c00', 's1-c00'), lifeMove('s1-hand-02'), expire] },
    zones1: { life: life(2), hand: hand(3) }, journal: damage.journal.map((line) => ({ ...line, sequence: 10 })) });

    const rankA = served({ battle: AT_CPU, step: { sequence: 10, kind: 'imposed', seat: null,
        moves: [clash('s0-c00', 's1-c00')] }, zones1: { life: life(3), hand: hand(2) } });
    const rankB = served({ battle: AT_CPU, step: { sequence: 11, kind: 'imposed', seat: null,
        moves: [lifeMove('s1-hand-02')] }, zones1: { life: life(2), hand: hand(3) },
    journal: damage.journal.map((line) => ({ ...line, sequence: 11 })) });
    const rankC = served({ step: { sequence: 12, kind: 'imposed', seat: null, moves: [expire] },
        zones1: { life: life(2), hand: hand(3) } });

    const strip = (call) => {
        const { index: _index, card: shown, ...rest } = call;

        return shown ? { ...rest, number: shown.number ?? null } : rest;
    };
    const one = plan(simple, 0, counter).flat().map(strip);
    const three = [plan(rankA, 0, counter), plan(rankB, 0, rankA), plan(rankC, 0, rankB)].flat(2).map(strip);
    assert.deepEqual(three, one);
    assert.deepEqual(one.map((call) => call.op), ['clash', 'life', 'score', 'band', 'expire']);

    // Jouées : les mêmes primitives dans le même ordre ; seules les poses (une par rang) et la place de la ligne
    // diffèrent — le journal d'un refus s'écrit à la fin du rang B, avant la flèche et les bonus (fiche, le secret).
    const record = async (ranks) => {
        const calls = [];
        const prims = new Proxy({}, { get: (_, op) => (op === 'pose' ? () => calls.push('pose')
            : (call) => calls.push(op === 'log' ? `log:${call.map((line) => line.key)}` : op)) });
        for (const [data, before] of ranks) {
            const lines = readBoard(data, 0).journal.map((line) => ({ ...line, id: line.id }));
            await playStep(readStep(data), readBoard(data, 0), 0, lines, prims, readBoard(before, 0));
        }

        return calls;
    };
    assert.deepEqual(await record([[simple, counter]]),
        ['clash', 'life', 'score', 'band', 'expire', 'log:battle.damage', 'pose']);
    assert.deepEqual(await record([[rankA, counter], [rankB, rankA], [rankC, rankB]]),
        ['clash', 'pose', 'life', 'score', 'log:battle.damage', 'pose', 'band', 'expire', 'pose']);
});

test('`[Double attaque]` lue par l’attaquant : deux cartes de Vie de dos, une par temps, puis le score', () => {
    const data = served({ step: { sequence: 10, kind: 'imposed', seat: null, moves: [clash('s0-c00', 's1-c00'),
        move('s1-hand-02', 1, 'life', 'hand', { hidden: true }), move('s1-hand-03', 1, 'life', 'hand',
            { hidden: true })] }, zones1: { life: hidden(1, 'life', 1), hand: hidden(1, 'hand', 4) } });
    const beats = plan(data, 0, counterRank(AT_CPU, 0));
    assert.deepEqual(ops(beats), [['clash'], ['life'], ['life'], ['score'], ['band']]);
    assert.deepEqual(beats[0][0].verdict.holes, { count: 2 });
    assert.deepEqual(beats.slice(1, 3).map((beat) => beat[0].card.number), [null, null]);
    assert.equal(beats[3][0].n, 1);
});

test('`[Exil]` lue par les deux sièges : la carte de Vie au Trash, publique, retournée — aucune demande', () => {
    const step = { sequence: 10, kind: 'imposed', seat: null, moves: [clash('s1-c03', 's0-c00'),
        move('s0-c12', 0, 'life', 'trash')] };
    for (const viewer of [0, 1]) {
        const data = served({ forSeat: viewer, step, zones0: { life: hidden(0, 'life', 2, 1),
            trash: [card('s0-c12', 'OP09-090')] } });
        const beats = plan(data, viewer, counterRank(AT_PLAYER, viewer));
        assert.deepEqual(ops(beats), [['clash'], ['life'], ['score'], ['band']], `siège ${viewer}`);
        assert.deepEqual([beats[1][0].to.zone, beats[1][0].card.number], ['trash', 'OP09-090']);
    }
});
