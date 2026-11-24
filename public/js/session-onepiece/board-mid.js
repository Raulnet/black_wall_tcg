/*
 * LA GOUTTIÈRE ET LE PANNEAU DU PLATEAU ONE PIECE — one-piece E6/4.2. Logique PURE, comme `board-view.js` : un modèle
 * de plateau donne des chaînes de balisage (`getdesign-onepiece.md` §9.5, §9.7), éprouvées par
 * `tests/js/unit/session-onepiece-board.test.js`.
 *
 * La gouttière dit où en est la partie et ne demande rien : le tour, le score des Vies, les cinq phases, et pendant un
 * combat les deux noms et l'étape — sans total, la puissance courante n'étant pas servie. Le panneau porte le journal
 * VIDE (ses gabarits viennent avec la task du journal, ADR 0371), la section « En jeu » et la demande en cours, que
 * l'écran IMPRIME (`awaiting.kind`, `.agent/routing.md`) sans la traduire et sans offrir de réponse.
 * Ses textes viennent du catalogue de la langue rendue (`t`, `board-text.js`, ADR 0370) : aucun n'est écrit ici.
 */

import { PHASES } from './board-read.js';
import { cardHtml, escapeHtml, leaderLife, phaseLabel } from './board-view.js';

const STEPS = ['attack', 'block', 'counter', 'damage', 'end'];

/** Le tour : son numéro et à qui il est ; la mise en place avant le premier (`turn` 0, aucune phase). */
export function turnHtml(model, t) {
    if (!model.turn) {
        return `<div class="op-turn" data-turn="0">${t.html('turn.setup')}`
            + `<small>${t.html('turn.setup_hint')}</small></div>`;
    }
    let who = '';
    if (model.activeSeat !== null) {
        const first = model.activeSeat === model.firstPlayer ? '_first' : '';
        who = t.html(`turn.${model.activeSeat === model.viewer ? 'mine' : 'theirs'}${first}`);
    }

    return `<div class="op-turn" data-turn="${model.turn}">${t.html('turn.number', { turn: model.turn })}`
        + `<small>${who}</small></div>`;
}

export function scoreHtml(model, catalogue, t) {
    const row = (seat, side) => {
        const start = leaderLife(seat, catalogue);
        const last = seat.life.count === 1 ? ' is-last' : '';

        return `<div class="op-score__row${last}" data-side="${side}">`
            + `<span class="op-score__who">${t.html(side === 'me' ? 'seat.mine' : 'score.theirs')}</span>`
            + `<span class="op-score__n">${seat.life.count ?? '—'}${start !== null ? `<small>/${start}</small>` : ''}`
            + '</span></div>';
    };
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const them = model.seats.find((seat) => seat.position !== model.viewer);
    if (!me || !them) {
        return '';
    }

    const life = t.html('zone.life');

    return `<div class="op-score" role="group" aria-label="${life}">`
        + `<span class="op-score__tag" aria-hidden="true">${life}</span>${row(them, 'opp')}${row(me, 'me')}</div>`;
}

/** Les cinq phases (§9.5) : celles d'avant faites, la courante allumée, et l'étape du combat au bout. */
export function phasesHtml(model, t) {
    const current = model.phase !== null ? PHASES.indexOf(model.phase) : -1;
    const items = PHASES.map((phase, index) => {
        const label = escapeHtml(phaseLabel(phase, t));
        if (index === current) {
            const step = model.battle?.step ? ` <span class="op-phase__step">`
                + `${t.html('phase.battle_step', { step: `<b>${stepLabel(model.battle.step, t)}</b>` })}</span>` : '';

            return `<li class="is-current" aria-current="step">${label}${step}</li>`;
        }

        return `<li${index < current ? ' class="is-done"' : ''}>${label}</li>`;
    });

    return `<ol class="op-phase" aria-label="${t.html('phase.aria')}">${items.join('')}</ol>`;
}

/** L'étape du combat, en balisage : traduite si elle est connue, sinon imprimée telle que servie. */
function stepLabel(step, t) {
    return STEPS.includes(step) ? t.html(`step.${step}`) : escapeHtml(step);
}

/** Le combat compact : les deux cartes nommées, l'étape — aucun total, la puissance courante n'étant pas servie. */
export function clashHtml(model, catalogue, t) {
    if (model.battle === null) {
        return '';
    }
    const side = (id, role, kind) => {
        const card = findCard(model, id);
        const name = card?.number ? catalogue[card.number]?.name ?? card.number : '—';

        return `<div class="op-clash__side op-clash__side--${kind}">`
            + `<span class="op-clash__role">${t.html(role)}</span>`
            + `<span class="op-clash__name">${escapeHtml(name)}</span></div>`;
    };

    return `<div class="op-clash" role="group" aria-label="${t.html('clash.aria')}">`
        + side(model.battle.attacker, 'clash.attacker', 'atk')
        + `<div class="op-clash__vs"><span class="op-clash__sign">${t.html('clash.vs')}</span></div>`
        + side(model.battle.target, 'clash.attacked', 'def') + '</div>';
}

export function midHtml(model, catalogue, t) {
    return turnHtml(model, t) + scoreHtml(model, catalogue, t) + phasesHtml(model, t)
        + '<div class="op-mid__lane" aria-hidden="true"></div>' + clashHtml(model, catalogue, t);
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
export function inPlayHtml(model, catalogue, t) {
    const card = findCard(model, model.battle?.attacker);
    if (!card) {
        return `<p class="op-side__text" data-in-play-empty>${t.html('in_play.empty')}</p>`;
    }
    const name = catalogue[card.number]?.name ?? card.number;
    const shown = cardHtml({ ...card, rested: false }, catalogue, t, { inPlay: true });

    return `<div class="op-side__card">${shown}</div>`
        + `<div class="op-side__name"><strong>${escapeHtml(name)}</strong>`
        + `<span>${escapeHtml(card.number)}</span></div>`;
}

/**
 * La demande (§9.7) : la fin si elle est servie, sinon `awaiting.kind` imprimé tel quel et le siège qui répond, sinon
 * le moteur qui avance. Aucune réponse n'est offerte : ce plateau est en lecture seule.
 */
export function askHtml(model, t) {
    const wait = `<span class="op-wait" role="progressbar" aria-label="${t.html('ask.waiting')}"></span>`;
    const readOnly = `<p class="op-side__why">${t.html('ask.read_only')}</p>`;
    if (model.outcome) {
        const over = ` aria-label="${t.html('ask.over_aria')}"`;

        return `<section class="op-side__ask is-theirs" data-ask-kind="outcome"${over}>`
            + `<p class="op-side__q">${t.html('ask.over')}</p><p class="op-side__why">`
            + `${t.html(wonKey(model), { result: escapeHtml(model.outcome.result ?? '') })}</p></section>`;
    }
    const aria = ` aria-label="${t.html('ask.aria')}"`;
    if (model.awaiting) {
        const mine = model.awaiting.seat === model.viewer;
        const kind = escapeHtml(model.awaiting.kind ?? '');
        const question = t.html(mine ? 'ask.mine' : 'ask.theirs', { kind: `<span class="op-num">${kind}</span>` });

        return `<section class="op-side__ask${mine ? '' : ' is-theirs'}" data-ask-kind="${kind}"${aria}>`
            + `<p class="op-side__q">${question}</p>${readOnly}${mine ? '' : wait}</section>`;
    }

    return `<section class="op-side__ask is-theirs" data-ask-kind="none"${aria}>`
        + `<p class="op-side__q">${t.html(model.advance ? 'ask.advances' : 'ask.nothing')}</p>`
        + `${readOnly}${wait}</section>`;
}

/** Qui a gagné, pour celui qui regarde : trois phrases entières, jamais un sujet collé à un verbe. */
function wonKey(model) {
    const winner = model.outcome.winner;
    if (!Number.isInteger(winner)) {
        return 'ask.won_nobody';
    }

    return winner === model.viewer ? 'ask.won_mine' : 'ask.won_theirs';
}

/** La phrase d'état pour les lecteurs d'écran (`.op-bd__state`, §11), en texte. */
export function stateSentence(model, t) {
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const them = model.seats.find((seat) => seat.position !== model.viewer);
    const phase = PHASES.includes(model.phase) ? phaseLabel(model.phase, t) : '—';
    const turn = model.turn ? t.text('state.turn', { turn: model.turn, phase }) : t.text('turn.setup');

    return t.text('state.sentence', {
        sequence: model.sequence ?? '—', turn, mine: me?.life.count ?? '—', theirs: them?.life.count ?? '—',
    });
}
