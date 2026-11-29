/*
 * LES VALEURS, LES MARQUES ET LES DURÉES, À L'ÉCRAN — one-piece E6/4.14, sa moitié PURE (lignes 2.9, 3.12, 5.2.7,
 * 5.2.8, 5.2.10 à 5.2.14, 5.2.16, 5.2.17, 8.4 de l'épreuve, démos B3, B4, B9, B15). Éprouvé par
 * `tests/js/unit/session-onepiece-values.test.js`, sans DOM ; `board-values-anim.js` en joue les appels.
 *
 * Ce que la E5/4.21 sert (`state.md#valeurs`, `state.md#effects`) et ce que l'écran en fait :
 *
 *   | servi                                          | ce qui se voit                                             |
 *   |------------------------------------------------|------------------------------------------------------------|
 *   | `power {card, amount | set, until}`            | la puce de puissance prend la valeur SERVIE (`derived`), l'écart s'envole (« +1000 », « = 0 ») — primitive 11 |
 *   | `cost {card, amount | set, until}`             | la pastille de coût de la carte en main, ou l'étiquette « Cost N » d'une carte du terrain, prend le coût servi |
 *   | `mark {cards, modifies, name, until}`          | une étiquette sur la carte (`.op-card__flag`, primitive 12) : mot-clef, bouclier, verrou, effet annulé, « 1×/turn · used » |
 *   | `mark {player, cards: [], …}`                  | la même étiquette sur la zone du Leader de ce joueur (ADR 0456 point 3, question de la fiche) |
 *   | `expire {cards | player, modifies}`            | ce que `modifies` nomme retombe : la puissance, le coût, l'étiquette (`unbadge`) |
 *   | `rest`, `ready` d'un effet                     | la rotation (primitive 3), par `board-anim.js`, inchangée  |
 *
 * LA DURÉE (`until`, une valeur d'`EffectDuration`) s'écrit dans le panneau « En jeu » quand l'effet se joue (démo
 * B4 : « Guetteur : −2000 · ce tour ») ; un effet qui DURE au-delà du tour où il est posé (`LASTING`) l'écrit aussi
 * sur la carte (`.op-until`, démo B9 : « +1000 · jusqu'à la fin du prochain tour adverse »), tant qu'il est dans
 * `effects[]` — donc tout le tour adverse.
 *
 * LA PUISSANCE COURANTE (8.4) : la puce porte `is-up` ou `is-down` quand la puissance SERVIE diffère de l'imprimée —
 * deux nombres comparés, celui du serveur et celui du catalogue, comme la languette `is-live` (E6/4.6) ; le coût en
 * main de même. Aucune valeur n'est calculée : un écart s'écrit avec le nombre servi (`amount`, `set`), la valeur
 * affichée est celle de `derived`.
 *
 * LE RENDU DIRECT pose les mêmes étiquettes, depuis `effects[]` et `resolution.activated` de l'état reçu
 * (`cardMarks`, `playerMarks`, `lastingOf`) : une page rechargée les montre, et la pose qui suit une animation ne les
 * change pas. Il ne décide rien : les noms, les valeurs et les durées sont servis et recopiés ; seule la FORME d'une
 * interdiction (bouclier ou verrou) se lit sur le verbe servi, comme `state.md` le dit (« bouclier pour `cannot rest`
 * »).
 */

import { escapeHtml, powerTrend } from './board-view.js';
import { KEYWORD_WINDOWS, windowLabel } from './board-effect.js';

export const COST = 'cost';
export const MARK = 'mark';

/** Les durées servies (`EffectDuration`) ; celles qui durent au-delà du tour où l'effet est posé s'écrivent sur la carte. */
export const DURATIONS = ['this_turn', 'this_battle', 'until_start_of_your_next_turn',
    'until_end_of_opponents_next_turn', 'until_end_of_opponents_next_end_phase', 'next_refresh_phase'];
export const LASTING = ['until_start_of_your_next_turn', 'until_end_of_opponents_next_turn',
    'until_end_of_opponents_next_end_phase', 'next_refresh_phase'];

/** Les `modifies` qu'un `mark` sert (E5/4.21), `once_per_turn` compris ; les autres sont des valeurs. */
export const ONCE = 'once_per_turn';
export const MARKED = ['keyword', 'cannot', 'negate', 'can', 'deferred', ONCE];
export const POWERS = ['power', 'base_power'];
export const COSTS = ['cost', 'base_cost'];

/** Les mots-clefs accordés (`EffectKeyword`) et les verbes d'une interdiction qui ont un libellé dans le pool. */
export const KEYWORDS = ['rush', 'double_attack', 'banish', 'blocker', 'trigger', 'rush_character', 'unblockable'];
export const VERBS = ['attack', 'attack_target', 'rest', 'ko', 'ko_in_battle', 'ko_by_opponents', 'ko_by_your',
    'ko_by_effect', 'block', 'set_active', 'play_character', 'add_life'];

/** Une interdiction de SUBIR (« cannot be rested », « cannot be K.O.'d ») est un bouclier, les autres un verrou. */
const SHIELDED = ['rest', 'ko', 'ko_in_battle', 'ko_by_opponents', 'ko_by_your', 'ko_by_effect'];

/** L'entrée d'`activated` d'une instruction `[Fin de votre tour]` ouverte, qui n'est pas un `[Une fois par tour]`. */
const END_OF_TURN = 'end_of_your_turn:';

/** Un nombre signé, le moins typographique de l'épreuve (« −2000 »). */
export function signed(n) {
    return n < 0 ? `−${Math.abs(n)}` : `+${n}`;
}

/** La forme d'une marque : `keyword`, `shield`, `lock`, `negate`, `can`, `deferred`, `once`. */
export function formOf(modifies, name) {
    if (modifies === 'cannot') {
        return SHIELDED.includes(name) ? 'shield' : 'lock';
    }

    return modifies === ONCE ? 'once' : modifies;
}

/** La clef d'une marque sur un porteur : deux effets qui posent la même marque n'en dessinent qu'une. */
export function markKey(mark) {
    return `${mark.modifies}:${mark.name ?? ''}`;
}

export function durationLabel(until, t) {
    return DURATIONS.includes(until) ? t.html(`until.${until}`) : escapeHtml(until ?? '');
}

/** Une fenêtre, entre crochets quand c'est un mot-clef imprimé (`.op-kw`, comme le panneau d'un effet, E6/4.12). */
function windowHtml(name, t) {
    const label = windowLabel(name, t);

    return KEYWORD_WINDOWS.includes(name) ? `<span class="op-kw">${label}</span>` : label;
}

function verbLabel(name, t) {
    return VERBS.includes(name) ? t.html(`verb.${name}`) : escapeHtml(name ?? '');
}

/** Le libellé d'une marque, en balisage. */
export function markLabel(mark, t) {
    const name = mark.name ?? '';
    switch (formOf(mark.modifies, name)) {
        case 'keyword':
            return t.html('mark.keyword', { keyword: KEYWORDS.includes(name) ? t.html(`keyword.${name}`)
                : escapeHtml(name) });
        case 'shield':
            return t.html('mark.shield', { verb: verbLabel(name, t) });
        case 'lock':
            return t.html('mark.lock', { verb: verbLabel(name, t) });
        case 'negate':
            return name === 'all' ? t.html('mark.negate') : t.html('mark.negate_window', { window: windowHtml(name, t) });
        case 'can':
            return t.html('mark.can', { verb: verbLabel(name, t) });
        case 'deferred':
            return t.html('mark.deferred', { window: windowHtml(name, t) });
        case 'once':
            return t.html('mark.once');
        default:
            return escapeHtml(name);
    }
}

/** Ce qu'une valeur posée dit, en balisage : « −2000 », « = 0 », « Cost −1 », « Cost = 3 », ou le libellé d'une marque. */
export function valueText(value, t) {
    const amount = Number.isInteger(value.amount) ? signed(value.amount)
        : (Number.isInteger(value.set) ? t.html('value.set', { amount: value.set }) : '');
    if (POWERS.includes(value.modifies)) {
        return amount;
    }
    if (COSTS.includes(value.modifies)) {
        return t.html('value.cost', { amount });
    }

    return markLabel(value, t);
}

/** Les effets en cours d'un modèle qui marquent une carte (`effects[]`), puis son `[Une fois par tour]` utilisé. */
export function cardMarks(model, id) {
    const posed = (model?.values ?? []).filter((one) => MARKED.includes(one.modifies) && one.cards.includes(id))
        .map((one) => ({ modifies: one.modifies, name: one.name, until: one.until }));
    const used = (model?.effects?.activated ?? [])
        .filter((one) => one.card === id && typeof one.effect === 'string' && !one.effect.startsWith(END_OF_TURN))
        .map((one) => ({ modifies: ONCE, name: one.effect, until: 'this_turn' }));

    return unique([...posed, ...used]);
}

/** Les effets en cours sur un JOUEUR (`cards: []`, `player`), ses marques. */
export function playerMarks(model, seat) {
    return unique((model?.values ?? []).filter((one) => one.cards.length === 0 && one.player === seat
        && MARKED.includes(one.modifies)).map((one) => ({ modifies: one.modifies, name: one.name, until: one.until })));
}

function unique(marks) {
    const seen = new Set();

    return marks.filter((mark) => !seen.has(markKey(mark)) && seen.add(markKey(mark)));
}

/** Les effets en cours sur une carte qui durent au-delà du tour où ils sont posés, dans l'ordre d'`effects[]`. */
export function lastingOf(model, id) {
    return (model?.values ?? []).filter((one) => one.cards.includes(id) && LASTING.includes(one.until))
        .map(({ modifies, name, amount, set, until }) => ({ modifies, name, amount, set, until }));
}

/** Les effets d'une carte ont-ils été annulés (`negate`, 8.2.1.1) ? Son texte se barre au panneau (5.2.17). */
export function negatedOf(model, id) {
    return id !== null && (model?.values ?? []).some((one) => one.modifies === 'negate' && one.cards.includes(id));
}

/**
 * Une étiquette de marque sur une carte (`.op-card__flag`, ligne 3.12) ; `k` étiquettes déjà posées la font monter
 * d'autant (une coordonnée posée en JS, `.agent/frontend.md`).
 */
export function flagHtml(mark, t, k = 0) {
    return `<span class="op-card__flag" data-mark="${escapeHtml(formOf(mark.modifies, mark.name))}"`
        + ` data-mark-key="${escapeHtml(markKey(mark))}"${lift(k, '0')}>${markLabel(mark, t)}</span>`;
}

/** La même marque sur un joueur : sur la zone de son Leader, l'étiquette de durée de l'épreuve (`.op-until`). */
export function playerFlagHtml(mark, t, k = 0) {
    return `<span class="op-until op-until--top" data-player-mark="${escapeHtml(formOf(mark.modifies, mark.name))}"`
        + ` data-mark-key="${escapeHtml(markKey(mark))}"${lift(k, '-50%')}>`
        + `${t.html('value.lasting', { what: markLabel(mark, t), until: durationLabel(mark.until, t) })}</span>`;
}

/** Le décalage d'une étiquette posée sur `k` autres : `x` est le décalage horizontal que sa classe porte déjà. */
function lift(k, x) {
    return k > 0 ? ` style="translate: ${x} ${-115 * k}%"` : '';
}

/** Le coût courant d'une carte du terrain quand il diffère de l'imprimé : une étiquette « Cost N ». */
export function costFlagHtml(cost, t, k = 0) {
    return `<span class="op-card__flag" data-cost${lift(k, '0')}>`
        + `${t.html('card.cost', { cost: `<b>${cost}</b>` })}</span>`;
}

/** La durée écrite sur la carte (`.op-until`, démo B9) ; `''` sans effet qui dure. `top` : la carte porte des DON!!. */
export function untilHtml(lasting, t, top = false) {
    if (lasting.length === 0) {
        return '';
    }
    const text = lasting.map((one) => t.html('value.lasting', { what: valueText(one, t),
        until: durationLabel(one.until, t) })).join(' / ');

    return `<span class="op-until${top ? ' op-until--top' : ''}" data-until>${text}</span>`;
}

/** La ligne du panneau « En jeu » quand une valeur se pose (démo B4) : « Guetteur : −2000 · ce tour ». */
export function calcHtml(value, name, t) {
    return t.html('value.calc', { name: escapeHtml(name), what: valueText(value, t),
        until: durationLabel(value.until, t) });
}

/** La tendance d'une valeur servie face à l'imprimée (8.4) : celle de `board-view.js`. */
export const trend = powerTrend;

/**
 * Les étiquettes du RENDU DIRECT d'une carte du terrain : ses marques, puis son coût quand il diffère, puis la durée
 * de ce qui dure ; `played` dit qu'elle porte déjà « Played this turn » (la première étiquette).
 */
export function cardValuesHtml(model, card, printed, t, played = false) {
    const marks = cardMarks(model, card.id);
    const base = played ? 1 : 0;
    const flags = marks.map((mark, i) => flagHtml(mark, t, base + i));
    if (trend(card.cost, printed?.cost) !== '') {
        flags.push(costFlagHtml(card.cost, t, base + marks.length));
    }

    return flags.join('') + untilHtml(lastingOf(model, card.id), t, card.don > 0);
}

/** Les étiquettes du rendu direct d'un joueur, sur la zone de son Leader. */
export function playerValuesHtml(model, seat, t) {
    return playerMarks(model, seat).map((mark, i) => playerFlagHtml(mark, t, i)).join('');
}

/**
 * L'appel d'un mouvement `cost` : la carte, l'écart servi, le coût que l'état reçu SERT (`derived`), la durée.
 *
 * @param {object} move le mouvement lu par `readStep()`
 * @param {?number} cost le coût servi de la carte dans l'état reçu
 */
export function costCall(move, cost, lasting = []) {
    return { op: COST, seat: move.seat, card: move.card, hidden: move.hidden, amount: move.amount, set: move.set,
        until: move.until, modifies: 'cost', cost, lasting };
}

/** L'appel d'un mouvement `mark` : les cartes (ou le joueur), la marque, la durée ; `lasting` par carte. */
export function markCall(move, after) {
    const lasting = Object.fromEntries(move.cards.map((id) => [id, lastingOf(after, id)]));

    return { op: MARK, seat: move.seat, cards: move.cards, player: move.player, modifies: move.modifies,
        name: move.name, until: move.until, lasting };
}

/**
 * Ce qu'un `expire` garde : pour chaque carte, les marques que l'état reçu lui sert encore (`keep`) et ce qui dure
 * (`lasting`) ; pour un joueur, ses marques. L'écran retire d'une carte les marques de `modifies` qui n'y sont plus.
 */
export function expiring(move, after) {
    return {
        modifies: move.modifies,
        player: move.player,
        keepPlayer: move.player !== null ? playerMarks(after, move.player).map(markKey) : [],
    };
}

/** Pour une carte d'un `expire` : les marques qu'elle garde, ce qui dure encore, son coût servi. */
export function expiringCard(after, id) {
    return { keep: cardMarks(after, id).map(markKey), lasting: lastingOf(after, id) };
}
