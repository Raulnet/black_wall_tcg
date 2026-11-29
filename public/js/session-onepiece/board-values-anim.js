/*
 * LES VALEURS, LES MARQUES ET LES DURÉES, posées sur le plateau — one-piece E6/4.14, la moitié DOM de
 * `board-values.js`. `board-anim.js` lui passe ses aides (`kit`) ; ce module joue `power`, `cost`, `mark` et `expire`
 * sur les primitives du kit d'Ink Panel (`window.OpAnim`, jamais édité) :
 *
 *   - `power` (5.2.10, 5.2.11, démo B4) : la puce prend la puissance SERVIE, l'écart servi s'envole (primitive 11) —
 *     « = 0 » pour une base fixée —, la carte est montrée au panneau « En jeu » avec sa durée, puis le panneau reprend ;
 *   - `cost` (5.2.12, démo B15) : la pastille de la carte en main, ou l'étiquette « Cost N » d'une carte du terrain ;
 *   - `mark` (3.12, 5.2.13, 5.2.14, 5.2.16, 5.2.17) : l'étiquette entre (primitive 12), sur la carte ou sur la zone du
 *     Leader du joueur visé ;
 *   - `expire` (2.9, démo B9) : ce que `modifies` nomme retombe — la puissance (`value`), le coût, l'étiquette
 *     (`unbadge`) ; la durée écrite sur la carte suit l'état reçu.
 *
 * Ce qu'il anime est provisoire : la pose redessine le plateau depuis l'état reçu, avec les mêmes étiquettes
 * (`cardValuesHtml`). Il ne décide rien : les valeurs, les noms et les durées sont servis.
 */

import { POWERS, COSTS, calcHtml, costFlagHtml, flagHtml, markKey, playerFlagHtml, trend, untilHtml } from
    './board-values.js';

/**
 * @param {object} kit `{anim, t, catalogue, root, byId, zoneOf, fragment, copy, escape}` — les aides de
 *        `primitives()` (`board-anim.js`)
 */
export function valuesPrims(kit) {
    const { anim, t, catalogue, root } = kit;
    const panelSec = () => root.querySelector('[data-in-play]')?.closest('.op-side__sec') ?? null;

    return {
        power: (call) => {
            const element = kit.byId(call.card);
            const node = element?.querySelector('.op-card__pow');
            if (!node || !Number.isInteger(call.power)) {
                return null;
            }
            const printed = catalogue[element.dataset.card]?.power;
            node.classList.remove('is-up', 'is-down');
            const shown = trend(call.power, printed) || (call.amount < 0 ? 'is-down' : 'is-up');
            node.classList.add(shown);
            const value = anim.value(node, String(call.power), delta(call));
            if (!call.until || call.quiet) {
                return value;
            }

            return Promise.all([value, told(call, element)]).then(() => lasting(element, call.lasting));
        },
        cost: (call) => {
            const element = kit.byId(call.card);
            if (!element || !Number.isInteger(call.cost)) {
                return null;
            }
            const chip = element.querySelector('.op-card__chips .op-cost');
            const printed = catalogue[element.dataset.card]?.cost;
            let node = chip ?? element.querySelector('[data-cost] b');
            const born = node ? Promise.resolve() : anim.badge(element, costFlagHtml(call.cost, t, flags(element)))
                .then((flag) => {
                    node = flag.querySelector('b');
                });

            return born.then(() => {
                node.classList.remove('is-up', 'is-down');
                if (trend(call.cost, printed) !== '') {
                    node.classList.add(trend(call.cost, printed));
                }

                return Promise.all([anim.value(node, String(call.cost), delta(call)), told(call, element)]);
            }).then(() => lasting(element, call.lasting));
        },
        mark: (call) => {
            const posed = call.player !== null ? playerMark(call) : call.cards.map((id) => cardMark(call, id));
            const shown = [posed].flat().filter(Boolean);
            if (shown.length === 0) {
                return null;
            }
            const element = call.player === null ? kit.byId(call.cards[0]) : null;
            const tell = call.modifies === 'once_per_turn' ? null : told(call, element);

            return Promise.all([...shown, tell]);
        },
        expire: (call) => {
            const falls = [];
            if (call.player !== null && call.player !== undefined) {
                falls.push(...dropped(kit.zoneOf(call.player, 'leader'), '[data-player-mark]', call.modifies,
                    call.keepPlayer));
            }
            for (const card of call.cards) {
                const element = kit.byId(card.id);
                if (!element) {
                    continue;
                }
                if (POWERS.includes(call.modifies) || call.modifies === null || call.modifies === undefined) {
                    falls.push(fallPower(element, card.power));
                } else if (COSTS.includes(call.modifies)) {
                    falls.push(fallCost(element, card.cost));
                } else {
                    falls.push(...dropped(element, '.op-card__flag[data-mark-key]', call.modifies, card.keep));
                }
                if (card.lasting) {
                    lasting(element, card.lasting);
                }
            }
            const shown = falls.filter(Boolean);

            return shown.length > 0 ? Promise.all(shown) : null;
        },
    };

    /** Le nombre d'étiquettes posées sur une carte : la suivante monte d'autant. */
    function flags(element) {
        return child(element, '.op-card__flag').length;
    }

    function cardMark(call, id) {
        const element = kit.byId(id);
        const mark = { modifies: call.modifies, name: call.name, until: call.until };
        if (!element || element.querySelector(`[data-mark-key="${cssEscape(markKey(mark))}"]`)) {
            return null;
        }

        return anim.badge(element, flagHtml(mark, t, flags(element))).then(() => lasting(element, call.lasting[id]));
    }

    function playerMark(call) {
        const zone = kit.zoneOf(call.player, 'leader');
        const mark = { modifies: call.modifies, name: call.name, until: call.until };
        if (!zone || zone.querySelector(`[data-mark-key="${cssEscape(markKey(mark))}"]`)) {
            return null;
        }

        return anim.badge(zone, playerFlagHtml(mark, t, zone.querySelectorAll('[data-player-mark]').length));
    }

    /** Les étiquettes de `modifies` qu'un porteur n'a plus dans l'état reçu tombent (`unbadge`). */
    function dropped(holder, selector, modifies, keep = []) {
        if (!holder) {
            return [];
        }

        return [...holder.querySelectorAll(selector)]
            .filter((node) => node.dataset.markKey.startsWith(`${modifies}:`) && !keep.includes(node.dataset.markKey))
            .map((node) => anim.unbadge(node));
    }

    /** La durée écrite sur la carte, telle que l'état reçu la sert : posée, réécrite, ou retirée. */
    function lasting(element, entries) {
        if (!element || !Array.isArray(entries)) {
            return null;
        }
        const [old] = child(element, '[data-until]');
        const html = untilHtml(entries, t, child(element, '.op-card__don').length > 0);
        if (!html) {
            return old ? anim.unbadge(old) : null;
        }
        if (old) {
            old.replaceWith(kit.fragment(html));

            return null;
        }

        return anim.badge(element, html);
    }

    /**
     * La durée dite au panneau « En jeu » (démo B4) : la carte qui reçoit, « Guetteur : −2000 · ce tour », tenue, puis
     * le panneau reprend ce que le rang y avait posé ; pour un joueur, la ligne seule.
     */
    function told(call, element) {
        const sec = panelSec();
        if (!sec || !call.until) {
            return null;
        }
        const number = element?.dataset.card ?? null;
        const printed = number ? catalogue[number] ?? null : null;
        const name = printed?.name ?? number ?? t.text(call.player === kit.viewer ? 'seat.mine' : 'seat.theirs');
        const saved = sec.innerHTML;
        const card = element ? kit.copy(element) : null;
        card?.querySelectorAll('[data-until], [data-cost]').forEach((node) => node.remove());
        anim.panel(sec, { tag: t.html('side.in_play'), hint: t.html('in_play.value'), card,
            name: number ? kit.escape(name) : null, num: number ? kit.escape(number) : null,
            calc: calcHtml(call, name, t) });

        return anim.wait(anim.t(root, '--op-t-hold')).then(() => {
            sec.innerHTML = saved;
        });
    }

    function fallPower(element, power) {
        const node = element.querySelector('.op-card__pow');
        const shown = Number.parseInt(node?.textContent ?? '', 10);
        if (!node || !Number.isInteger(power) || !Number.isInteger(shown) || shown === power) {
            return null;
        }
        node.classList.remove('is-up', 'is-down');
        const now = trend(power, catalogue[element.dataset.card]?.power);
        if (now) {
            node.classList.add(now);
        }
        const cap = element.closest('.op-slot')?.querySelector('.op-slot__cap b');
        if (cap) {
            cap.classList.toggle('is-up', now === 'is-up');
            cap.textContent = String(power);
        }

        return anim.value(node, String(power), gap(power, shown));
    }

    function fallCost(element, cost) {
        const chip = element.querySelector('.op-card__chips .op-cost');
        const flag = element.querySelector('[data-cost]');
        const printed = catalogue[element.dataset.card]?.cost;
        if (chip && Number.isInteger(cost)) {
            const shown = Number.parseInt(chip.textContent, 10);
            chip.classList.remove('is-up', 'is-down');

            return shown === cost ? null : anim.value(chip, String(cost), gap(cost, shown));
        }
        if (flag && (!Number.isInteger(cost) || cost === printed)) {
            return anim.unbadge(flag);
        }

        return null;
    }
}

/** L'écart servi, écrit comme l'épreuve : « +1000 », « −2000 », « = 0 » pour une base fixée. */
function delta(call) {
    if (Number.isInteger(call.amount)) {
        return call.amount < 0 ? `−${Math.abs(call.amount)}` : `+${call.amount}`;
    }

    return Number.isInteger(call.set) ? `= ${call.set}` : null;
}

function gap(now, shown) {
    if (!Number.isInteger(shown)) {
        return null;
    }

    return now > shown ? `+${now - shown}` : `−${shown - now}`;
}

/** Les enfants directs d'une carte qu'un sélecteur désigne : une étiquette, pas celles d'une copie au panneau. */
function child(element, selector) {
    return [...element.children].filter((node) => node.matches(selector));
}

function cssEscape(value) {
    return value.replace(/["\\]/g, '\\$&');
}
