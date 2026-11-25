/*
 * JOUER UN PERSONNAGE À L'ÉCRAN, sa moitié PURE — one-piece E6/4.7. Éprouvée par
 * `tests/js/unit/session-onepiece-play.test.js`, sans DOM ; `board-character-gesture.js` la pose sur le plateau.
 *
 * Pendant la demande `main` du joueur, un Personnage de sa main est JOUABLE exactement quand le serveur offre
 * `play_card:{carte}` pour lui (`legalActions`, E5/4.10) ; toutes les autres cartes de la main s'éteignent
 * (`.is-unplayable`, ligne 8.2 de l'épreuve). Pendant le paiement (`awaiting: pay`), la carte payée reste levée
 * (`is-peek`) et les autres sont éteintes, aucune n'étant offerte. Aucun coût n'est lu, aucune DON!! comptée : la
 * catégorie imprimée (le catalogue) dit seulement quelle carte offerte est un Personnage — un Lieu ou un Événement
 * offert n'est pas jouable à l'écran tant que sa fiche n'est pas livrée (4.11, 4.19).
 */

import { counterMarks } from './board-battle.js';

/** Le genre de l'action qui joue une carte de la main, tel que le serveur le sert (`ActionKind`, E5/4.10). */
export const PLAY_CARD = 'play_card';

/** Le genre que ce geste donne à une carte tenue, dans le vocabulaire d'`op-dnd.js` (`kindOf`). */
export const CHARACTER_KIND = 'character';

/** La catégorie imprimée d'un Personnage, telle que le catalogue la sert (`data-cards`). */
const CHARACTER = 'personnage';

/** La classe d'une carte éteinte (ligne 8.2), celle de la carte levée pendant son paiement (ligne 3.2). */
export const UNPLAYABLE = 'is-unplayable';
export const PAYING = 'is-peek fx-answer';

/** La carte qu'une action `play_card` joue : celle qu'elle désigne, recopiée. */
function playedBy(action) {
    return action.kind === PLAY_CARD && action.designates?.length === 1 ? action.designates[0] : null;
}

/**
 * Les Personnages de la main que le serveur offre de jouer : identité de la carte → identifiant de l'action à envoyer.
 *
 * @param {object[]} actions les actions offertes (`readBoard().actions`)
 * @param {object[]} hand les cartes de la main du joueur (`seat.hand.cards`)
 * @param {object} catalogue le catalogue imprimé, par numéro
 * @returns {Map<string, string>}
 */
export function playOffers(actions, hand, catalogue) {
    const offers = new Map();
    for (const action of actions ?? []) {
        const id = playedBy(action);
        const card = id === null ? null : (hand ?? []).find((one) => one.id === id);
        if (card && catalogue?.[card.number]?.category === CHARACTER) {
            offers.set(id, action.id);
        }
    }

    return offers;
}

/** Le serveur offre-t-il de jouer un Personnage de la main à la demande en cours ? */
export function offersPlay(model, catalogue) {
    const me = model.seats.find((seat) => seat.position === model.viewer);

    return me ? playOffers(model.actions, me.hand.cards, catalogue).size > 0 : false;
}

/**
 * La marque de chaque carte de la main du joueur, par identité : pendant la demande `main`, éteinte si elle n'est pas un
 * Personnage offert ; pendant son paiement, levée pour la carte payée (`payment.card`), éteinte pour les autres ;
 * pendant la demande `counter` (E6/4.8), marquée si elle est offerte en Contre, éteinte sinon. Rien hors de ces trois
 * demandes du joueur.
 *
 * @returns {Object<string, string>}
 */
export function handMarks(model, catalogue) {
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const asked = model.awaiting?.seat === model.viewer ? model.awaiting.kind : null;
    if (asked === 'counter') {
        // E6/4.8 : les Personnages de la main offerts en Contre sont marqués, les autres éteints (un Événement
        // `[Contre]` compris, sa fiche venant avec le tampon).
        return counterMarks(model, UNPLAYABLE);
    }
    if (!me || !['main', 'pay'].includes(asked)) {
        return {};
    }
    const offers = asked === 'main' ? playOffers(model.actions, me.hand.cards, catalogue) : new Map();
    const paid = asked === 'pay' ? model.payment?.card ?? null : null;
    const marks = {};
    for (const card of me.hand.cards) {
        if (!card.id) {
            continue;
        }
        if (card.id === paid) {
            marks[card.id] = PAYING;
        } else if (!offers.has(card.id)) {
            marks[card.id] = UNPLAYABLE;
        }
    }

    return marks;
}

/** Le cartouche au survol d'une destination (« Play here »), dans la langue rendue — sans prix (écart 5). */
export function playLabel(t) {
    return t.text('play.drop_label');
}

/**
 * Le geste de jouer, aux options d'`op-dnd.js` (`claims`, `kinds`, `kindOf`, `targets`, `label`, `onDrop`), écrit sur
 * des éléments OPAQUES (`idOf` lit l'identité servie d'une carte) : éprouvable sans DOM. Les destinations sont les
 * emplacements libres de la zone de Personnage du joueur et le panneau « En jeu » — ouvertes parce que l'offre nomme la
 * carte tenue ; le lâcher envoie l'identifiant servi et dit où la carte a été lâchée (`slot`, `null` sur le panneau :
 * le premier libre, écart 5).
 *
 * @param {object} p
 * @param {Map<string, string>} p.offers `playOffers()`
 * @param {function} p.idOf `idOf(element)` : l'identité servie de la carte dessinée
 * @param {function} p.slots `slots()` : les emplacements libres de la zone de Personnage, à l'instant
 * @param {*} p.panel le panneau « En jeu »
 * @param {function} p.label `label()` : le cartouche
 * @param {function} p.drop `drop({actionId, card, slot, back})` : la réponse, une fois par lâcher accepté
 */
export function playDrag({ offers, idOf, slots, panel, label, drop }) {
    let open = [];

    return {
        kinds: [CHARACTER_KIND],
        claims: (card) => offers.has(idOf(card)),
        kindOf: () => CHARACTER_KIND,
        targets(card) {
            open = offers.has(idOf(card)) ? [...slots(), panel].filter((one) => one !== null && one !== undefined) : [];

            return open;
        },
        label: () => label(),
        onDrop(card, target, kind, back) {
            const actionId = offers.get(idOf(card)) ?? null;
            if (actionId === null || !open.includes(target)) {
                return back ? back() : null;
            }
            drop({ actionId, card, slot: target === panel ? null : target, back: back ?? null });

            return null;
        },
    };
}
