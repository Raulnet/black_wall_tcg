/*
 * The pure part of a Cyberpunk deck sheet's module (cyberpunk E6/5.2): where a `data-goto` leads in the seat shown,
 * which nodes a card lights up, which link of the bar is marked. The DOM is held by `e2e/deck-cyberpunk-sheet.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    activeIndex,
    citedId,
    citedSelector,
    targetSelector,
} from '../../../public/js/deckbuilder-cyberpunk/sheetnav.js';

test('a part is looked up in the seat shown; the list, the legality and Interactions are fixed', () => {
    assert.equal(targetSelector('draw', 'first'), '[data-cp-seat="first"] [data-cp-family="draw"]');
    assert.equal(targetSelector('cost', 'second'), '[data-cp-seat="second"] [data-cp-family="cost"]');
    assert.equal(targetSelector('draw', null), '[data-cp-family="draw"]');
    assert.equal(targetSelector('inter', 'second'), '[data-cp-family="inter"]');
    assert.equal(targetSelector('legal', 'first'), '#an-legal');
    assert.equal(targetSelector('list', 'first'), '#deck-list');
});

test('a card lights up its chips and its line, by the same source id, quoted', () => {
    assert.equal(citedSelector('abc-1'), '.rb-cp-cardchip[data-card-id="abc-1"], [data-cp-card="abc-1"]');
    assert.equal(citedSelector('a"b'), '.rb-cp-cardchip[data-card-id="a\\"b"], [data-cp-card="a\\"b"]');
    assert.equal(citedId({ cpCard: 'x' }), 'x');
    assert.equal(citedId({ cardId: 'y' }), 'y');
    assert.equal(citedId({}), null);
    assert.equal(citedId(null), null);
});

test('the bar marks the last part reached, the first when none is, skipping a part not drawn', () => {
    assert.equal(activeIndex([400, 900, 1400], 150), 0);
    assert.equal(activeIndex([-300, 100, 900], 150), 1);
    assert.equal(activeIndex([-900, null, -10], 150), 2);
    assert.equal(activeIndex([], 150), 0);
});
