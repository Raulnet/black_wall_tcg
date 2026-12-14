/*
 * LA FILE DES EFFETS ET L'EFFET EN COURS — cyberpunk E9/5.26, la section « EN ATTENTE · un effet à la fois » de
 * `cp-anim-kit.html` (B8, B15 ; lignes 5.8.1, 5.8.2, 5.8.5 de `cp-board-actions-animations.md`). Logique PURE, sans DOM.
 *
 * Elle recopie ce que `projection.effects` sert (`CyberpunkEffectsView`, la forme `#forme`) : l'effet en cours
 * (`resolving`), marqué `is-now` comme l'épreuve, puis la file (`queue`) DANS L'ORDRE SERVI — l'écran ne l'ordonne pas
 * (l'ordre se choisit à la 5.27). Chaque entrée porte sa carte source et le texte de sa ligne, servis ; une source que
 * le siège ne voit pas (`card: null`) est nommée par sa place servie (`source`), sans texte. Sans effet en cours ni en
 * attente, la section est vide et cachée.
 */

import { escape, say } from './board-html.js';
import { sideOf } from './board-read.js';

/**
 * Un effet servi, lu pour l'écran : son identifiant, son côté, sa source, le nom imprimé de sa carte (le catalogue de
 * la projection, puis celui du gabarit), le texte de sa ligne — ou sa place, pour une source cachée.
 *
 * @param {object} model
 * @param {object|null} one une entrée de `effects.queue`, ou `effects.resolving`
 * @param {Record<string, object>} cards le catalogue du gabarit (`data-cards`)
 * @returns {{effect: number, side: string, source: string, card: string|null, name: string, text: string|null,
 *     hidden: boolean}|null}
 */
export function effectOf(model, one, cards = {}) {
    if (!one || typeof one !== 'object' || !Number.isInteger(one.effect) || typeof one.source !== 'string') {
        return null;
    }
    const card = typeof one.card === 'string' && one.card !== '' ? one.card : null;
    const name = card === null ? one.source : (model.cards?.[card]?.name ?? cards?.[card]?.name ?? card);

    return { effect: one.effect, side: Number.isInteger(one.seat) ? sideOf(model, one.seat) : null,
        source: one.source, card, name, text: card !== null && typeof one.text === 'string' ? one.text : null,
        hidden: card === null };
}

/**
 * L'effet en cours et la file servis, ou `null` quand rien ne se résout ni n'attend.
 *
 * @param {object} model
 * @param {Record<string, object>} cards
 * @returns {{resolving: object|null, pending: object[]}|null}
 */
export function queueOf(model, cards = {}) {
    const effects = model?.effects;
    const resolving = effectOf(model, effects?.resolving ?? null, cards);
    const pending = (Array.isArray(effects?.queue) ? effects.queue : []).map((one) => effectOf(model, one, cards))
        .filter(Boolean);

    return resolving === null && pending.length === 0 ? null : { resolving, pending };
}

function itemHtml(one, now, t) {
    const name = one.hidden ? say(t, 'queue.hidden', { place: one.source }) : escape(one.name);
    const text = one.text === null ? '' : `<span data-queue-text>${escape(one.text)}</span>`;

    return `<li class="ca-queue__item${now ? ' is-now' : ''}" data-effect="${escape(one.effect)}"`
        + ` data-side="${escape(one.side ?? '')}"${now ? ' aria-current="true"' : ''}>`
        + `<span class="ca-queue__src">${name}</span>${text}</li>`;
}

/**
 * Le contenu de la section « EN ATTENTE » : son en-tête, puis l'effet en cours et la file ; `''` sans effet.
 *
 * @param {object} model
 * @param {{t: object, cards: object}} ctx
 */
export function queueHtml(model, ctx) {
    const queue = queueOf(model, ctx.cards);
    if (queue === null) {
        return '';
    }
    const items = [queue.resolving ? itemHtml(queue.resolving, true, ctx.t) : '',
        ...queue.pending.map((one) => itemHtml(one, false, ctx.t))].join('');

    return `<div class="cp-side__head"><b>${say(ctx.t, 'queue.title')}</b><span>${say(ctx.t, 'queue.hint')}</span>`
        + `</div><ol class="ca-queue__list" data-k="queue">${items}</ol>`;
}
