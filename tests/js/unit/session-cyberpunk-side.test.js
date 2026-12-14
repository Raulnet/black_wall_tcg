/*
 * La barre latérale et VOS GESTES (cyberpunk E9/5.25, ADR 0825) : `board-acts.js`, éprouvé sans navigateur sur ce que
 * `/state` sert au point `main-phase` de `cyberpunk-turn` (rang 61, tour 5, la demande `main_phase` au siège 0),
 * relevé le 2026-12-14 et réduit à ce que la section lit.
 *
 * On éprouve qu'un bouton est offert si et seulement si `legalActions` porte une offre de son genre, éteint sinon ;
 * que son sous-texte recopie la phrase servie (`projection.acts`, E9/5.25.1) et qu'il y a un bouton par effet servi,
 * aucun sans effet (ADR 0827) ; que « FAIT CE TOUR » se lit
 * dans `soldThisTurn` / `calledThisTurn` ; que les compteurs recopient le plateau ; et que la section n'existe pas hors
 * de la demande `main_phase` posée au siège qui regarde, ni sur une lecture.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { actOfKey, actsHtml, actsOf, designatedOf } from '../../../public/js/session-cyberpunk/board-acts.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const CARDS = {
    'take-control': { name: 'Take Control' },
    'corpo-security': { name: 'Corpo Security' },
    'augmented-negotiators': { name: 'Augmented Negotiators' },
    'maxtac-squadron': { name: 'MaxTac Squadron' },
};
const T = { 'acts.used': 'FAIT CE TOUR', 'acts.title': 'VOS GESTES', 'pay.eddies': 'Eddies prêts' };
const CTX = { cards: CARDS, t: T };

function offer(id, kind, designates, cost = null) {
    return { id, kind, label: kind, rule: '8.10', designates, cost, gain: null };
}

/** La réponse du point `main-phase`, vue du siège 0, réduite. */
function served(overrides = {}) {
    const zones = {
        hand: [['s0-m38', 'take-control'], ['s0-m02', 'corpo-security'], ['s0-m03', 'corpo-security'],
            ['s0-m05', 'augmented-negotiators'], ['s0-m06', 'augmented-negotiators'], ['s0-m07', 'maxtac-squadron']]
            .map(([id, card]) => ({ id, card, state: 'ready' })),
        field: [{ id: 's0-m01', card: 'corpo-security', state: 'ready' },
            { id: 's0-m04', card: 'augmented-negotiators', state: 'ready' }],
        legends: [0, 1, 2].map((n) => ({ id: `s0-legends-0${n}`, hidden: true, state: 'ready' })),
    };

    return {
        sequence: 0,
        projection: {
            viewer: 0, sequence: 0, turn: 5, phase: 'main', activeSeat: 0,
            awaiting: { seat: 0, kind: 'main_phase', label: 'Main Phase · à vous', rule: '8.10' },
            legalActions: [
                offer('attack:s0-m04,s1-gig', 'attack', ['s0-m04', 's1-gig']),
                ...[0, 1, 2].map((n) => offer(`call_legend:s0-legends-0${n}`, 'call_legend', [`s0-legends-0${n}`], 1)),
                offer('pass_turn', 'pass_turn', []),
                offer('play_program:s0-m38', 'play_program', ['s0-m38'], 2),
                ...['m02', 'm03', 'm05', 'm06', 'm07'].map((m) => offer(`play_unit:s0-${m}`, 'play_unit', [`s0-${m}`])),
                offer('sell_for_turn:s0-m38', 'sell_for_turn', ['s0-m38']),
            ],
            board: { seats: [
                { seat: 0, payable: 4, readyLegends: 3, eddies: { ready: 1, total: 1 } },
                { seat: 1, payable: 3, readyLegends: 3, eddies: { ready: 0, total: 0 } },
            ], attack: null },
            acts: {
                play: { count: 6, text: '6 jouables dans votre main' },
                sell: { count: 1, text: '1 fois par tour · 1 carte à Sell Tag' },
                call: { cost: 1, text: '1 €$ · retourner une Legend face cachée' },
                attack: { count: 1, cards: ['s0-m04'], text: '1 prête sans Lag : Augmented Negotiators' },
                effects: [],
            },
            state: { seats: [{ seat: 0, zones, soldThisTurn: null, calledThisTurn: null, ...overrides },
                { seat: 1, zones: {} }] },
            ...(overrides.projection ?? {}),
        },
    };
}

const byName = (read) => Object.fromEntries(read.acts.map((act) => [act.name, act]));

test('un bouton par geste de l\'épreuve, offert si et seulement si legalActions porte une offre de son genre', () => {
    const acts = byName(actsOf(readBoard(served()), CTX));
    assert.deepEqual(Object.keys(acts), ['play', 'sell', 'call', 'attack'], 'aucun bouton d\'effet sans effet servi');
    assert.deepEqual(Object.fromEntries(Object.entries(acts).map(([name, act]) => [name, act.offered])),
        { play: true, sell: true, call: true, attack: true });
    assert.ok(!Object.values(acts).some((act) => act.used));
});

test('le sous-texte recopie la phrase servie de chaque geste, sans rien compter ni composer', () => {
    const acts = byName(actsOf(readBoard(served()), CTX));
    assert.equal(acts.play.sub, '6 jouables dans votre main');
    assert.equal(acts.sell.sub, '1 fois par tour · 1 carte à Sell Tag');
    assert.equal(acts.call.sub, '1 €$ · retourner une Legend face cachée');
    assert.equal(acts.attack.sub, '1 prête sans Lag : Augmented Negotiators');
    const html = actsHtml(readBoard(served()), CTX);
    assert.match(html, /<b>acts\.play<\/b><small>6 jouables dans votre main<\/small><\/span><kbd>J<\/kbd>/);
    const bare = served();
    delete bare.projection.acts;
    assert.deepEqual(actsOf(readBoard(bare), CTX).acts.map((act) => act.sub), ['', '', '', ''], 'rien sans phrase servie');
});

test('un bouton par effet servi : le libellé et le texte servis, et le clic entoure la carte de SON offre', () => {
    const point = served();
    point.projection.legalActions.push(offer('activate:s0-l1,l2', 'activate', ['s0-l1', 'l2']),
        offer('activate:s0-m04,l0', 'activate', ['s0-m04', 'l0']));
    point.projection.acts.effects = [
        { id: 'activate:s0-l1,l2', card: 's0-l1', line: 2, label: 'Effet {Spend} · Muamar Reyes',
            text: 'Adjust a Gig by 1.' },
        { id: 'activate:s0-m04,l0', card: 's0-m04', line: 0, label: 'Effet · Augmented Negotiators', text: 'Draw 1.' },
        { id: 'activate:s0-m99,l0', card: 's0-m99', line: 0, label: 'Effet · non offert', text: 'x' },
    ];
    const model = readBoard(point);
    const effects = actsOf(model, CTX).acts.filter((act) => act.name === 'activate');
    assert.deepEqual(effects.map((act) => [act.title, act.sub, act.offerId]), [
        ['Effet {Spend} · Muamar Reyes', 'Adjust a Gig by 1.', 'activate:s0-l1,l2'],
        ['Effet · Augmented Negotiators', 'Draw 1.', 'activate:s0-m04,l0'],
    ], 'une entrée sans offre servie n\'est pas peinte');
    const html = actsHtml(model, CTX);
    assert.match(html, /data-side-act="activate" data-side-effect="activate:s0-l1,l2" aria-pressed="false">.*<b>Effet \{Spend\} · Muamar Reyes<\/b><small>Adjust a Gig by 1\.<\/small><\/span><kbd>E<\/kbd>/);
    assert.deepEqual(designatedOf(model, 'activate', 'activate:s0-m04,l0'), ['s0-m04']);
    assert.deepEqual(designatedOf(model, 'activate'), ['s0-l1', 's0-m04']);
});

test('ce que la page entoure au clic : la première désignation de chaque offre du geste, dans l\'ordre servi', () => {
    const model = readBoard(served());
    assert.deepEqual(designatedOf(model, 'call'), ['s0-legends-00', 's0-legends-01', 's0-legends-02']);
    assert.deepEqual(designatedOf(model, 'attack'), ['s0-m04']);
    assert.deepEqual(designatedOf(model, 'activate'), []);
});

test('« FAIT CE TOUR » se lit dans l\'état servi du siège, le bouton éteint', () => {
    const model = readBoard(served({ soldThisTurn: 's0-eddies-01' }));
    model.legalActions = model.legalActions.filter((one) => one.kind !== 'sell_for_turn');
    const html = actsHtml(model, CTX);
    assert.match(html, /data-side-act="sell" aria-pressed="false" disabled>.*<span class="cp-act__used">FAIT CE TOUR/);
    assert.match(html, /data-side-act="call" aria-pressed="false">.*<kbd>C<\/kbd>/);
    assert.doesNotMatch(html, /data-side-act="activate"/, 'aucun effet servi, aucun bouton d\'effet');
});

test('les compteurs recopient le plateau du siège qui regarde, un compteur non servi n\'est pas peint', () => {
    const html = actsHtml(readBoard(served()), CTX);
    assert.match(html, /data-pay-cell="pay\.eddies"><small>Eddies prêts<\/small><b class="is-eddie">1<\/b>/);
    assert.match(html, /data-pay-cell="pay\.legends"><small>pay\.legends<\/small><b>3<\/b>/);
    assert.match(html, /data-pay-cell="pay\.payable"><small>pay\.payable<\/small><b>4<\/b>/);
    const bare = served();
    delete bare.projection.board.seats[0].readyLegends;
    assert.doesNotMatch(actsHtml(readBoard(bare), CTX), /pay\.legends/);
});

test('la section n\'existe qu\'à la demande main_phase posée au siège qui regarde, sur une page qui joue', () => {
    assert.equal(actsHtml(readBoard(served()), CTX, false), '', 'une lecture');
    const other = served({ projection: { awaiting: { seat: 1, kind: 'main_phase' }, legalActions: [] } });
    assert.equal(actsHtml(readBoard(other), CTX), '');
    const roll = served({ projection: { awaiting: { seat: 0, kind: 'roll_in' } } });
    assert.equal(actsHtml(readBoard(roll), CTX), '');
    const over = served({ projection: { result: { winner: 0, cause: 'seven_gigs' } } });
    assert.equal(actsHtml(readBoard(over), CTX), '');
});

test('les touches de l\'épreuve', () => {
    assert.deepEqual(['j', 'S', 'c', 'A', 'e', 'x'].map((key) => actOfKey(key)?.name),
        ['play', 'sell', 'call', 'attack', 'activate', undefined]);
});
