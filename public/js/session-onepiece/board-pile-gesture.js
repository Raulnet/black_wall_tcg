/*
 * CONSULTER UNE PILE, ouverte sur le plateau — one-piece E6/4.23 (ligne 5.1.13, démos B16 et D). La moitié DOM de
 * `board-pile.js`.
 *
 * Un clic sur un Trash — le sien ou celui de l'adversaire — ouvre la fenêtre de consultation de l'épreuve (`OpLook`,
 * § 6 ter, `public/onepiece/ink-panel/op-look.js`, qui ne s'édite pas) en LECTURE SEULE : ses cartes naissent de la
 * pile (`from`), dans l'ordre servi, la n° 1 étant le dessus ; « Close » ou Échap la referme en fondu. Les cartes sont
 * dessinées par `drawn()` de la E6/4.17 : de face depuis le numéro servi, rien de plus.
 *
 * RIEN N'EST ENVOYÉ, et le geste est branché une fois pour la page, lecture seule comprise (`?sequence=N`, ou sans
 * siège) — comme le détail d'une carte et son menu (E6/4.33, E6/4.37). Il est disponible à tout moment : pendant une
 * demande posée au joueur comme pendant le tour adverse. Il n'INTERROMPT AUCUN PAS : il ne s'ouvre pas pendant un pas
 * animé (`detailHeld()`), un glisser (`is-dragging-card`) ni une visée (`is-aiming`) — l'épreuve n'ouvre rien pendant
 * une séquence (`busy || seqOn`) ; et tant que la fenêtre est ouverte, le pas suivant attend qu'elle se ferme
 * (`pileClosed()`, que `board-play.js` attend avant de jouer un pas) — l'épreuve tient la même chose par `run()`.
 *
 * Tant qu'elle est ouverte, les touches du plateau ne répondent pas (capture, comme la fenêtre du menu d'une carte) :
 * Entrée ne valide pas une demande cachée dessous, Échap ne refuse rien d'autre que la consultation.
 */

import { detailHeld } from './board-detail.js';
import { drawn } from './board-look-gesture.js';
import { pileOf, pileOptions } from './board-pile.js';

const TRASH = '[data-zone="trash"]';
const VEIL = '.op-look-veil';
const CLOSE = '[data-act=close]';
const ESCAPE = 'escape';

/** L'état de la consultation, par plateau : la fenêtre ouverte (`close`) et la promesse de sa fermeture. */
const states = new WeakMap();

/**
 * Branche la consultation des Trash sur un plateau, une fois pour la page.
 *
 * @param {HTMLElement} root le plateau (`[data-op-board]`)
 * @param {{t: object, catalogue: object, model: function(): ?object}} context `model()` rend le dernier état posé
 */
export function pileLook(root, { t, catalogue, model }) {
    const state = { open: false, closed: Promise.resolve() };
    states.set(root, state);
    root.addEventListener('click', (event) => {
        const zone = event.target instanceof Element ? event.target.closest(TRASH) : null;
        const half = zone?.closest('[data-half]')?.dataset.half;
        if (!zone || state.open || busy(root)) {
            return;
        }
        const pile = pileOf(model(), half);
        if (pile !== null) {
            open(state, root, zone, pile, { t, catalogue });
        }
    });
}

/** Ce qui retient la fenêtre : un pas animé, un glisser, une visée, une autre fenêtre ouverte. */
function busy(root) {
    return detailHeld(root) || root.classList.contains('is-dragging-card') || root.classList.contains('is-aiming')
        || root.querySelector(VEIL) !== null
        || root.querySelector('[data-card-window]:not([hidden])') !== null;
}

function open(state, root, zone, pile, game) {
    let release;
    state.open = true;
    state.closed = new Promise((resolve) => {
        release = resolve;
    });
    // Les touches du plateau n'entendent rien tant que la fenêtre est ouverte ; Échap la ferme (son bouton « Close »),
    // une fois ses cartes sorties de la pile — avant, `OpLook` n'écoute pas encore son bouton, comme dans l'épreuve.
    const onKey = (event) => {
        event.stopPropagation();
        if (String(event.key).toLowerCase() === ESCAPE) {
            event.preventDefault();
            root.querySelector(VEIL)?.querySelector(CLOSE)?.click();
        }
    };
    window.addEventListener('keydown', onKey, true);
    const options = { ...pileOptions(pile, game.t), cards: pile.cards.map((card) => drawn(card, { ...game, root })) };
    const from = zone.querySelector('.op-pile');
    if (from) {
        options.from = from;
    }
    const done = () => {
        window.removeEventListener('keydown', onKey, true);
        state.open = false;
        release();
    };
    window.OpLook.open(root.querySelector('.op-table'), options)
        .then((result) => result.close())
        .then(done, done);
}

/**
 * La fermeture de la consultation en cours — une promesse déjà tenue quand aucune n'est ouverte. `board-play.js`
 * l'attend avant de jouer un pas : la fenêtre ouverte ne coupe pas la partie, elle la fait attendre.
 *
 * @param {HTMLElement} root le plateau
 */
export function pileClosed(root) {
    return states.get(root)?.closed ?? Promise.resolve();
}
