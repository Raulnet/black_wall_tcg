/*
 * UNE ZONE ET UN EMPLACEMENT DU PLATEAU CYBERPUNK — cyberpunk E9/3.1. Logique PURE, sans DOM : les briques `zone()`,
 * `spot()`, `equip()` et `marks()` de l'épreuve (`build-cp-board-kit.py`).
 *
 * Un emplacement (`cp-spot`) porte l'orientation SERVIE de sa carte (`is-spent`), ses marques (le Lag servi) et, sous
 * une carte qui en porte, ses Gears (`cp-equip`) : la liste des Gears est celle que `board.seats[].bodies[].gears`
 * sert, jamais retrouvée par l'écran ; leur nombre et le rang de chacun passent par `data-cp-g` / `data-cp-k`, que la
 * feuille de la page (`/css/cp-board.css`) traduit dans les variables du thème — aucun `style=""`.
 */

import { escape, say } from './board-html.js';
import { backHtml, cardHtml } from './board-card.js';

/**
 * Une zone de l'épreuve : sa classe, son étiquette (`cp-tag`, en haut ou en bas), son contenu, son compte servi.
 *
 * @param {{cls: string, k: string, tag: string, title: string, at?: string, count?: number|null}} zone
 * @param {string} inner
 */
export function zoneHtml(zone, inner) {
    const count = zone.count === undefined || zone.count === null ? ''
        : `<span class="cp-count">${escape(zone.count)}</span>`;

    return `<section class="cp-zone ${zone.cls}" title="${zone.title}" data-k="${zone.k}">`
        + `<span class="cp-tag" data-at="${zone.at ?? 'top'}">${zone.tag}</span>${inner}${count}</section>`;
}

/**
 * Un emplacement : la carte, son orientation servie, ses marques ; `title` (déjà sûr) est ce que l'emplacement dit au
 * survol.
 */
export function spotHtml(inner, spent, marks = '', title = '') {
    return `<div class="cp-spot${spent ? ' is-spent' : ''}"${title}>${inner}${marks}</div>`;
}

/**
 * Ce qu'une Unit dit au survol quand le plateau la sert incapable d'attaquer (`board…bodies[].cannotAttack`, E9/5.23,
 * ADR 0736) : depuis E9/5.25.1 (ADR 0830), la raison en mots que le plateau sert à côté
 * (`bodies[].cannotAttackReason.text` : « LAG », « ne peut pas attaquer · Corpo Security »), recopiée telle quelle ;
 * sans elle, la règle servie dans le texte de l'entrée éteinte du menu ; rien sans `cannotAttack`. L'écran ne juge
 * pas : il recopie ce qui est servi.
 */
function barredTitle(body, ctx) {
    const rule = body?.cannotAttack;
    if (typeof rule !== 'string' || rule === '') {
        return '';
    }
    const reason = body.cannotAttackReason;
    const words = typeof reason?.text === 'string' && reason.text !== '' ? escape(reason.text)
        : say(ctx.t, 'menu.cannot_attack', { rule });
    const cause = typeof reason?.cause === 'string' ? ` data-cannot-attack-cause="${escape(reason.cause)}"` : '';

    return ` title="${words}" data-cannot-attack="${escape(rule)}"${cause}`;
}

/**
 * Les marques d'un corps : le Lag servi (`board…bodies[].lag`) ; E9/5.38, le badge de {Go Solo} servi
 * (`bodies[].goSolo.text`, « GO SOLO · PEUT ATTAQUER », la marque `solo` de l'épreuve, B13) ; et, pendant une
 * attaque (E9/5.9), « ATTAQUE » sur l'attaquant et « CIBLE » sur la cible que l'état sert (`state.attack`, recopiée
 * par `readBoard()` dans `ctx.attack`), jamais déduites d'un geste. E9/5.19 : quand la cible est un Gig area, la marque de l'attaquant dit
 * « ATTAQUE · VOL n » comme l'épreuve, `n` le nombre de Gigs à voler que le plateau sert (`board.attack.toSteal`), de
 * la déclaration au vol ; sans lui, « ATTAQUE ».
 */
function marksHtml(id, body, ctx) {
    const marks = [];
    if (body?.lag) {
        marks.push(`<span class="cp-mark cp-mark--lag">${say(ctx.t, 'mark.lag')}</span>`);
    }
    if (typeof body?.goSolo?.text === 'string' && body.goSolo.text !== '') {
        marks.push(`<span class="cp-mark cp-mark--solo" data-go-solo>${escape(body.goSolo.text)}</span>`);
    }
    if (ctx.attack && ctx.attack.attacker === id) {
        const steals = Number.isInteger(ctx.attack.toSteal) ? ctx.attack.toSteal : null;
        const text = steals === null ? say(ctx.t, 'mark.attack') : say(ctx.t, 'mark.attack_steals', { n: steals });
        marks.push(`<span class="cp-mark cp-mark--atk" data-attack-mark="attacker"${steals === null ? ''
            : ' data-steal-mark'}>${text}</span>`);
    }
    if (ctx.attack && ctx.attack.target === id) {
        marks.push('<span class="cp-mark cp-mark--tgt" data-attack-mark="target">'
            + `${say(ctx.t, 'mark.target')}</span>`);
    }

    return marks.length === 0 ? '' : `<div class="cp-marks">${marks.join('')}</div>`;
}

/**
 * Une carte d'une zone publique (field, Legends area) dans son emplacement : de dos si elle est cachée, sinon de face
 * avec sa Power courante, ses Gears, son orientation et son Lag tels que `board` les sert.
 *
 * @param {object} card la carte telle que l'état la sert
 * @param {object} seat le siège lu (`readBoard`)
 * @param {object[]} area les cartes de la zone, où vivent les Gears de la carte (11.9.1.3)
 * @param {object} ctx
 * @param {boolean} legend un dos de Legend
 * @param {{label: string, extra: string}|null} back le dos d'une carte cachée que l'appelant désigne (E9/5.6 : le
 *     dos d'une Legend du siège qui regarde, sa place servie et son nom accessible), déjà sûr ; sinon un dos nu
 */
export function bodySpotHtml(card, seat, area, ctx, legend = false, back = null) {
    if (card.hidden || !card.card) {
        const label = back?.label ?? say(ctx.t, legend ? 'card.legend_facedown' : 'card.facedown');

        return spotHtml(backHtml(legend, label, back?.extra ?? ''), card.state === 'spent');
    }
    const body = seat.bodies[card.id] ?? null;
    const carrier = cardHtml(card, ctx, { power: body?.power ?? null });
    const gears = (body?.gears ?? []).map((id) => area.find((other) => other.id === id)).filter(Boolean);
    const inner = gears.length === 0 ? carrier
        : `<div class="cp-equip" data-cp-g="${gears.length}">`
            + gears.map((gear, i) => ({ gear, rank: i + 1 })).reverse()
                .map(({ gear, rank }) => cardHtml(gear, ctx, { gear: rank })).join('')
            + `${carrier}</div>`;

    return spotHtml(inner, (body?.state ?? card.state) === 'spent', marksHtml(card.id, body, ctx),
        barredTitle(body, ctx));
}
