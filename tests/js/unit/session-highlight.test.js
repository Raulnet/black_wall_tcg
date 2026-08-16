/*
 * `session-highlight.js` — les quatre marques, éprouvées au lieu d'être lues.
 *
 * C'est la conversion la plus rentable de la task-17 : les assertions que
 * `SessionPlayPageTest::test_only_a_card_with_a_location_is_graspable_…` tenait par
 * `assertStringContainsString` sont ici des faits. La différence n'est pas de goût — un module peut
 * contenir la chaîne `"typeof action.destination === 'string'"` dans un commentaire, dans une
 * branche morte, ou dans un filtre inversé, et la lecture de source dirait vert dans les trois cas.
 *
 * Le module s'importe tel quel : il ne touche au DOM que par les paramètres qu'on lui passe, et le
 * faux de `_fakedom.js` suffit. Aucune ligne de `public/js/session-highlight.js` n'a bougé.
 *
 * **La moitié que ces tests ne tiennent pas est nommée** : `reflectDraggable()` désarme le drag des
 * FACES, et le défaut du 2026-08-16 venait des `<img>` qu'elles contiennent — un drag natif que
 * personne n'avait désarmé. Cette moitié-là est dans `session-play.js` / `session-mulligan.js`,
 * modules non importables (DOM au niveau supérieur), et c'est l'e2e qui la garde
 * (`e2e/session-drag.spec.js`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    playableInstances,
    reflectDraggable,
    reflectPlayable,
    reflectPaymentSources,
    reflectSelection,
    reflectTurnState,
} from '../../../public/js/session-highlight.js';
import { fakeNode, fakeScope } from './_fakedom.js';

test('playableInstances lit instanceId À CÔTÉ de l’identifiant, jamais dedans', () => {
    // Un identifiant d'instance contient lui-même des deux-points (`p0:rune-3:0`) : le découper
    // dans `action.id` rendrait `p0` et marquerait la mauvaise carte.
    const instances = playableInstances([
        { id: 'play:p0:hand-2:0:base', instanceId: 'p0:hand-2:0' },
        { id: 'add:exhaust:p0:rune-3:0', instanceId: 'p0:rune-3:0' },
    ]);

    assert.deepEqual([...instances], ['p0:hand-2:0', 'p0:rune-3:0']);
});

test('playableInstances ignore une action sans instance et survit à une liste absente', () => {
    // `pass` (305) et `chain:pass_priority` (339) ne désignent aucune carte.
    assert.equal(playableInstances([{ id: 'pass' }]).size, 0);
    assert.equal(playableInstances(undefined).size, 0);
});

test('reflectPlayable pose la marque ET la retire — les deux moitiés, toujours', () => {
    const offered = fakeNode('p0:hand-0:0');
    const stale = fakeNode('p0:hand-1:0');
    // La marque survit d'un pas à l'autre si on ne la retire pas : c'est la forme la plus trompeuse
    // d'un surlignage, puisqu'elle se lit comme une information fraîche.
    stale.dataset.playable = '';

    reflectPlayable([fakeScope([offered, stale])], new Set(['p0:hand-0:0']));

    assert.equal(offered.dataset.playable, '');
    assert.equal('playable' in stale.dataset, false);
});

test('reflectPlayable traverse plusieurs portées et tolère un null', () => {
    // Le plateau et les deux mains ; la main d'en face n'est pas rendue pour tous les montages.
    const board = fakeNode('p0:board-0:0');
    const hand = fakeNode('p0:hand-0:0');

    reflectPlayable([fakeScope([board]), null, fakeScope([hand])], new Set(['p0:hand-0:0']));

    assert.equal('playable' in board.dataset, false);
    assert.equal(hand.dataset.playable, '');
});

test('rule 355.2 — sans destination, pas de prise : un sort ne se glisse pas', () => {
    const unit = fakeNode('p0:hand-0:0');
    const spell = fakeNode('p0:hand-1:0');

    reflectDraggable([fakeScope([unit, spell])], [
        { id: 'play:p0:hand-0:0:base', instanceId: 'p0:hand-0:0', destination: 'base' },
        // Un sort est offert, et il n'entre nulle part (359.3.d l'envoie au Trash).
        { id: 'play:p0:hand-1:0', instanceId: 'p0:hand-1:0' },
    ]);

    assert.equal(unit.getAttribute('draggable'), 'true');
    assert.equal(spell.getAttribute('draggable'), null, 'un sort posé sur la Base affirmerait qu’il y va');
});

test('reflectDraggable RETIRE la prise quand le moteur n’offre plus la carte', () => {
    const card = fakeNode('p0:hand-0:0');
    card.setAttribute('draggable', 'true');

    // Une liste vide, c'est un état Closed, un paiement en cours, ou le tour d'en face.
    reflectDraggable([fakeScope([card])], []);

    assert.equal(card.getAttribute('draggable'), null);
});

test('reflectDraggable ne saisit que les actions de JEU, jamais un geste de rune', () => {
    // `add:` n'est pas `play:` — et un `move:` non plus : bouger une unité est la 144, son propre
    // chantier, et le plateau n'est pas une portée de cette fonction.
    const rune = fakeNode('p0:rune-3:0');

    reflectDraggable([fakeScope([rune])], [
        { id: 'add:exhaust:p0:rune-3:0', instanceId: 'p0:rune-3:0', destination: 'base' },
    ]);

    assert.equal(rune.getAttribute('draggable'), null);
});

test('rule 310 — les deux axes de l’état, dans l’ordre que les sélecteurs du thème lisent', () => {
    const board = fakeNode('board');

    // `[data-state^="showdown"]` et `[data-state$="closed"]` : les deux mots, dans cet ordre.
    reflectTurnState(board, { closed: true, showdown: true });
    assert.equal(board.dataset.state, 'showdown closed');

    reflectTurnState(board, { closed: false, showdown: false });
    assert.equal(board.dataset.state, 'neutral open');
});

test('rule 310 — `showdown: null` se rend comme neutral, l’aveu et l’absence à l’identique', () => {
    // « je ne sais pas répondre » et « il n'y en a pas » se ressemblent à l'écran et pas dans le
    // payload : les deux donnent `neutral`, ce qui est le rendu correct dans les deux cas.
    const board = fakeNode('board');

    reflectTurnState(board, { closed: false, showdown: null });
    assert.equal(board.dataset.state, 'neutral open');

    // Et une projection sans bloc `state` du tout ne doit pas lever.
    reflectTurnState(board, undefined);
    assert.equal(board.dataset.state, 'neutral open');
});

test('reflectSelection ne marque qu’une carte et démarque toutes les autres', () => {
    const first = fakeNode('p0:hand-0:0');
    const second = fakeNode('p0:hand-1:0');
    second.classList.add('fx-select');

    reflectSelection([fakeScope([first, second])], 'p0:hand-0:0');

    assert.equal(first.classList.contains('fx-select'), true);
    assert.equal(second.classList.contains('fx-select'), false);

    // `null` efface partout : c'est le second clic qui désélectionne.
    reflectSelection([fakeScope([first, second])], null);
    assert.equal(first.classList.contains('fx-select'), false);
});

test('reflectPaymentSources marque les runes de la solution retenue, et rien d’autre', () => {
    const spent = fakeNode('p0:rune-3:0');
    const idle = fakeNode('p0:rune-4:0');

    reflectPaymentSources(fakeScope([spent, idle]), ['p0:rune-3:0']);

    assert.equal(spent.classList.contains('fx-source'), true);
    assert.equal(idle.classList.contains('fx-source'), false);
});
