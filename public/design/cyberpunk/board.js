/*
 * board.js — affiche l'état d'une partie Cyberpunk en temps réel (task 7.3).
 * Structure API: { success, data: { turn, phase, projection: { board: { seats: [{ counts: {deck, hand, gig...}, gigs }] } } } }
 */
(function (global) {
  'use strict';

  function render(data, root) {
    var proj = (data.projection || {});
    var board = proj.board || {};
    var seats = board.seats || [];

    seats.forEach(function (seat, index) {
      var el = root.querySelector('[data-seat="' + index + '"]');
      if (!el) return;
      var counts = seat.counts || {};
      var gigs = seat.gigs || 0;

      var gEl = el.querySelector('.cp-gigs');
      if (gEl) gEl.textContent = gigs + ' Gig';
      var dEl = el.querySelector('.cp-deck-count');
      if (dEl) dEl.textContent = (counts.deck || 0) + ' cartes en deck';
      var hEl = el.querySelector('.cp-hand-count');
      if (hEl) hEl.textContent = (counts.hand || 0) + ' en main';
      var lEl = el.querySelector('.cp-legends-count');
      if (lEl) lEl.textContent = (counts.legends || 0) + ' Legends';
    });

    var phase = root.querySelector('.cp-phase');
    if (phase) phase.textContent = 'Phase: ' + (data.phase || proj.phase || 'setup');
    var turn = root.querySelector('.cp-turn');
    if (turn) turn.textContent = 'Tour ' + (data.turn || 0);
  }

  function boot() {
    var root = document.querySelector('.cp-board');
    if (!root) return;
    var stateUrl = root.dataset.stateUrl;
    var advanceUrl = root.dataset.advanceUrl;

    function refresh() {
      fetch(stateUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (resp) {
          if (!resp.success) { console.error('[cp-board] error:', resp.error); return; }
          render(resp.data, root);
          // Si c'est au CPU de jouer (siège 1 = cpu), avance automatiquement
          var d = resp.data;
          if (d && d.state && d.state.activeSeat === 1 && d.state.request) {
            fetch(advanceUrl, { method: 'POST', credentials: 'same-origin' }).then(function () { setTimeout(refresh, 500); });
          }
        })
        .catch(function (e) { console.error('[cp-board] fetch failed:', e); });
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
