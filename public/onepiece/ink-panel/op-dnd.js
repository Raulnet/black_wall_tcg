/*
 * op-dnd.js — le GLISSER-DÉPOSER du plateau Ink Panel (référence d'épreuve).
 *
 * Trois gestes, un seul mécanisme :
 *   1. JOUER   — une carte de la main glissée vers sa destination : un emplacement de Personnage,
 *                l'emplacement de Lieu, ou le panneau « En jeu » (Événement, et tout « jouer » sans
 *                destination sur le plateau). Une DON!! redressée glissée sur votre Leader ou un
 *                Personnage : la donner.
 *              Plusieurs DON!! d'un coup : clic pour sélectionner, Ctrl (⌘) + clic pour en ajouter,
 *              puis un clic sur la carte qui les reçoit — ou un glisser de l'une d'elles.
 *   2. RANGER LA MAIN — une carte de la main glissée dans la main : elle change de rang.
 *   3. RANGER LES PERSONNAGES — un Personnage glissé sur un autre emplacement : il s'y pose, ou
 *                échange sa place. Aucun effet de jeu (la règle ne connaît pas de rang dans la zone).
 *
 *   4. ATTAQUER — glisser depuis votre Leader, ou depuis un Personnage VERS LE HAUT (la moitié adverse) :
 *                la carte reste en place, une FLÈCHE la suit. Relâchée sur une cible ouverte (Leader adverse,
 *                Personnage adverse épuisé), la flèche se fixe et le jeu DEMANDE VALIDATION (`onAttack`) ;
 *                validée, la carte se couche et le combat se résout. Ailleurs : la flèche se rétracte.
 *                Glissé dans votre rangée, un Personnage se RANGE (geste 3). Aussi : clic sur l'attaquant puis
 *                clic sur la cible ; au clavier, A sur l'attaquant.
 *
 * Doctrine (.agent/plateau.md) :
 *   - Le front ne décide pas de la légalité : les destinations OUVERTES sont celles que l'offre du
 *     serveur nomme. Ici, `accepts(card, target)` est le point de branchement ; l'épreuve le remplit à la main.
 *   - Un geste au glissé a toujours une alternative : le CLAVIER (Entrée prend la carte, ← → / Tab
 *     parcourent les destinations, Entrée pose, Échap annule ; Alt + ← → range la carte dans sa zone).
 *   - Les deux chemins appellent le MÊME `onDrop` : ils écrivent la même ligne de journal.
 *   - Ranger (main, Personnages) est une préférence d'affichage : rien n'est envoyé au moteur.
 *
 * Un clic reste un clic : le glisser ne commence qu'après 6 px de déplacement, bouton gauche maintenu.
 */
(function (global) {
  'use strict';
  var A = global.OpAnim;
  var THRESHOLD = 6;

  function DnD(root, opts) {
    this.root = root;                 // .op-game
    this.o = opts;                    // { kindOf(card), targets(card) -> [el], onDrop(card, target, kind) -> Promise, onReorder(zone) }
    this.s = null;                    // état du geste en cours
    this.enabled = true;
    var self = this;
    this._down = function (e) { self.down(e); };
    this._move = function (e) { self.move(e); };
    this._up = function (e) { self.up(e); };
    this._key = function (e) { self.key(e); };
    this._click = function (e) { self.click(e); };
    this.sel = [];                    // DON!! sélectionnées (clic, Ctrl + clic pour en ajouter)
    root.addEventListener('pointerdown', this._down);
    root.addEventListener('keydown', this._key);
    root.addEventListener('click', this._click);
  }

  DnD.prototype.draggable = function (el) {
    return el && el.closest && (el.closest('.op-bd-hand:not(.op-bd-hand--top) > .op-card') ||
      el.closest('.op-bp:not(.op-bp--top) .op-zone--chars .op-slot > .op-card') ||
      el.closest('.op-bp:not(.op-bp--top) .op-zone--lead .op-slot > .op-card') ||
      el.closest('.op-bp:not(.op-bp--top) .op-zone--cost .op-don__card:not(.is-rested)'));
  };

  /* ------------------------------------------------------------------ souris / tactile */
  DnD.prototype.down = function (e) {
    if (!this.enabled || e.button !== 0 || this.s) return;
    if (e.ctrlKey || e.metaKey) return;                   // Ctrl + clic : on sélectionne, on ne glisse pas
    var card = this.draggable(e.target); if (!card) return;
    e.preventDefault();                                   // pas de sélection de texte ni de défilement pendant le geste ; le clic, lui, passe
    this.s = { card: card, x0: e.clientX, y0: e.clientY, id: e.pointerId, live: false };
    document.addEventListener('pointermove', this._move);
    document.addEventListener('pointerup', this._up);
    document.addEventListener('pointercancel', this._up);
  };
  DnD.prototype.move = function (e) {
    var s = this.s; if (!s || e.pointerId !== s.id) return;
    if (s.aim) { e.preventDefault(); this.aimFollow(e.clientX, e.clientY); return; }
    if (!s.live) {
      var dx = e.clientX - s.x0, dy = e.clientY - s.y0;
      if (Math.hypot(dx, dy) < THRESHOLD) return;
      // Leader : toujours une attaque. Personnage : vers le haut = attaque, dans la rangée = rangement.
      var lead = !!s.card.closest('.op-zone--lead'), ch = !!s.card.closest('.op-zone--chars');
      if (lead || (ch && dy < -Math.abs(dx) * .6)) {
        if (!this.o.canAttack || !this.o.canAttack(s.card)) {
          var c = s.card; this.end(); if (this.o.onCannotAttack) this.o.onCannotAttack(c); return;
        }
        this.aimStart(s.card, e.clientX, e.clientY); e.preventDefault(); return;
      }
      this.lift(s.card, e.clientX, e.clientY);
    }
    e.preventDefault();
    this.follow(e.clientX, e.clientY);
  };
  DnD.prototype.up = function (e) {
    var s = this.s; if (!s || e.pointerId !== s.id) return;
    document.removeEventListener('pointermove', this._move);
    document.removeEventListener('pointerup', this._up);
    document.removeEventListener('pointercancel', this._up);
    if (s.aim) { this.swallowClick(); return this.aimDrop(e.type === 'pointercancel' ? null : s.over); }
    if (!s.live) { this.s = null; return; }               // c'était un clic : on le laisse passer
    // le clic qui suit un relâcher ne doit rien déclencher
    var stop = function (ev) { ev.stopPropagation(); ev.preventDefault(); document.removeEventListener('click', stop, true); };
    document.addEventListener('click', stop, true); setTimeout(function () { document.removeEventListener('click', stop, true); }, 0);
    this.drop(e.type === 'pointercancel' ? null : this.s.over);
  };

  /* --------------------------------------------------------------------- le geste */
  DnD.prototype.lift = function (card, x, y) {
    var s = this.s, r = card.getBoundingClientRect(), from = card.parentElement;
    s.live = true;
    s.kind = this.o.kindOf(card);
    s.from = from; s.next = card.nextSibling;
    card._dndFrom = from;                                 // targets() en a besoin : la carte est déjà dans le calque
    s.inHand = from.classList.contains('op-bd-hand');
    s.isDon = card.classList.contains('op-don__card');
    // une DON!! d'une sélection emmène toute la sélection ; une DON!! hors sélection part seule
    s.group = (s.isDon && this.sel.indexOf(card) >= 0 && this.sel.length > 1) ? this.sel.slice() : [card];
    if (s.isDon) { (this.selTargets || []).forEach(function (t) { t.classList.remove('fx-drop', 'is-over'); }); }
    s.group.forEach(function (d) { if (d !== card) d.classList.add('is-grouped'); });
    if (s.group.length > 1) { s.count = document.createElement('span'); s.count.className = 'op-drag-count'; s.count.textContent = '×' + s.group.length; card.appendChild(s.count); }
    s.dx = x - (r.left + r.width / 2); s.dy = y - (r.top + r.height / 2);
    s.h = card.offsetHeight || r.height;
    // la place qu'elle laisse : un creux de même rang dans la main, rien ailleurs
    if (s.inHand) {
      s.gap = document.createElement('div');
      s.gap.className = 'op-card op-drag-gap'; s.gap.setAttribute('aria-hidden', 'true');
      s.gap.style.setProperty('--i', getComputedStyle(card).getPropertyValue('--i'));
      from.insertBefore(s.gap, card);
      s.home = card.nextSibling;                          // son rang d'origine, si le pointeur quitte la main
    }
    // le calque : la carte quitte sa zone (qui la couperait) et suit le pointeur, à sa taille
    var layer = this.layer();
    card.style.setProperty('--card-h', s.h + 'px');
    card.style.height = s.h + 'px';
    card.classList.add('is-dragging');
    layer.appendChild(card);
    this.game().classList.add('is-dragging-card');
    // les destinations ouvertes s'allument ; la main s'ouvre au rangement
    s.targets = this.o.targets(card, s.kind);
    var o = this.o;
    s.targets.forEach(function (t) { t.classList.add('fx-drop'); t.dataset.dropLabel = o.label ? o.label(card, s.kind, t, s.group ? s.group.length : 1) : 'Poser ici'; });
    if (s.inHand) from.classList.add('is-sorting');
    this.follow(x, y);
  };
  /* La partie (.op-game) : le calque y vit, sous la portée `.op-ink` dont la carte tient ses couleurs. */
  DnD.prototype.game = function () { return this.root.classList.contains('op-game') ? this.root : (this.root.querySelector('.op-game') || this.root); };
  DnD.prototype.layer = function () {
    var g = this.game(), l = g.querySelector(':scope > .op-drag-layer');
    if (!l) { l = document.createElement('div'); l.className = 'op-drag-layer'; l.setAttribute('aria-hidden', 'true'); g.appendChild(l); }
    return l;
  };
  DnD.prototype.follow = function (x, y) {
    var s = this.s, card = s.card;
    var vx = x - (s.lx == null ? x : s.lx); s.lx = x;
    s.tilt = Math.max(-8, Math.min(8, (s.tilt || 0) * .7 + vx * .6));   // la carte penche dans le sens du geste
    card.style.left = (x - s.dx) + 'px'; card.style.top = (y - s.dy) + 'px';
    card.style.setProperty('--drag-r', s.tilt.toFixed(1) + 'deg');
    // sous le pointeur : une destination ouverte, ou la main (rangement)
    card.style.visibility = 'hidden';
    var hit = document.elementFromPoint(x, y);
    card.style.visibility = '';
    var over = null;
    for (var i = 0; i < s.targets.length; i++) if (hit && s.targets[i].contains(hit)) { over = s.targets[i]; break; }
    if (s.over !== over) {
      if (s.over) s.over.classList.remove('is-over');
      if (over) over.classList.add('is-over');
      s.over = over;
    }
    if (s.inHand) this.sortHand(x, y, hit);
  };
  /* La main s'écarte là où la carte reviendrait. */
  DnD.prototype.sortHand = function (x, y, hit) {
    var s = this.s, hand = s.from;
    var hr = hand.getBoundingClientRect();
    var near = (hit && hand.contains(hit)) || (y > hr.top - 40 && x > hr.left && x < hr.right && !s.over);
    s.overHand = !!near;
    if (!near) {                                          // hors de la main : le creux revient à son rang d'origine
      var home = s.home && s.home.parentNode === hand ? s.home : null;
      if (s.gap.nextSibling !== home) { hand.insertBefore(s.gap, home); this.reindex(hand); }
      return;
    }
    var cards = [].slice.call(hand.children).filter(function (c) { return c !== s.gap && c.classList.contains('op-card'); });
    var idx = cards.length;
    for (var i = 0; i < cards.length; i++) { var r = cards[i].getBoundingClientRect(); if (x < r.left + r.width / 2) { idx = i; break; } }
    if (cards[idx] !== s.gap.nextElementSibling || idx === cards.length) hand.insertBefore(s.gap, cards[idx] || null);
    this.reindex(hand);
  };
  DnD.prototype.reindex = function (hand) {
    var cs = [].slice.call(hand.children).filter(function (c) { return c.classList.contains('op-card'); });
    hand.style.setProperty('--n', cs.length);
    cs.forEach(function (c, i) { c.style.setProperty('--i', i); });
  };

  DnD.prototype.cleanup = function () {
    var s = this.s;
    s.targets.forEach(function (t) { t.classList.remove('fx-drop', 'is-over'); delete t.dataset.dropLabel; });
    if (s.from) s.from.classList.remove('is-sorting');
    this.game().classList.remove('is-dragging-card');
    var card = s.card, r = card.getBoundingClientRect(), h = s.h, w = card.offsetWidth;
    card.classList.remove('is-dragging');
    card.style.removeProperty('--drag-r');
    // la carte reste EXACTEMENT où on l'a lâchée, le temps que l'animation suivante la reprenne (OpAnim.move)
    card.classList.add('op-dragged');
    card.style.position = 'fixed'; card.style.margin = '0'; card.style.zIndex = '90';
    card.style.height = h + 'px'; card.style.width = w + 'px';
    card.style.left = (r.left + r.width / 2 - w / 2) + 'px'; card.style.top = (r.top + r.height / 2 - h / 2) + 'px';
    card._dndFrom = s.from;
    if (s.count) s.count.remove();
    s.group.forEach(function (d) { d.classList.remove('is-grouped', 'is-chosen'); });
    card._dndGroup = s.group;
  };

  /* Relâcher : sur une destination ouverte → onDrop ; dans la main → rangement ; ailleurs → retour. */
  DnD.prototype.drop = function (target) {
    var s = this.s, self = this, card = s.card;
    var done = function () { self.s = null; };
    if (target) {
      // la main se referme tout de suite ; un refus du moteur la rouvre au même rang (homeFn)
      if (s.gap) { s.gapNext = s.gap.nextSibling; s.gap.remove(); s.gap = null; this.reindex(s.from); }
      var back = this.homeFn();
      this.cleanup();
      if (s.isDon) this.sel = [];
      return Promise.resolve(this.o.onDrop(card, target, s.kind, back, s.group)).then(done, function (err) { console.error(err); done(); });
    }
    if (s.inHand && s.overHand) {                         // rangement de la main
      this.cleanup();
      // la carte prend son NOUVEAU rang avant qu'on mesure l'arrivée : elle glisse droit vers sa place
      return A.move(card, s.from, { before: s.gap, after: function () { s.gap.remove(); s.gap = null; self.reindex(s.from); } })
        .then(function () { if (self.o.onReorder) self.o.onReorder(s.from); done(); });
    }
    this.cleanup();
    if (s.isDon) this.paintSel();                         // la sélection reste ouverte
    return this.homeFn()().then(done);                    // retour à sa place, sans effet
  };
  /* Rend la fonction qui renvoie la carte d'où elle vient (refus du moteur, annulation). */
  DnD.prototype.homeFn = function () {
    var s = this.s, self = this, card = s.card;
    return function () {
      var before = s.gap || (s.gapNext && s.gapNext.parentNode === s.from ? s.gapNext : null) || (s.next && s.next.parentNode === s.from ? s.next : null);
      return A.move(card, s.from, { before: before, after: function () {
        if (s.gap) { s.gap.remove(); s.gap = null; }
        if (s.inHand) self.reindex(s.from);              // son rang est posé avant la mesure : un seul trajet
      } });
    };
  };


  /* ------------------------------------------------------------------ 4 · attaquer */
  DnD.prototype.end = function () {
    document.removeEventListener('pointermove', this._move);
    document.removeEventListener('pointerup', this._up);
    document.removeEventListener('pointercancel', this._up);
    this.s = null;
  };
  DnD.prototype.swallowClick = function () {
    var stop = function (ev) { ev.stopPropagation(); ev.preventDefault(); document.removeEventListener('click', stop, true); };
    document.addEventListener('click', stop, true); setTimeout(function () { document.removeEventListener('click', stop, true); }, 0);
  };
  DnD.prototype.svg = function () { return this.game().querySelector('.op-bd .op-strike'); };
  DnD.prototype.aimStart = function (card, x, y) {
    var s = this.s, o = this.o;
    s.live = true; s.aim = true; s.kind = 'attack';
    s.targets = o.attackTargets(card);
    s.targets.forEach(function (t) { t.classList.add('fx-drop'); t.dataset.dropLabel = o.attackLabel ? o.attackLabel(card, t) : 'Attaquer'; });
    card.classList.add('fx-source');
    this.game().classList.add('is-aiming');
    this.aimFollow(x, y);
  };
  DnD.prototype.aimFollow = function (x, y) {
    var s = this.s, hit = document.elementFromPoint(x, y), over = null;
    for (var i = 0; i < s.targets.length; i++) if (hit && s.targets[i].contains(hit)) { over = s.targets[i]; break; }
    if (s.over !== over) { if (s.over) s.over.classList.remove('is-over'); if (over) over.classList.add('is-over'); s.over = over; }
    // sur une cible, la flèche s'y accroche ; ailleurs, elle suit le pointeur
    if (over) A.strikeTo(this.svg(), s.card, over); else A.aim(this.svg(), s.card, x, y);
  };
  DnD.prototype.aimClear = function () {
    var s = this.s;
    if (this._hover) { document.removeEventListener('pointerover', this._hover); this._hover = null; }
    if (this._esc) { document.removeEventListener('keydown', this._esc); this._esc = null; }
    (s.targets || []).forEach(function (t) { t.classList.remove('fx-drop', 'is-over'); delete t.dataset.dropLabel; });
    this.game().classList.remove('is-aiming');
  };
  /* Relâcher : sur une cible, la flèche se fixe et on DEMANDE VALIDATION (onAttack décide de la suite) ;
     ailleurs, la flèche se rétracte, rien n'a eu lieu. */
  DnD.prototype.aimDrop = function (target) {
    var s = this.s, self = this, card = s.card, svg = this.svg();
    this.aimClear();
    if (!target) {
      card.classList.remove('fx-source'); this.end();
      return svg && svg.style.display !== 'none' ? A.unstrike(svg) : Promise.resolve();
    }
    document.removeEventListener('pointermove', this._move);
    document.removeEventListener('pointerup', this._up);
    document.removeEventListener('pointercancel', this._up);
    A.strikeTo(svg, card, target);
    target.classList.add('fx-target');
    this.s = { busy: true };
    return Promise.resolve(this.o.onAttack(card, target, svg)).then(function () {
      card.classList.remove('fx-source'); target.classList.remove('fx-target'); self.s = null;
    });
  };
  /* Sans glisser : clic sur l'attaquant (ou A au clavier), puis clic (ou Entrée) sur la cible. */
  DnD.prototype.pickAttacker = function (card, viaKeyboard) {
    var o = this.o, self = this;
    var targets = o.attackTargets(card); if (!targets.length) return;
    this.s = { card: card, aim: true, picking: true, kind: 'attack', targets: targets, k: 0, kbd: !!viaKeyboard };
    targets.forEach(function (t) { t.classList.add('fx-drop'); t.dataset.dropLabel = o.attackLabel ? o.attackLabel(card, t) : 'Attaquer'; });
    card.classList.add('fx-source'); this.game().classList.add('is-aiming');
    if (viaKeyboard) {                                    // au clavier, il faut voir la cible choisie : flèche dès le début
      this.kbdFocus(0);
      A.strikeTo(this.svg(), card, targets[0]);
      return;
    }
    // au clic : AUCUNE flèche tant qu'on n'a pas cliqué une cible — le survol nomme seulement le combat
    this._hover = function (e) {
      var s = self.s; if (!s || !s.picking) return;
      var over = s.targets.filter(function (t) { return t.contains(e.target); })[0] || null;
      if (s.over !== over) { if (s.over) s.over.classList.remove('is-over'); if (over) over.classList.add('is-over'); s.over = over; }
    };
    document.addEventListener('pointerover', this._hover);
    this._esc = function (e) { if (e.key === 'Escape' && self.s && self.s.picking) { e.preventDefault(); self.aimDrop(null); } };
    document.addEventListener('keydown', this._esc);
  };

  /* ------------------------------------------------ sélection de plusieurs DON!! */
  /* Clic : sélectionne CETTE DON!! ; Ctrl (⌘) + clic : l'ajoute ou la retire. Une sélection ouverte
     allume les cartes qui peuvent les recevoir : un clic sur l'une d'elles, ou un glisser de
     n'importe laquelle des DON!! sélectionnées, les donne TOUTES. Échap vide la sélection. */
  DnD.prototype.isDon = function (el) { return el && el.closest && el.closest('.op-bp:not(.op-bp--top) .op-zone--cost .op-don__card:not(.is-rested)'); };
  DnD.prototype.click = function (e) {
    if (!this.enabled) return;
    if (this.s && this.s.picking) {                       // une attaque en cours de visée au clic
      var tg = this.s.targets.filter(function (x) { return x.contains(e.target); })[0];
      e.preventDefault();
      return this.aimDrop(tg || null);
    }
    if (this.s) return;
    var att = e.target.closest && e.target.closest('.op-bp:not(.op-bp--top) .op-zone--lead .op-slot > .op-card, .op-bp:not(.op-bp--top) .op-zone--chars .op-slot > .op-card');
    if (att && !this.sel.length && this.o.canAttack && this.o.canAttack(att)) { e.preventDefault(); return this.pickAttacker(att); }
    var don = this.isDon(e.target);
    if (don) {
      var add = e.ctrlKey || e.metaKey, i = this.sel.indexOf(don);
      if (add) { if (i >= 0) this.sel.splice(i, 1); else this.sel.push(don); }
      else this.sel = (i >= 0 && this.sel.length === 1) ? [] : [don];
      this.paintSel();
      return;
    }
    if (this.sel.length) {
      var t = this.selTargets.filter(function (x) { return x.contains(e.target); })[0];
      if (t) { e.preventDefault(); this.giveSel(t); return; }
      this.clearSel();
    }
  };
  DnD.prototype.paintSel = function () {
    var self = this;
    this.root.querySelectorAll('.op-don__card.is-chosen').forEach(function (d) { if (self.sel.indexOf(d) < 0) d.classList.remove('is-chosen'); });
    this.sel.forEach(function (d) { d.classList.add('is-chosen'); });
    (this.selTargets || []).forEach(function (t) { t.classList.remove('fx-drop', 'is-over'); });
    this.selTargets = this.sel.length ? this.o.targets(this.sel[0], 'don') : [];
    var o = this.o, n = this.sel.length;
    this.selTargets.forEach(function (t) { t.classList.add('fx-drop'); t.dataset.dropLabel = o.label ? o.label(null, 'don', t, n) : 'Donner'; });
    if (this.o.onSelect) this.o.onSelect(this.sel.slice());
  };
  DnD.prototype.clearSel = function () { this.sel = []; this.paintSel(); };
  DnD.prototype.giveSel = function (target) {
    var group = this.sel.slice(), self = this;
    this.sel = []; this.paintSel();
    group.forEach(function (d) { d.classList.remove('is-chosen'); });
    this.s = { busy: true };
    return Promise.resolve(this.o.onDrop(group[0], target, 'don', null, group)).then(function () { self.s = null; });
  };

  /* --------------------------------------------------------------- l'alternative clavier */
  DnD.prototype.key = function (e) {
    if (!this.enabled) return;
    var s = this.s;
    if (s && s.picking && !s.kbd && e.key === 'Escape') { e.preventDefault(); this.aimDrop(null); return; }
    if (s && s.kbd && s.aim) {
      if (e.key === 'Escape') { e.preventDefault(); this.aimDrop(null); return; }
      if (e.key === 'Enter') { e.preventDefault(); this.aimDrop(s.targets[s.k]); return; }
      if (['ArrowRight', 'ArrowDown', 'Tab', 'ArrowLeft', 'ArrowUp'].indexOf(e.key) >= 0) {
        e.preventDefault();
        var dd = (e.key === 'ArrowLeft' || e.key === 'ArrowUp' || (e.key === 'Tab' && e.shiftKey)) ? -1 : 1;
        this.kbdFocus((s.k + dd + s.targets.length) % s.targets.length);
        A.strikeTo(this.svg(), s.card, s.targets[s.k]);
      }
      return;
    }
    if (s && s.kbd) {
      if (e.key === 'Escape') { e.preventDefault(); this.kbdEnd(null); return; }
      if (e.key === 'Enter') { e.preventDefault(); this.kbdEnd(s.targets[s.k]); return; }
      if (['ArrowRight', 'ArrowDown', 'Tab', 'ArrowLeft', 'ArrowUp'].indexOf(e.key) >= 0) {
        e.preventDefault();
        var d = (e.key === 'ArrowLeft' || e.key === 'ArrowUp' || (e.key === 'Tab' && e.shiftKey)) ? -1 : 1;
        this.kbdFocus((s.k + d + s.targets.length) % s.targets.length);
      }
      return;
    }
    if (!s && e.key === 'Escape' && this.sel.length) { this.clearSel(); return; }
    var card = this.draggable(e.target);
    if (!card || s) return;
    if (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) { e.preventDefault(); this.kbdShift(card, e.key === 'ArrowLeft' ? -1 : 1); return; }
    if ((e.key === 'a' || e.key === 'A') && !card.classList.contains('op-don__card') && card.closest('.op-zone--lead, .op-zone--chars')) {
      e.preventDefault();
      if (this.o.canAttack && this.o.canAttack(card)) this.pickAttacker(card, true); else if (this.o.onCannotAttack) this.o.onCannotAttack(card);
      return;
    }
    if (e.key === 'Enter' && card.closest('.op-zone--lead')) { e.preventDefault(); if (this.o.canAttack && this.o.canAttack(card)) this.pickAttacker(card, true); return; }
    if (e.key === 'Enter') {
      var kind = this.o.kindOf(card), targets = this.o.targets(card, kind);
      if (!targets.length) return;
      e.preventDefault();
      this.s = { card: card, kbd: true, kind: kind, targets: targets, k: 0 };
      card.classList.add('is-held');
      var o = this.o;
      targets.forEach(function (t) { t.classList.add('fx-drop'); t.dataset.dropLabel = o.label ? o.label(card, kind, t) : 'Poser ici'; });
      this.kbdFocus(0);
    }
  };
  DnD.prototype.kbdFocus = function (k) {
    var s = this.s;
    if (s.targets[s.k]) s.targets[s.k].classList.remove('is-over');
    s.k = k; s.targets[k].classList.add('is-over');
  };
  DnD.prototype.kbdEnd = function (target) {
    var s = this.s, self = this, card = s.card;
    s.targets.forEach(function (t) { t.classList.remove('fx-drop', 'is-over'); });
    card.classList.remove('is-held');
    if (!target) { this.s = null; card.focus(); return; }
    var from = card.parentElement, next = card.nextSibling;
    var back = function () { return A.move(card, from, { before: next }); };
    Promise.resolve(this.o.onDrop(card, target, s.kind, back)).then(function () { self.s = null; });
  };
  /* Alt + ← → : ranger la carte dans sa zone (main, ou Personnages), sans effet de jeu. */
  DnD.prototype.kbdShift = function (card, d) {
    var self = this;
    if (card.parentElement.classList.contains('op-bd-hand')) {
      var hand = card.parentElement, cs = [].slice.call(hand.children).filter(function (c) { return c.classList.contains('op-card'); });
      var i = cs.indexOf(card), j = i + d; if (j < 0 || j >= cs.length) return;
      hand.insertBefore(card, d < 0 ? cs[j] : cs[j].nextSibling);
      this.reindex(hand); card.focus(); if (this.o.onReorder) this.o.onReorder(hand);
      return;
    }
    var slot = card.closest('.op-slot'), slots = [].slice.call(slot.parentElement.querySelectorAll(':scope > .op-slot'));
    var to = slots[slots.indexOf(slot) + d]; if (!to) return;
    Promise.resolve(this.o.onDrop(card, to, 'arrange', null)).then(function () { card.focus(); });
  };

  global.OpDnD = DnD;
})(window);
