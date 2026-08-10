/*
 * `card-foil.js` — le curseur, et rien d'autre.
 *
 * Ce module ne sait pas à quoi ressemble un foil. Il lit une position de pointeur, la
 * normalise, et écrit quatre nombres dans les variables CSS de l'élément. Toute l'apparence —
 * couleurs, opacités, saturation, amplitude de l'inclinaison, vitesse de la dérive — est dans
 * `rb-foil.css`, et s'y règle sans toucher à ce fichier. C'est le même partage que
 * `hand.js` / `rb-bd-hand.css` : le JS place, la feuille de style compose.
 *
 * Deux conséquences directes :
 *
 *   - il écrit `--foil-tilt-x/y` en nombres SANS UNITÉ, de -1 à 1. Le degré est appliqué côté
 *     CSS (`calc(var(--foil-tilt-x) * var(--rb-foil-tilt-x))`), donc plafonner la parallaxe
 *     ou l'annuler pour `prefers-reduced-motion` ne demande rien ici ;
 *   - il n'a aucune connaissance de Riftbound, ni même de la notion de carte. Il s'attache à
 *     `[data-rb-foil]`, où que ce soit.
 *
 * Performance (§10) : aucun DOM n'est créé, aucune classe n'est permutée, et rien n'est lu
 * pendant le mouvement — `pointermove` ne fait qu'empiler un événement, et une seule frame sur
 * `requestAnimationFrame` écrit. La géométrie de l'élément est mesurée à l'entrée du curseur
 * et mise en cache : `getBoundingClientRect()` dans un `pointermove` forcerait un recalcul de
 * mise en page à chaque pixel parcouru, ce qui est exactement le coût qu'on veut éviter.
 */

/**
 * Ramène un point de l'écran dans le repère de la carte.
 *
 * Fonction pure — des nombres entrent, des nombres sortent, aucun DOM — donc vérifiable sans
 * navigateur. C'est le seul calcul du module, et il tient en deux divisions.
 *
 * Le repère de sortie est délibérément double :
 *
 *   - `x`/`y` en 0..1, la position du reflet, qui se lit du coin haut-gauche ;
 *   - `tiltX`/`tiltY` en -1..1, l'inclinaison, qui se lit depuis le CENTRE.
 *
 * `tiltX` dépend de `y` et non de `x`, et c'est volontaire : une rotation autour de l'axe X
 * est commandée par le déplacement VERTICAL du curseur. Son signe est inversé pour que le
 * bord approché s'incline vers l'observateur — sans cette inversion la carte fuit le curseur,
 * ce qui se lit immédiatement comme faux.
 *
 * @param {number} pointerX  clientX de l'événement
 * @param {number} pointerY  clientY de l'événement
 * @param {{left:number, top:number, width:number, height:number}} rect
 * @returns {{x:number, y:number, tiltX:number, tiltY:number}}
 */
export function foilPosition(pointerX, pointerY, rect) {
    // Une carte de largeur ou de hauteur nulle n'est pas encore mise en page : on rend le
    // centre plutôt qu'une division par zéro, et l'effet reprend à la frame suivante.
    const width = rect.width || 1;
    const height = rect.height || 1;

    const x = clamp01((pointerX - rect.left) / width);
    const y = clamp01((pointerY - rect.top) / height);

    return {
        x,
        y,
        tiltX: -((y - 0.5) * 2),
        tiltY: (x - 0.5) * 2,
    };
}

/** @param {number} value */
function clamp01(value) {
    return Math.min(1, Math.max(0, value));
}

/**
 * Branche une carte foil sur le pointeur.
 *
 * `pointermove` et non `mousemove` (§5) : un même flux couvre souris, stylet et tactile, alors
 * que `mousemove` n'est émulé au toucher que de façon inégale. Les écouteurs sont `passive` —
 * aucun ne prévient le défilement, et le dire évite au navigateur de retenir la page le temps
 * de le vérifier.
 *
 * @param {HTMLElement} card
 * @returns {() => void} détache tout, y compris la frame en attente
 */
export function bindFoil(card) {
    /** Géométrie mesurée à l'entrée, jamais pendant le mouvement. */
    let rect = null;
    /** Handle de la frame en attente : au plus une à la fois, d'où le regroupement. */
    let frame = 0;
    /** Dernier événement reçu. Les intermédiaires sont écrasés — c'est le but. */
    let pending = null;

    const write = () => {
        frame = 0;

        if (pending === null || rect === null) {
            return;
        }

        const { x, y, tiltX, tiltY } = foilPosition(pending.clientX, pending.clientY, rect);
        pending = null;

        // Quatre écritures de variables CSS, et aucune lecture : le navigateur n'a donc
        // jamais à résoudre une mise en page au milieu du geste.
        const style = card.style;
        style.setProperty('--foil-x', `${(x * 100).toFixed(2)}%`);
        style.setProperty('--foil-y', `${(y * 100).toFixed(2)}%`);
        style.setProperty('--foil-tilt-x', tiltX.toFixed(3));
        style.setProperty('--foil-tilt-y', tiltY.toFixed(3));
    };

    const onEnter = (event) => {
        // La seule mesure du cycle. Elle est refaite à chaque entrée plutôt que mise en cache
        // une fois pour toutes : entre deux survols la page a pu défiler, être redimensionnée
        // ou voir une image se charger au-dessus, et une géométrie périmée décale le reflet
        // sans qu'aucune erreur ne le signale.
        rect = card.getBoundingClientRect();
        card.style.setProperty('--foil-active', '1');
        onMove(event);
    };

    const onMove = (event) => {
        pending = event;

        if (frame === 0) {
            frame = requestAnimationFrame(write);
        }
    };

    const onLeave = () => {
        rect = null;
        pending = null;

        // Seuls l'inclinaison et l'activité reviennent à zéro. La position du reflet reste où
        // elle était : les couches s'éteignent en fondu à cet endroit, alors qu'un retour au
        // centre ferait glisser une lumière qui devrait déjà avoir disparu.
        card.style.setProperty('--foil-active', '0');
        card.style.setProperty('--foil-tilt-x', '0');
        card.style.setProperty('--foil-tilt-y', '0');
    };

    card.addEventListener('pointerenter', onEnter, { passive: true });
    card.addEventListener('pointermove', onMove, { passive: true });
    card.addEventListener('pointerleave', onLeave, { passive: true });

    // `pointercancel` est le cas qui laisse une carte allumée pour de bon : le système reprend
    // le pointeur (geste système, appel entrant, changement d'onglet en plein glissement) et
    // aucun `pointerleave` ne suit.
    card.addEventListener('pointercancel', onLeave, { passive: true });

    return () => {
        card.removeEventListener('pointerenter', onEnter);
        card.removeEventListener('pointermove', onMove);
        card.removeEventListener('pointerleave', onLeave);
        card.removeEventListener('pointercancel', onLeave);

        if (frame !== 0) {
            cancelAnimationFrame(frame);
        }
    };
}

// Le script est chargé par `card/show.html.twig` et par lui seul, donc ce sélecteur ne peut
// désigner que la carte de la fiche. `querySelectorAll` plutôt qu'un `querySelector` : rien
// n'interdit à une page d'en afficher deux un jour, et la boucle coûte moins cher que la
// question. Un `type="module"` est différé par nature — le DOM est là, pas de `DOMContentLoaded`.
document.querySelectorAll('[data-rb-foil]').forEach((card) => bindFoil(card));
