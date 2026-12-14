/*
 * Les lectures que la projection sert, lues par l'écran (cyberpunk E9/5.19) : éprouvées sans navigateur sur les
 * projections que `/state` sert aux points des parties de fixture (`fixtures/cyberpunk-projections.json`), et sur des
 * valeurs posées à la main quand aucun point ne les sert (un coût modifié, une offre à prix dans une question).
 *
 * On éprouve que chaque nombre et chaque texte peints sont ceux que la projection sert, recopiés et jamais calculés ;
 * qu'une lecture absente ne peint rien ; que la vente, servie `cost: null`, n'écrit aucun prix. Les lectures 2, 6, 8 (au
 * menu et au glisser), 9, 10, 11, 13 et 16 ont leur test dans le fichier de leur action (`sell`, `board`, `menu`,
 * `drop`, `gear`, `attack`, `react`, `end`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, seatAt } from '../../../public/js/session-cyberpunk/board-read.js';
import { extOf, gigAreaHtml } from '../../../public/js/session-cyberpunk/board-gigs.js';
import { bottomHandHtml } from '../../../public/js/session-cyberpunk/board-hand.js';
import { fieldZoneHtml } from '../../../public/js/session-cyberpunk/board-field.js';
import { actionButtonsHtml, askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { turnbarHtml } from '../../../public/js/session-cyberpunk/board-turn.js';
import { offerText } from '../../../public/js/session-cyberpunk/board-html.js';

const POINTS = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8')).points;
const model = (point) => readBoard({ sequence: POINTS[point].sequence, projection: POINTS[point].projection });
const T = { 'die.gig': '{d}, valeur {v}', 'die.max': 'MAX', 'die.min': 'MIN', 'offer.priced': '{label} · {cost} €$',
    'mark.attack': 'ATTAQUE', 'mark.attack_steals': 'ATTAQUE · VOL {n}', 'mark.target': 'CIBLE' };
const CARDS = { 'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit', cost: 3, power: 2 },
    'take-control': { name: 'Take Control', type: 'Program', cost: 2, power: null } };

test('3 — MIN / MAX d\'un Gig : la marque servie, en `data-ext` et dans la légende du dé, rien sans elle', () => {
    const m = model('cyberpunk-turn/game-over');
    const die = seatAt(m, 'p1').zones.gig.find((one) => one.id === 's0-d20');
    assert.equal(die.max, true, 'le d20 à 20 est servi `max`');
    const html = gigAreaHtml(seatAt(m, 'p1'), 'p1', m, T);
    assert.match(html, /<div class="cp-gig" data-ext="max" data-owner="p1">/);
    assert.match(html, /<span class="cp-gig__cap">d20<b>MAX<\/b><\/span>/);
    assert.equal(html.split('data-ext=').length - 1, 1, 'un seul Gig servi à une face extrême');
    const low = { ...die, value: 1, max: false, min: true };
    assert.equal(extOf(low), 'min');
    // La valeur ne se compare jamais à la face : un d20 à 20 servi sans marque n'en porte aucune.
    assert.equal(extOf({ ...die, max: false }), null);
    assert.equal(extOf({ shape: 'd4', value: 1 }), null, 'sans `min` servi, rien');
});

test('5 — le coût servi d\'une carte de la main n\'a de pastille que s\'il diffère de l\'imprimé (E9/5.23, ADR 0745)', () => {
    const m = model('cyberpunk-turn/main-phase');
    assert.equal(m.costs['s0-m38'], 2);
    const cards = { ...CARDS, 'take-control': { ...CARDS['take-control'], cost: 4 } };
    const seat = { ...seatAt(m, 'p1'), zones: { ...seatAt(m, 'p1').zones,
        hand: [{ id: 's0-m38', card: 'take-control' }, { id: 's0-m99', card: 'take-control' }] } };
    const html = bottomHandHtml(m, seat, { cards, t: T }).list;
    assert.match(html, /<span class="cp-card__cost" data-cost-served>2<\/span>/, 'le coût servi qui diffère l\'emporte');
    assert.match(html, /<span class="cp-card__cost">4<\/span>/, 'une carte que `costs` ne nomme pas : l\'imprimé');
    const image = { ...cards, 'take-control': { ...cards['take-control'], image: '/x.webp' } };
    const painted = bottomHandHtml(m, seat, { cards: image, t: T }).list;
    assert.match(painted, /alt=""><span class="cp-card__cost" data-cost-served>2<\/span><\/div>/,
        'sur l\'image, la pastille du coût servi qui diffère');
    assert.equal(painted.split('cp-card__cost').length - 1, 1, 'la carte que `costs` ne nomme pas : aucune pastille');
    const same = bottomHandHtml(m, seat, { cards: { ...CARDS }, t: T }).list;
    assert.doesNotMatch(same, /data-cost-served/, 'servi égal à l\'imprimé (2) : la fiche de repli l\'écrit sans marque');
    assert.match(same, /<span class="cp-card__cost">2<\/span>/);
    const sameImage = { 'take-control': { ...CARDS['take-control'], image: '/x.webp' } };
    assert.doesNotMatch(bottomHandHtml(m, seat, { cards: sameImage, t: T }).list, /cp-card__cost/,
        'servi égal à l\'imprimé : l\'image garde son coût imprimé, sans pastille');
});

test('12 — « ATTAQUE · VOL n » sur l\'attaquant, le nombre servi par le plateau ; « ATTAQUE » sans lui', () => {
    const m = model('cyberpunk-turn/steal');
    assert.equal(m.attack.toSteal, 1);
    const seat = seatAt(m, 'p1');
    const html = fieldZoneHtml(seat, 'p1', { cards: CARDS, t: T, attack: m.attack });
    assert.match(html, /<span class="cp-mark cp-mark--atk" data-attack-mark="attacker" data-steal-mark>ATTAQUE · VOL 1</);
    const unit = fieldZoneHtml(seat, 'p1', { cards: CARDS, t: T, attack: { ...m.attack, toSteal: null } });
    assert.match(unit, /data-attack-mark="attacker">ATTAQUE</);
    assert.doesNotMatch(unit, /data-steal-mark/);
});

test('8 — le bouton d\'une question écrit le prix servi de son offre ; une offre sans prix, son libellé seul', () => {
    assert.equal(offerText(T, { id: 'call', label: 'Call a Legend', cost: 1 }), 'Call a Legend · 1 €$');
    assert.equal(offerText(T, { id: 'sell_for_turn:s0-m38', label: 'Sell for Turn', cost: null }), 'Sell for Turn');
    assert.equal(offerText(T, { id: 'pass_turn', label: null, cost: null }), 'pass_turn');
    const html = actionButtonsHtml([{ id: 'a', label: 'Payer', cost: 0 }, { id: 'b', label: 'Ne rien payer' }],
        'cp-ask__btn', T);
    assert.match(html, /data-action="a">Payer · 0 €\$<\/button>/, 'un prix nul servi est un prix');
    assert.match(html, /data-action="b">Ne rien payer<\/button>/);
    const setup = model('cyberpunk-setup/first-or-second');
    assert.match(askHtml(setup, T), /data-action="go_first">Jouer premier<\/button>/, 'servie `cost: null`');
});

test('14 — le libellé de la demande imprimé tel que servi, au siège interrogé comme à l\'autre', () => {
    const m = model('cyberpunk-turn/main-phase');
    assert.equal(m.awaiting.label, 'Main Phase · à vous');
    assert.match(turnbarHtml(m, T), /cp-turnbar__state">Main Phase · à vous</);
    const other = { ...m, awaiting: { ...m.awaiting, seat: 1, label: 'Main Phase · à l\'adversaire' } };
    assert.match(turnbarHtml(other, T), /cp-turnbar__state">Main Phase · à l&#39;adversaire</);
    assert.match(askHtml(other, T), /data-ask-kind="main_phase">Main Phase · à l&#39;adversaire/);
});
