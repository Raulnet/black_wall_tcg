/*
 * LES REMPLACEMENTS ET LA PROTECTION QUI JOUE, À L'ÉCRAN — one-piece E6/4.21, sa moitié PURE (lignes 5.2.15 et 5.2.18
 * de l'épreuve, sans démo : leur note seule). Éprouvé par `tests/js/unit/session-onepiece-replace.test.js`, sans DOM ;
 * `board-replace-anim.js` en joue les appels.
 *
 * Deux genres de mouvement servis par la E5/4.27 (`state.md#remplacement`) :
 *
 *   - `replace {seat, card, effect, instead}` → `replace` : « le premier trajet s'interrompt à mi-course et revient ;
 *     le second se joue » (5.2.18). Le PREMIER trajet est le fait remplacé, lu dans le plateau d'AVANT ce rang — le
 *     K.O. ou le départ qui attendait (`resolution.knockOut` : sa carte, son siège, `to` sa destination, le Trash sans
 *     `to`), ou le dégât du combat (`battle.replacement: asked` : le dessus de la Vie du siège dont le Leader est la
 *     cible, vers sa main). Le SECOND est la suite servie du rang (les DON!! renvoyées, la carte déplacée, le `ko`),
 *     jouée par ses propres genres. Sans fait remplacé lisible dans le plateau d'avant, `first` est `null` : seul le
 *     second se joue ;
 *   - `prevent {seat, card, by}` → `prevent` : « le bouclier encaisse (op-anim-deflect), l'effet ne part pas » (5.2.15)
 *     — l'étiquette `cannot:{by}` de la carte protégée rebondit ; la carte reste.
 *
 * Il ne DÉCIDE rien : la carte, l'effet, `instead`, `by` et le fait remplacé sont servis et recopiés ; aucune règle de
 * remplacement n'est rejouée ici.
 */

export const REPLACE = 'replace';
export const PREVENT = 'prevent';

/** Les faits qu'un remplacement prend la place de (`instead`, E5/4.27). */
export const INSTEAD = ['ko', 'leave', 'damage'];

/**
 * L'appel `replace` d'un mouvement servi.
 *
 * @param {object} move le mouvement `replace` lu par `readStep()`
 * @param {?string} number le numéro de la carte qui remplace, lu dans l'état reçu
 * @param {object|null} before le plateau posé avant ce rang (`readBoard()`)
 */
export function replaceCall(move, number, before) {
    return { op: REPLACE, seat: move.seat, card: { id: move.card, number }, effect: move.effect,
        instead: INSTEAD.includes(move.instead) ? move.instead : null, first: firstOf(move, before) };
}

/** L'appel `prevent` : la carte protégée, son siège, et l'effet en cours qui la protège (`by`), recopiés. */
export function preventCall(move, number) {
    return { op: PREVENT, seat: move.seat, card: { id: move.card, number }, by: move.by };
}

/**
 * Le premier trajet, lu dans le plateau d'AVANT : `{card, from, to, at}` — `card` l'identité de la carte qui partait
 * (`null` pour le dessus de la Vie, pris par son rang `at`), `from` et `to` des places `{seat, zone}`. `null` quand le
 * plateau d'avant ne nomme pas le fait remplacé.
 */
export function firstOf(move, before) {
    if (move.instead === 'damage') {
        const battle = before?.battle ?? null;
        if (battle === null) {
            return null;
        }
        const seat = (before?.seats ?? []).find((one) => one.leader?.id === battle.target)?.position ?? move.seat;

        return Number.isInteger(seat)
            ? { card: null, at: 0, from: { seat, zone: 'life' }, to: { seat, zone: 'hand' } } : null;
    }
    const pending = before?.knockOut ?? null;
    if (pending === null || !['ko', 'leave'].includes(move.instead)) {
        return null;
    }
    const zone = fieldOf(before, pending.card);
    if (zone === null) {
        return null;
    }

    return { card: pending.card, at: null, from: { seat: pending.seat, zone },
        to: { seat: pending.seat, zone: pending.to ?? 'trash' } };
}

/** La zone posée où le plateau d'avant dessine la carte, `null` s'il ne la dessine pas. */
function fieldOf(model, id) {
    for (const seat of model?.seats ?? []) {
        if (seat.leader?.id === id) {
            return 'leader';
        }
        if (seat.stage?.id === id) {
            return 'stage';
        }
        if ((seat.characters ?? []).some((card) => card?.id === id)) {
            return 'character';
        }
    }

    return null;
}
