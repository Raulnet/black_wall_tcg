/*
 * LES GESTES DE LA MISE EN PLACE — cyberpunk E9/5.1, la séquence B1 de `cp-anim-kit.html`. Le seul module qui appelle
 * la couche d'animation (`window.CpAnim`, `public/cyberpunk/night-city/cp-anim.js`, recopiée à l'octet du design et
 * jamais éditée) : il ne DÉCIDE d'aucun geste, il joue celui que le pas servi nomme (`gestureOf()`), sur un plateau
 * DÉJÀ PEINT dans l'état d'après. Une animation finie laisse le DOM tel que la projection l'a posé — la règle du guide
 * des animations (§1) : l'animation illustre un pas, elle ne le décide pas.
 *
 * Les pièces qui arrivent sont masquées par une classe de la page (`cp-landing`, `cp-board.css`) le temps de leur vol,
 * jamais par un `style=""` ; ce qui vole est un fantôme de la couche (`.ca-layer`), retiré à l'arrivée.
 *
 * Le mouvement réduit est celui de la couche : `prefers-reduced-motion` y pose `--ca-reduced`, les trajets durent 0 et
 * ce qui est montré (les d20, la bannière) garde sa tenue (§6). Sans la couche (un script qui n'a pas chargé), aucun
 * geste ne se joue et la page reste peinte.
 *
 * E9/5.3 (la séquence B2) : le début d'un tour (la bannière « Tour N »), le contrôle de victoire (les Gigs du joueur du
 * tour entourés un à un), la Ready Step (les emplacements que le pas nomme se redressent), la pioche, puis le roll in —
 * les dés que l'offre désigne entourés, celui que le joueur choisit passé au jaune, et le lancer : le dé roule
 * au-dessus de son emplacement du fixer et va se poser dans le Gig area, sur le Gig peint avec la valeur SERVIE (le
 * chiffre qui défile pendant le roulement est celui de la couche, et s'arrête sur la face servie).
 *
 * E9/5.14 (la séquence B14) : le pas qui a écrit la fin (`step.ended`) — les Gigs du joueur du tour entourés quand c'est
 * le contrôle des sept Gigs qui l'a écrite (7.1), puis la bannière de fin qui reste (primitive 14, `stay`). Ses titre
 * et cause sont ceux de l'écran de fin DÉJÀ PEINT (`board-end.js`, depuis `state.result`), masqué le temps du geste ;
 * la bannière jouée s'efface sur lui. Le dé volé n'est pas rendu à son propriétaire : l'état servi le garde où il est
 * (fiche 5.14, « Question de forme »).
 *
 * E9/5.5 (la séquence B4, Sell for Turn) : la réponse qui a vendu une carte (`step.sold`, `board-sell.js`) — la carte
 * part de la main du vendeur, se montre au centre, puis se pose sur la carte peinte face visible dans son Eddies area
 * (ADR 0667), et le nombre d'Eddies servi bat une fois.
 *
 * E9/5.7 (la séquence B3, jouer une Unit) : la réponse qui a joué une Unit (`step.played`, `board-unit.js`) — la Unit
 * part de la main, se montre au centre pendant que les cartes servies dans `paid` se couchent, puis se pose sur son
 * emplacement peint du field, où sa marque de Lag servie entre.
 *
 * E9/5.6 (la séquence B4, Call a Legend) : la réponse qui a appelé une Legend (`step.called`, `board-call.js`) — les
 * cartes servies dans `paid` se couchent, puis la Legend se retourne sur place, son dos d'avant laissant la face peinte.
 *
 * E9/5.8 (la séquence B5, jouer un Gear) : la réponse qui a équipé un Gear (`step.played.holder`, `board-gear.js`) —
 * le Gear part de la main, se montre au centre pendant que les cartes servies dans `paid` se couchent, puis se pose
 * sous son porteur, là où l'état d'après le peint ; la Power servie du porteur bat une fois.
 *
 * E9/5.30 (la séquence B5, jouer un Program) : la réponse qui a joué un Program (`step.played`, hors de toute zone,
 * `board-program.js`) — la carte part de la main (ou du point de lâcher), se montre au centre pendant que les cartes
 * servies dans `paid` se couchent, puis s'efface ; le pas qui finit son effet (`finish_effect`, `program.to` = `trash`)
 * la fait aller du centre au trash, où l'état d'après la peint.
 *
 * E9/5.37 (activer un effet, ligne 3.12 du document des actions) : la réponse qui a activé un effet (`step.activated`,
 * `board-activate.js`) — la source, là où l'état d'après la peint (field, Gear équipé, Legends area), s'illumine sous
 * « Effet », puis les cartes servies dans `paid` se couchent (la source elle-même quand son coût la dépense) ; l'effet
 * entre ensuite dans la file, dont la source s'illumine à nouveau quand il se résout (`lightEffects()`).
 *
 * E9/5.9 (la séquence B6, attaquer une Unit) : la déclaration, l'étape de la React Step et le Fight, joués par
 * `board-gesture-attack.js` (une famille de gestes à part, à qui ce module passe la couche : il reste sa seule porte).
 *
 * E9/5.10 (la séquence B8, attaquer un Gig) : la déclaration sur un Gig area (la même famille), puis l'ouverture du Steal
 * Step, les Gigs offerts au vol et le vol, joués par `board-gesture-steal.js`, à qui ce module passe aussi la couche.
 *
 * E9/5.11 (la React Step) : son ouverture, la barre d'attente de l'adversaire, la demande posée au joueur et la
 * clôture, joués par `board-gesture-react.js`, à qui ce module passe aussi la couche.
 *
 * E9/5.12 (la séquence B10, la fin du tour) : le tour passé, les déclencheurs et les effets de fin de tour, le Lag perdu
 * et la vente du tour retournée, joués par `board-gesture-end.js`, à qui ce module passe la couche et `spotOf()`.
 *
 * E9/5.17 (la séquence B3b, le glisser-déposer) : quand le pas répond à une offre lâchée sur sa destination, le geste
 * porte le point de lâcher (`gesture.from`) et la vente, la Unit et le Gear y partent D'UN SEUL TRAJET jusqu'à la
 * pièce peinte, sans se montrer au centre, le coût se payant pendant ce trajet (`direct()`, guide §6 bis). La vente
 * reste face visible (ADR 0667), là où le kit la retourne en route. Le retour en main d'un dépôt hors cible est celui de
 * `cp-play.js`, que la page n'appelle que par `board-play.js`.
 *
 * E9/5.13 (la séquence B9, le refus) : la pièce qui a envoyé la réponse refusée secoue NON et la bulle de la couche
 * (`CpAnim.refuse`, primitive 15) porte le refus tel que la page l'affiche (`refusalHtml()`) ; la secousse finie et la
 * bulle tenue, la marque et la bulle sont retirées. Le jeton du lecteur de pas (`CpAnim.step()`) passe aussi par ici.
 *
 * E9/5.34 (la séquence B11) : le pas qui a ajusté un Gig sur place — le dé bascule de sa valeur servie d'avant à celle
 * d'après, le Street Cred de son Gig area suit — joué par `board-gesture-adjust.js`, à qui ce module passe la couche.
 *
 * E9/5.21 (le tour de l'adversaire) : l'entrée et la sortie de la barre « L'adversaire joue », et la tenue d'un pas du
 * CPU sans geste dessiné, jouées par `board-gesture-wait.js`, à qui ce module passe la couche.
 */

import { plain, say } from './board-html.js';
import { cardHtml } from './board-card.js';
import { sideOf } from './board-read.js';
import { rollsOf } from './board-setup.js';
import { drawnOf, readiedOf, rolledOf } from './board-roll-in.js';
import { declare, fight, settleArrow } from './board-gesture-attack.js';
import { offerReact as offerReactOf, reactEnd, reactOpen } from './board-gesture-react.js';
import { offerSteal as offerStealOf, steal, stealOpen } from './board-gesture-steal.js';
import { endEffects, endTriggers, loseLag, passed, resetTurn } from './board-gesture-end.js';
import { overtimeGigsOf } from './board-overtime.js';
import { opponentBar, opponentWait, rest } from './board-gesture-wait.js';
import { announce, clearChosen, effectBar } from './board-gesture-chosen.js';
import { adjust } from './board-gesture-adjust.js';
import { block } from './board-gesture-block.js';
import { defeat } from './board-gesture-legend.js';
import { look } from './board-gesture-look.js';

const anim = () => window.CpAnim ?? null;

const zone = (root, key) => root.querySelector(`[data-k="${key}"]`);

/** Une pièce peinte arrive depuis une pile : masquée, un fantôme vole de la pile jusqu'à elle, puis elle se montre. */
function landFrom(A, root, piece, pile, faceUp) {
    const stack = pile.querySelector('.cp-pile') ?? pile;
    const from = A.rect(stack);
    const to = A.rect(piece);
    const ghost = A.ghost(A.backHtml(false), from, stack);
    const face = faceUp ? piece.cloneNode(true) : null;
    face?.classList.remove('cp-landing');

    return A.fly(ghost, from, to, A.t(root, '--ca-t-move'), face).then(() => {
        ghost.remove();
        piece.classList.remove('cp-landing');
    });
}

/** Un lot de pièces peintes qui arrivent d'une même pile, décalées (primitive 2). */
function land(A, root, pieces, pile, faceUp) {
    if (!pile || pieces.length === 0) {
        return Promise.resolve();
    }
    pieces.forEach((piece) => piece.classList.add('cp-landing'));

    return A.batch(pieces, (piece) => landFrom(A, root, piece, pile, faceUp));
}

/** 1.2 — un d20 chacun au centre, la face tirée servie (`revealed.rolls`), puis la tenue de lecture. */
async function roll(A, root, model, step) {
    const host = root.querySelector('.cp-cred') ?? root.querySelector('.cp-gigs');
    const { rolls } = rollsOf(step);
    if (!host || rolls.length !== 2) {
        return;
    }
    const ghosts = await Promise.all(rolls.map((value, seat) => A.roll(host, 20, value, sideOf(model, seat))));
    const box = A.rect(host);
    ghosts.forEach((ghost, seat) => {
        const left = sideOf(model, seat) === 'p1' ? box.left - 70 : box.right + 10;
        ghost.style.left = `${left}px`;
        ghost.setAttribute('data-roll', sideOf(model, seat));
    });
    await A.wait(A.hold(root));
    ghosts.forEach((ghost) => ghost.remove());
}

/** 1.4 → 1.8 · 1.11 — les mélanges, les Legends posées, puis la main de départ (face pour vous, dos pour l'autre). */
async function deal(A, root) {
    await Promise.all(['p1', 'p2'].map((side) => A.shuffle(zone(root, `${side}-deck`))));
    await Promise.all(['p1', 'p2'].map((side) => {
        const slots = [...(zone(root, `${side}-legends`)?.querySelectorAll('.cp-legend-slot > .cp-spot') ?? [])];

        return land(A, root, slots, zone(root, `${side}-deck`), false);
    }));
    await Promise.all([
        land(A, root, [...root.querySelectorAll('.cp-hand > .cp-hcard')], zone(root, 'p1-deck'), true),
        land(A, root, [...root.querySelectorAll('.cp-hand-top > .cp-back')], zone(root, 'p2-deck'), false),
    ]);
}

/** 7.9.3 — la main reprise après un mulligan : le mélange du deck, puis les nouvelles cartes. */
async function redraw(A, root, model, seat) {
    const side = sideOf(model, seat);
    await A.shuffle(zone(root, `${side}-deck`));
    const pieces = side === 'p1' ? root.querySelectorAll('.cp-hand > .cp-hcard')
        : root.querySelectorAll('.cp-hand-top > .cp-back');
    await land(A, root, [...pieces], zone(root, `${side}-deck`), side === 'p1');
}

/** 1.9, déplacé après les mulligans (ADR 0674) — les Legends que la projection peint dépensées se couchent. */
async function spend(A, root, model, seat) {
    const legends = zone(root, `${sideOf(model, seat)}-legends`);
    const spots = [...(legends?.querySelectorAll('.cp-spot.is-spent') ?? [])];
    spots.forEach((spot) => spot.classList.remove('is-spent'));
    await A.spend(spots, true);
}

function banner(A, root, title, sub) {
    return A.banner(root.querySelector('[data-k="play"]') ?? root, title, sub);
}

/** L'étape de la Start Phase écrite après son segment (`START › Draw`), sans bannière (§4, primitive 14). */
function crumb(A, root, key, ctx) {
    A.phase(root, 'start', plain(ctx.t, `crumb.${key}`));
}

/** 2.2 — le contrôle de victoire : les Gigs du joueur du tour s'entourent un à un, puis s'éteignent. */
async function count(A, root, side) {
    const area = zone(root, `${side}-gigs`);
    const gigs = [...(area?.querySelectorAll('.cp-gig') ?? [])];
    if (gigs.length === 0) {
        return;
    }
    await A.offer(gigs);
    await A.wait(A.hold(root, null, 0.6));
    A.clearOffer(area);
}

/** Les emplacements d'une zone peinte, dans l'ordre où la page les peint (`board-legends.js`, `board-eddies.js`). */
const SPOTS = { legends: '.cp-legend-slot > .cp-spot', eddies: '.cp-eddies__stack > .cp-spot' };

/**
 * L'emplacement d'une carte que le pas nomme : par son identité peinte pour une carte visible (`data-id`), par son
 * RANG SERVI dans sa zone pour une carte cachée, nommée par sa place (`s0-legends-01`) — un nom que la page ne peint
 * jamais (3.1), et dont la zone de la projection donne le rang.
 */
function spotOf(root, model, id) {
    const shown = root.querySelector(`.cp-card[data-id="${CSS.escape(id)}"]`)?.closest('.cp-spot');
    if (shown) {
        return shown;
    }
    for (const seat of model.seats) {
        for (const [area, selector] of Object.entries(SPOTS)) {
            const cards = seat.zones[area].filter((card) => !card.equippedTo);
            const rank = cards.findIndex((card) => card.id === id);
            if (rank >= 0) {
                return zone(root, `${sideOf(model, seat.seat)}-${area}`)?.querySelectorAll(selector)[rank] ?? null;
            }
        }
    }

    return null;
}

/** 2.5 — la Ready Step : les emplacements que le pas nomme (`readied`) se redressent, en une vague. */
async function ready(A, root, model, ctx) {
    crumb(A, root, 'ready', ctx);
    const spots = readiedOf(model.step).map((id) => spotOf(root, model, id)).filter(Boolean);
    spots.forEach((spot) => spot.classList.add('is-spent'));
    await A.spend(spots, false);
}

/** 2.7 — la pioche : les cartes que le pas nomme (`drawn`) arrivent du deck, face visible pour vous. */
async function draw(A, root, model, seat, ctx) {
    crumb(A, root, 'draw', ctx);
    const side = sideOf(model, seat);
    const ids = drawnOf(model.step, seat);
    const named = side === 'p1'
        ? ids.map((id) => root.querySelector(`.cp-hand .cp-card[data-id="${CSS.escape(id)}"]`)?.closest('.cp-hcard'))
            .filter(Boolean) : [];
    const all = [...root.querySelectorAll(side === 'p1' ? '.cp-hand > .cp-hcard' : '.cp-hand-top > .cp-back')];
    const pieces = named.length > 0 || ids.length === 0 ? named : all.slice(-ids.length);
    await land(A, root, pieces, zone(root, `${side}-deck`), named.length > 0);
}

/**
 * 2.9 · 2.10 — le roll in : le dé roule au-dessus de son emplacement du fixer (resté en creux), sa face s'arrête sur
 * la valeur servie (`rolled.value`), puis il va se poser sur le Gig peint ; le Street Cred servi bat une fois.
 */
async function rollIn(A, root, model, seat, ctx) {
    const rolled = rolledOf(model.step);
    const side = sideOf(model, seat);
    const die = zone(root, `${side}-gigs`)?.querySelector(`.cp-die[data-die="${CSS.escape(rolled?.die ?? '')}"]`);
    if (!rolled || !die) {
        return;
    }
    crumb(A, root, 'roll_in', ctx);
    const gig = die.closest('.cp-gig') ?? die;
    const slot = zone(root, `${side}-fixer`)?.querySelector(`.cp-die[data-d="${die.dataset.d}"]`) ?? die;
    gig.classList.add('cp-landing');
    const ghost = await A.roll(slot, Number(die.dataset.d), rolled.value, side);
    await A.fly(ghost, A.rect(ghost), A.rect(die), A.t(root, '--ca-t-move'));
    ghost.remove();
    gig.classList.remove('cp-landing');
    const cred = root.querySelector(`.cp-cred__row[data-seat="${side}"] .cp-cred__v`);
    if (cred) {
        await A.anim(cred, [{ scale: '1.5' }, { scale: '1' }], A.t(root, '--ca-t-value'));
    }
}

/**
 * B14 — la fin : le contrôle des sept Gigs s'il l'a écrite (2.2 · 7.1), puis la bannière qui reste, reprise de l'écran
 * de fin peint (titre, cause, classe de défaite), qui se montre à sa place une fois le geste fini.
 */
async function end(A, root, side, gesture) {
    const painted = root.querySelector('[data-end] .cp-end');
    if (!painted) {
        return;
    }
    painted.classList.add('cp-landing');
    try {
        if (gesture.count && side !== null) {
            await count(A, root, side);
        }
        const shown = await A.banner(root.querySelector('[data-k="play"]') ?? root,
            painted.querySelector('b')?.innerHTML ?? '', painted.querySelector('span')?.innerHTML ?? '',
            { stay: true, cls: painted.classList.contains('ca-banner--loss') ? 'ca-banner--loss' : '' });
        shown?.remove();
    } finally {
        painted.classList.remove('cp-landing');
    }
}

/** D'où part la carte vendue : la dernière pièce de la main peinte du vendeur, ou la main elle-même si elle est vide. */
function handRect(A, root, side, card) {
    const hand = zone(root, `${side}-hand`);
    const pieces = hand?.querySelectorAll(side === 'p1' ? '.cp-hcard .cp-card' : '.cp-back') ?? [];
    const last = pieces[pieces.length - 1] ?? null;
    if (last) {
        return A.rect(last);
    }
    const box = A.rect(hand ?? card);
    const size = A.rect(card);

    return { left: box.left + box.width / 2 - size.width / 2, top: box.top + box.height / 2 - size.height / 2,
        width: size.width, height: size.height };
}

/**
 * B3b — le chemin du glisser : la carte part du point de lâcher (`from`) et va droit à la pièce peinte de l'état
 * d'après, d'un seul trajet ; `spend`, s'il y a un coût, se joue pendant ce trajet.
 */
async function direct(A, root, card, from, spend = null) {
    const ghost = A.ghost(card, from, root);
    try {
        await Promise.all([A.fly(ghost, from, A.rect(card), A.t(root, '--ca-t-move')), spend ? spend() : null]);
    } finally {
        ghost.remove();
    }
}

/**
 * B4 — Sell for Turn, par le chemin montré (§6 bis) : la carte vendue quitte la main, se montre au centre de la table
 * le temps de la lire (6, « Sell for Turn »), puis se pose dans l'Eddies area du vendeur, sur la carte peinte FACE
 * VISIBLE (ADR 0667 — le kit la retourne en route, l'ADR la garde visible jusqu'à la fin du tour) ; le nombre d'Eddies
 * servi bat une fois. Celle du CPU part de dos et se retourne en route : sa main est cachée.
 */
async function sell(A, root, model, gesture, ctx) {
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    const eddies = side ? zone(root, `${side}-eddies`) : null;
    const card = eddies?.querySelector(`.cp-card[data-id="${CSS.escape(gesture.card)}"]`) ?? null;
    const spot = card?.closest('.cp-spot');
    if (!card || !spot) {
        return;
    }
    if (gesture.from) {
        spot.classList.add('cp-landing');
        try {
            await direct(A, root, card, gesture.from);
        } finally {
            spot.classList.remove('cp-landing');
        }
        await countEddies(A, eddies);

        return;
    }
    const from = handRect(A, root, side, card);
    const center = A.center(card);
    spot.classList.add('cp-landing');
    const face = card.cloneNode(true);
    const ghost = side === 'p1' ? A.ghost(card, from, root) : A.ghost(A.backHtml(false), from, card);
    ghost.classList.add('ca-shown');
    try {
        await A.fly(ghost, from, center, A.t(root, '--ca-t-move'), side === 'p1' ? null : face);
        const tag = A.frag(`<span class="ca-say">${say(ctx.t, 'gesture.sell')}</span>`);
        ghost.appendChild(tag);
        await A.wait(A.hold(root));
        tag.remove();
        await A.fly(ghost, center, A.rect(card), A.t(root, '--ca-t-move'));
    } finally {
        ghost.remove();
        spot.classList.remove('cp-landing');
    }
    await countEddies(A, eddies);
}

/** Le nombre d'Eddies servi bat une fois. */
async function countEddies(A, eddies) {
    const sum = eddies.querySelector('.cp-eddies__sum b');
    if (sum) {
        await A.count(sum, sum.textContent);
    }
}

/**
 * Le paiement servi (`paid`), joué pendant la tenue au centre (`during: pay` du kit) : les emplacements qui ont payé,
 * peints dépensés dans l'état d'après, se redressent le temps du vol puis se couchent en lot ; le nombre d'Eddies servi
 * bat une fois. Rend le geste du paiement, à jouer pendant la tenue.
 */
function pay(A, root, model, side, paid) {
    const spots = paid.map((id) => spotOf(root, model, id)).filter((spot) => spot?.classList.contains('is-spent'));
    spots.forEach((spot) => spot.classList.remove('is-spent'));

    return async () => {
        await A.spend(spots, true);
        const sum = zone(root, `${side}-eddies`)?.querySelector('.cp-eddies__sum b');
        if (sum && spots.length > 0) {
            await A.count(sum, sum.textContent);
        }
    };
}

/**
 * B3 — jouer une Unit, par le chemin montré (§6 bis) : la Unit quitte la main, se montre au centre sous « Unit · N €$ »
 * le temps de la lire, le coût se paie pendant cette tenue (les cartes que le pas nomme dans `paid`), puis elle se pose
 * sur l'emplacement peint du field ; sa marque de Lag, peinte d'après `board`, entre ensuite (primitive 21). Celle du
 * CPU part de dos et se retourne en route : sa main est cachée.
 */
async function unit(A, root, model, gesture, ctx) {
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    const card = side ? zone(root, `${side}-field`)?.querySelector(`.cp-card[data-id="${CSS.escape(gesture.card)}"]`)
        : null;
    const spot = card?.closest('.cp-spot');
    if (!card || !spot) {
        return;
    }
    const spend = pay(A, root, model, side, gesture.paid);
    spot.classList.add('cp-landing');
    try {
        await (gesture.from ? direct(A, root, card, gesture.from, spend)
            : shownUnit(A, root, { card, side, spend, n: gesture.paid.length }, ctx));
    } finally {
        spot.classList.remove('cp-landing');
    }
    const lag = spot.querySelector(':scope > .cp-marks > .cp-mark--lag');
    if (lag) {
        await A.anim(lag, [{ opacity: 0, transform: 'translateY(-8px) scale(1.3)' }, { opacity: 1, transform: 'none' }],
            A.t(root, '--ca-t-mark'));
    }
}

/** B3 — le chemin montré d'une Unit : de la main au centre, la tenue « Unit · N €$ » et le paiement, puis le field. */
async function shownUnit(A, root, { card, side, spend, n }, ctx) {
    const from = handRect(A, root, side, card);
    const center = A.center(card);
    const ghost = side === 'p1' ? A.ghost(card, from, root) : A.ghost(A.backHtml(false), from, card);
    ghost.classList.add('ca-shown');
    try {
        await A.fly(ghost, from, center, A.t(root, '--ca-t-move'), side === 'p1' ? null : card.cloneNode(true));
        const tag = A.frag(`<span class="ca-say">${say(ctx.t, 'gesture.unit', { n })}</span>`);
        ghost.appendChild(tag);
        await Promise.all([A.wait(A.hold(root)), spend()]);
        tag.remove();
        await A.fly(ghost, center, A.rect(card), A.t(root, '--ca-t-move'));
    } finally {
        ghost.remove();
    }
}

/**
 * B4, seconde moitié — Call a Legend (3.11 du tableau des actions du kit) : le coût se paie d'abord (les cartes que le
 * pas nomme dans `paid` se couchent, le nombre d'Eddies servi bat), puis la Legend se retourne SUR PLACE (primitive 4),
 * dans l'orientation servie (11.14.1.3) : son dos, remis le temps du paiement, laisse place à la face peinte. Aucune
 * illumination `{Call}` : au palier B un `{Call}` imprimé est un effet sauté (ADR 0692), il ne s'active pas.
 */
async function call(A, root, model, gesture) {
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    const card = side
        ? zone(root, `${side}-legends`)?.querySelector(`.cp-card[data-id="${CSS.escape(gesture.card)}"]`) : null;
    if (!card) {
        return;
    }
    const spend = pay(A, root, model, side, gesture.paid);
    const back = A.frag(A.backHtml(true));
    card.replaceWith(back);
    try {
        await spend();
        await A.flip(back, (el) => {
            el.replaceWith(card);

            return card;
        });
    } finally {
        if (back.isConnected) {
            back.replaceWith(card);
        }
    }
}

/**
 * B13 — une Legend jouée au field (3.8, 5.3.1 du tableau des actions du kit : `play_legend`, `go_solo`) : le coût se
 * paie (les cartes de `paid` se couchent, le nombre d'Eddies servi bat) pendant que la Legend se tient à l'endroit d'où
 * elle part — sa place peinte d'avant (`kept`, `keepLegend()`) ou l'emplacement que le plateau sert pour elle dans son
 * Legends area (`legendsAway`), de dos, et alors elle se retourne en route (primitive 4) ; elle va ensuite à son
 * emplacement peint du field (primitive 1), ses marques servies entrent (le Lag, et le badge « GO SOLO · PEUT
 * ATTAQUER » de {Go Solo} quand le plateau le sert : primitives 21 et 12), puis l'emplacement du Legends area dit où
 * elle est.
 */
async function legend(A, root, model, gesture, kept) {
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    const card = side ? zone(root, `${side}-field`)?.querySelector(`.cp-card[data-id="${CSS.escape(gesture.card)}"]`)
        : null;
    const spot = card?.closest('.cp-spot');
    const away = side ? zone(root, `${side}-legends`)?.querySelector(`[data-legend-away="${CSS.escape(gesture.card)}"]`)
        : null;
    const from = kept?.rect ?? (away ? A.rect(away) : null);
    if (!card || !spot || !from) {
        return;
    }
    const spend = pay(A, root, model, side, gesture.paid);
    const faceUp = kept?.faceUp === true;
    spot.classList.add('cp-landing');
    away?.classList.add('cp-landing');
    const ghost = faceUp ? A.ghost(card, from, root) : A.ghost(A.backHtml(true), from, card);
    try {
        await spend();
        await A.fly(ghost, from, A.rect(card), A.t(root, '--ca-t-move'), faceUp ? null : card.cloneNode(true));
    } finally {
        ghost.remove();
        spot.classList.remove('cp-landing');
        away?.classList.remove('cp-landing');
    }
    const marks = [...spot.querySelectorAll(':scope > .cp-marks > .cp-mark')];
    await Promise.all(marks.map((mark) => A.anim(mark,
        [{ opacity: 0, transform: 'translateY(-8px) scale(1.3)' }, { opacity: 1, transform: 'none' }],
        A.t(root, '--ca-t-mark'))));
    if (away) {
        await A.anim(away, [{ opacity: 0 }, { opacity: 1 }], A.t(root, '--ca-t-mark'));
    }
}

/** Le Gear peint équipé d'un siège (`data-gear`), dans son field ou son Legends area : là où vit son porteur. */
function gearCard(root, side, id) {
    for (const area of ['field', 'legends']) {
        const card = zone(root, `${side}-${area}`)?.querySelector(`.cp-card[data-gear][data-id="${CSS.escape(id)}"]`);
        if (card) {
            return card;
        }
    }

    return null;
}

/**
 * B5, première moitié — jouer un Gear, par le chemin montré (§6 bis) : le Gear quitte la main, se montre au centre sous
 * « Gear · N €$ » le temps de le lire, le coût se paie pendant cette tenue (`paid`), puis il se pose sous son porteur,
 * sur la carte que l'état d'après peint équipée (`board…bodies[].gears`). La Power du porteur, peinte telle que `board`
 * la sert, bat une fois (primitive 11) : depuis la Power d'avant que le pas sert (`step.powers.holderBefore`, E9/5.19),
 * la couche montre l'écart (« +1 ») comme dans l'épreuve ; sans elle, sans écart. Celui du CPU part de dos et se
 * retourne en route : sa main est cachée.
 */
async function gear(A, root, model, gesture, ctx) {
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    const card = side ? gearCard(root, side, gesture.card) : null;
    if (!card) {
        return;
    }
    const carrier = card.closest('.cp-equip')?.querySelector(`.cp-card[data-id="${CSS.escape(gesture.holder)}"]`);
    const spend = pay(A, root, model, side, gesture.paid);
    card.classList.add('cp-landing');
    try {
        await (gesture.from ? direct(A, root, card, gesture.from, spend)
            : shownGear(A, root, { card, side, spend, n: gesture.paid.length }, ctx));
    } finally {
        card.classList.remove('cp-landing');
    }
    const power = carrier?.querySelector('.cp-card__power');
    if (power && gesture.before !== null) {
        const after = power.textContent;
        power.textContent = String(gesture.before);
        await A.value(power, after);
    } else if (power) {
        await A.count(power, power.textContent);
    }
}

/** B5 — le chemin montré d'un Gear : de la main au centre, la tenue « Gear · N €$ » et le paiement, puis le porteur. */
async function shownGear(A, root, { card, side, spend, n }, ctx) {
    const from = handRect(A, root, side, card);
    const center = A.center(card);
    const face = card.cloneNode(true);
    const ghost = side === 'p1' ? A.ghost(card, from, root) : A.ghost(A.backHtml(false), from, card);
    ghost.classList.add('ca-shown');
    try {
        await A.fly(ghost, from, center, A.t(root, '--ca-t-move'), side === 'p1' ? null : face);
        const tag = A.frag(`<span class="ca-say">${say(ctx.t, 'gesture.gear', { n })}</span>`);
        ghost.appendChild(tag);
        await Promise.all([A.wait(A.hold(root)), spend()]);
        tag.remove();
        await A.fly(ghost, center, A.rect(card), A.t(root, '--ca-t-move'));
    } finally {
        ghost.remove();
    }
}

/** Une carte peinte qui donne sa taille à un fantôme sans pièce d'arrivée : la dernière de la main, sinon une autre. */
function sizer(root, side) {
    const hand = zone(root, `${side}-hand`);
    const pieces = hand?.querySelectorAll(side === 'p1' ? '.cp-hcard .cp-card' : '.cp-back') ?? [];

    return pieces[pieces.length - 1] ?? root.querySelector('.cp-card, .cp-back');
}

/**
 * B5, seconde moitié — jouer un Program (3.7 du tableau des actions du kit, `act()` de `cp-anim-scenes.js`) : la carte
 * quitte la main (ou le point de lâcher d'un glisser, `opts.at` du kit), se montre au centre sous « Program · N €$ » le
 * temps de la lire, le coût se payant pendant cette tenue (`paid`) ; puis elle s'efface au centre : l'état d'après ne
 * la peint dans aucune zone (4.14.2), son effet est dans la file de la barre latérale (E9/5.26), et le pas qui la met
 * au trash la fait repartir du centre (`programTrash()`). Celle du CPU part de dos et se retourne en route.
 */
async function program(A, root, model, gesture, ctx) {
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    const size = side ? sizer(root, side) : null;
    if (!size) {
        return;
    }
    const face = cardHtml({ id: gesture.card, card: gesture.printed }, ctx);
    const from = gesture.from ?? handRect(A, root, side, size);
    const center = A.center(size);
    const ghost = side === 'p1' || gesture.from ? A.ghost(face, from, size) : A.ghost(A.backHtml(false), from, size);
    ghost.classList.add('ca-shown');
    try {
        await A.fly(ghost, from, center, A.t(root, '--ca-t-move'), side === 'p1' || gesture.from ? null : face);
        const tag = A.frag(`<span class="ca-say">${say(ctx.t, 'gesture.program', { n: gesture.paid.length })}</span>`);
        ghost.appendChild(tag);
        await Promise.all([A.wait(A.hold(root)), pay(A, root, model, side, gesture.paid)()]);
        tag.remove();
        await A.anim(ghost, [{ opacity: 1 }, { opacity: 0 }], A.t(root, '--ca-t-mark'), { fill: 'forwards' });
    } finally {
        ghost.remove();
    }
}

/**
 * B5, la fin du Program — son effet fini, la carte va du centre de la table au trash (`pr.out(trash)` du kit), sur la
 * carte que l'état d'après peint au dessus de la pile, masquée le temps du vol ; le compte servi du trash bat une fois.
 */
async function programTrash(A, root, gesture) {
    const id = CSS.escape(gesture.card);
    const pile = ['p1-trash', 'p2-trash'].map((key) => zone(root, key))
        .find((one) => one?.querySelector(`.cp-pile > .cp-card[data-id="${id}"]`));
    const card = pile?.querySelector(`.cp-pile > .cp-card[data-id="${id}"]`);
    if (!card) {
        return;
    }
    const center = A.center(card);
    card.classList.add('cp-landing');
    const ghost = A.ghost(card, center, root);
    ghost.classList.add('ca-shown');
    try {
        await A.anim(ghost, [{ opacity: 0 }, { opacity: 1 }], A.t(root, '--ca-t-mark'));
        await A.fly(ghost, center, A.rect(card), A.t(root, '--ca-t-move'));
    } finally {
        ghost.remove();
        card.classList.remove('cp-landing');
    }
    const count = pile.querySelector('.cp-count');
    if (count) {
        await A.count(count, count.textContent);
    }
}

/**
 * Ligne 3.12 — activer un effet : « la carte s'illumine ; coût puis effet ». La source peinte (`.cp-card[data-id]` du
 * plateau, où qu'elle soit : un Gear équipé porte son propre `data-id`) s'illumine sous l'étiquette du gabarit, puis
 * le paiement servi se joue (`pay()`, les emplacements de `paid` peints dépensés se redressent le temps de
 * l'illumination puis se couchent). Une source absente de la table (cachée) ne joue que le paiement.
 */
async function activate(A, root, model, gesture, ctx) {
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    const card = root.querySelector(`[data-k="play"] .cp-card[data-id="${CSS.escape(gesture.card)}"]`);
    const spend = side ? pay(A, root, model, side, gesture.paid) : null;
    if (card) {
        await A.glow(card, say(ctx.t, 'gesture.activate'));
    }
    if (spend) {
        await spend();
    }
}

/**
 * L'entrée en overtime (E9/5.15, 2.16 · 7.2) : la bannière « OVERTIME » au centre (primitive 14), le compte des Gigs
 * que le pas révèle dessous s'il est servi ; la barre du tour porte déjà l'état allumé, peint de `state.overtime`.
 */
function overtime(A, root, model, gesture, ctx) {
    const gigs = overtimeGigsOf(model, gesture.step);

    return banner(A, root, plain(ctx.t, 'banner.overtime'), gigs ? plain(ctx.t, 'banner.overtime_gigs', gigs) : '');
}

/**
 * Le Steal qui gagne en overtime (E9/5.15, 1.11) : le vol servi (B8), l'écran de fin peint masqué le temps du trajet,
 * puis la bannière de fin qui reste (B14).
 */
async function stealWon(A, root, model, gesture, kept, ctx) {
    const painted = root.querySelector('[data-end] .cp-end');
    painted?.classList.add('cp-landing');
    try {
        await steal(A, root, model, gesture, kept, ctx);
    } finally {
        painted?.classList.remove('cp-landing');
    }

    return end(A, root, gesture.seat === null ? null : sideOf(model, gesture.seat), gesture);
}

/** Les gestes de B2, le plateau déjà peint dans l'état d'après. */
function turnGesture(A, root, model, gesture, ctx) {
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    if (side === null) {
        return undefined;
    }
    switch (gesture.name) {
        case 'turn':
            return banner(A, root, plain(ctx.t, 'banner.turn', { n: model.turn ?? '' }),
                plain(ctx.t, `banner.turn_${side}`));
        case 'count':
            return count(A, root, side);
        case 'ready':
            return ready(A, root, model, ctx);
        case 'draw':
            return draw(A, root, model, gesture.seat, ctx);
        case 'rollIn':
            return rollIn(A, root, model, gesture.seat, ctx);
        default:
            return undefined;
    }
}

/**
 * Joue le geste nommé par le pas servi, le plateau déjà peint dans l'état d'après.
 *
 * @param {{name: string, seat: number|null, step: object}} gesture
 * @param {HTMLElement} root
 * @param {object} model
 * @param {{t: object}} ctx
 * @param {object|null} kept ce que la page peignait avant ce pas, gardé pour le geste qui le montre partir (le Fight)
 */
export async function playGesture(gesture, root, model, ctx, kept = null) {
    const A = anim();
    if (A) {
        settleArrow(model, gesture);
    }
    if (!A || !gesture) {
        return;
    }
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    switch (gesture.name) {
        case 'roll':
            return roll(A, root, model, gesture.step);
        case 'deal':
            return deal(A, root);
        case 'redraw':
            return gesture.seat === null ? undefined : redraw(A, root, model, gesture.seat);
        case 'spend':
            return gesture.seat === null ? undefined : spend(A, root, model, gesture.seat);
        case 'begin':
            return banner(A, root, plain(ctx.t, 'banner.begin'), side ? plain(ctx.t, `banner.begin_${side}`) : '');
        case 'chosen':
            return side ? banner(A, root, plain(ctx.t, `banner.${gesture.step.actionId}_${side}`), '') : undefined;
        case 'end':
            return end(A, root, side, gesture);
        case 'sell':
            return sell(A, root, model, gesture, ctx);
        case 'unit':
            return unit(A, root, model, gesture, ctx);
        case 'call':
            return call(A, root, model, gesture);
        case 'gear':
            return gear(A, root, model, gesture, ctx);
        case 'program':
            return program(A, root, model, gesture, ctx);
        case 'programTrash':
            return programTrash(A, root, gesture);
        case 'activate':
            return activate(A, root, model, gesture, ctx);
        case 'attack':
            return declare(A, root, model, gesture, ctx);
        case 'react':
            return reactOpen(A, root, model, gesture, ctx);
        case 'reactEnd':
            return reactEnd(A, root, model, gesture, kept);
        case 'block':
            return block(A, root, model, gesture, kept, ctx);
        case 'fight':
            return fight(A, root, model, gesture, kept, ctx);
        case 'stealOpen':
            return stealOpen(A, root, ctx);
        case 'steal':
            return steal(A, root, model, gesture, kept, ctx);
        case 'pass':
            return passed(A, root);
        case 'endTriggers':
            return endTriggers(A, root, model, gesture, ctx, spotOf);
        case 'endEffects':
            return endEffects(A, root, model, gesture, spotOf);
        case 'loseLag':
            return loseLag(A, root, model, gesture, ctx, spotOf);
        case 'resetTurn':
            return resetTurn(A, root, model, gesture, kept, spotOf);
        case 'overtime':
            return overtime(A, root, model, gesture, ctx);
        case 'stealWon':
            return stealWon(A, root, model, gesture, kept, ctx);
        case 'adjust':
            return adjust(A, root, model, gesture);
        case 'legend':
            return legend(A, root, model, gesture, kept);
        case 'defeat':
            return defeat(A, root, gesture, kept);
        case 'look':
            return look(A, root, model, gesture, kept, ctx);
        default:
            return turnGesture(A, root, model, gesture, ctx);
    }
}

/**
 * La demande du roll in posée au joueur (2.8) : l'étape s'écrit après START, et les dés que l'offre désigne
 * s'entourent l'un après l'autre, DANS L'ORDRE SERVI. Sans la couche, ils s'entourent sans geste.
 *
 * @param {HTMLElement} root
 * @param {HTMLElement[]} dice les dés offerts, déjà marqués par la page
 * @param {{t: object}} ctx
 */
export function offerDice(root, dice, ctx) {
    const A = anim();
    if (!A) {
        dice.forEach((die) => die.classList.add('ca-offer'));

        return Promise.resolve();
    }
    crumb(A, root, 'roll_in', ctx);

    return A.offer(dice);
}

/**
 * La demande du Steal posée au joueur (4.4.3) : l'étape « Attaque › Steal », et les Gigs que l'offre désigne
 * s'entourent l'un après l'autre, DANS L'ORDRE SERVI. Sans la couche, ils s'entourent sans geste.
 *
 * @param {HTMLElement} root
 * @param {HTMLElement[]} gigs les Gigs offerts, déjà marqués par la page
 * @param {{t: object}} ctx
 */
export function offerSteal(root, gigs, ctx) {
    const A = anim();
    if (!A) {
        gigs.forEach((gig) => gig.classList.add('ca-offer'));

        return Promise.resolve();
    }

    return offerStealOf(A, root, gigs, ctx);
}

/**
 * La React Step posée au joueur (6.16) : l'étape, la flèche de l'attaque servie, puis ce que les autres réponses
 * servies désignent s'entoure. Sans la couche, ils s'entourent sans geste.
 *
 * @param {HTMLElement} root
 * @param {object} model
 * @param {HTMLElement[]} responders
 * @param {{t: object}} ctx
 */
export function offerReact(root, model, responders, ctx) {
    const A = anim();
    if (!A) {
        responders.forEach((one) => one.classList.add('ca-offer'));

        return Promise.resolve();
    }

    return offerReactOf(A, root, model, responders, ctx);
}

/**
 * Un bouton de VOS GESTES pressé (E9/5.25) : l'entourage d'avant se retire, puis ce que ses offres désignent s'entoure
 * l'un après l'autre, DANS L'ORDRE SERVI (`offer()`) ; une liste vide ne fait que retirer. Sans la couche, sans geste.
 *
 * @param {HTMLElement} root
 * @param {HTMLElement[]} els
 */
export function offerActs(root, els) {
    const A = anim();
    const play = root.querySelector('[data-k="play"]') ?? root;
    if (!A) {
        play.querySelectorAll('.ca-offer').forEach((one) => one.classList.remove('ca-offer'));
        els.forEach((one) => one.classList.add('ca-offer'));

        return Promise.resolve();
    }
    A.clearOffer(play);

    return els.length === 0 ? Promise.resolve() : A.offer(els);
}

/** Le dé choisi (un dé du roll in, un Gig du Steal) passe au jaune, les autres restent entourés (`pick()`). */
export function pickDie(root, die) {
    const A = anim();
    const offered = [...root.querySelectorAll('[data-roll], [data-steal]')];
    offered.forEach((one) => {
        one.classList.remove('ca-picked');
        one.classList.add('ca-offer');
    });
    if (!A) {
        die.classList.remove('ca-offer');
        die.classList.add('ca-picked');

        return Promise.resolve(die);
    }

    return A.pick(die, offered, true);
}

/**
 * La main rendue par un mulligan (`use_mulligan`), jouée AVANT de repeindre : les cartes de la main peinte repartent
 * au deck, face cachée (B1, « Mulligan : 6 cartes rendues »).
 */
export function returnHand(root) {
    const A = anim();
    const deck = zone(root, 'p1-deck');
    const cards = [...root.querySelectorAll('.cp-hand > .cp-hcard')].reverse();
    if (!A || !deck || cards.length === 0) {
        return Promise.resolve();
    }

    return A.batch(cards, (card) => A.leave(card, deck, { down: true }));
}

/**
 * La fenêtre du mulligan s'ouvre (F) et la main peinte y vient en grand, une carte à la fois, depuis la main.
 *
 * @param {HTMLElement} root
 */
export async function openMulligan(root) {
    const A = anim();
    if (!A) {
        root.dataset.modal = 'mull';

        return;
    }
    const grid = root.querySelector('[data-k="mull-grid"]');
    const big = [...(grid?.querySelectorAll('.cp-card') ?? [])];
    big.forEach((card) => card.classList.add('cp-landing'));
    await A.modal(root, 'mull', true);
    await A.batch(big, (card) => {
        const source = root.querySelector(`.cp-hand .cp-card[data-id="${CSS.escape(card.dataset.id ?? '')}"]`);
        if (!source) {
            card.classList.remove('cp-landing');

            return null;
        }
        const from = A.rect(source);
        const ghost = A.ghost(source, from, root);

        return A.fly(ghost, from, A.rect(card), A.t(root, '--ca-t-move')).then(() => {
            ghost.remove();
            card.classList.remove('cp-landing');
        });
    });
}

// E9/5.26 : l'effet dont la source s'est illuminée en dernier — elle ne s'illumine qu'à son arrivée en cours.
let litEffect = null;

/**
 * La file des effets sur la table (B8, B15 ; 5.8.1, 5.8.2, 5.8.5) : la source de l'effet en cours s'illumine
 * (`glow`, une fois par effet), celles des effets en attente portent la marque « EN ATTENTE » (`badge`, `wait`). Une
 * source absente de la table (cachée, dans une zone que le plateau ne peint pas) ne joue rien. Sans la couche, rien.
 *
 * @param {HTMLElement} root
 * @param {{resolving: object|null, pending: object[]}|null} queue `queueOf()`
 * @param {object} t le catalogue des textes
 */
export async function lightEffects(root, queue, t) {
    const A = anim();
    const play = root.querySelector('[data-k="play"]');
    const on = (one) => (one && !one.hidden && play
        ? play.querySelector(`.cp-card[data-id="${CSS.escape(one.source)}"]`) : null);
    if (!A || !queue) {
        litEffect = queue?.resolving?.effect ?? null;

        return;
    }
    const waiting = queue.pending.map(on).filter((el) => el && !A.marks(el).querySelector('.cp-mark--wait'));
    await Promise.all(waiting.map((el) => A.badge(el, 'wait', t?.['queue.title'] ?? 'EN ATTENTE', true)));
    const now = queue.resolving;
    if (now && now.effect !== litEffect) {
        litEffect = now.effect;
        const el = on(now);
        if (el) {
            await A.glow(el);
        }
    }
}

/**
 * Une fenêtre du plateau s'ouvre (F, `CpAnim.modal`) : celle du détail d'une carte (E9/5.4). Sans la couche, elle
 * s'ouvre sans geste.
 *
 * @param {HTMLElement} root
 * @param {string} name la fenêtre (`data-modal`)
 */
export function openModal(root, name) {
    const A = anim();
    if (!A) {
        root.dataset.modal = name;

        return Promise.resolve();
    }

    return A.modal(root, name, true);
}

/** La même fenêtre se ferme. */
export function closeModal(root, name) {
    const A = anim();
    if (!A) {
        root.dataset.modal = '';

        return Promise.resolve();
    }

    return A.modal(root, name, false);
}

/** La fenêtre du mulligan se ferme, la réponse acceptée. */
export function closeMulligan(root) {
    const A = anim();
    if (!A) {
        root.dataset.modal = '';

        return Promise.resolve();
    }

    return A.modal(root, 'mull', false);
}

/**
 * Le refus (15, B9) : `source`, ce qui a envoyé la réponse, secoue et la bulle dit `html` ; rend quand la bulle est
 * retirée. Sans la couche, ou une pièce qui n'est plus dans la page, aucun geste : la ligne du refus reste.
 *
 * @param {HTMLElement|null} source
 * @param {string} html le refus déjà échappé (`refusalHtml()`)
 */
/** La bulle du refus sera-t-elle peinte sur cette pièce (la couche est là, la pièce aussi) ? */
export function bubbles(source) {
    return !!anim() && !!source?.isConnected;
}

export function refuse(source, html) {
    const A = anim();
    if (!A || !source?.isConnected) {
        return Promise.resolve();
    }

    return A.refuse(source, html);
}

/** Le jeton d'un pas du lecteur (§7 bis, `CpAnim.step()`), `null` sans la couche. */
export function stepToken(root) {
    return anim()?.step(root) ?? null;
}

/** La barre « L'adversaire joue » que la page peint (E9/5.21), gardée avant un repeint ; `null` sans elle. */
export function keepOpponentBar(root) {
    return opponentBar(root);
}

/**
 * L'entrée ou la sortie de la barre « L'adversaire joue » autour du geste d'un pas (E9/5.21) ; sans la couche, rien.
 *
 * @param {HTMLElement} root
 * @param {HTMLElement|null} before la barre peinte avant le pas
 * @param {Promise<*>} gesture le geste du pas, en cours
 */
export function playOpponentWait(root, before, gesture) {
    const A = anim();

    return A ? opponentWait(A, root, before, gesture) : Promise.resolve();
}

/** La tenue d'un pas du CPU sans geste dessiné, en millisecondes (E9/5.21) ; `0` sans la couche. */
export function restMs(root) {
    const A = anim();

    return A ? rest(A, root) : 0;
}

/** E9/5.40 : la barre d'attente d'une demande d'effet posée à l'adversaire, peinte avant le pas, ou `null`. */
export function keepEffectBar(root) {
    return effectBar(root);
}

/** E9/5.40 : les marques « CIBLE » du pas précédent retirées ; sans la couche, rien. */
export function clearEffectChosen() {
    const A = anim();

    return A ? clearChosen(A) : Promise.resolve();
}

/**
 * E9/5.40 : l'entrée de la barre « En attente de l'adversaire · … » et les marques « CIBLE » des pièces que la réponse
 * de l'adversaire désigne, sur le plateau peint ; sans la couche, rien.
 *
 * @param {HTMLElement} root
 * @param {HTMLElement|null} before la barre peinte avant le pas
 * @param {string[]} chosen
 * @param {object} t les textes du gabarit
 */
export function playEffectAnnounce(root, before, chosen, t) {
    const A = anim();

    return A ? announce(A, root, before, chosen, t?.['effect.target'] ?? 'CIBLE') : Promise.resolve();
}
