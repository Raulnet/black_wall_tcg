/*
 * L'ANNONCE DU CHOIX DE L'ADVERSAIRE SUR LA TABLE — cyberpunk E9/5.40 (lignes 6.9, 6.16, 8.12 ; primitives 24 et 33 de
 * `cp-anim-kit.html`). Comme `board-gesture-wait.js`, ce module n'appelle PAS la couche d'animation lui-même :
 * `board-gesture.js`, sa seule porte, lui passe `A`.
 *
 *   - la barre « En attente de l'adversaire · … » que l'état d'après peint (`data-wait="effect"`, `board-effect-wait.js`)
 *     entre comme celle du kit (`waitFor`), quand la page ne la peignait pas ;
 *   - au pas qui écrit la réponse de l'adversaire, chaque pièce choisie que la table montre (une carte par son
 *     identité, un dé par le sien) porte la marque « CIBLE » du kit (`badge`, `tgt`) ; une pièce que la table ne montre
 *     pas (une carte de sa main, cachée) n'a que la ligne de la Demande. Les marques sont retirées au pas suivant.
 */

const askOf = (root) => root.querySelector('[data-ask]');

/** La barre d'attente d'une demande d'effet posée à l'adversaire, peinte, ou `null`. */
export function effectBar(root) {
    return askOf(root)?.querySelector('.ca-wait[data-wait="effect"]') ?? null;
}

/** Les marques « CIBLE » posées au pas précédent : `[{el, mark}]`. */
let marked = [];

function pieceOf(root, key) {
    const card = root.querySelector(`[data-k="play"] .cp-card[data-id="${CSS.escape(key)}"]`);
    if (card) {
        return card;
    }

    return root.querySelector(`[data-gigs-band] .cp-die[data-die="${CSS.escape(key)}"]`)?.closest('.cp-gig') ?? null;
}

/**
 * Retire les marques du pas précédent (avant le repeint : elles ne survivent qu'à leur rang).
 *
 * @param {object} A
 */
export function clearChosen(A) {
    const old = marked;
    marked = [];

    return Promise.all(old.filter((one) => one.mark?.isConnected).map((one) => A.badge(one.el, '', one.mark, false)));
}

/**
 * Joue l'entrée de la barre d'attente et les marques du choix, sur un plateau déjà peint dans l'état d'après.
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {HTMLElement|null} before la barre que la page peignait avant ce pas, ou `null`
 * @param {string[]} chosen les pièces que la réponse de l'adversaire désigne (`step.chosen`), `[]` hors d'une réponse
 * @param {string} text le texte de la marque (`effect.target` du gabarit)
 */
export async function announce(A, root, before, chosen, text) {
    const bar = effectBar(root);
    const entering = bar && !before ? A.waitFor(askOf(root), true, bar.querySelector('.ca-wait__t')?.textContent ?? '')
        : null;
    const pieces = chosen.map((key) => pieceOf(root, key)).filter(Boolean);
    const marks = pieces.map((el) => A.badge(el, 'tgt', text, true).then((mark) => {
        marked.push({ el, mark });
    }));
    await Promise.all([entering, ...marks]);
}
