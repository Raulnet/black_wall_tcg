/*
 * cp-anim.js — les 25 primitives d'animation du plateau Cyberpunk TCG (thème Night City), en promesses.
 *
 * IMPLÉMENTATION DE RÉFÉRENCE (épreuve). En production, le lecteur des pas d'`advance` appelle ces fonctions dans
 * l'ordre des faits d'un pas ; chacune rend une promesse résolue quand le DOM est dans l'état d'APRÈS. Aucune ne
 * décide d'un état de jeu : elles posent les classes du thème (.is-spent, .cp-mark--lag, data-ext…) que la
 * projection du serveur aurait posées de toute façon.
 *
 * Le temps vient de cp-anim.css (--ca-t-* × --ca-speed). Mouvement réduit (--ca-reduced) : les trajets durent 0, ce
 * qui est MONTRÉ (carte au centre, mot-clef, bannière, bulle) garde sa tenue.
 *
 * Le plateau est une scène mise à l'échelle (.cp-fit, --k) : les pièces en vol se mesurent en pixels d'écran
 * (getBoundingClientRect) et volent dans une couche fixe, hors de la scène ; leurs tailles internes (--cw, --ch)
 * sont celles de la scène multipliées par --k, pour qu'une carte en vol garde la taille qu'on voyait.
 */
(function (global) {
  'use strict';

  /* ------------------------------------------------------------------ le temps */
  function root(el) { return (el && el.closest && (el.closest('.cp-game') || el.closest('.cp-night'))) || document.querySelector('.cp-game') || document.querySelector('.cp-night'); }
  function cssv(el, name) { return getComputedStyle(el).getPropertyValue(name).trim(); }
  function reduced(el) { return cssv(root(el), '--ca-reduced') === '1'; }
  function speed(el) { var s = parseFloat(cssv(root(el), '--ca-speed')); return isNaN(s) ? 1 : s; }
  function ms(el, name) { var v = cssv(root(el), name); return v.endsWith('ms') ? parseFloat(v) : parseFloat(v) * 1000 || 0; }
  /* t() : un TRAJET (nul en mouvement réduit) ; hold() : une TENUE, gardée pour qu'on ait le temps de lire */
  function t(el, name, k) { return reduced(el) ? 0 : ms(el, name) * speed(el) * (k || 1); }
  function hold(el, name, k) { return ms(el, name || '--ca-t-hold') * Math.max(speed(el), speed(el) < .1 ? speed(el) : 1) * (k || 1); }
  function wait(n) { return new Promise(function (r) { setTimeout(r, Math.max(0, n)); }); }
  function ease(el) { return cssv(root(el), '--ca-ease') || 'ease'; }
  function anim(el, frames, dur, opts) {
    if (!dur) { var last = frames[frames.length - 1]; if (opts && opts.fill === 'forwards') Object.assign(el.style, last); return Promise.resolve(); }
    var a = el.animate(frames, Object.assign({ duration: dur, easing: ease(el) }, opts || {}));
    return a.finished.catch(function () {}).then(function () { return a; });
  }
  function rect(el) { return el.getBoundingClientRect(); }
  function $(sel, r) { return (r || document).querySelector(sel); }
  function $$(sel, r) { return Array.prototype.slice.call((r || document).querySelectorAll(sel)); }
  function frag(html) { var d = document.createElement('div'); d.innerHTML = html.trim(); return d.firstElementChild; }
  /* l'échelle de la scène (.cp-fit) : 1 hors du plateau mis à l'échelle (scènes A) */
  function scale(el) { var f = el && el.closest && el.closest('.cp-fit'); return f ? (parseFloat(cssv(f, '--k')) || 1) : 1; }

  /* ------------------------------------------------------------------ la couche des pièces en vol */
  function layer(el) {
    var r = root(el), l = r.querySelector(':scope > .ca-layer');
    if (!l) { l = document.createElement('div'); l.className = 'ca-layer'; l.setAttribute('aria-hidden', 'true'); r.appendChild(l); }
    return l;
  }
  function cardOf(el) { return el.matches && el.matches('.cp-card, .cp-back') ? el : el.querySelector && el.querySelector('.cp-card, .cp-back'); }
  /* Un fantôme : la copie de la pièce, posée dans la couche à l'endroit exact de `r` (pixels d'écran). */
  function ghost(src, r, host) {
    var g = document.createElement('div'); g.className = 'ca-ghost';
    var inner = typeof src === 'string' ? frag(src) : src.cloneNode(true);
    if (inner.removeAttribute) { inner.removeAttribute('data-k'); inner.removeAttribute('id'); inner.style.visibility = ''; }
    var from = typeof src === 'string' ? host : src, k = scale(from), c = from && from.nodeType === 1 ? cardOf(from) : null;
    if (c) { g.style.setProperty('--cw', c.offsetWidth * k + 'px'); g.style.setProperty('--ch', c.offsetHeight * k + 'px'); }
    else { g.style.setProperty('--cw', r.width + 'px'); g.style.setProperty('--ch', r.height + 'px'); }
    if (from && from.nodeType === 1 && from.matches('.cp-die, .cp-gig')) g.style.setProperty('--ds', (from.matches('.cp-die') ? from : from.querySelector('.cp-die')).offsetWidth * k + 'px');
    g.style.left = r.left + 'px'; g.style.top = r.top + 'px'; g.style.width = r.width + 'px'; g.style.height = r.height + 'px';
    g.appendChild(inner); layer(host || src).appendChild(g);
    return g;
  }
  function backHtml(legend) { return '<div class="cp-back' + (legend ? ' cp-back--legend' : '') + '"></div>'; }
  /* le vol : de r0 à r1, en translation + échelle ; `swap` change la face à mi-course (retourner en route) */
  function fly(g, r0, r1, dur, swap) {
    var dx = r1.left - r0.left, dy = r1.top - r0.top, sx = r1.width / (r0.width || 1), sy = r1.height / (r0.height || 1);
    var p = anim(g, [{ transform: 'translate(0,0) scale(1,1)' }, { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(' + sx + ',' + sy + ')' }], dur, { fill: 'forwards' });
    function put() { var n = typeof swap === 'string' ? frag(swap) : swap.cloneNode(true); n.style.visibility = ''; if (n.removeAttribute) n.removeAttribute('data-k'); g.replaceChild(n, g.firstElementChild); }
    if (swap && dur) { anim(g.firstElementChild, [{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)', offset: .5 }, { transform: 'scaleX(1)' }], dur); setTimeout(put, dur / 2); }
    else if (swap) put();
    return p;
  }

  /* La main est un éventail : chaque carte porte --i, la main --n. On les recalcule après chaque arrivée/départ. */
  function relayoutHand(h) {
    if (!h || !h.classList || !(h.classList.contains('cp-hand') || h.classList.contains('cp-hand-top'))) return;
    var cs = Array.prototype.slice.call(h.children); h.style.setProperty('--n', cs.length);
    cs.forEach(function (c, i) { c.style.setProperty('--i', i); });
  }
  function handOf(el) { var h = el && el.closest && el.closest('.cp-hand, .cp-hand-top'); return h || null; }
  /* l'unité qui se déplace : la carte, ou sa case (.cp-spot) avec ce qu'elle porte (marques, Gears) */
  function unit(el) { return (el.closest && el.closest('.cp-hcard')) || (el.closest && el.closest('.cp-spot')) || el; }
  function busy(el, on) { var r = root(el); if (r) r.classList.toggle('ca-busy', on); }

  /* =================================================================== LES PRIMITIVES */

  /* 1 · Déplacement — une pièce change de zone ; le trajet se mesure (FLIP), rien n'est écrit d'avance.
     opts.before : où l'insérer ; opts.prepare(el) : la changer avant l'arrivée ; opts.from : élément de départ (une carte
     qui SORT d'une pile) ; opts.face : 'up' (part dos, arrive face) ou 'down' (part face, arrive dos). */
  function move(el, dest, opts) {
    opts = opts || {};
    var r0 = opts.from ? rect(opts.from) : rect(el), fromHand = handOf(el);
    var g = ghost(opts.face === 'up' ? backHtml(opts.legend) : el, r0, opts.face === 'up' ? dest : null);
    if (opts.prepare) opts.prepare(el);
    if (dest) dest.insertBefore(el, opts.before || null);
    relayoutHand(fromHand); relayoutHand(dest);
    el.style.visibility = 'hidden';
    var r1 = rect(el);
    return fly(g, r0, r1, t(el, '--ca-t-move'), opts.face === 'up' ? el : opts.face === 'down' ? backHtml(opts.legend) : null).then(function () {
      el.style.visibility = ''; g.remove(); return el;
    });
  }
  /* 1 bis · Sortie — la pièce part vers une pile (trash, deck) et quitte le DOM ; la pile compte +n. */
  function leave(el, pileZone, opts) {
    opts = opts || {};
    var u = opts.self ? el : unit(el), r0 = rect(u), tgt = $('.cp-pile', pileZone) || pileZone, r1 = rect(tgt);
    var top = $('.cp-pile > .cp-card, .cp-pile > .cp-back', pileZone), rt = top ? rect(top) : r1;
    var g = ghost(u, r0), fromHand = handOf(u), n = 1 + (u.querySelectorAll ? u.querySelectorAll('[data-gear]').length : 0);
    u.remove(); relayoutHand(fromHand);
    return fly(g, r0, { left: rt.left, top: rt.top, width: rt.width * (r0.width / (cardOf(g) ? cardOf(g).getBoundingClientRect().width || r0.width : r0.width)), height: rt.height }, t(pileZone, '--ca-t-move'), opts.down ? backHtml() : null)
      .then(function () {
        g.remove();
        if (opts.top !== false && top && cardOf(el) && cardOf(el).classList.contains('cp-card') && !opts.down) {   /* la pile face visible montre sa nouvelle carte du dessus */
          var c = cardOf(el).cloneNode(true); c.removeAttribute('data-k'); c.removeAttribute('data-hl'); c.removeAttribute('data-atk'); c.removeAttribute('data-tgt'); c.classList.remove('is-attacker', 'is-target', 'ca-dying');
          var pw = c.querySelector('.cp-card__power.is-up, .cp-card__power.is-down'); if (pw && c.classList.contains('has-img')) pw.remove();
          top.replaceWith(c);
        }
        var cnt = $('.cp-count', pileZone); return cnt ? count(cnt, (+cnt.textContent || 0) + n) : null;
      });
  }
  /* 1 ter · Entrée — une carte sort d'une pile (deck) vers une zone, face cachée ou se retournant en route. */
  function enter(el, pileZone, dest, opts) {
    opts = opts || {};
    var p = $('.cp-pile', pileZone) || pileZone, cnt = $('.cp-count', pileZone);
    if (cnt) count(cnt, Math.max(0, (+cnt.textContent || 0) - 1));
    return move(el, dest, { from: p, face: opts.face || 'up', before: opts.before, legend: opts.legend });
  }

  /* 2 · Lot — N pièces du même geste, un trajet décalé : on les compte en les regardant passer. */
  function batch(items, fn) {
    var st = items.length ? t(items[0] && items[0].nodeType ? items[0] : null, '--ca-t-stagger') : 0;
    return Promise.all(items.map(function (it, i) { return wait(i * st).then(function () { return fn(it, i); }); }));
  }

  /* 3 · Dépenser / redresser — la rotation EST l'état (thème, .cp-spot.is-spent) ; ici on n'en fait que le geste. */
  function spend(els, on) {
    els = [].concat(els);
    return batch(els, function (el) {
      var s = el.classList.contains('cp-spot') ? el : el.closest('.cp-spot');
      if (!s || s.classList.contains('is-spent') === on) return null;
      s.classList.toggle('is-spent', on); return wait(t(s, '--ca-t-spend'));
    });
  }

  /* 4 · Retourner — deux demi-temps sur l'axe vertical, sans 3D. swap(el) pose la nouvelle face au milieu. */
  function flip(el, swap) {
    var d = t(el, '--ca-t-flip') / 2;
    return anim(el, [{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], d, { easing: 'ease-in' }).then(function () {
      var n = swap ? swap(el) : null; var tgt = n || el;
      return anim(tgt, [{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], d, { easing: 'ease-out' }).then(function () { return tgt; });
    });
  }

  /* 5 · Mélanger — la pile se coupe en deux paquets qui s'entrecroisent ; rien ne bouge ailleurs. */
  function shuffle(pileZone) {
    var p = $('.cp-pile', pileZone) || pileZone, r = rect(p), d = t(p, '--ca-t-shuffle');
    if (!d) return Promise.resolve();
    var a = ghost(p, r), b = ghost(p, r); p.style.visibility = 'hidden';
    var w = r.width * .42, frames = function (s) { return [{ transform: 'translateX(0)' }, { transform: 'translateX(' + (s * w) + 'px) rotate(' + (s * 4) + 'deg)' }, { transform: 'translateX(0)' }]; };
    var run = function (i) { return i >= 3 ? Promise.resolve() : Promise.all([anim(a, frames(-1), d * 2), anim(b, frames(1), d * 2)]).then(function () { return run(i + 1); }); };
    return run(0).then(function () { a.remove(); b.remove(); p.style.visibility = ''; });
  }

  /* 6 · Montrer au centre — la carte quitte sa place, se montre au centre de la table (la bande des Gigs), le
     temps de la lire ; opts.during() se joue pendant la tenue (le paiement), opts.say l'étiquette au-dessus. La
     promesse rend une poignée : to(dest) la pose dans une zone, out(pile) la range dans une pile, back() la renvoie. */
  function center(el) {
    var host = root(el), band = $('.cp-gigs', host) || $('[data-center]', host) || host, rb = rect(band);
    var k = scale(band), c = cardOf(el), cw = (c ? c.offsetWidth : 80) * k * 2.1, ch = (c ? c.offsetHeight : 112) * k * 2.1;
    return { left: rb.left + rb.width / 2 - cw / 2, top: rb.top + rb.height / 2 - ch / 2, width: cw, height: ch };
  }
  function present(el, opts) {
    opts = opts || {};
    /* opts.at : l'élément d'où elle part vraiment (le fantôme d'un glisser-déposer, lâché au centre) */
    var u = unit(el), r0 = rect(opts.at || (opts.face === 'up' ? (opts.from || u) : u)), rc = center(el), fromHand = handOf(u);
    var g = ghost(opts.face === 'up' ? backHtml(opts.legend) : (u.classList.contains('cp-hcard') ? cardOf(u) : u), r0, opts.face === 'up' ? el : null);
    g.classList.add('ca-shown');
    if (u.classList.contains('cp-hcard') || opts.detach) { u.remove(); relayoutHand(fromHand); } else u.style.visibility = 'hidden';
    var tag = null;
    return fly(g, r0, rc, t(el, '--ca-t-move'), opts.face === 'up' ? cardOf(el) : null).then(function () {
      if (opts.say) { tag = frag('<span class="ca-say">' + opts.say + '</span>'); g.appendChild(tag); }
      return Promise.all([wait(hold(el, '--ca-t-hold')), opts.during ? opts.during() : null]);
    }).then(function () {
      if (tag) tag.remove();
      function land(r1, swap) { return fly(g, rc, r1, t(el, '--ca-t-move'), swap).then(function () { g.remove(); }); }
      return {
        ghost: g, rect: rc,
        /* to(dest) : la carte arrive dans une zone (prepare : son visage d'arrivée) */
        to: function (dest, o) {
          o = o || {}; var c = cardOf(el); if (o.prepare) o.prepare(c);
          var node = o.node || c; if (dest) dest.insertBefore(node, o.before || null); relayoutHand(dest);
          node.style.visibility = 'hidden'; var r1 = rect(node);
          return fly(g, rc, r1, t(el, '--ca-t-move'), o.face === 'down' ? backHtml() : null).then(function () { node.style.visibility = ''; g.remove(); return node; });
        },
        out: function (pileZone, o) {
          o = o || {}; var p = $('.cp-pile', pileZone) || pileZone, r1 = rect(p), top = $('.cp-pile > .cp-card', pileZone);
          return land(r1, o.down ? backHtml() : null).then(function () {
            if (top && !o.down) { var c = cardOf(el).cloneNode(true); c.removeAttribute('data-k'); top.replaceWith(c); }
            var cnt = $('.cp-count', pileZone); return cnt ? count(cnt, (+cnt.textContent || 0) + 1) : null;
          });
        },
        back: function () { u.style.visibility = ''; return land(rect(u)); }
      };
    });
  }

  /* 7 · Illumination — un effet s'active : deux anneaux s'écartent, le mot-clef sort au-dessus et TIENT. */
  function glow(el, say) {
    var host = el.classList.contains('cp-spot') ? cardOf(el) : el;
    var tag = null, d = t(host, '--ca-t-glow'), L = layer(host);
    function ring() {
      var r = rect(host), o = document.createElement('span'); o.className = 'ca-ring';
      o.style.left = r.left + 'px'; o.style.top = r.top + 'px'; o.style.width = r.width + 'px'; o.style.height = r.height + 'px'; L.appendChild(o);
      return anim(o, [{ opacity: 1, transform: 'scale(1)' }, { opacity: 0, transform: 'scale(1.22)' }], d || 1).then(function () { o.remove(); });
    }
    if (say) { var r = rect(host); tag = document.createElement('span'); tag.className = 'ca-say ca-say--fixed'; tag.innerHTML = say; L.appendChild(tag);
      tag.style.left = (r.left + r.width / 2) + 'px'; tag.style.top = (r.top - 8) + 'px';
      anim(tag, [{ opacity: 0, transform: 'translate(-50%, -80%)' }, { opacity: 1, transform: 'translate(-50%, -100%)' }], t(host, '--ca-t-mark'), { fill: 'forwards' }); }
    return ring().then(ring).then(function () { return say ? wait(hold(host)) : null; }).then(function () { if (tag) tag.remove(); return el; });
  }

  /* 8 · Flèche — de la source vers la cible ; rend une poignée avec retract(). seat : couleur du joueur qui agit. */
  function arrow(src, tgt, seat) {
    var L = layer(src), NS = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(NS, 'svg'); svg.setAttribute('class', 'ca-arrow'); svg.dataset.seat = seat || 'p1';
    var a = rect(src), b = rect(tgt), up = a.top > b.top;
    var x1 = a.left + a.width / 2, y1 = up ? a.top : a.bottom, x2 = b.left + b.width / 2, y2 = up ? b.bottom + 6 : b.top - 6;
    var mx = (x1 + x2) / 2 + (x1 === x2 ? 40 : 0), my = (y1 + y2) / 2 - (up ? 30 : -30);
    var d = 'M ' + x1 + ' ' + y1 + ' Q ' + mx + ' ' + my + ' ' + x2 + ' ' + y2;
    var halo = document.createElementNS(NS, 'path'); halo.setAttribute('d', d); halo.setAttribute('class', 'ca-arrow__halo');
    var path = document.createElementNS(NS, 'path'); path.setAttribute('d', d);
    var ang = Math.atan2(y2 - my, x2 - mx), s = 13;
    var head = document.createElementNS(NS, 'polygon');
    head.setAttribute('points', [x2, y2, x2 - s * Math.cos(ang - .45), y2 - s * Math.sin(ang - .45), x2 - s * Math.cos(ang + .45), y2 - s * Math.sin(ang + .45)].join(' '));
    svg.appendChild(halo); svg.appendChild(path); svg.appendChild(head); L.appendChild(svg);
    var len = path.getTotalLength(), dur = t(src, '--ca-t-arrow');
    [halo, path].forEach(function (p) { p.style.strokeDasharray = len; p.style.strokeDashoffset = len; });
    head.style.opacity = 0;
    return Promise.all([halo, path].map(function (p) { return anim(p, [{ strokeDashoffset: len }, { strokeDashoffset: 0 }], dur, { fill: 'forwards' }); }))
      .then(function () { head.style.opacity = 1; return { el: svg, retract: function () {
        head.style.opacity = 0;
        return Promise.all([halo, path].map(function (p) { return anim(p, [{ strokeDashoffset: 0 }, { strokeDashoffset: len }], dur * .6, { fill: 'forwards' }); }))
          .then(function () { svg.remove(); });
      } }; });
  }

  /* 9 · Choc — au centre de la table : les deux power entrent chacun de leur côté, le « VS » frappe, le résultat
     s'écrit sous chacun (GAGNE / PERD, ou DEUX PERDANTS). Rend une poignée close(). */
  function clash(hostEl, a, b, result) {
    var L = layer(hostEl), rc = center(hostEl), box = frag('<div class="ca-clash" role="status"><span class="ca-clash__side" data-seat="' + a.seat + '"><small>' + a.label + '</small><b>' + a.power + '</b><em></em></span>' +
      '<i>VS</i><span class="ca-clash__side" data-seat="' + b.seat + '"><small>' + b.label + '</small><b>' + b.power + '</b><em></em></span></div>');
    box.style.left = (rc.left + rc.width / 2) + 'px'; box.style.top = (rc.top + rc.height / 2) + 'px'; L.appendChild(box);
    var s = box.querySelectorAll('.ca-clash__side'), d = t(hostEl, '--ca-t-clash');
    return Promise.all([
      anim(s[0], [{ transform: 'translateX(-60px)', opacity: 0 }, { transform: 'none', opacity: 1 }], d),
      anim(s[1], [{ transform: 'translateX(60px)', opacity: 0 }, { transform: 'none', opacity: 1 }], d)
    ]).then(function () { return anim(box.querySelector('i'), [{ transform: 'scale(2.4)' }, { transform: 'scale(1)' }], d * .5); })
      .then(function () {
        s[0].querySelector('em').textContent = result[0]; s[1].querySelector('em').textContent = result[1];
        s[0].dataset.res = result[0] === 'GAGNE' ? 'win' : 'lose'; s[1].dataset.res = result[1] === 'GAGNE' ? 'win' : 'lose';
        return shake(box, .5);
      })
      .then(function () { return wait(hold(hostEl)); })
      .then(function () { return { close: function () { return anim(box, [{ opacity: 1 }, { opacity: 0 }], t(hostEl, '--ca-t-mark')).then(function () { box.remove(); }); } }; });
  }

  /* 10 · Destruction (defeated) — le tampon frappe, la carte secoue et se ternit, PUIS elle part au trash de son
     propriétaire, ses Gears avec elle. Un simple départ au trash (défausse, Program résolu) n'a pas de tampon. */
  function destroy(el, trashZone, opts) {
    opts = opts || {};
    var c = cardOf(el.closest('.cp-spot') || el) || el, s = document.createElement('span'); s.className = 'ca-stamp'; s.textContent = opts.word || 'DEFEATED';
    c.appendChild(s); var d = t(c, '--ca-t-destroy');
    return anim(s, [{ transform: 'translate(-50%, -50%) rotate(-14deg) scale(2)', opacity: 0 }, { transform: 'translate(-50%, -50%) rotate(-14deg) scale(1)', opacity: 1 }], d * .4, { fill: 'forwards' })
      .then(function () { return Promise.all([glitch(c, 1.2), shake(unit(c), .8)]); })
      .then(function () { c.classList.add('ca-dying'); return wait(hold(c, '--ca-t-hold', .4)); })
      .then(function () { return glitch(c, .5); })
      .then(function () {
        s.remove(); c.classList.remove('ca-dying'); var sp = unit(c), m = sp.querySelector && sp.querySelector('.cp-marks'); if (m) m.remove();
        if (opts.removed) return remove(c, opts.removed);
        return trashZone ? (sp.querySelector && sp.querySelector('[data-gear]') ? gearsFollow(sp, trashZone) : leave(c, trashZone)) : null;
      });
  }


  /* G · Glitch — le signal décroche : la pièce se tranche en bandes horizontales, deux copies teintées (cyan, rouge)
     glissent de quelques pixels, puis tout se recale. Réservé à trois moments : une bannière qui entre ou sort, une
     carte vaincue, la défaite. Jamais un flash de lumière, jamais en boucle ; supprimé en mouvement réduit (t() = 0). */
  var SLICES = [[8, 70, -9], [46, 34, 7], [72, 10, -5], [20, 62, 10], [56, 22, -7], [0, 86, 6], [82, 4, -4], [34, 48, 8]];
  function glitch(el, k) {
    var d = t(el, '--ca-t-glitch', k || 1);
    if (!d || !el) return Promise.resolve();
    var w = el.offsetWidth, h = el.offsetHeight, copies = [], ov = el.style.overflow;
    el.style.overflow = 'visible';   /* les bandes débordent un peu du cadre : c'est le décrochage qu'on voit */
    ['c', 'r'].forEach(function (tone, j) {
      var c = el.cloneNode(true);
      c.removeAttribute('id'); c.removeAttribute('data-k'); c.removeAttribute('role'); c.setAttribute('aria-hidden', 'true');
      $$('.ca-glitch, .ca-stamp, .cp-marks', c).forEach(function (x) { x.remove(); });
      c.classList.add('ca-glitch', 'ca-glitch--' + tone);
      c.style.cssText += ';position:absolute;left:0;top:0;width:' + w + 'px;height:' + h + 'px;margin:0;transform:none;translate:none;rotate:none;';
      el.appendChild(c); copies.push(c);
      var frames = SLICES.map(function (sl, i) {
        var q = SLICES[(i + (j ? 3 : 0)) % SLICES.length];
        return { clipPath: 'inset(' + q[0] + '% 0 ' + q[1] + '% 0)', translate: (j ? -q[2] : q[2]) + 'px 0', easing: 'steps(1, end)' };
      });
      frames.push({ clipPath: 'inset(50% 0 50% 0)', translate: '0 0' });
      anim(c, frames, d);
    });
    var jit = SLICES.map(function (q, i) { return { translate: (i % 3 === 2 ? Math.round(q[2] / 3) : 0) + 'px 0', easing: 'steps(1, end)' }; });
    jit.push({ translate: '0 0' });
    return anim(el, jit, d).then(function () { copies.forEach(function (c) { c.remove(); }); el.style.overflow = ov; });
  }

  /* 11 · Valeur qui change — power, coût, compteur : la valeur gonfle, l'écart s'envole à côté. Le signe est écrit. */
  function value(el, to, opts) {
    opts = opts || {};
    var from = parseFloat(el.textContent), nto = parseFloat(to), dir = isNaN(from) || isNaN(nto) ? null : (nto > from ? 'up' : nto < from ? 'down' : null);
    if (opts.html) el.innerHTML = opts.html; else el.textContent = to;
    if (opts.cls !== undefined) { el.classList.remove('is-up', 'is-down'); if (opts.cls) el.classList.add(opts.cls); }
    var p = anim(el, [{ transform: 'scale(1)' }, { transform: 'scale(1.4)' }, { transform: 'scale(1)' }], t(el, '--ca-t-value'));
    if (dir && opts.delta !== false) {
      var r = rect(el), dl = document.createElement('span'), L = layer(el), dv = nto - from;
      dl.className = 'ca-delta'; dl.dataset.dir = dir; dl.textContent = (dv > 0 ? '+' : '−') + Math.abs(dv);
      dl.style.left = (r.right + 4) + 'px'; dl.style.top = (r.top - 4) + 'px'; L.appendChild(dl);
      anim(dl, [{ opacity: 0, transform: 'translateY(0)' }, { opacity: 1, transform: 'translateY(' + (dir === 'up' ? -10 : 10) + 'px)', offset: .25 }, { opacity: 0, transform: 'translateY(' + (dir === 'up' ? -20 : 20) + 'px)' }],
        Math.max(t(el, '--ca-t-value') * 4, reduced(el) ? 0 : 800)).then(function () { dl.remove(); });
      if (reduced(el)) setTimeout(function () { dl.remove(); }, hold(el));
    }
    return p.then(function () { return el; });
  }
  function count(el, n) { return value(el, String(n), { delta: false }); }
  /* le power courant d'une carte (8.7) : il se pose sur le power imprimé, ou s'en va quand il le retrouve */
  function power(cardEl, to, printed) {
    var c = cardOf(cardEl), pw = c.querySelector('.cp-card__power');
    if (to === printed) { if (pw && c.classList.contains('has-img')) return anim(pw, [{ opacity: 1 }, { opacity: 0 }], t(c, '--ca-t-mark')).then(function () { pw.remove(); }); if (pw) return value(pw, String(to), { cls: '' }); return Promise.resolve(); }
    if (!pw) { pw = document.createElement('span'); pw.className = 'cp-card__power'; pw.textContent = printed; c.appendChild(pw); }
    return value(pw, String(to), { cls: to > printed ? 'is-up' : 'is-down' });
  }

  /* 12 · Badge — mot-clef, verrou, durée, « en attente », « utilisé » : il entre sur la carte et y reste ; il ne clignote jamais. */
  function marks(el) {
    var sp = el.classList.contains('cp-spot') ? el : el.closest('.cp-spot');
    if (!sp) { sp = el; }
    var m = sp.querySelector(':scope > .cp-marks'); if (!m) { m = document.createElement('div'); m.className = 'cp-marks'; sp.appendChild(m); }
    return m;
  }
  function badge(el, cls, text, on) {
    var m = marks(el);
    if (on === false) {
      var b = typeof text === 'string' ? Array.prototype.filter.call(m.children, function (x) { return x.textContent === text; })[0] : text; if (!b) return Promise.resolve();
      return anim(b, [{ opacity: 1, transform: 'scale(1)' }, { opacity: 0, transform: 'scale(.6)' }], t(el, '--ca-t-mark', .6)).then(function () { b.remove(); if (!m.children.length) m.remove(); });
    }
    var x = document.createElement('span'); x.className = 'cp-mark' + (cls ? ' cp-mark--' + cls : ''); x.textContent = text; m.appendChild(x);
    return anim(x, [{ opacity: 0, transform: 'translateY(-8px) scale(1.3)' }, { opacity: 1, transform: 'none' }], t(el, '--ca-t-mark')).then(function () { return x; });
  }

  /* 13 · Surlignage — les candidates s'entourent l'une après l'autre ; la choisie passe au jaune, les autres s'éteignent. */
  function offer(els) {
    els = [].concat(els);
    return Promise.all(els.map(function (el, i) {
      return wait(i * t(el, '--ca-t-offer-step')).then(function () { el.classList.add('ca-offer', 'ca-offer-in'); return wait(t(el, '--ca-t-offer')); })
        .then(function () { el.classList.remove('ca-offer-in'); });
    }));
  }
  function pick(el, others, keep) {
    [].concat(others || []).forEach(function (o) { if (o !== el && !keep) o.classList.remove('ca-offer'); });
    el.classList.remove('ca-offer'); el.classList.add('ca-picked');
    return anim(el, [{ transform: 'scale(1)' }, { transform: 'scale(.96)' }, { transform: 'scale(1)' }], t(el, '--ca-t-offer') * 2).then(function () { return el; });
  }
  function clearOffer(scope) { $$('.ca-offer, .ca-picked', scope).forEach(function (e) { e.classList.remove('ca-offer', 'ca-picked'); }); }

  /* 14 · Bannière — tour, attaque, overtime, début et fin de partie. Les phases n'en ont PAS : leur segment s'allume.
     opts.stay : la bannière reste (fin de partie). */
  function banner(host, title, sub, opts) {
    opts = opts || {};
    var play = host.classList.contains('cp-bd__play') ? host : ($('.cp-bd__play', host) || host);
    var b = frag('<div class="ca-banner' + (opts.cls ? ' ' + opts.cls : '') + '" role="status"><b>' + title + '</b>' + (sub ? '<span>' + sub + '</span>' : '') + '</div>');
    play.appendChild(b);
    var d = t(host, '--ca-t-band');
    /* elle s'ouvre du centre, le signal décroche une fois (G), elle tient ; elle sort en décrochant, puis se referme */
    var gk = /--loss/.test(opts.cls || '') ? 1.6 : 1;
    return anim(b, [{ clipPath: 'inset(0 50% 0 50%)' }, { clipPath: 'inset(0 0 0 0)' }], d).then(function () { return glitch(b, gk); }).then(function () {
      if (opts.stay) return b;
      return wait(hold(host, '--ca-t-banner', .7)).then(function () { return glitch(b, .6); })
        .then(function () { return reduced(host) ? anim(b, [{ opacity: 1 }, { opacity: 0 }], 200) : anim(b, [{ clipPath: 'inset(0 0 0 0)' }, { clipPath: 'inset(48% 0 48% 0)', offset: .6 }, { clipPath: 'inset(50% 50% 50% 50%)' }], d * .6); })
        .then(function () { b.remove(); });
    });
  }
  /* indicateur de phase (pas de bannière) : le segment s'allume, son étape s'écrit à sa suite */
  function phase(game, name, step) {
    var ps = $$('.cp-phase', game), on = null;
    ps.forEach(function (p) { var hit = p.dataset.phase === name; p.classList.toggle('is-on', hit); if (hit) { on = p; p.setAttribute('aria-current', 'step'); } else p.removeAttribute('aria-current'); });
    if (!on) return Promise.resolve();
    on.innerHTML = name.toUpperCase() + (step ? '<span class="ca-crumb"> › ' + step + '</span>' : '');
    return anim(on, [{ transform: 'scaleX(.6)', opacity: .3 }, { transform: 'none', opacity: 1 }], t(game, '--ca-t-band'));
  }


  /* F · Fenêtre — une fenêtre du plateau (mulligan, trash, détail) s'ouvre : le voile se pose, la boîte monte de 12 px.
     Elle se ferme à l'envers. C'est l'attribut data-modal du plateau qui est l'état ; l'animation n'en fait que le geste. */
  function modal(game, name, on) {
    var box = name ? $('.cp-modal[data-modal="' + name + '"]', game) : $('.cp-modal[data-modal="' + game.dataset.modal + '"]', game);
    if (!box) { game.dataset.modal = on ? name : ''; return Promise.resolve(); }
    var inner = box.firstElementChild, d = t(game, '--ca-t-band');
    if (on) {
      game.dataset.modal = name;
      return Promise.all([anim(box, [{ opacity: 0 }, { opacity: 1 }], d), anim(inner, [{ opacity: 0, translate: '0 12px' }, { opacity: 1, translate: '0 0' }], d)])
        .then(function () { var b = $('button:not([disabled]):not(.cp-modal__close)', inner); if (b) b.focus({ preventScroll: true }); return inner; });
    }
    return Promise.all([anim(box, [{ opacity: 1 }, { opacity: 0 }], d * .7), anim(inner, [{ translate: '0 0' }, { translate: '0 12px' }], d * .7)])
      .then(function () { game.dataset.modal = ''; });
  }

  /* 15 · Refus — la pièce secoue NON, la bulle dit ce qui manque. Seul le joueur concerné le voit. */
  function shake(el, k) {
    return anim(el, [{ translate: '0 0' }, { translate: '-7px 0' }, { translate: '6px 0' }, { translate: '-4px 0' }, { translate: '3px 0' }, { translate: '0 0' }], t(el, '--ca-t-shake', k || 1));
  }
  function refuse(el, html) {
    var r = rect(el), L = layer(el), b = document.createElement('div');
    b.className = 'ca-bubble'; b.setAttribute('role', 'alert'); b.innerHTML = html; L.appendChild(b);
    b.style.left = Math.max(8, r.left) + 'px'; b.style.top = (r.top - b.offsetHeight - 12) + 'px';
    el.classList.add('ca-refused');
    return shake(el).then(function () { return wait(hold(el, '--ca-t-bubble')); }).then(function () {
      el.classList.remove('ca-refused'); return anim(b, [{ opacity: 1 }, { opacity: 0 }], 200);
    }).then(function () { b.remove(); });
  }

  /* ------------------------------------------------------------------ les dés (16 à 20) */
  var SVGS = {};   /* le tracé à facettes d'un dé : copié d'un dé du même type déjà sur la page — le html en est la source */
  function dieSvg(d) {
    if (SVGS[d]) return SVGS[d];
    var el = document.querySelector('.cp-die[data-d="' + d + '"] svg'), sq = '50,6 94,50 50,94 6,50';
    SVGS[d] = el ? el.outerHTML : '<svg viewBox="0 0 100 100" aria-hidden="true"><g class="cp-die__solid"><polygon class="cp-die__f cp-die__f--3" points="' + sq + '"/><polygon class="cp-die__edge" points="' + sq + '"/></g></svg>';
    return SVGS[d];
  }
  function dieHtml(d, v) {
    return '<div class="cp-die" data-d="' + d + '" role="img" aria-label="d' + d + ', valeur ' + v + '">' + dieSvg(d) + '<span class="cp-die__v">' + v + '</span></div>';
  }
  /* MAX / MIN : dit un instant au-dessus du dé quand il atteint sa face extrême (le libellé permanent est dans « Détail des dés ») */
  function extTag(host, ext) {
    if (!ext) return Promise.resolve();
    var tg = frag('<span class="ca-ext' + (ext === 'min' ? ' ca-ext--min' : '') + '">' + ext.toUpperCase() + '</span>'); host.appendChild(tg);
    return anim(tg, [{ opacity: 0, translate: '-50% 6px' }, { opacity: 1, translate: '-50% 0' }], t(host, '--ca-t-mark'))
      .then(function () { return wait(hold(host, '--ca-t-hold', .9)); }).then(function () { return anim(tg, [{ opacity: 1 }, { opacity: 0 }], t(host, '--ca-t-mark')); }).then(function () { tg.remove(); });
  }
  function gigHtml(d, v, owner) {
    var ext = v === d ? 'max' : v === 1 ? 'min' : '';
    return '<div class="cp-gig" data-ext="' + ext + '"' + (owner ? ' data-owner="' + owner + '"' : '') + '><span class="cp-pick-n">✓</span>' + dieHtml(d, v) +
      '<span class="cp-gig__cap">d' + d + (ext ? '<b>' + ext.toUpperCase() + '</b>' : '') + '</span></div>';
  }
  /* 16 · Lancer — le dé quitte la table, tourne sur lui-même (deux tours), retombe et rebondit une fois ; son ombre le
     suit dessous. Le chiffre reste droit et défile pendant le vol, puis s'arrête sur la face tirée. at : l'élément
     au-dessus duquel il est lancé. La promesse rend le fantôme, posé, que l'appelant emmène ou retire. */
  function roll(at, d, v, seat) {
    var r = rect(at), k = scale(at), size = Math.max(r.width, (parseFloat(cssv(at.closest('.cp-night') || at, '--ds')) || 56) * k);
    var g = ghost(dieHtml(d, '?'), { left: r.left + r.width / 2 - size / 2, top: r.top + r.height / 2 - size / 2, width: size, height: size }, at);
    g.classList.add('ca-rolling'); if (seat) g.dataset.seat = seat;
    g.style.setProperty('--ds', size + 'px');
    var die = g.firstElementChild, solid = die.querySelector('.cp-die__solid'), vEl = g.querySelector('.cp-die__v'), dur = t(at, '--ca-t-roll');
    if (!dur) { vEl.textContent = v; return Promise.resolve(g); }
    var sh = document.createElement('span'); sh.className = 'ca-roll-shadow'; g.insertBefore(sh, die);
    var last = 0, timer = setInterval(function () { var n; do { n = 1 + Math.floor(Math.random() * d); } while (n === last && d > 1); last = n; vEl.textContent = n; }, 70);
    var up = size * .85;
    anim(sh, [{ scale: '.9', opacity: .6 }, { scale: '.4', opacity: .2, offset: .36 }, { scale: '1', opacity: .65, offset: .7 }, { scale: '.8', opacity: .4, offset: .85 }, { scale: '1', opacity: .6 }], dur);
    anim(solid, [{ rotate: '0deg' }, { rotate: '560deg', offset: .7 }, { rotate: '720deg' }], dur, { easing: 'cubic-bezier(.2,.6,.3,1)' });
    return anim(die, [{ translate: '0 0', scale: '.8' }, { translate: '0 ' + (-up) + 'px', scale: '1.25', offset: .36 }, { translate: '0 0', scale: '1', offset: .7 },
        { translate: '0 ' + (-up * .2) + 'px', scale: '1.05', offset: .85 }, { translate: '0 0', scale: '1' }], dur, { easing: 'linear' })
      .then(function () { clearInterval(timer); vEl.textContent = v; sh.remove(); return anim(vEl, [{ scale: '1.7' }, { scale: '1' }], t(at, '--ca-t-value')); })
      .then(function () { return g; });
  }
  /* 16 + 18 · Roll in — le dé roule au-dessus de son icône du fixer, puis passe dans le Gig area ; l'icône reste en creux. */
  function rollIn(fixerDie, gigArea, v, owner) {
    var d = +fixerDie.dataset.d;
    return roll(fixerDie, d, v, owner).then(function (g) {
      fixerDie.classList.add('is-gone'); fixerDie.classList.remove('ca-offer', 'ca-picked', 'is-picked');
      var gig = frag(gigHtml(d, v, owner)); var empty = $('.cp-gigs__empty', gigArea); if (empty) empty.remove();
      gigArea.appendChild(gig); gig.style.visibility = 'hidden';
      var r1 = rect(gig.querySelector('.cp-die')), r0 = rect(g);
      return fly(g, r0, r1, t(gigArea, '--ca-t-move')).then(function () { g.remove(); gig.style.visibility = ''; extTag(gig, gig.dataset.ext); return gig; });
    });
  }
  /* 17 · Dé qui change de valeur — sur place : le polyèdre bascule d'une face (vers la droite s'il monte, vers la gauche
     s'il descend) et revient, le chiffre change au milieu, l'écart s'envole ; MAX / MIN se dit un instant. */
  function dieValue(gig, v) {
    var die = gig.querySelector('.cp-die'), d = +die.dataset.d, el = die.querySelector('.cp-die__v'), from = +el.textContent;
    if (v === from) return shake(die, .4).then(function () { return gig; });    /* ajustement impossible : rebond discret (5.7.5) */
    var ext = v === d ? 'max' : v === 1 ? 'min' : ''; gig.dataset.ext = ext;
    var cap = gig.querySelector('.cp-gig__cap'); if (cap) cap.innerHTML = 'd' + d + (ext ? '<b>' + ext.toUpperCase() + '</b>' : '');
    var solid = die.querySelector('.cp-die__solid') || die, dur = t(die, '--ca-t-die'), a = (v > from ? 1 : -1) * 32;
    var turn = anim(solid, [{ rotate: '0deg', scale: '1' }, { rotate: a + 'deg', scale: '.8', offset: .5 }, { rotate: '0deg', scale: '1' }], dur);
    return Promise.all([turn, wait(dur / 2).then(function () { return value(el, String(v)); })])
      .then(function () { die.setAttribute('aria-label', 'd' + d + ', valeur ' + v); extTag(gig, ext); return gig; });
  }
  /* 18 · Dé qui change de côté — tous les dés choisis partent ENSEMBLE (vol), ou deux dés se croisent (swap).
     Ils gardent leur valeur et la couleur de leur propriétaire (data-owner). */
  function dieMove(gigs, dest) {
    gigs = [].concat(gigs);
    var r0 = gigs.map(function (g) { return rect(g); }), gh = gigs.map(function (g, i) { return ghost(g, r0[i]); });
    gigs.forEach(function (g) { g.classList.remove('is-picked'); var p = g.querySelector('.is-picked, .ca-picked, .ca-offer'); if (p) p.classList.remove('is-picked', 'ca-picked', 'ca-offer'); g.classList.remove('ca-picked', 'ca-offer'); dest.appendChild(g); g.style.visibility = 'hidden'; });
    var empty = $('.cp-gigs__empty', dest); if (empty) empty.remove();
    return Promise.all(gigs.map(function (g, i) { return fly(gh[i], r0[i], rect(g), t(dest, '--ca-t-move') * 1.2); }))
      .then(function () { gh.forEach(function (x) { x.remove(); }); gigs.forEach(function (g) { g.style.visibility = ''; }); return gigs; });
  }
  function swapDice(a, b) {
    var pa = a.parentNode, pb = b.parentNode, na = a.nextSibling, nb = b.nextSibling, ra = rect(a), rb = rect(b), ga = ghost(a, ra), gb = ghost(b, rb);
    pb.insertBefore(a, nb); pa.insertBefore(b, na); a.style.visibility = b.style.visibility = 'hidden';
    var d = t(a, '--ca-t-move') * 1.2;
    return Promise.all([fly(ga, ra, rect(a), d), fly(gb, rb, rect(b), d)]).then(function () { ga.remove(); gb.remove(); a.style.visibility = b.style.visibility = ''; });
  }
  /* 19 · Value-pair — un trait relie deux dés de même valeur, puis chacun garde sa marque « = ». */
  function pair(a, b, on) {
    if (on === false) { [a, b].forEach(function (g) { var m = g.querySelector('.ca-pair'); if (m) m.remove(); }); return Promise.resolve(); }
    var L = layer(a), ra = rect(a.querySelector('.cp-die')), rb = rect(b.querySelector('.cp-die')), NS = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(NS, 'svg'); svg.setAttribute('class', 'ca-pairline'); var ln = document.createElementNS(NS, 'line');
    ln.setAttribute('x1', ra.left + ra.width / 2); ln.setAttribute('y1', ra.top + ra.height / 2); ln.setAttribute('x2', rb.left + rb.width / 2); ln.setAttribute('y2', rb.top + rb.height / 2);
    svg.appendChild(ln); L.appendChild(svg);
    var len = Math.hypot(rb.left - ra.left, rb.top - ra.top); ln.style.strokeDasharray = len; ln.style.strokeDashoffset = len;
    return anim(ln, [{ strokeDashoffset: len }, { strokeDashoffset: 0 }], t(a, '--ca-t-arrow'), { fill: 'forwards' })
      .then(function () { [a, b].forEach(function (g) { if (!g.querySelector('.ca-pair')) g.appendChild(frag('<span class="ca-pair" title="Value-pair">=</span>')); }); return wait(hold(a, '--ca-t-hold', .6)); })
      .then(function () { return anim(svg, [{ opacity: 1 }, { opacity: 0 }], t(a, '--ca-t-mark')); }).then(function () { svg.remove(); });
  }
  /* 20 · Street Cred — la somme des Gigs d'un joueur, ses créneaux sur 7 ; « Null » sans Gig, distinct de 0. */
  function cred(row, gigArea) {
    var vals = $$('.cp-die__v', gigArea).map(function (x) { return +x.textContent; }), n = vals.length, sum = vals.reduce(function (s, x) { return s + x; }, 0);
    var v = $('.cp-cred__v', row), pips = $$('.cp-pips i', row);
    pips.forEach(function (p, i) { p.classList.toggle('is-on', i < n); });
    if (!n) { v.classList.add('is-null'); v.textContent = 'Null'; return anim(v, [{ opacity: .3 }, { opacity: 1 }], t(row, '--ca-t-value')); }
    var was = v.classList.contains('is-null'); v.classList.remove('is-null');
    if (was) v.innerHTML = '<small>☆</small>0';
    var num = v.lastChild; if (num.nodeType !== 3) { v.appendChild(document.createTextNode('')); num = v.lastChild; }
    var tmp = document.createElement('span'); tmp.textContent = num.textContent; v.replaceChild(tmp, num);
    return value(tmp, String(sum)).then(function () { v.replaceChild(document.createTextNode(String(sum)), tmp); return sum; });
  }

  /* 21 · Lag — posé à l'arrivée d'une Unit ou d'une Legend sur le field, retiré en lot en fin de tour. */
  function lag(els, on) {
    return batch([].concat(els), function (el) {
      if (on) return badge(el, 'lag', 'LAG', true);
      var m = marks(el), b = m.querySelector('.cp-mark--lag'); return b ? badge(el, '', b, false) : null;
    });
  }
  /* 22 · Legend connue — face cachée, regardée par son joueur : elle se soulève pour lui, puis garde son écart et sa marque. */
  function known(back, on) {
    if (on === false) { back.classList.remove('is-known'); return Promise.resolve(back); }
    return anim(back, [{ transform: 'translateY(0)' }, { transform: 'translateY(-22px) rotate(-3deg)' }], t(back, '--ca-t-move'), { fill: 'forwards' })
      .then(function () { return wait(hold(back, '--ca-t-hold', .6)); })
      .then(function () { back.getAnimations().forEach(function (a) { a.cancel(); }); back.classList.add('is-known'); return anim(back, [{ transform: 'translateY(-22px) rotate(-3deg)' }, { transform: 'translateY(-7px)' }], t(back, '--ca-t-move') * .6); })
      .then(function () { return back; });
  }

  /* 23 · Gear — il se glisse SOUS la carte (seul son bas dépasse) ; la carte porte --g Gears, chacun son rang --k. */
  function equip(gearEl, carrier, opts) {
    opts = opts || {};
    var c = cardOf(carrier.closest('.cp-spot') || carrier), wrap = c.parentNode.classList.contains('cp-equip') ? c.parentNode : null;
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'cp-equip'; wrap.style.setProperty('--g', 0); c.parentNode.insertBefore(wrap, c); wrap.appendChild(c); }
    var n = (+wrap.style.getPropertyValue('--g') || 0) + 1;
    $$('[data-gear]', wrap).forEach(function (x) { x.style.setProperty('--k', (+x.style.getPropertyValue('--k') || 1)); });
    var gc = cardOf(gearEl.closest('.cp-hcard') || gearEl);
    return move(gc, wrap, { from: opts.from, before: wrap.firstChild, prepare: function (g) { var h = g.closest('.cp-hcard'); if (h && h !== g) { h.remove(); } g.setAttribute('data-gear', ''); g.style.setProperty('--k', n); } })
      .then(function () { wrap.style.setProperty('--g', n); return anim(wrap, [{ transform: 'translateY(-3px)' }, { transform: 'none' }], t(wrap, '--ca-t-mark')); });
  }
  /* les Gears suivent leur carte hors du field, en groupe, puis se séparent à l'arrivée (4.12, 11.6.3) */
  function gearsFollow(spot, pileZone, opts) {
    opts = opts || {};
    var r0 = rect(spot), g = ghost(spot, r0), p = $('.cp-pile', pileZone) || pileZone, r1 = rect(p);
    var n = 1 + spot.querySelectorAll('[data-gear]').length, carrier = cardOf(spot.querySelector('.cp-equip > .cp-card:last-child') || spot);
    spot.remove();
    var ratio = carrier ? r0.width / Math.max(1, rect(g).width) : 1;
    return fly(g, r0, { left: r1.left, top: r1.top, width: r1.width * (r0.width / Math.max(r1.width, 1)) * (r1.width / r0.width), height: r1.height + (r0.height - r1.height) * .2 }, t(pileZone, '--ca-t-move'))
      .then(function () {
        /* séparation : chaque Gear glisse hors de la carte, un cran à côté, puis rejoint la pile */
        var gs = $$('[data-gear]', g);
        return Promise.all(gs.map(function (x, i) { return anim(x, [{ translate: '0 0' }, { translate: (16 + i * 10) + 'px 0' }, { translate: '0 0', opacity: .2 }], t(pileZone, '--ca-t-move') * 1.3); }));
      })
      .then(function () {
        g.remove();
        var top = $('.cp-pile > .cp-card', pileZone); if (top && carrier) { var c = carrier.cloneNode(true); c.removeAttribute('data-k'); c.removeAttribute('data-hl'); var pw = c.querySelector('.cp-card__power'); if (pw && c.classList.contains('has-img')) pw.remove(); top.replaceWith(c); }
        var cnt = $('.cp-count', pileZone); return cnt ? count(cnt, (+cnt.textContent || 0) + n) : null;
      });
  }

  /* 24 · Attente et React Step — la Demande passe à l'adversaire (barre) ; un effet en attente porte sa marque et
     entre dans la file du panneau ; la file se vide un effet à la fois. */
  function waitFor(ask, on, text) {
    var bar = $('.ca-wait', ask);
    if (on) {
      if (!bar) { bar = frag('<div class="ca-wait" role="status"><span class="ca-wait__dot"></span><span class="ca-wait__t"></span></div>'); ask.appendChild(bar); }
      bar.querySelector('.ca-wait__t').textContent = text || 'En attente de l\'adversaire';
      return anim(bar, [{ clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0 0 0)' }], t(ask, '--ca-t-band')).then(function () { return bar; });
    }
    if (!bar) return Promise.resolve();
    return anim(bar, [{ clipPath: 'inset(0 0 0 0)' }, { clipPath: 'inset(0 0 0 100%)' }], t(ask, '--ca-t-band')).then(function () { bar.remove(); });
  }
  function pending(cardEl, queue, text) {
    var p = badge(cardEl, 'wait', 'EN ATTENTE', true);
    if (!queue) return p;
    var c = cardOf(cardEl), li = frag('<li class="ca-queue__item"><span class="ca-queue__src">' + (c && c.getAttribute('aria-label') || (c && c.dataset.card) || '') + '</span><span>' + (text || '') + '</span></li>');
    li._src = cardEl; queue.appendChild(li); var sec = queue.closest('.ca-queue'); if (sec) sec.hidden = false;
    return Promise.all([p, anim(li, [{ opacity: 0, transform: 'translateX(12px)' }, { opacity: 1, transform: 'none' }], t(queue, '--ca-t-mark'))]).then(function () { return li; });
  }
  function resolvePending(li, say, effect) {
    var src = li._src, m = src ? marks(src).querySelector('.cp-mark--wait') : null;
    li.classList.add('is-now');
    return glow(src, say).then(function () { return effect ? effect() : null; }).then(function () {
      var ps = [anim(li, [{ opacity: 1 }, { opacity: 0, height: '0px', paddingTop: '0', paddingBottom: '0' }], t(li, '--ca-t-mark'))];
      if (m) ps.push(badge(src, '', m, false));
      return Promise.all(ps);
    }).then(function () { var q = li.parentNode; li.remove(); if (q && !q.children.length && q.closest('.ca-queue')) q.closest('.ca-queue').hidden = true; });
  }

  /* 25 · Retrait du jeu — ni tampon ni trash : la carte se vide de sa couleur, se dissout en lignes, et rejoint la
     pile « removed » (l'outil hors du jeu, qui compte +1). */
  function remove(el, removedTool) {
    var u = unit(el), c = cardOf(u), r0 = rect(u), g = ghost(u, r0), tool = removedTool, r1 = rect(tool), d = t(el, '--ca-t-remove');
    u.remove();
    g.classList.add('ca-removing');
    return anim(g, [{ filter: 'none', opacity: 1 }, { filter: 'grayscale(1) brightness(1.6)', opacity: .9 }], d * .4, { fill: 'forwards' })
      .then(function () { return anim(g.firstElementChild, [{ clipPath: 'inset(0 0 0 0)' }, { clipPath: 'inset(45% 0 45% 0)' }], d * .6, { fill: 'forwards' }); })
      .then(function () { return fly(g, r0, { left: r1.left + r1.width / 2 - 4, top: r1.top + r1.height / 2 - 4, width: 8, height: 8 }, t(el, '--ca-t-move')); })
      .then(function () {
        g.remove(); var key = $('.cp-bd__tool-key', tool);
        if (key) { var n = (+key.textContent || 0) + 1; key.textContent = n; tool.setAttribute('aria-label', 'Removed from game (' + n + ')'); tool.title = tool.getAttribute('aria-label'); }
        return anim(tool, [{ transform: 'scale(1)' }, { transform: 'scale(1.18)' }, { transform: 'scale(1)' }], t(tool, '--ca-t-value'));
      });
  }

  /* ------------------------------------------------------------------ 8.6 bis · l'interruption
     Un jeton par pas : skip() fait filer chaque primitive vers son état d'après (vitesse 0,02 : les trajets et les
     attentes écrites en ms suivent), end() rend la vitesse de la page. Une question au joueur ouvre un nouveau pas. */
  function step(game) {
    var prev = game.style.getPropertyValue('--ca-speed');
    return {
      skip: function () { game.style.setProperty('--ca-speed', '0.02'); game.getAnimations({ subtree: true }).forEach(function (a) { try { a.finish(); } catch (e) {} });
        var L = $(':scope > .ca-layer', game); if (L) L.getAnimations({ subtree: true }).forEach(function (a) { try { a.finish(); } catch (e) {} }); },
      end: function () { if (prev) game.style.setProperty('--ca-speed', prev); else game.style.removeProperty('--ca-speed'); }
    };
  }

  /* ------------------------------------------------------------------ export */
  global.CpAnim = {
    t: t, hold: hold, wait: wait, layer: layer, ghost: ghost, fly: fly, backHtml: backHtml, rect: rect, anim: anim, marks: marks, relayoutHand: relayoutHand,
    busy: busy, $: $, $$: $$, frag: frag, cardOf: cardOf, unit: unit, center: center, step: step, dieHtml: dieHtml, gigHtml: gigHtml,
    /* 1 à 15 */ move: move, leave: leave, enter: enter, batch: batch, spend: spend, flip: flip, shuffle: shuffle, present: present, glow: glow, arrow: arrow,
    clash: clash, destroy: destroy, value: value, count: count, power: power, badge: badge, offer: offer, pick: pick, clearOffer: clearOffer,
    banner: banner, phase: phase, shake: shake, refuse: refuse, glitch: glitch, modal: modal,
    /* 16 à 25 */ roll: roll, rollIn: rollIn, dieValue: dieValue, dieMove: dieMove, swapDice: swapDice, pair: pair, cred: cred, lag: lag, known: known,
    equip: equip, gearsFollow: gearsFollow, waitFor: waitFor, pending: pending, resolvePending: resolvePending, remove: remove
  };
})(window);
