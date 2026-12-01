/*
 * LES PRIMITIVES DU LECTEUR DE PAS, posées sur le plateau — one-piece E6/4.3 à E6/4.6, E6/4.8, E6/4.9, E6/4.20.
 * La moitié DOM de `board-step.js` : chaque appel planifié y devient une primitive du kit d'Ink Panel (`window.OpAnim`, `op-anim.js`, chargé tel quel
 * et jamais édité). Ce module trouve les éléments que la primitive anime — une pile, un compteur, une main, une
 * carte — dans le plateau que le rendu de la 4.2 a dessiné pour le rang d'avant, et n'en écrit aucun autre.
 *
 * Ce qu'il anime est provisoire : le dernier appel d'un pas (`pose`) redessine le plateau entier depuis l'état reçu,
 * si bien qu'une carte mal placée en route ne survit jamais au pas. Une carte cachée qui part d'une zone posée est
 * nommée par sa place d'ARRIVÉE (`s1-deck-45`, E5/4.6) : l'élément qui voyage est alors la première carte de sa zone
 * de départ que le pas n'a pas encore prise — un sprite de dos, aucune position de règle.
 *
 * Les aides de scène de l'épreuve (`placeLife`, `setScore`, `donSync`, `anim-kit-scenes.js`, hors dépôt) sont
 * réécrites ici sur les primitives (E6/4.4) : une carte de Vie fait baisser le deck et monter « n / Vie » ; le score
 * de la gouttière prend le nombre servi ; la zone de Coût recompte ses DON!! dessinées (`--a`, `--r`, le bilan) après
 * chaque mouvement `don`. Ces comptes sont ceux du DESSIN en route, jamais une règle : la pose les remplace.
 *
 * La vitesse est celle du CSS (`--op-speed`), le mouvement réduit celui d'`op-anim.css` : aucune ligne ici.
 */

import { bonusLive, cardHtml, donBadgeHtml, escapeHtml, playedFlagHtml } from './board-view.js';
import { appendLog } from './board-log.js';
import { clashHtml, inPlayHtml } from './board-mid.js';
import { clashResultHtml } from './board-battle.js';
import { playEnd } from './board-end-gesture.js';
import { cardTextHtml, effectShape, waitHtml } from './board-effect.js';
import { arrival, handCount, handDelta, movedPrims } from './board-moved-anim.js';
import { valuesPrims } from './board-values-anim.js';
import { replacePrims } from './board-replace-anim.js';
import { negatedOf } from './board-values.js';
import { donRoute, donSelector } from './board-don.js';

/** Ce qu'une carte fait dans le panneau « En jeu » avant de partir au Trash (E6/4.19) : s'illuminer, se tenir. */
export const GLOW = 'glow';
export const HOLD = 'hold';

/** La part de la tenue que la démo B5 donne à un Événement `[Contre]` montré (`--op-t-hold`, × 0,6). */
const HELD = 0.6;

/**
 * Le passage d'une carte de la main au Trash par « En jeu », PUR (E6/4.8, E6/4.19) : l'étiquette du panneau et ce que
 * la carte y fait. Un Événement — sa catégorie imprimée, lue pour la nommer — joué en phase Principale dit « Event » et
 * s'illumine de « Main » (démo B4) ; joué en Contre, il dit « Counter » et se tient (démo B5) ; toute autre carte (le
 * Contre d'un Personnage) passe sans rien faire.
 *
 * @param {{counter: boolean}} call l'appel `present` (`board-step.js`)
 * @param {object|null} printed la carte imprimée (le catalogue), `null` si le siège ne la voit pas
 * @returns {{hint: string, act: ?string, keyword: ?string}}
 */
export function presentShape(call, printed) {
    const event = printed?.category === 'evenement';
    if (call.counter) {
        return { hint: 'in_play.counter', act: event ? HOLD : null, keyword: null };
    }

    return event ? { hint: 'in_play.event', act: GLOW, keyword: 'in_play.event_main' }
        : { hint: 'in_play.to_trash', act: null, keyword: null };
}

/**
 * @param {HTMLElement} root le plateau (`[data-op-board]`)
 * @param {{t: object, catalogue: object, viewer: number, pose: function, chosen: HTMLElement[], played: ?object}}
 *        context `chosen` : les DON!! que le joueur a sélectionnées pour le don qu'il vient d'envoyer (E6/4.6), celles
 *        qui partent ; `played` : le Personnage que le joueur vient de jouer (E6/4.7) — `{id, card, slot}`, `card`
 *        l'élément lâché par un glisser s'il attend dans le calque d'`op-dnd.js`, `slot` le rang de l'emplacement où il
 *        a été lâché (`null` : le premier libre, écart 5) ; `model` : le modèle du rang reçu (la bande du combat, E6/4.8)
 */
export function primitives(root, { t, catalogue, viewer, pose, chosen = [], played = null, model = null }) {
    const anim = window.OpAnim;
    const taken = new Set();
    const half = (seat) => root.querySelector(`[data-half="${seat === viewer ? 'bottom' : 'top'}"]`);
    const zoneOf = (seat, zone) => half(seat)?.querySelector(`[data-zone="${ZONES[zone] ?? zone}"]`) ?? null;
    const pile = (seat, zone) => zoneOf(seat, zone)?.querySelector('.op-pile') ?? null;
    const counter = (seat, zone) => zoneOf(seat, zone)?.querySelector('.op-zone__n') ?? null;
    const hand = (seat) => root.querySelector(`[data-hand="${seat === viewer ? 'bottom' : 'top'}"]`);
    const container = (seat, zone) => (zone === 'hand' ? hand(seat) : zoneOf(seat, zone));
    const donZone = (seat) => zoneOf(seat, 'cost')?.querySelector('.op-don') ?? null;
    const byId = (id) => (id ? [...root.querySelectorAll('.op-card[data-id]')].find((n) => n.dataset.id === id) : null)
        ?? null;

    const tick = (seat, zone, delta) => {
        const node = counter(seat, zone);
        const n = Number.parseInt(node?.textContent ?? '', 10);

        return node && Number.isInteger(n) ? anim.count(node, Math.max(0, n + delta)) : null;
    };

    /** Le bilan de la zone de Coût recompté sur ses DON!! dessinées ; `shift` décale « données » (0), « deck » (1). */
    const donSync = (seat, shift = {}) => {
        const box = donZone(seat);
        if (!box) {
            return;
        }
        const active = box.querySelectorAll('.op-don__card:not(.is-rested)').length;
        const rested = box.querySelectorAll('.op-don__card.is-rested').length;
        box.style.setProperty('--a', String(active));
        box.style.setProperty('--r', String(rested));
        const sum = zoneOf(seat, 'cost').querySelectorAll('.op-don__sum > b');
        const more = zoneOf(seat, 'cost').querySelectorAll('.op-don__more b');
        [[sum[0], active], [sum[1], rested]].forEach(([node, n]) => node && anim.count(node, n));
        Object.entries(shift).forEach(([index, delta]) => {
            const node = more[Number(index)];
            const n = Number.parseInt(node?.textContent ?? '', 10);
            if (node && Number.isInteger(n)) {
                anim.count(node, Math.max(0, n + delta));
            }
        });
    };
    const donCard = (rested) => fragment(`<span class="op-don__card${rested ? ' is-rested' : ''}">`
        + `${t.html('cost.don_card')}</span>`);

    /** « n / Vie » monte d'une carte : le nombre change, la Vie imprimée reste. */
    const lifeTick = (seat) => {
        const node = zoneOf(seat, 'life')?.querySelector('.op-life__n');
        const n = Number.parseInt(node?.textContent ?? '', 10);

        return node && Number.isInteger(n)
            ? anim.value(node, `${n + 1}${node.querySelector('small')?.outerHTML ?? ''}`) : null;
    };

    /**
     * L'élément d'une carte dans sa zone de départ : celle que le joueur a lâchée (`played`), la carte de la main qui
     * attend au panneau « En jeu » (le sixième Personnage, E6/4.31), par son identité si elle est dessinée, par le rang
     * de sa place servie (`at`, une carte révélée), sinon la première libre.
     */
    const cardEl = (where, id, at = null) => {
        if (where.zone === 'outside') {
            // La carte d'un `[Déclenchement]` hors de toute zone : celle que le panneau « En jeu » montre (E6/4.41).
            const shown = root.querySelector('[data-in-play] .op-card');

            return shown && !taken.has(shown) ? (taken.add(shown), shown) : null;
        }
        if (played?.card && id && played.id === id && !taken.has(played.card)) {
            taken.add(played.card);

            return played.card;
        }
        const waiting = where.zone === 'hand' && id
            ? [...root.querySelectorAll('[data-in-play] .op-card[data-id]')].find((n) => n.dataset.id === id) : null;
        if (waiting && !taken.has(waiting)) {
            taken.add(waiting);

            return waiting;
        }
        const box = container(where.seat, where.zone);
        const cards = box ? [...box.querySelectorAll('.op-card')].filter((node) => !taken.has(node)) : [];
        const placed = Number.isInteger(at) ? box?.querySelectorAll('.op-card')[at] ?? null : null;
        const found = cards.find((node) => node.dataset.id === id)
            ?? (placed && !taken.has(placed) ? placed : null) ?? cards[0] ?? null;
        if (found) {
            taken.add(found);
        }

        return found;
    };

    /** Où une carte qui naît sur une pile se pose : la main en éventail, une place de Vie, un emplacement. */
    const landing = (where, element) => {
        if (where.zone === 'hand') {
            const box = hand(where.seat);
            const n = [...box.children].filter((node) => node.classList.contains('op-card')).length;
            box.style.setProperty('--n', String(n + 1));
            element.style.setProperty('--i', String(n));

            return box;
        }
        if (where.zone === 'life') {
            return lifePlace(zoneOf(where.seat, 'life'), where.seat === viewer);
        }
        const box = zoneOf(where.seat, where.zone);
        const chosen = where.zone === 'character' && played !== null && played.id === element.dataset.id
            && Number.isInteger(played.slot);
        const chosenSlot = chosen ? box?.querySelectorAll('.op-slot')[played.slot] ?? null : null;
        if (chosenSlot?.classList.contains('is-empty')) {
            return chosenSlot;
        }

        return box?.querySelector('.op-slot.is-empty') ?? box?.querySelector('.op-slot') ?? box;
    };

    // Les aides que les cartes déplacées par un effet partagent (E6/4.13, `board-moved-anim.js`).
    const kit = { anim, t, catalogue, root, viewer, pile, zoneOf, hand, tick, reveal, cardEl, byId, fragment, cardHtml,
        landing, escape: escapeHtml, copy: inPlayCopy };
    const hands = (call) => [call.from?.seat, call.to?.seat].filter((seat, i, all) => Number.isInteger(seat)
        && all.indexOf(seat) === i).forEach((seat) => handCount(kit, seat, handDelta(call, seat)));
    /** Un départ du terrain et ses DON!! rendues EN MÊME TEMPS (5.3.9, démo B13) ; sans elles, le départ seul. */
    const withDons = (call, depart) => (call.returning ? Promise.all([depart, donCall(call.returning)]) : depart);

    return {
        ...movedPrims(kit),
        // Les valeurs, les marques et les durées d'un effet (E6/4.14) : `power`, `cost`, `mark`, `expire`.
        ...valuesPrims(kit),
        // Les remplacements et la protection qui joue (E6/4.21) : `replace`, `prevent`.
        ...replacePrims(kit),
        shuffle: (call) => (pile(call.seat, call.zone) ? anim.shuffle(pile(call.seat, call.zone)) : null),
        banner: (call) => {
            if (call.gutter) {
                turnTo(call.gutter);
            }

            return anim.banner(root.querySelector('.op-bd'), t.html(call.key, call.holes ?? {})
                + (call.sub ? `<small>${t.html(call.sub, call.subHoles ?? {})}</small>` : ''));
        },
        phase: (call) => {
            const list = root.querySelector('[data-mid] .op-phase');

            return list && call.at >= 0 ? anim.phase(list, call.at) : null;
        },
        enter: (call) => {
            const element = fragment(cardHtml({ id: call.card.id, number: call.card.number, rested: false },
                catalogue, t, { facedown: call.card.faceDown }));
            const from = pile(call.from.seat, call.from.zone);
            const into = landing(call.to, element);
            if (!from || !into) {
                return null;
            }

            return anim.enter(element, from, into, { index: call.index })
                .then(() => {
                    hands(call);

                    return Promise.all([tick(call.from.seat, call.from.zone, -1),
                        call.to.zone === 'life' ? lifeTick(call.to.seat) : null]);
                })
                .then(() => arrival(kit, call, element))
                .then(() => (call.played ? anim.badge(element, playedFlagHtml(t)) : null));
        },
        leave: (call) => {
            const element = cardEl(call.from, call.card.id, call.card.at ?? null);
            const to = pile(call.to.seat, call.to.zone);
            if (!element || !to) {
                return null;
            }
            // Défaussée de la main adverse par un effet, elle se retourne en route (5.1.3) ; vue, elle se retourne
            // face cachée vers le deck (5.2.5).
            let turned = call.flip ? anim.flip(element, true) : Promise.resolve();
            if (call.card.reveal) {
                turned = reveal(element, call.card.reveal);
            }
            // Une carte qui quitte un emplacement du terrain par un simple trajet (le Personnage défaussé pour un
            // sixième, le Lieu remplacé, E6/4.11) : sa légende part avec elle, l'emplacement se libère pour la pose
            // qui suit — sans le tampon du K.O. (ligne 3.5 de l'épreuve).
            const slot = element.closest('.op-slot');
            slot?.querySelector('.op-slot__cap')?.remove();

            return withDons(call, turned.then(() => anim.leave(element, to, { index: call.index }))
                .then(() => {
                    slot?.classList.add('is-empty');
                    hands(call);

                    return tick(call.to.seat, call.to.zone, 1);
                })
                .then(() => arrival(kit, call, null)));
        },
        move: (call) => {
            const element = cardEl(call.from, call.card.id, call.card.at ?? null);
            const into = element ? landing(call.to, element) : null;
            if (!element || !into) {
                return null;
            }
            const turned = call.flip ? anim.flip(element, true) : Promise.resolve();
            const prepare = preparing(call);
            // Une carte qui quitte le terrain (5.2.4) libère son emplacement ; une carte de Vie, sa place (5.4.7).
            const slot = element.closest('.op-slot');
            slot?.querySelector('.op-slot__cap')?.remove();
            const down = call.from.zone === 'life' ? lifeGone(element, call.from.seat) : null;

            return withDons(call, Promise.all([down, turned.then(() => anim.move(element, into,
                { index: call.index, prepare }))])
                .then(() => {
                    if (slot && !slot.contains(element)) {
                        slot.classList.add('is-empty');
                    }
                    hands(call);

                    return call.to.zone === 'life' ? lifeTick(call.to.seat) : null;
                })
                .then(() => (call.card.reveal ? reveal(element, call.card.reveal) : null))
                .then(() => (call.from.zone === 'outside' ? fillInPlay() : null))
                .then(() => arrival(kit, call, element))
                .then(() => (call.played ? anim.badge(element, playedFlagHtml(t)) : null)));
        },
        count: (call) => Promise.all([tick(call.from.seat, call.from.zone, call.from.zone === call.to.zone ? 0 : -1),
            tick(call.to.seat, call.to.zone, call.from.zone === call.to.zone ? 0 : 1), arrival(kit, call, null)]),
        don: (call) => donCall(call),
        ready: (call) => {
            const cards = call.cards.map(byId).filter(Boolean);
            cards.forEach((card) => card.closest('.op-slot')?.querySelector('.op-slot__cap')?.remove());

            return cards.length > 0 ? anim.rest(cards, false) : null;
        },
        no_draw: (call) => {
            const deck = zoneOf(call.seat, 'deck');

            return deck ? anim.badge(deck, `<span class="op-until">${t.html('turn.no_draw')}</span>`)
                .then((badge) => anim.wait(anim.t(root, '--op-t-hold')).then(() => anim.unbadge(badge))) : null;
        },
        score: (call) => {
            const side = call.seat === viewer ? 'me' : 'opp';
            const row = [...root.querySelectorAll('[data-mid] .op-score__row')].find((n) => n.dataset.side === side);
            const node = row?.querySelector('.op-score__n');
            const old = Number.parseInt(node?.textContent ?? '', 10);
            if (!node || !Number.isInteger(call.n)) {
                return null;
            }
            row.classList.toggle('is-last', call.n === 1);
            const sign = call.n > old ? '+' : '−';
            const delta = Number.isInteger(old) && old !== call.n ? `${sign}${Math.abs(call.n - old)}` : null;

            return anim.value(node, `${call.n}${node.querySelector('small')?.outerHTML ?? ''}`, delta);
        },
        rest: (call) => {
            const cards = call.cards.map(byId).filter(Boolean);

            return cards.length > 0 ? anim.rest(cards, true) : null;
        },
        attack: (call) => strike(call.attacker, call.target),
        present: (call) => present(call),
        band: (call) => band(call.battle, call.retract === true),
        clash: (call) => clash(call),
        life: (call) => life(call),
        trigger: (call) => trigger(call),
        release: (call) => release(call),
        shown: (call) => shown(call),
        // La fin de partie (E6/4.22, démos B10 à B10d) : le tampon, le deck vide, la bannière qui reste, les marques.
        end: (call) => playEnd(root, call, { t, viewer, half }),
        // L'effet (E6/4.12, démos B2, B6, B17) : la carte au panneau « En jeu », illuminée selon son issue.
        effect: (call) => effect(call),
        // La réponse de l'adversaire à une demande d'effet (E6/4.16, `choose`) : ses cartes choisies s'enfoncent.
        choose: (call) => anim.batch(call.cards.map(byId).filter(Boolean), (card) => {
            card.classList.add('fx-answer');

            return anim.press(card).then(() => card.classList.remove('fx-answer'));
        }),
        // « En attente » sur les cartes d'un effet en file (E6/4.12, 6.12, démo B9).
        waiting: (call) => {
            const marks = call.cards.map(byId).filter((card) => card && !card.querySelector('[data-fx-wait]'))
                .map((card) => anim.badge(card, waitHtml(t)));

            return marks.length > 0 ? Promise.all(marks) : null;
        },
        ko: (call) => {
            const element = byId(call.card.id) ?? cardEl(call.from, call.card.id);
            const to = pile(call.to.seat, call.to.zone);
            if (!element || !to) {
                return null;
            }
            const slot = element.closest('.op-slot');
            slot?.querySelector('.op-slot__cap')?.remove();

            // Ses DON!! reviennent épuisées pendant le tampon et le départ (B13, 5.3.9).
            return withDons(call, anim.ko(element, to, counter(call.to.seat, call.to.zone))
                .then(() => slot?.classList.add('is-empty')));
        },
        // Le journal garde toute la partie et défile (E6/4.6.2) : chaque ligne neuve par `OpAnim.log`.
        log: (lines) => appendLog(root.querySelector('[data-log]'), lines, t),
        error: (error) => console.error(error),
        pose,
    };

    /**
     * La flèche du combat (E6/4.8, lignes 4.2 et 4.5) : tracée de l'attaquant à sa cible (`strike`) ; déjà posée vers
     * une autre cible — le blocage —, elle se rétracte et se retrace vers la nouvelle (`redirect`).
     */
    function strike(attacker, target) {
        const svg = root.querySelector('.op-bd .op-strike');
        const src = byId(attacker);
        const tgt = byId(target);
        if (!svg || !src || !tgt) {
            return null;
        }
        const shown = svg.style.display !== 'none' && svg.dataset.attacker === attacker && svg.dataset.target;
        svg.dataset.attacker = attacker;
        svg.dataset.target = target;
        if (shown === target) {
            return null;
        }

        return shown ? anim.redirect(svg, src, tgt) : anim.strike(svg, src, tgt);
    }

    /**
     * Une carte de la main au Trash (E6/4.8, ligne 4.8, démo B5) : elle passe par « En jeu » (`present`), s'y retourne
     * si elle était de dos, puis part au Trash ; le panneau reprend ensuite ce que le rendu direct y avait posé.
     *
     * UN ÉVÉNEMENT (E6/4.19, lignes 3.8 et 4.9, démos B4 et B5) — sa catégorie imprimée le dit, le catalogue étant lu
     * pour nommer la carte — fait le même trajet, le panneau disant « Event » : joué en phase Principale, il s'illumine
     * (`glow`, « Main ») avant de partir ; joué en Contre, il se tient le temps de la démo B5 (60 % de la tenue). Son
     * effet n'est pas joué ici : il se résout au rang suivant (E5/4.25), posé sans voyage jusqu'à la 4.12.
     */
    function present(call) {
        const element = cardEl(call.from, call.card.id, call.card.at ?? null);
        const sec = root.querySelector('[data-in-play]')?.closest('.op-side__sec') ?? null;
        const to = pile(call.to.seat, call.to.zone);
        if (!element || !sec || !to) {
            return null;
        }
        const saved = sec.innerHTML;
        const number = call.card.reveal ?? call.card.number;
        const printed = number ? catalogue[number] ?? null : null;
        const shape = presentShape(call, printed);
        const shown = anim.present(element, sec, {
            tag: t.html('side.in_play'),
            hint: t.html(shape.hint),
            name: escapeHtml(printed?.name ?? number ?? ''),
            num: escapeHtml(number ?? ''),
            prepare: toBoardCard,
        });
        const acts = () => {
            if (shape.act === GLOW) {
                return anim.glow(element, t.html(shape.keyword));
            }

            return shape.act === HOLD ? anim.wait(anim.t(element, '--op-t-hold', HELD)) : null;
        };

        return shown.then(() => (call.card.reveal ? reveal(element, call.card.reveal) : null))
            .then(acts)
            .then(() => anim.leave(element, to))
            .then(() => {
                sec.innerHTML = saved;

                return tick(call.to.seat, call.to.zone, 1);
            });
    }

    /**
     * La bande du combat (E6/4.8, démos B5, B6, B7b) : l'étape servie s'écrit au bout de la phase allumée
     * (« › Battle › Block », `phase`) et le combat compact s'ouvre (`clash`) — chacun seulement si l'écran ne le montre
     * pas déjà ; combat fini (`null`), la flèche se rétracte (`unstrike`), la pose retire le reste. Un combat gardé dont
     * la cible vient d'être mise K.O. (`retract`, E6/4.40) rétracte sa flèche, puis écrit son étape.
     */
    function band(battle, retract = false) {
        const mid = root.querySelector('[data-mid]');
        const svg = root.querySelector('.op-bd .op-strike');
        const drawn = svg && svg.style.display !== 'none' && svg.dataset.target;
        if (battle === null) {
            return drawn ? anim.unstrike(svg) : null;
        }
        if (retract && drawn) {
            return anim.unstrike(svg).then(() => band(battle));
        }
        const steps = [showStep(battle.step)];
        if (mid && model && !mid.querySelector('.op-clash')) {
            const box = fragment(clashHtml(model, catalogue, t) || '<span></span>');
            if (box?.classList.contains('op-clash')) {
                mid.appendChild(box);
                steps.push(anim.clash(box));
            }
        }

        return steps.some(Boolean) ? Promise.all(steps) : null;
    }

    /**
     * L'étape du combat écrite au bout de la phase allumée (« › Battle › Damage »), seulement si l'écran ne la montre pas
     * déjà ; `null` sans rien à jouer.
     */
    function showStep(step) {
        const list = root.querySelector('[data-mid] .op-phase');
        const current = list ? [...list.children].findIndex((li) => li.classList.contains('is-current')) : -1;
        const label = step ? t.text(`step.${step}`) : null;
        const shownStep = list?.querySelector('.is-current .op-phase__step b')?.textContent ?? null;
        if (!list || current < 0 || !label || shownStep === label) {
            return null;
        }

        return anim.phase(list, current, t.html('phase.battle_step', { step: `<b>${t.html(`step.${step}`)}</b>` }));
    }

    /**
     * La comparaison (E6/4.9, lignes 4.11 et 4.12, démo B5) : le combat compact prend les deux puissances servies, le
     * signe et le verdict, et frappe (`clash`) ; l'attaque ratée, la valeur de l'attaquant rebondit (`rebound`).
     */
    function clash(call) {
        const mid = root.querySelector('[data-mid]');
        const box = fragment(clashResultHtml(call, catalogue, t));
        if (!mid || !box) {
            return null;
        }
        const shown = mid.querySelector('.op-clash');
        if (shown) {
            shown.replaceWith(box);
        } else {
            mid.appendChild(box);
        }

        // La comparaison EST l'étape de Dégât (7.1.4) : son nom s'écrit avec elle, comme dans les démos B5, B7 et B7b —
        // si bien qu'un rang coupé par un `[Déclenchement]` et un dégât simple écrivent la même bande (E6/4.20).
        return Promise.all([showStep('damage'), anim.clash(box).then(() => (call.won === false
            ? anim.rebound(box.querySelector('.op-clash__side--atk .op-clash__total')) : null))]);
    }

    /**
     * Une carte de Vie prise (E6/4.9, ligne 4.14, démo B7b) : le dessus de la Vie — sa première carte dessinée, l'indice
     * 0 servi — quitte sa place (qui passe en pointillé), « n / Vie » baisse ; elle entre dans la main, retournée si le
     * siège la voit et restée de dos sinon, ou part au Trash (`[Exil]`), retournée d'abord.
     */
    function life(call) {
        const element = cardEl(call.from, call.card.id);
        if (!element) {
            return null;
        }
        // La carte montrée au joueur pendant sa demande `trigger` (E6/4.20) : refusée, le panneau la rend.
        unshown();
        element.closest('li')?.classList.add('is-gone');
        const down = lifeDown(call.from.seat);
        if (call.to.zone === 'trash') {
            const to = pile(call.to.seat, call.to.zone);
            const turned = call.card.number ? reveal(element, call.card.number) : Promise.resolve();

            return to ? Promise.all([down, turned.then(() => anim.leave(element, to))
                .then(() => tick(call.to.seat, call.to.zone, 1))]) : down;
        }
        const into = landing(call.to, element);
        if (!into) {
            return down;
        }

        // La place en éventail (`--i`) vient de `landing()` : aucun `prepare` qui la retirerait (démo B7b).
        return Promise.all([down, anim.move(element, into)
            .then(() => (call.card.number ? reveal(element, call.card.number) : null))]);
    }

    /**
     * Un `[Déclenchement]` activé (E6/4.20, ligne 4.17, démo B7) : le dessus de la Vie — par sa place servie pour le siège
     * qui ne le voyait pas — quitte sa place, « n / Vie » baisse ; la carte va au panneau « En jeu » (`present`), s'y
     * retourne à son numéro servi et s'illumine (`glow`, « Trigger »). Elle y reste : l'état la sert hors de toute zone,
     * et le panneau reprend ce que le rendu direct du rang reçu y pose — la même carte.
     */
    function trigger(call) {
        const element = cardEl(call.from, call.card.id, call.card.at ?? null);
        const sec = root.querySelector('[data-in-play]')?.closest('.op-side__sec') ?? null;
        if (!element || !sec) {
            return null;
        }
        element.closest('li')?.classList.add('is-gone');
        const down = lifeDown(call.from.seat);
        const saved = sec.innerHTML;
        const printed = call.card.number ? catalogue[call.card.number] ?? null : null;
        const shown = anim.present(element, sec, {
            tag: t.html('side.in_play'),
            hint: t.html('in_play.trigger'),
            name: escapeHtml(printed?.name ?? call.card.number ?? ''),
            num: escapeHtml(call.card.number ?? ''),
        });

        return Promise.all([down, shown.then(() => (call.card.number ? reveal(element, call.card.number) : null))
            .then(() => anim.glow(element, t.html('in_play.trigger')))
            .then(() => {
                sec.innerHTML = saved;
                fillInPlay();
            })]);
    }

    /**
     * La carte d'un `[Déclenchement]` remise après son effet (E6/4.20, ligne 4.18, 10.1.5.3) : elle part du panneau
     * « En jeu » au Trash de son propriétaire, le compteur suit ; le panneau reprend ce que le rang reçu y pose.
     */
    function release(call) {
        const element = root.querySelector('[data-in-play] .op-card');
        const to = pile(call.to.seat, call.to.zone);
        if (!element || !to) {
            return null;
        }

        return anim.leave(element, to).then(() => {
            fillInPlay();

            return tick(call.to.seat, call.to.zone, 1);
        });
    }

    /**
     * La carte payée d'un sixième Personnage portée au panneau « En jeu » (E6/4.31, ADR 0429, ligne 3.5) : elle quitte
     * la main — par son identité chez le joueur, par sa place servie (`at`) chez l'adversaire, où elle est de dos — et
     * va au panneau par la primitive qui y montre une carte (`present`, E6/4.8, E6/4.20), s'y retourne si elle était
     * de dos ; le panneau reprend ensuite ce que le rendu direct du rang reçu y pose : la même carte, qui attend.
     */
    function shown(call) {
        const element = cardEl(call.from, call.card.id, call.card.at);
        const sec = root.querySelector('[data-in-play]')?.closest('.op-side__sec') ?? null;
        if (!element || !sec) {
            return null;
        }
        const facedown = element.classList.contains('is-facedown');
        const saved = sec.innerHTML;
        const printed = call.card.number ? catalogue[call.card.number] ?? null : null;
        const mine = call.seat === viewer;
        const box = hand(call.seat);
        const left = box ? [...box.children].filter((node) => node.classList.contains('op-card')).length - 1 : 0;
        box?.style.setProperty('--n', String(Math.max(left, 1)));

        return anim.present(element, sec, {
            tag: t.html('side.in_play'),
            hint: t.html('in_play.discard'),
            name: escapeHtml(printed?.name ?? call.card.number ?? ''),
            num: escapeHtml(call.card.number ?? ''),
            text: t.html(mine ? 'in_play.discard_mine' : 'in_play.discard_theirs'),
            prepare: toBoardCard,
        }).then(() => (facedown && call.card.number ? reveal(element, call.card.number) : null))
            .then(() => {
                sec.innerHTML = saved;
                fillInPlay();
            });
    }

    /**
     * Un effet (E6/4.12, lignes 4.3, 5.2.3, 6.13, démos B2, B6, B17) : le panneau « En jeu » montre la carte qui agit
     * — la copie de la carte du plateau (`inplay()` de l'épreuve), ou dessinée depuis son numéro servi — avec sa fenêtre (`inplay()` de l'épreuve) ; la carte du plateau
     * perd sa marque « en attente » et s'illumine au mot-clef de sa fenêtre (`glow`), la copie du panneau quand le
     * plateau ne la dessine pas (un rang `partial`) ; « Condition not met: nothing happens » s'écrit ensuite, le temps
     * de la tenue (B17). L'aveu du moteur (`skipped`) se lit au panneau sans illumination ; l'effet qui attend son coût
     * pose « en attente » sur sa carte. Le texte imprimé de la carte s'écrit sous elle (E6/4.12.1, `cardTextHtml()`),
     * sans ligne quand le catalogue n'en sert pas. Le panneau reprend ensuite ce que le rendu direct y avait posé.
     */
    function effect(call) {
        const sec = root.querySelector('[data-in-play]')?.closest('.op-side__sec') ?? null;
        const number = call.card.number;
        if (!sec || !number) {
            return null;
        }
        // La carte que le panneau montre déjà (un `[Déclenchement]` hors de toute zone, E6/4.41) n'est pas sur le
        // terrain : le panneau qui s'écrit la remplace, l'illumination se joue sur la carte qu'il dessine.
        const drawn = byId(call.card.id);
        const element = drawn?.closest('[data-in-play]') ? null : drawn;
        const printed = catalogue[number] ?? null;
        const shape = effectShape(call, t);
        const shown = element ? inPlayCopy(element)
            : fragment(cardHtml({ id: call.card.id, number, rested: false }, catalogue, t));
        const saved = sec.innerHTML;
        const info = { tag: t.html('side.in_play'), hint: shape.hint, card: shown,
            name: escapeHtml(printed?.name ?? number), num: escapeHtml(number),
            text: cardTextHtml(printed, negatedOf(model, call.card.id)) };
        anim.panel(sec, { ...info, calc: shape.glow ? null : shape.calc });
        const mark = element?.querySelector('[data-fx-wait]');
        const unmarked = mark && !shape.wait ? anim.unbadge(mark) : Promise.resolve();
        let acted;
        if (shape.glow) {
            acted = unmarked.then(() => anim.glow(element ?? shown, shape.keyword));
        } else if (shape.wait && element && !mark) {
            acted = anim.badge(element, waitHtml(t)).then(() => anim.wait(anim.t(root, '--op-t-hold')));
        } else {
            acted = unmarked.then(() => anim.wait(anim.t(root, '--op-t-hold')));
        }

        return acted.then(() => {
            if (!shape.glow || !shape.calc) {
                return null;
            }
            // La condition fausse, dite après l'illumination (démo B17) : la même carte, la ligne de calcul en plus.
            anim.panel(sec, { ...info, card: shown, calc: shape.calc });
            sec.querySelector('.op-side__calc')?.classList.add('is-void');

            return anim.wait(anim.t(root, '--op-t-hold'));
        }).then(() => {
            sec.innerHTML = saved;
        });
    }

    /** Le panneau « En jeu » tel que le rang reçu le pose (`inPlayHtml()`) : la pose qui suit n'y change rien. */
    function fillInPlay() {
        const box = root.querySelector('[data-in-play]');
        if (box && model) {
            box.innerHTML = inPlayHtml(model, catalogue, t);
        }
    }

    /** La carte de la demande `trigger` retirée du panneau, s'il la montre (E6/4.20). */
    function unshown() {
        if (root.querySelector('[data-in-play] [data-in-play-trigger=asked]')) {
            fillInPlay();
        }
    }

    /**
     * Ce qu'une carte fait en partant de sa zone : de la main vers le terrain, elle devient une carte posée ; du
     * terrain vers une main, une carte de la main — droite, sans languette ni marque.
     */
    function preparing(call) {
        if (call.from.zone === 'hand' && call.to.zone !== 'hand') {
            return toBoardCard;
        }

        return call.to.zone === 'hand' && call.from.zone !== 'hand' ? toHandCard : undefined;
    }

    /** Une carte de Vie qui part pour le terrain (5.4.7) : sa place passe en pointillé, « n / Vie » baisse. */
    function lifeGone(element, seat) {
        element.closest('li')?.classList.add('is-gone');

        return lifeDown(seat);
    }

    /** « n / Vie » baisse d'une carte en route ; la marque de la dernière carte suit. La pose remet le nombre servi. */
    function lifeDown(seat) {
        const zone = zoneOf(seat, 'life');
        const node = zone?.querySelector('.op-life__n');
        const n = Number.parseInt(node?.textContent ?? '', 10);
        if (!node || !Number.isInteger(n)) {
            return null;
        }
        zone.classList.toggle('is-last', n - 1 === 1);

        return anim.value(node, `${Math.max(0, n - 1)}${node.querySelector('small')?.outerHTML ?? ''}`);
    }

    /**
     * Une carte révélée à son arrivée (E6/4.7) : le sprite de dos reçoit la face imprimée du numéro servi, puis se
     * retourne (`flip`, comme la carte de Vie retournée de l'épreuve).
     */
    function reveal(element, number) {
        const face = fragment(cardHtml({ id: element.dataset.id ?? null, number, rested: false }, catalogue, t));
        element.innerHTML = face.innerHTML;
        element.dataset.card = number;

        return anim.flip(element, false);
    }

    /**
     * Des DON!! données à une carte (E6/4.6, séquence B3) : elles quittent la zone de Coût vers la carte, décalées
     * (`leave`) — celles que le joueur a sélectionnées d'abord, les premières redressées ensuite (écart 2 : elles sont
     * interchangeables, la pose remet la zone telle que l'état la sert) ; une DON!! lâchée par un glisser (E6/4.6.1)
     * attend dans le calque d'`op-dnd.js` (`op-dragged`) et part de là, un seul trajet depuis le point de lâcher ;
     * le bilan suit ; la languette se pose ou monte au nombre SERVI (`badge`, `value`) ; la puissance prend la valeur
     * servie, avec son écart (`value`). Données ÉPUISÉES par un effet (E6/4.15, ligne 5.3.4, démo B14) : les
     * dernières épuisées partent, couchées — « elle compte quand même », la languette s'allume comme la pose le dit ;
     * à un Personnage adverse (5.3.5), la carte est cherchée sur tout le plateau.
     */
    function give(call, box, n, route) {
        const holder = byId(call.card);
        if (route.pick === 'rested') {
            const leaving = [...box.querySelectorAll(donSelector('rested'))].slice(-n).reverse();

            return leaving.length === 0 ? null : anim.batch(leaving, (don, i) => anim.leave(don, holder ?? box,
                { index: i })).then(() => donSync(call.seat, route.shift)).then(() => held(holder, call));
        }
        const mine = chosen.filter((don) => (box.contains(don) || don.classList.contains('op-dragged'))
            && !don.classList.contains('is-rested'));
        // Les libres d'abord : une DON!! inclinée d'avance (`data-engaged`, E6/4.29) ne se donne pas.
        const rest = [...box.querySelectorAll('.op-don__card:not(.is-rested)')].filter((don) => !mine.includes(don))
            .sort((a, b) => Number(a.hasAttribute('data-engaged')) - Number(b.hasAttribute('data-engaged')));
        const leaving = [...mine, ...rest].slice(0, n);
        if (leaving.length === 0) {
            return null;
        }

        return anim.batch(leaving, (don, i) => anim.leave(don, holder ?? box, { index: i }))
            .then(() => donSync(call.seat, route.shift))
            .then(() => held(holder, call));
    }

    /** La carte qui reçoit : sa languette au nombre servi, puis sa puissance à la puissance servie. */
    function held(holder, call) {
        return holder ? Promise.resolve(badgeUp(holder, call.total, call.power)).then(() => rise(holder, call.power))
            : null;
    }

    /**
     * Un coût payé (E6/4.7, ligne 3.1, `payDon` de l'épreuve) : les DON!! qui s'épuisent — celles que le tampon a
     * engagées, ou inclinées d'avance (`data-engaged`, E6/4.29), d'abord, les premières redressées ensuite (écart 4 :
     * elles sont interchangeables, la pose remet la zone telle que l'état la sert, à l'ordre affiché près) — se
     * couchent en lot, puis glissent vers les épuisées ; le bilan suit. Celles en trop restent marquées.
     */
    /**
     * `DON!! −X` (ligne 5.3.3, démo B14, E6/4.18) : n DON!! de la zone de Coût — redressées ou épuisées, d'où le
     * mouvement les sert, les engagées au renvoi d'abord (`data-returning`) — quittent la zone pour le deck DON!!, son
     * compte monté d'une chacune ; une DON!! donnée qui part (`given`) efface la languette de sa carte, la pose recompte.
     * Le bilan « données · deck » de la zone suit (E6/4.15, `shift` de `donRoute()`), pour l'un et l'autre siège.
     */
    function giveBack(call, box, n, route) {
        const to = pile(call.seat, 'dond') ?? box;
        if (route.pick === null) {
            // La languette descend au nombre servi, ou s'efface quand la carte n'en porte plus ; la puissance suit.
            const holder = byId(call.card);
            const badge = holder?.querySelector('.op-card__don');
            const count = badge?.querySelector('b');
            const left = Number.isInteger(call.total) && call.total > 0;
            const gone = !badge ? Promise.resolve()
                : (left && count ? anim.value(count, `×${call.total}`) : anim.unbadge(badge));

            return Promise.resolve(gone).then(() => tick(call.seat, 'dond', n))
                .then(() => donSync(call.seat, route.shift)).then(() => (holder ? rise(holder, call.power) : null));
        }
        const all = [...box.querySelectorAll(donSelector(route.pick))];
        const leaving = [...all.filter((don) => don.hasAttribute('data-returning')),
            ...all.filter((don) => !don.hasAttribute('data-returning'))].slice(0, n);
        if (leaving.length === 0) {
            return null;
        }

        return anim.batch(leaving, (don, i) => anim.leave(don, to, { index: i })
            .then(() => tick(call.seat, 'dond', 1))).then(() => donSync(call.seat, route.shift));
    }

    function pay(call, box, n) {
        // Les premières inclinées d'abord (ADR 0435, réponse 3) : leur rang servi dans `payment.engaged`.
        const engaged = [...box.querySelectorAll('.op-don__card[data-engaged]:not(.is-rested)')]
            .sort((a, b) => Number(a.dataset.engaged) - Number(b.dataset.engaged));
        const rest = [...box.querySelectorAll('.op-don__card:not(.is-rested)')].filter((don) => !engaged.includes(don));
        const paid = [...engaged, ...rest].slice(0, n);
        if (paid.length === 0) {
            return null;
        }
        paid.forEach((don) => {
            don.classList.remove('is-chosen', 'fx-select');
            don.removeAttribute('data-engaged');
        });

        return anim.rest(paid, true).then(() => {
            const after = [...box.querySelectorAll('.op-don__card.is-rested')].find((don) => !paid.includes(don)) ?? null;

            return anim.batch(paid, (don, i) => anim.move(don, box, { before: after, index: i }));
        }).then(() => donSync(call.seat));
    }

    /** La languette de la carte : posée si elle n'en a pas, son nombre monté sinon — au nombre que l'état sert. */
    function badgeUp(holder, total, power) {
        if (!Number.isInteger(total) || total < 1) {
            return null;
        }
        const live = bonusLive(power, catalogue[holder.dataset.card] ?? null);
        const badge = holder.querySelector('.op-card__don');
        if (!badge) {
            return anim.badge(holder, donBadgeHtml(total, live, t));
        }
        badge.classList.toggle('is-live', live);
        const count = badge.querySelector('b');

        return count ? anim.value(count, `×${total}`) : null;
    }

    /** La puissance affichée monte à la puissance servie, avec son écart ; rien si elle est égale ou absente. */
    function rise(card, power) {
        const node = card.querySelector('.op-card__pow');
        const shown = Number.parseInt(node?.textContent ?? '', 10);
        if (!node || !Number.isInteger(power) || !Number.isInteger(shown) || shown === power) {
            return null;
        }
        node.classList.toggle('is-up', power > shown);
        const sign = power > shown ? '+' : '−';

        return anim.value(node, String(power), `${sign}${Math.abs(power - shown)}`);
    }

    /** La gouttière au tour qui commence : son numéro, à qui, et la moitié active — avant la pose qui le confirme. */
    function turnTo(gutter) {
        const box = root.querySelector('[data-mid] .op-turn');
        if (box) {
            box.dataset.turn = String(gutter.turn);
            box.innerHTML = `${t.html('turn.number', { turn: gutter.turn })}<small>${t.html(gutter.who)}</small>`;
        }
        root.querySelectorAll('[data-half]').forEach((node) => node.classList.toggle('op-bp--active',
            node.dataset.half === (gutter.seat === viewer ? 'bottom' : 'top')));
    }

    /**
     * Un mouvement `don` (E5/4.8, E5/4.10, E5/4.22), joué par sa route (`donRoute()`, `board-don.js`) : une DON!!
     * donnée revient (la languette de sa carte s'efface, elle entre en zone de Coût épuisée, lignes 2.2, 5.3.9) ; une
     * DON!! du deck DON!! entre redressée ou couchée d'emblée (lignes 2.6, 5.3.1) ; des DON!! repartent au deck DON!!
     * (5.3.3) ; des DON!! sont données à une carte, redressées ou épuisées (3.9, 5.3.4, 5.3.5) ; des DON!! s'épuisent
     * (3.1, 5.3.2, 5.3.7) ou se redressent (2.3, 5.3.6). `seat` est celui dont les DON!! bougent, l'adversaire compris.
     * Une route que la table ne connaît pas n'est pas jouée : la pose la montre.
     */
    function donCall(call) {
        const box = donZone(call.seat);
        const route = donRoute(call);
        const n = Math.max(0, call.count);
        if (!box || route === null) {
            return null;
        }
        if (route.route === 'home') {
            const holder = byId(call.card);
            const badge = holder?.querySelector('.op-card__don');
            const gone = badge ? anim.unbadge(badge) : Promise.resolve();

            return gone.then(() => anim.batch(range(n), (_, i) => anim.enter(donCard(true), holder ?? box, box,
                { index: i }))).then(() => donSync(call.seat, route.shift));
        }
        if (route.route === 'add') {
            return added(call, box, n, route);
        }
        if (route.route === 'back') {
            return giveBack(call, box, n, route);
        }
        if (route.route === 'give') {
            return give(call, box, n, route);
        }
        if (route.route === 'pay') {
            return pay(call, box, n);
        }
        const dons = [...box.querySelectorAll(donSelector(route.pick))].slice(0, n);

        return dons.length > 0 ? anim.rest(dons, route.rested).then(() => donSync(call.seat)) : null;
    }

    /**
     * Des DON!! du deck DON!! (lignes 2.6, 5.3.1, démo B14) : elles entrent en lot depuis sa pile, le compte du deck
     * descendu d'une chacune — redressées devant la première épuisée (B14 ; en tête quand aucune ne l'est, B1),
     * épuisées (« couchées d'emblée ») à la fin de la zone.
     */
    function added(call, box, n, route) {
        const from = pile(call.seat, 'dond') ?? box;
        const before = route.place === 'end' ? null
            : box.querySelector(donSelector('rested')) ?? box.querySelector('.op-don__card');
        const enter = (_, i) => anim.enter(donCard(route.rested), from, box, { before, index: i })
            .then(() => tick(call.seat, 'dond', -1));

        return anim.batch(range(n), enter).then(() => donSync(call.seat, route.shift));
    }
}

/** `n` places, pour un lot de DON!! dessinées. */
const range = (n) => Array.from({ length: n }, (_, i) => i);

/** Les zones de l'état nommées comme le plateau les dessine (`data-zone`). */
const ZONES = { leader: 'lead', character: 'chars', stage: 'stage', deck: 'deck', trash: 'trash', life: 'life',
    cost: 'cost', dond: 'dond' };

/** Une place de Vie partie (`li.is-gone`) qui reçoit une carte : la première du joueur, la dernière de l'adversaire. */
function lifePlace(zone, mine) {
    const list = zone?.querySelector('.op-life');
    if (!list) {
        return null;
    }
    const gone = [...list.children].filter((node) => node.classList.contains('is-gone'));
    const place = mine ? gone[0] : gone[gone.length - 1];
    if (place) {
        place.className = '';

        return place;
    }
    const added = document.createElement('li');
    list.appendChild(added);

    return added;
}

/**
 * La copie d'une carte du plateau montrée au panneau « En jeu » (`inplay()` de l'épreuve) : sans orientation, sans
 * marque de geste, sans languette, sans étiquette ni repère d'effet.
 */
function inPlayCopy(element) {
    const copy = element.cloneNode(true);
    copy.classList.remove('is-rested', 'is-peek', 'fx-select', 'fx-answer', 'fx-source', 'fx-target', 'fx-drop',
        'is-over', 'op-anim-glow', 'is-unplayable');
    copy.removeAttribute('style');
    copy.removeAttribute('tabindex');
    // Une seule carte du plateau porte son identité : la copie ne se confond pas avec elle.
    copy.removeAttribute('data-id');
    copy.querySelectorAll('.op-card__don, .op-card__flag, .op-anim-kw, .op-card__chips, [data-fx-wait], [data-fx-void]')
        .forEach((node) => node.remove());

    return copy;
}

/** Une carte du terrain rendue à la main (5.2.4) : droite, sans languette, marque ni repère d'effet. */
function toHandCard(element) {
    element.classList.remove('is-rested', 'fx-select', 'fx-target', 'op-anim-glow');
    element.querySelectorAll('.op-card__don, .op-card__flag, .op-anim-kw, [data-fx-wait], [data-fx-void]')
        .forEach((node) => node.remove());
}

/** Une carte de la main posée sur le plateau (`toBoardCard` de l'épreuve) : ni éventail, ni chiffres, ni marque. */
function toBoardCard(element) {
    element.removeAttribute('style');
    element.removeAttribute('tabindex');
    element.classList.remove('is-peek', 'fx-answer', 'fx-select', 'is-unplayable', 'op-dragged');
    element.querySelector('.op-card__chips')?.remove();
}

function fragment(html) {
    const box = document.createElement('template');
    box.innerHTML = html.trim();

    return box.content.firstElementChild;
}

/** Un message du serveur, imprimé tel quel dans la bulle de refus (`OpAnim.refuse` l'écrit en balisage). */
export function refusalHtml(message) {
    return escapeHtml(message ?? '');
}
