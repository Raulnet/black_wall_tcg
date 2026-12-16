/*
 * core-tcg.js — le socle commun des plateaux : le moteur d'animation et les comportements partagés.
 *
 * Aucune dépendance, aucun build : <script src="core-tcg.js"></script>, puis `CoreTcg.*`.
 *
 * DOCTRINE (.agent/plateau.md) — ce fichier ne décide d'aucun état de jeu. Chaque primitive rend une promesse,
 * résolue quand le DOM est dans l'état d'APRÈS ; elle ne pose que les classes d'état du socle (.is-rested,
 * .is-facedown, .core-tcg-mark--*) que la projection du serveur aurait posées de toute façon. Un compteur, une
 * valeur, un rang sont SERVIS : ils se passent en argument, ils ne se calculent pas ici.
 *
 * LE TEMPS vit dans core-tcg.css (--core-tcg-t-* × --core-tcg-speed). Mouvement réduit (--core-tcg-reduced) :
 * les trajets durent 0 ; ce qui est MONTRÉ (bannière, étiquette, bulle, choc) garde sa tenue.
 *
 *   1  le temps        root · reduced · speed · t · hold · wait · anim · skip
 *   2  les pièces      move · enter · leave · batch · rest · flip · shuffle · present
 *      les gestes      draw · deal · mill · discard · bounce · toPile · hide · reveal · exhaust · ready
 *   3  la lecture      glow · arrow · clash · destroy · value · count · badge · shake · refuse
 *   4  le choix        offer · pick · clearOffer
 *   5  le temps fort   banner · phase · busy
 *   6  les modules     layoutHand · log · ask · modal — et l'API par attributs data-core-tcg-*
 *   7  l'extension     register(nom, fonction) : les primitives propres à un jeu (dés, chain, DON!!…)
 */
(function (global) {
  'use strict';

  var P = 'core-tcg';
  var CARD = '.' + P + '-card', SPOT = '.' + P + '-spot', HCARD = '.' + P + '-hcard', HAND = '.' + P + '-hand', PILE = '.' + P + '-pile';

  /* ================================================================== 1 · le temps */
  function root(el) { return (el && el.closest && el.closest('.' + P)) || document.querySelector('.' + P) || document.documentElement; }
  function cssv(el, name) { return getComputedStyle(el).getPropertyValue(name).trim(); }
  function reduced(el) { return cssv(root(el), '--' + P + '-reduced') === '1'; }
  function speed(el) { var s = parseFloat(cssv(root(el), '--' + P + '-speed')); return isNaN(s) ? 1 : s; }
  function ms(el, name) { var v = cssv(root(el), '--' + P + '-t-' + name); if (!v) return 0; return v.slice(-2) === 'ms' ? parseFloat(v) : parseFloat(v) * 1000 || 0; }
  var hurry = 1;   /* 1 en temps normal, 0 quand un pas est sauté (skip) */
  /* t() : un TRAJET (nul en mouvement réduit) ; hold() : une TENUE, gardée pour qu'on ait le temps de lire */
  function t(el, name, k) { return reduced(el) ? 0 : ms(el, name) * speed(el) * (k || 1) * hurry; }
  function hold(el, name, k) { return ms(el, name || 'hold') * Math.max(1, speed(el)) * (k || 1) * hurry; }
  function wait(n) { return new Promise(function (r) { setTimeout(r, Math.max(0, n * hurry)); }); }
  function ease(el) { return cssv(root(el), '--' + P + '-ease') || 'ease'; }
  function anim(el, frames, dur, opts) {
    if (!dur || !el.animate) { if (opts && opts.fill === 'forwards') Object.assign(el.style, frames[frames.length - 1]); return Promise.resolve(); }
    var a = el.animate(frames, Object.assign({ duration: dur, easing: ease(el) }, opts || {}));
    return a.finished.catch(function () {}).then(function () { return a; });
  }
  /* skip(true) : tout ce qui suit se joue d'un trait (un pas que le joueur saute) ; skip(false) rend le temps */
  function skip(on) { hurry = on ? 0 : 1; }

  /* ------------------------------------------------------------------ le DOM */
  function $(sel, r) { return (r || document).querySelector(sel); }
  function $$(sel, r) { return Array.prototype.slice.call((r || document).querySelectorAll(sel)); }
  function frag(html) { var d = document.createElement('div'); d.innerHTML = String(html).trim(); return d.firstElementChild; }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  /* Toutes les mesures sont prises DANS LA RACINE du thème, où vit la couche des pièces en vol : une animation en
     cours suit donc la partie si la page défile ou si la partie change de place. */
  function rect(el) {
    var r = el.getBoundingClientRect(), R = root(el);
    if (R === document.documentElement || R === el) return r;
    var o = R.getBoundingClientRect(), x = r.left - o.left - R.clientLeft + R.scrollLeft, y = r.top - o.top - R.clientTop + R.scrollTop;
    return { left: x, top: y, right: x + r.width, bottom: y + r.height, width: r.width, height: r.height };
  }
  function list(x) { return x == null ? [] : (typeof x !== 'string' && x.length != null && !x.nodeType ? Array.prototype.slice.call(x) : [x]); }
  function emit(el, name, detail) { el.dispatchEvent(new CustomEvent(P + ':' + name, { bubbles: true, detail: detail || {} })); }

  /* la couche des pièces en vol : posée sur la racine du thème (elle hérite de ses variables) */
  function layer(el) {
    var r = root(el), l = r.querySelector(':scope > .' + P + '-fx-layer');
    if (!l) { l = document.createElement('div'); l.className = P + '-fx-layer'; l.setAttribute('aria-hidden', 'true'); r.appendChild(l); }
    return l;
  }
  function cardOf(el) { return el.matches(CARD) ? el : el.querySelector(CARD); }
  function wrapOf(card) { var p = card.parentElement; return p && (p.matches(SPOT) || p.matches(HCARD)) ? p : null; }
  /* la boîte d'une carte à l'écran, SANS sa rotation : centre mesuré, taille propre × échelle de la scène */
  function box(card) {
    var r = rect(card), play = card.closest('.' + P + '-l-play'), k = 1;
    if (play && play.offsetWidth) { k = rect(play).width / play.offsetWidth; if (Math.abs(k - 1) < .01) k = 1; }
    var w = card.offsetWidth * k || r.width, h = card.offsetHeight * k || r.height;
    return { x: r.left + r.width / 2 - w / 2, y: r.top + r.height / 2 - h / 2, w: w, h: h };
  }
  function ghost(card, b) {
    var g = document.createElement('div'), c = card.cloneNode(true);
    g.className = P + '-fx-ghost';
    c.style.visibility = ''; c.style.setProperty('--' + P + '-card-h', b.h + 'px'); c.classList.remove('is-offer', 'is-picked', 'is-answer', 'is-target');
    g.appendChild(c); g.style.transform = 'translate(' + b.x + 'px,' + b.y + 'px)';
    layer(card).appendChild(g);
    return g;
  }
  function fly(g, b0, b1, dur) {
    var s = b1.w / (b0.w || 1);
    return anim(g, [{ transform: 'translate(' + b0.x + 'px,' + b0.y + 'px) scale(1)' }, { transform: 'translate(' + b1.x + 'px,' + b1.y + 'px) scale(' + s + ')' }], dur, { fill: 'forwards' });
  }
  /* une face qui change en vol : demi-tour à mi-course */
  function turn(g, facedown, dur) {
    var c = g.firstElementChild, half = dur / 2;
    return anim(c, [{ transform: 'rotateY(0)' }, { transform: 'rotateY(90deg)' }], half, { easing: 'ease-in' }).then(function () {
      c.classList.toggle('is-facedown', facedown);
      return anim(c, [{ transform: 'rotateY(90deg)' }, { transform: 'rotateY(0)' }], half, { easing: 'ease-out' });
    });
  }

  /* La face d'une carte cachée est SERVIE au moment où elle se montre : swapFace la pose dans la pièce, sans toucher à ses états. */
  function swapFace(card, html) {
    if (!html) return card;
    var n = typeof html === 'string' ? frag(html) : html;
    card.innerHTML = n.innerHTML;
    Array.prototype.forEach.call(n.attributes, function (a) { if (a.name.indexOf('data-') === 0) card.setAttribute(a.name, a.value); });
    return card;
  }

  /* fromTemplate('#id') → [éléments] — des cartes prêtes à entrer, clonées d'un <template>. En production la face
     vient du serveur (une chaîne HTML) ; dans une page statique ou une épreuve, un <template> fait le même office. */
  function fromTemplate(sel) { var tp = typeof sel === 'string' ? $(sel) : sel; return tp ? Array.prototype.slice.call(tp.content.cloneNode(true).children) : []; }

  /* ================================================================== 2 · les pièces */
  /* Tient --i (rang) et --n (nombre) à jour sur une main : l'éventail en dérive. */
  function layoutHand(hand) {
    if (!hand) return;
    var cs = $$(':scope > ' + HCARD, hand);
    cs.forEach(function (c, i) { c.style.setProperty('--i', i); c.style.setProperty('--n', cs.length); });
  }
  function kindOf(dest) { return dest.matches(HAND) ? 'hcard' : dest.matches(PILE) ? 'bare' : 'spot'; }
  function place(card, dest, as, before) {
    var old = wrapOf(card), hand0 = old && old.parentElement && old.parentElement.matches(HAND) ? old.parentElement : null, node = card;
    if (as === 'spot' || as === 'hcard') {
      node = document.createElement('div'); node.className = P + (as === 'spot' ? '-spot' : '-hcard');
      if (as === 'hcard') node.setAttribute('role', 'listitem');
      node.appendChild(card);
    } else card.remove();
    if (old && old !== node) old.remove();
    dest.insertBefore(node, before && before.parentElement === dest ? before : null);
    layoutHand(hand0); if (dest.matches(HAND)) layoutHand(dest);
    return node;
  }
  /* Le trajet commun : part de la boîte b0, pose la carte dans dest, vole jusqu'à sa place. */
  function travel(card, b0, dest, o) {
    o = o || {};
    var as = o.as || kindOf(dest), was = card.classList.contains('is-facedown'), will = o.facedown == null ? was : !!o.facedown;
    if (o.face) swapFace(card, o.face);
    var g = ghost(card, b0), dur = t(card, 'move', o.k);
    busy(card, true);
    card.classList.toggle('is-facedown', will);
    card.style.visibility = 'hidden';
    var node = place(card, dest, as, o.before);
    if (as === 'spot' && o.rested) node.classList.add('is-rested');
    var b1 = box(card);
    var jobs = [fly(g, b0, b1, dur)];
    if (was !== will && dur) jobs.push(turn(g, will, dur)); else g.firstElementChild.classList.toggle('is-facedown', will);
    return Promise.all(jobs).then(function () {
      g.remove(); card.style.visibility = '';
      if (as === 'bare') $$(':scope > ' + CARD, dest).forEach(function (c) { if (c !== card) c.remove(); });   /* une pile ne montre que sa carte du dessus */
      busy(card, false);
      if (o.count != null) { var c = countOf(dest); if (c) count(c, o.count); }
      return node;
    });
  }
  function countOf(dest) { var z = dest.closest('.' + P + '-zone') || dest; return z.querySelector('.' + P + '-count'); }

  /* move(el, dest, { as, before, facedown, rested, count }) — une carte change de zone, d'un seul trajet.
     as : 'spot' (en jeu), 'hcard' (en main), 'bare' (sur une pile) ; par défaut, selon la destination. */
  function move(el, dest, o) { var c = cardOf(el); return travel(c, box(c), dest, o); }
  /* leave(el, pile, { facedown, count }) — la carte quitte le jeu vers une pile (défausse, deck, exil). */
  function leave(el, pile, o) { return move(el, pile, Object.assign({ as: 'bare' }, o || {})); }
  /* enter(html | el, from, dest, opts) — une carte neuve naît d'une pile (pioche, révélation) et va à sa place. */
  function enter(src, from, dest, o) {
    var card = typeof src === 'string' ? frag(src) : src, top = cardOf(from) || from, b0 = box(top);
    var host = document.createElement('div'); host.style.cssText = 'position:absolute;visibility:hidden'; (from.matches(PILE) ? from : root(from)).appendChild(host); host.appendChild(card);
    var p = travel(card, b0, dest, o); host.remove();
    return p;
  }
  /* batch(items, fn) — un lot : chaque pièce part --core-tcg-t-stagger après la précédente. */
  function batch(items, fn) {
    items = list(items);
    return Promise.all(items.map(function (it, i) { return wait(t(it.nodeType ? it : null, 'stagger') * i).then(function () { return fn(it, i); }); }));
  }
  /* rest(els, on) — reposer / redresser (spent, exhausted, rested). La rotation est une transition du thème. */
  function rest(els, on) {
    els = list(els); if (!els.length) return Promise.resolve();
    els.forEach(function (e) { var s = e.closest(SPOT) || e; s.classList.toggle('is-rested', on !== false); });
    return wait(t(els[0], 'rest'));
  }
  /* flip(el, facedown, face) — retourner sur place ; sans second argument, la face s'inverse.
     face : le HTML de la carte, quand le serveur vient seulement de la nommer (elle était cachée). */
  function flip(el, facedown, face) {
    var c = cardOf(el), will = facedown == null ? !c.classList.contains('is-facedown') : !!facedown, half = t(c, 'flip') / 2;
    return anim(c, [{ transform: 'rotateY(0)' }, { transform: 'rotateY(90deg)' }], half, { easing: 'ease-in', composite: 'add' }).then(function () {
      if (face && !will) swapFace(c, face);
      c.classList.toggle('is-facedown', will);
      return anim(c, [{ transform: 'rotateY(90deg)' }, { transform: 'rotateY(0)' }], half, { easing: 'ease-out', composite: 'add' });
    }).then(function () { return c; });
  }
  /* shuffle(pile) — deux dos se croisent trois fois au-dessus de la pile. */
  function shuffle(pile) {
    var d = t(pile, 'shuffle'); if (!d) return Promise.resolve();
    var mk = function () { var c = frag('<div class="' + P + '-card is-facedown ' + P + '-fx-shuffle"></div>'); pile.appendChild(c); return c; };
    var a = mk(), b = mk();
    var fr = function (s) { return [{ transform: 'translateX(0)' }, { transform: 'translateX(' + s * 45 + '%) rotate(' + s * 6 + 'deg)' }, { transform: 'translateX(0)' }]; };
    var run = function (i) { return i >= 3 ? Promise.resolve() : Promise.all([anim(a, fr(-1), d * 2), anim(b, fr(1), d * 2)]).then(function () { return run(i + 1); }); };
    return run(0).then(function () { a.remove(); b.remove(); });
  }
  /* present(el, { say, scale, to, face, keep, ...opts de move }) — montrer une carte au centre de la table, le temps de la lire.
     Une carte cachée se retourne en vol (face : son HTML servi) ; sans `to` ni `keep`, elle repart cachée.
     Avec `to`, elle repart de là vers sa destination ; sinon elle revient à sa place. */
  function present(el, o) {
    o = o || {};
    var card = cardOf(el), b0 = box(card), play = card.closest('.' + P + '-l-play') || root(card), pr = rect(play), s = o.scale || 1.8;
    var bc = { w: b0.w * s, h: b0.h * s }; bc.x = pr.left + pr.width / 2 - bc.w / 2; bc.y = pr.top + pr.height / 2 - bc.h / 2;
    var g = ghost(card, b0), say = null, hidden = card.classList.contains('is-facedown'), shows = hidden && (o.face || o.facedown === false);
    if (o.face) swapFace(g.firstElementChild, o.face);
    card.style.visibility = 'hidden'; busy(card, true);
    return Promise.all([fly(g, b0, bc, t(card, 'move')), shows ? turn(g, false, t(card, 'move') || 1) : null]).then(function () {
      if (o.say) { say = frag('<span class="' + P + '-fx-say">' + esc(o.say) + '</span>'); say.style.left = bc.x + bc.w / 2 + 'px'; say.style.top = bc.y - 6 + 'px'; layer(card).appendChild(say); }
      return wait(hold(card, 'hold', o.hold || 1));
    }).then(function () {
      if (say) say.remove(); g.remove(); card.style.visibility = ''; busy(card, false);
      /* le second trajet part du centre, à la taille montrée */
      if (o.to) { if (shows) { swapFace(card, o.face); card.classList.remove('is-facedown'); } return travel(card, { x: bc.x, y: bc.y, w: bc.w, h: bc.h }, o.to, Object.assign({}, o, { face: null }, shows ? { facedown: false } : null)); }
      if (shows && o.keep) { swapFace(card, o.face); card.classList.remove('is-facedown'); shows = false; }   /* keep : elle reste montrée */
      var g2 = ghost(card, bc); card.style.visibility = 'hidden';
      if (shows) { if (o.face) swapFace(g2.firstElementChild, o.face); g2.firstElementChild.classList.remove('is-facedown'); }
      /* montrée sans destination, une carte cachée repart cachée */
      return Promise.all([fly(g2, bc, b0, t(card, 'move')), shows ? turn(g2, true, t(card, 'move') || 1) : null]).then(function () { g2.remove(); card.style.visibility = ''; return card; });
    });
  }

  /* ------------------------------------------------------------------ les gestes nommés
     Les mots des règles, au-dessus de enter / move / leave / flip / rest. Tous prennent UNE pièce ou un LOT
     (qui part en décalé), et `count` : le nouveau compte de la pile d'origine, tel que le serveur le donne. */
  function lot(items, fn, pile, o) {
    var per = Object.assign({}, o || {}); delete per.count;
    return batch(items, function (it, i) { return fn(it, per, i); }).then(function (r) {
      if (o && o.count != null && pile) { var c = countOf(pile); if (c) count(c, o.count); }
      return r;
    });
  }
  /* draw(cartes, pile, main, opts) — piocher vers une main. La carte part de dos et se montre en vol ;
     { facedown: true } pour la pioche adverse, qui reste de dos. */
  function draw(cards, pile, hand, o) { return lot(cards, function (c, per) { return enter(c, pile, hand, Object.assign({ facedown: false }, per)); }, pile, o); }
  /* deal(cartes, pile, zone, opts) — poser depuis une pile vers une zone de jeu (mise en place, invocation, Vie, ressource).
     { facedown: true } la pose cachée, { rested: true } la pose reposée. */
  function deal(cards, pile, zone, o) { return lot(cards, function (c, per) { return enter(c, pile, zone, Object.assign({ facedown: false, as: 'spot' }, per)); }, pile, o); }
  /* mill(cartes, pile, défausse, opts) — la carte du dessus d'une pile part dans une autre, face visible. `toCount` : le compte d'arrivée. */
  function mill(cards, pile, to, o) {
    return lot(cards, function (c, per) { return enter(c, pile, to, Object.assign({ facedown: false, as: 'bare' }, per)); }, pile, o).then(function (r) {
      if (o && o.toCount != null) { var c = countOf(to); if (c) count(c, o.toCount); } return r;
    });
  }
  /* discard(els, défausse, opts) — de la main ou du jeu vers une pile, face visible. Ici `count` est le compte de la pile d'ARRIVÉE. */
  function discard(els, pile, o) { return lot(els, function (e, per) { return leave(e, pile, Object.assign({ facedown: false }, per)); }, null, o).then(function (r) { if (o && o.count != null) { var c = countOf(pile); if (c) count(c, o.count); } return r; }); }
  /* bounce(els, main, opts) — une carte en jeu revient en main : elle y arrive droite et sans marques. */
  function bounce(els, hand, o) { return lot(els, function (e, per) { return move(e, hand, Object.assign({ as: 'hcard' }, per)); }, null, o); }
  /* toPile(els, pile, opts) — remettre sur une pile cachée (dessus ou dessous du deck) : la carte se retourne en vol. */
  function toPile(els, pile, o) { return lot(els, function (e, per) { return leave(e, pile, Object.assign({ facedown: true }, per)); }, null, o).then(function (r) { if (o && o.count != null) { var c = countOf(pile); if (c) count(c, o.count); } return r; }); }
  /* hide(els) — cacher sur place ; reveal(els, face, { show, say }) — montrer sur place.
     face : le HTML servi (ou une fonction (el, i) → HTML pour un lot). show : la carte vient d'abord se faire lire au centre. */
  function hide(els) { return batch(els, function (e) { return flip(e, true); }); }
  function reveal(els, face, o) {
    o = o || {};
    return batch(els, function (e, i) {
      var f = typeof face === 'function' ? face(e, i) : face;
      if (!o.show) return flip(e, false, f);
      return present(e, { say: o.say, face: f, facedown: false, keep: true });
    });
  }
  /* exhaust(els) / ready(els) — les deux sens de rest(), sous leur nom de règle. */
  function exhaust(els) { return batch(els, function (e) { return rest(e, true); }); }
  function ready(els) { return batch(els, function (e) { return rest(e, false); }); }

  /* ================================================================== 3 · la lecture */
  /* glow(el, say) — un effet s'active : deux anneaux s'écartent, une étiquette dit lequel. */
  function glow(el, say) {
    var r = rect(el), L = layer(el), d = t(el, 'glow'), tag = null;
    if (say) { tag = frag('<span class="' + P + '-fx-say">' + esc(say) + '</span>'); tag.style.left = r.left + r.width / 2 + 'px'; tag.style.top = r.top - 8 + 'px'; L.appendChild(tag); }
    var ring = function () {
      var x = document.createElement('div'); x.className = P + '-fx-ring';
      x.style.cssText = 'left:' + r.left + 'px;top:' + r.top + 'px;width:' + r.width + 'px;height:' + r.height + 'px';
      L.appendChild(x);
      return anim(x, [{ transform: 'scale(1)', opacity: 1 }, { transform: 'scale(1.3)', opacity: 0 }], d, { easing: 'ease-out' }).then(function () { x.remove(); });
    };
    var run = d ? Promise.all([ring(), wait(d / 2).then(ring)]) : Promise.resolve();
    return run.then(function () { return say ? wait(hold(el, 'hold', .6)) : null; }).then(function () { if (tag) tag.remove(); });
  }
  /* arrow(src, tgt, seat) → { el, retract() } — une flèche se trace de la source à la cible et RESTE (attaque déclarée). */
  function arrow(src, tgt, seat) {
    var a = rect(src), b = rect(tgt), L = layer(src), ns = 'http://www.w3.org/2000/svg';
    var x1 = a.left + a.width / 2, y1 = a.top + a.height / 2, x2 = b.left + b.width / 2, y2 = b.top + b.height / 2;
    var dx = x2 - x1, dy = y2 - y1, len = Math.hypot(dx, dy) || 1, ux = dx / len, uy = dy / len;
    x2 -= ux * 16; y2 -= uy * 16;
    var mx = (x1 + x2) / 2 - uy * len * .12, my = (y1 + y2) / 2 + ux * len * .12;
    var svg = document.createElementNS(ns, 'svg'); svg.setAttribute('class', P + '-fx-arrow'); if (seat) svg.setAttribute('data-seat', seat);
    var d = 'M' + x1 + ' ' + y1 + ' Q' + mx + ' ' + my + ' ' + x2 + ' ' + y2;
    var halo = document.createElementNS(ns, 'path'), line = document.createElementNS(ns, 'path'), head = document.createElementNS(ns, 'polygon');
    halo.setAttribute('class', P + '-fx-arrow__halo'); halo.setAttribute('d', d); line.setAttribute('d', d);
    var ang = Math.atan2(y2 - my, x2 - mx) * 180 / Math.PI;
    head.setAttribute('points', '0,-9 20,0 0,9'); head.setAttribute('transform', 'translate(' + x2 + ' ' + y2 + ') rotate(' + ang + ')');
    svg.appendChild(halo); svg.appendChild(line); svg.appendChild(head); L.appendChild(svg);
    var n = line.getTotalLength ? line.getTotalLength() : len, dur = t(src, 'arrow');
    [halo, line].forEach(function (p) { p.style.strokeDasharray = n; });
    var handle = { el: svg, retract: function () {
      return Promise.all([anim(head, [{ opacity: 1 }, { opacity: 0 }], dur * .3, { fill: 'forwards' })].concat([halo, line].map(function (p) { return anim(p, [{ strokeDashoffset: 0 }, { strokeDashoffset: n }], dur * .6, { fill: 'forwards' }); }))).then(function () { svg.remove(); });
    } };
    return Promise.all([anim(head, [{ opacity: 0 }, { opacity: 0, offset: .8 }, { opacity: 1 }], dur)].concat([halo, line].map(function (p) { return anim(p, [{ strokeDashoffset: n }, { strokeDashoffset: 0 }], dur); }))).then(function () { return handle; });
  }
  /* clash(a, b, { pa, pb, seatA, seatB, lost }) — le choc : les deux valeurs face à face, la perdante se raye.
     lost : 'a', 'b', 'both' ou rien — c'est le serveur qui le dit. */
  function clash(a, b, o) {
    o = o || {};
    var ra = rect(a), rb = rect(b), L = layer(a), d = t(a, 'clash');
    var el = frag('<div class="' + P + '-fx-clash"><b data-seat="' + esc(o.seatA || 'p1') + '">' + esc(o.pa) + '</b><i>VS</i><b data-seat="' + esc(o.seatB || 'p2') + '">' + esc(o.pb) + '</b></div>');
    el.style.left = (ra.left + ra.width / 2 + rb.left + rb.width / 2) / 2 + 'px'; el.style.top = (ra.top + ra.height / 2 + rb.top + rb.height / 2) / 2 + 'px';
    L.appendChild(el);
    var dir = function (r0, r1) { var x = (r1.left + r1.width / 2) - (r0.left + r0.width / 2), y = (r1.top + r1.height / 2) - (r0.top + r0.height / 2), l = Math.hypot(x, y) || 1; return 'translate(' + x / l * 14 + 'px,' + y / l * 14 + 'px)'; };
    var bump = function (c, r0, r1) { return anim(c, [{ transform: 'translate(0,0)' }, { transform: dir(r0, r1) }, { transform: 'translate(0,0)' }], d, { composite: 'add' }); };
    return Promise.all([anim(el, [{ opacity: 0, scale: '.6' }, { opacity: 1, scale: '1' }], d), bump(a, ra, rb), bump(b, rb, ra)]).then(function () {
      return wait(hold(a, 'hold', .5));
    }).then(function () {
      var bs = el.querySelectorAll('b');
      if (o.lost === 'a' || o.lost === 'both') bs[0].classList.add('is-lost');
      if (o.lost === 'b' || o.lost === 'both') bs[1].classList.add('is-lost');
      return wait(hold(a, 'hold', .7));
    }).then(function () { return anim(el, [{ opacity: 1 }, { opacity: 0 }], d * .6, { fill: 'forwards' }); }).then(function () { el.remove(); });
  }
  /* destroy(el, pile, { stamp, count }) — une carte vaincue : tampon, secousse, ternissement, puis la pile. */
  function destroy(el, pile, o) {
    o = o || {};
    var c = cardOf(el), r = rect(c), d = t(c, 'destroy');
    var st = frag('<span class="' + P + '-fx-stamp">' + esc(o.stamp || 'KO') + '</span>'); st.style.left = r.left + r.width / 2 + 'px'; st.style.top = r.top + r.height / 2 + 'px';
    layer(c).appendChild(st);
    return Promise.all([
      anim(st, [{ opacity: 0, scale: '2.2' }, { opacity: 1, scale: '1' }], d * .4, { easing: 'ease-in' }),
      wait(d * .35).then(function () { return shake(c, .6); }),
      anim(c, [{ filter: 'none' }, { filter: 'grayscale(1) brightness(.6)' }], d, { fill: 'forwards' })
    ]).then(function () { return wait(hold(c, 'hold', .4)); }).then(function () {
      st.remove(); c.getAnimations && c.getAnimations().forEach(function (a) { a.cancel(); });
      return pile ? leave(c, pile, o) : (wrapOf(c) || c).remove();
    });
  }
  /* value(el, to, { delta, printed }) — une valeur change : elle gonfle, son écart s'envole.
     printed : la valeur imprimée ; la valeur courante se marque .is-up / .is-down par rapport à elle. */
  function value(el, to, o) {
    o = o || {};
    var from = parseFloat(el.textContent), next = parseFloat(to), d = t(el, 'value'), r = rect(el);
    el.textContent = to;
    if (o.printed != null && !isNaN(next)) { el.classList.toggle('is-up', next > o.printed); el.classList.toggle('is-down', next < o.printed); }
    var jobs = [anim(el, [{ scale: '1' }, { scale: '1.4' }, { scale: '1' }], d)];
    if (o.delta !== false && !isNaN(from) && !isNaN(next) && from !== next) {
      var x = frag('<span class="' + P + '-fx-delta' + (next < from ? ' is-down' : '') + '">' + (next > from ? '+' : '−') + Math.abs(next - from) + '</span>');
      x.style.left = r.left + r.width / 2 + 'px'; x.style.top = r.top + 'px'; layer(el).appendChild(x);
      jobs.push(anim(x, [{ opacity: 0, translate: '0 0' }, { opacity: 1, translate: '0 -14px', offset: .25 }, { opacity: 1, translate: '0 -22px', offset: .8 }, { opacity: 0, translate: '0 -30px' }], hold(el, 'hold', .9) || 600, { easing: 'ease-out' }).then(function () { x.remove(); }));
    }
    return Promise.all(jobs);
  }
  function count(el, n) { return value(el, String(n), { delta: false }); }
  /* badge(el, kind, text, on) — poser ou retirer une marque sur une carte en jeu (kind : warn, answer, ask, me, opp, wait). */
  function badge(el, kind, text, on) {
    var s = el.closest(SPOT) || el, box = s.querySelector(':scope > .' + P + '-marks'), d = t(el, 'mark');
    if (!box) { box = document.createElement('div'); box.className = P + '-marks'; s.appendChild(box); }
    var m = box.querySelector('[data-mark="' + kind + '"]');
    if (on === false) { if (!m) return Promise.resolve(); return anim(m, [{ opacity: 1, scale: '1' }, { opacity: 0, scale: '.5' }], d * .6).then(function () { m.remove(); }); }
    if (!m) { m = document.createElement('span'); m.className = P + '-mark ' + P + '-mark--' + kind; m.setAttribute('data-mark', kind); box.appendChild(m); }
    m.textContent = text;
    return anim(m, [{ opacity: 0, scale: '1.8' }, { opacity: 1, scale: '1' }], d).then(function () { return m; });
  }
  function shake(el, k) { return anim(el, [{ translate: '0' }, { translate: '-6px' }, { translate: '6px' }, { translate: '-4px' }, { translate: '0' }], t(el, 'shake', k)); }
  /* refuse(el, message) — le geste est refusé : la pièce se secoue, une bulle dit POURQUOI (elle reste --t-bubble). */
  function refuse(el, message) {
    var r = rect(el), b = null;
    if (message) {
      b = frag('<div class="' + P + '-fx-bubble" role="status">' + esc(message) + '</div>'); b.style.left = r.left + r.width / 2 + 'px'; b.style.top = r.top - 10 + 'px'; layer(el).appendChild(b);
      anim(b, [{ opacity: 0 }, { opacity: 1 }], 120);
      setTimeout(function () { anim(b, [{ opacity: 1 }, { opacity: 0 }], 160, { fill: 'forwards' }).then(function () { b.remove(); }); }, hold(el, 'bubble') || 300);
    }
    return shake(el);
  }

  /* ================================================================== 4 · le choix */
  /* offer(els) — les candidates s'entourent l'une après l'autre ; pick(el, others) — une est retenue. */
  function offer(els) {
    els = list(els); if (!els.length) return Promise.resolve();
    var step = t(els[0], 'offer-step');
    els.forEach(function (e, i) { setTimeout(function () { e.classList.add('is-offer'); }, step * i); });
    return wait(step * els.length + t(els[0], 'offer'));
  }
  function pick(el, others) {
    list(others).forEach(function (e) { if (e !== el) e.classList.remove('is-offer'); });
    el.classList.remove('is-offer'); el.classList.add('is-picked');
    return anim(el, [{ scale: '1' }, { scale: '1.06' }, { scale: '1' }], t(el, 'offer', 1.5));
  }
  function clearOffer(scope) { $$('.is-offer, .is-picked', scope || document).forEach(function (e) { e.classList.remove('is-offer', 'is-picked'); }); }

  /* ================================================================== 5 · le temps fort */
  /* banner(host, title, sub, { seat }) — une bande traverse la table : se déroule, tient, s'en va. */
  function banner(host, title, sub, o) {
    var play = host.matches('.' + P + '-l-play') ? host : (host.querySelector('.' + P + '-l-play') || host);
    var el = frag('<div class="' + P + '-fx-banner" role="status"' + (o && o.seat ? ' data-seat="' + esc(o.seat) + '"' : '') + '><b>' + esc(title) + '</b>' + (sub ? '<span>' + esc(sub) + '</span>' : '') + '</div>');
    play.appendChild(el);
    var band = t(play, 'band'), total = hold(play, 'banner');
    return anim(el, [{ clipPath: 'inset(50% 0)' }, { clipPath: 'inset(0 0)' }], band).then(function () { return wait(Math.max(300 * hurry, total - 2 * band)); })
      .then(function () { return anim(el, [{ clipPath: 'inset(0 0)', opacity: 1 }, { clipPath: 'inset(50% 0)', opacity: 0 }], band, { fill: 'forwards' }); })
      .then(function () { el.remove(); });
  }
  /* phase(scope, name, step) — allume un segment de la barre du tour (data-phase), éteint les autres. */
  function phase(scope, name, step) {
    var on = false;
    $$('.' + P + '-phase', root(scope)).forEach(function (p) {
      var is = p.getAttribute('data-phase') === name; if (is) on = true;
      p.classList.toggle('is-on', is); p.classList.toggle('is-done', !on && !is);
      if (is) { p.setAttribute('aria-current', 'step'); var s = p.querySelector('.' + P + '-phase__step'); if (s) s.textContent = step ? ' · ' + step : ''; } else p.removeAttribute('aria-current');
    });
    return wait(t(scope, 'band'));
  }
  var busyN = new WeakMap();
  function busy(el, on) { var g = (el.closest && el.closest('.' + P + '-l-game')) || root(el), n = (busyN.get(g) || 0) + (on ? 1 : -1); busyN.set(g, Math.max(0, n)); g.classList.toggle('is-busy', n > 0); }

  /* ================================================================== 6 · les modules */
  /* log(list, { turn, who, seat, what, key }) — une ligne de journal ; { newturn: 'Tour 4' } ouvre un tour.
     Le journal suit sa dernière ligne, sauf si le joueur est remonté le lire. */
  function log(ol, e, max) {
    var atBottom = ol.scrollHeight - ol.scrollTop - ol.clientHeight < 12, li;
    if (e.newturn) li = frag('<li class="' + P + '-log__newturn">' + esc(e.newturn) + '</li>');
    else li = frag('<li class="' + P + '-log__item"><span class="' + P + '-log__turn">' + esc(e.turn) + '</span><span class="' + P + '-log__who" data-seat="' + esc(e.seat || 'p1') + '">' + esc(e.who) + '</span><span class="' + P + '-log__what' + (e.key ? ' is-key' : '') + '">' + esc(e.what) + '</span></li>');
    ol.appendChild(li);
    while (max && ol.children.length > max) ol.firstElementChild.remove();
    if (atBottom) ol.scrollTop = ol.scrollHeight;
    anim(li, [{ opacity: 0, translate: '0 6px' }, { opacity: 1, translate: '0 0' }], t(ol, 'mark'));
    return li;
  }
  /* ask(el, { q, why, rule, options: [{ key, label, kbd, primary, disabled }] }) → Promise<key>
     La demande ouverte. ask.wait(el, texte) : plus rien n'est demandé (c'est à l'autre). */
  function ask(el, o) {
    el.classList.remove('is-waiting');
    el.innerHTML = '<p class="' + P + '-ask__q">' + esc(o.q) + '</p>' + (o.why || o.rule ? '<p class="' + P + '-ask__why">' + esc(o.why || '') + (o.rule ? ' <span class="' + P + '-ask__rule">' + esc(o.rule) + '</span>' : '') + '</p>' : '') +
      '<div class="' + P + '-ask__btns">' + (o.options || []).map(function (b) {
        return '<button type="button" class="' + P + '-ask__btn' + (b.primary ? ' ' + P + '-ask__btn--primary' : '') + '" data-key="' + esc(b.key) + '"' + (b.kbd ? ' data-core-tcg-key="' + esc(b.kbd) + '"' : '') + (b.disabled ? ' disabled' : '') + '>' + esc(b.label) + (b.kbd ? '<kbd>' + esc(b.kbd) + '</kbd>' : '') + '</button>';
      }).join('') + '</div>';
    anim(el, [{ opacity: .4 }, { opacity: 1 }], t(el, 'band'));
    return new Promise(function (res) {
      el.onclick = function (ev) { var b = ev.target.closest('.' + P + '-ask__btn'); if (!b || b.disabled) return; el.onclick = null; emit(el, 'answer', { key: b.getAttribute('data-key') }); res(b.getAttribute('data-key')); };
    });
  }
  ask.wait = function (el, text) { el.onclick = null; el.classList.add('is-waiting'); el.innerHTML = '<p class="' + P + '-ask__q">' + esc(text) + '</p>'; };

  /* modal.open(el | '#id') / modal.close() — une fenêtre à la fois ; Échap ferme, le focus revient d'où il vient. */
  var opened = [];
  var modal = {
    open: function (m, trigger) {
      m = typeof m === 'string' ? $(m) : m; if (!m || m.classList.contains('is-open')) return m;
      m.classList.add('is-open'); opened.push({ m: m, back: trigger || document.activeElement });
      if (trigger) trigger.setAttribute('aria-expanded', 'true');
      var box = m.querySelector('.' + P + '-modal__box'), f = m.querySelector('[autofocus], .' + P + '-modal__close, button');
      if (box) anim(box, [{ opacity: 0, translate: '0 10px' }, { opacity: 1, translate: '0 0' }], t(m, 'band'));
      if (f) f.focus({ preventScroll: true });
      emit(m, 'modal', { open: true });
      return m;
    },
    close: function (m) {
      var i = m ? opened.findIndex(function (x) { return x.m === m; }) : opened.length - 1; if (i < 0) return;
      var x = opened.splice(i, 1)[0]; x.m.classList.remove('is-open');
      $$('[aria-expanded="true"][data-core-tcg-toggle="modal"]').forEach(function (b) { if ($(b.getAttribute('data-core-tcg-target')) === x.m) b.setAttribute('aria-expanded', 'false'); });
      if (x.back && x.back.focus) x.back.focus({ preventScroll: true });
      emit(x.m, 'modal', { open: false });
    },
    toggle: function (m, trigger) { m = typeof m === 'string' ? $(m) : m; if (m && m.classList.contains('is-open')) modal.close(m); else modal.open(m, trigger); }
  };

  /* ------------------------------------------------------------------ l'API par attributs (comme Bootstrap)
     data-core-tcg-toggle="modal"  data-core-tcg-target="#touches"          ouvre / ferme une fenêtre
     data-core-tcg-toggle="state"  data-core-tcg-state="hands" data-core-tcg-values="shown hidden"
                                                                            fait tourner data-hands sur le plateau
     data-core-tcg-toggle="side"                                            panneau latéral à gauche / à droite
     data-core-tcg-toggle="tab"    data-core-tcg-target="#onglet"           onglets
     data-core-tcg-dismiss="modal"                                          ferme la fenêtre qui le contient
     data-core-tcg-key="F9"                                                 raccourci clavier : il CLIQUE l'élément */
  function gameOf(el) { return el.closest('.' + P + '-l-game') || root(el); }
  function onClick(ev) {
    var d = ev.target.closest('[data-core-tcg-dismiss="modal"]');
    if (d) { modal.close(d.closest('.' + P + '-modal')); return; }
    if (ev.target.classList && ev.target.classList.contains(P + '-modal') && !ev.target.hasAttribute('data-core-tcg-static')) { modal.close(ev.target); return; }
    var b = ev.target.closest('[data-core-tcg-toggle]'); if (!b || b.disabled) return;
    var kind = b.getAttribute('data-core-tcg-toggle'), g = gameOf(b);
    if (kind === 'modal') modal.toggle(b.getAttribute('data-core-tcg-target'), b);
    else if (kind === 'state') {
      var name = b.getAttribute('data-core-tcg-state'), vals = (b.getAttribute('data-core-tcg-values') || 'on off').split(/\s+/);
      var cur = g.getAttribute('data-' + name) || vals[0], next = vals[(vals.indexOf(cur) + 1) % vals.length];
      g.setAttribute('data-' + name, next); b.setAttribute('aria-pressed', String(next !== vals[0]));
      emit(g, 'state', { name: name, value: next });
    } else if (kind === 'side') {
      var left = g.getAttribute('data-side') === 'left'; g.setAttribute('data-side', left ? 'right' : 'left'); b.setAttribute('aria-pressed', String(!left));
      emit(g, 'state', { name: 'side', value: left ? 'right' : 'left' });
    } else if (kind === 'tab') {
      $$('[data-core-tcg-toggle="tab"]', b.parentElement).forEach(function (x) { var on = x === b; x.setAttribute('aria-selected', String(on)); var p = $(x.getAttribute('data-core-tcg-target')); if (p) p.hidden = !on; });
    }
  }
  function onKey(ev) {
    if (ev.defaultPrevented || ev.ctrlKey || ev.metaKey || ev.altKey) return;
    var tg = ev.target; if (tg && tg.matches && tg.matches('input, textarea, select, [contenteditable="true"]')) return;
    if (ev.key === 'Escape' && opened.length) { ev.preventDefault(); modal.close(); return; }
    var key = ev.key.length === 1 ? ev.key.toUpperCase() : ev.key;
    var hit = $$('[data-core-tcg-key]').filter(function (e) { return e.getAttribute('data-core-tcg-key') === key && !e.disabled && e.offsetParent !== null; });
    /* une fenêtre ouverte garde le clavier pour elle */
    if (opened.length) hit = hit.filter(function (e) { return opened[opened.length - 1].m.contains(e) || e.getAttribute('data-core-tcg-target') === '#' + opened[opened.length - 1].m.id; });
    if (hit.length) { ev.preventDefault(); hit[0].click(); }
  }
  function init(scope) { $$(HAND, scope || document).forEach(layoutHand); }
  document.addEventListener('click', onClick);
  document.addEventListener('keydown', onKey);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { init(); }); else init();

  /* ================================================================== 7 · l'extension */
  var api = {
    version: '0.3.0', prefix: P,
    root: root, cssv: cssv, reduced: reduced, speed: speed, ms: ms, t: t, hold: hold, wait: wait, ease: ease, anim: anim, skip: skip,
    $: $, $$: $$, frag: frag, esc: esc, rect: rect, layer: layer, cardOf: cardOf, box: box, ghost: ghost, fly: fly, emit: emit,
    layoutHand: layoutHand, move: move, enter: enter, leave: leave, batch: batch, rest: rest, flip: flip, shuffle: shuffle, present: present, swapFace: swapFace, fromTemplate: fromTemplate,
    draw: draw, deal: deal, mill: mill, discard: discard, bounce: bounce, toPile: toPile, hide: hide, reveal: reveal, exhaust: exhaust, ready: ready,
    glow: glow, arrow: arrow, clash: clash, destroy: destroy, value: value, count: count, badge: badge, shake: shake, refuse: refuse,
    offer: offer, pick: pick, clearOffer: clearOffer, banner: banner, phase: phase, busy: busy,
    log: log, ask: ask, modal: modal, init: init
  };
  /* register(nom, fn) — un jeu ajoute SES primitives (CoreTcg.register('rollIn', …)) sans toucher au socle.
     Un nom du socle ne se remplace pas : une mécanique propre porte un nom propre. */
  api.register = function (name, fn) {
    if (Object.prototype.hasOwnProperty.call(api, name)) throw new Error('core-tcg : « ' + name + ' » existe déjà dans le socle');
    api[name] = fn; return api;
  };
  global.CoreTcg = api;
})(window);
