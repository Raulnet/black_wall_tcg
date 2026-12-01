/*
 * Une candidate que l'écran ne dessine pas est posée de dos et désignée (one-piece E6/4.17.2, ADR 0485 point 2). Les
 * formes sont celles relevées sur des parties réelles par les routes (fiche 4.17.2, le relevé) :
 *
 *   - le dessus du deck non regardé — `EB05-010`, le Leader Robin, « add up to 1 card from the top of your deck to the
 *     top of your Life cards » (Robin contre Barbe Noire, graine 2, rang 194) : `choose_target:s0-c45` et
 *     `choose_nothing`, l'identité `s0-c45` dans AUCUNE zone servie au joueur (le deck est servi par places) ;
 *   - une carte de sa Défausse — `OP17-081`, « Add up to 1 Character card … from your trash to your hand » (Koala
 *     contre Robin, graine 3, rang 17) : deux `choose_target` sur des cartes servies de face dans `trash` ;
 *   - une DON!! du deck DON!! — `OP17-073`, « add up to 1 DON!! card as active from your DON!! deck » (Kaido contre
 *     Robin, graine 1, rang 19) : `choose_target:s0-d04`, servie dans `don[]` avec `state: deck`.
 *
 * L'écran pose la candidate dans la fenêtre, de dos, et envoie l'identifiant servi tel quel ; le refus servi a son
 * bouton. Le DOM est tenu par `session-onepiece-unseen.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { requestOf } from '../../../public/js/session-onepiece/board-request.js';
import { BACK, DON, NOTHING, PICK, UNSEEN, lookAnswer, lookOf, lookOptions, lookProblem, lookRefusal }
    from '../../../public/js/session-onepiece/board-look.js';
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
const CATALOGUE = { 'EB05-010': { name: 'Nico Robin', category: 'leader' },
    'OP17-073': { name: 'Page One', category: 'personnage' } };

const card = (id, number) => ({ id, card: number, arrived: 0 });
const hidden = (seat, zone, n) => Array.from({ length: n },
    (_, i) => ({ id: `s${seat}-${zone}-${String(i).padStart(2, '0')}`, hidden: true }));
const act = (id) => {
    const [kind, ids = ''] = id.split(':');

    return { id, kind, label: '—', designates: ids ? ids.split(',') : [], value: null };
};

/** Un rang servi au joueur (siège 0) : son Leader, un Personnage, son deck par places, ses DON!!, la demande. */
function served({ leader, character = [], don = [], awaiting, actions = [], arrangements = [] }) {
    const seat = (position, zones, dons = []) => ({ seat: position, don: dons, zones: { hand: [], trash: [],
        stage: [], character: [], life: hidden(position, 'life', 4), deck: hidden(position, 'deck', 30), ...zones } });

    return {
        sequence: 194,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0, sequence: 194,
            state: { turn: 12, phase: 'main', activeSeat: 1, firstPlayer: 0, battle: null,
                resolution: { current: null, queue: [] },
                seats: [seat(0, { leader: [leader], character }, don),
                    seat(1, { leader: [card('s1-c00', 'OP09-081')], hand: hidden(1, 'hand', 5) })] },
            awaiting, legalActions: actions.map(act), arrangements, journal: [],
        },
    };
}

const ROBIN_TEXT = '[Once Per Turn] When one of your Characters with the <Wisdom> attribute and without [Blocker] is '
    + 'K.O.\'d, add up to 1 card from the top of your deck to the top of your Life cards.';
const ROBIN = readBoard(served({
    leader: card('s0-c00', 'EB05-010'),
    awaiting: { kind: 'target', seat: 0, about: ['s0-c00'], amount: 1, upTo: true, declinable: true, zones: [],
        verb: 'add', source: { card: 's0-c00', effect: 't0', text: ROBIN_TEXT } },
    actions: ['choose_nothing', 'choose_target:s0-c45'],
}));

const KAIDO_TEXT = '[On Play] You may trash 1 card from your hand: If your Leader has the {Animal Kingdom Pirates} '
    + 'type, add up to 1 DON!! card as active from your DON!! deck.';
const DONS = [{ id: 's0-d00', state: 'active' }, { id: 's0-d01', state: 'rested' },
    ...['s0-d04', 's0-d05', 's0-d06'].map((id) => ({ id, state: 'deck' }))];
const KAIDO = readBoard(served({
    leader: card('s0-c00', 'OP17-058'),
    character: [card('s0-c15', 'OP17-073')],
    don: DONS,
    awaiting: { kind: 'target', seat: 0, about: ['s0-c15'], amount: 1, upTo: true, declinable: true, zones: [],
        verb: 'add', source: { card: 's0-c15', effect: 't0', text: KAIDO_TEXT } },
    actions: ['choose_nothing', 'choose_target:s0-d04'],
}));

test('le dessus du deck (EB05-010) : ni le panneau ni « regarder », la fenêtre des cartes hors du plateau', () => {
    assert.equal(requestOf(ROBIN), null);
    const look = lookOf(ROBIN);
    assert.equal(look.kind, UNSEEN);
    assert.notEqual(look.kind, PICK);
    assert.deepEqual(look.cards, [{ id: 's0-c45', number: null, from: null, face: BACK, offered: true }]);
    assert.deepEqual(look.zones, [{ key: 'unseen', min: 0, max: null, ranked: false },
        { key: 'chosen', min: 0, max: 1, ranked: false }]);
    assert.deepEqual(look.sizes, [0, 1]);
    assert.equal(look.start, 'unseen');
});

test('le dessus du deck : la réponse envoie l\'identifiant servi tel quel, ou le refus servi', () => {
    const look = lookOf(ROBIN);
    const offered = new Set(ROBIN.actions.map((one) => one.id));
    assert.equal(lookAnswer(look, { unseen: [], chosen: ['s0-c45'] }), 'choose_target:s0-c45');
    assert.equal(lookAnswer(look, { unseen: ['s0-c45'], chosen: [] }), 'choose_nothing');
    // Le bouton du refus envoie `choose_nothing` quelle que soit la répartition.
    assert.equal(lookAnswer(look, { unseen: [], chosen: ['s0-c45'] }, NOTHING), 'choose_nothing');
    for (const placed of [{ unseen: [], chosen: ['s0-c45'] }, { unseen: ['s0-c45'], chosen: [] }]) {
        assert.ok(offered.has(lookAnswer(look, placed)));
    }
    assert.equal(lookProblem(look, { unseen: 1, chosen: 0 }), null);
    assert.equal(lookRefusal(look, 's0-c45', 'chosen'), null);
});

test('le dessus du deck : les options d\'OpLook — le titre, les deux cases, « Confirm » et « Choose nothing »', () => {
    const options = lookOptions(lookOf(ROBIN), ROBIN, EN, 'Nico Robin');
    assert.equal(options.title, 'Cards not on the board');
    assert.equal(options.source, 'Nico Robin');
    assert.match(options.lead, /add up to 1 card from the top of your deck/);
    assert.equal(options.start, 'unseen');
    assert.deepEqual(options.zones.map((zone) => [zone.key, zone.tag, zone.rule, zone.button, zone.max]), [
        ['unseen', 'Offered', 'not chosen · face down when hidden', 'Leave', undefined],
        ['chosen', 'Chosen', 'up to 1', 'Choose', 1]]);
    assert.deepEqual(options.actions, [{ key: 'ok', label: 'Confirm', kbd: 'Enter' },
        { key: 'nothing', label: 'Choose nothing', kbd: 'Esc', ghost: true }]);
    const fr = lookOptions(lookOf(ROBIN), ROBIN, FR, 'Nico Robin');
    assert.deepEqual([fr.title, fr.zones[0].tag, fr.actions.map((one) => one.label)],
        ['Des cartes hors du plateau', 'Offertes', ['Valider', 'Ne rien choisir']]);
});

test('le dessus du deck : la Demande dit de répondre dans la fenêtre, la carte n\'est pas montrée', () => {
    const html = askHtml(ROBIN, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /data-ask-kind="target"/);
    assert.match(html, /Answer in the window/);
    assert.match(html, /Effect of <b>Nico Robin<\/b>/);
    assert.match(html, /face down when hidden/);
    assert.doesNotMatch(html, /Your decision/);
    assert.match(askHtml(ROBIN, FR, { live: true, catalogue: CATALOGUE }), /de dos quand elles sont cachées/);
});

test('une DON!! du deck DON!! (OP17-073) : posée en DON!! de dos, l\'identifiant servi envoyé', () => {
    assert.deepEqual(KAIDO.seats[0].donDeck, ['s0-d04', 's0-d05', 's0-d06']);
    assert.equal(requestOf(KAIDO), null);
    const look = lookOf(KAIDO);
    assert.equal(look.kind, UNSEEN);
    assert.deepEqual(look.cards, [{ id: 's0-d04', number: null, from: 'don', face: DON, offered: true }]);
    assert.equal(lookAnswer(look, { unseen: [], chosen: ['s0-d04'] }), 'choose_target:s0-d04');
    assert.equal(lookAnswer(look, { unseen: ['s0-d04'], chosen: [] }, NOTHING), 'choose_nothing');
    assert.equal(EN.text('look.unseen_don'), 'A DON!! card of the DON!! deck');
});

test('sans refus servi, pas de bouton « Choose nothing » ; le compte servi reste exigé', () => {
    const model = readBoard(served({
        leader: card('s0-c00', 'EB05-010'),
        awaiting: { kind: 'target', seat: 0, about: ['s0-c00'], amount: 1, upTo: false, declinable: false,
            zones: [], verb: 'add', source: { card: 's0-c00', effect: 't0', text: ROBIN_TEXT } },
        actions: ['choose_target:s0-c45'],
    }));
    const look = lookOf(model);
    assert.deepEqual(look.sizes, [1]);
    assert.deepEqual(lookOptions(look, model, EN, '—').actions.map((one) => one.key), ['ok']);
    assert.equal(lookAnswer(look, { unseen: ['s0-c45'], chosen: [] }), null);
    assert.equal(lookAnswer(look, { unseen: ['s0-c45'], chosen: [] }, NOTHING), null);
});

test('une demande de l\'autre siège n\'ouvre aucune fenêtre', () => {
    const model = readBoard(served({
        leader: card('s0-c00', 'EB05-010'),
        awaiting: { kind: 'target', seat: 1, about: [], amount: 1, zones: [] },
    }));
    assert.equal(lookOf(model), null);
});

test('une carte de sa Défausse (OP17-081) : posée de face dans la fenêtre, une seule envoyée', () => {
    const text = '[On Play] You may trash 1 card from your hand: Add up to 1 Character card with a cost of 8 or less '
        + 'other than [Gerd] from your trash to your hand.';
    const model = readBoard(served({
        leader: card('s0-c00', 'OP17-077'),
        character: [card('s0-c13', 'OP17-081')],
        awaiting: { kind: 'target', seat: 0, about: ['s0-c13'], amount: 1, upTo: true, declinable: true, zones: [],
            verb: 'add', source: { card: 's0-c13', effect: 't1', text } },
        actions: ['choose_nothing', 'choose_target:s0-c09', 'choose_target:s0-c20'],
    }));
    model.seats[0].trash.cards.push(...[['s0-c20', 'OP17-083'], ['s0-c09', 'OP17-080']]
        .map(([id, number]) => ({ id, number, rested: false })));
    assert.equal(requestOf(model), null);
    const look = lookOf(model);
    assert.equal(look.kind, UNSEEN);
    assert.deepEqual(look.cards.map((one) => [one.id, one.number, one.from, one.face]),
        [['s0-c09', 'OP17-080', 'trash', null], ['s0-c20', 'OP17-083', 'trash', null]]);
    assert.equal(lookAnswer(look, { unseen: ['s0-c09'], chosen: ['s0-c20'] }), 'choose_target:s0-c20');
    assert.equal(lookAnswer(look, { unseen: [], chosen: ['s0-c20', 's0-c09'] }), null);
});
