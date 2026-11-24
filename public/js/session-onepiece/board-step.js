/*
 * LE LECTEUR DE PAS DU PLATEAU ONE PIECE, sa moitié PURE — one-piece E6/4.3. Éprouvé par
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
 *   | `turn_start`                          | `banner`        | `banner`                               |
 *   | `phase`                               | `phase`         | `phase`                                |
 *
 * Les piles sont le deck et la Défausse (`PILES`) : une carte y entre et en sort sans place dessinée. Les mouvements
 * qui se suivent avec le même trajet (ou les mélanges qui se suivent) forment UN temps : les deux mélanges du rang 1
 * se jouent ensemble, les deux mains de départ aussi, chaque carte décalée de son rang dans son siège (`index`).
 *
 * Il ne DÉCIDE rien (`.agent/plateau.md`) : aucun mouvement inventé, aucun retiré, sauf ceux d'un pas `partial` —
 * la différence de deux états, sans ordre garanti — dont l'écran ne joue que les bannières et la phase ; ses cartes
 * se posent sans voyager. Un genre de mouvement inconnu lève (`unknown_move:…`) : `playStep()` l'écrit en console et
 * pose l'état sans animation. Le dernier appel d'un pas est TOUJOURS `pose` : l'état reçu, dessiné par le rendu de la
 * 4.2 — c'est ce qui rend l'écran après une animation égal au rendu direct du même état.
 */

import { PHASES } from './board-read.js';

export const MOVE_KINDS = ['move', 'shuffle', 'designate', 'turn_order', 'turn_start', 'phase'];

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
        if (!MOVE_KINDS.includes(move.kind)) {
            throw new Error(`unknown_move:${move.kind}`);
        }
        const call = callOf(move, after, viewer);
        if (call !== null && !(step.partial && isCard(call))) {
            calls.push(call);
        }
    }

    return beats(calls);
}

function callOf(move, after, viewer) {
    switch (move.kind) {
        case 'shuffle':
            return { op: 'shuffle', seat: move.seat, zone: move.zone };
        case 'designate':
            return { op: 'banner', key: move.seat === viewer ? 'banner.designated_mine' : 'banner.designated_theirs' };
        case 'turn_order':
            return { op: 'banner', key: move.first === viewer ? 'banner.first_mine' : 'banner.second_mine' };
        case 'turn_start': {
            const whose = move.seat === viewer ? 'mine' : 'theirs';
            const first = move.seat === after.firstPlayer ? '_first' : '';

            return { op: 'banner', key: 'turn.number', holes: { turn: move.turn }, sub: `turn.${whose}${first}` };
        }
        case 'phase':
            return { op: 'phase', phase: move.phase, index: PHASES.indexOf(move.phase) };
        default:
            return cardCall(move, after, viewer);
    }
}

/** Un `move` : le trajet décide de la primitive, la carte est nommée comme le siège la voit. */
function cardCall(move, after, viewer) {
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

    return { op: toPile ? 'leave' : 'move', card: { id: move.card, hidden: move.hidden }, flip, ...route };
}

function isCard(call) {
    return ['enter', 'leave', 'move', 'count'].includes(call.op);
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
    if (call.op === 'shuffle') {
        return 'shuffle';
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

    return call.from?.seat ?? call.seat ?? null;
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
 * @param {object} prims `{shuffle, banner, phase, enter, leave, move, count, log, error, pose}`, chacun rendant une
 *        promesse ou rien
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
