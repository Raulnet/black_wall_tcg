/*
 * PASSER UN GESTE : SAUTER À LA FIN D'UN PAS — one-piece E6/4.24 (ligne 8.6 de l'épreuve, § 7 bis, démo B).
 * Éprouvé par `tests/js/unit/session-onepiece-skip.test.js` contre le VRAI `OpAnim.step` du kit, et par l'e2e
 * `session-onepiece-skip.spec.js`.
 *
 * Le lecteur de pas (`stepTo()`, `board-play.js`) joue chaque pas servi sous UN JETON du kit (`OpAnim.step`,
 * `public/onepiece/ink-panel/op-anim.js`, non modifié) : ouvert au début du pas, fermé à sa fin — la pose du rang
 * reçu comprise. Pendant ce temps le bouton « Skip » (`[data-skip]`) est montré ; lui, ou un clic sur le plateau, saute
 * à la fin du pas : `skip()` du jeton fait tomber `--op-speed` à 0,02 et les attentes que le kit écrit en
 * millisecondes le suivent, si bien que chaque primitive file vers SON état d'après ; la pose du rang reçu suit, comme
 * pour un pas joué en entier. L'état final est donc celui que le serveur a servi, jamais un état calculé ici, et rien
 * n'est envoyé.
 *
 * Ce que l'écran écrit lui-même suit le saut comme les primitives :
 *   - les durées lues par `OpAnim.t()` (la tenue « l'adversaire décide » de `board-play.js`, le demi-trajet d'un
 *     remplacement de `board-replace-anim.js`, les tenues `wait(t('--op-t-hold'))` de `board-anim.js`,
 *     `board-moved-anim.js` et `board-values-anim.js`) valent 2 % une fois le saut posé ; les voyages de DON!!
 *     (`board-anim.js`, E6/4.15) ne sont que des primitives du kit ;
 *   - une animation de script DÉJÀ partie (`Element.animate`, le demi-trajet de la E6/4.21) est menée à sa fin
 *     (`finish()`), puisque sa durée a été lue à son départ ; les animations CSS, elles, suivent `--op-speed` en cours
 *     de route ;
 *   - la tenue « l'adversaire décide » s'attend par `wait()` d'ici, que le saut abrège même commencée.
 *
 * UN GESTE DE L'ADVERSAIRE se rejoue à la vitesse de l'épreuve (§ 3 : `--op-speed: 1.5`, « geste adverse rejoué ») :
 * posée sur le plateau pendant son pas, puis rendue à ce qu'elle était — la vitesse de la page. Le jeton du kit garde
 * cette vitesse et la rend à la fin d'un pas sauté.
 *
 * UNE QUESTION AU JOUEUR OUVRE UN NOUVEAU PAS : le jeton est fermé avant que la boucle ne pose la question suivante
 * (`finally`), si bien que ce qui a été sauté ne saute ni la fenêtre ni sa réponse. Un clic qui est un geste (un
 * bouton, une fenêtre ouverte) ne saute rien ; hors d'un pas, aucun clic ne saute rien.
 */

/** La vitesse d'un geste de l'adversaire rejoué (§ 3, action 8.6). */
export const REPLAY_SPEED = '1.5';

/** La seule mesure du temps du kit (§ 3). */
const SPEED = '--op-speed';

/** Ce qu'un clic sur le plateau ne saute pas : un bouton, une fenêtre (l'épreuve : `.op-veil, button`). */
const GESTURE = '.op-veil, button, a';

/** Une promesse jamais tenue : un pas sans saut n'abrège aucune attente. */
const NEVER = new Promise(() => {});

/**
 * Un clic qui saute le pas en cours : sur le plateau (`.op-bd`), hors d'un bouton et d'une fenêtre — l'épreuve,
 * `e.target.closest('.op-bd') && !e.target.closest('.op-veil, button')`.
 *
 * @param {?{closest: function(string): ?object}} target l'élément cliqué
 */
export function skipsOn(target) {
    if (!target || typeof target.closest !== 'function') {
        return false;
    }

    return target.closest('.op-bd') !== null && target.closest(GESTURE) === null;
}

/**
 * Le lecteur de pas d'un plateau qui joue, branché une fois pour la partie (`play()`, `board-play.js`).
 *
 * @param {HTMLElement} root le plateau (`[data-op-board]`, le `.op-ink` dont le kit lit `--op-speed`)
 * @param {{step: function, wait: function}} anim `window.OpAnim`
 * @returns {{step: function(boolean, function): Promise, wait: function(number): Promise, skip: function}}
 */
export function stepSkipper(root, anim) {
    const button = root.querySelector?.('[data-skip]') ?? null;
    const state = { token: null, skipped: NEVER, release: null };
    const skip = () => {
        const token = state.token;
        if (!token || token.skipped || token.ended) {
            return;
        }
        token.skip();
        finishScripted(root);
        state.release?.();
    };
    button?.addEventListener('click', skip);
    root.addEventListener?.('pointerdown', (event) => {
        if (state.token && skipsOn(event.target)) {
            skip();
        }
    }, true);

    return {
        /**
         * Joue un pas sous son jeton : `theirs` — un geste de l'adversaire, rejoué à `REPLAY_SPEED`.
         *
         * @param {boolean} theirs
         * @param {function(): Promise} run le pas, sa pose comprise
         */
        async step(theirs, run) {
            const page = root.style.getPropertyValue(SPEED);
            if (theirs) {
                root.style.setProperty(SPEED, REPLAY_SPEED);
            }
            state.token = anim.step(root);
            state.skipped = new Promise((resolve) => {
                state.release = resolve;
            });
            shown(button, true);
            try {
                return await run();
            } finally {
                state.token.end();
                state.token = null;
                state.release = null;
                state.skipped = NEVER;
                shown(button, false);
                restore(root, page);
            }
        },
        /** Une attente en millisecondes que le saut abrège, même commencée. */
        wait(ms) {
            return Promise.race([anim.wait(ms), state.skipped]);
        },
        skip,
    };
}

function shown(button, on) {
    if (button) {
        button.hidden = !on;
    }
}

/** La vitesse de la page rendue : la valeur posée sur le plateau avant le pas, ou aucune. */
function restore(root, page) {
    if (page) {
        root.style.setProperty(SPEED, page);
    } else {
        root.style.removeProperty(SPEED);
    }
}

/**
 * Les animations de SCRIPT en cours sous le plateau, menées à leur fin : leur durée a été lue à leur départ, le saut ne
 * la change plus. Les animations et transitions CSS ne sont pas touchées : elles suivent `--op-speed` (§ 3).
 */
function finishScripted(root) {
    if (typeof root.getAnimations !== 'function') {
        return;
    }
    root.getAnimations({ subtree: true }).filter(scripted).forEach((animation) => animation.finish());
}

function scripted(animation) {
    const css = [globalThis.CSSAnimation, globalThis.CSSTransition].some((kind) => kind && animation instanceof kind);
    const end = animation.effect?.getComputedTiming?.().endTime;

    return !css && Number.isFinite(end);
}
