/*
 * « Ne travaille que quand ta vue s'ouvre » — la seule chose que deux panneaux d'onglet du dépôt
 * partagent, écrite une fois.
 *
 * Deux vues coûteuses vivent aujourd'hui dans les onglets de l'écran d'analyse : les chaînes
 * (`deck-chains.js`, une dérivation par appel — l'index d'interactions plus un KPI 6 par
 * appariement) et le graphe (`deck-graph.js`, la même dérivation plus un rendu). Payer l'une ou
 * l'autre pour un onglet que personne n'ouvre est exactement le coût que le découpage en onglets
 * évitait.
 *
 * **Pourquoi c'est un module partagé et pas deux copies.** La logique tient en quinze lignes et
 * elle est fausse de trois façons différentes si on la retape : l'écoute doit être sur le
 * `document`, la comparaison doit porter sur des identifiants, et le désabonnement doit avoir lieu
 * avant l'appel. Deux copies auraient divergé sur l'une des trois à la première correction.
 *
 * **L'écoute est sur le `document` et non sur le panneau**, parce que Bootstrap 5 émet
 * `shown.bs.tab` sur le BOUTON : la barre d'onglets est une sœur de `.tab-content`, donc
 * l'événement ne remonte jamais jusqu'au panneau. On compare alors la cible déclarée du bouton à
 * l'identifiant du panneau — deux identifiants, comme partout ailleurs dans ce dépôt, jamais une
 * supposition sur la place du bouton dans l'arbre.
 *
 * **Aucune connaissance des onglets dans les deux sens.** L'appelant demande « suis-je dans un
 * panneau caché ? » à la structure elle-même, et `deck-analyse-tabs.js` ne sait rien de ce qui
 * vit dans les panneaux. Hors d'un onglet — sur une page qui inclurait la section seule — la
 * réponse est « visible », et le travail part immédiatement.
 *
 * **Contrainte d'ordre de chargement, portée par le gabarit** : un module qui appelle `whenVisible`
 * doit s'exécuter AVANT `deck-analyse-tabs.js`, sinon une adresse `#chaines` ou `#graphe` ouvre
 * l'onglet avant que l'écouteur existe et le panneau reste sur « Chargement… » pour le seul cas qui
 * compte — un lien partagé.
 */

/**
 * Appeler `run` maintenant si la section est visible, sinon à la première ouverture de son onglet.
 *
 * `run` n'est appelé **qu'une fois** : une vue rouverte garde ce qu'elle a peint. C'est aussi la
 * promesse faite au lecteur — changer d'onglet ne recalcule aucun chiffre.
 *
 * @param {Element} section un nœud quelconque de la vue ; son `.tab-pane` est retrouvé d'ici
 * @param {Function} run
 */
export function whenVisible(section, run) {
    const pane = section.closest('.tab-pane');
    if (!pane || pane.classList.contains('active')) {
        run();

        return;
    }

    const listener = (event) => {
        if (event.target.dataset?.bsTarget !== `#${pane.id}`) {
            return;
        }

        document.removeEventListener('shown.bs.tab', listener);
        run();
    };

    document.addEventListener('shown.bs.tab', listener);
}
