/*
 * LE LECTEUR DE PAS DU PLATEAU ONE PIECE, sa moitié PURE — one-piece E6/4.3, E6/4.4, E6/4.5, E6/4.6, E6/4.8. Éprouvé par
 * `tests/js/unit/session-onepiece-step.test.js`, sans DOM.
 *
 * Un pas servi (`projection.step`, E5/4.6, `state.md#step`) devient une suite de TEMPS (`beats`), chacun une liste
 * d'appels de primitives joués ensemble ; les temps se jouent l'un après l'autre, dans l'ordre servi. `board-anim.js`
 * traduit chaque appel en une primitive du kit (`OpAnim`, `public/onepiece/ink-panel/op-anim.js`, non modifié) :
 *
 *   | mouvement servi                       | appel           | primitive du kit                       |
 *   |---------------------------------------|-----------------|----------------------------------------|
 *   | `move` d'une pile vers une zone posée | `enter`         | `enter` (la carte naît sur la pile)    |
 *   | `move` d'une zone posée vers une pile | `leave`         | `flip` si elle se retourne, `leave`    |
 *   | `move` d'une zone posée à une autre   | `move`          | `flip` si elle se retourne, `move`     |
 *   | `move` d'une pile à une pile          | `count`         | `count` des deux compteurs             |
 *   | `shuffle`                             | `shuffle`       | `shuffle`                              |
 *   | `designate`, `turn_order`             | `banner`        | `banner`                               |
 *   | `turn_start`                          | `banner`        | `banner` (« Game start » au tour 1)    |
 *   | `phase`                               | `phase`         | `phase`                                |
 *   | `don` (E5/4.8)                        | `don`           | `unbadge`, `enter`, `rest`, `count`    |
 *   | `don` donné, `active → given` (E5/4.10)| `don`           | `leave`, `badge`, `value`, `count`     |
 *   | `ready`                               | `ready`         | `rest`, en lot                         |
 *   | `no_draw`                             | `no_draw`       | `badge` sur le deck, puis `unbadge`    |
 *   | `expire` (E5/4.9)                     | `expire`        | `value` des puissances qui changent    |
 *   | `rest` (E5/4.13, 4.14)                | `rest`          | `rest`, en lot                         |
 *   | `attack` (E5/4.13, 4.14)              | `attack`        | `strike`, ou `redirect` si déjà posée  |
 *   | `move` de la main au Trash (E5/4.15)  | `present`       | `present`, `flip` si de dos, `leave`   |
 *   | `power` (E5/4.15)                     | `power`         | `value`, avec l'écart servi            |
 *   | (le combat servi, `battle.step`)      | `band`          | `phase`, `clash` ; `unstrike` à la fin |
 *
 * Les piles sont le deck et la Défausse (`PILES`) : une carte y entre et en sort sans place dessinée. Les mouvements
 * qui se suivent avec le même trajet (ou les mélanges qui se suivent) forment UN temps : les deux mélanges du rang 1
 * se jouent ensemble, les deux mains de départ aussi, chaque carte décalée de son rang dans son siège (`index`).
 *
 * LA VIE a sa cadence (E6/4.4, ligne 1.8) : le serveur sert les cartes d'un siège puis celles de l'autre ; l'écran les
 * apparie par leur rang dans leur siège, un temps par paire — une carte à la fois, les deux sièges ensemble (les deux
 * Vies peuvent différer : 5 et 4, le dernier temps n'a qu'une carte) —, puis un temps `score` pose le score de la
 * gouttière, au nombre que l'état reçu SERT. Au début d'un tour, `ready` et les DON!! qui se redressent ne font qu'un
 * temps : « tout se redresse, en lot » (ligne 2.3).
 *
 * LA FIN D'UN TOUR (E6/4.5, lignes 2.8 et 2.9) : `expire` fait un temps à lui, un par mouvement servi — « en lot par
 * siège » ; le siège servi est celui de l'EFFET, les cartes nommées peuvent être de l'un ou l'autre terrain (E5/4.9,
 * question 1). Chaque carte y porte la puissance que l'état reçu SERT (`derived.power`) : c'est la primitive qui la
 * compare à celle qu'elle affiche, et ne joue rien quand elles sont égales (un mot-clef qui retombe ne change aucune
 * puissance : la pose suffit).
 *
 * DONNER DES DON!! (E6/4.6, lignes 3.9 et 3.10) : un mouvement `don {active → given}` est un temps ; il y porte ce que
 * l'état reçu SERT de la carte qui reçoit — son nombre de DON!! données (`total`, la languette) et sa puissance
 * (`power`) —, jamais un bonus compté ici.
 *
 * JOUER UN PERSONNAGE (E6/4.7, lignes 3.1 et 3.4) : le fait `play_card` sert `don {active → rested}` — le paiement, un
 * temps : les DON!! s'épuisent en lot puis glissent vers les épuisées — puis `move {hand → character}`, un temps : la
 * carte va à son emplacement et la marque « Played this turn » se pose (`played`, lu sur `arrived`). Chez l'adversaire,
 * la carte part de dos et se retourne (`revealed`). Un Lieu (`hand → stage`, l'ancien `stage → trash`) passe par les
 * mêmes primitives ; le sixième Personnage ne sert que son paiement, la demande `discard_character` étant imprimée.
 *
 * ÊTRE ATTAQUÉ (E6/4.8, lignes 4.1, 4.2, 4.5, 4.8) : `rest` épuise des cartes du terrain (l'attaquant, le bloqueur), un
 * temps ; `attack` trace la flèche de l'attaquant à sa cible, ou la redirige quand une flèche est déjà posée (le
 * blocage) ; une carte de la main qui part au Trash (le Contre d'un Personnage, `move {hand → trash}`) passe par
 * « En jeu », s'y retourne si elle était de dos (`revealed`), puis part au Trash (`present`) ; `power` fait monter la
 * puissance SERVIE de la carte qui reçoit, avec l'écart servi (`amount`). Tout pas joué pendant un combat finit par un
 * temps `band` — la bande du combat (l'étape servie, `battle.step`, en suffixe de la phase, et le combat compact), que
 * la primitive ne joue que si l'écran ne la montre pas déjà ; le rang qui finit le combat (`clash`, ou la partie
 * finie) la referme, flèche rétractée. Le dégât et la fin du combat restent posés sans voyage jusqu'à la 4.9.
 *
 * Il ne DÉCIDE rien (`.agent/plateau.md`) : aucun mouvement inventé, aucun retiré, sauf ceux d'un pas `partial` —
 * la différence de deux états, sans ordre garanti — dont l'écran ne joue que les bannières et la phase ; ses cartes
 * se posent sans voyager. Un genre connu mais pas encore joué (`KNOWN_UNPLAYED`) ne donne aucun appel ; tout autre
 * genre de mouvement inconnu lève (`unknown_move:…`) : `playStep()` l'écrit en console et
 * pose l'état sans animation. Le dernier appel d'un pas est TOUJOURS `pose` : l'état reçu, dessiné par le rendu de la
 * 4.2 — c'est ce qui rend l'écran après une animation égal au rendu direct du même état.
 */

import { PHASES } from './board-read.js';

export const MOVE_KINDS = ['move', 'shuffle', 'designate', 'turn_order', 'turn_start', 'phase', 'don', 'ready',
    'no_draw', 'expire', 'rest', 'attack', 'power'];

/**
 * Les genres que le serveur sert et que l'écran CONNAÎT sans les jouer encore : un mouvement de ces genres ne lève
 * pas et ne donne aucun appel — son rang est posé par le rendu direct, comme les cartes d'un pas `partial`. Chacun
 * quitte cette liste pour `MOVE_KINDS` quand sa fiche d'écran le joue — `rest`, `attack` et `power` l'ont quittée à la
 * 4.8 —, `clash` (E5/4.16) à la 4.9, `game_over` (E5/4.28) à la 4.22. Tout autre genre inconnu lève toujours
 * `unknown_move:…`.
 */
export const KNOWN_UNPLAYED = ['clash', 'game_over'];


/**
 * Les places que l'écran ne dessine pas encore : `outside` (une carte de Vie d'un `[Déclenchement]` activé, `life →
 * outside` puis `outside → trash`, E5/4.26). Un `move` qui y entre ou en sort ne donne aucun appel : la pose montre la
 * carte là où l'état la met, sans voyage, jusqu'à la E6/4.20.
 */
export const UNDRAWN_PLACES = ['outside'];

/** Les zones où une carte jouée depuis la main porte la marque « Played this turn » à son arrivée (E6/4.7). */
const PLAYED_INTO = ['character', 'stage'];

export const PILES = ['deck', 'trash'];

/**
 * @param {object|null} step le pas lu par `readStep()`
 * @param {object} after le modèle de plateau du rang reçu (`readBoard()`), où une carte vue se lit par son identité
 * @param {number} viewer le siège en bas
 * @returns {Array<Array<object>>} les temps, chacun une liste d'appels
 */
export function planStep(step, after, viewer) {
    const calls = [];
    for (const move of step?.moves ?? []) {
        if (KNOWN_UNPLAYED.includes(move.kind)) {
            continue;
        }
        if (!MOVE_KINDS.includes(move.kind)) {
            throw new Error(`unknown_move:${move.kind}`);
        }
        const call = callOf(move, after, viewer, step.kind);
        if (call !== null && !(step.partial && (isCard(call) || call.op === 'expire'))) {
            calls.push(call);
        }
    }
    const planned = paced(beats(calls), after);
    const band = bandOf(step, after);

    return band === null ? planned : [...planned, [band]];
}

/**
 * La bande du combat à la fin du pas (E6/4.8) : l'étape servie tant que le combat l'est (et que la partie ne l'est pas,
 * `battleShown()`) ; `battle: null` dans le rang qui le finit (`clash`) ou qui finit la partie pendant un combat
 * (`battle` resté à `end`) ; sinon rien.
 */
function bandOf(step, after) {
    if (after?.battle && !after.outcome) {
        const { step: at, attacker, target } = after.battle;

        return { op: 'band', battle: { step: at, attacker, target }, index: 0 };
    }
    if (after?.battle || (step?.moves ?? []).some((move) => move.kind === 'clash')) {
        return { op: 'band', battle: null, index: 0 };
    }

    return null;
}

function callOf(move, after, viewer, kind = null) {
    switch (move.kind) {
        case 'rest':
            return { op: 'rest', seat: move.seat, cards: move.cards };
        case 'attack':
            return { op: 'attack', attacker: move.attacker, target: move.target };
        case 'power':
            return { op: 'power', seat: move.seat, card: move.card, amount: move.amount,
                power: powerOf(after, move.card) };
        case 'shuffle':
            return { op: 'shuffle', seat: move.seat, zone: move.zone };
        case 'designate':
            return { op: 'banner', key: move.seat === viewer ? 'banner.designated_mine' : 'banner.designated_theirs' };
        case 'turn_order':
            return { op: 'banner', key: move.first === viewer ? 'banner.first_mine' : 'banner.second_mine' };
        case 'turn_start':
            return turnBanner(move, after, viewer);
        case 'phase':
            return { op: 'phase', phase: move.phase, at: PHASES.indexOf(move.phase) };
        case 'don':
            return donCall(move, after);
        case 'ready':
            return { op: 'ready', seat: move.seat, cards: move.cards };
        case 'no_draw':
            return { op: 'no_draw', seat: move.seat };
        case 'expire':
            return { op: 'expire', seat: move.seat,
                cards: move.cards.map((id) => ({ id, power: powerOf(after, id) })) };
        default:
            return cardCall(move, after, viewer, kind);
    }
}

/** Un mouvement `don` ; donné à une carte, il porte ce que l'état reçu sert d'elle : sa languette, sa puissance. */
function donCall(move, after) {
    const call = { op: 'don', seat: move.seat, count: move.count ?? 0, from: move.from.zone, to: move.to.zone,
        card: move.card };
    if (move.to.zone !== 'given') {
        return call;
    }

    return { ...call, total: donOf(after, move.card), power: powerOf(after, move.card) };
}

/**
 * Le début d'un tour : la bannière parle au joueur (« Your turn », « Opponent's turn », écart 2 de la fiche 4.4), et
 * le premier tour est le début de partie (ligne 1.10). `gutter` dit à la gouttière le tour et à qui, avant la pose.
 */
function turnBanner(move, after, viewer) {
    const whose = move.seat === viewer ? 'mine' : 'theirs';
    const first = move.seat === after.firstPlayer ? '_first' : '';
    const gutter = { turn: move.turn, seat: move.seat, who: `turn.${whose}${first}` };
    if (move.turn === 1) {
        return { op: 'banner', key: 'banner.game_start', sub: `banner.start_${whose}`, subHoles: { turn: 1 }, gutter };
    }

    return { op: 'banner', key: 'turn.number', holes: { turn: move.turn }, sub: `banner.turn_${whose}`, gutter };
}

/**
 * Un `move` : le trajet décide de la primitive, la carte est nommée comme le siège la voit. Une carte que le mouvement
 * RÉVÈLE (`revealed`, le Personnage joué depuis la main adverse, E5/4.12) part de dos de sa place servie (`at`, le rang
 * que son nom de place porte) et se retourne à l'arrivée (`reveal`, son numéro lu dans l'état reçu) ; une carte jouée
 * de la main vers la zone de Personnage ou de Lieu porte `played` si l'état reçu la dit arrivée pendant ce tour.
 */
function cardCall(move, after, viewer, kind = null) {
    if (UNDRAWN_PLACES.includes(move.from.zone) || UNDRAWN_PLACES.includes(move.to.zone)) {
        return null;
    }
    if (move.from.zone === 'hand' && move.to.zone === 'trash') {
        return presentCall(move, after, kind);
    }
    const fromPile = PILES.includes(move.from.zone);
    const toPile = PILES.includes(move.to.zone);
    const route = { from: move.from, to: move.to };
    if (fromPile && toPile) {
        return { op: 'count', ...route };
    }
    if (fromPile) {
        const number = move.hidden ? null : numberOf(after, move.card);
        const faceDown = move.hidden || move.faceDown || number === null
            || (move.to.zone === 'hand' && move.to.seat !== viewer);

        return { op: 'enter', card: { id: move.card, number, faceDown }, ...route };
    }
    const flip = !move.hidden && move.faceDown;
    const call = { op: toPile ? 'leave' : 'move', card: { id: move.card, hidden: move.hidden }, flip, ...route };
    if (toPile) {
        return call;
    }
    if (move.revealed !== null) {
        const at = Number.parseInt(move.revealed.match(/-(\d+)$/)?.[1] ?? '', 10);
        call.card = { ...call.card, at: Number.isInteger(at) ? at : null, reveal: numberOf(after, move.card) };
    }
    if (move.from.zone === 'hand' && PLAYED_INTO.includes(move.to.zone)) {
        call.played = arrivedOf(after, move.card) === after.turn && Number.isInteger(after.turn);
    }

    return call;
}

/**
 * Une carte de la main qui part au Trash (le Contre d'un Personnage, E5/4.15, ligne 4.8) : elle passe par « En jeu »
 * (`present`), s'y retourne si elle était de dos — sa place servie (`at`) et son numéro lu dans l'état reçu (`reveal`) —,
 * puis part au Trash. `counter` dit que le fait est un Contre (l'étiquette du panneau).
 */
function presentCall(move, after, kind) {
    const call = { op: 'present', card: { id: move.card, hidden: move.hidden, number: numberOf(after, move.card) },
        from: move.from, to: move.to, counter: kind === 'counter' };
    if (move.revealed !== null) {
        const at = Number.parseInt(move.revealed.match(/-(\d+)$/)?.[1] ?? '', 10);
        call.card = { ...call.card, at: Number.isInteger(at) ? at : null, reveal: numberOf(after, move.card) };
    }

    return call;
}

/** Le tour d'arrivée que l'état reçu sert à une carte du terrain, `null` s'il n'est pas servi. */
function arrivedOf(model, id) {
    return onBoard(model, id)?.arrived ?? null;
}

function isCard(call) {
    return ['enter', 'leave', 'move', 'count', 'don', 'ready', 'rest', 'attack', 'power', 'present'].includes(call.op);
}

/** Les appels qui se suivent sur le même trajet font un temps ; chacun y porte son rang dans son siège. */
function beats(calls) {
    const out = [];
    let key = null;
    for (const call of calls) {
        const next = groupOf(call);
        if (next === null || next !== key) {
            out.push([]);
        }
        key = next;
        const beat = out[out.length - 1];
        const seat = seatOf(call);
        beat.push({ ...call, index: beat.filter((other) => seatOf(other) === seat).length });
    }

    return out;
}

function groupOf(call) {
    if (call.op === 'expire') {
        return null;
    }
    if (call.op === 'shuffle') {
        return 'shuffle';
    }
    if (call.op === 'ready' || (call.op === 'don' && call.from === 'rested' && call.to === 'active')) {
        return 'ready';
    }
    if (call.op === 'don') {
        return `don:${call.from}:${call.to}`;
    }
    if (['rest', 'attack', 'power'].includes(call.op)) {
        return null;
    }
    if (isCard(call)) {
        return `${call.op}:${call.from.zone}:${call.to.zone}`;
    }

    return null;
}

function seatOf(call) {
    if (call.op === 'enter') {
        return call.to.seat;
    }
    if (['don', 'ready', 'no_draw', 'score', 'expire', 'rest', 'power'].includes(call.op)) {
        return call.seat;
    }

    return call.from?.seat ?? call.seat ?? null;
}

/** Les temps de la Vie, une paire de cartes chacun, puis le score ; les autres temps tels quels. */
function paced(planned, after) {
    const out = [];
    for (const beat of planned) {
        if (!beat.every((call) => call.op === 'enter' && call.to.zone === 'life')) {
            out.push(beat);
            continue;
        }
        const rounds = Math.max(...beat.map((call) => call.index)) + 1;
        for (let k = 0; k < rounds; k += 1) {
            out.push(beat.filter((call) => call.index === k).map((call) => ({ ...call, index: 0 })));
        }
        const seats = [...new Set(beat.map((call) => call.to.seat))].sort();
        out.push(seats.map((seat) => ({ op: 'score', seat, n: lifeOf(after, seat), index: 0 })));
    }

    return out;
}

/** La Vie que l'état reçu sert à un siège, `null` si elle n'est pas servie. */
function lifeOf(model, position) {
    return model?.seats?.find((seat) => seat.position === position)?.life.count ?? null;
}

/** La puissance que l'état reçu sert à une carte du terrain, par son identité ; `null` si elle n'est pas servie. */
export function powerOf(model, id) {
    return onBoard(model, id)?.power ?? null;
}

/** Le nombre de DON!! données qu'une carte du terrain porte dans l'état reçu ; `null` si elle n'y est pas. */
export function donOf(model, id) {
    return onBoard(model, id)?.don ?? null;
}

function onBoard(model, id) {
    for (const seat of model?.seats ?? []) {
        const found = [seat.leader, seat.stage, ...seat.characters].find((card) => card?.id === id);
        if (found) {
            return found;
        }
    }

    return null;
}

/** Le numéro d'une carte vue dans le modèle du rang reçu, par son identité ; `null` si le siège ne la voit pas. */
export function numberOf(model, id) {
    for (const seat of model?.seats ?? []) {
        const cards = [seat.leader, seat.stage, ...seat.characters, ...seat.hand.cards, ...seat.trash.cards,
            ...seat.life.cards];
        const found = cards.find((card) => card?.id === id);
        if (found) {
            return found.number;
        }
    }

    return null;
}

/**
 * Un pas joué : ses temps l'un après l'autre (les appels d'un temps ensemble), puis les lignes neuves du journal,
 * puis `pose` — toujours, même quand le pas porte un mouvement inconnu (`error`, puis `pose` sans animation).
 *
 * @param {object} prims `{shuffle, banner, phase, enter, leave, move, count, don, ready, no_draw, expire, score, rest,
 *        attack, power, present, band, log, error, pose}`, chacun rendant une promesse ou rien
 */
export async function playStep(step, after, viewer, lines, prims) {
    let planned = [];
    try {
        planned = planStep(step, after, viewer);
    } catch (error) {
        prims.error(error);
        prims.pose();

        return;
    }
    for (const beat of planned) {
        await Promise.all(beat.map((call) => prims[call.op](call)));
    }
    if (lines.length > 0) {
        await prims.log(lines);
    }
    prims.pose();
}
