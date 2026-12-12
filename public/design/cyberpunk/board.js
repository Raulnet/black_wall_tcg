/*
 * board.js — affiche l'état d'une partie Cyberpunk en temps réel (task 7.3).
 *
 * Lit GET /api/sessions/{id}/state, remplit les zones du plateau (maquette cp-board-kit),
 * anime avec cp-anim.js. Le CPU natif joue entre les coups via POST /advance.
 */
(function (global) {
  'use strict';

  function render(state, root) {
    // V1: rend les sièges, les zones, la phase courante
    var seats = state.seats || [];
    seats.forEach(function (seat, index) {
      var el = root.querySelector('[data-seat="' + index + '"]');
      if (!el) return;
      // Gigs, deck count, hand count, field
      var gigs = (seat.gigs || 0);
      el.querySelector('.cp-gigs') && (el.querySelector('.cp-gigs').textContent = gigs + ' Gig');
      var deck = el.querySelector('.cp-deck-count');
      if (deck) deck.textContent = (seat.deckSize || 0) + ' cartes';
    });
    var phase = root.querySelector('.cp-phase');
    if (phase && state.phase) phase.textContent = 'Phase: ' + state.phase;
    var turn = root.querySelector('.cp-turn');
    if (turn) turn.textContent = 'Tour ' + (state.turn || 0);
  }

  function boot() {
    console.log('[cp-board] boot, readyState=', document.readyState);
    var root = document.querySelector('.cp-board');
    console.log('[cp-board] root=', root);
    if (!root) return;
    var stateUrl = root.dataset.stateUrl;
    var advanceUrl = root.dataset.advanceUrl;

    function refresh() {
      fetch(stateUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          console.log('[cp-board] state reçu:', data);
          if (!data.success) { console.error('[cp-board] state error:', data.error); return; }
          var state = data.data || data.state || data;
          render(state, root);
          // Si c'est au CPU de jouer, avance
          if (state.activeSeat && state.activeSeat !== 0 && state.request) {
            fetch(advanceUrl, { method: 'POST', credentials: 'same-origin' }).then(refresh);
          }
        })
        .catch(function (e) { console.error('fetch state failed:', e); });
    }
    refresh();
    setInterval(refresh, 2000); // poll toutes les 2s
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window);
