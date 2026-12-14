/*
 * LES DEUX GIG AREAS ET LE STREET CRED — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.11, 5.12, 6.3). Logique PURE, sans
 * DOM : la bande du milieu de l'épreuve, le Gig area adverse (« Rival Gigs »), le Street Cred des deux joueurs, le
 * Gig area du siège qui regarde (« Friendly Gigs »).
 *
 * Un Gig porte la valeur que l'état sert et la couleur de son PROPRIÉTAIRE servi (`owner`, `data-owner`) : un dé volé
 * garde la couleur de son joueur. Le nombre de dés d'une zone (`data-cp-n`, que la feuille de la page traduit en
 * `--n`) et le Street Cred sont ceux de `board.seats[]` (`gigs`, `streetCred`, `null` sans Gig : « Null », 5.11.4) ;
 * les sept pastilles s'allument jusqu'au nombre de Gigs servi. La marque MIN / MAX de l'épreuve est celle que le plateau
 * sert (`board.seats[].dice.gig[].min`, `.max`, 6.3.1, 6.3.2, E9/5.19) : `data-ext` sur le Gig et son libellé dans la
 * légende du dé (`cp-gig__cap`), que le thème ne montre qu'en « Détail des dés » (`data-dice="detail"`), comme
 * l'épreuve. L'écran ne compare jamais une valeur à une face.
 *
 * E9/5.10 (le Steal, B8) : un Gig déjà choisi pendant un Steal (`board.attack.chosen`, recopié par `readBoard()`)
 * porte la marque de la sélection de l'épreuve (`is-picked`, sa coche `cp-pick-n`) ; aucun dé ne bouge avant le vol.
 */

import { escape, say } from './board-html.js';
import { dieHtml, sides } from './board-die.js';
import { sideOf } from './board-read.js';
import { gigPlace } from './board-menu.js';

/** La face extrême servie d'un Gig (`max`, `min`), ou `null` : lue, jamais comparée. */
export function extOf(die) {
    if (die?.max === true) {
        return 'max';
    }

    return die?.min === true ? 'min' : null;
}

/**
 * Un Gig : son dé, sa couleur de propriétaire, sa légende. `named` à `false` (E9/5.33, la fenêtre d'un choix de Gig) le
 * peint sans identité (`data-die`) ni marque de sélection : le dé de la table reste unique.
 */
export function gigHtml(die, model, t, named = true) {
    const n = sides(die.shape);
    if (n === null) {
        return '';
    }

    const id = named && typeof die.id === 'string' ? die.id : null;
    const chosen = id !== null && (model.attack?.chosen ?? []).includes(id) ? ' is-picked' : '';
    const ext = extOf(die);

    return `<div class="cp-gig${chosen}"${ext ? ` data-ext="${ext}"` : ''} data-owner="${sideOf(model, die.owner)}">`
        + '<span class="cp-pick-n">✓</span>'
        + dieHtml(n, die.value, '', say(t, 'die.gig', { d: `d${n}`, v: die.value }), id)
        + `<span class="cp-gig__cap">d${n}${ext ? `<b>${say(t, `die.${ext}`)}</b>` : ''}</span></div>`;
}

/** Le Gig area d'un côté. */
export function gigAreaHtml(seat, side, model, t) {
    const dice = seat.zones.gig.map((die) => gigHtml(die, model, t)).join('');
    const inner = dice || `<span class="cp-gigs__empty">${say(t, 'gigs.empty')}</span>`;
    const at = side === 'p1' ? ' data-at="bottom"' : '';

    const place = gigPlace(seat.seat);

    return `<section class="cp-zone cp-gigs__area" title="${say(t, `gigs.title_${side}`)}" data-k="${side}-gigs"`
        + ` aria-label="${say(t, `gigs.title_${side}`)}"${place ? ` data-place="${escape(place)}" tabindex="0"` : ''}`
        + ` data-seat="${side}" data-cp-n="${escape(seat.gigs ?? 0)}">`
        + `<span class="cp-tag" data-seat="${side}"${at}>${say(t, `gigs.${side}`)}</span>`
        + `<div class="cp-gigs__set" data-set="normal">${inner}</div></section>`;
}

function credRowHtml(seat, side, t) {
    const value = seat.streetCred === null
        ? `<span class="cp-cred__v is-null">${say(t, 'cred.null')}</span>`
        : `<span class="cp-cred__v"><small>☆</small>${escape(seat.streetCred)}</span>`;
    const pips = Array.from({ length: 7 }, (_, i) => `<i class="${i < (seat.gigs ?? 0) ? 'is-on' : ''}"></i>`).join('');

    return `<div class="cp-cred__row" data-seat="${side}"><span class="cp-cred__who">${say(t, `cred.${side}`)}</span>`
        + `<div class="cp-gigs__set" data-set="normal">${value}<div class="cp-pips">${pips}</div></div></div>`;
}

/** Le Street Cred des deux joueurs, l'adversaire d'abord comme dans l'épreuve. */
export function credHtml(top, bottom, t) {
    return `<div class="cp-cred" data-k="cred" aria-label="${say(t, 'cred.aria')}">`
        + `<div class="cp-cred__title">☆ ${say(t, 'cred.title')}<span>${say(t, 'cred.win')}</span></div>`
        + credRowHtml(top, 'p2', t) + credRowHtml(bottom, 'p1', t) + '</div>';
}

/** La bande du milieu : le contenu de `.cp-gigs`. */
export function gigsBandHtml(model, top, bottom, t) {
    return gigAreaHtml(top, 'p2', model, t) + credHtml(top, bottom, t) + gigAreaHtml(bottom, 'p1', model, t);
}
