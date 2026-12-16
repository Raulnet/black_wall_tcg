/*
 * LE MENU D'ACTIONS, LU DANS CE QUE LE SERVEUR OFFRE — cyberpunk E9/5.4, le menu M de `cp-board-kit.html`
 * (`cp-play.js`, guide des animations §6 bis). Logique PURE, sans DOM.
 *
 * Le menu d'une CIBLE liste les offres de `legalActions` qui la DÉSIGNENT (`designates`, recopié par
 * `board-read.js`), DANS L'ORDRE SERVI, chacune sous son libellé servi, puis « Info » pour une carte face visible. Il ne
 * calcule rien : une action absente de `legalActions` n'y est pas (sauf l'attaque éteinte que le plateau sert, plus
 * bas), et rien n'est trié ni écarté. Trois cibles :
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
 * action `{key, label, cost, ok}` — `key` est l'identifiant servi (ou `INFO`), `ok` `true` (le serveur ne sert que ce
 * qui est légal), `cost` le prix servi par l'offre (`legalActions[].cost`, E9/5.19 ; `null` pour une offre qui ne coûte
 * rien : rien n'est écrit ; E9/5.23 : la vente porte son gain servi, `legalActions[].gain`, en montant négatif que
 * `cp-play.js` écrit « +1 €$ »), `dests` vide (les destinations du glisser, E9/5.17, sont lues par
 * `board-drop.js` et posées par `board-play.js`).
 *
 * E9/5.19 : une Unit du siège qui regarde que le plateau dit incapable d'attaquer (`board…bodies[].cannotAttack`, la
 * règle `2.6` ou `9.3.1.1`) porte au menu, quand ses offres sont lues, l'entrée « Attaquer » ÉTEINTE avec sa règle
 * (`ok` = « ne peut pas attaquer · 2.6 ») : l'épreuve garde visible ce qui ne peut pas être fait et dit pourquoi
 * (`cp-play.js`, un clic la secoue et rien ne part). L'écran ne décide pas qu'elle ne peut pas : il le lit.
 *
 * E9/5.6.1 (ADR 0839) : le menu du dos d'une Legend face cachée du siège qui regarde porte TOUJOURS le bouton « Call a
 * Legend », sur une page qui joue et tant que la projection le sert (`legendCall`). Offert (une offre `call_legend` ou
 * `react_call_legend` désigne ce dos), c'est l'entrée de l'offre, son prix servi ; sinon une entrée ÉTEINTE, le libellé
 * et le prix servis par `legendCall`, la raison servie (`legendCall.reason.text`) en sous-texte : un clic la secoue et
 * rien ne part. L'entrée porte `gesture: 'call'`, que `board-play.js` lit pour lui poser le symbole du geste de VOS
 * GESTES ; `cp-play.js` l'ignore.
 *
 * E9/5.4.1 (ADR 0842) : CHAQUE action de jeu du menu prend cette forme. Une entrée porte `gesture`, le nom du geste de
 * VOS GESTES auquel son genre servi se rattache (`gestureOf()`, lu dans la table `ACTS` de `board-acts.js`, qui fait
 * foi) : `play` pour `play_unit`, `play_gear`, `play_program`, `play_legend` ; `sell`, `call`, `attack`, `activate`.
 * Un genre que cette table ne nomme pas (`block`, `steal_gig`, `pass_turn`, …) n'a pas de geste, donc pas de symbole :
 * son entrée garde la forme de la 5.4. L'attaque éteinte porte `attack`, et en sous-texte la raison que le plateau
 * sert (`bodies[].cannotAttackReason.text`, E9/5.25.1, ADR 0830), sa règle seule quand la raison n'est pas servie.
 * « Info » n'est pas une action de jeu : elle n'a pas de geste.
 */

import { plain, servedName } from './board-html.js';
import { sideOf } from './board-read.js';
import { ACTS } from './board-acts.js';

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

/**
 * Le nom que l'écran peint d'une chose désignée : une carte face visible, un Gig area ; sinon son nom servi (`served`,
 * `legalActions[].names`, E9/5.42), jamais la clef.
 */
export function nameOf(model, key, ctx, served = '') {
    const gig = GIG_AREA.exec(key);
    if (gig) {
        return plain(ctx.t, `gigs.${sideOf(model, Number(gig[1]))}`);
    }
    const found = instanceOf(model, key)?.card ?? null;
    if (found && !found.hidden && found.card) {
        return ctx.cards?.[found.card]?.name ?? found.card;
    }

    return found ? plain(ctx.t, 'card.facedown') : served;
}

/**
 * Le montant que `CpPlay` écrit sur une entrée : le prix servi (`cost`), sinon le gain servi en négatif (`gain`, la
 * vente, E9/5.23, ADR 0743) — `cp-play.js` écrit un montant négatif « +1 €$ » en vert (`is-gain`), la forme du kit
 * (`cost: -1` de sa vente) ; ni l'un ni l'autre : rien.
 */
function costOf(offer) {
    if (Number.isInteger(offer.cost)) {
        return offer.cost;
    }

    return Number.isInteger(offer.gain) && offer.gain > 0 ? -offer.gain : null;
}

/** Les genres servis d'un appel de Legend (11.14.2.1, 11.14.2.2). */
const CALLS = ['call_legend', 'react_call_legend'];

/**
 * Le geste de VOS GESTES d'un genre servi (`legalActions[].kind`), lu dans `ACTS` ; l'appel en réaction garde celui de
 * l'appel (E9/5.6.1) ; `null` pour un genre qu'aucun geste ne nomme.
 */
export function gestureOf(kind) {
    if (CALLS.includes(kind)) {
        return 'call';
    }

    return ACTS.find((act) => act.kinds.includes(kind))?.name ?? null;
}

function entryOf(model, offer, target, ctx) {
    const label = offer.label ?? offer.id;
    const others = offer.designates.map((key, index) => ({ key, served: servedName(offer, index) }))
        .filter((one) => one.key !== target.key);
    const named = others.length === 0 ? label
        : `${label} · ${others.map((one) => nameOf(model, one.key, ctx, one.served)).join(' · ')}`;
    const entry = { key: offer.id, label: named, cost: costOf(offer), ok: true, rule: offer.rule };
    const gesture = gestureOf(offer.kind);

    return gesture === null ? entry : { ...entry, gesture };
}

/** La clef de l'appel éteint, qui n'est jamais un identifiant d'action servi. */
export const BARRED_CALL = '#cannot-call';

/** Le dos d'une Legend face cachée du siège qui regarde, par sa place servie ? */
function ownHiddenLegend(model, key) {
    const found = instanceOf(model, key);

    return Boolean(found && found.card.hidden && found.seat.seat === model.viewer && model.viewer !== null
        && found.seat.zones.legends.includes(found.card));
}

/** L'appel éteint d'une Legend face cachée du siège qui regarde, quand le serveur en sert la raison ; sinon `null`. */
function barredCallOf(model, target, actions) {
    const call = model?.legendCall;
    if (!call?.reason || model.result || actions.some((entry) => entry.gesture === 'call')
        || !ownHiddenLegend(model, target.key)) {
        return null;
    }

    return { key: BARRED_CALL, label: call.label, cost: call.cost, ok: call.reason.text, rule: call.reason.rule,
        gesture: 'call' };
}

/** La clef de l'attaque éteinte, qui n'est jamais un identifiant d'action servi. */
export const BARRED_ATTACK = '#cannot-attack';

/**
 * L'attaque éteinte d'une Unit du siège qui regarde que le plateau sert incapable d'attaquer (`cannotAttack`), quand
 * ses offres sont lues ; sinon `null`. Son sous-texte est la raison servie (`cannotAttackReason.text`, « LAG »),
 * recopiée ; sans elle, la règle servie (E9/5.19).
 */
function barredOf(model, id, ctx) {
    const asked = model?.awaiting;
    if (!asked || model.result || model.viewer === null || asked.seat !== model.viewer) {
        return null;
    }
    const seat = model.seats.find((one) => one.seat === model.viewer);
    const body = seat?.bodies?.[id];
    const rule = body?.cannotAttack;
    if (typeof rule !== 'string' || rule === '') {
        return null;
    }
    const reason = body.cannotAttackReason?.text;
    const ok = typeof reason === 'string' && reason !== '' ? reason : plain(ctx.t, 'menu.cannot_attack', { rule });

    return { key: BARRED_ATTACK, label: plain(ctx.t, 'menu.attack'), cost: null, ok, rule, gesture: 'attack' };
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
    const barred = live && target.kind === 'card' ? barredOf(model, target.key, ctx) : null;
    if (barred) {
        actions.push(barred);
    }
    const uncalled = live && target.kind !== 'turn' ? barredCallOf(model, target, actions) : null;
    if (uncalled) {
        actions.push(uncalled);
    }
    const shown = target.kind === 'card' ? instanceOf(model, target.key)?.card : null;
    if (shown && !shown.hidden && shown.card) {
        actions.push({ key: INFO, label: plain(ctx.t, 'menu.info'), cost: null, ok: true, rule: null });
    }

    return { actions, dests: [] };
}
