/*
 * Les onglets de l'écran d'analyse de deck, et LEUR SEULE RAISON D'ÊTRE : l'adresse.
 *
 * Bootstrap sait déjà tout faire — `data-bs-toggle="tab"` bascule les panneaux, gère le clavier
 * et les attributs ARIA sans une ligne de JS. Ce module n'ajoute que ce que Bootstrap ne fait
 * pas, et que §9.4 exige : **l'onglet actif porte le nom de la vue dans l'URL**. « Un onglet non
 * adressable ne peut pas être partagé ni rechargé », et c'est exactement le défaut qu'on
 * corrigerait à moitié en posant des onglets sans ça.
 *
 * Deux sens, et les deux comptent :
 *
 *   - `#chaines` à l'ouverture ouvre l'onglet Chaînes — un lien collé montre ce qu'il annonce,
 *     ce qui est la doctrine d'URL de tout ce dépôt (`.agent/routing.md`) ;
 *   - un clic sur un onglet réécrit le fragment, pour que l'adresse reste vraie après coup.
 *
 * **`replaceState` et jamais `location.hash`.** Écrire le hash déclencherait le saut d'ancre du
 * navigateur, donc un défilement au moment précis où l'on vient de changer de vue — et
 * empilerait une entrée d'historique par clic d'onglet, si bien que « précédent » ne ramènerait
 * plus à la page d'où l'on vient mais à l'onglet d'à côté.
 *
 * **Une ancre inconnue est laissée telle quelle**, et c'est ce qui garde les ancres de famille du
 * rail (`#famille-draw`…) fonctionnelles : elles désignent des sections DANS l'onglet actif par
 * défaut, donc le saut natif du navigateur suffit et ce module n'a pas à les connaître. N'agir
 * que sur un panneau réellement présent est la même discipline que partout ailleurs — comparer
 * des identifiants, jamais deviner.
 */

document.addEventListener('DOMContentLoaded', () => {
    const bar = document.querySelector('[data-analyse-tabs]');
    if (!bar) {
        // Un seul onglet possible (un jeu sans chaînes) : le gabarit ne rend pas la barre, il
        // n'y a donc pas de vue à nommer.
        return;
    }

    const triggers = [...bar.querySelectorAll('[data-bs-toggle="tab"][data-bs-target]')];

    openFromHash(triggers);
    triggers.forEach((trigger) => {
        trigger.addEventListener('shown.bs.tab', () => remember(trigger));
    });
});

/** L'ancre de l'adresse ouvre son onglet, quand elle en désigne un. */
function openFromHash(triggers) {
    const target = location.hash;
    if (target === '') {
        return;
    }

    const trigger = triggers.find((candidate) => candidate.dataset.bsTarget === target);
    if (trigger && !trigger.classList.contains('active')) {
        bootstrap.Tab.getOrCreateInstance(trigger).show();
    }
}

/** L'onglet ouvert redevient l'adresse — sans saut, sans entrée d'historique. */
function remember(trigger) {
    const target = trigger.dataset.bsTarget;
    if (target) {
        history.replaceState(null, '', target);
    }
}
