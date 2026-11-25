/*
 * op-anim.js — les quinze primitives d'animation d'Ink Panel, en promesses.
 *
 * IMPLÉMENTATION DE RÉFÉRENCE (épreuve) : elle montre comment op-anim.css se pilote.
 * En production, le lecteur de pas d'`advance` appelle ces fonctions dans l'ordre
 * des faits du pas ; chaque fonction rend une promesse résolue quand le DOM est
 * dans l'état d'après. Aucune ne décide d'un état de jeu (.agent/plateau.md).
 *
 * Toutes lisent le temps dans le CSS (--op-speed et les --op-t-*) : changer la
 * vitesse, ou passer en mouvement réduit, ne demande aucune ligne de JS.
 */
(function (global) {
  'use strict';

  /* ------------------------------------------------------------- le temps */
  function root(el) { return (el && el.closest && el.closest('.op-ink')) || document.querySelector('.op-ink') || document.documentElement; }
  function cssMs(el, name) {
    var v = getComputedStyle(root(el)).getPropertyValue(name).trim();
    if (!v) return 0;
    return v.endsWith('ms') ? parseFloat(v) : parseFloat(v) * 1000;
  }
  function speed(el) { return parseFloat(getComputedStyle(root(el)).getPropertyValue('--op-speed')) || 1; }
  function t(el, name, k) { return cssMs(el, name) * speed(el) * (k || 1); }
  /* Le facteur de HÂTE : 1 en temps normal, ~0 quand un pas est sauté (voir step()). Les attentes écrites
     en millisecondes par l'appelant (A.wait(900)) en tiennent compte comme les durées lues dans le CSS. */
  var hurryK = 1;
  function wait(ms) { return new Promise(function (r) { setTimeout(r, Math.max(0, ms * hurryK)); }); }

  /* Pose une classe, attend la fin de SON animation (pas celle d'un enfant), la retire.
     Garde-fou : un délai, au cas où l'animation est coupée (mouvement réduit, onglet caché). */
  function play(el, cls, fallbackMs, keep) {
    return new Promise(function (resolve) {
      var done = false;
      function finish() {
        if (done) return; done = true;
        el.removeEventListener('animationend', onEnd);
        if (!keep) el.classList.remove(cls);
        resolve(el);
      }
      function onEnd(e) { if (e.target === el) finish(); }
      el.addEventListener('animationend', onEnd);
      el.classList.remove(cls); void el.offsetWidth;      // rejouable
      el.classList.add(cls);
      setTimeout(finish, fallbackMs + 120 * hurryK);
    });
  }

  /* Le cadre et le panneau coupent ce qui dépasse ; ils s'ouvrent le temps d'un trajet (op-anim.css, `.op-anim-open`). */
  var openCount = new Map();
  function openBoard(el) {
    var boxes = [];
    for (var n = el; n && n !== document.body; n = n.parentElement) {
      if (n.classList && (n.classList.contains('op-bd') || n.classList.contains('op-side'))) boxes.push(n);
    }
    if (!boxes.length && el.closest && el.closest('.op-table')) boxes.push(el.closest('.op-table').querySelector('.op-bd'));
    boxes.forEach(function (b) { openCount.set(b, (openCount.get(b) || 0) + 1); b.classList.add('op-anim-open'); });
    return function () {
      boxes.forEach(function (b) { var c = (openCount.get(b) || 1) - 1; openCount.set(b, c); if (c <= 0) b.classList.remove('op-anim-open'); });
    };
  }

  function center(r) { return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; }
  function size(r) { return Math.max(r.width, r.height) || 1; }
  function angle(el) {
    var m = getComputedStyle(el).transform;
    if (!m || m === 'none') return 0;
    var v = m.match(/matrix\(([^)]+)\)/); if (!v) return 0;
    var p = v[1].split(',').map(parseFloat);
    return Math.atan2(p[1], p[0]) * 180 / Math.PI;
  }

  /* ------------------------------------------------- 1 · déplacement (FLIP) */
  /* el va dans `parent` (avant `before`). Il part de là où il était. */
  function move(el, parent, opts) {
    opts = opts || {};
    var first = el.getBoundingClientRect(), a0 = angle(el);
    /* Une carte qu'on vient de lâcher (op-dnd.js) est encore posée en `fixed` dans le calque : on la libère
       APRÈS l'avoir mesurée, le trajet part donc exactement d'où la main l'a laissée. */
    if (el.classList.contains('op-dragged')) {
      el.classList.remove('op-dragged');
      ['position', 'left', 'top', 'width', 'height', 'margin', 'zIndex'].forEach(function (p) { el.style[p] = ''; });
      el.style.removeProperty('--card-h'); a0 = 0;
    }
    if (opts.prepare) opts.prepare(el);                     // ex. retirer .is-facedown, poser .is-rested
    /* Un emplacement vide dessine sa silhouette en pointillé (::before, un élément de grille) : on la retire
       AVANT de mesurer l'arrivée, sinon la carte se pose sous elle puis saute à sa vraie place. */
    if (parent.classList && parent.classList.contains('op-slot')) parent.classList.remove('is-empty');
    parent.insertBefore(el, opts.before || null);
    if (opts.after) opts.after(el);
    var last = el.getBoundingClientRect(), a1 = angle(el);
    var c0 = center(first), c1 = center(last);
    el.style.setProperty('--op-from-x', (c0.x - c1.x) + 'px');
    el.style.setProperty('--op-from-y', (c0.y - c1.y) + 'px');
    el.style.setProperty('--op-from-s', (size(first) / size(last)).toFixed(3));
    el.style.setProperty('--op-from-r', ((a0 - a1) % 360) + 'deg');
    if (opts.index != null) el.style.setProperty('--i-anim', opts.index);
    var close = openBoard(el);
    return play(el, 'op-anim-move', t(el, '--op-t-move') + t(el, '--op-stagger', opts.index || 0)).then(function () {
      ['--op-from-x', '--op-from-y', '--op-from-s', '--op-from-r', '--i-anim'].forEach(function (p) { el.style.removeProperty(p); });
      close(); return el;
    });
  }

  /* D'une PILE (deck, deck DON!!, Vie, Trash) : l'élément est neuf, il naît sur la pile. */
  function enter(el, fromEl, parent, opts) {
    opts = opts || {};
    var first = fromEl.getBoundingClientRect();
    if (parent.classList && parent.classList.contains('op-slot')) parent.classList.remove('is-empty');
    parent.insertBefore(el, opts.before || null);
    var last = el.getBoundingClientRect(), a1 = angle(el), c0 = center(first), c1 = center(last);
    el.style.setProperty('--op-from-x', (c0.x - c1.x) + 'px');
    el.style.setProperty('--op-from-y', (c0.y - c1.y) + 'px');
    el.style.setProperty('--op-from-s', (size(first) / size(last)).toFixed(3));
    el.style.setProperty('--op-from-r', (-a1) + 'deg');
    if (opts.index != null) el.style.setProperty('--i-anim', opts.index);
    var close = openBoard(parent);
    return play(el, 'op-anim-move', t(el, '--op-t-move') + t(el, '--op-stagger', opts.index || 0)).then(function () {
      ['--op-from-x', '--op-from-y', '--op-from-s', '--op-from-r', '--i-anim'].forEach(function (p) { el.style.removeProperty(p); });
      close(); return el;
    });
  }

  /* Vers une PILE : l'élément voyage, puis disparaît ; le compteur bat. */
  function leave(el, toEl, opts) {
    opts = opts || {};
    var a = el.getBoundingClientRect(), b = toEl.getBoundingClientRect(), c0 = center(a), c1 = center(b);
    el.style.setProperty('--op-to-x', (c1.x - c0.x) + 'px');
    el.style.setProperty('--op-to-y', (c1.y - c0.y) + 'px');
    // vers une ZONE (une main, un conteneur) plutôt qu'une pile ou une carte : on garde la taille de la carte
    var k = size(b) / size(a); if (k > 1.6 || k < .4) k = 1;
    el.style.setProperty('--op-to-s', k.toFixed(3));
    if (opts.index != null) el.style.setProperty('--i-anim', opts.index);
    var close = openBoard(el);
    return play(el, 'op-anim-leave', t(el, '--op-t-move') + t(el, '--op-stagger', opts.index || 0), true).then(function () {
      el.remove(); close();
      if (opts.counter) count(opts.counter, opts.count != null ? opts.count : (parseInt(opts.counter.textContent, 10) || 0) + 1);
      if (opts.open && toEl.classList) toEl.classList.remove('is-empty');
    });
  }

  /* ----------------------------------------------------------------- 2 · lot */
  function batch(items, fn) {
    return Promise.all(items.map(function (it, i) { return fn(it, i); }));
  }

  /* --------------------------------------------------- 3 · épuiser / redresser */
  function rest(els, on) {
    els = [].concat(els);
    els.forEach(function (el, i) { el.style.setProperty('--i-anim', i); el.classList.toggle('is-rested', on !== false); });
    return wait(t(els[0], '--op-t-turn') + t(els[0], '--op-stagger', els.length - 1)).then(function () {
      els.forEach(function (el) { el.style.removeProperty('--i-anim'); });
    });
  }

  /* -------------------------------------------------------------- 4 · retourner */
  function flip(el, faceDown) {
    var half = t(el, '--op-t-flip') / 2;
    return play(el, 'op-anim-flip-out', half, true).then(function () {
      el.classList.remove('op-anim-flip-out');
      el.classList.toggle('is-facedown', !!faceDown);
      return play(el, 'op-anim-flip-in', half);
    });
  }

  /* --------------------------------------------------------------- 5 · mélanger */
  function shuffle(pile) {
    pile.classList.add('op-anim-shuffle');
    for (var i = 0; i < 3; i++) { var c = document.createElement('span'); c.className = 'op-anim-shuffle__card'; c.setAttribute('aria-hidden', 'true'); pile.appendChild(c); }
    return wait(160 * 6 * speed(pile) + 60).then(function () {
      pile.querySelectorAll('.op-anim-shuffle__card').forEach(function (c) { c.remove(); });
      pile.classList.remove('op-anim-shuffle');
    });
  }

  /* ------------------------------------------- 6 bis · REPLI : vitrine au centre */
  /* Sans panneau seulement (fenêtre étroite) : la carte va dans une vitrine posée sur le plateau. */
  function show(card, board, caption) {
    var sc = document.createElement('div');
    sc.className = 'op-showcase';
    board.appendChild(sc);
    var slot = document.createElement('div'); slot.style.position = 'relative';
    sc.appendChild(slot);
    if (caption) { var cap = document.createElement('div'); cap.className = 'op-showcase__cap'; cap.innerHTML = caption; sc.appendChild(cap); }
    return move(card, slot).then(function () { return wait(t(card, '--op-t-hold')); })
      .then(function () { return { showcase: sc, card: card, done: function () { return play(sc, 'is-leaving', t(sc, '--op-t-tick'), true).then(function () { sc.remove(); }); } }; });
  }


  /* --------------------------------------------- 6 · montrer, dans le PANNEAU */
  function esc(s) { return String(s == null ? '' : s); }
  /* Réécrit la section « En jeu » du panneau. info : { tag, hint, name, num, calc, text, k (DON!! dessous, 0-3),
     dontab (HTML de la languette) }. Rend l'emplacement de carte, vide, où poser une carte. */
  function panel(sec, info) {
    info = info || {};
    var k = Math.min(info.k || 0, 3), dons = '';
    for (var i = k; i >= 1; i--) dons += '<span class="op-side__don" style="--i:' + i + '" aria-hidden="true"></span>';
    sec.innerHTML =
      '<div class="op-side__head"><span class="op-side__tag">' + esc(info.tag || 'En jeu') + '</span><span class="op-side__hint">' + esc(info.hint) + '</span></div>' +
      '<div class="op-side__card"><div class="op-side__stack" style="--k:' + k + '">' + dons + '<span class="op-anim-slot"></span>' +
        (info.dontab ? '<span class="op-side__dontab">' + info.dontab + '</span>' : '') + '</div></div>' +
      (info.name ? '<div class="op-side__name"><strong>' + esc(info.name) + '</strong><span>' + esc(info.num) + '</span></div>' : '') +
      (info.calc ? '<p class="op-side__calc">' + info.calc + '</p>' : '') +
      (info.text ? '<p class="op-side__text">' + info.text + '</p>' : '');
    var slot = sec.querySelector('.op-anim-slot');
    if (info.card) slot.replaceWith(info.card);
    play(sec, 'op-anim-swap', t(sec, '--op-t-badge') + 80 * speed(sec));
    return info.card ? null : slot;
  }
  /* La carte VOYAGE jusqu'au panneau (main, Vie, main adverse…), y tient, puis la promesse rend
     { card, slot } : à l'appelant de l'envoyer vers sa destination (leave, move). */
  function present(card, sec, info) {
    var slot = panel(sec, info);
    var holder = slot.parentNode;
    return move(card, holder, { before: slot, prepare: info && info.prepare }).then(function () {
      slot.remove(); return wait(t(card, '--op-t-hold'));
    }).then(function () { return card; });
  }
  /* Le journal : une ligne par geste, le coup en cours en bas. Il garde TOUTE la partie et défile.
     Calé en bas tant que le joueur ne l'a pas remonté ; remonté, il ne bouge plus sous ses yeux et le
     bouton « ↓ N nouveaux » compte ce qui est arrivé depuis (un clic, ou Fin, ramène en bas). */
  var LOG_KEEP = 500;   // au-delà, les plus anciennes lignes tombent (une partie en fait rarement 200)
  function logAtBottom(list) { return list.scrollHeight - list.scrollTop - list.clientHeight < 8; }
  function logInit(list) {
    if (list._opLog) return list._opLog;
    var st = list._opLog = { unread: 0, jump: null, stuck: true };
    var host = list.parentElement;
    st.jump = document.createElement('button');
    st.jump.type = 'button'; st.jump.className = 'op-log__jump'; st.jump.hidden = true;
    host.appendChild(st.jump);
    function sync() {
      list.classList.toggle('is-scrolled', list.scrollTop > 2);
      st.stuck = logAtBottom(list);
      if (st.stuck) { st.unread = 0; st.jump.hidden = true; }
    }
    st.toBottom = function (instant) {
      list.style.scrollBehavior = instant ? 'auto' : '';
      list.scrollTop = list.scrollHeight;
      list.style.scrollBehavior = '';
      st.unread = 0; st.jump.hidden = true; st.stuck = true;
      list.classList.toggle('is-scrolled', list.scrollTop > 2);
    };
    st.jump.addEventListener('click', function () { st.toBottom(false); list.focus({ preventScroll: true }); });
    list.addEventListener('scroll', sync, { passive: true });
    /* Le panneau change de hauteur (la carte « En jeu » arrive, part) : calé en bas, le journal y reste. */
    if (global.ResizeObserver) new ResizeObserver(function () { if (st.stuck) st.toBottom(true); else sync(); }).observe(list);
    list.addEventListener('keydown', function (e) { if (e.key === 'End') { e.preventDefault(); st.toBottom(false); } else if (e.key === 'Home') { e.preventDefault(); list.scrollTop = 0; } });
    st.toBottom(true); sync();
    return st;
  }
  function log(list, turn, who, what, max) {
    var st = logInit(list), stick = st.stuck;
    var last = list.lastElementChild, lastTurn = last && last.querySelector('.op-log__turn');
    var li = document.createElement('li');
    if (lastTurn && lastTurn.textContent !== String(turn)) li.className = 'op-log__newturn';
    li.innerHTML = '<span class="op-log__turn">' + turn + '</span><span class="op-log__who">' + who + '</span><span class="op-log__what">' + what + '</span>';
    list.appendChild(li);
    while (list.children.length > (max || LOG_KEEP)) list.removeChild(list.firstElementChild);
    if (stick) st.toBottom(true);
    else { st.unread++; st.jump.textContent = '↓ ' + st.unread + ' nouveau' + (st.unread > 1 ? 'x' : ''); st.jump.hidden = false; }
    return play(li, 'op-anim-new', t(list, '--op-t-badge'));
  }
  /* À l'ouverture du plateau : le journal se cale sur le coup le plus récent. */
  function logReady(root) { (root || document).querySelectorAll('.op-log').forEach(function (l) { logInit(l); }); }
  /* La demande, en pied du panneau. */
  function ask(box, q, why, opts) {
    opts = opts || {};
    box.classList.toggle('is-theirs', !!opts.theirs);
    box.innerHTML = '<p class="op-side__q">' + q + '</p>' + (why ? '<p class="op-side__why">' + why + '</p>' : '') +
      (opts.theirs ? '<span class="op-wait" aria-hidden="true"></span>' : '') +
      '<div class="op-side__actions">' + (opts.actions || '') + '</div>';
    return play(box, 'op-anim-swap', t(box, '--op-t-badge'));
  }

  /* --------------------------------------------------------- 7 · illumination */
  function glow(card, keyword) {
    var kw = null;
    if (keyword) {
      kw = document.createElement('span');
      kw.className = 'op-kw op-anim-kw'; kw.innerHTML = keyword;
      card.appendChild(kw);
    }
    play(card, 'op-anim-glow', 900 * speed(card));
    return wait(t(card, '--op-t-hold') + 400 * speed(card)).then(function () { if (kw) kw.remove(); });
  }

  /* ------------------------------------------------------------------ 8 · flèche */
  /* Même géométrie que l'épreuve du plateau (opStrike) : une Bézier qui passe par le
     couloir libre de la gouttière. */
  function strikePath(svg, src, tgt) {
    var bd = svg.closest('.op-bd, [data-anim-stage]'), lane = bd.querySelector('.op-mid__lane'), mid = bd.querySelector('.op-mid');
    var o = bd.getBoundingClientRect();
    var r = function (e) { var b = e.getBoundingClientRect(); return { l: b.left - o.left, t: b.top - o.top, r: b.right - o.left, b: b.bottom - o.top }; };
    var a = r(src), c = r(tgt);
    /* Hors plateau (une scène d'épreuve) : pas de gouttière, le couloir est l'espace entre les deux cartes. */
    var m = mid ? r(mid) : { l: 0, r: o.width, t: Math.min(a.b, c.b), b: Math.max(a.t, c.t) };
    if (!mid && m.b < m.t) { var mm = (a.t + a.b + c.t + c.b) / 4; m.t = mm - 1; m.b = mm + 1; }
    var l = lane ? r(lane) : m;
    var yc = (m.t + m.b) / 2, down = c.t > a.t;
    var x3 = (c.l + c.r) / 2, y3 = down ? c.t - 6 : c.b + 6;
    var x0 = x3 > (a.l + a.r) / 2 ? a.r : a.l, y0 = (a.t + a.b) / 2;
    var k = (yc - y0) / ((y3 - y0) || 1), pad = 14, xc = x0 + (x3 - x0) * k;
    xc = Math.min(Math.max(xc, l.l + pad), l.r - pad);
    var X = (8 * xc - x0 - x3) / 6, Y = (8 * yc - y0 - y3) / 6;
    var d = 'M' + x0 + ' ' + y0 + ' C' + X + ' ' + Y + ',' + X + ' ' + Y + ',' + x3 + ' ' + y3;
    svg.setAttribute('viewBox', '0 0 ' + o.width + ' ' + o.height);
    svg.style.display = '';
    svg.querySelectorAll('path').forEach(function (p) { p.setAttribute('d', d); p.setAttribute('pathLength', '1'); });
    var dx = x3 - X, dy = y3 - Y, L = Math.hypot(dx, dy) || 1, ux = dx / L, uy = dy / L, h = o.height / 30;
    svg.querySelector('polygon').setAttribute('points', [[x3 + ux * h, y3 + uy * h], [x3 - uy * h / 2, y3 + ux * h / 2], [x3 + uy * h / 2, y3 - ux * h / 2]].map(function (q) { return q.join(','); }).join(' '));
  }
  function strike(svg, src, tgt) {
    strikePath(svg, src, tgt);
    svg.classList.remove('op-anim-retract');
    return play(svg, 'op-anim-draw', t(svg, '--op-t-strike') + t(svg, '--op-t-tick'), true);
  }
  function unstrike(svg) {
    svg.classList.remove('op-anim-draw');
    svg.querySelectorAll('path').forEach(function (p) { p.setAttribute('pathLength', '1'); });
    return play(svg, 'op-anim-retract', t(svg, '--op-t-strike', .6), true).then(function () { svg.style.display = 'none'; svg.classList.remove('op-anim-retract'); });
  }
  /* Redirection (Bloqueur, changement de cible) : la flèche se rétracte, se retrace. */
  function redirect(svg, src, tgt) { return unstrike(svg).then(function () { return strike(svg, src, tgt); }); }


  /* La flèche FIXE vers une cible (sans tracé animé) : pendant une visée, ou une fois la cible choisie. */
  function strikeTo(svg, src, tgt) { svg.classList.remove('op-anim-draw', 'op-anim-retract'); strikePath(svg, src, tgt); }
  /* La flèche qui SUIT le pointeur pendant une visée : de l'attaquant au point (x, y), une courbe légère. */
  function aim(svg, src, x, y) {
    var bd = svg.closest('.op-bd, [data-anim-stage]'), o = bd.getBoundingClientRect(), a = src.getBoundingClientRect();
    var px = x - o.left, py = y - o.top;
    var x0 = a.left - o.left + a.width / 2, y0 = (py < a.top - o.top ? a.top : a.bottom) - o.top;
    var mx = (x0 + px) / 2, my = (y0 + py) / 2, dx = px - x0, dy = py - y0, L = Math.hypot(dx, dy) || 1;
    var cx = mx - dy / L * L * .12, cy = my + dx / L * L * .12;
    var d = 'M' + x0 + ' ' + y0 + ' Q' + cx + ' ' + cy + ',' + px + ' ' + py;
    svg.classList.remove('op-anim-draw', 'op-anim-retract');
    svg.setAttribute('viewBox', '0 0 ' + o.width + ' ' + o.height); svg.style.display = '';
    svg.querySelectorAll('path').forEach(function (p) { p.setAttribute('d', d); p.removeAttribute('pathLength'); });
    var ux = (px - cx), uy = (py - cy), l2 = Math.hypot(ux, uy) || 1, h = o.height / 30; ux /= l2; uy /= l2;
    svg.querySelector('polygon').setAttribute('points', [[px + ux * h, py + uy * h], [px - uy * h / 2, py + ux * h / 2], [px + uy * h / 2, py - ux * h / 2]].map(function (q) { return q.join(','); }).join(' '));
  }

  /* ------------------------------------------------------------ 9 · choc */
  function clash(el) {
    el.hidden = false;
    return play(el, 'op-anim-clash', t(el, '--op-t-move') + 180 * speed(el), true)
      .then(function () { return wait(t(el, '--op-t-badge')); })
      .then(function () { el.classList.remove('op-anim-clash'); });
  }
  function rebound(el) { return play(el, 'op-anim-rebound', 420 * speed(el), true); }

  /* -------------------------------------------------------------- 10 · K.O. */
  function ko(card, trash, counter) {
    if (!card.querySelector('.op-ko')) { var s = document.createElement('span'); s.className = 'op-ko'; s.setAttribute('aria-hidden', 'true'); s.textContent = 'KO!'; card.appendChild(s); }
    return play(card, 'op-anim-ko', t(card, '--op-t-badge') + 240 * speed(card), true)
      .then(function () { return wait(320 * speed(card)); })
      .then(function () { return leave(card, trash, { counter: counter, open: true }); });
  }

  /* ---------------------------------------------------- 11 · valeur qui change */
  function value(el, text, delta) {
    if (/</.test(text)) el.innerHTML = text; else el.textContent = text;   // « 2<small>/5</small> »
    play(el, 'op-anim-bump', t(el, '--op-t-badge'));
    if (!delta) return wait(t(el, '--op-t-badge'));
    var host = el.offsetParent || el.parentElement;
    var d = document.createElement('span');
    d.className = 'op-delta' + (String(delta).trim().charAt(0) === '−' || String(delta).trim().charAt(0) === '-' ? ' is-down' : '');
    d.textContent = delta;
    d.style.left = (el.offsetLeft + el.offsetWidth + 6) + 'px';
    d.style.top = (el.offsetTop - 4) + 'px';
    host.appendChild(d);
    return wait(1000 * speed(el)).then(function () { d.remove(); });
  }
  function count(el, n) { el.textContent = n; return play(el, 'op-anim-tick', t(el, '--op-t-tick', 1.5)); }

  /* ------------------------------------------------------------- 12 · badge */
  function badge(parent, html, cls) {
    var tmp = document.createElement('div'); tmp.innerHTML = html.trim();
    var el = tmp.firstChild; if (cls) el.classList.add(cls);
    parent.appendChild(el);
    return play(el, 'op-anim-badge-in', t(el, '--op-t-badge')).then(function () { return el; });
  }
  function unbadge(el) { return play(el, 'op-anim-badge-out', t(el, '--op-t-tick'), true).then(function () { el.remove(); }); }
  function deflect(el) { return play(el, 'op-anim-deflect', 360 * speed(el)); }

  /* ---------------------------------------------------------- 13 · surlignage */
  function offer(els, cls) {
    els.forEach(function (el, i) { el.style.setProperty('--i-anim', i); el.classList.add(cls || 'fx-select'); play(el, 'op-anim-offer', t(el, '--op-t-badge') + 40 * i * speed(el)); });
    return wait(t(els[0], '--op-t-badge') + 40 * els.length * speed(els[0]));
  }
  function press(el) { return play(el, 'op-anim-press', t(el, '--op-t-tick')); }

  /* ------------------------------------------------------------ 14 · bannière */
  function banner(board, html, end) {
    var b = document.createElement('div');
    b.className = 'op-banner' + (end ? ' op-banner--end ' + end : '');
    b.setAttribute('role', 'status'); b.innerHTML = html;
    board.appendChild(b);
    return play(b, 'op-banner-run', t(b, '--op-t-banner'), true).then(function () { if (!end) b.remove(); return b; });
  }
  function phase(list, index, step) {
    var lis = list.querySelectorAll('li');
    lis.forEach(function (li, i) {
      li.classList.toggle('is-done', i < index);
      li.classList.toggle('is-current', i === index);
      if (i === index) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
      var s = li.querySelector('.op-phase__step'); if (s && (i !== index || step == null)) s.remove();
    });
    if (step != null && lis[index]) { var sp = lis[index].querySelector('.op-phase__step') || document.createElement('span'); sp.className = 'op-phase__step'; sp.innerHTML = step; lis[index].appendChild(sp); }
    return play(lis[index], 'op-anim-phase', t(list, '--op-t-turn'));
  }

  /* -------------------------------------------------------------- 15 · refus */
  function refuse(el, message, host) {
    var p = play(el, 'op-anim-refuse', 320 * speed(el));
    if (!message) return p;
    host = host || el.offsetParent || document.body;
    var hb = host.getBoundingClientRect(), eb = el.getBoundingClientRect();
    var n = document.createElement('span');
    n.className = 'op-bulle op-anim-note'; n.setAttribute('role', 'alert'); n.innerHTML = message;
    n.style.left = Math.max(8, eb.left - hb.left) + 'px';
    n.style.top = Math.max(8, eb.top - hb.top - 64) + 'px';
    host.appendChild(n);
    return wait(2400 * speed(el)).then(function () { n.remove(); });
  }

  /* ------------------------------------------------- l'interruption : sauter à la fin d'un pas */
  /* Le lecteur de pas ouvre un JETON par pas : `var s = OpAnim.step(plateau)`. Si le joueur clique pendant qu'un
     geste (adverse, rejoué) se déroule, `s.skip()` : la vitesse tombe à presque rien, chaque primitive file vers
     son état d'après — l'état final est le même, puisque chacune finit dans l'état qu'elle écrit. `s.end()`
     à la fin du pas (ou avant la prochaine question au joueur) rend la vitesse de la page. */
  function step(rootEl) {
    var tok = { skipped: false, prev: null };
    tok.skip = function () {
      if (tok.skipped || tok.ended) return; tok.skipped = true;
      tok.prev = rootEl.style.getPropertyValue('--op-speed');
      rootEl.style.setProperty('--op-speed', '0.02'); rootEl.classList.add('op-anim-skipping'); hurryK = .02;
    };
    tok.end = function () {
      tok.ended = true;
      if (!tok.skipped) return;
      if (tok.prev) rootEl.style.setProperty('--op-speed', tok.prev); else rootEl.style.removeProperty('--op-speed');
      rootEl.classList.remove('op-anim-skipping'); hurryK = 1; tok.skipped = false;
    };
    return tok;
  }

  global.OpAnim = {
    step: step,
    wait: wait, t: t, play: play,
    move: move, enter: enter, leave: leave, batch: batch, rest: rest, flip: flip, shuffle: shuffle,
    show: show, panel: panel, present: present, log: log, logReady: logReady, ask: ask, glow: glow, strike: strike, strikeTo: strikeTo, aim: aim, unstrike: unstrike, redirect: redirect, clash: clash, rebound: rebound,
    ko: ko, value: value, count: count, badge: badge, unbadge: unbadge, deflect: deflect,
    offer: offer, press: press, banner: banner, phase: phase, refuse: refuse
  };
})(window);
