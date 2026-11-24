/*
 * LA GOUTTIÈRE ET LE PANNEAU DU PLATEAU ONE PIECE — one-piece E6/4.2. Logique PURE, comme `board-view.js` : un modèle
 * de plateau donne des chaînes de balisage (`getdesign-onepiece.md` §9.5, §9.7), éprouvées par
 * `tests/js/unit/session-onepiece-board.test.js`.
 *
 * La gouttière dit où en est la partie et ne demande rien : le tour, le score des Vies, les cinq phases, et pendant un
 * combat les deux noms et l'étape — sans total, la puissance courante n'étant pas servie. Le panneau porte le journal
 * VIDE (ses gabarits viennent avec la task du journal, ADR 0371), la section « En jeu » et la demande en cours, que
 * l'écran IMPRIME (`awaiting.kind`, `.agent/routing.md`) sans la traduire et sans offrir de réponse.
 */

import { PHASES } from './board-read.js';
import { PHASE_LABELS, cardHtml, escapeHtml, leaderLife } from './board-view.js';

const STEPS = { attack: 'Attack', block: 'Block', counter: 'Counter', damage: 'Damage', end: 'End of battle' };

export function seatLabel(model, position) {
    return position === model.viewer ? 'You' : 'Opponent';
}

/** Le tour : son numéro et à qui il est ; « Setup » avant le premier (`turn` 0, aucune phase). */
export function turnHtml(model) {
    if (!model.turn) {
        return '<div class="op-turn" data-turn="0">Setup<small>before turn 1</small></div>';
    }
    const who = model.activeSeat !== null ? seatLabel(model, model.activeSeat).toLowerCase() : '';
    const first = model.activeSeat !== null && model.activeSeat === model.firstPlayer ? ' · first' : '';

    return `<div class="op-turn" data-turn="${model.turn}">Turn ${model.turn}<small>${who}${first}</small></div>`;
}

export function scoreHtml(model, catalogue) {
    const row = (seat, side) => {
        const start = leaderLife(seat, catalogue);
        const last = seat.life.count === 1 ? ' is-last' : '';

        return `<div class="op-score__row${last}" data-side="${side}">`
            + `<span class="op-score__who">${side === 'me' ? 'You' : 'Opp.'}</span>`
            + `<span class="op-score__n">${seat.life.count ?? '—'}${start !== null ? `<small>/${start}</small>` : ''}`
            + '</span></div>';
    };
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const them = model.seats.find((seat) => seat.position !== model.viewer);
    if (!me || !them) {
        return '';
    }

    return '<div class="op-score" role="group" aria-label="Life">'
        + `<span class="op-score__tag" aria-hidden="true">Life</span>${row(them, 'opp')}${row(me, 'me')}</div>`;
}

/** Les cinq phases (§9.5) : celles d'avant faites, la courante allumée, et l'étape du combat au bout. */
export function phasesHtml(model) {
    const current = model.phase !== null ? PHASES.indexOf(model.phase) : -1;
    const items = PHASES.map((phase, index) => {
        if (index === current) {
            const step = model.battle?.step ? ` <span class="op-phase__step">› Battle › <b>`
                + `${escapeHtml(STEPS[model.battle.step] ?? model.battle.step)}</b></span>` : '';

            return `<li class="is-current" aria-current="step">${PHASE_LABELS[phase]}${step}</li>`;
        }

        return `<li${index < current ? ' class="is-done"' : ''}>${PHASE_LABELS[phase]}</li>`;
    });

    return `<ol class="op-phase" aria-label="Phases of the turn">${items.join('')}</ol>`;
}

/** Le combat compact : les deux cartes nommées, l'étape — aucun total, la puissance courante n'étant pas servie. */
export function clashHtml(model, catalogue) {
    if (model.battle === null) {
        return '';
    }
    const side = (id, role, kind) => {
        const card = findCard(model, id);
        const name = card?.number ? catalogue[card.number]?.name ?? card.number : '—';

        return `<div class="op-clash__side op-clash__side--${kind}"><span class="op-clash__role">${role}</span>`
            + `<span class="op-clash__name">${escapeHtml(name)}</span></div>`;
    };

    return '<div class="op-clash" role="group" aria-label="Battle in progress">'
        + side(model.battle.attacker, 'Attacker', 'atk')
        + '<div class="op-clash__vs"><span class="op-clash__sign">vs</span></div>'
        + side(model.battle.target, 'Attacked', 'def') + '</div>';
}

export function midHtml(model, catalogue) {
    return turnHtml(model) + scoreHtml(model, catalogue) + phasesHtml(model)
        + '<div class="op-mid__lane" aria-hidden="true"></div>' + clashHtml(model, catalogue);
}

/** Une carte de l'état par son identité, dans les zones en jeu des deux sièges. */
export function findCard(model, id) {
    if (!id) {
        return null;
    }
    for (const seat of model.seats) {
        for (const card of [seat.leader, seat.stage, ...seat.characters]) {
            if (card?.id === id) {
                return card;
            }
        }
    }

    return null;
}

/** Le bloc « En jeu » : la carte qui attaque pendant un combat ; hors combat, la section reste, vide. */
export function inPlayHtml(model, catalogue) {
    const card = findCard(model, model.battle?.attacker);
    if (!card) {
        return '<p class="op-side__text" data-in-play-empty>Nothing in play.</p>';
    }
    const name = catalogue[card.number]?.name ?? card.number;

    return `<div class="op-side__card">${cardHtml({ ...card, rested: false }, catalogue, { inPlay: true })}</div>`
        + `<div class="op-side__name"><strong>${escapeHtml(name)}</strong>`
        + `<span>${escapeHtml(card.number)}</span></div>`;
}

/**
 * La demande (§9.7) : la fin si elle est servie, sinon `awaiting.kind` imprimé tel quel et le siège qui répond, sinon
 * le moteur qui avance. Aucune réponse n'est offerte : ce plateau est en lecture seule.
 */
export function askHtml(model) {
    const wait = '<span class="op-wait" role="progressbar" aria-label="Waiting"></span>';
    if (model.outcome) {
        const winner = Number.isInteger(model.outcome.winner) ? seatLabel(model, model.outcome.winner) : 'Nobody';

        return '<section class="op-side__ask is-theirs" data-ask-kind="outcome" aria-label="Game over">'
            + `<p class="op-side__q">Game over.</p><p class="op-side__why">${escapeHtml(winner)} won `
            + `(${escapeHtml(model.outcome.result ?? '')}).</p></section>`;
    }
    if (model.awaiting) {
        const mine = model.awaiting.seat === model.viewer;
        const kind = escapeHtml(model.awaiting.kind ?? '');

        return `<section class="op-side__ask${mine ? '' : ' is-theirs'}" data-ask-kind="${kind}" `
            + 'aria-label="Decision in progress">'
            + `<p class="op-side__q">${mine ? 'Your decision' : 'The opponent decides'}: `
            + `<span class="op-num">${kind}</span></p>`
            + '<p class="op-side__why">Read-only board: no move is sent from this screen yet.</p>'
            + `${mine ? '' : wait}</section>`;
    }

    return '<section class="op-side__ask is-theirs" data-ask-kind="none" aria-label="Decision in progress">'
        + `<p class="op-side__q">${model.advance ? 'The game advances.' : 'Nothing is asked.'}</p>`
        + `<p class="op-side__why">Read-only board: no move is sent from this screen yet.</p>${wait}</section>`;
}

/** La phrase d'état pour les lecteurs d'écran (`.op-bd__state`, §11). */
export function stateSentence(model) {
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const them = model.seats.find((seat) => seat.position !== model.viewer);
    const turn = model.turn ? `Turn ${model.turn}, phase ${PHASE_LABELS[model.phase] ?? '—'}` : 'Setup';

    return `State ${model.sequence ?? '—'}. ${turn}. Your Life: ${me?.life.count ?? '—'} cards. `
        + `Opponent's Life: ${them?.life.count ?? '—'} cards.`;
}
