/*
 * Les lectures ajoutées au plateau (cyberpunk E9/5.23) : éprouvées sans navigateur sur les projections que `/state`
 * sert aux points des parties de fixture (`fixtures/cyberpunk-projections.json`, relevées avant la 4.4), complétées à
 * la main des seules clefs que la 4.4 sert depuis (`legalActions[].gain`, `cards[slug].keywordDefinitions`,
 * `step.label`) et des valeurs qu'aucun point ne sert (une égalité des d20, une Unit sous une interdiction).
 *
 * On éprouve que chaque texte peint est la valeur servie recopiée : le gain d'une vente au menu et au glisser, la
 * définition et la règle d'un mot-clef, le compte des Gigs d'EN JEU, la raison servie pour laquelle une Unit ne peut pas
 * attaquer, le libellé d'une égalité ; et qu'une lecture absente ne peint rien.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, seatAt } from '../../../public/js/session-cyberpunk/board-read.js';
import { menuOf } from '../../../public/js/session-cyberpunk/board-menu.js';
import { dropsOf } from '../../../public/js/session-cyberpunk/board-drop.js';
import { offerText } from '../../../public/js/session-cyberpunk/board-html.js';
import { detailHtml } from '../../../public/js/session-cyberpunk/board-detail.js';
import { inplayHtml, inplayOf } from '../../../public/js/session-cyberpunk/board-inplay.js';
import { fieldZoneHtml } from '../../../public/js/session-cyberpunk/board-field.js';
import { askHtml, stepLabelHtml } from '../../../public/js/session-cyberpunk/board-ask.js';

const POINTS = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8')).points;
const projection = (point) => structuredClone(POINTS[point].projection);
const read = (point, change = (p) => p) => readBoard({ sequence: POINTS[point].sequence,
    projection: change(projection(point)) });
const T = { 'offer.priced': '{label} · {cost} €$', 'offer.gain': '{label} · +{gain} €$', 'menu.info': 'Info',
    'menu.attack': 'Attaquer', 'menu.cannot_attack': 'ne peut pas attaquer · {rule}', 'detail.rule': '§ {rule}',
    'inplay.title': 'EN JEU', 'inplay.hint': 'contrôle de victoire', 'inplay.count': '{n} / 7',
    'inplay.continues': ': la partie continue.', 'card.facedown': 'Carte face cachée' };
const CARDS = { 'take-control': { name: 'Take Control', type: 'Program', cost: 2, power: null, sell: true },
    'corpo-security': { name: 'Corpo Security', type: 'Unit', cost: 2, power: 2 },
    'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit', cost: 3, power: 2 } };
const CTX = { cards: CARDS, t: T };

/** La projection du point `main-phase` avec le gain que la 4.4 sert sur chaque offre (`1` la vente, `null` le reste). */
function withGain(p) {
    p.legalActions = p.legalActions.map((offer) => ({ ...offer, gain: offer.kind === 'sell_for_turn' ? 1 : null }));

    return p;
}

test('le gain servi d\'une vente : recopié par readBoard, « +1 €$ » au menu et au glisser (ADR 0743)', () => {
    const m = read('cyberpunk-turn/main-phase', withGain);
    const sell = m.legalActions.find((offer) => offer.kind === 'sell_for_turn');
    assert.equal(sell.gain, 1);
    assert.equal(sell.cost, null);
    assert.ok(m.legalActions.filter((offer) => offer !== sell).every((offer) => offer.gain === null));
    const sold = sell.designates[0];
    const entry = menuOf(m, { kind: 'card', key: sold }, CTX).actions.find((one) => one.key === sell.id);
    assert.equal(entry.cost, -1, 'un montant négatif, que `cp-play.js` écrit « +1 €$ » (`is-gain`), comme le kit');
    const drop = dropsOf(m, sold, CTX).find((one) => one.key === sell.id);
    assert.equal(drop.label, `${sell.label} · +1 €$`);
    assert.equal(offerText(T, { id: 'x', label: 'Sell for Turn', cost: null, gain: 1 }), 'Sell for Turn · +1 €$');
    assert.equal(offerText(T, { id: 'x', label: 'Sell for Turn', cost: null, gain: null }), 'Sell for Turn',
        'sans gain servi, le libellé seul');
    const before = read('cyberpunk-turn/main-phase');
    const plain = menuOf(before, { kind: 'card', key: sold }, CTX).actions.find((one) => one.key === sell.id);
    assert.equal(plain.cost, null, 'une projection sans `gain` : rien n\'est écrit');
});

test('la définition et la règle servies d\'un mot-clef, dans « Info » (ADR 0788)', () => {
    const served = { name: 'Corpo Security', text: ['This Unit can\'t attack.'], keywords: ['blocker'],
        keywordDefinitions: [{ id: 'blocker', name: 'Blocker', definition: 'The {BLOCKER} keyword is shorthand for “…“',
            rule: '11.28' }] };
    const html = detailHtml({ id: 's0-m01', card: 'corpo-security' }, CTX, null, served);
    assert.match(html, /<ul class="cp-kws" data-k="det-kws"><li><span class="cp-kw">Blocker<\/span>/);
    assert.match(html, /<span data-kw-definition>The \{BLOCKER\} keyword is shorthand for “…“ /);
    assert.match(html, /<span class="cp-modal__rule" data-kw-rule>§ 11\.28<\/span><\/span><\/li><\/ul>/);
    const bare = detailHtml({ id: 's0-m01', card: 'corpo-security' }, CTX, null,
        { ...served, keywordDefinitions: [{ id: 'x', name: 'X', definition: null, rule: null }] });
    assert.match(bare, /<li><span class="cp-kw">X<\/span><\/li>/, 'définition et règle `null` : rien d\'écrit');
    const old = detailHtml({ id: 's0-m01', card: 'corpo-security' }, CTX, null,
        { ...served, keywordDefinitions: undefined });
    assert.match(old, /<li><span class="cp-kw">blocker<\/span><\/li>/, 'sans `keywordDefinitions`, la liste servie');
});

test('EN JEU : le compte servi des Gigs du siège du tour sur 7, celui du gagnant à la fin (ADR 0784)', () => {
    const m = read('cyberpunk-turn/main-phase');
    const active = m.seats.find((one) => one.seat === m.activeSeat);
    assert.ok(Number.isInteger(active.gigs));
    assert.deepEqual(inplayOf(m), { seat: m.activeSeat, side: 'p1', gigs: active.gigs, over: false });
    const html = inplayHtml(m, T);
    assert.match(html, /<div class="cp-side__head"><b>EN JEU<\/b><span>contrôle de victoire<\/span><\/div>/);
    assert.match(html, new RegExp(`<b data-seat="p1" data-inplay-count>${active.gigs} / 7</b> : la partie continue\\.`));
    const over = read('cyberpunk-turn/game-over');
    const winner = over.seats.find((one) => one.seat === over.result.winner);
    assert.match(inplayHtml(over, T), new RegExp(`data-inplay-count>${winner.gigs} / 7</b></p>$`),
        'la partie finie : le gagnant servi, sans « la partie continue »');
    assert.equal(inplayHtml(read('cyberpunk-setup/first-or-second'), T), '', 'sans tour servi : rien');
});

test('une Unit que le plateau sert incapable d\'attaquer dit sa raison servie au survol (ADR 0736)', () => {
    const m = read('cyberpunk-turn/main-phase', (p) => {
        const seat = p.board.seats.find((one) => one.seat === 0);
        seat.bodies = seat.bodies.map((body, i) => ({ ...body, cannotAttack: i === 0 ? '2.6' : null }));

        return p;
    });
    const seat = seatAt(m, 'p1');
    const barred = Object.values(seat.bodies).find((body) => body.cannotAttack === '2.6');
    const html = fieldZoneHtml(seat, 'p1', { ...CTX, attack: null });
    assert.match(html, /<div class="cp-spot[^"]*" title="ne peut pas attaquer · 2\.6" data-cannot-attack="2\.6">/);
    assert.equal(html.split('data-cannot-attack=').length - 1, 1, 'une seule Unit servie interdite');
    assert.ok(html.indexOf(`data-id="${barred.id}"`) > html.indexOf('data-cannot-attack'));
});

test('« Égalité · on relance » : le libellé servi du lancer des d20, dans la Demande (ADR 0790)', () => {
    const tie = { kind: 'imposed', step: 'roll_for_chooser', seat: null,
        revealed: { rolls: [12, 12], chooser: null }, label: 'Égalité · on relance' };
    const m = read('cyberpunk-setup/first-or-second', (p) => ({ ...p, step: tie }));
    assert.equal(stepLabelHtml(m), '<p class="cp-side__mono is-answer" data-step-label>Égalité · on relance</p>');
    assert.ok(askHtml(m, T).startsWith(stepLabelHtml(m)), 'en tête de la Demande');
    const won = read('cyberpunk-setup/first-or-second', (p) => ({ ...p,
        step: { ...tie, revealed: { rolls: [14, 9], chooser: 0 }, label: null } }));
    assert.equal(stepLabelHtml(won), '', 'un d20 l\'emporte : `label: null`, rien');
    assert.equal(stepLabelHtml(read('cyberpunk-turn/main-phase')), '', 'un autre pas : rien');
});
