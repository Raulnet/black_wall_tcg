/*
 * Le sixième Personnage au panneau (one-piece E6/4.31, ADR 0429) : entre le paiement et la défausse, la carte payée est
 * montrée dans le panneau « En jeu », de face, POUR LES DEUX SIÈGES — la projection la sert à l'adversaire par son
 * identité et lui sert la demande sous `awaiting` (E5/4.31) — et elle quitte la main dessinée ; la Demande dit de
 * défausser avant de la poser, ou, chez l'adversaire, qu'il attend cette défausse ; le rang du paiement finit par un
 * temps `shown` (la carte de la main au panneau), puis `pose`. Les formes sont celles de la fiche E5/4.31
 * (`#pour-l-ecran`, graine 5, rangs 297 et 298), réduites à ce qu'on éprouve ; le DOM est tenu par l'e2e
 * `session-onepiece-sixth.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readJournal, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml, inPlayHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { handHtml } from '../../../public/js/session-onepiece/board-view.js';
import { handMarks } from '../../../public/js/session-onepiece/board-character.js';
import { handShown, waitingShown } from '../../../public/js/session-onepiece/board-discard.js';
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
    'OP16-049': { name: 'Portgas.D.Ace', category: 'personnage', cost: 3, power: 5000 },
    'OP16-045': { name: 'Jozu', category: 'personnage', cost: 2, power: 4000 },
    'OP16-026': { name: 'Marco', category: 'personnage', cost: 2, power: 3000 },
    'OP09-090': { name: 'Vista', category: 'personnage', cost: 2, power: 3000 },
};

const card = (id, number, arrived = 0) => ({ id, card: number, arrived });
const FIVE = (seat) => [3, 12, 33, 38, 40].map((n) => ({ ...card(`s${seat}-c${String(n).padStart(2, '0')}`,
    'OP09-090', 4), state: 'active' }));
const PAID = 's1-c25';

/**
 * Le rang du paiement d'un sixième Personnage du siège 1 (la graine 5 de la E5/4.31, rang 297), lu par `viewer` : la
 * demande `discard_character` servie aux deux sièges ; la main du siège 1 en clair pour lui, la seule carte payée par
 * son identité pour l'adversaire, à sa place (rang 2). `step` : le paiement, `null` pour un état relu.
 */
function paying(viewer, { step = true, awaiting = true, partial = false } = {}) {
    const clear = [card('s1-c36', 'OP16-045'), card('s1-c30', 'OP16-026'), card(PAID, 'OP16-049')];
    const hidden = [{ id: 's1-hand-00', hidden: true }, { id: 's1-hand-01', hidden: true }, card(PAID, 'OP16-049')];
    const seat = (position, hand) => ({
        seat: position,
        zones: { deck: [], hand, trash: [], leader: [card(`s${position}-c00`, 'OP16-001')],
            character: position === 1 ? FIVE(1) : [], stage: [], life: [] },
        don: [1, 2, 3].map((i) => ({ id: `s${position}-d0${i}`, state: 'rested' })),
    });
    const own = viewer === 1;
    const asked = { kind: 'discard_character', seat: 1, about: [PAID], amount: null };
    const moves = [{ kind: 'don', seat: 1, count: 3, from: 'active', to: 'rested', card: null }];

    return {
        sequence: 297,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: viewer,
            sequence: 297,
            state: { turn: 9, phase: 'main', activeSeat: 1, firstPlayer: 0, battle: null,
                seats: [seat(0, [{ id: 's0-hand-00', hidden: true }]), seat(1, own ? clear : hidden)],
                pending: awaiting ? asked : null },
            awaiting: awaiting ? asked : null,
            advance: !own,
            outcome: null,
            step: step ? { sequence: 297, kind: 'play_card', seat: 1, partial, moves } : null,
            journal: [{ id: '297:0', sequence: 297, turn: 9, seat: 1, key: 'main.play_card',
                text: 'Player 2 play Portgas.D.Ace (3)' }],
            legalActions: own ? FIVE(1).map((one) => ({ id: `discard_character:${one.id}`, kind: 'discard_character',
                designates: [one.id], value: null })) : [],
            derived: {},
            payment: null,
        },
    };
}

const plan = (data, before = null) => {
    const model = readBoard(data, data.projection.forSeat);

    return planStep(readStep(data), model, model.viewer, before);
};

function recorder() {
    const calls = [];
    const names = ['shuffle', 'banner', 'phase', 'enter', 'leave', 'move', 'count', 'don', 'ready', 'no_draw', 'expire',
        'score', 'rest', 'attack', 'power', 'present', 'band', 'clash', 'life', 'ko', 'trigger', 'release', 'shown',
        'error'];
    const prims = Object.fromEntries(names.map((name) => [name, (call) => calls.push([name, call?.card?.id ?? null])]));

    return { calls, prims: { ...prims, log: (lines) => calls.push(['log', lines.map((line) => line.id)]),
        pose: () => calls.push(['pose']) } };
}

for (const viewer of [1, 0]) {
    const who = viewer === 1 ? 'le siège interrogé' : 'son adversaire';

    test(`${who} : la carte payée est au panneau tant que la demande la désigne, de face, et quitte la main dessinée`, () => {
        const model = readBoard(paying(viewer), viewer);
        assert.deepEqual(waitingShown(model), { seat: 1, card: model.seats[1].hand.cards[2], at: 2 });
        const panel = inPlayHtml(model, CATALOGUE, EN);
        assert.match(panel, new RegExp(`data-in-play-discard="${viewer === 1 ? 'mine' : 'theirs'}"`));
        assert.match(panel, new RegExp(`data-card="OP16-049" data-id="${PAID}"`), 'de face, par son identité servie');
        assert.match(panel, /<strong>Portgas\.D\.Ace<\/strong><span>OP16-049<\/span>/);
        assert.doesNotMatch(panel, /is-facedown/);
        const shown = handShown(model.seats[1], model);
        assert.equal(shown.hand.count, 2);
        assert.ok(!shown.hand.cards.some((one) => one.id === PAID));
        assert.equal(handHtml(shown, CATALOGUE, viewer === 1, EN).n, 2);
        assert.equal(handShown(model.seats[0], model), model.seats[0], 'l’autre main est dessinée telle que servie');
    });

    test(`${who} : la demande levée, la carte n’est plus au panneau et revient à la main dessinée`, () => {
        const model = readBoard(paying(viewer, { awaiting: false }), viewer);
        assert.equal(waitingShown(model), null);
        assert.match(inPlayHtml(model, CATALOGUE, EN), /data-in-play-empty/);
        assert.equal(handShown(model.seats[1], model).hand.count, 3);
    });

    test(`${who} : le rang du paiement — le paiement, puis la carte au panneau (\`shown\`), la ligne, la pose`, async () => {
        const data = paying(viewer);
        const beats = plan(data);
        assert.deepEqual(beats.map((beat) => beat.map((call) => call.op)), [['don'], ['shown']]);
        assert.deepEqual(beats[1][0], { op: 'shown', seat: 1, card: { id: PAID, number: 'OP16-049', at: 2 },
            from: { seat: 1, zone: 'hand' }, index: 0 });
        const { calls, prims } = recorder();
        const model = readBoard(data, viewer);
        await playStep(readStep(data), model, viewer, readJournal(data), prims);
        assert.deepEqual(calls, [['don', null], ['shown', PAID], ['log', ['297:0']], ['pose']],
            'la pose en dernier : l’état après animation est le rendu direct, la carte au panneau');
    });

    test(`${who} : une carte déjà au panneau ne s’y rejoue pas ; un pas \`partial\` la pose sans voyage`, () => {
        const before = readBoard(paying(viewer, { step: false }), viewer);
        assert.deepEqual(plan(paying(viewer), before).map((beat) => beat.map((call) => call.op)), [['don']]);
        assert.ok(!plan(paying(viewer, { partial: true })).flat().some((call) => call.op === 'shown'));
    });
}

test('la Demande du siège interrogé : défausser un Personnage AVANT de poser la carte, dans les deux langues', () => {
    const model = readBoard(paying(1), 1);
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /<section class="op-side__ask" data-ask-kind="discard_character"/);
    assert.match(html, /trash one of your Characters before playing <b>Portgas\.D\.Ace<\/b>\./);
    assert.match(askHtml(model, FR, { live: true, catalogue: CATALOGUE }),
        /défaussez un de vos Personnages avant de poser <b>Portgas\.D\.Ace<\/b>\./);
    assert.deepEqual(handMarks(model, CATALOGUE), { 's1-c36': 'is-unplayable', 's1-c30': 'is-unplayable' },
        'la carte payée n’a plus de marque dans la main : elle est au panneau');
});

test('la Demande de l’adversaire : il attend cette défausse, la carte nommée, aucune réponse, dans les deux langues', () => {
    const model = readBoard(paying(0), 0);
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /<section class="op-side__ask is-theirs" data-ask-kind="discard_character"/);
    assert.match(html, /<p class="op-side__q">Waiting for your opponent<\/p>/);
    assert.match(html, /they trash one of their Characters before playing <b>Portgas\.D\.Ace<\/b>\./);
    assert.match(html, /op-wait/);
    assert.doesNotMatch(html, /data-answer/);
    const fr = askHtml(model, FR, { live: true, catalogue: CATALOGUE });
    assert.match(fr, /En attente de l(&#39;|&#x27;|')adversaire/);
    assert.match(fr, /il défausse un de ses Personnages avant de poser <b>Portgas\.D\.Ace<\/b>\./);
    assert.match(inPlayHtml(model, CATALOGUE, FR), /Payé par l(&#39;|&#x27;|')adversaire\./);
    assert.deepEqual(handMarks(model, CATALOGUE), {});
});

test('une défausse demandée sans la carte servie (pendant un effet, ADR 0451 point 7) : rien au panneau', () => {
    const data = paying(0);
    data.projection.state.seats[1].zones.hand[2] = { id: 's1-hand-02', hidden: true };
    const model = readBoard(data, 0);
    assert.equal(waitingShown(model), null);
    assert.match(inPlayHtml(model, CATALOGUE, EN), /data-in-play-empty/);
    assert.equal(handShown(model.seats[1], model).hand.count, 3);
});
