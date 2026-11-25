/*
 * MASQUER LES MAINS — one-piece E6/4.6.2 (repris de la 4.25), la réponse de l'épreuve à la main qui couvre la zone de
 * Coût. Un geste d'AFFICHAGE : rien n'est envoyé, rien n'est décidé.
 *
 * PENDANT UN CIBLAGE, LES MAINS S'ABAISSENT (E6/4.10, `getdesign-onepiece-animations.md` § 5.6) : `lowered`, le
 * troisième état de l'épreuve, avec sa seconde pastille (« Mains abaissées pendant le ciblage », `data-handbar="lowered"`) ;
 * le ciblage fini, elles reviennent dans l'état réglé par Espace (`lowerHands()` rend ce retour). Espace pendant le
 * ciblage les remonte, comme dans l'épreuve.
 *
 * La forme est celle d'`op-anim-kit.html` (`setHands`) : `data-hands` sur le plateau (`.op-game`), `shown` ou
 * `hidden` ; la feuille d'Ink Panel cache les deux mains en `hidden` et montre alors, au bord du cadre, la pastille de
 * la main du joueur (« Votre main · 9 cartes Espace ») ; le bouton de la barre d'outils porte `aria-pressed`.
 * `Espace` bascule, sauf quand le focus est dans un champ ou sur un bouton (la règle de l'épreuve), et le bouton de la
 * barre d'outils fait le même geste. L'état vit sur le plateau, que le rendu direct ne réécrit pas : il tient à la
 * pose du rang suivant.
 */

/** Ce qu'`Espace` ne bascule pas : la touche appartient alors au champ ou au bouton qui a le focus. */
const OWNERS = /input|select|textarea|button/i;

/** La touche du geste, ou non : la logique pure de l'épreuve. */
export function togglesHands(event) {
    // `event.code` de l'épreuve (`Space`), lu en minuscules : un identifiant de touche, pas un texte du plateau.
    return event.code?.toLowerCase() === 'space' && !OWNERS.test(event.target?.tagName ?? '');
}

/** L'état suivant : `shown` ↔ `hidden`. */
export function nextHands(state) {
    return state === 'shown' ? 'hidden' : 'shown';
}

/** L'état où reviennent les mains après un ciblage : celui d'avant, sauf si Espace les a réglées entre-temps. */
export function restoredHands(saved, current) {
    return current === 'lowered' ? saved : current;
}

/** Pose un état : l'attribut du plateau, la pastille de la main du joueur (ou celle du ciblage), le bouton pressé. */
export function setHands(root, state) {
    root.dataset.hands = state;
    const bar = root.querySelector('[data-handbar="bottom"]');
    if (bar) {
        bar.hidden = state !== 'hidden';
    }
    const lowered = root.querySelector('[data-handbar="lowered"]');
    if (lowered) {
        lowered.hidden = state !== 'lowered';
    }
    root.querySelectorAll('[data-tool="hands"]').forEach((button) => {
        button.setAttribute('aria-pressed', state === 'shown' ? 'false' : 'true');
    });
}

/** Abaisse les mains le temps d'un ciblage ; rend le retour, qui ne joue qu'une fois. */
export function lowerHands(root) {
    const saved = root.dataset.hands === 'lowered' ? 'shown' : (root.dataset.hands || 'shown');
    setHands(root, 'lowered');
    let back = () => {
        back = () => {};
        setHands(root, restoredHands(saved, root.dataset.hands));
    };

    return () => back();
}

/** Branche la touche et le bouton, une fois pour la page. */
export function hands(root) {
    const toggle = () => setHands(root, nextHands(root.dataset.hands));
    setHands(root, root.dataset.hands || 'shown');
    document.addEventListener('keydown', (event) => {
        if (!togglesHands(event)) {
            return;
        }
        event.preventDefault();
        toggle();
    });
    root.querySelectorAll('[data-tool="hands"]').forEach((button) => button.addEventListener('click', toggle));
}
