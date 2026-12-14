/*
 * LA BARRE LATÉRALE À L'ÉCRAN — cyberpunk E9/5.25 (ADR 0825), la barre `cp-side` de `cp-board-kit.html` : sa barre
 * d'outils VUE et les boutons de VOS GESTES (le contenu, `board-acts.js`).
 *
 *   - « Noms des zones » (`data-tool="labels"`, touche `L`) bascule `data-labels` du plateau entre `shown` et `hidden`,
 *     ce que le thème lit pour montrer ou masquer les étiquettes des zones (`.cp-tag`) ; son `aria-pressed` le suit,
 *     comme le `toggleLabels()` de l'épreuve.
 *   - « Détail des dés » (`data-tool="dice"`, touche `D`, E9/5.23, ADR 0744) bascule `data-dice` du plateau entre
 *     `plain` et `detail`, ce que le thème lit pour montrer le type des dés et les marques MIN / MAX que le plateau sert
 *     (`board…dice[].min` / `max`, posées par `board-die.js` en `data-ext`) ; son `aria-pressed` le suit.
 *   - un bouton de VOS GESTES offert (ou sa touche, `J`, `S`, `C`, `A`, `E`) entoure les cartes que ses offres
 *     désignent (`designatedOf()`), cherchées par leur identité servie (une carte, sa carte de main entière) ou leur
 *     place servie (le dos d'une Legend) ; un second clic les libère. Rien ne part : l'action est envoyée par le geste
 *     déjà livré (le menu de la carte, le glisser), et le repeint qui suit retire l'entourage.
 *   - E9/5.37 : un bouton d'EFFET (`data-side-effect`, une offre `activate` servie et une seule, ADR 0827) entoure la
 *     carte de son offre PUIS ENVOIE cette offre, telle que servie, par le même `send()` que le menu ; sa touche `E`
 *     presse le premier (ADR 0837). Le bouton ne compose rien : son identifiant est celui de `legalActions`.
 */

import { actOfKey, designatedOf } from './board-acts.js';
import { offerActs } from './board-gesture.js';

/** Une touche lue par la barre : ni pendant une saisie, ni une fenêtre ouverte, ni avec un modificateur. */
function readable(root, event) {
    return !event.target.closest?.('input, textarea, select, [contenteditable]') && !root.dataset.modal
        && !event.ctrlKey && !event.metaKey && !event.altKey;
}

/**
 * Branche la barre latérale sur le plateau.
 *
 * @param {HTMLElement} root `[data-cyberpunk-board]`
 * @param {{model: function(): object|null, enabled: function(): boolean, send: function(string, HTMLElement)}} deps
 *     `enabled()` dit que la page est au repos ; `send(actionId, source)` envoie une offre servie
 */
export function bindSide(root, deps) {
    function toggleLabels() {
        const on = root.dataset.labels !== 'shown';
        root.dataset.labels = on ? 'shown' : 'hidden';
        root.querySelector('[data-tool="labels"]')?.setAttribute('aria-pressed', String(on));
    }

    function toggleDice() {
        const on = root.dataset.dice !== 'detail';
        root.dataset.dice = on ? 'detail' : 'plain';
        root.querySelector('[data-tool="dice"]')?.setAttribute('aria-pressed', String(on));
    }

    function designate(button) {
        const model = deps.model();
        if (!model || button.disabled || !deps.enabled()) {
            return;
        }
        const pressed = button.getAttribute('aria-pressed') === 'true';
        root.querySelectorAll('[data-side-act]').forEach((one) => one.setAttribute('aria-pressed', 'false'));
        const els = pressed ? [] : designatedOf(model, button.dataset.sideAct, button.dataset.sideEffect ?? null).map((id) => {
            const key = CSS.escape(id);
            const el = root.querySelector(`.cp-card[data-id="${key}"], [data-place="${key}"]`);

            return el?.closest('.cp-hcard') ?? el;
        }).filter(Boolean);
        button.setAttribute('aria-pressed', String(!pressed));
        offerActs(root, els);
        const effect = button.dataset.sideEffect ?? null;
        const served = model.legalActions.some((offer) => offer.id === effect && offer.kind === 'activate');
        if (!pressed && effect !== null && served) {
            deps.send?.(effect, button);
        }
    }

    return {
        /** Un clic sur le plateau : rend `true` s'il concerne la barre (la page ne le lit pas plus loin). */
        click(event) {
            const tool = event.target.closest('[data-tool="labels"], [data-tool="dice"]');
            if (tool) {
                (tool.dataset.tool === 'dice' ? toggleDice : toggleLabels)();

                return true;
            }
            const act = event.target.closest('[data-side-act]');
            if (act) {
                designate(act);

                return true;
            }

            return false;
        },

        /**
         * Une touche : `L` bascule les noms des zones, `D` le détail des dés, la touche d'un geste offert le presse. Rend
         * `true` si lue.
         */
        key(event) {
            if (!readable(root, event)) {
                return false;
            }
            const toggle = { l: toggleLabels, d: toggleDice }[event.key.toLowerCase()];
            if (toggle) {
                event.preventDefault();
                toggle();

                return true;
            }
            const act = actOfKey(event.key.length === 1 ? event.key : '');
            const button = act ? root.querySelector(`[data-side-act="${act.name}"]`) : null;
            if (!button || button.disabled) {
                return false;
            }
            event.preventDefault();
            designate(button);

            return true;
        },
    };
}
