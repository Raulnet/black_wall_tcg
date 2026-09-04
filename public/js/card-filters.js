/*
 * `card-filters.js` — le groupe de bascules de domaine de `/cards` (§10.2), et rien d'autre.
 *
 * **Il ne décide rien**, la règle de tout le JS de ce dépôt : il ne sait pas ce qu'un domaine
 * filtre, il ne recompose aucune URL, il n'envoie aucune requête. Il traduit un clic en deux
 * écritures — l'état `aria-pressed` du bouton et la présence d'une entrée cachée `domain[]` — et
 * c'est le formulaire, un GET ordinaire soumis par son propre bouton, qui part avec.
 *
 * **L'état vit dans `aria-pressed` et nulle part ailleurs.** `rb-domain.css` § 3 l'écrit
 * (« l'état vit dans aria-pressed, jamais dans une classe seule ») et le thème stylise
 * `.rb-domain[aria-pressed="true"]` : poser une classe en parallèle donnerait deux vérités à
 * tenir d'accord, dont une seule serait annoncée au lecteur d'écran.
 *
 * **L'état INITIAL vient de Twig**, jamais de l'URL relue ici. Le serveur a déjà lu `domain[]`
 * par `CardListFilter::fromQuery()`, avec sa liste blanche ; le relire dans le navigateur serait
 * une seconde lecture de la même chose, qui divergerait le jour où la validation bougerait — et
 * sans JS la page est déjà juste.
 *
 * **L'entrée cachée est le seul canal.** Un `<button>` ne soumet rien : c'est ce qui laisse au
 * badge sa forme de badge (§2.4) là où un `<input type="checkbox">` aurait demandé une surcharge
 * `app.css` pour son état coché, c'est-à-dire de redire ce que le thème dit déjà autrement
 * (`.agent/frontend.md`).
 */

/**
 * Bascule un bouton de domaine, et rend l'état obtenu.
 *
 * Fonction pure au sens qui compte ici — elle ne lit que le nœud qu'on lui donne et n'écrit que
 * dans le groupe qui le contient —, donc vérifiable sans navigateur.
 *
 * L'entrée cachée est posée **après** le bouton plutôt qu'en fin de groupe : l'ordre des valeurs
 * envoyées suit alors l'ordre des badges affichés. Le filtre trie de toute façon ce qu'il lit,
 * donc rien n'en dépend — mais une URL dont l'ordre suit ce qu'on voit se relit mieux.
 *
 * @param {HTMLElement} button un `[data-domain-id]` du groupe
 * @returns {boolean} l'état APRÈS la bascule
 */
export function toggleDomain(button) {
    const group = button.closest('[data-domain-filter]');
    if (!group) {
        throw new Error('un bouton de domaine hors de son groupe : rien à envoyer');
    }

    const id = button.dataset.domainId;
    const pressed = button.getAttribute('aria-pressed') !== 'true';
    button.setAttribute('aria-pressed', pressed ? 'true' : 'false');

    const existing = group.querySelector(`[data-domain-input="${id}"]`);
    if (!pressed) {
        existing?.remove();

        return false;
    }

    if (existing === null) {
        const input = button.ownerDocument.createElement('input');
        input.type = 'hidden';
        input.name = 'domain[]';
        input.value = id;
        input.dataset.domainInput = id;
        button.after(input);
    }

    return true;
}

/**
 * Branche un groupe. Un seul écouteur, posé sur le groupe et non sur chaque bouton : les badges
 * sont rendus par Twig et ne bougent plus, mais un écouteur par nœud est ce qu'on oublie de
 * retirer le jour où ils bougeront.
 *
 * @param {Element} group
 */
export function bindDomainFilter(group) {
    group.addEventListener('click', (event) => {
        const button = event.target.closest('[data-domain-id]');
        if (button !== null && group.contains(button)) {
            toggleDomain(button);
        }
    });
}

for (const group of document.querySelectorAll('[data-domain-filter]')) {
    bindDomainFilter(group);
}
