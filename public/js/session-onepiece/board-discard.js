/*
 * LE SIXIÈME PERSONNAGE À L'ÉCRAN, sa moitié PURE — one-piece E6/4.11. Éprouvée par
 * `tests/js/unit/session-onepiece-stage.test.js`, sans DOM ; `board-discard-gesture.js` la pose sur le plateau.
 *
 * Un Personnage joué sur une zone pleine est payé, puis reste en main sous la demande `discard_character`
 * (3.7.6.1, E5/4.18) : `awaiting.about` nomme la carte payée, `legalActions` offre `discard_character:{carte}` pour
 * chaque Personnage de la zone. L'écran recopie : la Demande dit quoi défausser et pour quelle carte, les Personnages
 * offerts sont marqués, un clic envoie l'identifiant servi. Aucune défausse n'est choisie ici, aucune n'est un K.O. :
 * la carte part au Trash par un simple trajet (`leave`, ligne 3.5 de l'épreuve), jamais par le tampon de la 4.9.
 */

import { escapeHtml } from './board-view.js';

export const DISCARD_CHARACTER = 'discard_character';

/** Les Personnages que le serveur offre de défausser : identité → identifiant de l'action à envoyer. */
export function discardOffers(actions) {
    return new Map((actions ?? [])
        .filter((action) => action.kind === DISCARD_CHARACTER && action.designates?.length === 1)
        .map((action) => [action.designates[0], action.id]));
}

/** La carte payée que la demande garde en main (`awaiting.about`), `null` si elle n'est pas nommée. */
export function waitingCard(model) {
    return model.awaiting?.kind === DISCARD_CHARACTER ? model.awaiting.about?.[0] ?? null : null;
}

/** Le nom imprimé de la carte payée, lu dans la main du joueur ; son numéro à défaut, son identité sinon. */
function waitingName(model, catalogue) {
    const id = waitingCard(model);
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const card = me?.hand.cards.find((one) => one.id === id) ?? null;
    if (!card?.number) {
        return id ?? '';
    }

    return catalogue?.[card.number]?.name ?? card.number;
}

/**
 * La Demande « Trash a Character » (ligne 3.5) : la carte payée nommée, la consigne. Aucun bouton : la règle oblige à
 * défausser (3.7.6.1.1), et le serveur n'offre aucun refus.
 */
export function discardAskHtml(model, t, catalogue) {
    const name = `<b>${escapeHtml(waitingName(model, catalogue))}</b>`;

    return `<p class="op-side__q">${t.html('ask.discard')}</p>`
        + `<p class="op-side__why">${t.html('ask.discard_why', { card: name })}</p>`;
}
