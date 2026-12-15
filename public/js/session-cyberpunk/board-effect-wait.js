/*
 * LES EFFETS VUS DU SIÈGE QUI NE DÉCIDE PAS — cyberpunk E9/5.40 (lignes 6.9, 6.16 et 8.12 de
 * `cp-board-actions-animations.md`, primitives 24 et 33 de `cp-anim-kit.html`). Logique PURE, sans DOM.
 *
 * Deux lectures de ce que la projection sert au siège qui regarde, quand c'est l'AUTRE siège qui décide d'un effet :
 *
 *   - `effectWaitOf()` : une demande d'effet (`TRIGGER_KINDS` hors `react`, que la 5.11 tient déjà) posée à l'autre
 *     siège (`awaiting.seat` ≠ `viewer`). La Demande l'annonce — son libellé et sa règle servis, la carte source et le
 *     texte servi de l'instruction demandée (`awaiting.effect`), une source cachée nommée par sa place — puis porte la
 *     barre « En attente de l'adversaire · {libellé} » du kit (`ask.waiting`, `ca-wait`, `data-wait="effect"`). Aucune
 *     fenêtre ne s'ouvre : elle répond à une demande posée AU siège (ADR 0828), et `legalActions` est vide ici ;
 *   - `effectChosenOf()` : le pas qui écrit la réponse de l'autre siège à une telle demande (`step.kind: answer`) — la
 *     carte source (`step.about`) et ce qu'il a choisi (`step.chosen`), chaque pièce nommée comme l'écran la voit : une
 *     carte face visible par son nom, une carte qu'il ne voit pas par sa place servie (« Carte cachée · s1-hand-02 »),
 *     un dé par sa forme, sa valeur et son Gig area servis, une option par son texte servi au rang d'avant
 *     (`awaiting.options`, E9/5.35), sinon la désignation servie telle quelle (`n1`). La Demande l'écrit tant que ce
 *     rang est peint ; les pièces de la table portent la marque « CIBLE » (`board-gesture-chosen.js`).
 *
 * Rien n'est déduit ni recomposé : chaque mot est servi ou une clef du gabarit.
 */

import { escape, plain, say } from './board-html.js';
import { instanceOf } from './board-menu.js';
import { effectOf } from './board-queue.js';
import { sideOf } from './board-read.js';
import { waitBarHtml } from './board-react.js';
import { TRIGGER_KINDS } from './board-trigger.js';

/** Les demandes d'effet ; la React Step posée à l'autre siège a sa barre propre (E9/5.11). */
export const EFFECT_KINDS = TRIGGER_KINDS.filter((kind) => kind !== 'react');

function sourceOf(model, effect, source, printed, cards) {
    return effectOf(model, { effect: Number.isInteger(effect) ? effect : 0,
        source: typeof source === 'string' ? source : '', card: printed ?? null, text: null }, cards);
}

/**
 * La demande d'effet posée à l'autre siège, sur une page qui joue, ou `null`.
 *
 * @param {object|null} model le modèle de `readBoard()`
 * @param {Record<string, object>} cards le catalogue du gabarit
 * @param {boolean} live `false` pour une page ouverte à un rang passé
 * @returns {{kind: string, label: string, rule: string|null,
 *     source: {name: string, hidden: boolean, source: string}|null, text: string|null}|null}
 */
export function effectWaitOf(model, cards = {}, live = true) {
    const asked = model?.awaiting;
    if (!live || !asked || model.result || !EFFECT_KINDS.includes(asked.kind) || model.viewer === null
        || !Number.isInteger(asked.seat) || asked.seat === model.viewer) {
        return null;
    }
    const effect = asked.effect && typeof asked.effect === 'object' ? asked.effect : null;
    const source = effect ? sourceOf(model, effect.effect, effect.source, effect.card, cards) : null;

    return { kind: asked.kind, label: asked.label ?? asked.kind, rule: asked.rule ?? null, source,
        text: source && !source.hidden && typeof effect.text === 'string' ? effect.text : null };
}

function sourceHtml(source, text, t) {
    if (!source) {
        return '';
    }
    const name = source.hidden ? say(t, 'queue.hidden', { place: source.source }) : `<b>${escape(source.name)}</b>`;
    const line = text === null ? '' : ` · <span data-effect-text>${escape(text)}</span>`;

    return `<p class="cp-side__mono" data-effect-source>${name}${line}</p>`;
}

/**
 * La Demande pendant le choix de l'autre siège : le libellé servi et sa règle, l'effet annoncé, la barre d'attente.
 *
 * @param {object} model
 * @param {{t: object, cards: object}} ctx
 * @param {boolean} live
 */
export function effectWaitHtml(model, ctx, live = true) {
    const wait = effectWaitOf(model, ctx.cards, live);
    if (!wait) {
        return '';
    }
    const rule = wait.rule ? ` <span class="cp-ask__rule">${escape(wait.rule)}</span>` : '';

    return `<p class="cp-side__mono is-answer" data-ask-kind="${escape(wait.kind)}">${escape(wait.label)}${rule}</p>`
        + sourceHtml(wait.source, wait.text, ctx.t)
        + waitBarHtml('effect', say(ctx.t, 'ask.waiting', { label: wait.label }));
}

/** Une pièce choisie, nommée comme l'écran la voit. */
function pieceName(model, key, ctx, before) {
    for (const seat of model.seats ?? []) {
        const die = [...(seat.zones?.fixer ?? []), ...(seat.zones?.gig ?? [])].find((one) => one?.id === key);
        if (die) {
            return plain(ctx.t, 'trigger.die', { shape: die.shape ?? '', value: die.value ?? '',
                area: plain(ctx.t, `gigs.${sideOf(model, seat.seat)}`) });
        }
    }
    const found = instanceOf(model, key)?.card ?? null;
    if (found) {
        return found.hidden || !found.card ? plain(ctx.t, 'queue.hidden', { place: key })
            : (model.cards?.[found.card]?.name ?? ctx.cards?.[found.card]?.name ?? found.card);
    }
    const option = (before?.awaiting?.options ?? []).find((one) => one?.option === key);

    return typeof option?.text === 'string' ? option.text : key;
}

/**
 * La réponse de l'autre siège à une demande d'effet, que le pas servi écrit, ou `null`.
 *
 * @param {object|null} model l'état peint
 * @param {{t: object, cards: object}} ctx
 * @param {object|null} before l'état peint avant ce pas (les options servies d'un choix, E9/5.35), ou `null`
 * @returns {{source: object|null, chosen: string[], names: string[]}|null}
 */
export function effectChosenOf(model, ctx, before = null) {
    const step = model?.step;
    if (!step || step.kind !== 'answer' || !EFFECT_KINDS.includes(step.request) || model.viewer === null
        || model.viewer === undefined || !Number.isInteger(step.seat) || step.seat === model.viewer) {
        return null;
    }
    const about = step.about && typeof step.about === 'object' ? step.about : null;
    const chosen = Array.isArray(step.chosen) ? step.chosen.filter((one) => typeof one === 'string') : [];

    return { source: about ? sourceOf(model, about.effect, about.card, about.printed, ctx.cards) : null, chosen,
        names: chosen.map((key) => pieceName(model, key, ctx, before)) };
}

/**
 * La ligne de la Demande qui annonce la réponse de l'autre siège, tant que ce rang est peint ; `''` sinon.
 *
 * @param {object} model
 * @param {{t: object, cards: object}} ctx
 * @param {object|null} before
 */
export function effectChosenHtml(model, ctx, before = null) {
    const answer = effectChosenOf(model, ctx, before);
    if (!answer) {
        return '';
    }
    const names = answer.names.length > 0 ? answer.names.join(' + ') : plain(ctx.t, 'effect.chosen_none');
    const source = answer.source === null ? null
        : (answer.source.hidden ? plain(ctx.t, 'queue.hidden', { place: answer.source.source }) : answer.source.name);
    const text = source === null ? say(ctx.t, 'effect.chosen_bare', { names })
        : say(ctx.t, 'effect.chosen', { source, names });

    return `<p class="cp-side__mono is-answer" data-effect-chosen>${text}</p>`;
}
