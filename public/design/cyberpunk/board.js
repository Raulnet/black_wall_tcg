/*
 * board.js — branche le rendu (board-render.js) sur l'API state, avec poll.
 */
import { render } from './board-render.js';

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
