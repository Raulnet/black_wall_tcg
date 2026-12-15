/*
 * LES CARTES CONSULTÉES QUI PARTENT — cyberpunk E9/5.36, la seconde moitié de la séquence B12 de `cp-anim-kit.html`
 * (lignes 5.1.10, 5.1.12, 5.1.13). Logique PURE : ce module NOMME le geste, `board-gesture-look.js` le joue.
 *
 * Le pas imposé qui résout une instruction (`resolve_instruction`, E8/2.14) sert ce qu'il a fait dans `revealed` :
 *   - une révélation, `shown: {cards, seats}` — les cartes servies révélées, les sièges qui les voient ;
 *   - un déplacement, `moved: [{card, from, to, seat}]` — chaque carte, d'où elle part et où elle va (la main, le
 *     dessous du deck). Une carte que le siège ne voit plus est nommée par sa place servie.
 *
 * Le geste n'est nommé que pour une révélation ou un déplacement depuis le deck : ce que la fenêtre de consultation
 * montrait. Rien n'est décidé : seulement recopié du pas.
 */

const list = (value) => (Array.isArray(value) ? value : []);

/**
 * @param {object|null} step le pas servi
 * @returns {{name: 'look', seat: number|null, shown: string[], moved: {card: string, to: string, seat: number}[],
 *     step: object}|null}
 */
export function lookGestureOf(step) {
    if (step?.kind !== 'imposed' || step.step !== 'resolve_instruction' || !step.revealed
        || typeof step.revealed !== 'object') {
        return null;
    }
    const shown = list(step.revealed.shown?.cards).filter((one) => typeof one === 'string');
    const moved = list(step.revealed.moved).filter((one) => one && typeof one.card === 'string'
        && one.from === 'deck' && typeof one.to === 'string' && Number.isInteger(one.seat))
        .map((one) => ({ card: one.card, to: one.to, seat: one.seat }));
    if (shown.length === 0 && moved.length === 0) {
        return null;
    }

    return { name: 'look', seat: Number.isInteger(step.seat) ? step.seat : null, shown, moved, step };
}
