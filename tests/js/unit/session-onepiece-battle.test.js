/*
 * Être attaqué à l'écran : l'attaque adverse, bloquer, contrer (one-piece E6/4.8). Les mouvements `rest`, `attack`,
 * `power` et le Contre d'un Personnage (`move` de la main au Trash) donnent la suite de primitives attendue, pour les
 * deux sièges ; la bande du combat suit l'étape servie ; la flèche posée depuis `battle` au rendu direct égale celle
 * que l'animation laisse ; les cartes marquées sont exactement celles offertes, chaque clic envoie l'identifiant servi ;
 * le receveur d'un Contre se choisit à un et à plusieurs receveurs. Les formes sont celles que le serveur sert (E5/4.13
 * à 4.15, `state.md#step`, `#battle`), réduites à ce qu'on éprouve.
 *
 * Le DOM n'est pas ici : l'e2e `session-onepiece-attacked.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml, clashHtml, inPlayHtml, phasesHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { handMarks } from '../../../public/js/session-onepiece/board-character.js';
import { CHOSEN, COUNTER_CLICKS, KEY_COUNTER, KEY_NO_BLOCK, KEY_NO_COUNTER, KEY_SEND, OFFERED, arrowOf, battleShown,
    blockAskHtml, blockOffers, counterAskHtml, counterEventOffers, counterGestureOf, counterMarks, counterOffers,
    counterReceiverHtml, counterSends } from
    '../../../public/js/session-onepiece/board-battle.js';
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
    'OP16-046': { name: 'Jinbe', category: 'personnage', cost: 5, power: 6000, counter: 1000 },
    'OP09-090': { name: 'Marco', category: 'personnage', cost: 2, power: 3000, counter: 2000 },
    'OP09-096': { name: 'Fire Fist', category: 'evenement', cost: 1 },
    'OP15-020': { name: 'Usopp', category: 'personnage', cost: 2, power: 2000 },
};

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });
const action = (kind, designates = []) => ({ id: designates.length ? `${kind}:${designates.join(',')}` : kind, kind,
    designates, value: null });

/**
 * Le tour 6 du CPU (siège 1) attaquant le Leader du joueur (siège 0), servi au siège `forSeat` : sa main en clair
 * (Jinbe, Marco, un Événement), un Bloqueur redressé (`s0-c05`), l'attaquant adverse `s1-c03`.
 */
function served({ forSeat = 0, battle = { step: 'counter', attacker: 's1-c03', target: 's0-c00' },
    awaiting = { kind: 'counter', seat: 0 }, legalActions = [], step = null, derived = {}, outcome = null,
    trash = [[], []] } = {}) {
    const hand0 = [card('s0-c10', 'OP16-046'), card('s0-c11', 'OP09-090'), card('s0-c12', 'OP09-096')];
    const hand1 = [{ id: 's1-hand-00', hidden: true }, { id: 's1-hand-01', hidden: true }];
    const seat = (position, zones) => ({
        seat: position,
        zones: { deck: [], trash: trash[position], stage: [], life: [], ...zones },
        don: [],
    });

    return {
        sequence: step?.sequence ?? 40,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat,
            sequence: step?.sequence ?? 40,
            state: { turn: 6, phase: 'main', activeSeat: 1, firstPlayer: 0, battle,
                seats: [
                    seat(0, { leader: [card('s0-c00', 'OP16-001')], character: [card('s0-c05', 'OP15-020')],
                        hand: forSeat === 0 ? hand0 : [{ id: 's0-hand-00', hidden: true },
                            { id: 's0-hand-01', hidden: true }] }),
                    seat(1, { leader: [card('s1-c00', 'OP15-001')],
                        character: [card('s1-c03', 'OP09-090', { state: 'rested' })],
                        hand: forSeat === 1 ? [card('s1-c20', 'OP16-046')] : hand1 }),
                ] },
            awaiting, advance: false, outcome, step, journal: [], legalActions,
            derived: { 's0-c00': { power: 5000 }, 's1-c03': { power: 7000 }, ...derived },
        },
    };
}

function plan(data, viewer = 0) {
    const model = readBoard(data, viewer);

    return planStep(readStep(data), model, model.viewer);
}

/** Un temps réduit à ce qu'on compare : la primitive et ce qu'elle vise. */
const brief = (beats) => beats.map((beat) => beat.map((call) => [call.op, call.op === 'band' ? call.battle?.step ?? null
    : call.card?.id ?? call.card ?? call.attacker ?? call.cards?.join(' ')]));

const COUNTER_OFFERED = [action('counter_character', ['s0-c10', 's0-c00']),
    action('counter_character', ['s0-c10', 's0-c05']), action('counter_character', ['s0-c11', 's0-c00']),
    action('counter_character', ['s0-c11', 's0-c05']), action('counter_event', ['s0-c12']), action('no_counter')];

test('l’attaquant s’épuise (`rest`), puis la bande s’ouvre à l’étape servie — pour les deux sièges', () => {
    const step = { sequence: 31, kind: 'declare_attack', seat: 1,
        moves: [{ kind: 'rest', seat: 1, cards: ['s1-c03'] }] };
    const battle = { step: 'attack', attacker: 's1-c03', target: null };
    for (const forSeat of [0, 1]) {
        const beats = plan(served({ forSeat, step, battle, awaiting: null }), forSeat);
        assert.deepEqual(brief(beats), [[['rest', 's1-c03']], [['band', 'attack']]], `siège ${forSeat}`);
        assert.deepEqual(beats[1][0].battle, battle);
    }
});

test('la cible choisie : la flèche (`attack`), puis la bande ; la flèche du rendu direct est la même', () => {
    const step = { sequence: 32, kind: 'choose_attack_target', seat: 1,
        moves: [{ kind: 'attack', attacker: 's1-c03', target: 's0-c00' }] };
    const data = served({ step, battle: { step: 'attack', attacker: 's1-c03', target: 's0-c00' }, awaiting: null });
    const beats = plan(data);
    assert.deepEqual(brief(beats), [[['attack', 's1-c03']], [['band', 'attack']]]);
    const drawn = beats[0][0];
    assert.deepEqual(arrowOf(readBoard(data, 0)), { attacker: drawn.attacker, target: drawn.target },
        'l’état posé après animation égale le rendu direct');
    assert.equal(arrowOf(readBoard(served({ battle: { step: 'attack', attacker: 's1-c03', target: null } }), 0)), null,
        'sans cible servie, aucune flèche');
});

test('le blocage : le bloqueur s’épuise, la flèche se redirige vers lui ; « ne pas bloquer » ne joue que la bande', () => {
    const blocked = { step: 'counter', attacker: 's1-c03', target: 's0-c05' };
    const step = { sequence: 34, kind: 'block', seat: 0, moves: [{ kind: 'rest', seat: 0, cards: ['s0-c05'] },
        { kind: 'attack', attacker: 's1-c03', target: 's0-c05' }] };
    const data = served({ step, battle: blocked });
    const beats = plan(data);
    assert.deepEqual(brief(beats), [[['rest', 's0-c05']], [['attack', 's1-c03']], [['band', 'counter']]]);
    assert.equal(beats[1][0].target, 's0-c05');
    assert.deepEqual(arrowOf(readBoard(data, 0)), { attacker: 's1-c03', target: 's0-c05' }, 'la flèche vise le bloqueur');

    const none = plan(served({ step: { sequence: 34, kind: 'block', seat: 0, moves: [] } }));
    assert.deepEqual(brief(none), [[['band', 'counter']]]);
});

test('le Contre du joueur : la carte passe par « En jeu » puis au Trash, la puissance du receveur monte de l’écart servi', () => {
    const step = { sequence: 36, kind: 'counter', seat: 0, moves: [
        { kind: 'move', card: 's0-c11', from: { seat: 0, zone: 'hand' }, to: { seat: 0, zone: 'trash' },
            faceDown: false },
        { kind: 'power', seat: 0, card: 's0-c00', amount: 2000 }] };
    const data = served({ step, derived: { 's0-c00': { power: 7000 } }, trash: [[card('s0-c11', 'OP09-090')], []] });
    const beats = plan(data);
    assert.deepEqual(brief(beats), [[['present', 's0-c11']], [['power', 's0-c00']], [['band', 'counter']]]);
    assert.deepEqual(beats[0][0].card, { id: 's0-c11', hidden: false, number: 'OP09-090' });
    assert.equal(beats[0][0].counter, true);
    assert.deepEqual({ ...beats[1][0], index: null }, { op: 'power', seat: 0, card: 's0-c00', amount: 2000,
        power: 7000, index: null }, 'la puissance SERVIE et l’écart servi, rien de compté');
});

test('le Contre de l’adversaire (l’attaque du joueur, 4.10) : la carte part de dos de sa place, se retourne', () => {
    const step = { sequence: 50, kind: 'counter', seat: 1, moves: [
        { kind: 'move', card: 's1-c20', from: { seat: 1, zone: 'hand' }, to: { seat: 1, zone: 'trash' },
            faceDown: false, revealed: 's1-hand-01' },
        { kind: 'power', seat: 1, card: 's1-c00', amount: 1000 }] };
    const battle = { step: 'counter', attacker: 's0-c00', target: 's1-c00' };
    const data = served({ step, battle, awaiting: null, derived: { 's1-c00': { power: 6000 } },
        trash: [[], [card('s1-c20', 'OP16-046')]] });
    const beats = plan(data);
    assert.deepEqual(brief(beats), [[['present', 's1-c20']], [['power', 's1-c00']], [['band', 'counter']]]);
    assert.deepEqual(beats[0][0].card, { id: 's1-c20', hidden: false, number: 'OP16-046', at: 1, reveal: 'OP16-046' });
});

test('un pas `partial` pendant le combat : aucune carte ne bouge, la bande suit l’étape', () => {
    const step = { sequence: 33, kind: 'imposed', seat: null, partial: true,
        moves: [{ kind: 'rest', seat: 1, cards: ['s1-c03'] }] };
    assert.deepEqual(brief(plan(served({ step, battle: { step: 'block', attacker: 's1-c03', target: 's0-c00' } }))),
        [[['band', 'block']]]);
});

test('le rang qui finit le combat (`clash`) referme la bande ; la partie finie aussi, `battle` resté à `end`', () => {
    const clash = { kind: 'clash', attacker: 's1-c03', target: 's0-c00', attack: 7000, defense: 5000, won: true };
    const step = { sequence: 38, kind: 'imposed', seat: null, moves: [clash] };
    assert.deepEqual(brief(plan(served({ step, battle: null, awaiting: null }))).map((beat) => beat[0][0]),
        ['clash', 'band'], 'la comparaison (E6/4.9), puis la bande refermée');

    const over = served({ step: { sequence: 90, kind: 'imposed', seat: null, moves: [clash,
        { kind: 'game_over' }] }, battle: { step: 'end', attacker: 's1-c03', target: 's0-c00' }, awaiting: null,
    outcome: { result: 'no_life', winner: 1 } });
    assert.deepEqual(brief(plan(over)).map((beat) => beat[0][0]), ['clash', 'band', 'end'],
        'la flèche rétractée avant la fin (E6/4.22, démo B10)');
    assert.equal(plan(over)[1][0].battle, null);
    const model = readBoard(over, 0);
    assert.equal(battleShown(model), false);
    assert.equal(arrowOf(model), null, 'partie finie : ni flèche');
    assert.equal(clashHtml(model, CATALOGUE, EN), '', 'ni combat compact');
    assert.doesNotMatch(phasesHtml(model, EN), /op-phase__step/, 'ni étape');
    assert.match(inPlayHtml(model, CATALOGUE, EN), /data-in-play-empty/);
    assert.deepEqual(brief(plan(served({ step: { sequence: 12, kind: 'imposed', seat: null, moves: [] },
        battle: null, awaiting: null }))), [], 'hors combat, pas de bande');
});

test('un pas joué : ses temps, la bande, le journal, puis la pose — toujours en dernier', async () => {
    const step = { sequence: 34, kind: 'block', seat: 0, moves: [{ kind: 'rest', seat: 0, cards: ['s0-c05'] },
        { kind: 'attack', attacker: 's1-c03', target: 's0-c05' }] };
    const data = served({ step, battle: { step: 'counter', attacker: 's1-c03', target: 's0-c05' } });
    const calls = [];
    const note = (op) => (call) => calls.push([op, call?.op ?? call?.map?.((line) => line.id)]);
    const prims = new Proxy({}, { get: (_, op) => (op === 'pose' ? () => calls.push(['pose']) : note(op)) });
    await playStep(readStep(data), readBoard(data, 0), 0, [{ id: '34:0' }], prims);
    assert.deepEqual(calls, [['rest', 'rest'], ['attack', 'attack'], ['band', 'band'], ['log', ['34:0']], ['pose']]);
});

test('le blocage offert : exactement les `[Bloqueur]` servis, chacun avec son identifiant ; la Demande « Block? »', () => {
    const legalActions = [action('block', ['s0-c05']), action('no_block')];
    const data = served({ battle: { step: 'block', attacker: 's1-c03', target: 's0-c00' },
        awaiting: { kind: 'block', seat: 0 }, legalActions });
    const model = readBoard(data, 0);
    assert.deepEqual([...blockOffers(model.actions)], [['s0-c05', 'block:s0-c05']]);
    const ask = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(ask, /data-ask-kind="block"/);
    assert.match(ask, /<p class="op-side__q">Block\?<\/p>/);
    assert.match(ask, /<b>Marco<\/b> attacks <b>Ace<\/b>/);
    assert.equal(KEY_NO_BLOCK, 'escape', 'Échap refuse (ADR 0434)');
    assert.match(ask, new RegExp(`data-answer="no_block" data-key="${KEY_NO_BLOCK}">Don&#39;t block <kbd>Esc</kbd>`));
    assert.match(blockAskHtml(model, FR, CATALOGUE), /Bloquer \?.*<b>Marco<\/b> attaque <b>Ace<\/b>.*Ne pas bloquer <kbd>Échap/);
    assert.doesNotMatch(ask, /data-key="enter"/, 'Entrée ne refuse rien');
    assert.deepEqual(handMarks(model, CATALOGUE), {}, 'la main n’est pas une réponse au blocage');
});

test('le Contre offert : la main marquée exactement, l’Événement allumé ; la Demande porte les deux puissances servies', () => {
    const data = served({ legalActions: COUNTER_OFFERED, derived: { 's0-c00': { power: 6000 } } });
    const model = readBoard(data, 0);
    const offers = counterOffers(model.actions);
    assert.deepEqual([...offers.keys()], ['s0-c10', 's0-c11'], 'les Contres de Personnage');
    assert.deepEqual([...counterEventOffers(model.actions)], [['s0-c12', 'counter_event:s0-c12']]);
    assert.deepEqual([...offers.get('s0-c10')], [['s0-c00', 'counter_character:s0-c10,s0-c00'],
        ['s0-c05', 'counter_character:s0-c10,s0-c05']]);
    assert.deepEqual(handMarks(model, CATALOGUE), { 's0-c10': OFFERED, 's0-c11': OFFERED, 's0-c12': OFFERED });
    assert.deepEqual(counterMarks(model, 'off'), { 's0-c10': OFFERED, 's0-c11': OFFERED, 's0-c12': OFFERED });

    const ask = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(ask, /<p class="op-side__q">Counter\?<\/p>/);
    assert.match(ask, /Marco <b>7000<\/b> against Ace <b>6000<\/b>/, 'les puissances servies, aucune comparaison');
    assert.match(ask, new RegExp(`data-counter-pick data-key="${KEY_COUNTER}">Counter… <kbd>C</kbd>`));
    assert.match(ask, /data-counter-hint>Double click: counter, the bonus goes to the attacked card\.<\/p>/);
    assert.match(counterAskHtml(model, FR, CATALOGUE), /Double clic : contrer, le bonus va à la carte attaquée\./);
    assert.match(ask, new RegExp(`data-answer="no_counter" data-key="${KEY_NO_COUNTER}">Don&#39;t counter <kbd>Esc`));
    assert.match(counterAskHtml(model, FR, CATALOGUE), /Contrer \?.*Marco <b>7000<\/b> contre Ace <b>6000<\/b>.*Ne pas contrer <kbd>Échap/);

    const alone = readBoard(served({ legalActions: [action('counter_event', ['s0-c12']), action('no_counter')] }), 0);
    assert.match(counterAskHtml(alone, EN, CATALOGUE), /data-counter-pick/, 'un Événement seul : « Counter… » aussi');
    const none = readBoard(served({ legalActions: [action('no_counter')] }), 0);
    assert.doesNotMatch(counterAskHtml(none, EN, CATALOGUE), /data-counter-pick|data-counter-hint/, 'rien d’offert');
    const unserved = readBoard(served({ legalActions: COUNTER_OFFERED, derived: { 's0-c00': {} } }), 0);
    assert.match(counterAskHtml(unserved, EN, CATALOGUE), /Ace <b>—<\/b>/, 'une puissance non servie : un tiret');
});

test('le double clic envoie le Contre vers la carte attaquée ; un clic simple n’envoie rien (ADR 0428)', () => {
    const model = readBoard(served({ legalActions: COUNTER_OFFERED }), 0);
    const sends = counterSends(model);
    assert.deepEqual([...sends], [['s0-c10', 'counter_character:s0-c10,s0-c00'],
        ['s0-c11', 'counter_character:s0-c11,s0-c00'], ['s0-c12', 'counter_event:s0-c12']],
    'le receveur est `battle.target`, jamais un autre offert');
    assert.equal(counterGestureOf(sends, 's0-c11', COUNTER_CLICKS), 'counter_character:s0-c11,s0-c00');
    assert.equal(counterGestureOf(sends, 's0-c12', COUNTER_CLICKS), 'counter_event:s0-c12');
    assert.equal(counterGestureOf(sends, 's0-c11', 1), null, 'un clic simple');
    assert.equal(counterGestureOf(sends, 's0-c99', COUNTER_CLICKS), null, 'une carte non offerte');

    // La cible bloquée (`s0-c05`) : le bonus la suit ; un Personnage dont aucune offre ne la nomme n'a pas de geste.
    const blocked = readBoard(served({ battle: { step: 'counter', attacker: 's1-c03', target: 's0-c05' },
        legalActions: [action('counter_character', ['s0-c10', 's0-c00']), action('counter_character', ['s0-c11', 's0-c00']),
            action('counter_character', ['s0-c11', 's0-c05']), action('no_counter')] }), 0);
    assert.deepEqual([...counterSends(blocked)], [['s0-c11', 'counter_character:s0-c11,s0-c05']]);
    assert.deepEqual(counterMarks(blocked, 'off'), { 's0-c10': 'off', 's0-c11': OFFERED, 's0-c12': 'off' });

    assert.equal(KEY_SEND, 'enter', '`C` prend la carte, `Entrée` l’envoie');
    assert.equal(KEY_NO_COUNTER, 'escape');
    assert.match(counterReceiverHtml('Marco', EN), /Counter with <b>Marco<\/b>\? Enter confirms, Esc undoes the choice\./);
    assert.match(counterReceiverHtml('Marco', FR), /Contrer avec <b>Marco<\/b> \? Entrée valide/);
    assert.equal(CHOSEN, 'fx-answer');
});

test('la demande adverse de blocage ou de Contre (ligne 6.9) : « en attente de l’adversaire », la barre', () => {
    for (const kind of ['block', 'counter']) {
        const model = readBoard(served({ forSeat: 1, awaiting: { kind, seat: 0 } }), 1);
        const ask = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
        assert.match(ask, new RegExp(`is-theirs" data-ask-kind="${kind}"`));
        assert.match(ask, /Waiting for your opponent/);
        assert.match(ask, /class="op-wait"/);
    }
});
