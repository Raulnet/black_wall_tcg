/*
 * LA FIN DE PARTIE DU PLATEAU ONE PIECE, sa moitié PURE — one-piece E6/4.22. Éprouvée par
 * `tests/js/unit/session-onepiece-end.test.js`, sans DOM.
 *
 * Ce que le serveur sert (E5/4.28) : `outcome {result, winner, causes}` dans l'état, et le mouvement `game_over` — sa
 * copie, le DERNIER du rang qui finit la partie, servi aussi dans un rang `partial`. `result` parmi `victory`,
 * `double_defeat`, `draw` ; `winner` un siège ou `null` ; `causes` une cause par siège, parmi `no_life`, `deck_out`,
 * `concession`, `card_effect`, `loop`, `idle_turns` (E5/4.36, la règle de la plateforme de l'ADR 0462), ou `null`. Ce module le RECOPIE en une forme d'écran, du point de vue du siège en
 * bas, celle de l'épreuve (démos B10 à B10d, `op-anim.css` § 17) :
 *
 *   | résultat servi                 | bannière qui reste (`op-banner--end`) | marque de fin (`op-bp__end`)          |
 *   |--------------------------------|---------------------------------------|---------------------------------------|
 *   | `victory`, gagnant en bas      | `is-victory` (encre pleine, 7.5)      | le perdant, sa cause                  |
 *   | `victory`, gagnant en haut     | `is-defeat` (papier, trait épais)     | le perdant (en bas), sa cause         |
 *   | `double_defeat` (7.7, B10c)    | `is-double` (double trait de tampon)  | chaque côté, SA cause                 |
 *   | `draw` (7.8, B10d)             | `is-draw` (trame, pointillé)          | chaque côté, la même, `is-draw`       |
 *
 * Le coup final (7.1, B10) : le Leader du siège dont la cause est `no_life` porte le tampon « KO! » ; le deck vide (7.2,
 * B10b) : la pile du siège dont la cause est `deck_out` secoue, sa bulle le dit. La carte en cause d'une victoire par un
 * effet (7.3) n'est PAS servie (E5/4.28 : `GameOutcome` ne nomme aucune carte) : seule la cause s'écrit.
 *
 * Une cause inconnue de l'écran n'écrit rien de plus qu'elle : la bannière garde son titre, la marque aussi. Le module
 * ne décide rien — ni qui a gagné, ni pourquoi : il lit `outcome`.
 */

/** Le genre du mouvement que le serveur sert à la fin (E5/4.28). */
export const GAME_OVER = 'game_over';

/** Les causes que l'écran sait dire (`EndCause`, E5/4.28). */
export const CAUSES = ['no_life', 'deck_out', 'concession', 'card_effect', 'loop', 'idle_turns'];

/** Les causes d'une perte qui ont leur phrase à la bannière (la boucle ne fait qu'un nul). */
const LOST = ['no_life', 'deck_out', 'concession', 'card_effect'];

/**
 * L'appel du lecteur de pas pour un mouvement `game_over` : ses trois champs recopiés, ceux de l'état reçu à défaut.
 *
 * @param {object} move le mouvement servi
 * @param {object|null} after le modèle du rang reçu (`readBoard()`)
 */
export function endCall(move, after) {
    const outcome = readOutcome(typeof move.result === 'string' ? move : after?.outcome);

    return outcome === null ? null : { op: 'end', ...outcome, index: 0 };
}

/** `outcome` servi, réduit à ses trois champs ; `null` sans fin servie. */
export function readOutcome(outcome) {
    if (!outcome || typeof outcome !== 'object') {
        return null;
    }

    return {
        result: typeof outcome.result === 'string' ? outcome.result : null,
        winner: Number.isInteger(outcome.winner) ? outcome.winner : null,
        causes: Array.isArray(outcome.causes)
            ? outcome.causes.map((cause) => (CAUSES.includes(cause) ? cause : null)) : [],
    };
}

/**
 * La forme d'écran d'une fin servie, pour le siège en bas.
 *
 * @param {object} served `outcome` (ou l'appel `end`)
 * @param {number} viewer le siège en bas
 * @param {object} t le catalogue de la langue rendue (`board-text.js`)
 * @param {number[]} seats les sièges de la partie
 * @returns {{key: string, banner: {cls: string, html: string}, marks: Array<{seat: number, html: string}>,
 *          struck: number[], emptied: number[], why: string}|null}
 */
export function endShape(served, viewer, t, seats = [0, 1]) {
    const outcome = readOutcome(served);
    if (!outcome) {
        return null;
    }
    const kind = kindOf(outcome);
    const causeOf = (seat) => outcome.causes[seat] ?? null;
    const losers = kind === 'victory' ? seats.filter((seat) => seat !== outcome.winner) : seats;
    const lost = kind === 'victory' ? losers[0] ?? null : viewer;
    const title = t.html(TITLES[kind](outcome, viewer));
    const sub = subOf(kind, outcome, viewer, causeOf(lost), t);
    const mark = kind === 'draw' ? 'end.draw' : 'end.defeat';
    const marks = losers.map((seat) => ({ seat, html: markHtml(t.html(mark), causeOf(seat), t, kind === 'draw') }));
    const why = sub ? t.html('end.why', { title, cause: sub }) : t.html('end.why_alone', { title });

    return {
        key: [kind, outcome.winner ?? '-', ...seats.map(causeOf)].join(':'),
        banner: { cls: BANNERS[kind](outcome, viewer), html: title + (sub ? `<small>${sub}</small>` : '') },
        marks,
        struck: seats.filter((seat) => causeOf(seat) === 'no_life'),
        emptied: seats.filter((seat) => causeOf(seat) === 'deck_out'),
        why,
    };
}

/** La bulle du deck vide (7.2, démo B10b) : à qui il est, en une phrase entière. */
export function emptiedText(seat, viewer, t) {
    return t.html(seat === viewer ? 'end.deck_out_mine' : 'end.deck_out_theirs');
}

/** Le tampon « KO! » du coup final (7.1, démo B10), celui de `OpAnim.ko`. */
export function koHtml(t) {
    return `<span class="op-ko" aria-hidden="true">${t.html('end.ko')}</span>`;
}

/** La marque de fin d'un côté (`op-anim-kit` : `endMark`), sa cause en petit quand elle est connue. */
function markHtml(title, cause, t, draw) {
    const small = cause ? `<small>${t.html(`end.cause_${cause}`)}</small>` : '';

    return `<div class="op-bp__end${draw ? ' is-draw' : ''}" role="status">${title}${small}</div>`;
}

/** Le genre de fin : le résultat servi, sinon un gagnant nommé fait une victoire, sinon un nul. */
function kindOf(outcome) {
    if (outcome.result === 'double_defeat' || outcome.result === 'draw') {
        return outcome.result;
    }

    return Number.isInteger(outcome.winner) ? 'victory' : 'draw';
}

const TITLES = {
    victory: (outcome, viewer) => (outcome.winner === viewer ? 'end.victory' : 'end.defeat'),
    double_defeat: () => 'end.double',
    draw: () => 'end.draw',
};

const BANNERS = {
    victory: (outcome, viewer) => (outcome.winner === viewer ? 'is-victory' : 'is-defeat'),
    double_defeat: () => 'is-double',
    draw: () => 'is-draw',
};

/** La phrase de la bannière : la cause du perdant, du point de vue du siège en bas. */
function subOf(kind, outcome, viewer, cause, t) {
    if (kind === 'double_defeat') {
        return t.html('end.double_why');
    }
    if (kind === 'draw') {
        // Le nul par trois tours passés de chaque côté (E6/4.38) a sa phrase, sans numéro de règle : il n'en a aucun.
        return t.html(outcome.causes.includes('idle_turns') ? 'end.draw_idle_why' : 'end.draw_why');
    }
    if (!LOST.includes(cause)) {
        return '';
    }

    return t.html(`end.${outcome.winner === viewer ? 'won' : 'lost'}_${cause}`);
}

/**
 * Le bouton « Concéder » (3.14, E5/4.35) : posé pour le joueur qui joue la partie à l'écran, une fois la mise en place
 * finie (le serveur refuse avant le premier tour, `game_not_started`) et tant que la partie n'est pas finie.
 */
export function concedeOffered(model, live) {
    return live === true && Number.isInteger(model?.turn) && model.turn >= 1 && !model.outcome;
}
