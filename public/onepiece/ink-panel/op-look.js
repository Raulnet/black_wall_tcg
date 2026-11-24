/*
 * op-look.js — la fenêtre de consultation : SÉLECTIONNER, RANGER, VALIDER UNE FOIS. Référence d'épreuve.
 *
 * Le moteur n'a qu'une forme de réponse pour « regarde, choisis, range » : une demande « sélectionner et
 * ranger » (les cartes candidates, les cases permises, les tailles permises), une réponse envoyée à la
 * validation. Cette fenêtre en est le visage, pour tous les usages :
 *
 *   regarder N cartes du deck, en garder, ranger le reste dessus / dessous ........ 5.1.5 → 5.1.7, 6.6 (B11)
 *   défausser N cartes de sa main (les rangs = l'ordre d'empilement) .............. 5.1.2           (B16)
 *   poser N cartes de sa main dessus ou dessous du deck ........................... 5.1.11          (B18)
 *   consulter une pile sans rien déplacer (Défausse, Vie) : lecture seule ......... 5.1.13, 5.4.6   (B16, D)
 *   choisir l'ordre de ses effets (des EFFETS à ranger, carte + texte) ............ 6.12            (B9)
 *   le mulligan : cinq cartes à plat, « Garder » ou « Repiocher » ................. 1.6, 1.7        (B12)
 *
 *   OpLook.open(host, opts) → Promise<{ zones: { clé: [items] }, hand, top, bottom, action, veil, close() }>
 *
 *   opts = {
 *     title, source (la carte qui le permet), lead (l'effet, en clair),
 *     cards:   [éléments .op-card] — dans l'ordre de la pile (la 1re = celle du dessus) ;
 *     entries: [{ card, text, tag }] — à la place de cards : des EFFETS (une même carte peut revenir deux fois) ;
 *     from:    la pile d'où elles naissent (deck) — ou move: true, elles VIENNENT de là où elles sont (la main) ;
 *     zones:   [{ key, tag, rule, button, min, max, ranked }] — défaut : Main (jusqu'à `max`) · Dessus · Dessous ;
 *     start:   la case où les cartes arrivent (défaut : la 2e case, ou la seule) ;
 *     layout:  'side' (la 1re case en colonne à gauche — défaut à trois cases) | 'rows' (l'une sous l'autre) | 'split' (la 1re en haut, les autres côte à côte) ;
 *     eligible(card, zoneKey) → true | « raison » — la carte peut-elle aller dans cette case ?
 *     valid(counts) → true | « ce qui manque » — une règle d'ensemble, en plus des min / max de chaque case ;
 *     readonly: true — lecture seule : pas de case d'arrivée, pas de validation, seulement « Fermer » ;
 *     actions: [{ key, label, kbd, ghost }] — les boutons du pied (défaut : Valider ; lecture seule : Fermer).
 *   }
 *
 * Elle NE DÉCIDE RIEN : elle rend la répartition ; le moteur la vérifie, l'appelant anime la suite puis close().
 * Trois façons de ranger, qui écrivent la même chose : glisser ; les boutons sous chaque carte ; le clavier
 * (la 1re lettre du bouton, ↑ ↓ entre cases, Alt + ← → pour le rang ; Entrée valide, Échap ferme une lecture).
 */
(function (global) {
  'use strict';
  var A = global.OpAnim;

  function el(html) { var d = document.createElement('div'); d.innerHTML = html.trim(); return d.firstChild; }
  function nameOf(card) { var n = card && card.querySelector('.op-card__face-name'); return n ? n.firstChild.textContent : 'Carte'; }

  var DEFAULT = function (max) {
    return [{ key: 'hand', tag: 'Votre main', rule: 'jusqu\'à ' + max + ' · révélée à l\'adversaire', button: 'Main', min: 0, max: max, ranked: false },
            { key: 'top', tag: 'Dessus du deck', rule: 'la n° 1 sera piochée en premier', button: 'Dessus' },
            { key: 'bottom', tag: 'Dessous du deck', rule: 'la dernière ira tout en dessous', button: 'Dessous' }];
  };

  function open(host, opts) {
    opts = opts || {};
    var ro = !!opts.readonly;
    var zones = opts.zones || (ro ? [{ key: 'pile', tag: opts.pileTag || 'La pile', rule: opts.pileRule || '', ranked: true }] : DEFAULT(opts.max == null ? 1 : opts.max));
    var keys = zones.map(function (z) { return z.key; }), Z = {};
    zones.forEach(function (z) { z.min = z.min || 0; z.max = z.max == null ? Infinity : z.max; z.ranked = z.ranked !== false; Z[z.key] = z; });
    var start = opts.start || (keys.length > 1 ? keys[1] : keys[0]);
    var layout = opts.layout || (keys.length === 3 ? 'side' : 'rows');
    var single = keys.length === 1;
    var actions = opts.actions || (ro ? [{ key: 'close', label: 'Fermer', kbd: 'Échap' }] : [{ key: 'ok', label: 'Valider', kbd: 'Entrée' }]);

    function zoneHtml(z, i) {
      var side = layout === 'side' && i === 0;
      return '<section class="op-look__zone' + (side ? ' op-look__zone--side' : '') + (z.ranked ? '' : ' is-unranked') + '" data-zone="' + z.key + '" aria-label="' + z.tag + '">' +
        '<header class="op-look__head"><span class="op-look__tag">' + z.tag + '</span>' +
        (z.max < Infinity && !ro ? '<span class="op-look__count" data-count="' + z.key + '"></span>' : '') +
        (z.rule ? '<span class="op-look__rule">' + z.rule + '</span>' : '') + '</header><div class="op-look__row"></div></section>';
    }
    var veil = el(
      '<div class="op-veil op-veil--light op-look-veil">' +
      ' <div class="op-modal op-modal--look' + (ro ? ' is-readonly' : '') + '" role="dialog" aria-modal="true" aria-labelledby="m-look">' +
      '  <div class="op-modal__head"><h2 class="op-modal__title" id="m-look">' + (opts.title || 'Le dessus du deck') + '</h2>' +
      (opts.source ? '<span class="op-cartouche op-cartouche--open">' + opts.source + '</span>' : '') + '</div>' +
      (opts.lead ? '  <p class="op-modal__lead">' + opts.lead + '</p>' : '') +
      '  <div class="op-look op-look--' + layout + (ro ? ' op-look--read' : '') + '">' + zones.map(zoneHtml).join('') + '</div>' +
      '  <div class="op-modal__foot">' + actions.map(function (a, i) {
        return '<button type="button" class="op-btn' + (a.ghost || (i > 0 && !a.primary) ? ' op-btn--ghost' : '') + '" data-act="' + a.key + '">' + a.label + (a.kbd ? ' <kbd>' + a.kbd + '</kbd>' : '') + '</button>';
      }).join('') +
      (!ro && !opts.noReset ? '   <button type="button" class="op-btn op-btn--ghost" data-look="reset">Remettre comme au départ</button>' : '') +
      '   <span class="op-note" data-look="summary"></span></div>' +
      ' </div></div>');
    host.appendChild(veil);
    var look = veil.querySelector('.op-look'), rows = {};
    keys.forEach(function (k) { rows[k] = veil.querySelector('[data-zone="' + k + '"] .op-look__row'); });
    var items = [];

    function why(card, k) { var r = opts.eligible ? opts.eligible(card, k) : true; return r === true || r == null ? '' : (r || 'Non'); }
    function actsHtml() {
      if (ro) return '';
      if (single) return '<div class="op-look__acts" role="group" aria-label="Rang"><button type="button" data-rank="-1" aria-label="Avancer d\'un rang">← Avant</button><button type="button" data-rank="1" aria-label="Reculer d\'un rang">Après →</button></div>';
      return '<div class="op-look__acts" role="group" aria-label="Destination">' +
        zones.map(function (z) { return '<button type="button" data-to="' + z.key + '">' + (z.button || z.tag) + '</button>'; }).join('') + '</div>';
    }
    function wrap(entry) {
      var card = entry.card || entry, it = el('<div class="op-look__item' + (entry.text ? ' op-look__item--fx' : '') + '" tabindex="0"><span class="op-look__pos"></span>' + actsHtml() + '</div>');
      card.classList.remove('is-facedown', 'is-rested', 'fx-select', 'fx-answer');
      if (!opts.move) { card.removeAttribute('style'); card.removeAttribute('tabindex'); }
      it.insertBefore(card, it.querySelector('.op-look__acts'));
      if (entry.id) it.dataset.fx = entry.id;
      if (entry.text) it.insertBefore(el('<p class="op-look__fx">' + (entry.tag ? '<span class="op-kw">' + entry.tag + '</span> ' : '') + entry.text + '</p>'), it.querySelector('.op-look__acts'));
      var reasons = [];
      keys.forEach(function (k) {
        var w = why(card, k); if (!w) return;
        it.dataset['no_' + k] = w;
        var b = it.querySelector('[data-to="' + k + '"]'); if (b) { b.disabled = true; b.title = w; }
        reasons.push((Z[k].button || Z[k].tag) + ' : ' + w);
      });
      if (reasons.length) it.appendChild(el('<span class="op-look__why">' + reasons.join(' · ') + '</span>'));
      return it;
    }
    function zoneOf(it) { return it.closest('.op-look__zone').dataset.zone; }
    function list(k) { return [].slice.call(rows[k].querySelectorAll(':scope > .op-look__item')); }
    function counts() { var c = {}; keys.forEach(function (k) { c[k] = list(k).length; }); return c; }
    function problem() {
      if (ro) return '';
      var c = counts();
      for (var i = 0; i < zones.length; i++) {
        var z = zones[i];
        if (c[z.key] < z.min) return z.tag + ' : encore ' + (z.min - c[z.key]);
        if (c[z.key] > z.max) return z.tag + ' : ' + (c[z.key] - z.max) + ' de trop';
      }
      var v = opts.valid ? opts.valid(c) : true;
      return v === true || v == null ? '' : v;
    }
    function sync() {
      keys.forEach(function (k) {
        list(k).forEach(function (it, i) {
          it.querySelector('.op-look__pos').textContent = i + 1;
          it.querySelectorAll('[data-to]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.to === k ? 'true' : 'false'); });
          var fx = it.querySelector('.op-look__fx');
          it.setAttribute('aria-label', nameOf(it.querySelector('.op-card')) + (fx ? ' — ' + fx.textContent : '') + ' — ' + Z[k].tag + (Z[k].ranked ? ', rang ' + (i + 1) : ''));
        });
        var cnt = veil.querySelector('[data-count="' + k + '"]');
        if (cnt) { var n = list(k).length, z = Z[k]; cnt.textContent = n + ' / ' + z.max; cnt.classList.toggle('is-full', n >= z.max && z.min < z.max); }
      });
      var p = problem(), sum = veil.querySelector('[data-look="summary"]');
      sum.textContent = ro ? (items.length + ' carte' + (items.length > 1 ? 's' : '')) : p || (single ? list(keys[0]).length + ' à ranger' : zones.map(function (z) { return (z.button || z.tag) + ' ' + list(z.key).length; }).join(' · '));
      sum.classList.toggle('is-missing', !!p);
      var ok = veil.querySelector('[data-act="ok"]'); if (ok) ok.disabled = !!p;
    }
    function canGo(it, k) {
      if (it.dataset['no_' + k]) return false;
      return zoneOf(it) === k || list(k).length < Z[k].max;
    }
    function refuse(it, k) {
      var msg = it.dataset['no_' + k] ? 'Cette carte ne peut pas aller là : ' + it.dataset['no_' + k] + '.'
        : (Z[k].tag + ' n\'en prend que ' + Z[k].max + ' : renvoyez d\'abord une carte ailleurs.');
      return A.refuse(it.querySelector('.op-card'), msg, veil.querySelector('.op-modal'));
    }
    function send(it, k, before) {
      if (!canGo(it, k)) return refuse(it, k);
      return A.move(it, rows[k], { before: before || null }).then(function () { sync(); it.focus(); });
    }
    function rank(it, d) {
      var sib = d < 0 ? it.previousElementSibling : it.nextElementSibling;
      if (sib) return send(it, zoneOf(it), d < 0 ? sib : sib.nextElementSibling);
    }

    /* --- ouverture : les cartes sortent de leur pile (ou viennent de la main), dans l'ordre ----------- */
    var initial = [];
    var src = opts.entries || opts.cards || [];
    var ready = A.batch(src.map(wrap), function (it, i) {
      items.push(it); initial.push(it);
      var card = it.querySelector('.op-card');
      if (opts.move) {   // la carte est encore à sa place (la main) : elle voyage de là jusqu'à la fenêtre
        var r = card.getBoundingClientRect();
        rows[start].appendChild(it);
        var r2 = card.getBoundingClientRect();
        it.style.setProperty('--op-from-x', (r.left + r.width / 2 - r2.left - r2.width / 2) + 'px');
        it.style.setProperty('--op-from-y', (r.top + r.height / 2 - r2.top - r2.height / 2) + 'px');
        it.style.setProperty('--op-from-s', (r.height / (r2.height || 1)).toFixed(3));
        it.style.setProperty('--op-from-r', '0deg'); it.style.setProperty('--i-anim', i);
        return A.play(it, 'op-anim-move', A.t(it, '--op-t-move') + A.t(it, '--op-stagger', i)).then(function () {
          ['--op-from-x', '--op-from-y', '--op-from-s', '--op-from-r', '--i-anim'].forEach(function (p) { it.style.removeProperty(p); });
        });
      }
      return opts.from ? A.enter(it, opts.from, rows[start], { index: i }) : Promise.resolve(rows[start].appendChild(it));
    }).then(sync);

    /* --- boutons ------------------------------------------------------------------------------- */
    veil.addEventListener('click', function (e) {
      var b = e.target.closest('[data-to]');
      if (b && !b.disabled && b.getAttribute('aria-pressed') !== 'true') { send(b.closest('.op-look__item'), b.dataset.to); return; }
      var r = e.target.closest('[data-rank]');
      if (r) rank(r.closest('.op-look__item'), +r.dataset.rank);
    });

    /* --- clavier --------------------------------------------------------------------------------- */
    veil.addEventListener('keydown', function (e) {
      var it = e.target.closest && e.target.closest('.op-look__item');
      if (!it || ro) return;
      var k = zoneOf(it), idx = keys.indexOf(k);
      var letter = e.key.length === 1 && !e.altKey && !e.ctrlKey && keys.filter(function (kk) { return (Z[kk].button || Z[kk].tag).charAt(0).toLowerCase() === e.key.toLowerCase(); })[0];
      if (letter && !single) { e.preventDefault(); if (letter !== k) send(it, letter); }
      else if (e.key === 'ArrowUp' && !e.altKey && !single) { e.preventDefault(); if (idx > 0) send(it, keys[idx - 1]); }
      else if (e.key === 'ArrowDown' && !e.altKey && !single) { e.preventDefault(); if (idx < keys.length - 1) send(it, keys[idx + 1]); }
      else if (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) { e.preventDefault(); rank(it, e.key === 'ArrowLeft' ? -1 : 1); }
    });

    /* --- glisser : une case à l'autre, ou un autre rang ------------------------------------------- */
    var drag = null;
    look.addEventListener('pointerdown', function (e) {
      var it = e.target.closest('.op-look__item');
      if (ro || !it || e.button !== 0 || e.target.closest('button') || drag) return;
      e.preventDefault();
      drag = { it: it, x0: e.clientX, y0: e.clientY, live: false, id: e.pointerId };
      document.addEventListener('pointermove', onMove); document.addEventListener('pointerup', onUp);
    });
    function onMove(e) {
      if (!drag || e.pointerId !== drag.id) return;
      var it = drag.it;
      if (!drag.live) {
        if (Math.hypot(e.clientX - drag.x0, e.clientY - drag.y0) < 6) return;
        drag.live = true;
        var r = it.getBoundingClientRect();
        drag.dx = e.clientX - (r.left + r.width / 2); drag.dy = e.clientY - (r.top + r.height / 2);
        drag.gap = el('<div class="op-look__gap" aria-hidden="true"></div>');
        if (it.classList.contains('op-look__item--fx')) drag.gap.classList.add('op-look__gap--fx');
        drag.home = { row: it.parentElement, next: it.nextSibling };
        it.parentElement.insertBefore(drag.gap, it);
        it.style.width = r.width + 'px';
        it.classList.add('is-lifted');
        look.classList.add('is-dragging');
        keys.forEach(function (k) { var zn = rows[k].parentElement, ok = canGo(it, k); zn.classList.toggle('is-target', ok); zn.classList.toggle('is-closed', !ok); });
      }
      var vx = e.clientX - (drag.lx == null ? e.clientX : drag.lx); drag.lx = e.clientX;
      drag.tilt = Math.max(-8, Math.min(8, (drag.tilt || 0) * .7 + vx * .6));
      it.style.left = (e.clientX - drag.dx) + 'px'; it.style.top = (e.clientY - drag.dy) + 'px'; it.style.setProperty('--drag-r', drag.tilt.toFixed(1) + 'deg');
      var hit = document.elementFromPoint(e.clientX, e.clientY), zn = hit && hit.closest && hit.closest('.op-look__zone');
      if (zn && !zn.classList.contains('is-target')) zn = null;
      look.querySelectorAll('.op-look__zone.is-over').forEach(function (z) { if (z !== zn) z.classList.remove('is-over'); });
      if (!zn) return;
      zn.classList.add('is-over');
      var row = zn.querySelector('.op-look__row');
      var sibs = [].slice.call(row.querySelectorAll(':scope > .op-look__item')).filter(function (x) { return x !== it; });
      var idx = sibs.length;
      for (var i = 0; i < sibs.length; i++) {
        var rr = sibs[i].getBoundingClientRect();
        // rangées qui passent à la ligne : on vise la ligne d'abord, puis la moitié de la carte
        if (e.clientY < rr.top) { idx = i; break; }
        if (e.clientY <= rr.bottom && e.clientX < rr.left + rr.width / 2) { idx = i; break; }
      }
      var before = sibs[idx] || null;
      if (drag.gap.parentElement !== row || drag.gap.nextElementSibling !== before) row.insertBefore(drag.gap, before);
    }
    function onUp(e) {
      if (!drag || e.pointerId !== drag.id) return;
      document.removeEventListener('pointermove', onMove); document.removeEventListener('pointerup', onUp);
      var d = drag; drag = null;
      if (!d.live) return;
      var it = d.it, over = look.querySelector('.op-look__zone.is-over');
      look.classList.remove('is-dragging');
      look.querySelectorAll('.op-look__zone').forEach(function (z) { z.classList.remove('is-target', 'is-closed', 'is-over'); });
      // la carte part EXACTEMENT d'où on la lâche (même passage de relais que le plateau : op-dragged)
      var r = it.getBoundingClientRect();
      it.classList.remove('is-lifted'); it.style.removeProperty('--drag-r');
      it.classList.add('op-dragged'); it.style.position = 'fixed'; it.style.margin = '0'; it.style.zIndex = '95';
      it.style.left = r.left + 'px'; it.style.top = r.top + 'px'; it.style.width = r.width + 'px';
      var row = over ? d.gap.parentElement : d.home.row, before = over ? d.gap : (d.home.next && d.home.next.parentNode === row ? d.home.next : d.gap);
      A.move(it, row, { before: before, after: function () { d.gap.remove(); } }).then(function () { it.style.width = ''; sync(); });
    }

    /* --- valider / remettre / fermer ---------------------------------------------------------------- */
    return ready.then(function () {
      var first = items[0]; if (first && !ro) first.focus(); else { var b = veil.querySelector('[data-act]'); if (b) b.focus(); }
      return new Promise(function (resolve) {
        var rs = veil.querySelector('[data-look="reset"]');
        if (rs) rs.addEventListener('click', function () {
          A.batch(initial.slice(), function (it, i) { return A.move(it, rows[start], { index: i }); }).then(sync);
        });
        var done = false;
        function finish(key) {
          if (done) return;
          if (key === 'ok' && problem()) { var ok = veil.querySelector('[data-act="ok"]'); A.refuse(ok, problem(), veil.querySelector('.op-modal')); return; }
          done = true;
          var out = {}; keys.forEach(function (k) { out[k] = list(k); });
          resolve({ zones: out, hand: out.hand || [], top: out.top || [], bottom: out.bottom || [], action: key, veil: veil,
            close: function () { return A.play(veil, 'op-look-out', 160, true).then(function () { veil.remove(); }); } });
        }
        veil.addEventListener('click', function (e) { var b = e.target.closest('[data-act]'); if (b && !b.disabled) finish(b.dataset.act); });
        veil.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' && !(e.target.closest && e.target.closest('button'))) { e.preventDefault(); finish(actions[0].key); }
          else if (e.key === 'Escape' && ro && actions.some(function (a) { return a.key === 'close'; })) { e.preventDefault(); finish('close'); }
          else if (e.key.length === 1 && !e.altKey && !e.ctrlKey && !(ro ? false : e.target.closest && e.target.closest('.op-look__item'))) {
            var a = actions.filter(function (x) { return x.kbd && x.kbd.length === 1 && x.kbd.toLowerCase() === e.key.toLowerCase(); })[0];
            if (a) { e.preventDefault(); finish(a.key); }
          }
        });
      });
    });
  }

  global.OpLook = { open: open };
})(window);
