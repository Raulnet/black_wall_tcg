/*
 * DONNER DES DON!! À L'ÉCRAN, sa moitié PURE — one-piece E6/4.6, E6/4.6.1. Éprouvée par
 * `tests/js/unit/session-onepiece-step.test.js`, sans DOM ; `board-gesture.js` la pose sur le plateau.
 *
 * Le geste de l'épreuve (`getdesign-onepiece-animations.md` § 6 bis, « Donner des DON!! », « Plusieurs DON!! ») est
 * celui du glisser-déposer `op-dnd.js`, branché par `board-drag.js` : un clic sur une DON!! redressée la sélectionne,
 * Ctrl (⌘) + clic en ajoute ou en retire une, Échap vide la sélection (la règle d'`op-dnd.js`, E6/4.6) ; un clic sur
 * une destination allumée, ou le glisser d'une DON!! — seule, ou de la sélection qui l'emmène toute —, donne ; au
 * clavier, Entrée prend la DON!!, ← → / Tab parcourent les destinations, Entrée pose (E6/4.6.1).
 *
 * Il ne décide rien (`.agent/plateau.md`) : une carte n'est une destination que parce que le serveur offre
 * `give_don:{carte}={n}` (`legalActions`, E5/4.10), `n` étant le nombre de DON!! que le geste emmène, et le lâcher
 * envoie l'identifiant servi tel quel. Les DON!! sont interchangeables (6.5.5, le moteur prend les premières) : seul
 * leur NOMBRE part au serveur.
 */

/** Le genre de l'action qui donne des DON!!, tel que le serveur le sert (`ActionKind`, E5/4.10). */
export const GIVE_DON = 'give_don';

/** Le genre que ce geste donne à une DON!! tenue, dans le vocabulaire d'`op-dnd.js` (`kindOf`). */
export const DON_KIND = 'don';

/** Le serveur offre-t-il de donner des DON!! à la demande en cours ? */
export function offersGive(actions) {
    return (actions ?? []).some((action) => action.kind === GIVE_DON);
}

/**
 * Les destinations allumées pour `n` DON!! sélectionnées : chaque carte que le serveur désigne dans une action
 * `give_don` de valeur `n`, avec l'identifiant à envoyer. Aucune pour une sélection vide.
 *
 * @returns {Array<{card: string, id: string}>}
 */
export function giveTargets(actions, n) {
    if (!Number.isInteger(n) || n < 1) {
        return [];
    }

    return (actions ?? [])
        .filter((action) => action.kind === GIVE_DON && action.value === n && action.designates?.length === 1)
        .map((action) => ({ card: action.designates[0], id: action.id }));
}

/** Le cartouche au survol d'une destination (« DON!! ×2 · +2000 »), dans la langue rendue. */
export function giveLabel(n, t) {
    return t.text('give.drop_label', { n });
}

/**
 * Le geste de don, aux options d'`op-dnd.js` (`claims`, `kindOf`, `targets`, `label`, `onDrop`), écrit sur des éléments
 * OPAQUES : il n'en lit que l'identité, `cardOf` traduisant l'identité servie d'une carte en l'élément qui la dessine.
 * C'est ce qui le rend éprouvable sans DOM.
 *
 * Le nombre `n` suit la règle d'`op-dnd.js` : une DON!! de la sélection en emmène toute la sélection, une DON!! hors
 * sélection part seule. `targets()` rend les cartes offertes pour ce nombre et retient, pour chacune, l'identifiant
 * servi ; `onDrop()` n'envoie que celui-là. Un lâcher sur un élément qui n'est pas une destination retenue n'envoie
 * rien — `op-dnd.js` ne l'appelle d'ailleurs qu'au-dessus d'une destination ouverte.
 *
 * @param {object} p
 * @param {object[]} p.actions les actions offertes (`readBoard().actions`)
 * @param {object[]} p.dons les DON!! redressées dessinées, celles que le geste prend
 * @param {function} p.cardOf `cardOf(id)` : l'élément de la carte servie, `null` si elle n'est pas dessinée
 * @param {function} p.selection `selection()` : les DON!! sélectionnées à l'instant (celles d'`op-dnd.js`)
 * @param {function} p.label `label(n)` : le cartouche d'une destination
 * @param {function} p.drop `drop({actionId, target, group, back})` : la réponse, appelée une fois par lâcher accepté
 */
export function giveDrag({ actions, dons, cardOf, selection, label, drop }) {
    let lit = new Map();
    let group = [];

    return {
        kinds: [DON_KIND],
        claims: (card) => dons.includes(card),
        kindOf: () => DON_KIND,
        targets(card) {
            const chosen = selection();
            group = chosen.includes(card) && chosen.length > 1 ? [...chosen] : [card];
            lit = new Map(giveTargets(actions, group.length)
                .map((target) => [cardOf(target.card), target.id])
                .filter(([element]) => element !== null && element !== undefined));

            return [...lit.keys()];
        },
        label: (card, kind, target, n) => label(Number.isInteger(n) ? n : group.length),
        onDrop(card, target, kind, back, given) {
            const actionId = lit.get(target) ?? null;
            if (actionId === null) {
                return back ? back() : null;
            }
            drop({ actionId, target, group: given ?? group, back: back ?? null });

            return null;
        },
    };
}
