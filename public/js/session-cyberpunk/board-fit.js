/*
 * LA MISE À L'ÉCHELLE DU PLATEAU — cyberpunk E9/3.1, le script `cp-fit` de l'épreuve (`cp-board-kit.html`).
 *
 * Le plateau est une scène de 884 px de haut mise à l'échelle sur la hauteur de son cadre (`--k`), sa largeur suivant
 * le cadre ; le panneau ne fait que rétrécir (`--ks` ≤ 1). Ce sont des MESURES de la fenêtre au moment où elle est
 * peinte, donc posées en JS comme les coordonnées d'un élément flottant (`.agent/frontend.md`) — le gabarit ne porte
 * aucun `style=""`.
 */

const SCENE = 884;

/** L'échelle d'une hauteur de cadre : la logique pure, éprouvée sans DOM. */
export function scaleOf(height) {
    return height > 0 ? height / SCENE : 1;
}

/** Branche la mise à l'échelle sur le plateau `root`, une fois pour la page. */
export function fit(root) {
    const box = root.querySelector('.cp-fit');
    const stage = box?.firstElementChild;
    if (!box || !stage) {
        return;
    }
    const apply = () => {
        const k = scaleOf(box.clientHeight);
        box.style.setProperty('--k', String(k));
        stage.style.width = `${box.clientWidth / k}px`;
        root.style.setProperty('--ks', String(Math.min(1, k)));
    };
    window.addEventListener('resize', apply);
    if (window.ResizeObserver) {
        new ResizeObserver(apply).observe(box);
    }
    apply();
}
