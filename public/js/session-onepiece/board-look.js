/*
 * LA FENÊTRE DE CONSULTATION BRANCHÉE, sa moitié PURE — one-piece E6/4.17. Éprouvée par
 * `tests/js/unit/session-onepiece-look.test.js`, sans DOM ; `board-look-gesture.js` l'ouvre (`OpLook`, § 6 ter).
 *
 * Le panneau quand il suffit, la fenêtre sinon (ADR 0420) : trois demandes servies ne se posent pas sur le plateau, et
 * la fenêtre de l'épreuve est leur visage. Chacune est une demande du serveur, une fenêtre, une réponse :
 *
 *   - REGARDER ET GARDER (5.1.5, 5.1.6, B11) : une demande `target` dont les candidates sont des cartes de SON deck que
 *     l'effet regarde — servies de face au lecteur (`OnePieceHiddenCards#vues`), que le plateau ne dessine pas. Deux
 *     cases : « Looked at » (les cartes regardées, servies de face, dans l'ordre servi) et « Chosen » ; une carte que
 *     l'offre ne nomme pas reste dans la première (`eligible`). Les tailles sont celles de l'offre — les
 *     `choose_target` énumérées, « Ne rien choisir » pour zéro, ou la désignation de N en `arrangements` ; la réponse
 *     est l'action énumérée qui désigne la sélection, « Choose nothing » pour zéro, sinon la grammaire de
 *     l'arrangement (`answerOf()`, `board-request.js`) ;
 *   - RANGER (5.1.7, 5.1.11, 6.6, B11, B18) : une demande `target` servie en `place_in_order` (`arrangements`). Les
 *     cases sont celles d'`awaiting.zones` (`chosen`, ou `top` et `bottom` avec côtés), leurs tailles bornées par
 *     `sizes` ; quand une sélection peut laisser des candidates, une case « Not placed » les tient ; une carte imposée
 *     (`required`) n'y va pas. La réponse : `place_in_order:{id},{id}` dans l'ordre des rangs, et avec côtés `={k}`,
 *     les k du dessus d'abord (`Arrangement#la-reponse`) ;
 *   - L'ORDRE DE SES EFFETS (6.7, 6.12, B9) : une demande `order`, ses `entries` — la carte et le texte de l'effet,
 *     servi en anglais (E5/4.23, option A) — dans une case de rangs. La réponse est l'action `resolve_first` de
 *     l'entrée au rang 1 : `entries` suit l'ordre de l'offre, une entrée par action.
 *
 * Elle ne décide rien : les cartes sont celles que le serveur sert, une carte ne va dans une case que si l'offre la
 * nomme, « Valider » reste éteint tant qu'une taille servie n'est pas tenue, et l'identifiant envoyé est celui de
 * l'offre ou de la grammaire de l'arrangement — le serveur le juge.
 */

import { escapeHtml } from './board-view.js';
import { TARGET, answerOf, targetShape } from './board-request.js';

export const ORDER = 'order';
export const PLACE = 'place_in_order';
const RESOLVE_FIRST = 'resolve_first';

/** Les trois genres de fenêtre. */
export const PICK = 'pick';
export const RANGE = 'range';
export const EFFECTS = 'effects';

/** Les clefs des cases que l'écran ajoute à celles qu'`awaiting.zones` sert. */
export const LOOKED = 'looked';
export const REST = 'rest';

/**
 * La fenêtre que la demande servie au joueur appelle, ou `null` (le panneau, ou une forme que l'écran ne sait pas
 * poser) : `{kind, cards: [{id, number, from, offered}], zones: [{key, min, max, ranked}], start, sizes, required,
 * sides, request, entries}`.
 */
export function lookOf(model) {
    const asked = model?.awaiting;
    if (!asked || asked.seat !== model.viewer) {
        return null;
    }
    if (asked.kind === ORDER) {
        return effectsOf(model);
    }
    if (asked.kind !== TARGET) {
        return null;
    }
    const arrangements = model.arrangements ?? [];
    if (arrangements.length === 1 && arrangements[0].kind === PLACE) {
        return (model.actions ?? []).length === 0 ? rangeOf(model, arrangements[0]) : null;
    }

    return pickOf(model);
}

/** Les cartes servies au lecteur, par identité, avec la zone où il les voit (`deck`, `hand`, `board`, `trash`). */
function servedCards(model) {
    const cards = new Map();
    const me = (model.seats ?? []).find((seat) => seat.position === model.viewer);
    for (const seat of model.seats ?? []) {
        const board = [seat.leader, seat.stage, ...seat.characters];
        const zones = seat === me ? { deck: seat.deck?.cards ?? [], hand: seat.hand.cards, trash: seat.trash.cards,
            board } : { board, trash: seat.trash.cards };
        for (const [from, list] of Object.entries(zones)) {
            list.filter((card) => card?.id && card.number && !cards.has(card.id))
                .forEach((card) => cards.set(card.id, { id: card.id, number: card.number, from }));
        }
    }

    return cards;
}

function pickOf(model) {
    const request = targetShape(model);
    const served = servedCards(model);
    if (request === null || request.candidates.some((id) => served.get(id)?.from !== 'deck')) {
        return null;
    }
    // Les cartes regardées : celles du deck du lecteur qu'il voit de face, les candidates comprises.
    const looked = [...served.values()].filter((card) => card.from === 'deck');
    const sizes = [...(request.nothing ? [0] : []), ...request.sizes];

    return {
        kind: PICK, request, sizes, required: request.required, sides: false, start: LOOKED,
        cards: looked.map((card) => ({ ...card, offered: request.candidates.includes(card.id) })),
        zones: [{ key: LOOKED, min: 0, max: null, ranked: false },
            { key: 'chosen', min: Math.min(...sizes), max: Math.max(...sizes), ranked: request.arranged !== null }],
    };
}

function rangeOf(model, arranged) {
    const served = servedCards(model);
    const cards = arranged.candidates.map((id) => served.get(id) ?? null);
    if (cards.some((card) => card === null) || arranged.sizes.length === 0) {
        return null;
    }
    const zones = (model.awaiting.zones ?? []).filter((zone) => typeof zone?.key === 'string')
        .map((zone) => ({ key: zone.key, min: zone.min ?? 0, max: zone.max ?? null, ranked: zone.ranked !== false }));
    if (zones.length === 0) {
        return null;
    }
    // Une sélection qui peut laisser des candidates : la case de celles qui ne sont pas rangées.
    const rest = arranged.candidates.length > Math.min(...arranged.sizes);
    if (rest) {
        zones.unshift({ key: REST, min: 0, max: null, ranked: false });
    }

    return {
        kind: RANGE, sizes: arranged.sizes, required: arranged.required, sides: arranged.sides,
        cards: cards.map((card) => ({ ...card, offered: true })), zones, start: zones[0].key,
    };
}

function effectsOf(model) {
    const actions = (model.actions ?? []).filter((one) => one.kind === RESOLVE_FIRST);
    const entries = Array.isArray(model.awaiting.entries) ? model.awaiting.entries : [];
    if (actions.length < 2 || entries.length !== actions.length || actions.length !== (model.actions ?? []).length) {
        return null;
    }
    const queued = new Map((model.effects?.queue ?? []).map((one) => [one.card, one.number]));
    const served = servedCards(model);

    return {
        kind: EFFECTS, sizes: [], required: [], sides: false, start: ORDER,
        zones: [{ key: ORDER, min: 0, max: null, ranked: true }],
        entries: entries.map((entry, i) => ({
            id: actions[i].id,
            card: entry.card ?? null,
            number: entry.hidden ? null : served.get(entry.card)?.number ?? queued.get(entry.card) ?? null,
            text: typeof entry.text === 'string' ? entry.text : null,
        })),
    };
}

/**
 * Ce qui manque pour que la répartition rendue soit une réponse — `null` quand elle en est une, sinon la clef du texte
 * et ses trous : le compte rangé n'est pas une taille servie.
 */
export function lookProblem(look, counts) {
    if (look.kind === EFFECTS) {
        return null;
    }
    const placed = look.zones.filter((zone) => zone.key !== LOOKED && zone.key !== REST)
        .reduce((sum, zone) => sum + (counts[zone.key] ?? 0), 0);

    return look.sizes.includes(placed) ? null : { key: 'look.sizes', holes: { sizes: look.sizes.join(' / ') } };
}

/**
 * Le motif qui retient une carte hors d'une case (`OpLook`, `eligible`), ou `null` : une carte que l'offre ne nomme
 * pas ne quitte pas les cartes regardées, une carte imposée ne reste pas hors des rangées.
 */
export function lookRefusal(look, id, key) {
    const card = (look.cards ?? []).find((one) => one.id === id);
    if (!card) {
        return null;
    }
    if (!card.offered && key !== LOOKED) {
        return 'look.not_offered';
    }

    return look.required.includes(id) && (key === LOOKED || key === REST) ? 'look.required' : null;
}

/**
 * L'identifiant qui répond par la répartition rendue (`{case: [identités dans l'ordre des rangs]}`), `null` tant
 * qu'elle n'en est pas une : celui de l'offre, ou celui que la grammaire de l'arrangement écrit.
 */
export function lookAnswer(look, placed) {
    if (look.kind === EFFECTS) {
        const first = (placed[ORDER] ?? [])[0];

        return look.entries.some((entry) => entry.id === first) ? first : null;
    }
    const counts = Object.fromEntries(Object.entries(placed).map(([key, ids]) => [key, ids.length]));
    if (lookProblem(look, counts) !== null) {
        return null;
    }
    if (look.kind === PICK) {
        const chosen = placed.chosen ?? [];

        return chosen.length === 0 ? look.request.nothing : answerOf(look.request, chosen);
    }
    const top = placed.top ?? [];
    const ids = look.sides ? [...top, ...(placed.bottom ?? [])] : placed.chosen ?? [];
    if (look.required.some((id) => !ids.includes(id))) {
        return null;
    }

    return `${PLACE}:${ids.join(',')}${look.sides ? `=${top.length}` : ''}`;
}

/**
 * Les options de la fenêtre (`OpLook.open`, § 6 ter), hors les cartes que la moitié DOM dessine : le titre, la carte
 * qui demande (`source`), le texte servi de l'effet (`lead`, anglais), chaque case avec son libellé, son bouton et sa
 * règle, la disposition, « Valider » (Entrée). `eligible` et `valid` y sont ajoutés par `board-look-gesture.js`.
 */
export function lookOptions(look, model, t, sourceName) {
    const text = model.awaiting?.source?.text ?? null;
    const zones = look.zones.map((zone) => zoneOptions(zone, look, t));
    const title = { [PICK]: 'look.pick_title', [RANGE]: 'look.range_title', [EFFECTS]: 'look.effects_title' };
    const options = {
        title: t.html(title[look.kind]),
        // `OpLook` écrit ces textes en balisage : le nom et le texte servis s'échappent.
        source: look.kind === EFFECTS ? t.html('look.effects_source') : escapeHtml(sourceName),
        lead: look.kind === EFFECTS ? t.html('look.effects_lead') : text && escapeHtml(text),
        zones, start: look.start,
        layout: zones.length === 3 ? 'side' : 'rows',
        actions: [{ key: 'ok', label: t.html('look.confirm'), kbd: t.html('look.key_confirm') }],
    };
    if (!options.lead) {
        delete options.lead;
    }

    return options;
}

/**
 * La Demande d'une demande posée en fenêtre (ADR 0420 : le panneau dit la question, la fenêtre la répond) : « Answer
 * in the window », qui demande (`awaiting.source`), ce que la fenêtre attend ; l'ordre des effets n'a pas de source.
 */
export function lookAskHtml(model, t, sourceName) {
    const look = lookOf(model);
    if (look === null) {
        return null;
    }
    const effects = look.kind === EFFECTS;
    const card = `<b>${escapeHtml(sourceName)}</b>`;
    const by = !effects && model.awaiting.source
        ? `<p class="op-side__why" data-request-by>${t.html('ask.effect_by', { card })}</p>` : '';

    return `<p class="op-side__q">${t.html(effects ? 'ask.look_effects' : 'ask.look')}</p>${by}`
        + `<p class="op-side__why">${t.html(effects ? 'ask.look_effects_why' : 'ask.look_why')}</p>`;
}

const ZONES = {
    [LOOKED]: ['look.looked_zone', 'look.looked_rule', 'look.leave'],
    [REST]: ['look.rest_zone', 'look.rest_rule', 'look.leave'],
    chosen: ['look.chosen_zone', 'look.chosen_rule', 'look.choose'],
    top: ['look.top_zone', 'look.top_rule', 'look.top'],
    bottom: ['look.bottom_zone', 'look.bottom_rule', 'look.bottom'],
    [ORDER]: ['look.effects_zone', 'look.effects_rule', null],
};

function zoneOptions(zone, look, t) {
    const [tag, rule, button] = ZONES[zone.key] ?? ['look.chosen_zone', 'look.chosen_rule', 'look.choose'];
    // La case d'une désignation dit son plafond servi, celle d'un rangement l'ordre de ses rangs.
    const ruled = zone.key === 'chosen' && look.kind === PICK ? 'look.pick_rule' : rule;
    const options = { key: zone.key, tag: t.html(tag), rule: t.html(ruled, { n: zone.max ?? '' }),
        ranked: zone.ranked, min: zone.min ?? 0 };
    if (button) {
        options.button = t.html(button);
    }
    if (Number.isInteger(zone.max)) {
        options.max = zone.max;
    }

    return options;
}
