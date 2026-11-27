/*
 * LE SIXIÈME PERSONNAGE À L'ÉCRAN, sa moitié PURE — one-piece E6/4.11, E6/4.31. Éprouvée par
 * `tests/js/unit/session-onepiece-stage.test.js` et `session-onepiece-sixth.test.js`, sans DOM ;
 * `board-discard-gesture.js` la pose sur le plateau.
 *
 * Un Personnage joué sur une zone pleine est payé, puis reste en main sous la demande `discard_character`
 * (3.7.6.1, E5/4.18) : `awaiting.about` nomme la carte payée, `legalActions` offre `discard_character:{carte}` pour
 * chaque Personnage de la zone. L'écran recopie : la Demande dit quoi défausser et pour quelle carte, les Personnages
 * offerts sont marqués, un clic envoie l'identifiant servi. Aucune défausse n'est choisie ici, aucune n'est un K.O. :
 * la carte part au Trash par un simple trajet (`leave`, ligne 3.5 de l'épreuve), jamais par le tampon de la 4.9.
 *
 * ENTRE LES DEUX RANGS (E6/4.31, ADR 0429) : la carte payée est montrée dans le panneau « En jeu », de face, aux DEUX
 * joueurs — la projection la sert à l'adversaire par son identité, et lui sert la demande sous `awaiting` (E5/4.31,
 * ADR 0451) — et elle quitte la main à l'écran. `waitingShown()` la lit dans la main servie du siège interrogé ;
 * l'état, lui, la tient toujours en main : c'est un affichage, aucun mouvement n'est inventé.
 */

import { cardHtml, escapeHtml } from './board-view.js';

export const DISCARD_CHARACTER = 'discard_character';

/** Les Personnages que le serveur offre de défausser : identité → identifiant de l'action à envoyer. */
export function discardOffers(actions) {
    return new Map((actions ?? [])
        .filter((action) => action.kind === DISCARD_CHARACTER && action.designates?.length === 1)
        .map((action) => [action.designates[0], action.id]));
}

/** La carte payée que la demande garde en main (`awaiting.about`), `null` si elle n'est pas nommée. */
export function waitingCard(model) {
    return model?.awaiting?.kind === DISCARD_CHARACTER ? model.awaiting.about?.[0] ?? null : null;
}

/**
 * La carte payée telle que le panneau la montre : `{seat, card, at}` — le siège interrogé, la carte servie de sa main
 * (`{id, number, …}`) et son rang dans cette main —, `null` hors de la demande, ou quand la main servie ne la montre
 * pas par son numéro (une défausse demandée pendant un effet reste privée, ADR 0451 point 7).
 */
export function waitingShown(model) {
    const id = waitingCard(model);
    const seat = id === null ? null : (model.seats ?? []).find((one) => one.position === model.awaiting.seat);
    const cards = seat?.hand.cards ?? [];
    const at = cards.findIndex((card) => card?.id === id && card.number);

    return at < 0 ? null : { seat: seat.position, card: cards[at], at };
}

/**
 * Un siège tel que sa main se DESSINE : sans la carte que le panneau montre (E6/4.31, livrable 1). Le compte dessiné
 * la suit ; l'état servi n'est pas touché.
 */
export function handShown(seat, model) {
    const shown = waitingShown(model);
    if (!seat || !shown || shown.seat !== seat.position) {
        return seat;
    }
    const cards = seat.hand.cards.filter((card) => card?.id !== shown.card.id);

    return { ...seat, hand: { ...seat.hand, cards, count: Math.max(0, (seat.hand.count ?? cards.length + 1) - 1) } };
}

/** Le nom imprimé de la carte payée ; son numéro à défaut, son identité sinon. */
function waitingName(model, catalogue) {
    const shown = waitingShown(model);
    if (!shown) {
        return waitingCard(model) ?? '';
    }

    return catalogue?.[shown.card.number]?.name ?? shown.card.number;
}

/**
 * La Demande « Trash a Character » (ligne 3.5) : la carte payée nommée, la consigne de défausser AVANT de la poser.
 * Aucun bouton : la règle oblige à défausser (3.7.6.1.1), et le serveur n'offre aucun refus.
 */
export function discardAskHtml(model, t, catalogue) {
    const name = `<b>${escapeHtml(waitingName(model, catalogue))}</b>`;

    return `<p class="op-side__q">${t.html('ask.discard')}</p>`
        + `<p class="op-side__why">${t.html('ask.discard_why', { card: name })}</p>`;
}

/** La même demande, chez l'adversaire du siège interrogé : il attend cette défausse (E6/4.31, livrable 2). */
export function discardTheirsHtml(model, t, catalogue) {
    const name = `<b>${escapeHtml(waitingName(model, catalogue))}</b>`;

    return `<p class="op-side__q">${t.html('ask.opponent_waits')}</p>`
        + `<p class="op-side__why">${t.html('ask.opponent_discard_why', { card: name })}</p>`;
}

/**
 * Le panneau « En jeu » pendant la demande (E6/4.31) : la carte payée de face, son nom, ce qu'elle attend — pour le
 * siège interrogé ou pour son adversaire. `data-in-play-discard` dit lequel des deux la regarde.
 */
export function discardInPlayHtml(model, catalogue, t) {
    const shown = waitingShown(model);
    if (!shown) {
        return '';
    }
    const mine = shown.seat === model.viewer;
    const card = cardHtml({ ...shown.card, rested: false }, catalogue, t, { inPlay: true });
    const name = catalogue?.[shown.card.number]?.name ?? shown.card.number;

    return `<div class="op-side__card" data-in-play-discard="${mine ? 'mine' : 'theirs'}">${card}</div>`
        + `<div class="op-side__name"><strong>${escapeHtml(name)}</strong>`
        + `<span>${escapeHtml(shown.card.number)}</span></div>`
        + `<p class="op-side__text">${t.html(mine ? 'in_play.discard_mine' : 'in_play.discard_theirs')}</p>`;
}
