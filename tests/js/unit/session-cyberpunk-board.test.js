/*
 * Le plateau Cyberpunk en lecture seule (cyberpunk E9/3.1) : une projection servie par `/state` → le balisage attendu,
 * zone par zone. `board-read.js` réduit la réponse à un modèle (la seule lecture de sa forme), les modules de zone le
 * dessinent. Les projections sont celles des points des trois parties de fixture (`cyberpunk-setup`,
 * `cyberpunk-turn`, `cyberpunk-overtime`), relevées telles que `/state` les sert au compte `player`
 * (`fixtures/cyberpunk-projections.json`, sa provenance dedans).
 *
 * On éprouve ce que chaque zone écrit, et ce qu'elle n'écrit PAS : aucune carte de la main adverse (pas même son nom
 * de place), aucun compte recompté, aucune valeur absente inventée.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, seatAt, sideOf } from '../../../public/js/session-cyberpunk/board-read.js';
import { cardHtml, backHtml } from '../../../public/js/session-cyberpunk/board-card.js';
import { fieldZoneHtml } from '../../../public/js/session-cyberpunk/board-field.js';
import { legendsZoneHtml } from '../../../public/js/session-cyberpunk/board-legends.js';
import { eddiesZoneHtml } from '../../../public/js/session-cyberpunk/board-eddies.js';
import { deckZoneHtml, removedToolHtml, trashZoneHtml } from '../../../public/js/session-cyberpunk/board-piles.js';
import { fixerZoneHtml } from '../../../public/js/session-cyberpunk/board-fixer.js';
import { credHtml, gigAreaHtml } from '../../../public/js/session-cyberpunk/board-gigs.js';
import { bottomHandHtml, topHandHtml } from '../../../public/js/session-cyberpunk/board-hand.js';
import { turnbarHtml } from '../../../public/js/session-cyberpunk/board-turn.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { matHtml } from '../../../public/js/session-cyberpunk/board-mat.js';
import { say } from '../../../public/js/session-cyberpunk/board-html.js';
import { scaleOf } from '../../../public/js/session-cyberpunk/board-fit.js';

const POINTS = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8')).points;

/** Le catalogue tel que le gabarit le sert : le corpus suivi, une entrée par carte, clefée par son slug. */
const CORPUS = JSON.parse(readFileSync(new URL('../../../src/Plugin/CyberpunkTCG/Cards/cards.json', import.meta.url),
    'utf8'));
const CARDS = Object.fromEntries(CORPUS.cards.map((card) => [card.slug, {
    name: card.display_name, image: null, type: card.card_type, color: card.color?.toLowerCase() ?? null,
    cost: card.cost, power: card.power, sell: card.is_eddiable,
}]));

const T = { 'turn.number': 'TOUR {n}', 'hand.p1_aria': 'Votre main, {n} cartes', 'die.gig': '{d}, valeur {v}' };
const CTX = { cards: CARDS, t: T };

const model = (point) => readBoard({ sequence: POINTS[point].sequence, projection: POINTS[point].projection });
const count = (html, needle) => html.split(needle).length - 1;

test('readBoard ne lit que la projection : le siège qui regarde en bas, les comptes servis recopiés', () => {
    const m = model('cyberpunk-turn/main-phase');
    assert.equal(m.viewer, 0);
    assert.equal(m.bottom, 0);
    assert.equal(m.top, 1);
    assert.equal(m.turn, 5);
    assert.equal(m.phase, 'main');
    assert.equal(m.awaiting.kind, 'main_phase');
    assert.equal(seatAt(m, 'p1').counts.hand, 6);
    assert.equal(seatAt(m, 'p2').counts.hand, 7);
    assert.equal(seatAt(m, 'p1').streetCred, 15);
    assert.equal(sideOf(m, 1), 'p2');
    const raw = { sequence: 3, state: { seats: [] }, projection: null };
    assert.equal(readBoard(raw), null, 'sans projection, rien : l\'état brut n\'est jamais lu');
});

test('readBoard sans siège : le siège 0 en bas, aucun siège qui regarde', () => {
    const projection = { ...POINTS['cyberpunk-turn/main-phase'].projection, viewer: null, masked: false };
    const m = readBoard({ projection });
    assert.equal(m.viewer, null);
    assert.equal(m.bottom, 0);
});

test('une carte face visible montre son image imprimée, ou la fiche de repli sans image', () => {
    const card = { id: 's0-m01', card: 'corpo-security' };
    const plain = cardHtml(card, CTX);
    assert.match(plain, /class="cp-card" data-card="Corpo Security" data-color="green" data-id="s0-m01"/);
    assert.match(plain, /cp-card__name">Corpo Security</);
    const withImage = cardHtml(card, { cards: { 'corpo-security': { ...CARDS['corpo-security'], image: '/x.webp' } },
        t: T });
    assert.match(withImage, /class="cp-card has-img"/);
    assert.match(withImage, /<img class="cp-card__img" src="\/x.webp" alt="">/);
    assert.doesNotMatch(withImage, /cp-card__power/, 'une Power égale à l\'imprimée ne se superpose pas');
    const up = cardHtml(card, { cards: { 'corpo-security': { ...CARDS['corpo-security'], image: '/x.webp' } }, t: T },
        { power: CARDS['corpo-security'].power + 2 });
    assert.match(up, /cp-card__power is-up/);
    assert.match(cardHtml({ id: 's1-hand-00', hidden: true }, CTX), /class="cp-back"/);
    assert.doesNotMatch(cardHtml({ id: 's1-hand-00', hidden: true }, CTX), /s1-hand-00/, 'un dos ne porte rien');
    assert.equal(backHtml(true, 'L'), '<div class="cp-back cp-back--legend" role="img" aria-label="L"></div>');
});

test('le field : chaque corps de face, son Lag et son orientation servis', () => {
    const m = model('cyberpunk-turn/end-of-turn');
    const html = fieldZoneHtml(seatAt(m, 'p1'), 'p1', CTX);
    assert.match(html, /<section class="cp-zone cp-field" title="zone.field_p1" data-k="p1-field">/);
    assert.match(html, /data-id="s0-m01"/);
    assert.equal(count(html, 'cp-mark--lag'), 1, 's0-m01 vient d\'arriver : son Lag servi');
    const main = model('cyberpunk-turn/main-phase');
    const field = fieldZoneHtml(seatAt(main, 'p1'), 'p1', CTX);
    assert.equal(count(field, 'class="cp-spot'), 2);
    assert.equal(count(field, 'cp-mark--lag'), 0);
});

test('le field : les Gears servis sous leur carte, une carte dépensée tournée', () => {
    const seat = {
        zones: { field: [
            { id: 'a', card: 'corpo-security', faceUp: true, state: 'spent', equippedTo: null },
            { id: 'g', card: 'riot-shield', faceUp: true, state: 'ready', equippedTo: 'a' },
            { id: 'h', hidden: true, state: 'ready' },
        ] },
        bodies: { a: { id: 'a', power: 5, state: 'spent', lag: false, gears: ['g'] } },
    };
    const html = fieldZoneHtml(seat, 'p2', CTX);
    assert.equal(count(html, 'class="cp-spot'), 2, 'le Gear ne prend pas d\'emplacement');
    assert.match(html, /<div class="cp-spot is-spent"><div class="cp-equip" data-cp-g="1">/);
    assert.match(html, /data-id="g" data-gear data-cp-k="1"/);
    assert.match(html, /<div class="cp-spot"><div class="cp-back" role="img" aria-label="card.facedown"><\/div>/);
});

test('le Legends area : trois dos de Legend servis par leur place, sans identité', () => {
    const m = model('cyberpunk-turn/main-phase');
    for (const side of ['p1', 'p2']) {
        const html = legendsZoneHtml(seatAt(m, side), side, CTX);
        assert.equal(count(html, 'cp-legend-slot'), 3);
        assert.equal(count(html, 'cp-back cp-back--legend'), 3);
    }
    // E9/5.6 : le dos d'une Legend du siège qui regarde porte sa place servie (la cible du menu), celui de l'adversaire
    // reste nu.
    const mine = legendsZoneHtml(seatAt(m, 'p1'), 'p1', CTX);
    assert.deepEqual([...mine.matchAll(/data-place="([^"]+)" tabindex="0"/g)].map((one) => one[1]),
        ['s0-legends-00', 's0-legends-01', 's0-legends-02']);
    assert.doesNotMatch(legendsZoneHtml(seatAt(m, 'p2'), 'p2', CTX), /legends-0|data-place|tabindex/,
        'le dos d\'une Legend adverse ne porte rien');
    const setup = model('cyberpunk-setup/first-turn');
    const spent = legendsZoneHtml(seatAt(setup, 'p1'), 'p1', CTX);
    assert.equal(count(spent, 'cp-spot is-spent'), 2, 'le premier joueur dépense ses deux Legends de gauche (7.7.4)');
});

test('l\'Eddies area : chaque Eddie de dos dans son orientation, prêts / total tels que servis', () => {
    const m = model('cyberpunk-turn/main-phase');
    const html = eddiesZoneHtml(seatAt(m, 'p1'), 'p1', CTX);
    assert.equal(count(html, 'class="cp-spot'), seatAt(m, 'p1').counts.eddies);
    // E9/5.19 : « prêts / total » servis (`board.seats[].eddies`), et plus le seul compte de la zone.
    assert.deepEqual(seatAt(m, 'p1').eddies, { ready: 1, total: 1 });
    assert.match(html, /<div class="cp-eddies__sum">€\$ <b>1<\/b><small>\/ 1<\/small><\/div>/);
    // Des nombres servis qui ne se recomptent pas de la zone : l'écran les recopie tels quels.
    const served = eddiesZoneHtml({ ...seatAt(m, 'p1'), eddies: { ready: 3, total: 5 } }, 'p1', CTX);
    assert.match(served, /€\$ <b>3<\/b><small>\/ 5<\/small>/);
    // Sans `eddies` servi, aucune somme : ni le compte de la zone ni `counts.eddies` en repli.
    assert.doesNotMatch(eddiesZoneHtml({ ...seatAt(m, 'p1'), eddies: null }, 'p1', CTX), /cp-eddies__sum/);
});

test('le deck, le trash et le Removed from game : leurs comptes servis', () => {
    const m = model('cyberpunk-turn/main-phase');
    const seat = seatAt(m, 'p2');
    const deck = deckZoneHtml(seat, 'p2', CTX);
    assert.match(deck, new RegExp(`<span class="cp-count">${seat.counts.deck}</span>`));
    assert.equal(count(deck, 'cp-back'), 1);
    const trash = trashZoneHtml({ zones: { trash: [{ id: 't1', card: 'corpo-security' }, { id: 't0', card: 'riot-shield' }] },
        counts: { trash: 2 } }, 'p1', CTX);
    assert.match(trash, /data-id="t1"/, 'le dessus du trash est le premier rang servi');
    assert.doesNotMatch(trash, /data-id="t0"/);
    const removed = removedToolHtml({ counts: { removed: 0 } }, 'p1', { t: { 'removed.p1': 'Removed ({n})' } });
    assert.match(removed, /aria-label="Removed \(0\)"/);
    assert.match(removed, / disabled>/, 'sa fenêtre n\'existe pas encore : désactivé');
});

test('le Fixer area : six emplacements, les dés servis posés, les autres vides', () => {
    const m = model('cyberpunk-turn/main-phase');
    const seat = seatAt(m, 'p1');
    const html = fixerZoneHtml(seat, 'p1', CTX);
    assert.equal(count(html, 'role="img"'), 6);
    assert.equal(count(html, 'cp-die is-gone'), 6 - seat.zones.fixer.length);
    assert.match(html, /data-d="20"/);
});

test('les Gig areas et le Street Cred : valeurs, propriétaires et Null servis', () => {
    const m = model('cyberpunk-turn/main-phase');
    const mine = seatAt(m, 'p1');
    const html = gigAreaHtml(mine, 'p1', m, T);
    assert.equal(count(html, 'class="cp-gig"'), mine.zones.gig.length);
    assert.match(html, new RegExp(`data-cp-n="${mine.gigs}"`));
    assert.match(html, /data-owner="p1"/);
    const setup = model('cyberpunk-setup/mulligan');
    assert.match(gigAreaHtml(seatAt(setup, 'p2'), 'p2', setup, T), /cp-gigs__empty/);
    const cred = credHtml(seatAt(setup, 'p2'), seatAt(setup, 'p1'), T);
    assert.equal(count(cred, 'cp-cred__v is-null'), 2, 'sans Gig, Null (5.11.4)');
    const steal = model('cyberpunk-turn/seven-gigs');
    const seven = gigAreaHtml(seatAt(steal, 'p1'), 'p1', steal, T);
    assert.match(seven, /data-owner="p2"/, 'le d4 volé garde la couleur de son propriétaire');
    assert.equal(count(credHtml(seatAt(steal, 'p2'), seatAt(steal, 'p1'), T), 'class="is-on"'),
        Math.min(7, seatAt(steal, 'p1').gigs) + Math.min(7, seatAt(steal, 'p2').gigs));
});

test('les mains : la sienne de face, l\'adverse en dos au compte servi, jamais lue', () => {
    for (const point of Object.keys(POINTS)) {
        const m = model(point);
        const theirs = topHandHtml(seatAt(m, 'p2'), CTX);
        assert.equal(theirs.n, seatAt(m, 'p2').counts.hand, point);
        assert.equal(count(theirs.list, 'cp-back'), theirs.n);
        assert.doesNotMatch(theirs.list, /s1-|data-id|data-card/, `${point} : rien de la main adverse`);
    }
    const m = model('cyberpunk-turn/main-phase');
    const mine = bottomHandHtml(m, seatAt(m, 'p1'), CTX);
    assert.equal(count(mine.list, 'class="cp-hcard"'), 6);
    assert.equal(count(mine.list, 'class="cp-card"'), 6);
    assert.match(mine.list, /data-cp-i="5"/);
    assert.equal(mine.label, 'Votre main, 6 cartes');
    const spectator = readBoard({ projection: { ...POINTS['cyberpunk-turn/main-phase'].projection, viewer: null } });
    const backs = bottomHandHtml(spectator, seatAt(spectator, 'p1'), CTX);
    assert.equal(count(backs.list, 'class="cp-card"'), 0, 'sans siège, aucune main de face');
});

test('la barre du tour : le tour, le siège actif, la phase servie allumée, la demande, la fin', () => {
    const m = model('cyberpunk-turn/main-phase');
    const html = turnbarHtml(m, T);
    assert.match(html, /TOUR 5/);
    assert.match(html, /<span class="cp-turnbar__who" data-seat="p1">turn.who_p1<\/span>/);
    assert.match(html, /<span class="cp-phase is-lit" data-phase="main">/);
    assert.equal(count(html, 'is-lit'), 1);
    assert.match(html, new RegExp(`cp-turnbar__state">${m.awaiting.label}<`));
    assert.match(turnbarHtml(model('cyberpunk-turn/react'), T), /data-seat="p2"/, 'le tour du CPU');
    assert.match(turnbarHtml(model('cyberpunk-setup/mulligan'), T), /turn.setup/);
    assert.match(turnbarHtml(model('cyberpunk-turn/game-over'), T), /turn.over_p1/);
    assert.match(turnbarHtml(model('cyberpunk-overtime/overtime-steal'), T), /turn.overtime/);
    assert.doesNotMatch(turnbarHtml(model('cyberpunk-overtime/overtime-begins'), T), /turn.overtime/);
});

test('la demande : le libellé et la règle servis, qui répond, rien à demander, la partie finie', () => {
    const roll = model('cyberpunk-turn/roll-in');
    assert.match(askHtml(roll, T), /data-ask-kind="roll_in"/);
    // E9/5.22 (ADR 0748) : le libellé servi dit qui répond, la boîte ne le redit plus.
    assert.doesNotMatch(askHtml(roll, T), /ask\.who_|<p><\/p>/);
    assert.match(askHtml(model('cyberpunk-turn/end-of-turn'), T), /ask.none/);
    assert.match(askHtml(model('cyberpunk-overtime/overtime-won'), T), /turn.over_p1/);
    assert.doesNotMatch(askHtml(roll, T), /<button/, 'cette tâche n\'envoie rien');
});

test('chaque point de chaque fixture se peint sans carte adverse cachée ni style', () => {
    for (const point of Object.keys(POINTS)) {
        const m = model(point);
        const html = matHtml(seatAt(m, 'p2'), 'p2', CTX) + matHtml(seatAt(m, 'p1'), 'p1', CTX);
        assert.doesNotMatch(html, /style=/, point);
        assert.doesNotMatch(html, /s1-hand|s1-deck|s0-deck|s1-legends/, `${point} : aucun nom de place`);
        assert.doesNotMatch(html.replace(/data-place="s0-legends-0\d"/g, ''), /legends-0/,
            `${point} : une place de Legend n'est peinte qu'en cible du menu, au siège qui regarde`);
        assert.equal(count(html, 'data-k="p2-field"') + count(html, 'data-k="p1-field"'), 2);
    }
});

test('les outils de dessin : l\'échappement et les trous', () => {
    assert.equal(say({ k: 'a {n} <b>' }, 'k', { n: 3 }), 'a 3 &lt;b&gt;');
    assert.equal(say({}, 'absent'), 'absent', 'une clef absente se lit telle quelle');
    assert.equal(scaleOf(884), 1);
    assert.equal(scaleOf(0), 1);
});
