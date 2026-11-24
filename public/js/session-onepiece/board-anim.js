/*
 * LES PRIMITIVES DU LECTEUR DE PAS, posées sur le plateau — one-piece E6/4.3. La moitié DOM de `board-step.js` :
 * chaque appel planifié y devient une primitive du kit d'Ink Panel (`window.OpAnim`, `op-anim.js`, chargé tel quel
 * et jamais édité). Ce module trouve les éléments que la primitive anime — une pile, un compteur, une main, une
 * carte — dans le plateau que le rendu de la 4.2 a dessiné pour le rang d'avant, et n'en écrit aucun autre.
 *
 * Ce qu'il anime est provisoire : le dernier appel d'un pas (`pose`) redessine le plateau entier depuis l'état reçu,
 * si bien qu'une carte mal placée en route ne survit jamais au pas. Une carte cachée qui part d'une zone posée est
 * nommée par sa place d'ARRIVÉE (`s1-deck-45`, E5/4.6) : l'élément qui voyage est alors la première carte de sa zone
 * de départ que le pas n'a pas encore prise — un sprite de dos, aucune position de règle.
 *
 * La vitesse est celle du CSS (`--op-speed`), le mouvement réduit celui d'`op-anim.css` : aucune ligne ici.
 */

import { cardHtml, escapeHtml } from './board-view.js';
import { logItemHtml } from './board-mid.js';

/**
 * @param {HTMLElement} root le plateau (`[data-op-board]`)
 * @param {{t: object, catalogue: object, viewer: number, pose: function}} context
 */
export function primitives(root, { t, catalogue, viewer, pose }) {
    const anim = window.OpAnim;
    const taken = new Set();
    const half = (seat) => root.querySelector(`[data-half="${seat === viewer ? 'bottom' : 'top'}"]`);
    const zoneOf = (seat, zone) => half(seat)?.querySelector(`[data-zone="${ZONES[zone] ?? zone}"]`) ?? null;
    const pile = (seat, zone) => zoneOf(seat, zone)?.querySelector('.op-pile') ?? null;
    const counter = (seat, zone) => zoneOf(seat, zone)?.querySelector('.op-zone__n') ?? null;
    const hand = (seat) => root.querySelector(`[data-hand="${seat === viewer ? 'bottom' : 'top'}"]`);
    const container = (seat, zone) => (zone === 'hand' ? hand(seat) : zoneOf(seat, zone));

    const tick = (seat, zone, delta) => {
        const node = counter(seat, zone);
        const n = Number.parseInt(node?.textContent ?? '', 10);

        return node && Number.isInteger(n) ? anim.count(node, Math.max(0, n + delta)) : null;
    };

    /** L'élément d'une carte dans sa zone de départ : par son identité si elle est dessinée, sinon la première libre. */
    const cardEl = (where, id) => {
        const box = container(where.seat, where.zone);
        const cards = box ? [...box.querySelectorAll('.op-card')].filter((node) => !taken.has(node)) : [];
        const found = cards.find((node) => node.dataset.id === id) ?? cards[0] ?? null;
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

        return box?.querySelector('.op-slot.is-empty') ?? box?.querySelector('.op-slot') ?? box;
    };

    return {
        shuffle: (call) => (pile(call.seat, call.zone) ? anim.shuffle(pile(call.seat, call.zone)) : null),
        banner: (call) => anim.banner(root.querySelector('.op-bd'), t.html(call.key, call.holes ?? {})
            + (call.sub ? `<small>${t.html(call.sub)}</small>` : '')),
        phase: (call) => {
            const list = root.querySelector('[data-mid] .op-phase');

            return list && call.index >= 0 ? anim.phase(list, call.index) : null;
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
                .then(() => tick(call.from.seat, call.from.zone, -1));
        },
        leave: (call) => {
            const element = cardEl(call.from, call.card.id);
            const to = pile(call.to.seat, call.to.zone);
            if (!element || !to) {
                return null;
            }
            const turned = call.flip ? anim.flip(element, true) : Promise.resolve();

            return turned.then(() => anim.leave(element, to, { index: call.index }))
                .then(() => tick(call.to.seat, call.to.zone, 1));
        },
        move: (call) => {
            const element = cardEl(call.from, call.card.id);
            const into = element ? landing(call.to, element) : null;
            if (!element || !into) {
                return null;
            }
            const turned = call.flip ? anim.flip(element, true) : Promise.resolve();

            return turned.then(() => anim.move(element, into, { index: call.index }));
        },
        count: (call) => Promise.all([tick(call.from.seat, call.from.zone, -1), tick(call.to.seat, call.to.zone, 1)]),
        log: async (lines) => {
            const list = root.querySelector('[data-log]');
            for (const line of lines) {
                const item = document.createElement('li');
                item.innerHTML = logItemHtml(line, t);
                list.appendChild(item);
                while (list.children.length > 6) {
                    list.removeChild(list.firstElementChild);
                }
                await anim.play(item, 'op-anim-new', anim.t(list, '--op-t-badge'));
            }
        },
        error: (error) => console.error(error),
        pose,
    };
}

/** Les zones de l'état nommées comme le plateau les dessine (`data-zone`). */
const ZONES = { leader: 'lead', character: 'chars', stage: 'stage', deck: 'deck', trash: 'trash', life: 'life' };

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

function fragment(html) {
    const box = document.createElement('template');
    box.innerHTML = html.trim();

    return box.content.firstElementChild;
}

/** Un message du serveur, imprimé tel quel dans la bulle de refus (`OpAnim.refuse` l'écrit en balisage). */
export function refusalHtml(message) {
    return escapeHtml(message ?? '');
}
