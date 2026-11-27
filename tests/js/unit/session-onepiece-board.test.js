/*
 * Le plateau One Piece en lecture seule (one-piece E6/4.2) : un état servi par `/state` → le balisage attendu, zone
 * par zone. `board-read.js` réduit la réponse à un modèle (la seule lecture de sa forme), `board-view.js` et
 * `board-mid.js` le dessinent. On éprouve ici ce que chaque zone écrit, et ce
 * qu'elle n'écrit PAS : aucune valeur dérivée inventée,
 * une carte sans numéro de dos, une zone servie par son seul compte.
 *
 * Les textes (E6/4.2.1, ADR 0370) : chaque fonction de dessin reçoit le catalogue d'une langue (`t`), lu ici dans
 * les fichiers de traduction du plugin eux-mêmes — l'anglais pour les tests de forme, puis les deux langues.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-onepiece/board-read.js';
import {
    cardHtml, charactersZoneHtml, costZoneHtml, deckZoneHtml, donDeckZoneHtml, handHtml, halfHtml,
    leaderZoneHtml, lifeZoneHtml, stageZoneHtml, trashZoneHtml,
} from '../../../public/js/session-onepiece/board-view.js';
import {
    askHtml, clashHtml, inPlayHtml, midHtml, phasesHtml, scoreHtml, stateSentence, turnHtml,
} from '../../../public/js/session-onepiece/board-mid.js';
import { boardText } from '../../../public/js/session-onepiece/board-text.js';

/** Un fichier de traduction du plateau : une clef par ligne, la valeur entre guillemets doubles (forme tenue en PHP). */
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
    'OP16-001': { name: 'Portgas D. Ace', image: null, category: 'leader', cost: null, power: 5000, life: 5 },
    'OP16-002': { name: 'Izo', image: '/images/x.webp', category: 'personnage', cost: 3, power: 4000, counter: 1000 },
    'OP16-022': { name: 'Monkey D. Luffy', image: null, category: 'leader', cost: null, power: 5000, life: 4 },
    'OP16-050': { name: 'Thousand Sunny', image: null, category: 'lieu', cost: 2, power: null, counter: null },
};

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });
const don = (seat, states) => states.map((state, i) => ({ id: `s${seat}-d${i + 1}`, state, ...(
    state === 'given' ? { holder: `s${seat}-c00` } : {}) }));

function seat(position, leader, zones = {}, dons = Array(10).fill('deck')) {
    return {
        seat: position,
        zones: {
            deck: Array.from({ length: 40 }, (_, i) => card(`s${position}-c${i + 10}`, 'OP16-002')),
            hand: [], trash: [], leader: [card(`s${position}-c00`, leader, { state: 'active' })], character: [],
            stage: [], life: [],
            ...zones,
        },
        don: don(position, dons),
    };
}

function served(state, extra = {}) {
    return {
        sequence: 12,
        status: 'in_progress',
        seats: [
            { position: 0, controller: 'human', name: 'Me', deck: 'Ace' },
            { position: 1, controller: 'cpu', name: 'CPU', deck: 'Luffy' },
        ],
        state,
        projection: { masked: false, state, awaiting: null, advance: false, outcome: null, ...extra },
    };
}

const MIDGAME = {
    turn: 3, firstPlayer: 1, activeSeat: 0, phase: 'main', battle: null, outcome: null,
    seats: [
        seat(0, 'OP16-001', {
            hand: [card('s0-c11', 'OP16-002'), card('s0-c12', 'OP16-050')],
            character: [card('s0-c13', 'OP16-002', { state: 'rested' })],
            stage: [card('s0-c14', 'OP16-050', { state: 'active' })],
            life: [card('s0-c15', 'OP16-002'), card('s0-c16', 'OP16-002', { faceUp: true })],
            trash: [card('s0-c17', 'OP16-002')],
        }, ['active', 'active', 'rested', 'given', 'given', 'deck', 'deck', 'deck', 'deck', 'deck']),
        seat(1, 'OP16-022', { hand: [card('s1-c11', 'OP16-002')], life: [card('s1-c12', 'OP16-002')] }),
    ],
};

test('the model: the projection state wins, the viewer is the human seat, DON!! counted by state', () => {
    const model = readBoard(served(MIDGAME, { state: { ...MIDGAME, turn: 4 } }));

    assert.equal(model.turn, 4, 'the projection state, not the raw one');
    assert.equal(model.viewer, 0);
    assert.deepEqual(model.seats[0].don, { deck: 5, active: 2, rested: 1, given: 2 });
    assert.equal(model.seats[0].leader.don, 2, 'the DON!! given under the Leader');
    assert.equal(model.seats[0].leader.power, null, 'no power is served, none is computed');
});

test('a hidden card has no number, and a zone served by its count alone keeps the count', () => {
    const masked = { ...MIDGAME, seats: [MIDGAME.seats[0], seat(1, 'OP16-022', { hand: 5, deck: { count: 33 } })] };
    masked.seats[1].zones.life = [{ id: 'x1' }, { id: 'x2' }];
    const model = readBoard(served(masked));

    assert.equal(model.seats[1].hand.count, 5);
    assert.equal(model.seats[1].deck.count, 33);
    assert.equal(model.seats[1].life.cards[0].number, null);
    assert.match(cardHtml(model.seats[1].life.cards[0], CATALOGUE, EN), /op-card is-facedown/);
});

test('the projection of a seat (E5/4.5): forSeat, hidden cards renamed by place, values read in derived', () => {
    const hidden = (seatIndex, zone, count) => Array.from({ length: count },
        (_, i) => ({ id: `s${seatIndex}-${zone}-${String(i).padStart(2, '0')}`, hidden: true }));
    const state = {
        ...MIDGAME,
        seats: [MIDGAME.seats[0], seat(1, 'OP16-022', { hand: hidden(1, 'hand', 3), deck: hidden(1, 'deck', 38) })],
    };
    const model = readBoard(served(state, {
        masked: true,
        forSeat: 1,
        derived: { 's0-c00': { power: 7000, keywords: [], don: 2 }, 's0-c11': { cost: 2 } },
    }));

    assert.equal(model.viewer, 1, 'the seat the projection says it serves');
    assert.equal(model.seats[1].hand.count, 3);
    assert.deepEqual(model.seats[1].hand.cards.map((one) => one.number), [null, null, null]);
    assert.equal(model.seats[1].deck.count, 38);
    assert.equal(model.seats[0].leader.power, 7000, 'read in derived, never computed');
    assert.equal(model.seats[0].leader.don, 2);
    assert.equal(model.seats[0].hand.cards[0].cost, 2);
    assert.equal(model.seats[0].hand.cards[0].power, null, 'a value derived does not serve stays null');
});

test('the Leader zone: its card, its name and number on the fallback face, the DON!! tab without a bonus', () => {
    const html = leaderZoneHtml(readBoard(served(MIDGAME)).seats[0], CATALOGUE, EN);

    assert.match(html, /^<div class="op-zone op-zone--lead" data-zone="lead">/);
    assert.match(html, /<div class="op-slot"><div class="op-card" data-card="OP16-001" data-id="s0-c00">/);
    assert.match(html, /op-card__face-name">Portgas D\. Ace<small>OP16-001<\/small>/);
    assert.match(html, /<span class="op-card__don">DON!! <b>×2<\/b><\/span>/);
    assert.doesNotMatch(html, /op-card__pow|\+2000|is-live/, 'no derived value invented');
});

test('the Character area: five slots, a rested card lying with its caption, the empty ones dashed', () => {
    const html = charactersZoneHtml(readBoard(served(MIDGAME)).seats[0], CATALOGUE, EN);

    assert.equal((html.match(/class="op-slot[ "]/g) ?? []).length, 5);
    assert.equal((html.match(/op-slot is-empty/g) ?? []).length, 4);
    assert.match(html, /<div class="op-card is-rested" data-card="OP16-002"/);
    assert.match(html, /<span class="op-slot__cap">Izo<\/span>/);
    assert.match(html, /<img class="op-card__art" src="\/images\/x\.webp" alt="Izo">/);
});

test('the Stage, the deck, the trash and the DON!! deck: a slot, piles and their counts', () => {
    const model = readBoard(served(MIDGAME));

    assert.match(stageZoneHtml(model.seats[0], CATALOGUE, EN), /data-card="OP16-050"/);
    assert.match(stageZoneHtml(model.seats[1], CATALOGUE, EN), /op-slot is-empty/);
    assert.match(deckZoneHtml(model.seats[0], EN), /<div class="op-pile"><\/div><span class="op-zone__n"[^>]*>40</);
    assert.match(trashZoneHtml(model.seats[0], EN), /op-pile op-pile--open"><\/div><span[^>]*>1</);
    assert.match(trashZoneHtml(model.seats[1], EN), /op-pile--open is-empty/);
    assert.match(donDeckZoneHtml(model.seats[0], EN), /op-pile op-pile--don"><\/div><span[^>]*>5</);
});

test('the Cost area: active then rested DON!!, and the four counts on the title line', () => {
    const html = costZoneHtml(readBoard(served(MIDGAME)).seats[0], EN);

    assert.match(html, /<div class="op-don" style="--a:2;--r:1">/);
    assert.equal((html.match(/class="op-don__card"/g) ?? []).length, 2);
    assert.equal((html.match(/op-don__card is-rested/g) ?? []).length, 1);
    assert.match(html, /<b>2<\/b> active · <b>1<\/b> rested.*<b>2<\/b> given · <b>5<\/b> in deck/);
});

test('the Life: cards face down unless served face up, the places gone dashed up to the Leader\'s Life', () => {
    const model = readBoard(served(MIDGAME));
    const mine = lifeZoneHtml(model.seats[0], CATALOGUE, true, EN);
    const theirs = lifeZoneHtml(model.seats[1], CATALOGUE, false, EN);

    assert.match(mine, /op-life__n">2<small> \/ 5<\/small>/);
    assert.match(mine, /<ul class="op-life" style="--n:5"/);
    assert.match(mine, /<li><div class="op-card is-facedown"[^>]*><\/div><\/li><li><div class="op-card" data-card/);
    assert.match(mine, /(<li class="is-gone"><\/li>){3}<\/ul><\/div>$/, 'yours: the gone places last');
    assert.match(theirs, /op-zone--life is-last/, 'the last Life card');
    assert.match(theirs, /<ul[^>]*>(<li class="is-gone"><\/li>){3}<li>/, 'theirs bottom to top: the gone first');
});

test('the hands: faces for the player, backs for the opponent, no chip while no value is served', () => {
    const model = readBoard(served(MIDGAME));
    const mine = handHtml(model.seats[0], CATALOGUE, true, EN);
    const theirs = handHtml(model.seats[1], CATALOGUE, false, EN);

    assert.equal(mine.n, 2);
    assert.match(mine.html, /data-card="OP16-002" data-id="s0-c11" style="--i:0"/);
    assert.doesNotMatch(mine.html, /op-card__chips/);
    assert.equal(theirs.html,
        '<div class="op-card is-facedown" role="img" aria-label="Face-down card" style="--i:0"></div>');
});

test('a half page writes its eight zones, the opponent\'s in the turned order of the proof', () => {
    const model = readBoard(served(MIDGAME));
    const zones = (html) => [...html.matchAll(/data-zone="(\w+)"/g)].map((m) => m[1]);

    assert.deepEqual(zones(halfHtml(model.seats[0], CATALOGUE, true, EN)),
        ['life', 'lead', 'chars', 'trash', 'dond', 'cost', 'stage', 'deck']);
    assert.deepEqual(zones(halfHtml(model.seats[1], CATALOGUE, false, EN)),
        ['deck', 'stage', 'cost', 'dond', 'life', 'trash', 'chars', 'lead']);
});

test('the gutter: setup before turn 1, then the turn, its owner, the phases and the battle step', () => {
    const origin = readBoard(served({ ...MIDGAME, turn: 0, phase: null, activeSeat: null, firstPlayer: null }));
    assert.match(turnHtml(origin, EN), /Setup/);
    assert.doesNotMatch(phasesHtml(origin, EN), /is-current|is-done/);

    const fight = { step: 'counter', attacker: 's0-c00', target: 's1-c00' };
    const battle = readBoard(served({ ...MIDGAME, battle: fight }));
    assert.match(turnHtml(battle, EN), /Turn 3<small>you<\/small>/);
    assert.match(phasesHtml(battle, EN), /<li class="is-done">Refresh<\/li><li class="is-done">Draw<\/li>/);
    assert.match(phasesHtml(battle, EN), /"step">Main <span class="op-phase__step">› Battle › <b>Counter<\/b>/);
    assert.match(clashHtml(battle, CATALOGUE, EN), /Portgas D\. Ace.*Monkey D\. Luffy/);
    assert.doesNotMatch(clashHtml(battle, CATALOGUE, EN), /op-clash__total/, 'no total: the power is not served');
    assert.match(scoreHtml(battle, CATALOGUE, EN), /data-side="opp">.*1<small>\/4<\/small>.*data-side="me">.*2<small>\/5/);
});

test('the ask: awaiting.kind printed as served, no answer offered', () => {
    const asked = readBoard(served(MIDGAME, { awaiting: { kind: 'main', seat: 0, about: [], amount: null } }));
    const theirs = readBoard(served(MIDGAME, { awaiting: { kind: 'mulligan', seat: 1, about: [], amount: null } }));

    assert.match(askHtml(asked, EN), /Your decision: <span class="op-num">main<\/span>/);
    assert.doesNotMatch(askHtml(asked, EN), /<button/);
    assert.match(askHtml(theirs, EN), /The opponent decides: <span class="op-num">mulligan<\/span>.*op-wait/);
});

test('the texts: a missing key is a loud error, a hole is filled, the text escaped before its holes', () => {
    const t = boardText({ 'x.hole': "It's {n} <b>", plain: 'A' });

    assert.throws(() => t.text('x.none'), /x\.none/);
    assert.equal(t.text('x.hole', { n: 3 }), "It's 3 <b>");
    assert.equal(t.html('x.hole', { n: '<i>3</i>' }), 'It&#39;s <i>3</i> &lt;b&gt;');
    assert.equal(t.text('x.hole'), "It's {n} <b>", 'an unfilled hole stays named');
});

test('the two languages hold the same keys, and every text the board draws is in both', () => {
    assert.deepEqual(Object.keys(messages('fr')).sort(), Object.keys(messages('en')).sort());
    const model = readBoard(served({ ...MIDGAME, battle: { step: 'counter', attacker: 's0-c00', target: 's1-c00' } },
        { awaiting: { kind: 'main', seat: 1, about: [], amount: null } }));
    for (const t of [EN, FR]) {
        const drawn = [halfHtml(model.seats[0], CATALOGUE, true, t), halfHtml(model.seats[1], CATALOGUE, false, t),
            handHtml(model.seats[0], CATALOGUE, true, t).html, midHtml(model, CATALOGUE, t),
            inPlayHtml(model, CATALOGUE, t), askHtml(model, t), stateSentence(model, t)].join('');
        assert.doesNotMatch(drawn, /\{\w+\}/, 'no hole left unfilled');
    }
});

test('the board in French: the words of the proof, the same markup', () => {
    const model = readBoard(served({ ...MIDGAME, battle: { step: 'counter', attacker: 's0-c00', target: 's1-c00' } },
        { awaiting: { kind: 'mulligan', seat: 1, about: [], amount: null } }));
    const setup = readBoard(served({ ...MIDGAME, turn: 0, phase: null, activeSeat: null, firstPlayer: null }));

    assert.match(turnHtml(setup, FR), /Mise en place<small>avant le tour 1<\/small>/);
    assert.match(turnHtml(model, FR), /Tour 3<small>vous<\/small>/);
    assert.match(phasesHtml(model, FR), /<li class="is-done">Recharge<\/li><li class="is-done">Pioche<\/li>/);
    assert.match(phasesHtml(model, FR), /"step">Principale <span class="op-phase__step">› Combat › <b>Contre<\/b>/);
    assert.match(costZoneHtml(model.seats[0], FR),
        /<b>2<\/b> redressées · <b>1<\/b> épuisées.*<b>2<\/b> données · <b>5<\/b> au deck/);
    assert.match(charactersZoneHtml(model.seats[0], CATALOGUE, FR), /op-zone__tag">Zone de Personnage · 5 max</);
    assert.match(trashZoneHtml(model.seats[0], FR), /op-zone__tag">Défausse</);
    assert.match(lifeZoneHtml(model.seats[0], CATALOGUE, true, FR), /op-zone__tag">Vie<.*aria-label="Vie : 2 cartes"/);
    assert.match(scoreHtml(model, CATALOGUE, FR), /aria-label="Vie".*"op-score__who">Adv\.<.*"op-score__who">Vous</);
    assert.match(clashHtml(model, CATALOGUE, FR), /"op-clash__role">Attaquant<.*"op-clash__role">Attaqué</);
    assert.match(cardHtml(model.seats[0].characters[0], CATALOGUE, FR), /op-card__face-cat">Personnage</);
    assert.equal(handHtml(model.seats[1], CATALOGUE, false, FR).html,
        '<div class="op-card is-facedown" role="img" aria-label="Carte face cachée" style="--i:0"></div>');
    assert.match(askHtml(model, FR), /L&#39;adversaire décide : <span class="op-num">mulligan<\/span>/);
    assert.match(askHtml(model, FR), /Plateau en lecture seule : aucun coup ne part encore de cet écran\./);
    assert.equal(stateSentence(model, FR),
        'État 12. Tour 3, phase Principale. Votre Vie : 2 cartes. Vie adverse : 1 cartes.');
    assert.equal(stateSentence(model, EN),
        "State 12. Turn 3, phase Main. Your Life: 2 cards. Opponent's Life: 1 cards.");
});

test('the outcome (E6/4.22): the end said for the seat at the bottom, its cause in a whole sentence', () => {
    const over = (winner, causes, result = 'victory') => readBoard(served(MIDGAME,
        { outcome: { result, winner, causes } }));

    assert.match(askHtml(over(0, [null, 'no_life']), EN), /Game over\.<\/p><p class="op-side__why">Victory: The opposing Leader took damage with no Life card\./);
    assert.match(askHtml(over(1, ['concession', null]), EN), /Defeat: You conceded\./);
    assert.match(askHtml(over(null, ['loop', 'loop'], 'draw'), EN), /Draw: A loop no player can stop\./);
    assert.match(askHtml(over(0, [null, null]), EN), /<p class="op-side__why">Victory\.<\/p>/, 'no cause served: the title alone');
    assert.match(askHtml(over(1, ['deck_out', null]), FR), /Partie terminée\.<\/p><p class="op-side__why">Défaite : Deck vide : vous ne pouviez pas piocher\./);
    assert.match(askHtml(over(0, [null, 'concession']), FR), /Victoire : L&#39;adversaire a concédé\./);
});
