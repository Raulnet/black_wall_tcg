/*
 * La fenêtre de consultation branchée (one-piece E6/4.17) : regarder les cartes du deck et en garder, ranger,
 * l'ordre de ses effets. Pour chaque demande, les options données à `OpLook` viennent de ce que le serveur sert
 * (`awaiting`, `legalActions`, `arrangements`), et la réponse composée depuis la répartition rendue est un identifiant
 * offert — ou celui que la grammaire de l'arrangement écrit, que le serveur juge. Les formes sont celles relevées sur
 * des parties réelles par les routes (fiche 4.17, mesures) : `OP16-021` (la liste Ace contre Ace, graine 4, rangs 54
 * et 56 — « look at 3 cards from the top of your deck and add up to 1 card to your hand. Then, place the rest at the
 * bottom »). L'ordre des effets, qu'aucune partie ne pose, a la forme d'`OnePieceEffectRequestTest` (E5/4.23). Le DOM
 * n'est pas ici : l'e2e `session-onepiece-look.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { requestOf } from '../../../public/js/session-onepiece/board-request.js';
import { DESTINATIONS, DISCARD, EFFECTS, ORDERS, PICK, RANGE, lookAnswer, lookOf, lookOptions, lookProblem,
    lookRefusal } from '../../../public/js/session-onepiece/board-look.js';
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
const CATALOGUE = { 'OP16-001': { name: 'Ace', category: 'leader' },
    'OP16-021': { name: 'Marco', category: 'personnage' } };

const card = (id, number) => ({ id, card: number, arrived: 0 });
const hidden = (seat, zone, n) => Array.from({ length: n },
    (_, i) => ({ id: `s${seat}-${zone}-${String(i).padStart(2, '0')}`, hidden: true }));
const act = (id) => {
    const [head, value] = id.split('=');
    const [kind, ids = ''] = head.split(':');

    return { id, kind, label: '—', designates: ids ? ids.split(',') : [], value: value === undefined ? null : +value };
};
const TEXT = '[On Play] If your Leader has the {Whitebeard Pirates} type, look at 3 cards from the top of your deck '
    + 'and add up to 1 card to your hand. Then, place the rest at the bottom of your deck in any order.';
const SOURCE = { card: 's0-c13', effect: 't0', text: TEXT };

/** Un rang servi au joueur (siège 0) : son deck (les cartes regardées de face), sa main, la demande et ses réponses. */
function served({ deck = [], hand = [], awaiting, actions = [], arrangements = [], queue = [], mine = [] }) {
    const seat = (position, zones) => ({ seat: position, don: [], zones: { hand: [], trash: [], stage: [],
        character: [], life: hidden(position, 'life', 4), ...zones } });

    return {
        sequence: 54,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0, sequence: 54,
            state: { turn: 5, phase: 'main', activeSeat: 0, firstPlayer: 0, battle: null,
                resolution: { current: null, queue },
                seats: [seat(0, { leader: [card('s0-c00', 'OP16-001')], deck: [...deck, ...hidden(0, 'deck', 30)],
                    hand, character: [card('s0-c13', 'OP16-021'), ...mine] }),
                seat(1, { leader: [card('s1-c00', 'OP16-001')], deck: hidden(1, 'deck', 30),
                    hand: hidden(1, 'hand', 5) })] },
            awaiting, legalActions: actions, arrangements, journal: [],
        },
    };
}

const LOOKED = [card('s0-c21', 'OP16-005'), card('s0-c10', 'OP16-008'), card('s0-c05', 'OP16-014')];

/* --------------------------------------------------------------------- regarder 3, en garder jusqu'à 1 (OP16-021) */

const PICKED = readBoard(served({
    deck: LOOKED,
    awaiting: { kind: 'target', seat: 0, about: ['s0-c13'], amount: 1, source: SOURCE, upTo: true, declinable: true,
        zones: [] },
    actions: ['choose_nothing', 'choose_target:s0-c21', 'choose_target:s0-c10'].map(act),
}));

test('regarder : la demande dont les candidates sont au deck passe du panneau à la fenêtre', () => {
    assert.equal(requestOf(PICKED), null);
    const look = lookOf(PICKED);
    assert.equal(look.kind, PICK);
    assert.deepEqual(look.cards.map((one) => [one.id, one.number, one.from, one.offered]), [
        ['s0-c21', 'OP16-005', 'deck', true], ['s0-c10', 'OP16-008', 'deck', true],
        ['s0-c05', 'OP16-014', 'deck', false]]);
    assert.deepEqual(look.zones, [{ key: 'looked', min: 0, max: null, ranked: false },
        { key: 'chosen', min: 0, max: 1, ranked: false }]);
    assert.deepEqual(look.sizes, [0, 1]);
});

test('regarder : les options d\'OpLook — le titre, la carte, le texte servi, les deux cases, « Valider »', () => {
    const options = lookOptions(lookOf(PICKED), PICKED, EN, 'Marco');
    assert.equal(options.title, 'The cards looked at');
    assert.equal(options.source, 'Marco');
    assert.equal(options.lead, TEXT.replace(/"/g, '&quot;'));
    assert.equal(options.start, 'looked');
    assert.equal(options.layout, 'rows');
    assert.deepEqual(options.zones.map((zone) => [zone.key, zone.tag, zone.rule, zone.button, zone.min, zone.max]), [
        ['looked', 'Looked at', 'not chosen', 'Leave', 0, undefined], ['chosen', 'Chosen', 'up to 1', 'Choose', 0, 1]]);
    assert.deepEqual(options.actions, [{ key: 'ok', label: 'Confirm', kbd: 'Enter' }]);
    const fr = lookOptions(lookOf(PICKED), PICKED, FR, 'Marco');
    assert.deepEqual([fr.title, fr.zones[1].rule, fr.actions[0].label],
        ['Les cartes regardées', 'jusqu&#39;à 1', 'Valider']);
});

test('regarder : une carte que l\'offre ne nomme pas reste dans les regardées', () => {
    const look = lookOf(PICKED);
    assert.equal(lookRefusal(look, 's0-c05', 'chosen'), 'look.not_offered');
    assert.equal(lookRefusal(look, 's0-c05', 'looked'), null);
    assert.equal(lookRefusal(look, 's0-c21', 'chosen'), null);
});

test('regarder : la réponse est l\'identifiant offert — une carte, ou « Ne rien choisir »', () => {
    const look = lookOf(PICKED);
    assert.equal(lookAnswer(look, { looked: ['s0-c21', 's0-c05'], chosen: ['s0-c10'] }), 'choose_target:s0-c10');
    assert.equal(lookAnswer(look, { looked: ['s0-c21', 's0-c10', 's0-c05'], chosen: [] }), 'choose_nothing');
    assert.equal(lookProblem(look, { looked: 1, chosen: 2 }).key, 'look.sizes');
    assert.equal(lookAnswer(look, { looked: ['s0-c05'], chosen: ['s0-c21', 's0-c10'] }), null);
    const ids = new Set(PICKED.actions.map((one) => one.id));
    assert.ok(ids.has(lookAnswer(look, { looked: [], chosen: ['s0-c21'] })));
});

test('regarder : la Demande dit de répondre dans la fenêtre, et qui demande', () => {
    const html = askHtml(PICKED, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /data-ask-kind="target"/);
    assert.match(html, /Answer in the window/);
    assert.match(html, /Effect of <b>Marco<\/b>/);
    assert.match(askHtml(PICKED, FR, { live: true, catalogue: CATALOGUE }), /Répondez dans la fenêtre/);
});

/* ------------------------------------------------------------ ranger le reste au-dessous (OP16-021, rang 56) */

const RANGED = readBoard(served({
    deck: LOOKED.slice(0, 2),
    awaiting: { kind: 'target', seat: 0, about: ['s0-c13'], amount: 2, source: SOURCE, upTo: false,
        declinable: false, zones: [{ key: 'chosen', min: 2, max: 2, ranked: true }] },
    arrangements: [{ kind: 'place_in_order', candidates: ['s0-c21', 's0-c10'], sizes: [2], sides: false,
        required: [] }],
}));

test('ranger : une seule case de rangs, celle qu\'awaiting.zones sert, toutes les cartes dedans', () => {
    const look = lookOf(RANGED);
    assert.equal(look.kind, RANGE);
    assert.deepEqual(look.zones, [{ key: 'chosen', min: 2, max: 2, ranked: true }]);
    assert.equal(look.start, 'chosen');
    const options = lookOptions(look, RANGED, EN, 'Marco');
    assert.deepEqual([options.title, options.zones[0].tag, options.zones[0].rule, options.zones[0].max],
        ['Place the cards in order', 'Chosen', 'No. 1 placed first', 2]);
});

test('ranger : la réponse suit les rangs, dans la grammaire de l\'arrangement', () => {
    const look = lookOf(RANGED);
    assert.equal(lookAnswer(look, { chosen: ['s0-c10', 's0-c21'] }), 'place_in_order:s0-c10,s0-c21');
    assert.equal(lookAnswer(look, { chosen: ['s0-c21', 's0-c10'] }), 'place_in_order:s0-c21,s0-c10');
    assert.equal(lookAnswer(look, { chosen: ['s0-c21'] }), null);
});

/* ---------------------------------------- poser N cartes de sa main dessus ou dessous du deck (5.1.11, B18) */

const HAND = [card('s0-c30', 'OP16-005'), card('s0-c31', 'OP16-008'), card('s0-c32', 'OP16-014')];
const SIDES = readBoard(served({
    hand: HAND,
    awaiting: { kind: 'target', seat: 0, about: ['s0-c13'], amount: 2, source: SOURCE, upTo: false,
        declinable: false, zones: [{ key: 'top', min: 0, max: 2, ranked: true },
            { key: 'bottom', min: 0, max: 2, ranked: true }] },
    arrangements: [{ kind: 'place_in_order', candidates: ['s0-c30', 's0-c31', 's0-c32'], sizes: [2], sides: true,
        required: ['s0-c31'] }],
}));

test('dessus ou dessous : les cases servies, et celle des cartes non rangées quand il en reste', () => {
    const look = lookOf(SIDES);
    assert.deepEqual(look.zones.map((zone) => zone.key), ['rest', 'top', 'bottom']);
    assert.deepEqual(look.cards.map((one) => one.from), ['hand', 'hand', 'hand']);
    const options = lookOptions(look, SIDES, EN, 'Marco');
    assert.equal(options.layout, 'side');
    assert.deepEqual(options.zones.map((zone) => zone.button), ['Leave', 'Top', 'Bottom']);
    assert.equal(lookRefusal(look, 's0-c31', 'rest'), 'look.required');
    assert.equal(lookRefusal(look, 's0-c31', 'top'), null);
});

test('dessus ou dessous : `={k}` compte les cartes du dessus, posées d\'abord', () => {
    const look = lookOf(SIDES);
    assert.equal(lookAnswer(look, { rest: ['s0-c32'], top: ['s0-c31'], bottom: ['s0-c30'] }),
        'place_in_order:s0-c31,s0-c30=1');
    assert.equal(lookAnswer(look, { rest: ['s0-c32'], top: [], bottom: ['s0-c30', 's0-c31'] }),
        'place_in_order:s0-c30,s0-c31=0');
    assert.equal(lookAnswer(look, { rest: ['s0-c31'], top: ['s0-c30', 's0-c32'], bottom: [] }), null);
    assert.equal(lookAnswer(look, { rest: [], top: ['s0-c30', 's0-c31', 's0-c32'], bottom: [] }), null);
});

/* ------------------------------------------------------------ l'ordre de ses effets (6.12, E5/4.23 `entries`) */

const ORDERED = readBoard(served({
    mine: [card('s0-c14', 'OP02-049')],
    queue: [{ seat: 0, card: 's0-c13', number: 'OP16-021', effect: 'e1', window: 'at_end_of_turn' },
        { seat: 0, card: 's0-c14', number: 'OP02-049', effect: 'e0', window: 'at_end_of_turn' }],
    awaiting: { kind: 'order', seat: 0, about: [], amount: null, source: null, upTo: false, declinable: false,
        zones: [], entries: [{ card: 's0-c13', effect: 'e1', text: '[End of Your Turn] Draw 1 card.' },
            { card: 's0-c14', effect: 'e0', text: '[End of Your Turn] Set up to 1 DON!! as active.' }] },
    actions: ['resolve_first:s0-c13=1', 'resolve_first:s0-c14=0'].map(act),
}));

test('ordonner : une case de rangs, chaque entrée la carte et le texte servi de son effet', () => {
    const look = lookOf(ORDERED);
    assert.equal(look.kind, EFFECTS);
    assert.deepEqual(look.entries.map((one) => [one.id, one.number, one.text]), [
        ['resolve_first:s0-c13=1', 'OP16-021', '[End of Your Turn] Draw 1 card.'],
        ['resolve_first:s0-c14=0', 'OP02-049', '[End of Your Turn] Set up to 1 DON!! as active.']]);
    const options = lookOptions(look, ORDERED, EN, '—');
    assert.deepEqual([options.title, options.source, options.zones[0].tag, options.zones[0].button],
        ['In which order?', 'Effects together', 'Order of resolution', undefined]);
    assert.match(askHtml(ORDERED, EN, { live: true, catalogue: CATALOGUE }), /Choose the order of your effects/);
});

test('ordonner : la réponse est l\'action de l\'effet au rang 1', () => {
    const look = lookOf(ORDERED);
    assert.equal(lookAnswer(look, { order: ['resolve_first:s0-c14=0', 'resolve_first:s0-c13=1'] }),
        'resolve_first:s0-c14=0');
    assert.equal(lookAnswer(look, { order: ['resolve_first:s0-c13=1', 'resolve_first:s0-c14=0'] }),
        'resolve_first:s0-c13=1');
});

test('un seul effet, ou une demande d\'un autre siège : aucune fenêtre', () => {
    const one = readBoard(served({ awaiting: { kind: 'order', seat: 0, entries: [{ card: 's0-c13', text: 'x' }] },
        actions: [act('resolve_first:s0-c13=1')] }));
    assert.equal(lookOf(one), null);
    const theirs = readBoard(served({ awaiting: { kind: 'target', seat: 1, amount: 1 } }));
    assert.equal(lookOf(theirs), null);
});

/* -------------------------------------- défausser N cartes de sa main : la fenêtre de défausse (ADR 0479, B16) */

const SANJI_HAND = [card('s0-c24', 'OP16-005'), card('s0-c34', 'OP16-008'), card('s0-c19', 'OP16-014'),
    card('s0-c27', 'OP16-005')];
const SANJI_TEXT = '[On Play] Draw 2 cards and trash 2 cards from your hand.';
const TRASH_ZONE = { key: 'chosen', min: 2, max: 2, ranked: true, destination: 'trash', order: 'last_on_top' };

/** La défausse d'OP17-082 telle que la E5/4.23.1 la sert (`GameSessionOnePieceEffectDiscardTest`). */
function discarded({ zones = [TRASH_ZONE], verb = 'trash', candidates = ['s0-c24', 's0-c34', 's0-c19'],
    upTo = false, actions = [] } = {}) {
    return readBoard(served({
        hand: SANJI_HAND,
        awaiting: { kind: 'target', seat: 0, about: ['s0-c15'], amount: 2, upTo, declinable: false, zones, verb,
            source: { card: 's0-c15', effect: 't1', text: SANJI_TEXT } },
        actions,
        arrangements: candidates.length === 0 ? []
            : [{ kind: 'choose_target', candidates, sizes: [2], sides: false, required: [] }],
    }));
}

test('défausser : `verb: trash` sur des candidates de sa main ouvre la fenêtre — toute la main, puis la Défausse', () => {
    const model = discarded();
    assert.equal(requestOf(model), null, 'plus dans la main');
    const look = lookOf(model);
    assert.equal(look.kind, DISCARD);
    assert.deepEqual(look.cards.map((one) => [one.id, one.from, one.offered]), [['s0-c24', 'hand', true],
        ['s0-c34', 'hand', true], ['s0-c19', 'hand', true], ['s0-c27', 'hand', false]]);
    assert.deepEqual(look.zones, [{ key: 'hand', min: 0, max: null, ranked: false },
        { key: 'trash', min: 2, max: 2, ranked: true, destination: 'trash', order: 'last_on_top' }]);
    assert.equal(look.start, 'hand');
    assert.equal(lookRefusal(look, 's0-c27', 'trash'), 'look.not_offered');
    assert.equal(lookRefusal(look, 's0-c27', 'hand'), null);
});

test('défausser : les options d\'OpLook — « Trash 2 card(s) », la consigne, « Your hand » · « Trash », l\'ordre servi', () => {
    const model = discarded();
    const options = lookOptions(lookOf(model), model, EN, 'Sanji');
    assert.deepEqual([options.title, options.source, options.lead, options.layout, options.start],
        ['Trash 2 card(s)', 'Sanji', 'Choose 2 card(s) from your hand.', 'rows', 'hand']);
    assert.deepEqual(options.zones.map((zone) => [zone.key, zone.tag, zone.rule, zone.button, zone.min, zone.max]), [
        ['hand', 'Your hand', 'the cards kept', 'Keep', 0, undefined],
        ['trash', 'Trash', 'No. 1 placed first · the last ends up on top', 'Trash', 2, 2]]);
    const fr = lookOptions(lookOf(model), model, FR, 'Sanji');
    assert.deepEqual([fr.title, fr.lead, fr.zones[0].tag, fr.zones[1].tag, fr.zones[1].rule, fr.zones[1].button], [
        'Défausser 2 carte(s)', 'Choisissez 2 carte(s) de votre main.', 'Votre main', 'Défausse',
        'n° 1 posée en premier · la dernière finit au-dessus', 'Défausser']);
    const ask = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(ask, /<p class="op-side__q">Trash 2 card\(s\)<\/p>/);
    assert.match(ask, /In the window: their rank gives the stacking order\./);
    assert.match(askHtml(model, FR, { live: true, catalogue: CATALOGUE }), /Défaussez 2 carte\(s\)/);
});

test('défausser : la réponse est la grammaire de l\'arrangement dans l\'ordre des rangs, deux cartes et pas une', () => {
    const look = lookOf(discarded());
    assert.equal(lookAnswer(look, { hand: ['s0-c24', 's0-c27'], trash: ['s0-c34', 's0-c19'] }),
        'choose_target:s0-c34,s0-c19');
    assert.equal(lookAnswer(look, { hand: ['s0-c34', 's0-c19', 's0-c27'], trash: ['s0-c24'] }), null);
    assert.deepEqual(lookProblem(look, { hand: 4, trash: 0 }), { key: 'look.sizes', holes: { sizes: '2' } });
});

test('défausser « jusqu\'à » une carte énumérée, sans case servie : « Choose nothing » pour zéro, sans ordre écrit', () => {
    const model = discarded({ zones: [], upTo: true, candidates: [],
        actions: ['choose_nothing', 'choose_target:s0-c24', 'choose_target:s0-c34'].map(act) });
    const look = lookOf(model);
    assert.equal(look.kind, DISCARD);
    assert.deepEqual(look.sizes, [0, 1]);
    assert.deepEqual(look.zones[1], { key: 'trash', min: 0, max: 1, ranked: true, destination: 'trash' });
    assert.equal(lookAnswer(look, { hand: SANJI_HAND.map((one) => one.id), trash: [] }), 'choose_nothing');
    assert.equal(lookAnswer(look, { trash: ['s0-c34'] }), 'choose_target:s0-c34');
    const options = lookOptions(look, model, EN, 'Sanji');
    assert.deepEqual([options.title, options.zones[1].tag, options.zones[1].rule],
        ['Trash up to 2 card(s)', 'Trash', '']);
});

test('défausser : un autre verbe (`play`), un verbe tu ou une candidate hors de la main — pas de fenêtre de défausse', () => {
    assert.equal(lookOf(discarded({ verb: 'play' })), null);
    assert.equal(requestOf(discarded({ verb: 'play' })).kind, 'target', 'jouer de sa main : la main');
    assert.equal(lookOf(discarded({ verb: null })), null, 'la forme d\'avant : la main');
    assert.equal(requestOf(discarded({ verb: null })).kind, 'target');
    assert.equal(lookOf(discarded({ candidates: ['s0-c24', 's0-c00'] })), null, 'le Leader n\'est pas dans la main');
});

/* --------------------------------------------- la destination d'un rangement écrite (ADR 0485 point 3, E6/4.16.1) */

const placed = (zone) => readBoard(served({
    deck: LOOKED.slice(0, 2),
    awaiting: { kind: 'target', seat: 0, about: ['s0-c13'], amount: 2, source: SOURCE, upTo: false, declinable: false,
        verb: 'place', zones: [{ key: 'chosen', min: 2, max: 2, ranked: true, ...zone }] },
    arrangements: [{ kind: 'place_in_order', candidates: ['s0-c21', 's0-c10'], sizes: [2], sides: false,
        required: [] }],
}));

test('ranger « at the bottom of your deck in any order » : « Bottom of the deck », la dernière tout en dessous', () => {
    const model = placed({ destination: 'deck_bottom', order: 'last_at_bottom' });
    const look = lookOf(model);
    assert.deepEqual(look.zones, [{ key: 'chosen', min: 2, max: 2, ranked: true, destination: 'deck_bottom',
        order: 'last_at_bottom' }]);
    const [zone] = lookOptions(look, model, EN, 'Marco').zones;
    assert.deepEqual([zone.tag, zone.rule, zone.button], ['Bottom of the deck', 'the last goes to the very bottom',
        'Choose']);
    const [fr] = lookOptions(look, model, FR, 'Marco').zones;
    assert.deepEqual([fr.tag, fr.rule], ['Dessous du deck', 'la dernière ira tout en dessous']);
    assert.equal(lookAnswer(look, { chosen: ['s0-c10', 's0-c21'] }), 'place_in_order:s0-c10,s0-c21',
        'la réponse ne bouge pas');
});

test('chaque destination et chaque ordre ont leur libellé, dans les deux langues', () => {
    const tags = { deck_top: ['Top of the deck', 'Dessus du deck'],
        deck_bottom: ['Bottom of the deck', 'Dessous du deck'],
        life_top: ['Top of the Life cards', 'Dessus de la Vie'],
        life_bottom: ['Bottom of the Life cards', 'Dessous de la Vie'],
        life: ['Life cards', 'La Vie'], trash: ['Trash', 'Défausse'] };
    const rules = { first_on_top: ['No. 1 ends up on top', 'la n° 1 finit au-dessus'],
        last_at_bottom: ['the last goes to the very bottom', 'la dernière ira tout en dessous'],
        last_on_top: ['No. 1 placed first · the last ends up on top',
            'n° 1 posée en premier · la dernière finit au-dessus'] };
    assert.deepEqual(Object.keys(tags), DESTINATIONS);
    assert.deepEqual(Object.keys(rules), ORDERS);
    for (const [destination, [en, fr]] of Object.entries(tags)) {
        const model = placed({ destination, order: 'last_at_bottom' });
        assert.equal(lookOptions(lookOf(model), model, EN, '—').zones[0].tag, en);
        assert.equal(lookOptions(lookOf(model), model, FR, '—').zones[0].tag, fr);
    }
    for (const [order, [en, fr]] of Object.entries(rules)) {
        const model = placed({ destination: 'deck_bottom', order });
        assert.equal(lookOptions(lookOf(model), model, EN, '—').zones[0].rule, en);
        assert.equal(lookOptions(lookOf(model), model, FR, '—').zones[0].rule, fr);
    }
});

test('une destination ou un ordre inconnus lèvent ; tus (`null`), la case garde « Chosen » et « No. 1 placed first »', () => {
    assert.throws(() => lookOf(placed({ destination: 'hand', order: null })), /unknown_destination:hand/);
    assert.throws(() => lookOf(placed({ destination: 'deck_bottom', order: 'any_order' })), /unknown_order:any_order/);
    const tus = placed({ destination: null, order: null });
    const look = lookOf(tus);
    assert.deepEqual(look.zones, [{ key: 'chosen', min: 2, max: 2, ranked: true }]);
    const [zone] = lookOptions(look, tus, EN, '—').zones;
    assert.deepEqual([zone.tag, zone.rule], ['Chosen', 'No. 1 placed first']);
});
