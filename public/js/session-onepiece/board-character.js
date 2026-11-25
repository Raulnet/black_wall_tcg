/*
 * JOUER UNE CARTE DE LA MAIN À L'ÉCRAN — un Personnage, un Lieu, un Événement —, sa moitié PURE — one-piece E6/4.7,
 * E6/4.11, E6/4.19. Éprouvée par `tests/js/unit/session-onepiece-play.test.js`, `session-onepiece-stage.test.js` et
 * `session-onepiece-event.test.js`, sans DOM ;
 * `board-character-gesture.js` la pose sur le plateau.
 *
 * Pendant la demande `main` du joueur, un Personnage, un Lieu ou un Événement de sa main est JOUABLE exactement quand
 * le serveur offre `play_card:{carte}` pour lui (`legalActions`, E5/4.10) ; toutes les autres cartes de la main
 * s'éteignent (`.is-unplayable`, ligne 8.2 de l'épreuve). Pendant le paiement (`awaiting: pay`), la carte payée reste
 * levée (`is-peek`) et les autres sont éteintes, aucune n'étant offerte ; pendant la demande `discard_character` (le
 * sixième Personnage, E6/4.11), la carte payée — celle dont la demande parle (`awaiting.about`) — reste levée de même.
 * Aucun coût n'est lu, aucune DON!! comptée : la catégorie imprimée (le catalogue) dit seulement quel GESTE prend la
 * carte offerte — ses destinations et son cartouche. Un Événement offert (E6/4.19) se joue au clic, ou glissé sur le
 * panneau « En jeu », sa seule destination (§ 6 bis de l'épreuve : « toute carte : le panneau ») ; le tampon est celui
 * de la 4.7. Pendant la demande `counter`, un Événement `[Contre]` offert (`counter_event`) reste ÉTEINT : le tampon
 * d'un Contre n'est pas servi aux routes (`payment_not_served`, E5/4.25, question 3), le geste serait refusé.
 */

import { counterMarks } from './board-battle.js';
import { DISCARD_CHARACTER, waitingCard } from './board-discard.js';

/** Le genre de l'action qui joue une carte de la main, tel que le serveur le sert (`ActionKind`, E5/4.10). */
export const PLAY_CARD = 'play_card';

/** Les genres que ce geste donne à une carte tenue, dans le vocabulaire d'`op-dnd.js` (`kindOf`). */
export const CHARACTER_KIND = 'character';
export const STAGE_KIND = 'stage';
export const EVENT_KIND = 'event';

/** La catégorie imprimée d'un Personnage, d'un Lieu, d'un Événement (`data-cards`) → son genre de geste. */
const KINDS = { personnage: CHARACTER_KIND, lieu: STAGE_KIND, evenement: EVENT_KIND };

/** Le cartouche de chaque genre, sans prix (écart 5 de la 4.7 : l'offre ne sert pas le coût avec l'action). */
const LABELS = {
    [CHARACTER_KIND]: 'play.drop_label',
    [STAGE_KIND]: 'play.stage_label',
    [EVENT_KIND]: 'play.event_label',
};

/** La classe d'une carte éteinte (ligne 8.2), celle de la carte levée pendant son paiement (ligne 3.2). */
export const UNPLAYABLE = 'is-unplayable';
export const PAYING = 'is-peek fx-answer';

/** La carte qu'une action `play_card` joue : celle qu'elle désigne, recopiée. */
function playedBy(action) {
    return action.kind === PLAY_CARD && action.designates?.length === 1 ? action.designates[0] : null;
}

/**
 * Les Personnages, les Lieux et les Événements de la main que le serveur offre de jouer : identité de la carte →
 * identifiant de l'action à envoyer.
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
        if (card && playKind(card, catalogue) !== null) {
            offers.set(id, action.id);
        }
    }

    return offers;
}

/** Le genre de geste d'une carte de la main (`character`, `stage`, `event`), lu sur sa catégorie ; `null` sinon. */
export function playKind(card, catalogue) {
    return KINDS[catalogue?.[card?.number]?.category] ?? null;
}

/** Le serveur offre-t-il de jouer une carte de la main (Personnage, Lieu, Événement) à la demande en cours ? */
export function offersPlay(model, catalogue) {
    const me = model.seats.find((seat) => seat.position === model.viewer);

    return me ? playOffers(model.actions, me.hand.cards, catalogue).size > 0 : false;
}

/**
 * La marque de chaque carte de la main du joueur, par identité : pendant la demande `main`, éteinte si elle n'est pas
 * une carte offerte ; pendant son paiement, levée pour la carte payée (`payment.card`), éteinte pour les autres ;
 * pendant la demande `counter` (E6/4.8), marquée si elle est offerte en Contre, éteinte sinon. Rien hors de ces trois
 * demandes du joueur.
 *
 * @returns {Object<string, string>}
 */
export function handMarks(model, catalogue) {
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const asked = model.awaiting?.seat === model.viewer ? model.awaiting.kind : null;
    if (asked === 'counter') {
        // E6/4.8 : les Personnages de la main offerts en Contre sont marqués, les autres éteints — un Événement
        // `[Contre]` offert compris (E6/4.19) : son tampon n'est pas servi aux routes, le geste serait refusé.
        return counterMarks(model, UNPLAYABLE);
    }
    if (!me || !['main', 'pay', DISCARD_CHARACTER].includes(asked)) {
        return {};
    }
    const offers = asked === 'main' ? playOffers(model.actions, me.hand.cards, catalogue) : new Map();
    // La carte payée, levée : pendant le tampon, et sous la demande du sixième Personnage (E6/4.11).
    const paid = asked === 'pay' ? model.payment?.card ?? null : waitingCard(model);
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

/**
 * Le cartouche au survol d'une destination, dans la langue rendue — sans prix (écart 5 de la 4.7) : « Play here » pour
 * un Personnage, « Play the Stage » pour un Lieu (E6/4.11), « Play the Event » pour un Événement (E6/4.19).
 */
export function playLabel(t, kind = CHARACTER_KIND) {
    return t.text(LABELS[kind] ?? LABELS[CHARACTER_KIND]);
}

/** Les places d'un genre : les emplacements libres, l'emplacement de Lieu, aucune (l'Événement) ; puis le panneau. */
function placesOf(kind, slots, stage) {
    if (kind === EVENT_KIND) {
        return [];
    }

    return kind === STAGE_KIND ? [stage()] : slots();
}

/**
 * Le geste de jouer, aux options d'`op-dnd.js` (`claims`, `kinds`, `kindOf`, `targets`, `label`, `onDrop`), écrit sur
 * des éléments OPAQUES (`idOf` lit l'identité servie d'une carte) : éprouvable sans DOM. Les destinations d'un
 * Personnage sont les emplacements libres de sa zone et le panneau « En jeu » ; celles d'un Lieu, l'emplacement de Lieu
 * — vide ou occupé : le Lieu en place part au Trash (3.8.5.1) — et le panneau (démo D de l'épreuve) ; celle d'un
 * Événement, le panneau seul (E6/4.19, § 6 bis) ; toutes ouvertes
 * parce que l'offre nomme la carte tenue. Le lâcher envoie l'identifiant servi et dit où un Personnage a été lâché
 * (`slot`, `null` sur le panneau, pour un Lieu ou un Événement : le premier libre, écart 5 de la 4.7).
 *
 * @param {object} p
 * @param {Map<string, string>} p.offers `playOffers()`
 * @param {function} p.idOf `idOf(element)` : l'identité servie de la carte dessinée
 * @param {function} [p.kindOf] `kindOf(element)` : son genre de geste (`playKind()`), `character` à défaut
 * @param {function} p.slots `slots()` : les emplacements libres de la zone de Personnage, à l'instant
 * @param {function} [p.stage] `stage()` : l'emplacement de Lieu du joueur, `null` s'il n'est pas dessiné
 * @param {*} p.panel le panneau « En jeu »
 * @param {function} p.label `label(kind)` : le cartouche
 * @param {function} p.drop `drop({actionId, card, slot, back})` : la réponse, une fois par lâcher accepté
 */
export function playDrag({ offers, idOf, kindOf = () => CHARACTER_KIND, slots, stage = () => null, panel, label,
    drop }) {
    let open = [];
    const kind = (card) => ([STAGE_KIND, EVENT_KIND].includes(kindOf(card)) ? kindOf(card) : CHARACTER_KIND);

    return {
        kinds: [CHARACTER_KIND, STAGE_KIND, EVENT_KIND],
        claims: (card) => offers.has(idOf(card)),
        kindOf: (card) => kind(card),
        targets(card) {
            const places = placesOf(kind(card), slots, stage);
            open = offers.has(idOf(card)) ? [...places, panel].filter((one) => one !== null && one !== undefined) : [];

            return open;
        },
        label: (card, held) => label(card ? kind(card) : held ?? CHARACTER_KIND),
        onDrop(card, target, held, back) {
            const actionId = offers.get(idOf(card)) ?? null;
            if (actionId === null || !open.includes(target)) {
                return back ? back() : null;
            }
            const slot = target === panel || kind(card) !== CHARACTER_KIND ? null : target;
            drop({ actionId, card, slot, back: back ?? null });

            return null;
        },
    };
}
