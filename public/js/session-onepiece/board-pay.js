/*
 * LE TAMPON DE PAIEMENT À L'ÉCRAN, sa moitié PURE — one-piece E6/4.7, E6/4.18. Éprouvée par
 * `tests/js/unit/session-onepiece-play.test.js` et `session-onepiece-activate.test.js`, sans DOM ;
 * `board-pay-gesture.js` la pose sur le plateau.
 *
 * Le tampon est servi (`projection.payment`, `awaiting: pay`, E5/4.11) et ses gestes sont offerts : `engage_don:{don}`
 * pour une DON!! redressée, `disengage_don:{don}` pour une engagée, `pay_cost` (« Confirm », `Entrée`) et
 * `decline_play:{carte}` (« Cancel », `Échap`). L'écran ne fait que recopier : chaque DON!! dessinée reçoit le geste que
 * le serveur offre pour elle, et rien d'autre. Il ne compte pas ce qui manque — `pay_cost` laisse le serveur compléter
 * avec les DON!! redressées qui manquent.
 *
 * LE COÛT D'UN EFFET (E5/4.24, E6/4.18) passe par le même tampon : `payment.for.kind` dit ce qu'il règle
 * (`activate_effect`, `respond_to_effect`), `due.return` les DON!! à renvoyer au deck DON!! (`DON!! −X`) — un clic sur
 * une DON!! de la zone de Coût, redressée ou épuisée, envoie le `return_don` que le serveur offre pour elle —, et
 * « Don't pay » envoie `decline_cost`. « Confirm » ne porte que le `pay_cost` NU : tant que des DON!! restent dues au
 * renvoi, le serveur offre un `pay_cost:{dons}` par répartition, et en choisir une serait décider pour le joueur —
 * l'écran ne la pose pas, le joueur désigne ses DON!! (fiche 4.18, écart 3).
 */

import { escapeHtml } from './board-view.js';

export const ENGAGE_DON = 'engage_don';
export const DISENGAGE_DON = 'disengage_don';
export const PAY_COST = 'pay_cost';
export const DECLINE_PLAY = 'decline_play';

/**
 * L'annulation du paiement d'un fait qui n'est pas `play_card` — le `[Contre]` d'un Événement (E5/4.30), le coût d'un
 * effet (E5/4.24) : le moteur la nomme ainsi (ADR 0450, réponse 1), et l'écran connaît les deux noms ; « Cancel » ou
 * « Don't pay » porte celui qui est offert.
 */
export const DECLINE_COST = 'decline_cost';

/** Renvoyer une DON!! au deck DON!! (`DON!! −X`, 8.3.1.6, E5/4.24). */
export const RETURN_DON = 'return_don';

/** Les paiements d'un coût d'effet (`payment.for.kind`, E5/4.24) : leur refus se dit « Don't pay » (ligne 6.4). */
export const EFFECT_PAYMENTS = ['activate_effect', 'respond_to_effect'];

/** Les touches des deux réponses de la Demande (`KeyboardEvent.key`, comparé sans casse) : des identifiants. */
export const KEY_CONFIRM = 'enter';
export const KEY_CANCEL = 'escape';

/**
 * Les gestes du tampon que le serveur offre : par DON!! (son identité → l'identifiant à envoyer) pour engager, renvoyer
 * et reprendre, et les deux réponses de la Demande (`null` si elles ne sont pas offertes).
 *
 * @returns {{engage: Map<string, string>, disengage: Map<string, string>, back: Map<string, string>,
 *     confirm: ?string, cancel: ?string}}
 */
export function payOffers(actions) {
    const byDon = (kind) => new Map((actions ?? [])
        .filter((action) => action.kind === kind && action.designates?.length === 1)
        .map((action) => [action.designates[0], action.id]));

    return {
        engage: byDon(ENGAGE_DON),
        disengage: byDon(DISENGAGE_DON),
        back: byDon(RETURN_DON),
        // Le `pay_cost` nu, seul : un `pay_cost:{dons}` est une répartition des renvois, que le joueur désigne.
        confirm: (actions ?? []).find((action) => action.kind === PAY_COST && (action.designates ?? []).length === 0)
            ?.id ?? null,
        cancel: (actions ?? []).find((action) => [DECLINE_PLAY, DECLINE_COST].includes(action.kind))?.id ?? null,
    };
}

/**
 * L'identifiant qu'un clic sur cette DON!! envoie : l'engager, la renvoyer, la reprendre, ou rien. Une DON!! que le
 * serveur offre à la fois d'épuiser et de renvoyer (un ① et un `DON!! −X` dans le même coût) s'engage d'abord à
 * l'épuisement (ADR 0487 point 2) ; son menu contextuel propose les deux gestes (`donMenuEntries()`).
 */
export function donGesture(offers, donId) {
    return offers.engage.get(donId) ?? offers.back.get(donId) ?? offers.disengage.get(donId) ?? null;
}

/**
 * Les entrées du menu contextuel d'une DON!! à double usage (ADR 0487 point 2, E6/4.18.1) : quand le serveur l'offre
 * à la fois à l'épuisement (`engage_don`) et au renvoi (`return_don`), « Engage » puis « Return to the DON!! deck »,
 * chacune l'identifiant servi ; aucune sinon — un seul geste offert reste celui du clic.
 *
 * @returns {Array<{key: string, answer: string, label: string}>}
 */
export function donMenuEntries(offers, donId, t) {
    const engage = offers.engage.get(donId);
    const back = offers.back.get(donId);
    if (engage === undefined || back === undefined) {
        return [];
    }

    return [{ key: 'don_engage', answer: engage, label: t.html('menu.don_engage') },
        { key: 'don_return', answer: back, label: t.html('menu.don_return') }];
}

/**
 * Le nom imprimé de la carte payée, lu dans la main ou sur le terrain du siège qui paie (une activation, E6/4.18) ; son
 * numéro à défaut, `null` sinon.
 */
export function paidName(model, catalogue) {
    const payer = model.seats.find((seat) => seat.position === model.payment?.seat);
    const cards = payer ? [...payer.hand.cards, payer.leader, payer.stage, ...payer.characters] : [];
    const card = cards.find((one) => one?.id === model.payment?.card) ?? null;
    if (!card?.number) {
        return null;
    }

    return catalogue?.[card.number]?.name ?? card.number;
}

/** Ce que le tampon règle, dit par `payment.for.kind` : jouer une carte (le défaut), activer, l'effet qui attend. */
const WHY = { activate_effect: 'ask.pay_why_activate', respond_to_effect: 'ask.pay_why_effect' };

/**
 * La Demande du tampon (ligne 3.2, séquence B2) : « Pay n DON!! », « To play X. Engaged DON!! are marked; a click
 * releases them. », puis « Confirm » (`Entrée`) et « Cancel » (`Échap`), chacun portant l'identifiant offert. `n` est
 * le dû SERVI (`payment.due.rest`, sinon `awaiting.amount`). Le coût d'un effet (E6/4.18, ligne 6.4) : « Return n
 * DON!! » quand un `DON!! −X` est dû (la question s'il n'y a rien à épuiser, sous elle sinon), « To activate X » ou
 * « For the effect of X », et « Don't pay » pour `decline_cost`.
 */
export function payAskHtml(model, t, catalogue) {
    const offers = payOffers(model.actions);
    const payment = model.payment;
    const rest = payment?.due ?? model.awaiting?.amount ?? '—';
    const back = payment?.dueReturn ?? 0;
    const name = `<b>${escapeHtml(paidName(model, catalogue) ?? payment?.card ?? '')}</b>`;
    const button = (id, key, label, kbd, ghost) => (id === null ? ''
        : `<button type="button" class="op-btn${ghost ? ' op-btn--ghost' : ''}" data-answer="${escapeHtml(id)}"`
            + ` data-key="${key}">${t.html(label)} <kbd>${t.html(kbd)}</kbd></button>`);
    const returnOnly = back > 0 && rest === 0;
    const question = returnOnly ? t.html('ask.pay_return', { n: back }) : t.html('ask.pay', { n: rest });
    const also = back > 0 && !returnOnly
        ? `<p class="op-side__why" data-pay-return>${t.html('ask.pay_return', { n: back })}</p>` : '';
    const returnWhy = back > 0 ? `<p class="op-side__why">${t.html('ask.pay_return_why')}</p>` : '';
    const decline = EFFECT_PAYMENTS.includes(payment?.kind) ? 'ask.pay_decline' : 'ask.pay_cancel';

    return `<p class="op-side__q">${question}</p>${also}`
        + `<p class="op-side__why">${t.html(WHY[payment?.kind] ?? 'ask.pay_why', { card: name })}</p>${returnWhy}`
        + '<div class="op-side__actions">'
        + button(offers.confirm, KEY_CONFIRM, 'ask.pay_confirm', 'ask.key_confirm', false)
        + button(offers.cancel, KEY_CANCEL, decline, 'ask.key_cancel', true)
        + '</div>';
}
