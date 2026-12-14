/*
 * Le menu d'actions (cyberpunk E9/5.4) : `board-menu.js` et `board-detail.js`, éprouvés sans navigateur sur la projection
 * que `/state` sert au point `main-phase` de `cyberpunk-turn` (`fixtures/cyberpunk-projections.json`).
 *
 * On éprouve que le menu d'une cible liste les offres servies qui la désignent, dans l'ordre et sous le libellé servis,
 * puis « Info » pour une carte face visible ; qu'une carte sans offre n'offre que « Info » ; qu'une offre à deux
 * désignations est dans le menu de chacune, nommant l'autre ; que les offres qui ne désignent rien sont celles du tour ;
 * qu'une demande posée à l'autre siège, une partie finie ou une page qui ne joue pas n'offrent rien ; que la fenêtre du
 * détail ne peint que ce que le catalogue et `board` servent.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { BARRED_ATTACK, INFO, TURN, gigPlace, menuOf, nameOf, offersOf }
    from '../../../public/js/session-cyberpunk/board-menu.js';
import { detailHtml } from '../../../public/js/session-cyberpunk/board-detail.js';
import { gigAreaHtml } from '../../../public/js/session-cyberpunk/board-gigs.js';
import { cardHtml } from '../../../public/js/session-cyberpunk/board-card.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const MAIN = (() => {
    const entry = FIXTURE.points['cyberpunk-turn/main-phase'];

    return readBoard({ sequence: entry.sequence, projection: entry.projection });
})();
const T = { 'menu.info': 'Info', 'gigs.p1': 'Friendly Gigs', 'gigs.p2': 'Rival Gigs', 'card.facedown': 'Carte cachée',
    'detail.cost': 'Coût', 'detail.power': 'Power', 'detail.sell': 'Sell Tag', 'detail.sell_yes': '€$',
    'detail.sell_no': 'non', 'detail.null': 'Null', 'detail.printed': 'imprimé {n}', 'detail.close': 'Fermer',
    'detail.ram': 'RAM', 'detail.text_none': 'Pas de texte.', 'menu.attack': 'Attaquer',
    'menu.cannot_attack': 'ne peut pas attaquer · {rule}' };
const CARDS = {
    'take-control': { name: 'Take Control', type: 'Program', color: 'blue', cost: 2, power: null, sell: true },
    'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit', color: 'blue', cost: 2, power: 3,
        sell: false },
};
const CTX = { cards: CARDS, t: T };
const card = (key) => ({ kind: 'card', key });
const keys = (menu) => menu.actions.map((entry) => entry.key);

test('une carte de la main : ses offres servies, dans l’ordre servi, puis « Info »', () => {
    const menu = menuOf(MAIN, card('s0-m38'), CTX);
    const served = MAIN.legalActions.filter((offer) => offer.designates.includes('s0-m38'));
    assert.deepEqual(keys(menu), [...served.map((offer) => offer.id), INFO]);
    assert.deepEqual(keys(menu), ['play_program:s0-m38', 'sell_for_turn:s0-m38', INFO]);
    assert.deepEqual(menu.actions.map((entry) => entry.label), ['Jouer', 'Sell for Turn', 'Info']);
    assert.ok(menu.actions.every((entry) => entry.ok === true));
    // E9/5.19 : le prix servi de chaque offre (`legalActions[].cost`) ; la vente et « Info » n'en ont pas.
    assert.deepEqual(menu.actions.map((entry) => entry.cost), [2, null, null]);
    assert.deepEqual(menu.dests, []);
});

test('une Unit du field qui attaque : l’offre servie, nommant sa cible, puis « Info »', () => {
    const menu = menuOf(MAIN, card('s0-m04'), CTX);
    assert.deepEqual(keys(menu), ['attack:s0-m04,s1-gig', INFO]);
    assert.equal(menu.actions[0].label, 'Attaquer · Rival Gigs');
    assert.equal(menu.actions[0].rule, '9.3');
});

test('une carte sans action n’offre que « Info » ; une Unit qui ne peut pas attaquer, l’attaque éteinte et sa règle', () => {
    assert.deepEqual(keys(menuOf(MAIN, card('s1-m01'), CTX)), [INFO]);
    // E9/5.19 : s0-m01 (Corpo Security, « This Unit can't attack ») est servie `cannotAttack: 2.6` ; son menu n'a
    // aucune offre servie, et porte l'attaque éteinte que l'épreuve garde visible, sa règle dite.
    assert.equal(MAIN.seats.find((seat) => seat.seat === 0).bodies['s0-m01'].cannotAttack, '2.6');
    const barred = menuOf(MAIN, card('s0-m01'), CTX);
    assert.deepEqual(keys(barred), [BARRED_ATTACK, INFO]);
    assert.deepEqual(barred.actions[0], { key: BARRED_ATTACK, label: 'Attaquer', cost: null,
        ok: 'ne peut pas attaquer · 2.6', rule: '2.6', gesture: 'attack' });
    assert.deepEqual(keys(menuOf(MAIN, card('s0-m04'), CTX)).includes(BARRED_ATTACK), false,
        'une Unit servie `cannotAttack: null` n’a pas d’attaque éteinte');
    const theirs = { ...MAIN, awaiting: { ...MAIN.awaiting, seat: 1 } };
    assert.deepEqual(keys(menuOf(theirs, card('s0-m01'), CTX)), [INFO], 'hors de sa demande, rien d’éteint');
    assert.deepEqual(keys(menuOf(MAIN, card('s0-m01'), CTX, false)), [INFO], 'une page qui ne joue pas : « Info »');
});

test('le Gig area rival, cible de l’attaque : l’offre, nommant l’attaquant, sans « Info »', () => {
    const menu = menuOf(MAIN, { kind: 'zone', key: gigPlace(1) }, CTX);
    assert.deepEqual(keys(menu), ['attack:s0-m04,s1-gig']);
    assert.equal(menu.actions[0].label, 'Attaquer · Augmented Negotiators');
    assert.deepEqual(keys(menuOf(MAIN, { kind: 'zone', key: gigPlace(0) }, CTX)), []);
});

test('une Legend face cachée désignée par sa place : ses offres, sans « Info »', () => {
    assert.deepEqual(keys(menuOf(MAIN, card('s0-legends-01'), CTX)), ['call_legend:s0-legends-01']);
    assert.equal(nameOf(MAIN, 's0-legends-01', CTX), 'Carte cachée');
});

test('le tour : les offres qui ne désignent rien', () => {
    assert.deepEqual(offersOf(MAIN, TURN).map((offer) => offer.id), ['pass_turn']);
    assert.deepEqual(menuOf(MAIN, TURN, CTX).actions.map((entry) => entry.label), ['Passer le tour']);
});

test('chaque offre servie est dans au moins un menu, et aucune entrée n’est inventée', () => {
    const targets = [TURN, { kind: 'zone', key: 's1-gig' },
        ...MAIN.seats.flatMap((seat) => Object.values(seat.zones).flat().map((one) => card(one.id)))];
    const listed = new Set(targets.flatMap((target) => keys(menuOf(MAIN, target, CTX))));
    listed.delete(INFO);
    listed.delete(BARRED_ATTACK);
    assert.deepEqual([...listed].sort(), MAIN.legalActions.map((offer) => offer.id).sort());
});

test('une demande à l’autre siège, une partie finie, une page qui ne joue pas : « Info » seul', () => {
    const theirs = { ...MAIN, awaiting: { ...MAIN.awaiting, seat: 1 } };
    const over = { ...MAIN, result: { winner: 0 } };
    for (const model of [theirs, over]) {
        assert.deepEqual(keys(menuOf(model, card('s0-m38'), CTX)), [INFO]);
        assert.deepEqual(keys(menuOf(model, TURN, CTX)), []);
    }
    assert.deepEqual(keys(menuOf(MAIN, card('s0-m38'), CTX, false)), [INFO]);
});

test('le Gig area porte sa place servie, une carte du plateau prend le focus, une carte d’une fenêtre non', () => {
    const seat = MAIN.seats.find((one) => one.seat === 1);
    assert.match(gigAreaHtml(seat, 'p2', MAIN, T), /data-place="s1-gig" tabindex="0"/);
    assert.match(cardHtml({ id: 's0-m01', card: 'augmented-negotiators' }, CTX), /tabindex="0"/);
    assert.doesNotMatch(cardHtml({ id: 's0-m01', card: 'augmented-negotiators' }, CTX, { large: true }), /tabindex/);
});

test('« Info » : la carte en très grand, son nom, son type, ses cases servies ; une Power courante marquée', () => {
    const html = detailHtml({ id: 's0-m04', card: 'augmented-negotiators' }, CTX, 2);
    assert.match(html, /cp-card--xl/);
    assert.match(html, /data-k="det-name">Augmented Negotiators</);
    assert.match(html, /data-k="det-type">Unit · blue</);
    assert.match(html, /cp-stat is-changed"><small>Power<\/small><b>2<\/b><span>imprimé 3</);
    assert.match(html, /<small>Sell Tag<\/small><b>non</);
    assert.match(html, /data-detail-close/);
    const program = detailHtml({ id: 's0-m38', card: 'take-control' }, CTX);
    assert.match(program, /<small>Power<\/small><b>—</);
    assert.match(program, /<small>Coût<\/small><b>2 €\$</);
    assert.equal(detailHtml({ id: 's0-legends-00', hidden: true }, CTX), '');
    assert.doesNotMatch(html, /det-text|det-kws|<small>RAM/, 'sans `cards` servi, ni texte, ni mots-clefs, ni RAM');
});

test('« Info » lit `cards` : le texte servi ligne à ligne, les mots-clefs servis, la RAM servie', () => {
    const served = MAIN.cards['augmented-negotiators'];
    assert.deepEqual(served.keywords, ['blocker']);
    const html = detailHtml({ id: 's1-m01', card: 'augmented-negotiators' }, CTX, null, served);
    assert.match(html, /<small>RAM<\/small><b>1<\/b><span>Yellow<\/span>/);
    assert.match(html, /data-k="det-text">\{Blocker\} \(You may spend this Unit to redirect a rival Unit&#39;s attack/);
    assert.match(html, /attack to it instead\.\)<br>When this Unit uses \{Blocker\}, a Rival discards 1\.<\/p>/);
    assert.match(html, /<ul class="cp-kws" data-k="det-kws"><li><span class="cp-kw">blocker<\/span><\/li><\/ul>/);
    const plain = detailHtml({ id: 's0-m38', card: 'take-control' }, CTX, null, { text: [], keywords: [], ram: null });
    assert.match(plain, /data-k="det-text">Pas de texte\.<\/p>/);
    assert.doesNotMatch(plain, /det-kws|<small>RAM/);
});
