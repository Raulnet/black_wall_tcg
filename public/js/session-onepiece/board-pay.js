/*
 * LE TAMPON DE PAIEMENT À L'ÉCRAN, sa moitié PURE — one-piece E6/4.7. Éprouvée par
 * `tests/js/unit/session-onepiece-play.test.js`, sans DOM ; `board-pay-gesture.js` la pose sur le plateau.
 *
 * Le tampon est servi (`projection.payment`, `awaiting: pay`, E5/4.11) et ses gestes sont offerts : `engage_don:{don}`
 * pour une DON!! redressée, `disengage_don:{don}` pour une engagée, `pay_cost` (« Confirm », `Entrée`) et
 * `decline_play:{carte}` (« Cancel », `Échap`). L'écran ne fait que recopier : chaque DON!! dessinée reçoit le geste que
 * le serveur offre pour elle, et rien d'autre. Il ne compte pas ce qui manque — `pay_cost` laisse le serveur compléter
 * avec les DON!! redressées qui manquent.
 */

import { escapeHtml } from './board-view.js';

export const ENGAGE_DON = 'engage_don';
export const DISENGAGE_DON = 'disengage_don';
export const PAY_COST = 'pay_cost';
export const DECLINE_PLAY = 'decline_play';

/**
 * L'annulation du paiement d'un fait qui n'est pas `play_card` — le `[Contre]` d'un Événement (E5/4.30) : le moteur la
 * nomme ainsi (ADR 0450, réponse 1), et l'écran connaît les deux noms ; « Cancel » porte celui qui est offert.
 */
export const DECLINE_COST = 'decline_cost';

/** Les touches des deux réponses de la Demande (`KeyboardEvent.key`, comparé sans casse) : des identifiants. */
export const KEY_CONFIRM = 'enter';
export const KEY_CANCEL = 'escape';

/**
 * Les gestes du tampon que le serveur offre : par DON!! (son identité → l'identifiant à envoyer) pour engager et
 * reprendre, et les deux réponses de la Demande (`null` si elles ne sont pas offertes).
 *
 * @returns {{engage: Map<string, string>, disengage: Map<string, string>, confirm: ?string, cancel: ?string}}
 */
export function payOffers(actions) {
    const byDon = (kind) => new Map((actions ?? [])
        .filter((action) => action.kind === kind && action.designates?.length === 1)
        .map((action) => [action.designates[0], action.id]));

    return {
        engage: byDon(ENGAGE_DON),
        disengage: byDon(DISENGAGE_DON),
        confirm: (actions ?? []).find((action) => action.kind === PAY_COST)?.id ?? null,
        cancel: (actions ?? []).find((action) => [DECLINE_PLAY, DECLINE_COST].includes(action.kind))?.id ?? null,
    };
}

/** L'identifiant qu'un clic sur cette DON!! envoie : l'engager, la reprendre, ou rien. */
export function donGesture(offers, donId) {
    return offers.engage.get(donId) ?? offers.disengage.get(donId) ?? null;
}

/** Le nom imprimé de la carte payée, lu dans la main du siège qui paie ; son numéro à défaut, `null` sinon. */
export function paidName(model, catalogue) {
    const payer = model.seats.find((seat) => seat.position === model.payment?.seat);
    const card = payer?.hand.cards.find((one) => one.id === model.payment?.card) ?? null;
    if (!card?.number) {
        return null;
    }

    return catalogue?.[card.number]?.name ?? card.number;
}

/**
 * La Demande du tampon (ligne 3.2, séquence B2) : « Pay n DON!! », « To play X. Engaged DON!! are marked; a click
 * releases them. », puis « Confirm » (`Entrée`) et « Cancel » (`Échap`), chacun portant l'identifiant offert. `n` est
 * le dû SERVI (`payment.due.rest`, sinon `awaiting.amount`).
 */
export function payAskHtml(model, t, catalogue) {
    const offers = payOffers(model.actions);
    const n = model.payment?.due ?? model.awaiting?.amount ?? '—';
    const name = paidName(model, catalogue) ?? model.payment?.card ?? '';
    const button = (id, key, label, kbd, ghost) => (id === null ? ''
        : `<button type="button" class="op-btn${ghost ? ' op-btn--ghost' : ''}" data-answer="${escapeHtml(id)}"`
            + ` data-key="${key}">${t.html(label)} <kbd>${t.html(kbd)}</kbd></button>`);

    return `<p class="op-side__q">${t.html('ask.pay', { n })}</p>`
        + `<p class="op-side__why">${t.html('ask.pay_why', { card: `<b>${escapeHtml(name)}</b>` })}</p>`
        + '<div class="op-side__actions">'
        + button(offers.confirm, KEY_CONFIRM, 'ask.pay_confirm', 'ask.key_confirm', false)
        + button(offers.cancel, KEY_CANCEL, 'ask.pay_cancel', 'ask.key_cancel', true)
        + '</div>';
}
