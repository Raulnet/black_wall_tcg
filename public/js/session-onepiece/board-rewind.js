/*
 * REPRENDRE LA PARTIE : LES POINTS DE REPRISE — one-piece E6/4.27. Logique PURE ; le DOM est dans
 * `board-rewind-gesture.js`.
 *
 * Les points viennent du serveur, tels qu'il les sert : `GET /api/sessions/{id}/rollback` rend le rang de chaque début
 * de tour (`{sequence, turn, setup, current}`, l'état courant exclu) et `meta.latestSequence`, le rang depuis lequel
 * le retour part. Le siège dont c'est le tour n'y est pas : il se lit, point par point, dans l'état servi à ce rang
 * (`GET /state?sequence=N`, `activeSeat`) — l'écran ne le déduit d'aucune parité (un tour supplémentaire la casse).
 *
 * L'écran ne choisit aucun point et n'en filtre aucun : la liste est celle du serveur, la plus récente en haut, le
 * point marqué `current` coché d'avance (le tour courant), « Avant le mulligan » pour le point `setup`. Le rang envoyé
 * est celui du point choisi, et `seq` celui que le serveur a servi avec la liste.
 */

/** La réponse de `GET /rollback` : les points servis, recopiés, et le rang depuis lequel le retour part. */
export function readTargets(body) {
    const served = Array.isArray(body?.data?.targets) ? body.data.targets : [];
    const points = served.filter((one) => Number.isInteger(one?.sequence) && Number.isInteger(one?.turn))
        .map((one) => ({
            sequence: one.sequence,
            turn: one.turn,
            setup: one.setup === true,
            current: one.current === true,
        }));
    const latest = body?.meta?.latestSequence;

    return { points, latest: Number.isInteger(latest) ? latest : null };
}

/**
 * Les points à dessiner, du plus récent au plus ancien : leur rang (`#12`), ce qu'ils disent (« Tour 4 · début
 * (adversaire) », « Avant le mulligan »), leur note (« tour courant », « mise en place ») et le libellé du bouton qui
 * y reprend. `seats` : le siège dont c'est le tour, par rang (`Map`), lu dans l'état servi ; absent, la ligne ne nomme
 * personne.
 */
export function rewindPoints(points, seats, viewer, t) {
    return [...points].sort((a, b) => b.sequence - a.sequence).map((point) => {
        if (point.setup) {
            return {
                ...point,
                rank: t.text('rewind.rank', { sequence: point.sequence }),
                what: t.text('rewind.setup'),
                note: t.text('rewind.setup_note'),
                confirm: t.text('rewind.confirm_setup'),
            };
        }
        const seat = seats.get(point.sequence);
        const who = Number.isInteger(seat) ? t.text(seat === viewer ? 'rewind.you' : 'rewind.opponent') : null;

        return {
            ...point,
            rank: t.text('rewind.rank', { sequence: point.sequence }),
            what: who === null ? t.text('rewind.turn_start', { turn: point.turn })
                : t.text('rewind.turn_start_by', { turn: point.turn, who }),
            note: point.current ? t.text('rewind.current') : '',
            confirm: t.text('rewind.confirm', { turn: point.turn }),
        };
    });
}

/** Le point coché à l'ouverture : celui du tour courant, sinon le plus récent ; `null` sans point. */
export function checkedPoint(drawn) {
    return drawn.find((point) => point.current) ?? drawn[0] ?? null;
}

/** Le corps de `POST /rollback` : le rang servi avec la liste, et celui du point choisi. */
export function rewindRequest(latest, point) {
    return { seq: latest, target: point.sequence };
}

/**
 * Le siège dont c'est le tour dans un état servi (`GET /state?sequence=N`), lu comme `readBoard()` le lit (la
 * projection d'abord) ; `null` quand il n'en nomme aucun.
 */
export function activeSeatOf(data) {
    const seat = (data?.projection?.state ?? data?.state)?.activeSeat;

    return Number.isInteger(seat) ? seat : null;
}
