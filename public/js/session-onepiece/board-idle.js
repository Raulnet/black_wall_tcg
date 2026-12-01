/*
 * LES TOURS PASSÉS DU PLATEAU ONE PIECE, logique PURE — one-piece E6/4.38 (ADR 0462, 0463, 0469, 0472). Éprouvée par
 * `tests/js/unit/session-onepiece-idle.test.js`, sans DOM.
 *
 * Ce que le serveur sert : `projection.idleTurns` (E5/4.36), le même à tous les lecteurs — `turns` (les tours passés de
 * suite et terminés, des deux joueurs), `limit` (6), `seats` (la part de chaque siège, siège 0 puis siège 1) et
 * `seatLimit` (3) ; et, dans l'offre du seul siège dont c'est le tour, quand le compte a commencé, l'action
 * `{id: "reset_idle_turns", kind: "reset_idle_turns", value: null}` — l'identifiant nu, sans le compte (E5/4.36.2,
 * ADR 0481 point 3) : le compte ne se lit que dans `idleTurns`. Ce module les RECOPIE en balisage :
 *
 *   - le compte, près du nom de chaque joueur dans le score (`op-score__who`) : sa part sur sa limite (« 2 / 3 »),
 *     seulement quand le compte a commencé (`turns` ≥ 1) — rien à zéro (ADR 0472, point 1) ;
 *   - l'avertissement, UN SEUL (ADR 0483, point 1) : au seul vrai dernier tour avant la nulle — la part d'un siège à
 *     `seatLimit − 1` pendant SON tour, l'autre part déjà à sa limite (le « 2 / 3 » contre « 3 / 3 » de la E5/4.36).
 *     La couleur du tampon le marque, et un texte le dit (`idle.warn_last`). À « 2 / 3 » contre « 2 / 3 », passer ce
 *     tour ne fait pas la nulle : la part seule, sans marque ni texte ;
 *   - le bouton « Je continue » (ADR 0472, points 2 et 3), présent seulement quand l'offre porte l'action : il porte
 *     l'identifiant servi tel quel (`data-answer`), et son infobulle dit ce qu'il fait.
 *
 * Rien n'est compté ici : ni qui passe, ni quand la partie sera nulle, ni si l'action est permise — le serveur le sert.
 */

import { escapeHtml } from './board-view.js';

/** Le genre de l'action qui remet le compte à zéro (`ActionKind`, E5/4.36.1). */
export const RESET_IDLE = 'reset_idle_turns';

/** `idleTurns` servi, réduit à ses quatre champs entiers ; `null` sans compte servi, ou mal formé. */
export function readIdleTurns(idle) {
    if (!idle || typeof idle !== 'object') {
        return null;
    }
    const seats = Array.isArray(idle.seats) ? idle.seats : [];
    if (![idle.turns, idle.limit, idle.seatLimit].every(Number.isInteger) || !seats.every(Number.isInteger)) {
        return null;
    }

    return { turns: idle.turns, limit: idle.limit, seats: [...seats], seatLimit: idle.seatLimit };
}

/** Le compte se montre quand il a commencé : au moins un tour passé, servi. */
export function idleShown(idle) {
    return idle !== null && idle !== undefined && idle.turns >= 1;
}

/**
 * Le dernier tour avant la nulle d'un siège : sa part à `seatLimit − 1`, pendant son tour, et toute autre part déjà à
 * sa limite — passer ce tour fait la nulle. Rien n'est compté : les parts sont celles que le serveur sert.
 */
export function idleWarned(idle, seat, activeSeat) {
    return idleShown(idle) && seat === activeSeat && idle.seats[seat] === idle.seatLimit - 1
        && idle.seats.every((share, other) => other === seat || share >= idle.seatLimit);
}

/**
 * La part d'un siège, près de son nom ; `''` quand le compte n'a pas commencé.
 *
 * @param {{idleTurns: object|null, activeSeat: number|null}} model le modèle du rang (`readBoard()`)
 * @param {number} seat le siège dont c'est la ligne
 * @param {object} t le catalogue de la langue rendue (`board-text.js`)
 */
export function idleHtml(model, seat, t) {
    const idle = model.idleTurns ?? null;
    if (!idleShown(idle) || !Number.isInteger(idle.seats[seat])) {
        return '';
    }
    const holes = { n: idle.seats[seat], max: idle.seatLimit };
    const warned = idleWarned(idle, seat, model.activeSeat);
    const warn = warned ? `<small class="op-score__warn">${t.html('idle.warn_last', holes)}</small>` : '';

    return `<span class="op-score__idle${warned ? ' is-warn' : ''}" data-idle="${seat}"`
        + ` title="${t.html('idle.title', holes)}">${t.html('idle.count', holes)}${warn}</span>`;
}

/**
 * Le bouton « Je continue », à côté de « Fin du tour » ; `''` quand l'offre ne porte pas l'action. L'identifiant envoyé
 * est celui que l'offre sert, recopié : ni le compte ni le siège n'y sont composés.
 *
 * @param {Array<{id: string, kind: string}>} actions l'offre du rang (`readActions()`)
 * @param {object} t le catalogue de la langue rendue
 */
export function keepPlayingHtml(actions, t) {
    const offered = (actions ?? []).find((action) => action.kind === RESET_IDLE);
    if (!offered) {
        return '';
    }
    const title = t.html('ask.keep_playing_title');

    return `<button type="button" class="op-btn" data-answer="${escapeHtml(offered.id)}" data-keep-playing`
        + ` title="${title}">${t.html('ask.keep_playing')}</button>`;
}
