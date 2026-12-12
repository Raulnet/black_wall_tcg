/*
 * board-render.js — logique pure de rendu du plateau Cyberpunk (testable, sans DOM global).
 * board.js l'importe et branche le fetch/poll.
 */

export function renderRollD20(data, root) {
  var state = data.state || {};
  var el = root.querySelector('.cp-roll-d20');
  if (!el) return;
  if (state.firstPlayer === null || state.firstPlayer === undefined) {
    el.textContent = 'Tirage au sort: d20 chacun, le plus grand choisit qui commence…';
  } else {
    var names = ['Vous', 'Adversaire'];
    el.textContent = (names[state.firstPlayer] || ('Siège ' + state.firstPlayer)) + ' commence.';
  }
}

export function renderCounts(data, root) {
  var proj = data.projection || {};
  var board = proj.board || {};
  var seats = board.seats || [];
  seats.forEach(function (seat, index) {
    var counts = seat.counts || {};
    setCount(root, index, 'deck', counts.deck || 0);
    setCount(root, index, 'hand', counts.hand || 0);
    setCount(root, index, 'trash', counts.trash || 0);
  });
}

function setCount(root, seat, zone, n) {
  var el = root.querySelector('[data-zone="' + zone + '"][data-seat="' + seat + '"] .cp-count');
  if (el) el.textContent = n;
}

export function renderDeckBack(root, index) {
  var deckZone = root.querySelector('[data-zone="deck"][data-seat="' + index + '"]');
  if (deckZone && !deckZone.querySelector('.cp-card--back')) {
    var back = document.createElement('div');
    back.className = 'cp-card cp-card--back';
    back.setAttribute('aria-label', 'Deck face cachée');
    deckZone.prepend(back);
  }
}

export function renderLegends(root, index, count, firstPlayer) {
  var legZone = root.querySelector('[data-zone="legends"][data-seat="' + index + '"]');
  if (!legZone) return;
  legZone.setAttribute('data-count', count);
  var spent = (index === firstPlayer) ? 2 : 0;
  if (legZone.querySelectorAll('.cp-card--back').length !== count) {
    legZone.querySelectorAll('.cp-card--back').forEach(function (c) { c.remove(); });
    for (var i = 0; i < count; i++) {
      var back = document.createElement('div');
      back.className = 'cp-card cp-card--back cp-legend' + (i < spent ? ' is-spent' : '');
      back.setAttribute('aria-label', 'Legend face cachée' + (i < spent ? ' (spent)' : ''));
      legZone.appendChild(back);
    }
  }
}

export function renderFixer(root, index, dice) {
  var fixerZone = root.querySelector('[data-zone="fixer"][data-seat="' + index + '"]');
  if (!fixerZone) return;
  fixerZone.innerHTML = (dice || []).map(function (d) {
    return '<span class="cp-die" data-d="' + d.shape + '" title="' + d.shape + '">' + d.shape + '</span>';
  }).join('');
}

export function renderHand(root, hand) {
  var handZone = root.querySelector('[data-zone="hand"][data-seat="0"]');
  if (!handZone) return;
  if (handZone.querySelectorAll('.cp-card--hand').length !== hand.length) {
    handZone.querySelectorAll('.cp-card--hand').forEach(function (c) { c.remove(); });
    hand.forEach(function (c) {
      var el = document.createElement('div');
      el.className = 'cp-card cp-card--hand';
      el.textContent = c.card || '?';
      handZone.appendChild(el);
    });
  }
}

export function renderTurn(data, root) {
  var turnEl = root.querySelector('.cp-turn-num');
  if (turnEl) turnEl.textContent = data.turn || 0;
  var phase = (data.phase || '').toLowerCase();
  ['start', 'main', 'end'].forEach(function (p) {
    var el = root.querySelector('.cp-phase-' + p);
    if (el) el.classList.toggle('is-lit', phase === p);
  });
}

export function render(data, root) {
  renderRollD20(data, root);
  renderTurn(data, root);
  renderCounts(data, root);
  var state = data.state || {};
  var seats = state.seats || [];
  seats.forEach(function (seat, index) {
    renderDeckBack(root, index);
    renderLegends(root, index, (data.projection?.board?.seats?.[index]?.counts?.legends) || 0, state.firstPlayer ?? -1);
    renderFixer(root, index, seat.zones?.fixer || []);
    if (index === 0) renderHand(root, seat.zones?.hand || []);
  });
}
