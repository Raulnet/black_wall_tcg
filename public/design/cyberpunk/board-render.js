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

export function renderMulligan(data, root) {
  // 1.12: si un mulligan est en cours (request de type mulligan), affiche l'info
  var req = data.projection?.awaiting || data.state?.request;
  var el = root.querySelector('.cp-mulligan');
  if (!el) return;
  if (req && /mulligan|keep/i.test(JSON.stringify(req))) {
    el.textContent = 'Mulligan: rendre toute la main, mélanger, repiocher 6 cartes (7.9.2)';
    el.hidden = false;
  } else {
    el.hidden = true;
  }
}

export function renderBanner(data, root) {
  // 1.14: bannière de début de partie quand turn passe à 1
  var el = root.querySelector('.cp-banner');
  if (!el) return;
  if (data.turn === 1 && data.phase) {
    el.textContent = 'Début de partie — ' + (data.state?.firstPlayer === 0 ? 'vous commencez' : 'l\'adversaire commence');
    el.hidden = false;
  } else {
    el.hidden = true;
  }
}

export function renderGigs(root, index, gigs) {
  // 2.2: affiche les Gigs (dés lancés) dans le Gig area
  var zone = root.querySelector('[data-zone="gig"][data-seat="' + index + '"]');
  if (!zone) return;
  zone.setAttribute('data-gigs', gigs || 0);
  var pips = '';
  for (var i = 0; i < 7; i++) pips += '<i class="' + (i < (gigs || 0) ? 'is-on' : '') + '"></i>';
  if (!zone.querySelector('.cp-pips')) {
    var div = document.createElement('div');
    div.className = 'cp-pips';
    div.innerHTML = pips;
    zone.appendChild(div);
  } else {
    zone.querySelector('.cp-pips').innerHTML = pips;
  }
}

export function renderField(root, index, cards) {
  // 2.5/3.5: affiche les cartes du field
  var zone = root.querySelector('[data-zone="field"][data-seat="' + index + '"]');
  if (!zone) return;
  if (zone.querySelectorAll('.cp-card--field').length !== cards.length) {
    zone.querySelectorAll('.cp-card--field').forEach(function (c) { c.remove(); });
    cards.forEach(function (c) {
      var el = document.createElement('div');
      el.className = 'cp-card cp-card--field' + (c.lag ? ' has-lag' : '') + (c.state === 'spent' ? ' is-spent' : '');
      el.textContent = c.card || '?';
      zone.appendChild(el);
    });
  }
}

export function renderAttack(data, root) {
  // 4.x: si une attaque est en cours, affiche attaquant vs défenseur
  var atk = data.projection?.attack || data.state?.attack;
  var el = root.querySelector('.cp-duel');
  if (!el) return;
  if (!atk) { el.hidden = true; return; }
  el.hidden = false;
  el.innerHTML = '<span class="cp-duel__side">Attaquant: siège ' + (atk.attacker ?? '?') + '</span>' +
                 '<span class="cp-duel__side">Défenseur: siège ' + (atk.defender ?? '?') + '</span>';
}

export function renderJournal(data, root) {
  // 4.1: journal des actions (depuis /api/sessions/{id}/journal)
  var el = root.querySelector('.cp-log');
  if (!el) return;
  var decisions = data.decisions || [];
  el.innerHTML = decisions.map(function (d) {
    return '<div class="cp-log__line">' + (d.action_id || d.kind || '?') + ' — ' + (d.outcome || '') + '</div>';
  }).join('');
}

export function renderActions(data, root, actionUrl) {
  // 3.x: affiche les actions légales du joueur (boutons play/sell/call/attack/pass)
  var ask = data.projection?.awaiting || data.state?.request;
  var legal = data.projection?.legalActions || [];
  var zone = root.querySelector('.cp-actions');
  if (!zone) return;
  if (!ask || legal.length === 0) { zone.innerHTML = ''; return; }
  zone.innerHTML = legal.map(function (a) {
    return '<button class="cp-btn cp-act" data-action="' + a.id + '">' + (a.label || a.id) + '</button>';
  }).join('');
  zone.querySelectorAll('[data-action]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      fetch(actionUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: btn.dataset.action }),
      }).then(function () { if (root._refresh) root._refresh(); });
    });
  });
}

export function render(data, root) {
  renderRollD20(data, root);
  renderTurn(data, root);
  renderCounts(data, root);
  renderMulligan(data, root);
  renderBanner(data, root);
  renderActions(data, root, root.dataset?.actionUrl);
  renderAttack(data, root);
  renderJournal(data, root);
  var state = data.state || {};
  var seats = state.seats || [];
  seats.forEach(function (seat, index) {
    renderDeckBack(root, index);
    renderLegends(root, index, (data.projection?.board?.seats?.[index]?.counts?.legends) || 0, state.firstPlayer ?? -1);
    renderFixer(root, index, seat.zones?.fixer || []);
    renderGigs(root, index, (data.projection?.board?.seats?.[index]?.gigs) || 0);
    renderField(root, index, seat.zones?.field || []);
    if (index === 0) renderHand(root, seat.zones?.hand || []);
  });
}
