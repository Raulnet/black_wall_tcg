/*
 * DONNER DES DON!! À L'ÉCRAN, sa moitié PURE — one-piece E6/4.6. Éprouvée par
 * `tests/js/unit/session-onepiece-step.test.js`, sans DOM ; `board-gesture.js` la pose sur le plateau.
 *
 * Le geste de l'épreuve (`getdesign-onepiece-animations.md` § 6 bis, « Plusieurs DON!! »), au clic seul : un clic sur
 * une DON!! redressée la sélectionne, Ctrl (⌘) + clic en ajoute ou en retire une, Échap vide la sélection. Une DON!!
 * est nommée par son RANG parmi les DON!! redressées dessinées : elles sont interchangeables (6.5.5, le moteur prend
 * les premières), et ce rang ne part jamais au serveur — seul le NOMBRE sélectionné compte.
 *
 * Il ne décide rien (`.agent/plateau.md`) : une carte ne s'allume que parce que le serveur offre
 * `give_don:{carte}={n}` (`legalActions`, E5/4.10), `n` étant le nombre sélectionné, et le clic envoie l'identifiant
 * servi tel quel.
 */

/** Le genre de l'action qui donne des DON!!, tel que le serveur le sert (`ActionKind`, E5/4.10). */
export const GIVE_DON = 'give_don';

/**
 * La sélection après un clic sur la DON!! de rang `index` (un rang parmi les redressées). Un clic seul la sélectionne
 * seule — ou vide la sélection si elle en était la seule ; avec Ctrl (⌘), elle s'ajoute ou se retire.
 *
 * @param {number[]} picked les rangs sélectionnés, dans l'ordre des clics
 * @returns {number[]} une sélection neuve, jamais la même liste
 */
export function pickDon(picked, index, add = false) {
    const at = picked.indexOf(index);
    if (add) {
        return at >= 0 ? picked.filter((one) => one !== index) : [...picked, index];
    }

    return at >= 0 && picked.length === 1 ? [] : [index];
}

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
