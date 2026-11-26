/*
 * Incliner ses DON!! puis jouer, à l'écran (one-piece E6/4.29) : les DON!! marquées sont exactement celles de
 * `payment.engaged` ; chaque geste envoie l'identifiant servi ; l'ordre affiché des DON!! redressées est gardé, si bien
 * que la marque d'une DON!! restée inclinée ne saute pas quand le fait l'a reportée sur une autre identité (ADR 0435) ;
 * la Demande `main` compte les DON!! inclinées d'avance. Les formes sont celles que le serveur sert (E5/4.29,
 * `state.md#payment-d-avance`), réduites à ce qu'on éprouve.
 *
 * Le DOM n'est pas ici : l'e2e `session-onepiece-engage.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { payOffers } from '../../../public/js/session-onepiece/board-pay.js';
import { DISENGAGE_CLICKS, ENGAGE_CLICKS, aheadDons, aheadGesture, aheadHtml, offersAhead } from
    '../../../public/js/session-onepiece/board-engage.js';
import { costZoneHtml, halfHtml, shownOrder } from '../../../public/js/session-onepiece/board-view.js';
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

const action = (kind, target, extra = {}) => ({ id: target ? `${kind}:${target}` : kind, kind,
    designates: target ? [target] : [], value: null, ...extra });
const don = (seat, i, state) => ({ id: `s${seat}-d0${i}`, state });

/** Le tour 5 servi au lecteur `viewer` : quatre DON!! redressées, `engaged` inclinées d'avance (sans carte payée). */
function served({ engaged = [], viewer = 0, rested = 0, legalActions = null } = {}) {
    const dons = (seat) => [1, 2, 3, 4].map((i) => don(seat, i, 'active'))
        .concat(Array.from({ length: rested }, (_, i) => don(seat, 5 + i, 'rested')));
    const seat = (position) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: [], leader: [{ id: `s${position}-c00`, card: 'OP16-001', arrived: 0 }],
            character: [], stage: [], life: [] },
        don: dons(position),
    });
    const offered = legalActions ?? [
        action('end_main_phase'),
        ...[1, 2, 3, 4].map((i) => `s0-d0${i}`).filter((id) => !engaged.includes(id))
            .map((id) => action('engage_don', id)),
        ...engaged.map((id) => action('disengage_don', id)),
    ];
    const payment = engaged.length > 0 ? { seat: 0, for: null, due: null, engaged } : null;

    return {
        sequence: 13,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: viewer,
            sequence: 13,
            state: { turn: 5, phase: 'main', activeSeat: 0, firstPlayer: 1, seats: [seat(0), seat(1)] },
            awaiting: viewer === 0 ? { kind: 'main', seat: 0 } : null,
            advance: false, outcome: null, step: null, journal: [],
            legalActions: viewer === 0 ? offered : [], derived: {}, payment,
        },
    };
}

const DON_HTML = /<span class="op-don__card([^"]*)" data-don="([^"]+)"( data-engaged="\d+")?>/g;
const marked = (html) => [...html.matchAll(DON_HTML)].filter((m) => m[1].includes('is-chosen')).map((m) => m[2]);

test('les DON!! marquées sont exactement celles de `payment.engaged`, sans carte en paiement ; aucune sans elles', () => {
    const model = readBoard(served({ engaged: ['s0-d03', 's0-d01'] }), 0);
    assert.deepEqual(aheadDons(model), ['s0-d03', 's0-d01']);
    const zone = costZoneHtml(model.seats[0], EN, model.payment.engaged);
    assert.deepEqual(marked(zone), ['s0-d01', 's0-d03']);
    assert.equal((zone.match(/data-engaged/g) ?? []).length, 2);
    // Le rang de chacune dans l'ordre des gestes : les premières inclinées paient d'abord (ADR 0435, réponse 3).
    assert.match(zone, /data-don="s0-d01" data-engaged="1"/);
    assert.match(zone, /data-don="s0-d03" data-engaged="0"/);
    assert.match(zone, /<span class="op-don__card" data-don="s0-d02">/);

    const none = readBoard(served(), 0);
    assert.deepEqual(aheadDons(none), []);
    assert.deepEqual(marked(costZoneHtml(none.seats[0], EN, [])), []);
});

test('une DON!! épuisée n’est jamais marquée, même nommée par le paiement', () => {
    const model = readBoard(served({ engaged: ['s0-d05'], rested: 1 }), 0);
    const zone = costZoneHtml(model.seats[0], EN, ['s0-d05']);
    assert.match(zone, /<span class="op-don__card is-rested" data-don="s0-d05">/);
});

test('l’adversaire et le spectateur voient les mêmes marques (ADR 0435) ; leur offre est vide', () => {
    const model = readBoard(served({ engaged: ['s0-d02'], viewer: 1 }), 1);
    assert.deepEqual(model.actions, []);
    assert.equal(offersAhead(model.actions), false);
    // Le siège 0 est en haut pour le siège 1 : la demi-page reçoit les engagées de son siège (`board.js`).
    const half = halfHtml(model.seats[0], {}, false, EN, { turn: 5, engaged: model.payment.engaged });
    assert.deepEqual(marked(half), ['s0-d02']);
});

test('chaque geste envoie l’identifiant servi : le double clic incline une redressée, le clic reprend une inclinée',
    () => {
        const model = readBoard(served({ engaged: ['s0-d02'] }), 0);
        const offers = payOffers(model.actions);
        assert.equal(offersAhead(model.actions), true);
        assert.equal(aheadGesture(offers, 's0-d01', ENGAGE_CLICKS), 'engage_don:s0-d01');
        assert.equal(aheadGesture(offers, 's0-d02', DISENGAGE_CLICKS), 'disengage_don:s0-d02');
        // Le clic simple d'une redressée est celui du don (E6/4.6) ; le double clic d'une inclinée n'envoie rien.
        assert.equal(aheadGesture(offers, 's0-d01', DISENGAGE_CLICKS), null);
        assert.equal(aheadGesture(offers, 's0-d02', ENGAGE_CLICKS), null);
        assert.equal(aheadGesture(offers, 's0-d09', ENGAGE_CLICKS), null, 'une DON!! non offerte n’a pas de geste');
        assert.equal(aheadGesture(offers, 's0-d01', 3), null);
    });

test('sans `engage_don` ni `disengage_don` offerts, le geste ne se branche pas', () => {
    const model = readBoard(served({ legalActions: [action('end_main_phase')] }), 0);
    assert.equal(offersAhead(model.actions), false);
});

test('l’ordre affiché : les mêmes identités gardent leur place', () => {
    const shown = [{ id: 's0-d03', engaged: false }, { id: 's0-d01', engaged: true }, { id: 's0-d02', engaged: false }];
    assert.deepEqual(shownOrder(['s0-d01', 's0-d02', 's0-d03'], ['s0-d01', 's0-d02'], shown),
        ['s0-d03', 's0-d01', 's0-d02']);
});

test('l’ordre affiché : un paiement qui reporte la DON!! restée inclinée sur une autre identité — la marque reste',
    () => {
        // Engagées d04 puis d03, coût 1 : le tampon compte d04, la règle épuise d01 ; d03 reste servie engagée. Le
        // plateau a couché la première marquée (d03) : il dessine d01, d02, d04 (marquée).
        const shown = [{ id: 's0-d01', engaged: false }, { id: 's0-d02', engaged: false },
            { id: 's0-d04', engaged: true }];
        const order = shownOrder(['s0-d02', 's0-d03', 's0-d04'], ['s0-d03'], shown);
        assert.deepEqual(order, ['s0-d02', 's0-d04', 's0-d03']);
        const seat = { don: { active: 3, rested: 1, given: 0, deck: 6 },
            dons: { active: ['s0-d02', 's0-d03', 's0-d04'], rested: ['s0-d01'] } };
        const zone = costZoneHtml(seat, EN, ['s0-d03'], shown);
        const active = [...zone.matchAll(/<span class="op-don__card( is-chosen)?" data-don="([^"]+)"/g)]
            .map((m) => Boolean(m[1]));
        assert.deepEqual(active, [false, false, true], 'la troisième place reste marquée');
    });

test('l’ordre affiché : un autre nombre de DON!! ou d’engagées — l’ordre servi', () => {
    const shown = [{ id: 's0-d01', engaged: false }, { id: 's0-d02', engaged: false }];
    assert.deepEqual(shownOrder(['s0-d01', 's0-d02', 's0-d03'], [], shown), ['s0-d01', 's0-d02', 's0-d03']);
    assert.deepEqual(shownOrder(['s0-d03', 's0-d04'], ['s0-d03'], shown), ['s0-d03', 's0-d04']);
    assert.deepEqual(shownOrder(['s0-d01', 's0-d02'], [], []), ['s0-d01', 's0-d02']);
    assert.deepEqual(shownOrder([null, null], [], shown), [null, null], 'des DON!! sans identité servie');
});

test('la Demande `main` compte les DON!! inclinées d’avance, dans les deux langues ; rien sans elles', () => {
    const model = readBoard(served({ engaged: ['s0-d02', 's0-d04'] }), 0);
    assert.match(aheadHtml(model, EN), /data-ahead="2"/);
    assert.match(aheadHtml(model, EN), /2 DON!! engaged: they pay for the next card you play\. A click releases one\./);
    assert.match(aheadHtml(model, FR), /2 DON!! engagées : elles paient la prochaine carte jouée\. Un clic en relâche/);
    const ask = askHtml(model, EN, { live: true });
    assert.match(ask, /data-ask-kind="main"/);
    assert.match(ask, /data-ahead="2"/);
    assert.match(ask, /data-answer="end_main_phase"/);
    assert.equal(aheadHtml(readBoard(served(), 0), EN), '');
    assert.doesNotMatch(askHtml(readBoard(served(), 0), EN, { live: true }), /data-ahead/);
});
