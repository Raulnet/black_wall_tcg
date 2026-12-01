/*
 * LA GOUTTIÈRE ET LE PANNEAU DU PLATEAU ONE PIECE — one-piece E6/4.2. Logique PURE, comme `board-view.js` : un modèle
 * de plateau donne des chaînes de balisage (`getdesign-onepiece.md` §9.5, §9.7), éprouvées par
 * `tests/js/unit/session-onepiece-board.test.js`.
 *
 * La gouttière dit où en est la partie et ne demande rien : le tour, le score des Vies, les cinq phases, et pendant un
 * combat les deux noms et l'étape — sans total, la puissance courante n'étant pas servie. Le panneau porte le journal
 * léger que le serveur sert (`projection.journal`, ADR 0371, E6/4.3), la section « En jeu » et la demande en cours :
 * les deux questions de la mise en place ont leur texte et leurs réponses (E6/4.3), toute autre est IMPRIMÉE
 * (`awaiting.kind`, `.agent/routing.md`) sans être traduite ni offrir de réponse.
 * Ses textes viennent du catalogue de la langue rendue (`t`, `board-text.js`, ADR 0370) : aucun n'est écrit ici.
 */

import { PHASES } from './board-read.js';
import { cardHtml, escapeHtml, leaderLife, phaseLabel } from './board-view.js';
import { payAskHtml } from './board-pay.js';
import { aheadHtml } from './board-engage.js';
import { activateHtml } from './board-activate.js';
import { battleShown, blockAskHtml, counterAskHtml } from './board-battle.js';
import { targetAskHtml } from './board-attack.js';
import { discardAskHtml, discardInPlayHtml, discardTheirsHtml, waitingShown } from './board-discard.js';
import { triggerAskHtml, triggerCard, triggerInPlayHtml } from './board-trigger.js';
import { endShape } from './board-end.js';
import { effectInPlayHtml } from './board-effect.js';
import { negatedOf } from './board-values.js';
import { CHOICE, TARGET, requestAskHtml, requestOf, sourceName } from './board-request.js';
import { ORDER, lookAskHtml, lookOf } from './board-look.js';
import { idleHtml, keepPlayingHtml } from './board-idle.js';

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
            // Les tours passés de ce siège, près de son nom (E6/4.38, ADR 0472) : rien tant que le compte n'a pas commencé.
            + idleHtml(model, seat.position, t)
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
            const step = battleShown(model) && model.battle.step ? ` <span class="op-phase__step">`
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
    if (!battleShown(model)) {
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

/**
 * Le bloc « En jeu » : la carte d'un `[Déclenchement]` d'abord (E6/4.20) — révélée hors de toute zone, à tous, ou
 * montrée au seul joueur que sa demande `trigger` interroge (ADR 0420) —, puis la carte payée d'un sixième Personnage
 * pendant la demande `discard_character`, aux deux joueurs (E6/4.31, ADR 0429), puis la carte de l'effet en cours
 * avec son texte imprimé (E6/4.12.1, `effectInPlayHtml()`), sinon la carte qui attaque pendant un combat ; hors
 * combat, la section reste, vide.
 */
export function inPlayHtml(model, catalogue, t) {
    const revealed = (model.outside ?? []).find((one) => one.number) ?? null;
    const asked = revealed ? null : triggerCard(model);
    if (revealed || asked) {
        return triggerInPlayHtml(revealed ?? asked, catalogue, t, asked !== null);
    }
    if (waitingShown(model)) {
        return discardInPlayHtml(model, catalogue, t);
    }
    const effect = effectInPlayHtml(model, findCard(model, model.effects?.current?.card), catalogue,
        (shown) => cardHtml(shown, catalogue, t, { inPlay: true }),
        negatedOf(model, model.effects?.current?.card ?? null));
    if (effect) {
        return effect;
    }
    const card = battleShown(model) ? findCard(model, model.battle.attacker) : null;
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
 * La demande (§9.7) : la fin si elle est servie ; sinon la question posée au joueur — les deux de la mise en place
 * (E6/4.3) et la demande `main` (E6/4.5) ont leur texte, toute autre imprime `awaiting.kind` tel quel — ; la demande
 * `main` de l'adversaire dit que c'est son tour — et, la demande adverse n'étant pas servie au joueur, tout rang
 * du tour de l'adversaire le dit aussi, depuis le siège actif et la phase, qui sont publics ; sinon l'adversaire qui décide, ou le
 * moteur qui avance. Le tampon de paiement du joueur (`pay`, E6/4.7) a sa Demande (`board-pay.js`), qui nomme la carte
 * payée par le catalogue (`options.catalogue`) ; les deux demandes du joueur attaqué (`block`, `counter`, E6/4.8) ont
 * les leurs (`board-battle.js`). `options.live` dit que l'écran joue la partie (`board-play.js`) : la phrase « lecture seule »
 * n'est alors plus vraie et n'est pas écrite. `options.deciding` dit que le pas en cours est une décision adverse.
 * Les réponses offertes portent l'identifiant que l'écran enverra (`data-answer`), composé depuis `awaiting.kind`
 * (`ANSWERS`) : aucune légalité n'est calculée ici, le serveur vérifie.
 */
export function askHtml(model, t, options = {}) {
    const wait = `<span class="op-wait" role="progressbar" aria-label="${t.html('ask.waiting')}"></span>`;
    const readOnly = options.live ? '' : `<p class="op-side__why">${t.html('ask.read_only')}</p>`;
    if (model.outcome) {
        const over = ` aria-label="${t.html('ask.over_aria')}"`;

        return `<section class="op-side__ask is-theirs" data-ask-kind="outcome"${over}>`
            + `<p class="op-side__q">${t.html('ask.over')}</p><p class="op-side__why">`
            + `${endShape(model.outcome, model.viewer, t, model.seats.map((seat) => seat.position))?.why ?? ''}`
            + '</p></section>';
    }
    const aria = ` aria-label="${t.html('ask.aria')}"`;
    if (model.awaiting) {
        const mine = model.awaiting.seat === model.viewer;
        const kind = escapeHtml(model.awaiting.kind ?? '');
        // Une demande d'effet que l'écran ne sait poser ni au panneau (E6/4.16) ni en fenêtre (E6/4.17) reste imprimée.
        const posed = ![TARGET, CHOICE, ORDER].includes(model.awaiting.kind) || requestOf(model) !== null
            || lookOf(model) !== null;
        if (mine && options.live && posed && Object.hasOwn(QUESTIONS, model.awaiting.kind)) {
            return `<section class="op-side__ask" data-ask-kind="${kind}"${aria}>`
                + QUESTIONS[model.awaiting.kind](t, model.actions ?? [], model, options.catalogue ?? {})
                + '</section>';
        }
        if (!mine && Object.hasOwn(THEIRS, model.awaiting.kind)) {
            return `<section class="op-side__ask is-theirs" data-ask-kind="${kind}"${aria}>`
                + THEIRS[model.awaiting.kind](t, model, options.catalogue ?? {}) + `${readOnly}${wait}</section>`;
        }
        const question = t.html(mine ? 'ask.mine' : 'ask.theirs', { kind: `<span class="op-num">${kind}</span>` });

        return `<section class="op-side__ask${mine ? '' : ' is-theirs'}" data-ask-kind="${kind}"${aria}>`
            + `<p class="op-side__q">${question}</p>${readOnly}${mine ? '' : wait}</section>`;
    }
    if (model.turn && model.activeSeat !== null && model.activeSeat !== model.viewer) {
        // Le tour de l'adversaire (E6/4.5) : sa demande n'est pas servie à ce siège (`pending`, 10.1.5.2) ; ce qui
        // est public, le siège actif et la phase, suffit à dire qu'il joue.
        let why = options.deciding ? 'ask.opponent_decides' : null;
        why = why ?? (model.phase === 'main' ? 'ask.main_why' : null);

        return `<section class="op-side__ask is-theirs" data-ask-kind="${options.deciding ? 'opponent' : 'theirs'}"`
            + `${aria}><p class="op-side__q">${t.html('ask.opponent_turn')}</p>`
            + `${why ? `<p class="op-side__why">${t.html(why)}</p>` : ''}${readOnly}${wait}</section>`;
    }
    if (options.deciding) {
        return `<section class="op-side__ask is-theirs" data-ask-kind="opponent"${aria}>`
            + `<p class="op-side__q">${t.html('ask.opponent_decides')}</p>${wait}</section>`;
    }

    return `<section class="op-side__ask is-theirs" data-ask-kind="none"${aria}>`
        + `<p class="op-side__q">${t.html(model.advance ? 'ask.advances' : 'ask.nothing')}</p>`
        + `${readOnly}${wait}</section>`;
}

/**
 * Les deux questions de la mise en place que l'écran sait poser, et l'identifiant de chaque réponse (E5/4.4,
 * `ActionKind`) : « premier ou second » se répond dans la Demande, le mulligan dans la fenêtre `OpLook`
 * (`board-play.js`), la Demande ne portant que sa question.
 */
export const ANSWERS = {
    first_or_second: { first: 'play_first', second: 'play_second' },
    mulligan: { keep: 'keep_hand', redraw: 'redraw_hand' },
};

const QUESTIONS = {
    first_or_second: (t) => `<p class="op-side__q">${t.html('ask.first_or_second')}</p>`
        + `<p class="op-side__why">${t.html('ask.first_or_second_why')}</p><div class="op-side__actions">`
        + `<button type="button" class="op-btn" data-answer="${ANSWERS.first_or_second.first}" data-key="1">`
        + `${t.html('ask.play_first')} <kbd>1</kbd></button>`
        + `<button type="button" class="op-btn op-btn--ghost" data-answer="${ANSWERS.first_or_second.second}"`
        + ` data-key="2">${t.html('ask.play_second')} <kbd>2</kbd></button></div>`,
    mulligan: (t) => `<p class="op-side__q">${t.html('ask.mulligan')}</p>`
        + `<p class="op-side__why">${t.html('ask.mulligan_why')}</p>`,
    // Les DON!! inclinées d'avance, comptées (E6/4.29, `board-engage.js`) : rien sans elles.
    // Les activations offertes, un bouton chacune (E6/4.18, `board-activate.js`), avant « End turn » ; gardés à côté
    // du menu de la carte tant que le toucher n'atteint pas celui d'un attaquant (E6/4.18.1, écart 1).
    main: (t, actions, model, catalogue) => `<p class="op-side__q">${t.html('ask.main')}</p>`
        + `<p class="op-side__why">${t.html('ask.main_why')}</p>${aheadHtml(model, t)}`
        + `${activateHtml(model, t, catalogue)}${endTurnHtml(t, actions)}`,
    pay: (t, actions, model, catalogue) => payAskHtml(model, t, catalogue),
    block: (t, actions, model, catalogue) => blockAskHtml(model, t, catalogue),
    counter: (t, actions, model, catalogue) => counterAskHtml(model, t, catalogue, aheadHtml(model, t)),
    attack_target: (t, actions, model, catalogue) => targetAskHtml(model, t, catalogue),
    // Le sixième Personnage (E6/4.11, `board-discard.js`) : quoi défausser, et pour quelle carte.
    discard_character: (t, actions, model, catalogue) => discardAskHtml(model, t, catalogue),
    // La carte de Vie à `[Déclenchement]` (E6/4.20, `board-trigger.js`) : l'activer, ou la garder en main.
    trigger: (t, actions, model, catalogue) => triggerAskHtml(model, t, catalogue),
    // Les demandes d'effet (E6/4.16, `board-request.js`) : cibler, ne rien choisir, oui ou non, une option.
    target: (t, actions, model, catalogue) => requestAskHtml(model, t, catalogue)
        ?? lookAskHtml(model, t, sourceName(model, catalogue)),
    choice: (t, actions, model, catalogue) => requestAskHtml(model, t, catalogue),
    // Regarder, ranger, l'ordre de ses effets (E6/4.17, `board-look.js`) : la question ici, la réponse en fenêtre.
    order: (t, actions, model, catalogue) => lookAskHtml(model, t, sourceName(model, catalogue)),
};

/**
 * La demande `main` (E6/4.5) : sa seule réponse posée est « End turn », touche `F` — le bouton porte l'identifiant que
 * le serveur offre (`legalActions`, genre `end_main_phase`) et n'est pas rendu s'il n'est pas offert. Les autres
 * réponses de la phase Principale (jouer, donner, activer, attaquer) viennent avec leurs fiches.
 */
function endTurnHtml(t, actions) {
    const offered = actions.find((action) => action.kind === END_TURN);
    if (!offered) {
        return '';
    }
    const key = t.html('ask.key_end_turn');

    // « Je continue » à côté (E6/4.38, ADR 0472) : un autre bouton, un autre identifiant servi — jamais la fin du tour.
    return `<div class="op-side__actions">${keepPlayingHtml(actions, t)}`
        + `<button type="button" class="op-btn op-btn--ghost"`
        + ` data-answer="${escapeHtml(offered.id)}" data-key="${key.toLowerCase()}">${t.html('ask.end_turn')}`
        + ` <kbd>${key}</kbd></button></div>`;
}

/** Le genre de l'action qui finit la phase Principale, tel que le serveur le sert (`ActionKind`, E5/4.9). */
export const END_TURN = 'end_main_phase';

/** Ce que la Demande dit d'une question posée à l'adversaire, quand l'écran sait la nommer. */
const THEIRS = {
    main: (t) => `<p class="op-side__q">${t.html('ask.opponent_turn')}</p>`
        + `<p class="op-side__why">${t.html('ask.main_why')}</p>`,
    // Ligne 6.9 : « en attente de l'adversaire », la barre `.op-wait` (E6/4.8 ; l'attaque du joueur vient à la 4.10).
    block: (t) => `<p class="op-side__q">${t.html('ask.opponent_waits')}</p>`
        + `<p class="op-side__why">${t.html('ask.opponent_block_why')}</p>`,
    counter: (t) => `<p class="op-side__q">${t.html('ask.opponent_waits')}</p>`
        + `<p class="op-side__why">${t.html('ask.opponent_counter_why')}</p>`,
    // Le sixième Personnage de l'adversaire (E6/4.31) : la demande lui est servie (E5/4.31), sa carte est au panneau.
    discard_character: (t, model, catalogue) => discardTheirsHtml(model, t, catalogue),
};

/**
 * Une ligne du journal léger (`.op-log`, §9.7), option A de la fiche E6/4.3 : « tour · phrase ». La colonne « qui »
 * de l'épreuve reste vide, la phrase portant déjà son sujet ; le tour est `—` pendant la mise en place. La phrase est
 * celle que le serveur a traduite, imprimée telle quelle ; un genre sans gabarit imprime sa clef.
 */
export function logLine(line, t) {
    return {
        turn: line.turn ? t.html('log.turn', { turn: line.turn }) : '—',
        what: escapeHtml(line.text ?? line.key),
    };
}

/** Une ligne du journal en balisage, celle que `OpAnim.log` écrit aussi : tour, « qui » vide, phrase. */
export function logItemHtml(line, t) {
    const { turn, what } = logLine(line, t);

    return `<span class="op-log__turn">${turn}</span><span class="op-log__who"></span>`
        + `<span class="op-log__what">${what}</span>`;
}

/**
 * Le journal entier, le plus récent en bas (E6/4.6.2). Le trait de nouveau tour (`op-log__newturn`) est posé par la
 * règle même d'`OpAnim.log` : une ligne dont le tour écrit diffère de celui de la ligne d'avant, jamais la première —
 * si bien que le rendu direct et le lecteur de pas posent les mêmes traits.
 */
export function logHtml(model, t) {
    let previous = null;

    return (model.journal ?? []).map((line) => {
        const { turn } = logLine(line, t);
        const fresh = previous !== null && previous !== turn;
        previous = turn;

        return `<li${fresh ? ' class="op-log__newturn"' : ''}>${logItemHtml(line, t)}</li>`;
    }).join('');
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
