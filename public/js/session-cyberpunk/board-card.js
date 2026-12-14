/*
 * UNE CARTE DU PLATEAU CYBERPUNK — cyberpunk E9/3.1. Logique PURE, sans DOM : le balisage `cp-card` / `cp-back` de
 * l'épreuve (`cp-board-kit.html`, ses briques `card()` et `back()`).
 *
 * Une carte face visible montre son IMAGE IMPRIMÉE (`.cp-card.has-img`), lue dans le catalogue que le gabarit sert par
 * le slug de la carte (`data-cards`) ; seule une Power courante différente de l'imprimée s'y superpose, comme dans
 * l'épreuve (`is-up` / `is-down`) — les deux valeurs sont servies, l'une par le catalogue, l'autre par `board`. Sans
 * image (le fichier n'est pas en base, un corpus importé sans ses images), la carte se dessine en fiche de repli de
 * l'épreuve : coût, type, nom, Power, Sell Tag.
 *
 * Une carte cachée (`{id, hidden: true}`) est un DOS, et rien d'autre : ni son identité de place, ni un slug.
 */

import { escape, say } from './board-html.js';

/**
 * Un dos de carte : `legend` pour le dos d'une Legend, son nom accessible composé par l'appelant.
 *
 * @param {boolean} legend
 * @param {string} label
 * @param {string} extra des attributs en plus, déjà sûrs (`data-cp-i="3"`)
 */
export function backHtml(legend, label, extra = '') {
    return `<div class="cp-back${legend ? ' cp-back--legend' : ''}"${extra ? ` ${extra}` : ''} role="img"`
        + ` aria-label="${label}"></div>`;
}

function powerHtml(entry, power) {
    if (power === null || power === undefined || entry.type === 'Program') {
        return '';
    }
    const printed = entry.power;
    const moved = printed !== null && printed !== undefined && power !== printed;
    const cls = moved ? (power > printed ? ' is-up' : ' is-down') : '';
    const sign = entry.type === 'Gear' ? '+' : '';

    return `<span class="cp-card__power${cls}">${sign}${escape(power)}</span>`;
}

/**
 * Le coût en vigueur servi d'une carte de la main quand il DIFFÈRE de l'imprimé (E9/5.23, ADR 0745), sinon `null` :
 * deux valeurs servies comparées, l'une par `costs`, l'autre par le catalogue ; rien n'est calculé.
 */
export function changedCost(entry, served) {
    return Number.isInteger(served) && served !== (entry.cost ?? null) ? served : null;
}

/** La fiche de repli de l'épreuve : la carte sans son image. */
function faceHtml(entry, name, power, served = null) {
    const changed = changedCost(entry, served);
    const value = changed ?? entry.cost;
    const cost = value === null || value === undefined ? ''
        : `<span class="cp-card__cost"${changed === null ? '' : ' data-cost-served'}>${escape(value)}</span>`;
    const sell = entry.sell ? '<span class="cp-card__sell">€$</span>' : '';

    return `<div class="cp-card__head">${cost}<span class="cp-card__type">${escape(entry.type ?? '')}</span></div>`
        + `<div class="cp-card__art" aria-hidden="true">${escape(name.slice(0, 1))}</div>${sell}`
        + `<div class="cp-card__foot"><span class="cp-card__name">${escape(name)}</span>`
        + `${powerHtml(entry, power ?? entry.power ?? null)}</div>`;
}

/**
 * Une carte face visible.
 *
 * @param {{id: string, card: string}} instance la carte telle que l'état la sert
 * @param {{cards: Record<string, object>, t: Record<string, string>}} ctx
 * @param {{power?: number|null, gear?: number, large?: boolean, xl?: boolean, cost?: number|null}} opts la Power
 *     courante servie
 *     (`board`), le rang d'un Gear sous sa carte, la grande taille de l'épreuve (`cp-card--l`, la fenêtre du mulligan,
 *     E9/5.1), la très grande (`cp-card--xl`, la fenêtre du détail, E9/5.4). Une carte du plateau prend le focus
 *     (`tabindex`) : son menu s'ouvre au clavier (E9/5.4) ; une carte d'une fenêtre, non. `cost` est le coût en vigueur
 *     servi d'une carte de la main (`costs`, E9/5.19). E9/5.23 (ADR 0745) : il n'a de pastille (`cp-card__cost`
 *     marquée `data-cost-served`) que s'il DIFFÈRE de l'imprimé — posée sur l'image comme la Power courante, ou à la
 *     place du coût imprimé de la fiche de repli ; égal, l'image garde son coût imprimé et la fiche de repli l'écrit
 *     sans marque.
 */
export function cardHtml(instance, ctx, opts = {}) {
    if (!instance || instance.hidden || !instance.card) {
        return backHtml(false, say(ctx.t, 'card.facedown'));
    }
    const entry = ctx.cards?.[instance.card] ?? { name: instance.card };
    const name = entry.name ?? instance.card;
    const current = opts.power ?? null;
    const gear = opts.gear ? ` data-gear data-cp-k="${opts.gear}"` : '';
    const size = opts.xl ? ' cp-card--xl' : opts.large ? ' cp-card--l' : '';
    const focus = opts.large || opts.xl ? '' : ' tabindex="0"';
    const head = `class="cp-card${size}${entry.image ? ' has-img' : ''}" data-card="${escape(name)}"`
        + ` data-color="${escape(entry.color ?? '')}" data-id="${escape(instance.id)}"${gear}${focus}`;
    if (entry.image) {
        const over = current !== null && entry.power !== null && entry.power !== undefined && current !== entry.power
            ? powerHtml(entry, current) : '';

        const changed = changedCost(entry, opts.cost ?? null);
        const cost = changed === null ? '' : `<span class="cp-card__cost" data-cost-served>${escape(changed)}</span>`;

        return `<div ${head} aria-label="${escape(name)}"><img class="cp-card__img" src="${escape(entry.image)}" alt="">`
            + `${cost}${over}</div>`;
    }

    return `<div ${head}>${faceHtml(entry, name, current, opts.cost ?? null)}</div>`;
}
