/*
 * cp-play.js — jouer une carte de la main, par deux chemins qui aboutissent au même coup :
 *
 *   M · le MENU D'ACTIONS   clic droit sur la carte (ou Menu / Maj + F10 au clavier) : un menu s'ouvre au-dessus d'elle,
 *                           avec ses actions et leur prix ; une action impossible reste visible, éteinte, avec sa raison.
 *   D · le GLISSER-DÉPOSER  clic gauche maintenu, la carte se lève et suit le pointeur ; ses destinations se tracent en
 *                           pointillé selon son type ; lâchée sur l'une d'elles, elle y va d'UN SEUL TRAJET depuis le
 *                           point de lâcher ; lâchée ailleurs (ou refusée), elle revient à sa place.
 *
 * IMPLÉMENTATION DE RÉFÉRENCE (épreuve). Le front ne calcule aucune légalité : `offer(carte)` est le point de
 * branchement sur l'offre du moteur (l'épreuve la remplit à la main). `act(carte, action, destination, depuis)` joue
 * le coup — c'est le lecteur de pas qui l'anime (cp-anim.js). Les deux chemins appellent le même `act` et écrivent la
 * même ligne de journal.
 *
 *   CpPlay.bind(plateau, { offer, act, detail, enabled })
 *   offer(carte) → { actions: [{ key, label, cost, ok: true | 'raison', needs }], dests: [{ key, el, kind, label, ok, action }] }
 *       kind : 'slot' (un emplacement neuf dans une zone) · 'card' (une carte qui reçoit : Gear) · 'center' (le centre
 *       de la table : Program) · 'zone' (une zone entière : Eddies, pour vendre)
 *   CpPlay.choose(candidats, { prompt }) → Promise<élément | null>   (une cible, après coup : Gear par le menu, Program ciblé)
 *   CpPlay.demo                                                       (l'épreuve rejoue les deux gestes avec un pointeur)
 */
(function (global) {
  'use strict';
  var A = global.CpAnim, $ = A.$, $$ = A.$$, frag = A.frag;
  var G = null, H = null, menu = null, drag = null;

  function cardIn(hc) { return hc.querySelector('.cp-card'); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  /* ================================================================== M · le menu d'actions */
  function closeMenu(now) {
    if (!menu) return Promise.resolve();
    var m = menu; menu = null;
    m.src.classList.remove('is-menu');
    if (now) { m.el.remove(); return Promise.resolve(); }
    return A.anim(m.el, [{ opacity: 1 }, { opacity: 0 }], A.t(G, '--ca-t-mark') * .6).then(function () { m.el.remove(); });
  }
  function openMenu(hc, focusFirst) {
    closeMenu(true);
    var c = cardIn(hc), o = H.offer(c), L = A.layer(G), r = c.getBoundingClientRect();
    var name = c.getAttribute('aria-label') || c.dataset.card;
    var el = frag('<div class="cp-menu" role="menu" aria-label="Actions : ' + esc(name) + '"><p class="cp-menu__t">' + esc(name) + '</p></div>');
    o.actions.forEach(function (a) {
      var off = a.ok !== true;
      var b = frag('<button type="button" class="cp-menu__item" role="menuitem" data-act="' + a.key + '"' + (off ? ' aria-disabled="true"' : '') + '>'
        + '<span class="cp-menu__l">' + esc(a.label) + (off ? '<small>' + esc(a.ok) + '</small>' : '') + '</span>'
        + (a.cost != null ? '<span class="cp-menu__cost' + (a.cost < 0 ? ' is-gain' : '') + '">' + (a.cost < 0 ? '+' + (-a.cost) : a.cost) + ' €$</span>' : '') + '</button>');
      b._act = a;
      b.addEventListener('click', function (e) { e.stopPropagation(); pickMenu(hc, a, b); });
      el.appendChild(b);
    });
    L.appendChild(el);
    var h = el.offsetHeight, w = el.offsetWidth;
    el.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left + r.width / 2 - w / 2)) + 'px';
    /* la carte se lève (--lift : 40 px de scène) quand son menu s'ouvre ; si le pointeur la survole, c'est déjà fait */
    var fit = c.closest('.cp-fit'), k = fit ? (parseFloat(getComputedStyle(fit).getPropertyValue('--k')) || 1) : 1, lifted = hc.matches(':hover');
    el.style.top = Math.max(8, r.top - (lifted ? 0 : 40 * k) - h - 10) + 'px';
    hc.classList.add('is-menu');
    menu = { el: el, src: hc };
    var items = $$('.cp-menu__item', el);
    el.addEventListener('keydown', function (e) {
      var i = items.indexOf(document.activeElement);
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); items[(i + (e.key === 'ArrowDown' ? 1 : items.length - 1)) % items.length].focus(); }
      else if (e.key === 'Escape') { e.preventDefault(); closeMenu().then(function () { c.focus({ preventScroll: true }); }); }
      else if (e.key === 'Tab') { e.preventDefault(); }
    });
    var p = A.anim(el, [{ opacity: 0, translate: '0 6px' }, { opacity: 1, translate: '0 0' }], A.t(G, '--ca-t-mark'));
    if (focusFirst !== false) (items.filter(function (b) { return !b.hasAttribute('aria-disabled'); })[0] || items[0]).focus({ preventScroll: true });
    return p.then(function () { return el; });
  }
  function pickMenu(hc, a, btn) {
    if (a.ok !== true) return A.shake(btn);   /* éteinte : elle dit déjà pourquoi ; un clic la secoue, rien ne part */
    var c = cardIn(hc);
    return closeMenu().then(function () { return H.act(c, a.key, null, null, 'menu'); });
  }

  /* ================================================================== D · le glisser-déposer */
  var THRESHOLD = 6;
  function marks(o, c) {
    /* les destinations prennent la forme de la pièce qui va s'y poser : silhouette de carte en pointillé, ou la
       carte qui reçoit (Gear) entourée du même pointillé ; l'aire « centre » est une silhouette au milieu de la table */
    return o.dests.map(function (d) {
      var hit = d.el, sil = null;
      if (d.kind === 'slot') { sil = frag('<div class="cp-spot cp-drop" aria-hidden="true"><span class="cp-drop__sil"></span></div>'); d.el.appendChild(sil); hit = sil; }
      else if (d.kind === 'center') {
        var rc = A.center(c); sil = frag('<div class="cp-drop cp-drop--center" aria-hidden="true"></div>'); A.layer(G).appendChild(sil);
        Object.assign(sil.style, { left: rc.left + 'px', top: rc.top + 'px', width: rc.width + 'px', height: rc.height + 'px' }); hit = sil;
      }
      else d.el.classList.add('cp-drop-target');
      if (d.ok !== true) (sil || d.el).classList.add('is-short');
      return { d: d, hit: hit, sil: sil };
    });
  }
  function unmark(ms) { ms.forEach(function (m) { if (m.sil) m.sil.remove(); m.d.el.classList.remove('cp-drop-target', 'is-short', 'is-over'); }); }
  function label(m, on) {
    if (drag.tag) { drag.tag.remove(); drag.tag = null; }
    $$('.is-over', G).concat($$('.cp-drop--center.is-over')).forEach(function (x) { x.classList.remove('is-over'); });
    if (!on || !m) return;
    (m.sil || m.d.el).classList.add('is-over');
    var r = m.hit.getBoundingClientRect(), t = frag('<span class="cp-drop__tag' + (m.d.ok !== true ? ' is-short' : '') + '">' + esc(m.d.ok === true ? m.d.label : m.d.ok) + '</span>');
    A.layer(G).appendChild(t); t.style.left = (r.left + r.width / 2) + 'px';
    /* au bord de la destination, jamais sous la carte tenue : dessous, ou dans le haut de la zone quand il n'y a plus de place */
    var gb = G.getBoundingClientRect().bottom;
    t.style.top = (m.d.kind === 'zone' ? r.top - 34 : r.bottom + 40 > gb ? r.top + 10 : r.bottom + 8) + 'px';
    drag.tag = t;
  }
  function hitAt(x, y) {
    /* les cartes qui reçoivent et le centre d'abord, les zones entières ensuite */
    var order = { card: 0, center: 0, slot: 1, zone: 2 }, best = null;
    drag.marks.forEach(function (m) {
      var r = m.hit.getBoundingClientRect();
      if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom && (!best || order[m.d.kind] < order[best.d.kind])) best = m;
    });
    return best;
  }
  function start(hc, x, y) {
    closeMenu(true);
    var c = cardIn(hc), r = c.getBoundingClientRect(), o = H.offer(c);
    var g = A.ghost(c, r, G); g.classList.add('ca-drag');
    hc.classList.add('is-hollow');   /* le creux reste au même rang dans la main */
    drag = { hc: hc, c: c, g: g, r: r, dx: x - r.left, dy: y - r.top, lx: x, tilt: 0, marks: marks(o, c), over: null, tag: null };
    G.classList.add('is-dragging');
    A.anim(g, [{ scale: '1' }, { scale: '1.06' }], 120, { fill: 'forwards' });
    return drag;
  }
  function moveTo(x, y) {
    if (!drag) return;
    var v = x - drag.lx; drag.lx = x; drag.tilt = Math.max(-8, Math.min(8, drag.tilt * .7 + v * .6));
    drag.g.style.left = (x - drag.dx) + 'px'; drag.g.style.top = (y - drag.dy) + 'px'; drag.g.style.rotate = drag.tilt.toFixed(1) + 'deg';
    var m = hitAt(x, y);
    if (m !== drag.over) { drag.over = m; label(m, !!m); }
  }
  function back(d) {
    var r1 = d.c.getBoundingClientRect(), r0 = d.g.getBoundingClientRect();
    d.g.style.rotate = '0deg';
    return A.anim(d.g, [{ translate: '0 0', scale: '1.06' }, { translate: (r1.left - r0.left) + 'px ' + (r1.top - r0.top) + 'px', scale: '1' }], A.t(G, '--ca-t-move'), { fill: 'forwards' })
      .then(function () { d.g.remove(); d.hc.classList.remove('is-hollow'); });
  }
  function drop() {
    if (!drag) return Promise.resolve();
    var d = drag, m = d.over; drag = null;
    G.classList.remove('is-dragging'); if (d.tag) d.tag.remove(); unmark(d.marks);
    if (!m) return back(d);
    if (m.d.ok !== true) return back(d).then(function () { return A.refuse(d.c, esc(m.d.ok)); });
    /* UN SEUL TRAJET : la carte part d'où la main l'a laissée ; le fantôme du glisser est le point de départ */
    d.g.style.rotate = '0deg'; d.g.getAnimations().forEach(function (a) { a.cancel(); });
    d.hc.classList.remove('is-hollow');
    var played = Promise.resolve(H.act(d.c, m.d.action || 'play', m.d, d.g, 'drag'));
    /* le coup a mesuré son départ sur le fantôme : il s'efface (il garde sa place, mesurable, jusqu'à la fin du coup) */
    d.g.style.visibility = 'hidden';
    return played.then(function () { d.g.remove(); }, function (e) { d.g.remove(); throw e; });
  }
  function cancel() { if (!drag) return; var d = drag; drag = null; G.classList.remove('is-dragging'); if (d.tag) d.tag.remove(); unmark(d.marks); back(d); }

  /* ================================================================== choisir une cible, après coup */
  function choose(cands, o) {
    o = o || {};
    cands = cands.filter(Boolean);
    return A.offer(cands).then(function () {
      return new Promise(function (res) {
        function done(el) { G.removeEventListener('click', onClick, true); document.removeEventListener('keydown', onKey, true); A.clearOffer(G); res(el); }
        function onClick(e) { var hit = cands.filter(function (c) { return c.contains(e.target); })[0]; if (hit) { e.stopPropagation(); e.preventDefault(); A.pick(hit, cands).then(function () { done(hit); }); } }
        function onKey(e) { if (e.key === 'Escape') { e.preventDefault(); done(null); } }
        G.addEventListener('click', onClick, true); document.addEventListener('keydown', onKey, true);
        if (o.auto) setTimeout(function () { A.pick(o.auto, cands).then(function () { done(o.auto); }); }, o.delay || 700);
      });
    });
  }

  /* ================================================================== branchement */
  function bind(game, hooks) {
    G = game; H = hooks;
    var pend = null;
    game.addEventListener('contextmenu', function (e) {
      var hc = e.target.closest('.cp-hand[data-k="p1-hand"] .cp-hcard, [data-k="p1-hand"] .cp-hcard');
      if (!hc || (H.enabled && !H.enabled())) return;
      e.preventDefault(); openMenu(hc);
    });
    game.addEventListener('keydown', function (e) {
      var hc = e.target.closest && e.target.closest('[data-k="p1-hand"] .cp-hcard');
      if (!hc || (H.enabled && !H.enabled())) return;
      if (e.key === 'ContextMenu' || (e.key === 'F10' && e.shiftKey) || e.key === 'Enter') { e.preventDefault(); openMenu(hc); }
    });
    game.addEventListener('pointerdown', function (e) {
      if (e.button !== 0) return;
      var hc = e.target.closest('[data-k="p1-hand"] .cp-hcard');
      if (!hc || (H.enabled && !H.enabled())) return;
      e.preventDefault();   /* ni sélection de texte, ni glisser natif de l'image */
      pend = { hc: hc, x: e.clientX, y: e.clientY, id: e.pointerId };
    });
    document.addEventListener('pointermove', function (e) {
      if (pend && !drag && Math.hypot(e.clientX - pend.x, e.clientY - pend.y) > THRESHOLD) { start(pend.hc, pend.x, pend.y); }
      if (drag) { e.preventDefault(); moveTo(e.clientX, e.clientY); }
    });
    document.addEventListener('pointerup', function () { pend = null; if (drag) drop(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { if (drag) cancel(); else if (menu) closeMenu(); } });
    document.addEventListener('pointerdown', function (e) { if (menu && !menu.el.contains(e.target)) closeMenu(); }, true);
    window.addEventListener('scroll', function () { if (menu) closeMenu(true); }, { passive: true });
  }

  /* ================================================================== l'épreuve : les deux gestes, rejoués avec un pointeur */
  var ptr = null;
  function pointer() {
    if (ptr && ptr.isConnected) return ptr;
    ptr = frag('<span class="ca-pointer" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 2 L3 19 L8 14.5 L11.5 22 L14.5 20.6 L11 13.3 L17.5 13.3 Z"/></svg></span>');
    A.layer(G).appendChild(ptr); return ptr;
  }
  function centerOf(el) { var r = el.getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; }
  function glide(to, ms, each) {
    var p = pointer(), x0 = parseFloat(p.style.left) || to.x - 160, y0 = parseFloat(p.style.top) || to.y + 120, n = Math.max(2, Math.round(ms / 16)), i = 0;
    var dur = A.t(G, '--ca-t-move', ms / 340);
    if (!dur) { p.style.left = to.x + 'px'; p.style.top = to.y + 'px'; if (each) each(to.x, to.y); return Promise.resolve(); }
    return new Promise(function (res) {
      var t0 = performance.now();
      (function step(now) {
        var k = Math.min(1, (now - t0) / dur), e = k < .5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2;
        var x = x0 + (to.x - x0) * e, y = y0 + (to.y - y0) * e;
        p.style.left = x + 'px'; p.style.top = y + 'px'; if (each) each(x, y);
        if (k < 1) requestAnimationFrame(step); else res();
      })(t0);
    });
  }
  function press(kind) {
    var p = pointer(), r = frag('<span class="ca-press' + (kind === 'right' ? ' ca-press--right' : '') + '"></span>');
    p.appendChild(r); return A.anim(r, [{ scale: '.3', opacity: 1 }, { scale: '1.6', opacity: 0 }], Math.max(1, A.t(G, '--ca-t-mark') * 1.4)).then(function () { r.remove(); });
  }
  var demo = {
    pointer: pointer, glide: glide, press: press,
    hide: function () { if (ptr) { ptr.remove(); ptr = null; } },
    /* clic droit sur la carte, le menu s'ouvre ; le pointeur va sur l'action, clic */
    menu: function (hc, key) {
      var c = cardIn(hc);
      return glide(centerOf(c), 520).then(function () { return press('right'); }).then(function () { return openMenu(hc, false); })
        .then(function (el) { return A.wait(A.hold(G, null, .5)).then(function () { return el; }); })
        .then(function (el) { var b = el.querySelector('[data-act="' + key + '"]'); return glide(centerOf(b), 380).then(function () { b.classList.add('is-hot'); return press(); }).then(function () { return A.wait(120); }).then(function () { return pickMenu(hc, b._act, b); }); });
    },
    /* clic gauche maintenu, la carte se lève, suit le pointeur jusqu'à la destination ; on lâche */
    drag: function (hc, destEl) {
      var c = cardIn(hc), a = centerOf(c);
      return glide(a, 520).then(function () { return press(); }).then(function () {
        start(hc, a.x, a.y);
        var b = typeof destEl === 'function' ? destEl() : destEl;
        var to = centerOf(b), mid = { x: (a.x + to.x) / 2 + 40, y: a.y - 90 };
        return glide(mid, 420, moveTo).then(function () { var b2 = typeof destEl === 'function' ? destEl() : destEl; to = centerOf(b2); return glide(to, 480, moveTo); });
      }).then(function () { return A.wait(A.hold(G, null, .7)); }).then(function () { return drop(); });
    }
  };

  global.CpPlay = { bind: bind, open: openMenu, close: closeMenu, choose: choose, start: start, moveTo: moveTo, drop: drop, cancel: cancel, demo: demo,
    dropSlot: function () { return $('.cp-drop .cp-drop__sil', G) || $('.cp-drop', G); }, dropCenter: function () { return $('.cp-drop--center'); } };
})(window);
