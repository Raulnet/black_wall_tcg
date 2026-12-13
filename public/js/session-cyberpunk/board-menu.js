/*
 * LE MENU D'ACTIONS, LU DANS CE QUE LE SERVEUR OFFRE — cyberpunk E9/5.4, le menu M de `cp-board-kit.html`
 * (`cp-play.js`, guide des animations §6 bis). Logique PURE, sans DOM.
 *
 * Le menu d'une CIBLE liste les offres de `legalActions` qui la DÉSIGNENT (`designates`, recopié par
 * `board-read.js`), DANS L'ORDRE SERVI, chacune sous son libellé servi, puis « Info » pour une carte face visible. Il ne
 * calcule rien : une action absente de `legalActions` n'y est pas, et rien n'est éteint, trié ni écarté. Trois cibles :
 *
 *   - une CARTE, par son identité servie (`data-id`, `s0-m04`) : ses offres, puis « Info » ;
 *   - une ZONE, par la place que le vocabulaire du plugin lui donne (`data-place`, `s1-gig` : le Gig area d'un siège,
 *     la cible d'une attaque qui n'est pas une Unit) : ses offres, sans « Info » ;
 *   - le TOUR (le bandeau du tour) : les offres qui ne désignent RIEN (`pass_turn`), sans « Info ».
 *
 * Une offre qui désigne DEUX choses (`attack:s0-m04,s1-gig`, l'attaquant et sa cible) est dans le menu de chacune, son
 * libellé servi suivi du nom de l'AUTRE (« Attaquer · Rival Gigs ») : deux attaques d'une même Unit ne se lisent pas
 * sous le même mot. Le nom est celui que l'écran peint déjà (le catalogue servi, le texte d'une zone).
 *
 * Les offres ne sont lues que pour une demande posée au siège qui regarde (`awaiting.seat` = `viewer`) : ce sont les
 * siennes. Ailleurs, et sur une page qui ne joue pas (`?sequence=N`), une carte n'offre que « Info ».
 *
 * La forme rendue est celle que `CpPlay.bind(plateau, {offer})` attend (`cp-play.js`) : `{actions, dests}`, chaque
 * action `{key, label, cost, ok}` — `key` est l'identifiant servi (ou `INFO`), `ok` toujours `true` (le serveur ne
 * sert que ce qui est légal), `cost` `null` (le prix n'est pas servi par l'offre), `dests` vide (les destinations du
 * glisser, E9/5.17, sont lues par `board-drop.js` et posées par `board-play.js`).
 */

import { plain } from './board-html.js';
import { sideOf } from './board-read.js';

/** La clef de l'entrée « Info », qui n'est jamais un identifiant d'action servi (ils portent un `kind`). */
export const INFO = '#info';

/** La cible « le tour ». */
export const TURN = { kind: 'turn', key: null };

/** Une place de Gig area dans le vocabulaire du plugin (`Designation`, 9.3.2.2) : `s{n}-gig`. */
const GIG_AREA = /^s(\d+)-gig$/;

/** La place servie du Gig area d'un siège : ce que l'écran pose en `data-place` sur la zone qu'il peint. */
export function gigPlace(seat) {
    return Number.isInteger(seat) ? `s${seat}-gig` : null;
}

/**
 * Les offres d'une cible, dans l'ordre servi.
 *
 * @param {object} model le modèle de `readBoard()`
 * @param {{kind: string, key: string|null}} target
 * @returns {object[]}
 */
export function offersOf(model, target) {
    const asked = model?.awaiting;
    if (!asked || model.result || model.viewer === null || asked.seat !== model.viewer) {
        return [];
    }
    if (target.kind === 'turn') {
        return model.legalActions.filter((offer) => offer.designates.length === 0);
    }

    return model.legalActions.filter((offer) => offer.designates.includes(target.key));
}

/** Une carte servie, cherchée dans les zones des deux sièges par son identité. */
export function instanceOf(model, id) {
    for (const seat of model?.seats ?? []) {
        for (const cards of Object.values(seat.zones)) {
            const found = cards.find((card) => card?.id === id);
            if (found) {
                return { card: found, seat };
            }
        }
    }

    return null;
}

/** Le nom que l'écran peint d'une chose désignée : une carte face visible, un Gig area ; sinon la clef servie. */
export function nameOf(model, key, ctx) {
    const gig = GIG_AREA.exec(key);
    if (gig) {
        return plain(ctx.t, `gigs.${sideOf(model, Number(gig[1]))}`);
    }
    const found = instanceOf(model, key)?.card ?? null;
    if (found && !found.hidden && found.card) {
        return ctx.cards?.[found.card]?.name ?? found.card;
    }

    return found ? plain(ctx.t, 'card.facedown') : key;
}

function entryOf(model, offer, target, ctx) {
    const label = offer.label ?? offer.id;
    const others = offer.designates.filter((key) => key !== target.key);
    const named = others.length === 0 ? label : `${label} · ${others.map((key) => nameOf(model, key, ctx)).join(' · ')}`;

    return { key: offer.id, label: named, cost: null, ok: true, rule: offer.rule };
}

/**
 * Le menu d'une cible, dans la forme de `CpPlay` (`offer(carte)`).
 *
 * @param {object} model
 * @param {{kind: string, key: string|null}} target
 * @param {{cards: object, t: object}} ctx
 * @param {boolean} live la page joue (elle n'est pas ouverte à un rang passé)
 * @returns {{actions: object[], dests: object[]}}
 */
export function menuOf(model, target, ctx, live = true) {
    const actions = (live ? offersOf(model, target) : []).map((offer) => entryOf(model, offer, target, ctx));
    const shown = target.kind === 'card' ? instanceOf(model, target.key)?.card : null;
    if (shown && !shown.hidden && shown.card) {
        actions.push({ key: INFO, label: plain(ctx.t, 'menu.info'), cost: null, ok: true, rule: null });
    }

    return { actions, dests: [] };
}
