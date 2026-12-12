/*
 * Tests unitaires du rendu du plateau Cyberpunk (board-render.js).
 * node:test, comme les autres tests de tests/js/unit/.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { render, renderRollD20, renderTurn, renderCounts } from '../../../public/design/cyberpunk/board-render.js';

// Mini DOM factice suffisant pour le render
function makeRoot() {
  const els = {};
  function q(sel) { return els[sel] || null; }
  return {
    querySelector: q,
    querySelectorAll: () => [],
    _els: els,
    _set(sel, el) { els[sel] = el; },
  };
}

function fakeEl() {
  return {
    textContent: '',
    classList: { toggle() {}, add() {}, remove() {} },
    setAttribute() {},
    querySelector: () => null,
    querySelectorAll: () => [],
    prepend() {},
    appendChild() {},
    innerHTML: '',
  };
}

test('renderRollD20: firstPlayer null = tirage en cours', () => {
  const root = makeRoot();
  const el = fakeEl();
  root._set('.cp-roll-d20', el);
  renderRollD20({ state: { firstPlayer: null } }, root);
  assert.match(el.textContent, /Tirage au sort/);
});

test('renderRollD20: firstPlayer=0 = "Vous commence"', () => {
  const root = makeRoot();
  const el = fakeEl();
  root._set('.cp-roll-d20', el);
  renderRollD20({ state: { firstPlayer: 0 } }, root);
  assert.match(el.textContent, /Vous commence/);
});

test('renderTurn: affiche le numéro de tour', () => {
  const root = makeRoot();
  const el = fakeEl();
  root._set('.cp-turn-num', el);
  renderTurn({ turn: 6, phase: 'main' }, root);
  assert.equal(el.textContent, 6);
});

test('render: ne plante pas sur un state vide', () => {
  const root = makeRoot();
  assert.doesNotThrow(() => render({}, root));
});
