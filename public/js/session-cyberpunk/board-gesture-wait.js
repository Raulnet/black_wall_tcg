/*
 * LA BARRE « L'ADVERSAIRE JOUE » ET LA TENUE DU TOUR ADVERSE — cyberpunk E9/5.21 (ADR 0739, 0782, 0789), la primitive
 * 24 de `cp-anim-kit.html` (`waitFor`) telle que les séquences du tour adverse la posent (B6, B8 : `ask('Tour
 * adverse')` puis `waitFor(…, 'L'adversaire joue')`). Comme `board-gesture-react.js`, ce module n'appelle PAS la couche
 * d'animation lui-même : `board-gesture.js`, sa seule porte, lui passe `A`.
 *
 * La barre est PEINTE par l'état servi (`board-pace.js`, dans la Demande) ; ce module ne joue que son entrée et sa
 * sortie, sur un plateau déjà peint dans l'état d'après :
 *
 *   - elle entre quand l'état d'après la peint et que la page ne la peignait pas : masquée le temps du geste du pas
 *     (la bannière de son tour, 2.1), puis déroulée (`waitFor(…, true)`) ;
 *   - elle sort quand la page la peignait et que l'état d'après ne la peint plus (une demande revient au siège qui
 *     regarde, son tour commence) : gardée avant le repeint, remise dans la Demande, puis retirée (`waitFor(…, false)`),
 *     sauf si une autre barre d'attente tient déjà la place.
 */

const askOf = (root) => root.querySelector('[data-ask]');

/** La barre « L'adversaire joue » peinte, ou `null`. */
export function opponentBar(root) {
    return askOf(root)?.querySelector('.ca-wait[data-wait="opponent"]') ?? null;
}

/**
 * Joue l'entrée ou la sortie de la barre autour du geste d'un pas.
 *
 * @param {object} A la couche d'animation
 * @param {HTMLElement} root
 * @param {HTMLElement|null} before la barre que la page peignait avant ce pas (`opponentBar()`), ou `null`
 * @param {Promise<*>} gesture le geste du pas, en cours
 */
export async function opponentWait(A, root, before, gesture) {
    const ask = askOf(root);
    const bar = opponentBar(root);
    if (!ask) {
        return;
    }
    if (bar && !before) {
        bar.classList.add('cp-landing');
        await gesture;
        bar.classList.remove('cp-landing');
        if (bar.isConnected && ask.querySelector('.ca-wait') === bar) {
            await A.waitFor(ask, true, bar.querySelector('.ca-wait__t')?.textContent ?? '');
        }

        return;
    }
    if (!bar && before && !ask.querySelector('.ca-wait')) {
        ask.appendChild(before);
        await A.waitFor(ask, false);
    }
}

/**
 * La tenue d'un pas sans geste dessiné (`--ca-t-hold`, à la vitesse en vigueur, guide §3) : `0` en mouvement réduit,
 * que la couche lit dans `--ca-reduced` (`prefers-reduced-motion`, ou la classe `ca-reduced`).
 *
 * La tenue décidée est ANNONCÉE sur le plateau (`cp:rest`, `detail.ms`, l'événement ne remonte pas) au moment où elle
 * l'est, juste avant que le lecteur de pas ne la joue (E9/5.21.1) : un scénario e2e lit là ce que l'écran a décidé (une
 * tenue ou aucune, sa valeur) au lieu de le déduire du temps écoulé. Personne d'autre ne l'écoute ; rien ne se peint.
 *
 * @param {object} A
 * @param {HTMLElement} root
 */
export function rest(A, root) {
    const ms = getComputedStyle(root).getPropertyValue('--ca-reduced').trim() === '1' ? 0 : A.hold(root);
    root.dispatchEvent(new CustomEvent('cp:rest', { detail: { ms } }));

    return ms;
}
