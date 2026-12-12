/*
 * board.js — remplit le plateau Cyberpunk (structure cp-board-kit.html) depuis l'API.
 * Zones: deck, hand, field, legends, eddies, trash, fixer, gig — par siège.
 */
(function (global) {
  'use strict';

  var ZONE_KEYS = { deck: 'deck', hand: 'hand', field: 'field', legends: 'legends', eddies: 'eddies', trash: 'trash', fixer: 'fixer', gig: 'gig' };

  function setCount(root, seat, zone, n) {
    var el = root.querySelector('[data-zone="' + zone + '"][data-seat="' + seat + '"] .cp-count');
    if (el) el.textContent = n;
  }

  function renderRollD20(data, root) {
    // 1.3 + 1.4: tirage d20 puis annonce du choix premier/second (7.5.1, 7.5.2)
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

  function render(data, root) {
    var proj = data.projection || {};
    var board = proj.board || {};
    var seats = board.seats || [];

    renderRollD20(data, root);

    // Tour + phase
    var turnEl = root.querySelector('.cp-turn-num');
    if (turnEl) turnEl.textContent = data.turn || 0;
    var phase = (data.phase || '').toLowerCase();
    ['start', 'main', 'end'].forEach(function (p) {
      var el = root.querySelector('.cp-phase-' + p);
      if (el) el.classList.toggle('is-lit', phase === p || (p === 'end' && phase === 'end'));
    });

    seats.forEach(function (seat, index) {
      var counts = seat.counts || {};
      setCount(root, index, 'deck', counts.deck || 0);
      // 1.6: le deck est posé face cachée (dos de carte) dans sa zone
      var deckZone = root.querySelector('[data-zone="deck"][data-seat="' + index + '"]');
      if (deckZone && !deckZone.querySelector('.cp-card--back')) {
        var back = document.createElement('div');
        back.className = 'cp-card cp-card--back';
        back.setAttribute('aria-label', 'Deck face cachée');
        deckZone.prepend(back);
      }
      setCount(root, index, 'hand', counts.hand || 0);
      // 1.11: la main du joueur (seat 0 = viewer) affiche ses cartes face visible
      var handZone = root.querySelector('[data-zone="hand"][data-seat="' + index + '"]');
      if (handZone && index === 0) {
        var hand = ((data.state?.seats?.[0]?.zones?.hand) || []);
        var existing = handZone.querySelectorAll('.cp-card--hand').length;
        if (existing !== hand.length) {
          handZone.querySelectorAll('.cp-card--hand').forEach(function (c) { c.remove(); });
          hand.forEach(function (c) {
            var el = document.createElement('div');
            el.className = 'cp-card cp-card--hand';
            el.textContent = c.card || '?';
            handZone.appendChild(el);
          });
        }
      }
      setCount(root, index, 'trash', counts.trash || 0);
      // Gigs = nombre de pips allumés
      var gigZone = root.querySelector('[data-zone="gig"][data-seat="' + index + '"]');
      if (gigZone) gigZone.setAttribute('data-gigs', seat.gigs || 0);
      // Legends (1.7/1.8): 3 dos de carte face cachée, de gauche à droite
      var legZone = root.querySelector('[data-zone="legends"][data-seat="' + index + '"]');
      if (legZone) {
        legZone.setAttribute('data-count', counts.legends || 0);
        var n = counts.legends || 0;
        if (legZone.querySelectorAll('.cp-card--back').length !== n) {
          legZone.querySelectorAll('.cp-card--back').forEach(function (c) { c.remove(); });
          var spent = (index === (data.state?.firstPlayer ?? -1)) ? 2 : 0; // 1.9: 2 Legends spent pour le premier joueur
          for (var i = 0; i < n; i++) {
            var back = document.createElement('div');
            back.className = 'cp-card cp-card--back cp-legend' + (i < spent ? ' is-spent' : '');
            back.setAttribute('aria-label', 'Legend face cachée' + (i < spent ? ' (spent)' : ''));
            legZone.appendChild(back);
          }
        }
      }

      // Fixer: affiche les 6 dés (d4 en bas, d20 en haut)
      var fixerZone = root.querySelector('[data-zone="fixer"][data-seat="' + index + '"]');
      if (fixerZone) {
        var state = (data.state || {});
        var seatState = (state.seats || [])[index];
        var dice = (seatState && seatState.zones && seatState.zones.fixer) || [];
        fixerZone.innerHTML = dice.map(function (d) {
          return '<span class="cp-die" data-d="' + d.shape + '" title="' + d.shape + '">' + d.shape + '</span>';
        }).join('');
      }
    });
  }

  function boot() {
    var root = document.querySelector('.cp-game');
    if (!root) return;
    var stateUrl = root.dataset.stateUrl;
    var advanceUrl = root.dataset.advanceUrl;

    function refresh() {
      fetch(stateUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (resp) {
          if (!resp.success) { console.error('[cp] error:', resp.error); return; }
          render(resp.data, root);
          var d = resp.data;
          if (d && d.state && d.state.activeSeat === 1 && d.state.request) {
            fetch(advanceUrl, { method: 'POST', credentials: 'same-origin' }).then(function () { setTimeout(refresh, 500); });
          }
        })
        .catch(function (e) { console.error('[cp] fetch failed:', e); });
    }
    refresh();
    setInterval(refresh, 3000);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window);
