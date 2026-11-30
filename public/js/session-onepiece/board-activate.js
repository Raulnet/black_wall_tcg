/*
 * ACTIVER UN EFFET À L'ÉCRAN, sa moitié PURE — one-piece E6/4.18. Éprouvée par
 * `tests/js/unit/session-onepiece-activate.test.js`, sans DOM ; `board-activate-gesture.js` la pose sur le plateau.
 *
 * Pendant la demande `main` du joueur, le serveur offre `activate_effect:{carte}=n` pour chaque effet
 * `[Activation : Principale]` activable (E5/4.24, `ActivateEffectSource`) : la carte désignée, `n` le rang de l'effet
 * dans son texte. L'écran recopie :
 *   - LA DEMANDE `main` porte un bouton par activation offerte, « Activate X » (« Activate X · effect n » quand la
 *     carte en offre plusieurs), l'identifiant servi dessus — le chemin qui ne gêne aucun autre geste ;
 *   - LA CARTE activable qui n'est pas un attaquant offert est marquée (`fx-select`) : un clic l'active (une seule
 *     activation offerte), ou ouvre dans la Demande le choix de ses effets (plusieurs), puis le clic du bouton l'envoie.
 *     Le clic d'un attaquant offert reste celui de l'attaque (E6/4.10) : son activation passe par la Demande (question 1).
 * Il ne décide rien : une carte n'est activable que parce que l'offre la nomme, l'identifiant envoyé est celui servi.
 */

import { escapeHtml } from './board-view.js';

export const ACTIVATE = 'activate_effect';

/** La marque d'une carte activable (`.fx-select`, primitive 13). */
export const OFFERED = 'fx-select';

/**
 * Les activations offertes, par carte : son identité → `[{id, effect}]`, dans l'ordre servi.
 *
 * @returns {Map<string, Array<{id: string, effect: ?number}>>}
 */
export function activateOffers(actions) {
    const offers = new Map();
    for (const action of (actions ?? []).filter((one) => one.kind === ACTIVATE && one.designates?.length === 1)) {
        const card = action.designates[0];
        offers.set(card, [...(offers.get(card) ?? []), { id: action.id, effect: action.value ?? null }]);
    }

    return offers;
}

/** Le serveur offre-t-il d'activer un effet ? */
export function offersActivate(model) {
    return activateOffers(model?.actions).size > 0;
}

/** Le nom imprimé d'une carte du joueur (main ou terrain), son numéro à défaut, son identité sinon. */
export function cardName(model, id, catalogue) {
    const me = (model?.seats ?? []).find((seat) => seat.position === model.viewer);
    const cards = me ? [me.leader, me.stage, ...me.characters, ...me.hand.cards] : [];
    const card = cards.find((one) => one?.id === id) ?? null;

    return card?.number ? catalogue?.[card.number]?.name ?? card.number : id;
}

function buttonHtml(id, label) {
    // Le libellé dans un seul `span` : le bouton du thème écarte ses enfants (le libellé, sa touche).
    return `<button type="button" class="op-btn op-btn--ghost" data-answer="${escapeHtml(id)}" data-activate>`
        + `<span>${label}</span></button>`;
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

        return buttonHtml(one.id, label);
    }));

    return `<div class="op-side__actions" data-activations>${buttons.join('')}</div>`;
}

/**
 * La Demande du choix des effets d'une carte qui en offre plusieurs (ADR 0420, le panneau) : la question, un bouton par
 * effet offert (l'identifiant servi), et « Cancel » (`Échap`), qui rend la Demande `main` sans rien envoyer.
 */
export function activateChoiceHtml(model, card, t, catalogue) {
    const effects = activateOffers(model?.actions).get(card) ?? [];
    const name = `<b>${escapeHtml(cardName(model, card, catalogue))}</b>`;
    const buttons = effects.map((one) => buttonHtml(one.id, t.html('ask.activate_which_n', { n: one.effect ?? '—' })));

    return `<p class="op-side__q">${t.html('ask.activate_which', { card: name })}</p>`
        + `<p class="op-side__why">${t.html('ask.activate_which_why')}</p>`
        + `<div class="op-side__actions">${buttons.join('')}`
        + `<button type="button" class="op-btn op-btn--ghost" data-activate-cancel>${t.html('ask.pay_cancel')}`
        + ` <kbd>${t.html('ask.key_cancel')}</kbd></button></div>`;
}

/**
 * Ce qu'un clic sur une carte activable fait : `{send}` l'identifiant de sa seule activation, `{choose}` la carte dont
 * les effets se choisissent dans la Demande, `null` si l'offre ne la nomme pas.
 */
export function activateClick(model, card) {
    const effects = activateOffers(model?.actions).get(card) ?? [];
    if (effects.length === 0) {
        return null;
    }

    return effects.length === 1 ? { send: effects[0].id } : { choose: card };
}
