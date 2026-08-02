/*
 * Raccourci « / » vers la recherche globale — docs/getdesign.md §9.5.
 *
 * Le seul javascript maison du projet : tout le reste est du Bootstrap ou du lien. Il tient
 * en une règle, et les deux conditions ci-dessous sont ce qui sépare un raccourci utile d'un
 * raccourci qui casse la saisie.
 */
document.addEventListener('keydown', function (event) {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }

    // Ne jamais voler la frappe à un champ : « / » est un caractère avant d'être un
    // raccourci, et un filtre de nom de carte en contient (« Yasuo // Ionia »).
    var active = document.activeElement;
    if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.isContentEditable)) {
        return;
    }

    var search = document.getElementById('global-search');
    if (!search) {
        return;
    }

    // `preventDefault` seulement une fois qu'on est sûr d'agir : sinon on avale la frappe
    // sur les pages qui n'ont pas de champ de recherche.
    event.preventDefault();
    search.focus();
});
