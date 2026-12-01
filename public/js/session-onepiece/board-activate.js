/*
 * ACTIVER UN EFFET À L'ÉCRAN, sa moitié PURE — one-piece E6/4.18, E6/4.18.1. Éprouvée par
 * `tests/js/unit/session-onepiece-activate.test.js`, sans DOM ; `board-activate-gesture.js` la pose sur le plateau.
 *
 * Pendant la demande `main` du joueur, le serveur offre `activate_effect:{carte}=n` pour chaque effet
 * `[Activation : Principale]` activable (E5/4.24, `ActivateEffectSource`) : la carte désignée, `n` le rang de l'effet
 * dans son texte — la seule chose servie qui distingue deux effets d'une même carte (fiche 4.18.1, relevé). L'écran
 * recopie :
 *   - LE MENU CONTEXTUEL DE LA CARTE (ADR 0487 point 1) : une entrée par activation offerte sur elle, dans l'ordre
 *     servi, « Activate », ou « Activate · effect n » quand la carte en offre plusieurs ; l'entrée d'une activation
 *     offerte sans effet (`idle`, 6.13) porte le repère ;
 *   - LA CARTE activable qui n'est pas un attaquant offert est marquée (`fx-select`), et son clic simple ouvre ce menu
 *     (fiche 4.18.1, question 2). Le clic d'un attaquant offert reste celui de l'attaque (E6/4.10) : son activation
 *     passe par le clic droit, ou la touche du menu contextuel sur la carte qui a le focus ;
 *   - LA DEMANDE `main` porte encore un bouton par activation offerte, « Activate X » (« Activate X · effect n » quand
 *     la carte en offre plusieurs) : au toucher, rien n'ouvre le menu d'un attaquant (fiche 4.18.1, écart 1), et ce
 *     bouton reste son seul chemin.
 * Il ne décide rien : une carte n'a d'entrée que parce que l'offre la nomme, l'identifiant envoyé est celui servi.
 */

import { voidHtml } from './board-effect.js';
import { escapeHtml } from './board-view.js';

export const ACTIVATE = 'activate_effect';

/** La marque d'une carte activable (`.fx-select`, primitive 13). */
export const OFFERED = 'fx-select';

/**
 * Les activations offertes, par carte : son identité → `[{id, effect, idle}]`, dans l'ordre servi.
 *
 * @returns {Map<string, Array<{id: string, effect: ?number, idle: boolean}>>}
 */
export function activateOffers(actions) {
    const offers = new Map();
    for (const action of (actions ?? []).filter((one) => one.kind === ACTIVATE && one.designates?.length === 1)) {
        const card = action.designates[0];
        offers.set(card, [...(offers.get(card) ?? []),
            { id: action.id, effect: action.value ?? null, idle: action.idle === true }]);
    }

    return offers;
}

/** Le serveur offre-t-il d'activer un effet ? */
export function offersActivate(model) {
    return activateOffers(model?.actions).size > 0;
}

/**
 * Les entrées « Activate » du menu d'une carte (`menuEntries()`, `board-card-menu.js`) : une par activation offerte
 * sur elle, dans l'ordre servi, l'identifiant servi dessus ; aucune si l'offre ne la nomme pas.
 *
 * @returns {Array<{key: string, answer: string, label: string}>}
 */
export function activateEntries(model, card, t) {
    const effects = activateOffers(model?.actions).get(card) ?? [];

    return effects.map((one) => ({
        key: 'activate',
        answer: one.id,
        label: (effects.length > 1 ? t.html('menu.activate_effect', { n: one.effect ?? '—' }) : t.html('menu.activate'))
            + (one.idle ? voidHtml(t, true) : ''),
    }));
}

/** Le nom imprimé d'une carte du joueur (main ou terrain), son numéro à défaut, son identité sinon. */
export function cardName(model, id, catalogue) {
    const me = (model?.seats ?? []).find((seat) => seat.position === model.viewer);
    const cards = me ? [me.leader, me.stage, ...me.characters, ...me.hand.cards] : [];
    const card = cards.find((one) => one?.id === id) ?? null;

    return card?.number ? catalogue?.[card.number]?.name ?? card.number : id;
}

/**
 * Les boutons de la Demande `main` : un par activation offerte, dans l'ordre servi ; vide sans activation. Un bouton dont
 * l'activation est offerte sans effet (`idle`, 6.13) reçoit le repère du rendu direct (`board.js`, `markEffects`).
 */
export function activateHtml(model, t, catalogue) {
    const offers = activateOffers(model?.actions);
    if (offers.size === 0) {
        return '';
    }
    const buttons = [...offers].flatMap(([card, effects]) => effects.map((one) => {
        const name = `<b>${escapeHtml(cardName(model, card, catalogue))}</b>`;
        const label = effects.length > 1 ? t.html('ask.activate_effect', { card: name, n: one.effect ?? '—' })
            : t.html('ask.activate', { card: name });

        // Le libellé dans un seul `span` : le bouton du thème écarte ses enfants (le libellé, sa touche).
        return `<button type="button" class="op-btn op-btn--ghost" data-answer="${escapeHtml(one.id)}" data-activate>`
            + `<span>${label}</span></button>`;
    }));

    return `<div class="op-side__actions" data-activations>${buttons.join('')}</div>`;
}
