/*
 * CHOISIR UN GIG — cyberpunk E9/5.33 (ligne 6.4 de `cp-board-actions-animations.md`, séquence B11, ADR 0828, ADR 0845 ;
 * la forme de la 5.32 : ADR 0846, une cible se choisit DANS la fenêtre, le plateau reste sous le voile ; ADR 0847, une
 * entrée par offre servie, un clic répond). Un rendu de la fenêtre des déclenchements (`board-trigger.js`, son
 * interface en tête), déclaré sous `choose_targets` dans `board-trigger-kinds.js` après celui des cartes. Logique PURE,
 * sans DOM.
 *
 * Il ne rend la demande que si CHAQUE pièce que ses offres désignent est un Gig — un dé du Gig area d'un siège
 * (`board.seats[].dice.gig`) ; sinon il rend `null` et passe la main (une carte, 5.32 ; une carte cherchée, 5.36). Ce
 * que le moteur sert (`effect/target_rules.rs`, 10.31.2) : UNE offre par sélection, puis `choose_no_target` quand le compte permet
 * zéro. L'écran en fait UNE ENTRÉE PAR OFFRE, dans l'ordre servi ; il ne compose aucune sélection.
 *
 * Ce que la fenêtre montre : la forme générique (la carte source et le texte servi de l'instruction), puis le compte
 * demandé (« Choisissez 1 Gig. »). Une entrée d'un Gig porte le dé tel que le plateau le peint (`gigHtml()`, sa forme,
 * sa valeur servie, la couleur de son propriétaire), sans identité, puis sa forme et sa valeur en mots, et dessous ce
 * qui le distingue, tel que servi : le Gig area où il est (le vôtre, l'adverse), son propriétaire quand ce n'est pas le
 * siège de ce Gig area (un dé volé garde sa couleur), sa face extrême (MAX, MIN). Aucune valeur n'est comparée ici.
 */

import { escape, plain } from './board-html.js';
import { gigHtml } from './board-gigs.js';
import { sideOf } from './board-read.js';
import { countText } from './board-trigger-targets.js';

/** Le Gig que `key` désigne, avec le siège dont il occupe le Gig area, ou `null` (lu aussi par E9/5.34). */
export function gigOf(model, key) {
    for (const seat of model.seats) {
        const die = (seat.zones.gig ?? []).find((one) => one?.id === key);
        if (die) {
            return { die, seat };
        }
    }

    return null;
}

/** Les offres qui choisissent des Gigs, ou `null` quand une pièce désignée n'est pas un Gig. */
function gigOffersOf(question, model) {
    const chosen = question.offers.filter((offer) => offer.kind === 'choose_targets');
    const keys = chosen.flatMap((offer) => offer.designates);
    if (chosen.length === 0 || keys.length === 0 || !keys.every((key) => gigOf(model, key) !== null)) {
        return null;
    }

    return chosen;
}

/** Un Gig en mots : sa forme et sa valeur servies. */
function nameOf(found, ctx) {
    return plain(ctx.t, 'target.gig', { d: found.die.shape ?? '', v: found.die.value ?? '' });
}

/** Ce qui distingue un Gig, tel que servi : son Gig area, son propriétaire s'il n'est pas celui-là, MAX / MIN. */
function traitsOf(found, ctx) {
    const area = sideOf(ctx.model, found.seat.seat);
    const traits = [plain(ctx.t, `target.gig_where_${area}`)];
    if (Number.isInteger(found.die.owner) && found.die.owner !== found.seat.seat) {
        traits.push(plain(ctx.t, `target.gig_owner_${sideOf(ctx.model, found.die.owner)}`));
    }
    if (found.die.max === true || found.die.min === true) {
        traits.push(plain(ctx.t, found.die.max === true ? 'die.max' : 'die.min'));
    }

    return traits;
}

/** Une entrée d'offre : un Gig (son dé, sa forme et sa valeur, ce qui le distingue), ou plusieurs à la suite. */
function entryOf(offer, ctx) {
    const found = offer.designates.map((key) => gigOf(ctx.model, key));
    const dice = found.map((one) => gigHtml(one.die, ctx.model, ctx.t, false)).join('');
    const art = `<span class="ca-act__art">${dice}</span>`;
    if (found.length === 1) {
        return { id: offer.id, title: nameOf(found[0], ctx), sub: traitsOf(found[0], ctx).join(' · '), art };
    }

    return { id: offer.id, title: found.map((one) => nameOf(one, ctx)).join(' + '),
        sub: plain(ctx.t, 'target.gig_selection', { n: found.length }), art };
}

export const chooseGigTargets = {
    shows(question, ctx) {
        if (gigOffersOf(question, ctx.model) === null) {
            return null;
        }
        const count = countText(ctx.model, ctx.t, 'target.gig_count');
        const line = count === '' ? '' : `<p class="cp-modal__sub" data-target-count>${escape(count)}</p>`;

        return `${ctx.generic.shows()}${line}`;
    },
    entries(question, ctx) {
        if (gigOffersOf(question, ctx.model) === null) {
            return null;
        }

        return question.offers.map((offer) => (offer.kind === 'choose_targets' ? entryOf(offer, ctx)
            : { ...ctx.generic.entry(offer), icon: 'pass' }));
    },
};
