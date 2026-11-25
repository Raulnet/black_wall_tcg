/*
 * LE `[DÉCLENCHEMENT]` À L'ÉCRAN, sa moitié PURE — one-piece E6/4.20. Éprouvée par
 * `tests/js/unit/session-onepiece-trigger.test.js`, sans DOM ; `board-play.js` pose ses deux réponses en boutons.
 *
 * Une carte de Vie à `[Déclenchement]` prise par un dégât reste sur le dessus de la Vie et pose la demande `trigger`
 * au seul siège qui la subit (10.1.5, E5/4.26) : `awaiting.about` la nomme, la projection la lui montre (sa seule carte
 * de Vie servie face visible), `legalActions` offre `reveal_trigger:{carte}` et `add_to_hand:{carte}`. L'écran recopie
 * (ADR 0420 — le panneau suffit, comme la démo B7b la pose dans la Demande) : la carte dans le panneau « En jeu », la
 * question dans la Demande, « Activate » (Entrée) et « Don't activate — keep it » (Échap), chacun portant l'identifiant
 * SERVI. Rien n'est décidé ici, pas même qu'un effet sans objet vaille d'être refusé.
 *
 * L'adversaire n'a ni la demande ni la carte (`pending` lui est caché) : rien ici ne lui est rendu.
 */

import { cardHtml, escapeHtml } from './board-view.js';

export const TRIGGER = 'trigger';
export const REVEAL_TRIGGER = 'reveal_trigger';
export const ADD_TO_HAND = 'add_to_hand';

/** Les touches de la Demande (`KeyboardEvent.key`, comparé sans casse), celles de la démo B7b. */
export const KEY_ACTIVATE = 'enter';
export const KEY_KEEP = 'escape';

/** Les deux réponses offertes, par genre ; `null` pour une réponse que le serveur n'offre pas. */
export function triggerAnswers(actions) {
    const of = (kind) => (actions ?? []).find((action) => action.kind === kind)?.id ?? null;

    return { activate: of(REVEAL_TRIGGER), keep: of(ADD_TO_HAND) };
}

/** La carte de Vie que la demande `trigger` du joueur montre, lue dans sa Vie servie ; `null` hors de cette demande. */
export function triggerCard(model) {
    if (model.awaiting?.kind !== TRIGGER || model.awaiting.seat !== model.viewer) {
        return null;
    }
    const id = model.awaiting.about?.[0] ?? null;
    const me = model.seats.find((seat) => seat.position === model.viewer);

    return me?.life.cards.find((card) => card.id === id && card.number) ?? null;
}

function nameOf(card, catalogue) {
    return card?.number ? catalogue?.[card.number]?.name ?? card.number : '—';
}

/** Un bouton de la Demande, l'identifiant servi porté ; rien quand il n'est pas offert. */
function button(id, key, label, kbd, t, ghost) {
    return id === null ? ''
        : `<button type="button" class="op-btn${ghost ? ' op-btn--ghost' : ''}" data-answer="${escapeHtml(id)}"`
            + ` data-key="${key}">${t.html(label)} <kbd>${t.html(kbd)}</kbd></button>`;
}

/**
 * La Demande (ligne 4.17, démo B7b) : « Activate the [Trigger] of X? », pourquoi seul le joueur la voit, puis les deux
 * réponses offertes — « Activate » (Entrée), « Don't activate — keep it » (Échap).
 */
export function triggerAskHtml(model, t, catalogue) {
    const card = triggerCard(model);
    const { activate, keep } = triggerAnswers(model.actions);

    return `<p class="op-side__q">${t.html('ask.trigger', { card: `<b>${escapeHtml(nameOf(card, catalogue))}</b>` })}`
        + `</p><p class="op-side__why">${t.html('ask.trigger_why')}</p><div class="op-side__actions">`
        + button(activate, KEY_ACTIVATE, 'ask.trigger_activate', 'ask.key_confirm', t, false)
        + button(keep, KEY_KEEP, 'ask.trigger_keep', 'ask.key_cancel', t, true) + '</div>';
}

/**
 * Le panneau « En jeu » d'un `[Déclenchement]` : la carte que la demande montre au joueur (`asked`), ou la carte révélée
 * hors de toute zone, publique (`resolution.outside`). La marque `data-in-play-trigger` dit laquelle des deux il tient.
 */
export function triggerInPlayHtml(card, catalogue, t, asked) {
    const shown = cardHtml({ ...card, rested: false }, catalogue, t, { inPlay: true });

    return `<div class="op-side__card" data-in-play-trigger="${asked ? 'asked' : 'revealed'}">${shown}</div>`
        + `<div class="op-side__name"><strong>${escapeHtml(nameOf(card, catalogue))}</strong>`
        + `<span>${escapeHtml(card.number ?? '')}</span></div>`
        + `<p class="op-side__text">${t.html(asked ? 'in_play.trigger_asked' : 'in_play.trigger_revealed')}</p>`;
}
