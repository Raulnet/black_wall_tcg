/*
 * LE GLISSER-DÉPOSER BRANCHÉ — one-piece E6/4.6.1. Le pilote de l'épreuve, `op-dnd.js` (`public/onepiece/ink-panel/`,
 * jamais édité), posé UNE fois sur le plateau d'une partie jouée, et les GESTES qui s'y branchent le temps d'une
 * demande posée au joueur.
 *
 * Un geste est un objet aux options d'`op-dnd.js`, plus deux clefs qui disent ce qu'il prend :
 *   - `claims(card)` : cet élément tenu est-il à lui (une DON!! redressée, une carte de la main…) ;
 *   - `kinds` : les genres qu'il donne (`kindOf`), pour les appels d'`op-dnd.js` qui ne nomment pas de carte (le
 *     cartouche d'une sélection de DON!!) ;
 *   - `kindOf(card)`, `targets(card, kind)`, `label(card, kind, target, n)`, `onDrop(card, target, kind, back, group)` :
 *     le contrat d'`op-dnd.js`, pour les cartes qu'il prend ; `onSelect(sel)` s'il suit la sélection de DON!!.
 * `open(geste)` le branche et rend son retrait. Donner des DON!! (`board-gesture.js`) est le premier ; jouer une
 * carte (4.7) et attaquer (4.10, `board-attack-gesture.js`) s'y ajoutent par un `open` de plus. Attaquer apporte les
 * cinq options du geste 4 d'`op-dnd.js` — `canAttack`, `attackTargets`, `attackLabel`, `onAttack`, `onCannotAttack` —,
 * que ce module transmet au geste qui prend la carte, une ligne par option (fiche 4.6.1, `#forme-du-branchement`).
 *
 * Ce qu'il garantit, et qu'`op-dnd.js` ne sait pas faire seul :
 *   - il n'est ACTIF (`enabled`) que tant qu'un geste est branché ;
 *   - une carte qu'AUCUN geste branché ne prend ne se glisse pas, et Alt + ← → ne la range pas : `op-dnd.js` rend
 *     glissables toute la main, les Personnages et le Leader, et ranger est une préférence d'affichage que cette
 *     étape ne branche pas (fiche 4.6.1, écart 1). Le pointeur posé sur elle s'arrête avant lui (phase de capture) ;
 *     son clic, lui, passe — ce n'est pas un glisser ;
 *   - au retrait d'un geste, la sélection de DON!! qu'il prenait se vide et la carte qu'il tenait au clavier est
 *     reposée ; au retrait du dernier, `op-dnd.js` s'éteint.
 *
 * Il ne décide rien (`.agent/plateau.md`) : les destinations sont celles que le geste rend, et un geste ne rend que ce
 * que le serveur offre.
 */

/** Les touches qui rangent une carte dans sa zone (`op-dnd.js`, Alt + ← →), comparées sans casse. */
const ARRANGE_KEYS = ['arrowleft', 'arrowright'];

/**
 * Pose `op-dnd.js` sur le plateau, éteint ; rend `{open, dnd}`.
 *
 * @param {HTMLElement} root le plateau (`.op-game`)
 * @param {function} DnD le constructeur d'`op-dnd.js` (`window.OpDnD`), passé pour être éprouvé sans navigateur
 */
export function dragBoard(root, DnD = window.OpDnD) {
    const gestures = [];
    const owner = (card) => (card ? gestures.find((gesture) => gesture.claims(card)) ?? null : null);
    const byKind = (kind) => gestures.find((gesture) => (gesture.kinds ?? []).includes(kind)) ?? null;
    const of = (card, kind) => owner(card) ?? byKind(kind);
    const dnd = new DnD(root, {
        kindOf: (card) => owner(card)?.kindOf(card) ?? null,
        targets: (card, kind) => of(card, kind)?.targets(card, kind) ?? [],
        label: (card, kind, target, n) => of(card, kind)?.label(card, kind, target, n) ?? '',
        onDrop: (card, target, kind, back, group) => of(card, kind)?.onDrop(card, target, kind, back, group),
        onSelect: (sel) => gestures.forEach((gesture) => gesture.onSelect?.(sel)),
        onReorder: () => {},
        // Le geste 4, attaquer (E6/4.10) : chaque option rendue au geste qui prend l'attaquant.
        canAttack: (card) => owner(card)?.canAttack?.(card) ?? false,
        attackTargets: (card) => owner(card)?.attackTargets?.(card) ?? [],
        attackLabel: (card, target) => owner(card)?.attackLabel?.(card, target) ?? '',
        onAttack: (card, target, svg) => owner(card)?.onAttack?.(card, target, svg),
        onCannotAttack: (card) => owner(card)?.onCannotAttack?.(card),
    });
    dnd.enabled = false;

    // Avant `op-dnd.js` (capture) : ce qu'aucun geste branché ne prend ne se glisse pas, ne se range pas, et une DON!!
    // qu'aucun ne prend ne se sélectionne pas.
    const unclaimed = (target) => {
        const card = dnd.draggable(target);

        return dnd.enabled && card && !owner(card);
    };
    root.addEventListener('pointerdown', (event) => {
        if (unclaimed(event.target)) {
            event.stopPropagation();
            // Ni le glisser natif de son image (E6/4.10) : tirée, une carte qu'aucun geste ne prend ne part pas.
            event.preventDefault?.();
        }
    }, true);
    root.addEventListener('keydown', (event) => {
        if (event.altKey && ARRANGE_KEYS.includes(event.key?.toLowerCase()) && unclaimed(event.target)) {
            event.stopPropagation();
        }
    }, true);
    root.addEventListener('click', (event) => {
        const don = dnd.enabled ? dnd.isDon(event.target) : null;
        if (don && !owner(don)) {
            event.stopPropagation();
        }
    }, true);

    const open = (gesture) => {
        gestures.push(gesture);
        dnd.enabled = true;

        return () => {
            const at = gestures.indexOf(gesture);
            if (at < 0) {
                return;
            }
            // Retiré de la liste AVANT de vider : la sélection qui se vide n'est plus la sienne (`onSelect`).
            const held = dnd.s?.kbd && !dnd.s.aim && gesture.claims(dnd.s.card);
            // Une visée en cours (E6/4.10) — pas encore validée — se rétracte : rien n'a eu lieu.
            const aiming = dnd.s?.aim && gesture.claims(dnd.s.card);
            const selected = dnd.sel.some((don) => gesture.claims(don));
            gestures.splice(at, 1);
            if (held) {
                dnd.kbdEnd(null);
            }
            if (aiming) {
                dnd.aimDrop(null);
            }
            if (selected) {
                dnd.clearSel();
            }
            dnd.enabled = gestures.length > 0;
        };
    };

    return { open, dnd };
}
