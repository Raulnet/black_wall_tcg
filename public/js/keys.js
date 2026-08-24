/*
 * Les raccourcis clavier de la vue de jeu.
 *
 * Un seul mécanisme pour tous : une touche, une bascule. Deux gestes obéissent aujourd'hui à
 * la même forme — F9 range les mains et le bandeau du tour, F10 range le chrome — et les écrire
 * deux fois aurait garanti qu'ils divergent sur le seul point qui compte, la garde de saisie.
 *
 * (Le premier a longtemps été `Espace` ; il est parti avec le JS du plateau le 2026-08-16 et
 * revient sur une touche de fonction — `hands-toggle.js` `#f9-f10-f11` dit pourquoi.)
 *
 * Volontairement sans état : la fonction ne mémorise pas si c'est « ouvert » ou « fermé ».
 * Elle appelle, l'appelant bascule sa classe. Un module clavier qui garderait l'état serait
 * une seconde source de vérité à côté du DOM.
 */

/** Les touches qui ACTIVENT nativement l'élément focalisé. Il n'y en a pas d'autres. */
const ACTIVATION_KEYS = ['Space', 'Enter'];

/** Les cibles où une touche imprimable veut dire ce qu'elle dit, et non un raccourci. */
function isTextEntry(target) {
    if (!(target instanceof HTMLElement)) {
        return false;
    }
    if (target.isContentEditable) {
        return true;
    }

    return ['input', 'textarea', 'select'].includes(target.tagName.toLowerCase());
}

/**
 * Les cibles qu'une touche d'activation déclencherait.
 *
 * Cette garde est SÉPARÉE de la saisie, et ne s'applique qu'à Espace et Entrée : les mêler
 * revenait à interdire `H` sur un bouton focalisé, donc à empêcher de refermer l'aperçu au
 * clavier une fois la modale ouverte — Bootstrap y met le focus.
 */
function isActivator(target) {
    return target instanceof HTMLElement
        && ['button', 'a', 'summary'].includes(target.tagName.toLowerCase());
}

/**
 * Attache une action à une touche.
 *
 * @param {string} code   `KeyboardEvent.code` — « Space », « F10 », « KeyH »…
 * @param {() => void} onPress
 * @param {{guardTyping?: boolean}} options  `guardTyping` : ne rien faire dans un champ de
 *                                           saisie. Vrai par défaut, et à laisser vrai pour
 *                                           toute touche imprimable.
 * @returns {() => void} le détachement
 */
export function bindKey(code, onPress, { guardTyping = true } = {}) {
    const onKeyDown = (event) => {
        if (event.code !== code || event.repeat) {
            return;
        }
        if (guardTyping && isTextEntry(event.target)) {
            return;
        }
        if (ACTIVATION_KEYS.includes(code) && isActivator(event.target)) {
            return;
        }

        // Sans ça, Espace fait défiler la page et F10 ouvre le menu du navigateur.
        event.preventDefault();
        onPress();
    };

    document.addEventListener('keydown', onKeyDown);

    return () => document.removeEventListener('keydown', onKeyDown);
}
