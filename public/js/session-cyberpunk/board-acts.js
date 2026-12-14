/*
 * VOS GESTES, LUS DANS CE QUE LE SERVEUR OFFRE — cyberpunk E9/5.25, la section `cp-acts` de la barre latérale de
 * `cp-board-kit.html` (ADR 0825) ; E9/5.25.1 lui donne les phrases servies (ADR 0826, ADR 0827). Logique PURE, sans DOM.
 *
 * La section ne se peint qu'à la demande `main_phase` posée AU SIÈGE QUI REGARDE, sur une page qui joue : ailleurs
 * (une autre demande, le tour adverse, une partie finie, une lecture à un rang passé) elle n'existe pas, et le milieu
 * de la barre reste à la Demande déjà livrée. Rien n'y est décidé ni composé :
 *
 *   - les trois compteurs (`cp-pay`) recopient le plateau du siège qui regarde : « Eddies prêts » `board…eddies.ready`,
 *     « Legends prêtes » `board…readyLegends`, « €$ payables » `board…payable` ; un compteur non servi n'est pas peint ;
 *   - un bouton par geste de l'épreuve, dans son ordre, chacun reconnu par le `kind` servi de ses offres
 *     (`legalActions[].kind`), jamais par un libellé ni une position. Il est OFFERT si et seulement si `legalActions`
 *     porte au moins une offre de ce genre, ÉTEINT sinon ;
 *   - son sous-texte est la phrase que le serveur sert pour ce geste (`projection.acts.{play,sell,call,attack}.text`,
 *     « 5 jouables dans votre main », E9/5.25.1), recopiée telle quelle ; un geste sans phrase servie n'en a pas ;
 *   - les effets activables : UN BOUTON PAR ENTRÉE de `projection.acts.effects` (ADR 0827), dans l'ordre servi, son
 *     titre le libellé servi (« Effet {Spend} · La Fixeuse »), son sous-texte le texte servi de la ligne ; aucun
 *     bouton quand le serveur n'en sert aucun ;
 *   - « FAIT CE TOUR » (`cp-act__used`) se lit dans l'état servi du siège : `soldThisTurn` pour Sell for Turn,
 *     `calledThisTurn` pour Call a Legend (8.11.1, 11.14.2) ; le bouton est alors éteint.
 *
 * Le clic d'un bouton ne fait rien partir : la page entoure les cartes que ses offres désignent (`designatedOf()`,
 * pour un bouton d'effet la carte de SON offre), l'action partant ensuite par le geste déjà livré (le menu d'une carte,
 * le glisser).
 */

import { escape, say } from './board-html.js';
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

/**
 * Le symbole d'un geste de l'épreuve (`call`, …), tel que son bouton de VOS GESTES le peint ; `''` pour un nom inconnu.
 * E9/5.6.1 : le bouton « Call a Legend » du menu d'une Legend face cachée prend le même (ADR 0839).
 */
export function actIconHtml(name) {
    const act = ACTS.find((one) => one.name === name);

    return act ? `${SVG}${act.icon}</svg>` : '';
}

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
export function designatedOf(model, name, offerId = null) {
    const act = ACTS.find((one) => one.name === name);
    if (!act || !asked(model, true)) {
        return [];
    }
    const offers = offersOf(model, act).filter((offer) => offerId === null || offer.id === offerId);

    return [...new Set(offers.map((offer) => offer.designates[0]).filter(Boolean))];
}

/** La phrase servie d'un geste (`projection.acts.{name}.text`), ou `''`. */
function phraseOf(model, name) {
    const text = model?.acts?.[name]?.text;

    return typeof text === 'string' ? text : '';
}

/** Les effets activables servis (`projection.acts.effects`), chacun avec une offre servie du même identifiant. */
function effectsOf(model) {
    const effects = Array.isArray(model?.acts?.effects) ? model.acts.effects : [];

    return effects.filter((effect) => typeof effect?.id === 'string' && typeof effect.label === 'string'
        && model.legalActions.some((offer) => offer.id === effect.id && offer.kind === 'activate'));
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
        acts: ACTS.flatMap((act) => {
            if (act.name === 'activate') {
                return effectsOf(model).map((effect) => ({ ...act, offered: true, used: false, title: effect.label,
                    sub: typeof effect.text === 'string' ? effect.text : '', offerId: effect.id }));
            }

            return [{ ...act, offered: offersOf(model, act).length > 0,
                used: Boolean(act.used && seat?.turnActions?.[act.used]), sub: phraseOf(model, act.name),
                title: null, offerId: null }];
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
    const sub = act.sub === '' ? '' : `<small>${escape(act.sub)}</small>`;
    const tail = act.used ? `<span class="cp-act__used">${say(t, 'acts.used')}</span>`
        : (off ? '' : `<kbd>${escape(act.key)}</kbd>`);
    const title = act.title === null ? say(t, `acts.${act.name}`) : escape(act.title);
    const effect = act.offerId === null ? '' : ` data-side-effect="${escape(act.offerId)}"`;

    return `<li><button type="button" class="cp-act" data-side-act="${act.name}"${effect} aria-pressed="false"`
        + `${off ? ' disabled' : ''}>${SVG}${act.icon}</svg><span><b>${title}</b>${sub}</span>${tail}</button></li>`;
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
