/*
 * LA FENÊTRE DES DÉCLENCHEMENTS — cyberpunk E9/5.26 (ADR 0828, ADR 0829, ADR 0840), la fenêtre de réaction de
 * `cp-anim-kit.html` (séquences B15 et B15b ; `.cp-modal`, `.cp-modal__box`, `.cp-duel`, `.cp-acts`, `.cp-act`,
 * `ca-act--card`). Logique PURE, sans DOM : `board.js` l'ouvre, la ferme et lui rend le focus.
 *
 * Elle s'ouvre quand une demande d'effet ou de réaction (`TRIGGER_KINDS`) est posée AU SIÈGE QUI REGARDE, sur une page
 * qui joue ; elle se ferme à la réponse acceptée et revient si une autre demande suit. Elle porte : le titre (la
 * question servie de la React Step, sinon le libellé servi de la demande), sa règle servie, ce que la demande montre,
 * puis UNE ENTRÉE PAR ACTION OFFERTE, chacune un bouton `data-action` portant l'identifiant servi — le même envoi que
 * tout autre bouton du plateau. Rien n'est composé : chaque texte est servi, chaque entrée est une offre.
 *
 * L'INTERFACE D'UNE FICHE QUI REND SA DEMANDE (5.27 et suivantes) — un « rendu », déclaré dans `board-trigger-kinds.js`
 * sous le `kind` servi de sa demande, deux fonctions PURES, chacune facultative (absente : la forme générique) :
 *
 *     shows(question, ctx)   → string   ce que cette demande montre, du HTML déjà échappé, posé sous le titre ;
 *     entries(question, ctx) → Entry[]  les entrées qu'elle offre, dans l'ordre où elle les montre ;
 *
 *   E9/5.32 : un `kind` peut déclarer PLUSIEURS rendus (un tableau) — `choose_targets` en a un pour des cartes (5.32)
 *   et en recevra un pour des Gigs (5.33) ; une fonction qui rend `null` passe la main au rendu suivant, puis à la
 *   forme générique. `ctx` porte aussi `thumb(one)` (une vignette sans identité ni focus) et `generic` (`shows()`,
 *   `entry(offer)`, la forme générique de cette demande), pour qu'un rendu la complète sans importer ce module.
 *
 *   E9/5.34 : un rendu peut aussi déclarer `sub(question, ctx)` → string, la ligne sous le titre (HTML échappé), à la
 *   place de « Une entrée par action offerte. » ; et une entrée `held` est une offre que `shows` porte déjà (un bouton
 *   `data-action` de sa forme propre) : le cadre la compte comme couverte et ne la liste pas.
 *
 *     Entry = { id, title, sub?, card?, art?, icon?, kbd?, held? }
 *       id     l'identifiant d'une offre servie (`question.offers[].id`), envoyé tel quel ;
 *       title  le texte de l'entrée, NON échappé (le cadre l'échappe) — le libellé servi, `offerText()` ;
 *       sub    une ligne de plus, non échappée ; card un `{id, card}` servi peint en vignette (`ca-act--card`) ;
 *       art    E9/5.33 : une pièce déjà peinte par le plateau (un dé de Gig, `gigHtml()`), du HTML ÉCHAPPÉ et sans
 *              identité, posée à la place de la vignette (`ca-act--art`) quand l'entrée n'a pas de carte ;
 *       icon   un nom d'icône de `ICONS` ; kbd une touche écrite, non échappée.
 *
 *   `question` est `triggerOf(model)` : `{kind, label, rule, question, seat, effect, attack, offers}`, `effect` la source
 *   lue de `awaiting.effect` (`{source, card, name, text, hidden}`, ou `null`), `offers` les `legalActions` dans
 *   l'ordre servi ; `ctx` est `{t, cards, model}`.
 *
 *   Le cadre tient, quel que soit le rendu : une entrée dont l'`id` n'est pas celui d'une offre servie est retirée ;
 *   une offre qui ne s'oppose à rien (`LAST_KINDS` : `end_react_step`, `decline_effect`) est la DERNIÈRE entrée, sur la
 *   touche Entrée et focalisée à l'ouverture (ADR 0840) ; une offre servie qu'aucune entrée du rendu ne porte est
 *   ajoutée sous sa forme générique — une demande ne perd jamais une réponse servie.
 *
 * LA FORME GÉNÉRIQUE, celle d'une demande que personne ne sait encore rendre : la carte source et le texte servi de
 * l'instruction demandée (`awaiting.effect`), une source cachée nommée par sa place ; pour la React Step, l'attaquant et
 * sa cible (`.cp-duel`, B15). Puis une entrée par offre, son libellé et son prix servis, ce qu'elle désigne nommé en
 * dessous (une carte face visible par son nom, un dé par sa forme et sa valeur servies, une place sinon), et la carte et
 * le texte de l'effet qu'elle désigne quand c'en est un de la file (`resolve_effect`).
 */

import { escape, offerText, plain, say } from './board-html.js';
import { nameOf } from './board-menu.js';
import { servedName } from './board-html.js';
import { cardHtml } from './board-card.js';
import { effectOf } from './board-queue.js';
import { sideOf } from './board-read.js';
import { RENDERERS } from './board-trigger-kinds.js';
import { ACTS } from './board-acts.js';
import { lookInHtml } from './board-trigger-look.js';

/** Les demandes d'effet ou de réaction, que la fenêtre porte (le vocabulaire fermé du plugin, `RequestKind`). */
export const TRIGGER_KINDS = ['react', 'optional_effect', 'choose_targets', 'choose_option', 'choose_number',
    'order_effects', 'order_replacements'];

/** Les offres qui ne s'opposent à rien — « Ne pas réagir », « Ne pas le faire » — : la dernière entrée (ADR 0840). */
export const LAST_KINDS = ['end_react_step', 'decline_effect'];

const SVG = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
    + ' stroke-linecap="round" stroke-linejoin="round">';

/** Les icônes d'une entrée : celles de VOS GESTES (`ACTS`), et la flèche « passer » de l'épreuve. */
export const ICONS = {
    ...Object.fromEntries(ACTS.map((act) => [act.name, act.icon])),
    pass: '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
};

/** L'icône générique d'une offre, par son genre servi. */
const KIND_ICONS = { react_play_program: 'play', react_call_legend: 'call', react_activate: 'activate',
    block: 'activate', end_react_step: 'pass', decline_effect: 'pass', apply_effect: 'play' };

/**
 * La demande d'effet ou de réaction posée au siège qui regarde, lue pour la fenêtre, ou `null`.
 *
 * @param {object} model le modèle de `readBoard()`
 * @param {Record<string, object>} cards le catalogue du gabarit
 */
export function triggerOf(model, cards = {}) {
    const asked = model?.awaiting;
    if (!asked || model.result || !TRIGGER_KINDS.includes(asked.kind) || model.viewer === null
        || asked.seat !== model.viewer || model.legalActions.length === 0) {
        return null;
    }
    const effect = asked.effect && typeof asked.effect === 'object' ? asked.effect : null;

    return { kind: asked.kind, label: asked.label ?? asked.kind, rule: asked.rule ?? null,
        question: typeof asked.question === 'string' ? asked.question : null, seat: asked.seat,
        effect: effect ? sourceOf(model, effect, cards) : null,
        attack: asked.kind === 'react' ? (model.attack ?? null) : null, offers: model.legalActions };
}

/** La source d'une demande d'effet (`awaiting.effect`) : sa carte et le texte servi de l'instruction demandée. */
function sourceOf(model, effect, cards) {
    const one = effectOf(model, { effect: Number.isInteger(effect.effect) ? effect.effect : 0,
        source: typeof effect.source === 'string' ? effect.source : '', card: effect.card ?? null,
        text: effect.text ?? null, name: effect.name ?? null }, cards);

    return one ? { source: one.source, card: one.card, name: one.name, text: one.text, hidden: one.hidden } : null;
}

/**
 * Ce qu'une offre désigne, nommé : un dé par sa forme, sa valeur et son Gig area servis, sinon ce que `nameOf()` en
 * peint — une carte face visible, un Gig area —, sinon son nom servi (`legalActions[].names`, E9/5.42 : « +1 », le
 * texte d'une option, une carte cachée par sa zone et son siège).
 */
function designatedOf(ctx, offer) {
    return offer.designates.map((key, index) => {
        for (const seat of ctx.model.seats) {
            const die = [...seat.zones.fixer, ...seat.zones.gig].find((one) => one?.id === key);
            if (die) {
                return plain(ctx.t, 'trigger.die', { shape: die.shape ?? '', value: die.value ?? '',
                    area: plain(ctx.t, `gigs.${sideOf(ctx.model, seat.seat)}`) });
            }
        }

        return nameOf(ctx.model, key, ctx, servedName(offer, index));
    }).join(' · ');
}

/** L'effet de la file qu'une offre désigne (`resolve_effect` : `e{id}`), lu de `projection.effects`, ou `null`. */
function queuedOf(ctx, offer) {
    const match = /^e(\d+)$/.exec(offer.designates[0] ?? '');
    const found = match ? (ctx.model.effects?.queue ?? []).find((one) => one?.effect === Number(match[1])) : null;

    return found ? effectOf(ctx.model, found, ctx.cards) : null;
}

/** L'entrée générique d'une offre. */
export function genericEntry(offer, ctx) {
    const queued = queuedOf(ctx, offer);
    if (queued) {
        return { id: offer.id, title: `${queued.name} · ${offerText(ctx.t, offer)}`, sub: queued.text ?? '',
            card: queued.hidden ? null : { id: queued.source, card: queued.card } };
    }

    return { id: offer.id, title: offerText(ctx.t, offer), sub: designatedOf(ctx, offer),
        icon: KIND_ICONS[offer.kind] ?? null };
}

/** Une carte en vignette dans la fenêtre : ni identité (`data-id` vide), ni focus — la carte de la table reste unique. */
function thumbHtml(one, ctx) {
    return cardHtml({ id: '', card: one.card }, ctx).replace(' tabindex="0"', '')
        .replace('class="cp-card', 'class="cp-card cp-card--s');
}

/** La source générique : la carte et le texte servi de l'instruction, une source cachée par sa place. */
function sourceHtml(question, ctx) {
    const one = question.effect;
    if (!one) {
        return '';
    }
    const name = escape(one.name);
    const card = one.hidden ? '' : thumbHtml(one, ctx);
    const text = one.text === null ? '' : `<small data-trigger-text>${escape(one.text)}</small>`;

    return `<div class="cp-act${card ? ' ca-act--card' : ''}" data-trigger-source>${card || '<i></i>'}`
        + `<span><b>${name}</b>${text}</span></div>`;
}

/** L'attaque de la React Step (`.cp-duel`, B15) : l'attaquant et sa cible, leurs Powers servies. */
function duelHtml(question, ctx) {
    const attack = question.attack;
    if (!attack) {
        return '';
    }
    const side = (id, label, i) => {
        const found = id ? ctx.model.seats.map((seat) => ({ seat, card: seat.zones.field.find((c) => c?.id === id) }))
            .find((one) => one.card) : null;
        const power = found ? (found.seat.bodies[id]?.power ?? null) : null;
        const face = found ? thumbHtml(found.card, ctx).replace(' cp-card--s', '')
            : `<span class="cp-duel__pw">${say(ctx.t, 'trigger.gig_area')}</span>`;
        const pw = power === null ? '' : `<span class="cp-duel__pw">${escape(power)} <small>power</small></span>`;

        return `<div class="cp-duel__side" data-seat="${i === 0 ? 'p2' : 'p1'}"><h3>${say(ctx.t, label)}</h3>`
            + `${face}${pw}</div>`;
    };

    return `<div class="cp-duel" data-trigger-duel>${side(attack.attacker, 'trigger.attacker', 0)}`
        + `<span class="cp-duel__vs">VS</span>${side(attack.target, 'trigger.target', 1)}</div>`;
}

/** Ce que la demande montre sous sa forme générique. */
export function genericShows(question, ctx) {
    return question.kind === 'react' ? duelHtml(question, ctx) : sourceHtml(question, ctx);
}

/**
 * Les entrées tenues par le cadre : celles du rendu dont l'`id` est servi, chaque offre servie au plus une fois, les
 * offres oubliées sous leur forme générique, celles de `LAST_KINDS` en dernier.
 */
export function framedEntries(question, ctx, entries) {
    const offers = new Map(question.offers.map((offer) => [offer.id, offer]));
    const seen = new Set();
    const kept = entries.filter((entry) => offers.has(entry?.id) && !seen.has(entry.id) && seen.add(entry.id));
    question.offers.filter((offer) => !seen.has(offer.id)).forEach((offer) => kept.push(genericEntry(offer, ctx)));
    const last = (entry) => LAST_KINDS.includes(offers.get(entry.id).kind);

    return [...kept.filter((entry) => !last(entry)),
        ...kept.filter(last).map((entry) => ({ ...entry, kbd: entry.kbd ?? plain(ctx.t, 'ask.react_key'), last: true }))];
}

function entryHtml(entry, ctx) {
    const card = entry.card?.card ? thumbHtml(entry.card, ctx) : '';
    const art = card === '' && typeof entry.art === 'string' && entry.art !== '' ? entry.art : '';
    const icon = card || art || (ICONS[entry.icon] ? `${SVG}${ICONS[entry.icon]}</svg>` : '<i></i>');
    const sub = entry.sub ? `<small>${escape(entry.sub)}</small>` : '';
    const kbd = entry.kbd ? `<kbd>${escape(entry.kbd)}</kbd>` : '';

    const look = (card ? ' ca-act--card' : '') + (art ? ' ca-act--art' : '');

    return `<li><button type="button" class="cp-act${look}" data-action="${escape(entry.id)}"`
        + ` data-trigger-entry${entry.last ? ' data-trigger-last' : ''}>${icon}<span><b>${escape(entry.title)}</b>`
        + `${sub}</span>${kbd}</button></li>`;
}

/**
 * Le contenu de la fenêtre (`[data-trigger]`) pour la demande posée au siège qui regarde, ou `''`.
 *
 * @param {object} model
 * @param {{t: object, cards: object}} base
 * @param {Record<string, {shows?: Function, entries?: Function}>} renderers
 */
export function triggerHtml(model, base, renderers = RENDERERS) {
    const question = triggerOf(model, base.cards);
    if (!question) {
        return '';
    }
    const ctx = { ...base, model };
    ctx.thumb = (one) => thumbHtml(one, ctx);
    ctx.generic = { shows: () => genericShows(question, ctx), entry: (offer) => genericEntry(offer, ctx) };
    const owns = [renderers[question.kind] ?? []].flat();
    const first = (name) => owns.map((own) => (own[name] ? own[name](question, ctx) : null))
        .find((one) => one !== null && one !== undefined) ?? null;
    const shows = first('shows') ?? genericShows(question, ctx);
    // E9/5.36 : les cartes qu'un effet montre au siège, au-dessus des entrées, quand la demande ne les montre pas déjà.
    const seen = shows.includes('data-look-in') ? '' : lookInHtml(model, ctx);
    const proposed = first('entries') ?? question.offers.map((o) => genericEntry(o, ctx));
    const entries = framedEntries(question, ctx, Array.isArray(proposed) ? proposed : []);
    const title = question.question ?? question.label;
    const rule = question.rule ? ` <span class="cp-modal__rule">${escape(question.rule)}</span>` : '';
    const sub = first('sub')
        ?? (question.kind === 'react' ? say(ctx.t, 'trigger.react_sub') : say(ctx.t, 'trigger.sub'));
    const listed = entries.filter((entry) => !entry.held);
    const acts = listed.length === 0 && entries.length > 0 ? ''
        : `<ul class="cp-acts" data-trigger-acts>${listed.map((entry) => entryHtml(entry, ctx)).join('')}</ul>`;

    return `<div class="cp-modal__box" role="dialog" aria-modal="true" aria-labelledby="cp-trigger-title"`
        + ` aria-describedby="cp-trigger-sub" data-trigger-box data-trigger-kind="${escape(question.kind)}">`
        + `<h2 id="cp-trigger-title" data-trigger-q>${escape(title)}</h2>`
        + `<p class="cp-modal__sub" id="cp-trigger-sub">${sub}${rule}</p>${shows}${seen}`
        + `${acts}</div>`;
}

/**
 * La Demande pendant une telle demande (ADR 0828, B15) : son libellé servi et sa règle, et « Répondez dans la
 * fenêtre » — aucun bouton.
 */
export function triggerAskHtml(model, t) {
    const question = triggerOf(model);
    if (!question) {
        return '';
    }
    const rule = question.rule ? ` <span class="cp-ask__rule">${escape(question.rule)}</span>` : '';

    return `<div class="cp-ask" data-k="ask" data-trigger-ask><p class="cp-ask__q">${escape(question.label)}</p>`
        + `<p>${say(t, 'trigger.answer_in_window')}${rule}</p></div>`;
}
