/*
 * CHOISIR UN NOMBRE — cyberpunk E9/5.34 (lignes 6.5 et 6.10 de `cp-board-actions-animations.md`, séquences B11, B8,
 * B15 ; ADR 0841 : l'ajustement d'un Gig passe par une fenêtre « − », « + », « OK », « Annuler » ; ADR 0843 : « Annuler »
 * envoie 0 et s'éteint quand 0 n'est pas offert ; ADR 0845 : aucune touche neuve). La fenêtre d'ajustement de la fiche
 * 3.5 (`.ca-adjust` de `cp-anim.css`), rendue dans la fenêtre des déclenchements (`board-trigger.js`, son interface en
 * tête) et déclarée sous `choose_number` dans `board-trigger-kinds.js`. Logique PURE, sans DOM.
 *
 * Il ne rend la demande que si elle porte sur UN Gig : la demande sert les dés déjà choisis pour l'instruction dont
 * elle demande le nombre (`awaiting.effect.dice`, `CyberpunkAwaiting`), et ce dé est dans le Gig area d'un siège ;
 * sinon il rend `null` et la forme générique reste (« draw up to N » : aucun dé, une entrée par nombre offert).
 *
 * Ce que le moteur sert : UNE offre `choose_number` par nombre, l'écart signé (`n1`, `n-1`), puis `n0` quand l'effet
 * dit « up to ». La fenêtre montre le Gig tel que le plateau le peint, sa forme, son Gig area et sa valeur servie, puis
 * UN nombre offert à la fois entre « − » et « + », qui parcourent les nombres offerts dans leur ordre (le plus bas à
 * gauche) : rien d'autre n'est atteignable. « OK » envoie l'offre du nombre montré ; « Annuler » envoie `n0`, éteint
 * quand `n0` n'est pas servi.
 *
 * L'ARRIVÉE (cyberpunk E9/5.34.1, ADR 0853) : la demande sert, par désignation d'offre, la valeur du dé et le Street
 * Cred de son siège une fois ce nombre choisi (`awaiting.effect.arrivals`, `CyberpunkGigArrivals`) ; la ligne « Valeur »
 * écrit alors « départ → arrivée », puis l'écart et ce Street Cred, comme le kit. Sans arrivée servie pour l'offre
 * montrée, elle garde l'écart seul : l'écran n'ajoute jamais un écart à une valeur.
 *
 * Le nombre montré au départ est 0 quand il est offert (rien ne bouge tant qu'on ne touche à rien), sinon la première
 * offre servie. `ctx.number` (`{sequence, id}`, posé par `board.js` quand « − » ou « + » est pressé) le remplace, au
 * rang où il a été posé seulement.
 */

import { escape, plain, say } from './board-html.js';
import { gigHtml } from './board-gigs.js';
import { sideOf } from './board-read.js';
import { gigOf } from './board-trigger-gigs.js';

/** Le nombre signé qu'une offre `choose_number` désigne (`n-1` → -1), ou `null`. */
export function numberOf(offer) {
    const match = /^n(-?\d+)$/.exec(offer?.designates?.[0] ?? '');

    return offer?.kind === 'choose_number' && match ? Number(match[1]) : null;
}

/** Les offres, du nombre le plus bas au plus haut : le parcours de « − » et « + ». */
function stepsOf(question) {
    return question.offers.map((offer) => ({ offer, n: numberOf(offer) })).sort((a, b) => a.n - b.n);
}

/** Le Gig dont la demande demande le nombre, ou `null` quand elle ne porte pas sur un Gig. */
function adjustOf(question, ctx) {
    if (question.kind !== 'choose_number' || question.offers.length === 0
        || question.offers.some((offer) => numberOf(offer) === null)) {
        return null;
    }
    const dice = ctx.model.awaiting?.effect?.dice;
    if (!Array.isArray(dice) || dice.length !== 1) {
        return null;
    }

    return gigOf(ctx.model, dice[0]);
}

/** L'offre montrée : celle que `ctx.number` pose à ce rang, sinon 0, sinon la première servie. */
function shownOf(question, ctx) {
    const posed = ctx.number?.sequence === ctx.model.sequence
        ? question.offers.find((offer) => offer.id === ctx.number.id) : null;

    return posed ?? question.offers.find((offer) => numberOf(offer) === 0) ?? question.offers[0];
}

/**
 * L'offre que « − » (`dir` -1) ou « + » (`dir` 1) montre après `shown`, ou `null` à la borne ; `null` aussi quand la
 * demande n'est pas l'ajustement d'un Gig.
 */
export function numberStep(question, ctx, dir) {
    if (!question || adjustOf(question, ctx) === null) {
        return null;
    }
    const steps = stepsOf(question);
    const at = steps.findIndex((one) => one.offer.id === shownOf(question, ctx).id);

    return steps[at + dir]?.offer ?? null;
}

/** Un nombre signé en mots : « +1 », « −1 », « 0 ». */
function signed(t, n) {
    if (n === 0) {
        return plain(t, 'number.zero');
    }

    return plain(t, n > 0 ? 'number.plus_n' : 'number.minus_n', { n: Math.abs(n) });
}

function stepButton(question, ctx, dir) {
    const off = numberStep(question, ctx, dir) === null ? ' disabled' : '';
    const label = say(ctx.t, dir < 0 ? 'number.minus' : 'number.plus');

    return `<button type="button" class="cp-btn" data-adjust-step="${dir}" aria-label="${label}"${off}>`
        + `${dir < 0 ? '−' : '+'}</button>`;
}

function rowHtml(ctx, key, inner) {
    return `<div class="cp-modal__row"><span>${say(ctx.t, key)}</span>${inner}</div>`;
}

/** Ce que la ligne « Valeur » écrit de l'offre montrée : l'arrivée servie, sinon l'écart seul. */
function valueHtml(t, shown, found, arrivals) {
    const gap = escape(signed(t, numberOf(shown)));
    const arrival = arrivals?.[shown.designates?.[0]];
    if (!Number.isInteger(arrival?.value)) {
        return `<b>${gap}</b>`;
    }
    const cred = arrival.streetCred ?? plain(t, 'cred.null');

    return `${escape(found.die.value)} ${say(t, 'number.to')} <b>${escape(arrival.value)}</b>`
        + ` <small>${gap} · ${say(t, 'number.cred', { c: cred })}</small>`;
}

/** Les rangées Gig, Valeur et Offert, puis le pied « Annuler » · « OK ». */
function adjustHtml(question, ctx, found) {
    const t = ctx.t;
    const shown = shownOf(question, ctx);
    const zero = question.offers.find((offer) => numberOf(offer) === 0) ?? null;
    const from = say(t, 'number.from', { d: found.die.shape ?? '', v: found.die.value ?? '',
        area: plain(t, `target.gig_where_${sideOf(ctx.model, found.seat.seat)}`) });
    const gig = `<div class="ca-adjust__gig">${gigHtml(found.die, ctx.model, t, false)}<span>${from}</span></div>`;
    const value = valueHtml(t, shown, found, ctx.model.awaiting?.effect?.arrivals);
    const to = `<output class="ca-adjust__to" aria-live="polite" data-adjust-to>${value}</output>`;
    const step = `<div class="ca-adjust__step">${stepButton(question, ctx, -1)}${to}${stepButton(question, ctx, 1)}`
        + '</div>';
    const offered = question.offers.map((offer) => signed(t, numberOf(offer))).join(', ');
    const off = zero ? '' : `<br>${say(t, 'number.cancel_off')}`;
    const offer = `<span class="ca-adjust__offer" data-adjust-offer>${escape(offered)}${off}</span>`;
    const cancel = zero
        ? `<button type="button" class="cp-btn" data-action="${escape(zero.id)}" data-trigger-entry data-adjust-cancel>`
        : '<button type="button" class="cp-btn" disabled data-adjust-cancel>';
    const ok = `<button type="button" class="cp-btn cp-btn--primary" data-action="${escape(shown.id)}"`
        + ` data-trigger-entry data-trigger-last data-adjust-ok>${say(t, 'number.ok')}`
        + ` <kbd>${say(t, 'ask.react_key')}</kbd></button>`;

    return `<div class="ca-adjust" data-adjust="${escape(found.die.id)}">${rowHtml(ctx, 'number.gig', gig)}`
        + `${rowHtml(ctx, 'number.value', step)}`
        + `${rowHtml(ctx, 'number.offered', offer)}`
        + `<div class="cp-modal__foot">${cancel}${say(t, 'number.cancel')}</button>${ok}</div></div>`;
}

export const chooseGigNumber = {
    sub(question, ctx) {
        return adjustOf(question, ctx) === null ? null : say(ctx.t, 'number.sub');
    },
    shows(question, ctx) {
        const found = adjustOf(question, ctx);

        return found === null ? null : `${ctx.generic.shows()}${adjustHtml(question, ctx, found)}`;
    },
    entries(question, ctx) {
        if (adjustOf(question, ctx) === null) {
            return null;
        }

        // Chaque offre est portée par la fenêtre (le nombre montré, « OK », « Annuler ») : aucune n'est listée.
        return question.offers.map((offer) => ({ id: offer.id, title: signed(ctx.t, numberOf(offer)), held: true }));
    },
};
