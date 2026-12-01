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
 *   - DÉFAUSSER DE SA MAIN (ADR 0479, B16, E6/4.16.1) : une demande `target` dont le verbe servi est `trash`
 *     (`awaiting.verb`, E5/4.23.1) et dont les candidates sont toutes dans la main du joueur. Deux cases, celles de
 *     l'épreuve : « Your hand » (toute la main, venue de la main ; une carte que l'offre ne nomme pas y reste) et la
 *     Défausse, dont le libellé et la règle sont ceux de la destination et de l'ordre servis. Les tailles et la
 *     réponse sont celles de REGARDER ET GARDER : l'action énumérée, « Choose nothing » pour zéro, sinon la grammaire
 *     de l'arrangement, dans l'ordre des rangs ;
 *   - DÉSIGNER HORS DU PLATEAU (ADR 0485 point 2, E6/4.17.2) : une demande `target` dont une candidate n'est dessinée
 *     nulle part — l'identité offerte n'est dans aucune zone servie au lecteur (le dessus du deck, `EB05-010`,
 *     `EB05-055`), c'est une DON!! du deck DON!! (`don[].state: deck`, `OP17-073`), ou une carte d'une Défausse, que le
 *     plateau dessine en pile (`EB05-047`, `OP17-081`). Les candidates sont posées dans la fenêtre, dans l'ordre servi :
 *     une carte de dos, une DON!! de dos, une carte servie de face quand elle l'est ; deux cases, « Offered » et
 *     « Chosen ». L'écran ne sait pas quelle carte c'est et ne le devine pas : il envoie l'identifiant offert tel quel
 *     (l'action énumérée, la grammaire de l'arrangement), et le refus servi (`choose_nothing`) a son bouton au pied de
 *     la fenêtre (« Choose nothing », Échap) ;
 *   - L'ORDRE DE SES EFFETS (6.7, 6.12, B9) : une demande `order`, ses `entries` — la carte et le texte de l'effet,
 *     servi en anglais (E5/4.23, option A) — dans une case de rangs. La réponse est l'action `resolve_first` de
 *     l'entrée au rang 1 : `entries` suit l'ordre de l'offre, une entrée par action.
 *
 * Une case d'`awaiting.zones` qui sert sa destination et le sens de son ordre (`destination`, `order`, E5/4.23.1, ADR
 * 0485 point 3) les écrit, un libellé du pool par valeur, à la place de « Chosen » et « No. 1 placed first » ; une
 * valeur hors des deux vocabulaires lève, comme un genre de mouvement inconnu ; sans elles (`null`), la case garde ses
 * libellés d'avant.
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

/** Les quatre genres de fenêtre. */
export const PICK = 'pick';
export const RANGE = 'range';
export const EFFECTS = 'effects';
export const DISCARD = 'discard';
export const UNSEEN = 'unseen';

/** Ce qu'une candidate non dessinée montre dans la fenêtre : une carte de dos, une DON!! de dos (E6/4.17.2). */
export const BACK = 'back';
export const DON = 'don';

/** Le bouton du refus servi au pied de la fenêtre (`OpLook`, `actions`) : il envoie `choose_nothing` tel quel. */
export const NOTHING = 'nothing';

/** Les zones servies que le plateau dessine en pile, sans une carte à désigner : le deck DON!!, une Défausse. */
const OFF_BOARD = [DON, 'trash'];

/** Les clefs des cases que l'écran ajoute à celles qu'`awaiting.zones` sert. */
export const LOOKED = 'looked';
export const REST = 'rest';
export const UNSHOWN = 'unseen';

/** Les deux cases de la fenêtre de défausse, celles de l'épreuve (B16) : la main gardée, la Défausse. */
export const KEPT = 'hand';
export const TRASHED = 'trash';

/** Les cases qui ne comptent pas dans la réponse : les cartes laissées, gardées ou non rangées. */
const LEFT = [LOOKED, REST, KEPT, UNSHOWN];

/**
 * Les deux vocabulaires fermés d'une case servie (`awaiting.zones[].destination`, `.order`, E5/4.23.1) : chaque valeur
 * a son libellé au pool (`look.destination_{valeur}`, `look.order_{valeur}`).
 */
export const DESTINATIONS = ['deck_top', 'deck_bottom', 'life_top', 'life_bottom', 'life', 'trash'];
export const ORDERS = ['first_on_top', 'last_at_bottom', 'last_on_top'];

/**
 * La destination et l'ordre servis d'une case, recopiés seulement quand ils le sont (`{}` sinon : la case d'un lecteur
 * à qui ils sont tus garde sa forme d'avant) ; une valeur hors vocabulaire lève `unknown_destination:…`,
 * `unknown_order:…`.
 */
function placeOf(zone) {
    const place = {};
    for (const [key, known] of [['destination', DESTINATIONS], ['order', ORDERS]]) {
        const value = zone?.[key] ?? null;
        if (value === null) {
            continue;
        }
        if (!known.includes(value)) {
            throw new Error(`unknown_${key}:${value}`);
        }
        place[key] = value;
    }

    return place;
}

/**
 * La fenêtre que la demande servie au joueur appelle, ou `null` (le panneau, ou une forme que l'écran ne sait pas
 * poser) : `{kind, cards: [{id, number, from, offered}], zones: [{key, min, max, ranked, destination?, order?}], start,
 * sizes, required, sides, request, entries}`.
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
        // Les DON!! du deck DON!! : servies par leur identité, sans numéro — la zone les dessine en pile.
        (seat.donDeck ?? []).filter((id) => !cards.has(id))
            .forEach((id) => cards.set(id, { id, number: null, from: DON }));
    }

    return cards;
}

/**
 * Désigner hors du plateau (E6/4.17.2) : chaque candidate dans l'ordre servi, de face quand elle est servie de face, sinon
 * de dos — une DON!! quand elle est une DON!! servie du deck DON!!, une carte sinon (`face`) ; « Not shown », puis
 * « Chosen ». Les tailles et la réponse sont celles de REGARDER ET GARDER.
 */
function unseenOf(model, request, served) {
    const sizes = [...(request.nothing ? [0] : []), ...request.sizes];
    const cards = request.candidates.map((id) => {
        const card = served.get(id) ?? null;
        const face = card?.number ? null : card?.from === DON ? DON : BACK;

        return { id, number: card?.number ?? null, from: card?.from ?? null, face, offered: true };
    });

    return {
        kind: UNSEEN, request, sizes, required: request.required, sides: false, start: UNSHOWN, cards,
        zones: [{ key: UNSHOWN, min: 0, max: null, ranked: false },
            { key: 'chosen', min: Math.min(...sizes), max: Math.max(...sizes), ranked: request.arranged !== null }],
    };
}

function pickOf(model) {
    const request = targetShape(model);
    const served = servedCards(model);
    if (request?.discard) {
        return discardOf(model, request, served);
    }
    if (request === null) {
        return null;
    }
    if (request.candidates.some((id) => !served.has(id) || OFF_BOARD.includes(served.get(id).from))) {
        return unseenOf(model, request, served);
    }
    if (request.candidates.some((id) => served.get(id)?.from !== 'deck')) {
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

/**
 * Défausser de sa main (ADR 0479, B16) : toute la main du joueur, venue de la main, la Défausse en seconde case. Sa
 * destination et son ordre sont ceux de la case servie quand `awaiting.zones` en sert une seule ; la Défausse sinon, le
 * verbe servi le disant (`trash`), sans ordre écrit.
 */
function discardOf(model, request, served) {
    const hand = [...served.values()].filter((card) => card.from === 'hand');
    const sizes = [...(request.nothing ? [0] : []), ...request.sizes];
    const asked = model.awaiting.zones ?? [];
    const zone = asked.length === 1 ? asked[0] : null;

    return {
        kind: DISCARD, request, sizes, required: request.required, sides: false, start: KEPT,
        cards: hand.map((card) => ({ ...card, offered: request.candidates.includes(card.id) })),
        zones: [{ key: KEPT, min: 0, max: null, ranked: false },
            { key: TRASHED, min: Math.min(...sizes), max: Math.max(...sizes), ranked: zone?.ranked ?? true,
                destination: TRASHED, ...placeOf(zone) }],
    };
}

function rangeOf(model, arranged) {
    const served = servedCards(model);
    const cards = arranged.candidates.map((id) => served.get(id) ?? null);
    if (cards.some((card) => card === null) || arranged.sizes.length === 0) {
        return null;
    }
    const zones = (model.awaiting.zones ?? []).filter((zone) => typeof zone?.key === 'string')
        .map((zone) => ({ key: zone.key, min: zone.min ?? 0, max: zone.max ?? null, ranked: zone.ranked !== false,
            ...placeOf(zone) }));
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
    const placed = look.zones.filter((zone) => !LEFT.includes(zone.key))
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
    if (!card.offered && !LEFT.includes(key)) {
        return 'look.not_offered';
    }

    return look.required.includes(id) && LEFT.includes(key) ? 'look.required' : null;
}

/**
 * L'identifiant qui répond par la répartition rendue (`{case: [identités dans l'ordre des rangs]}`), `null` tant
 * qu'elle n'en est pas une : celui de l'offre, ou celui que la grammaire de l'arrangement écrit ; le bouton du refus
 * (`action` = `nothing`) envoie le refus servi.
 */
export function lookAnswer(look, placed, action = 'ok') {
    if (action === NOTHING) {
        return look.request?.nothing ?? null;
    }
    if (look.kind === EFFECTS) {
        const first = (placed[ORDER] ?? [])[0];

        return look.entries.some((entry) => entry.id === first) ? first : null;
    }
    const counts = Object.fromEntries(Object.entries(placed).map(([key, ids]) => [key, ids.length]));
    if (lookProblem(look, counts) !== null) {
        return null;
    }
    if ([PICK, DISCARD, UNSEEN].includes(look.kind)) {
        const chosen = (look.kind === DISCARD ? placed[TRASHED] : placed.chosen) ?? [];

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
    const title = { [PICK]: 'look.pick_title', [RANGE]: 'look.range_title', [EFFECTS]: 'look.effects_title',
        [UNSEEN]: 'look.unseen_title' };
    // La défausse se dit par son compte servi, « jusqu'à » compris (B16) : « Trash 2 card(s) ».
    const upTo = look.kind === DISCARD && model.awaiting.upTo === true ? '_up_to' : '';
    const n = look.kind === DISCARD ? discardCount(look, model) : null;
    const options = {
        title: look.kind === DISCARD ? t.html(`look.discard_title${upTo}`, { n }) : t.html(title[look.kind]),
        // `OpLook` écrit ces textes en balisage : le nom et le texte servis s'échappent.
        source: look.kind === EFFECTS ? t.html('look.effects_source') : escapeHtml(sourceName),
        lead: leadOf(look, t, text, upTo, n),
        zones, start: look.start,
        layout: zones.length === 3 ? 'side' : 'rows',
        actions: [{ key: 'ok', label: t.html('look.confirm'), kbd: t.html('look.key_confirm') }],
    };
    if (look.kind === UNSEEN && look.request.nothing) {
        // Le refus servi garde son bouton (E6/4.17.2) : « Choose nothing », Échap, l'identifiant servi tel quel.
        options.actions.push({ key: NOTHING, label: t.html('ask.effect_nothing'), kbd: t.html('ask.key_cancel'),
            ghost: true });
    }
    if (!options.lead) {
        delete options.lead;
    }

    return options;
}

/** Le nombre de cartes à défausser : celui que la demande sert (`amount`), sinon la plus grande taille servie. */
function discardCount(look, model) {
    return Number.isInteger(model.awaiting.amount) ? model.awaiting.amount : Math.max(...look.sizes);
}

/** Le texte d'ouverture : celui des effets, la consigne de la défausse (B16), sinon le texte servi de l'effet. */
function leadOf(look, t, text, upTo, n) {
    if (look.kind === EFFECTS) {
        return t.html('look.effects_lead');
    }

    return look.kind === DISCARD ? t.html(`look.discard_lead${upTo}`, { n }) : text && escapeHtml(text);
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
    if (look.kind === DISCARD) {
        // « Défaussez N cartes » (B16) : le compte servi, « jusqu'à » compris.
        const upTo = model.awaiting.upTo === true ? '_up_to' : '';

        return `<p class="op-side__q">${t.html(`ask.trash_hand${upTo}`, { n: discardCount(look, model) })}</p>${by}`
            + `<p class="op-side__why">${t.html('ask.trash_hand_why')}</p>`;
    }

    const why = effects ? 'ask.look_effects_why' : look.kind === UNSEEN ? 'ask.unseen_why' : 'ask.look_why';

    return `<p class="op-side__q">${t.html(effects ? 'ask.look_effects' : 'ask.look')}</p>${by}`
        + `<p class="op-side__why">${t.html(why)}</p>`;
}

const ZONES = {
    [LOOKED]: ['look.looked_zone', 'look.looked_rule', 'look.leave'],
    [UNSHOWN]: ['look.unseen_zone', 'look.unseen_rule', 'look.leave'],
    [REST]: ['look.rest_zone', 'look.rest_rule', 'look.leave'],
    chosen: ['look.chosen_zone', 'look.chosen_rule', 'look.choose'],
    top: ['look.top_zone', 'look.top_rule', 'look.top'],
    bottom: ['look.bottom_zone', 'look.bottom_rule', 'look.bottom'],
    [ORDER]: ['look.effects_zone', 'look.effects_rule', null],
    [KEPT]: ['look.hand_zone', 'look.hand_rule', 'look.keep'],
    [TRASHED]: ['look.destination_trash', null, 'look.discard'],
};

function zoneOptions(zone, look, t) {
    const [tag, rule, button] = ZONES[zone.key] ?? ['look.chosen_zone', 'look.chosen_rule', 'look.choose'];
    // La case d'une désignation dit son plafond servi, celle d'un rangement l'ordre de ses rangs ; une case qui sert sa
    // destination et son ordre les écrit (E6/4.16.1).
    const ruled = zone.key === 'chosen' && [PICK, UNSEEN].includes(look.kind) ? 'look.pick_rule' : rule;
    const tagged = zone.destination ? `look.destination_${zone.destination}` : tag;
    const said = zone.order ? `look.order_${zone.order}` : ruled;
    const options = { key: zone.key, tag: t.html(tagged), rule: said ? t.html(said, { n: zone.max ?? '' }) : '',
        ranked: zone.ranked, min: zone.min ?? 0 };
    if (button) {
        options.button = t.html(button);
    }
    if (Number.isInteger(zone.max)) {
        options.max = zone.max;
    }

    return options;
}
