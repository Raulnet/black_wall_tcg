/*
 * VOS GESTES, LUS DANS CE QUE LE SERVEUR OFFRE — cyberpunk E9/5.25, la section `cp-acts` de la barre latérale de
 * `cp-board-kit.html` (ADR 0825). Logique PURE, sans DOM.
 *
 * La section ne se peint qu'à la demande `main_phase` posée AU SIÈGE QUI REGARDE, sur une page qui joue : ailleurs
 * (une autre demande, le tour adverse, une partie finie, une lecture à un rang passé) elle n'existe pas, et le milieu
 * de la barre reste à la Demande déjà livrée. Rien n'y est décidé :
 *
 *   - les trois compteurs (`cp-pay`) recopient le plateau du siège qui regarde : « Eddies prêts » `board…eddies.ready`,
 *     « Legends prêtes » `board…readyLegends`, « €$ payables » `board…payable` ; un compteur non servi n'est pas peint ;
 *   - un bouton par geste de l'épreuve, dans son ordre, chacun reconnu par le `kind` servi de ses offres
 *     (`legalActions[].kind`), jamais par un libellé ni une position. Il est OFFERT si et seulement si `legalActions`
 *     porte au moins une offre de ce genre, ÉTEINT sinon ;
 *   - son sous-texte nomme les cartes que ses offres désignent en premier (`designates[0]`, l'acteur : la carte jouée,
 *     vendue, l'Unit qui attaque), chacune une fois, par le nom que le catalogue du gabarit lui donne ; une carte
 *     cachée (le dos d'une Legend que `call_legend` désigne par sa place) n'a pas de nom et n'est pas écrite. Aucun
 *     compte n'est écrit : « 5 jouables », « 4 cartes à Sell Tag » de l'épreuve ne sont pas servis ;
 *   - « FAIT CE TOUR » (`cp-act__used`) se lit dans l'état servi du siège : `soldThisTurn` pour Sell for Turn,
 *     `calledThisTurn` pour Call a Legend (8.11.1, 11.14.2) ; le bouton est alors éteint.
 *
 * Le clic d'un bouton ne fait rien partir : la page entoure les cartes que ses offres désignent (`designatedOf()`),
 * l'action partant ensuite par le geste déjà livré (le menu d'une carte, le glisser).
 */

import { escape, say } from './board-html.js';
import { instanceOf } from './board-menu.js';
import { MAIN_PHASE } from './board-pass.js';

const SVG = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
    + ' stroke-linecap="round" stroke-linejoin="round">';

/** Les gestes de l'épreuve, dans son ordre : les genres servis qui les fondent, leur touche, leur icône. */
export const ACTS = [
    { name: 'play', kinds: ['play_unit', 'play_gear', 'play_program', 'play_legend'], key: 'J',
        icon: '<rect x="6" y="3" width="12" height="18" rx="2"/><path d="M10 12h4M12 10v4"/>' },
    { name: 'sell', kinds: ['sell_for_turn'], key: 'S', used: 'sold',
        icon: '<path d="M12 3v18"/><path d="M17 7H9.5a3 3 0 0 0 0 6h5a3 3 0 0 1 0 6H6"/>' },
    { name: 'call', kinds: ['call_legend'], key: 'C', used: 'called',
        icon: '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 9l6 6M15 9l-6 6"/>' },
    { name: 'attack', kinds: ['attack'], key: 'A',
        icon: '<path d="M14.5 17.5L3 6V3h3l11.5 11.5"/><path d="M13 19l6-6M16 16l4 4M19 21l2-2"/>' },
    { name: 'activate', kinds: ['activate'], key: 'E',
        icon: '<path d="M3 12a9 9 0 1 0 9-9"/><path d="M3 4v5h5"/>' },
];

/** Le geste d'une touche (`J`, `S`, `C`, `A`, `E`), ou `undefined`. */
export function actOfKey(key) {
    return ACTS.find((act) => act.key === String(key ?? '').toUpperCase());
}

/** La demande `main_phase` est-elle posée au siège qui regarde, sur une page qui joue ? */
function asked(model, live) {
    const open = model?.awaiting;

    return live !== false && Boolean(open) && !model.result && open.kind === MAIN_PHASE && model.viewer !== null
        && open.seat === model.viewer;
}

/** Les offres servies d'un geste, dans l'ordre servi. */
function offersOf(model, act) {
    return model.legalActions.filter((offer) => act.kinds.includes(offer.kind));
}

/**
 * Ce que les offres d'un geste désignent en premier, chacun une fois, dans l'ordre servi : les identités et places
 * que la page entoure au clic.
 *
 * @param {object} model le modèle de `readBoard()`
 * @param {string} name le nom du geste (`play`, `sell`, …)
 * @returns {string[]}
 */
export function designatedOf(model, name) {
    const act = ACTS.find((one) => one.name === name);
    if (!act || !asked(model, true)) {
        return [];
    }

    return [...new Set(offersOf(model, act).map((offer) => offer.designates[0]).filter(Boolean))];
}

/** Le nom peint d'une carte face visible désignée, ou `null` (une place, une carte cachée). */
function cardName(model, id, ctx) {
    const card = instanceOf(model, id)?.card ?? null;

    return card && !card.hidden && card.card ? (ctx.cards?.[card.card]?.name ?? null) : null;
}

/**
 * Les gestes du siège qui regarde, ou `null` quand la section n'a pas lieu d'être.
 *
 * @returns {{seat: object, acts: object[]}|null}
 */
export function actsOf(model, ctx, live = true) {
    if (!asked(model, live)) {
        return null;
    }
    const seat = model.seats.find((one) => one.seat === model.viewer) ?? null;

    return {
        seat,
        acts: ACTS.map((act) => {
            const offers = offersOf(model, act);
            const names = [...new Set(designatedOf(model, act.name).map((id) => cardName(model, id, ctx))
                .filter(Boolean))];

            return { ...act, offered: offers.length > 0, used: Boolean(act.used && seat?.turnActions?.[act.used]),
                names };
        }),
    };
}

function payHtml(seat, t) {
    const cells = [
        ['pay.eddies', seat?.eddies?.ready ?? null, ' class="is-eddie"'],
        ['pay.legends', seat?.readyLegends ?? null, ''],
        ['pay.payable', seat?.payable ?? null, ''],
    ].filter(([, value]) => Number.isInteger(value));

    return `<div class="cp-pay" data-pay>${cells.map(([key, value, cls]) => `<div data-pay-cell="${key}">`
        + `<small>${say(t, key)}</small><b${cls}>${escape(value)}</b></div>`).join('')}</div>`;
}

function actHtml(act, t) {
    const off = !act.offered || act.used;
    const sub = act.names.length === 0 ? '' : `<small>${escape(act.names.join(', '))}</small>`;
    const tail = act.used ? `<span class="cp-act__used">${say(t, 'acts.used')}</span>`
        : (off ? '' : `<kbd>${escape(act.key)}</kbd>`);

    return `<li><button type="button" class="cp-act" data-side-act="${act.name}" aria-pressed="false"${off ? ' disabled'
        : ''}>${SVG}${act.icon}</svg><span><b>${say(t, `acts.${act.name}`)}</b>${sub}</span>${tail}</button></li>`;
}

/**
 * Le contenu de la section VOS GESTES, ou `''` quand elle n'a pas lieu d'être.
 *
 * @param {object} model
 * @param {{cards: object, t: object}} ctx
 * @param {boolean} live `false` pour une page ouverte à un rang passé
 */
export function actsHtml(model, ctx, live = true) {
    const read = actsOf(model, ctx, live);
    if (!read) {
        return '';
    }

    return `<div class="cp-side__head"><b>${say(ctx.t, 'acts.title')}</b><span>${say(ctx.t, 'acts.hint')}</span></div>`
        + `${payHtml(read.seat, ctx.t)}<ul class="cp-acts">${read.acts.map((act) => actHtml(act, ctx.t)).join('')}</ul>`;
}
