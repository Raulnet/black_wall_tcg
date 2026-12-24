/*
 * LA LECTURE DE `GET /api/sessions/{id}/state` POUR LE PLATEAU CYBERPUNK — cyberpunk E9/3.1. Logique PURE, sans DOM.
 *
 * C'est le SEUL module qui connaît la forme de la réponse : il la réduit à un modèle (deux côtés, leurs zones, leurs
 * comptes) que les modules de zone dessinent sans relire la réponse. La forme est celle de la projection d'un siège
 * (`CyberpunkRustProjection`, fiche E8/4.6 « La forme de la projection d'un tour ») :
 *
 *   - il ne lit QUE `data.projection` — l'état masqué du siège (`projection.state`) et le plateau (`projection.board`) ;
 *     `data.state`, l'état brut que le Core sert à côté pour le rejeu (ADR 0012), n'est jamais lu ;
 *   - le siège qui regarde est celui que la projection nomme (`projection.viewer`) ; il est en bas, l'autre en haut ;
 *     sans siège (un compte qui n'en tient aucun), le siège 0 est en bas et AUCUNE main n'est peinte de face ;
 *   - il RECOPIE : un compte, un Street Cred, une Power courante, une orientation, un Lag sont lus dans `board`, jamais
 *     recomptés ni recalculés (`.agent/plateau.md`) ; une clef absente sort en `null`, jamais en `0` ;
 *   - l'offre au siège interrogé (`projection.legalActions`) est recopiée DANS SON ORDRE (E9/5.1) : l'écran en fait un
 *     bouton par identifiant et n'en compose, n'en trie ni n'en écarte aucun ; le pas du rang (`projection.step`) est
 *     recopié tel quel, `board-setup.js` seul en lit le nom. E9/5.3 recopie aussi ce que chaque offre DÉSIGNE
 *     (`designates`, l'identité servie d'un dé `s0-d10`), pour que le roll in entoure le dé que l'offre nomme.
 *     E9/5.9 recopie l'attaque en cours (`projection.state.attack`, `{attacker, target, step}`, la cible `s{n}-gig` ou
 *     `null` pour un Gig area) : qui attaque et qui est la cible, tels que servis, jamais déduits d'un geste. E9/5.10
 *     recopie les Gigs déjà choisis pendant un Steal, par l'identifiant que le plateau sert (`board.attack.chosen`).
 *     E9/5.11 recopie le `kind` servi de chaque offre : la React Step reconnaît l'offre qui la clôt
 *     (`end_react_step`) par lui, jamais par une position ni un libellé.
 *   - E9/4.2 : les dés du Fixer area et du Gig area sont ceux du plateau (`board.seats[].dice`), chacun avec
 *     l'identifiant que les offres désignent (`id`, `s0-d10`) : l'écran ne le compose plus. Sans `board.dice` (une
 *     réponse d'avant), les dés de l'état, sans identifiant.
 *   - E9/5.19 : il recopie aussi les autres lectures que la 4.2 sert, chacune absente quand elle n'est pas servie,
 *     jamais remplacée par un calcul : les Eddies prêts et leur total (`board.seats[].eddies`), le prix d'une offre
 *     (`legalActions[].cost`, `null` pour une offre qui ne coûte rien), le coût en vigueur des cartes de la main
 *     (`costs`), le texte, les mots-clefs et la RAM des cartes vues (`cards`), le nombre de Gigs à voler
 *     (`board.attack.toSteal`) et la fin avec sa règle (`result`, `{winner, cause, rule}`, celle de l'état sans elle).
 *   - E9/5.25 : les Legends qui paient (`board.seats[].readyLegends`) et les deux actions d'une fois par tour que l'état
 *     du siège sert (`soldThisTurn`, `calledThisTurn`, recopiées en `turnActions.sold` / `turnActions.called`).
 *   - E9/5.23 : ce qu'une offre rapporte (`legalActions[].gain`, E9/4.4, `null` pour toute offre autre que la vente).
 */

const ZONES = ['hand', 'deck', 'field', 'legends', 'eddies', 'trash', 'fixer', 'gig', 'removed'];

export const PHASES = ['start', 'main', 'end'];

const list = (value) => (Array.isArray(value) ? value : []);

/** Les corps d'un siège (`board.seats[].bodies`) par identité de carte. */
function bodiesById(bodies) {
    return Object.fromEntries(list(bodies).map((body) => [body.id, body]));
}

/**
 * Les Legends d'un siège hors de son Legends area (`board.seats[].legendsAway`, E9/5.38) : `{card, zone, text}`, ce que
 * leur place dit d'où elles sont, recopié tel quel.
 */
function legendsAwayOf(away) {
    return list(away).filter((one) => typeof one?.card === 'string' && one.card !== '' && typeof one.text === 'string')
        .map((one) => ({ card: one.card, zone: typeof one.zone === 'string' ? one.zone : null, text: one.text }));
}

/** Les Eddies prêts et leur total servis (`board.seats[].eddies`, E9/4.2), ou `null` : jamais recomptés. */
function eddiesOf(eddies) {
    return Number.isInteger(eddies?.ready) && Number.isInteger(eddies?.total)
        ? { ready: eddies.ready, total: eddies.total } : null;
}

function readSeat(seat, board) {
    const zones = Object.fromEntries(ZONES.map((zone) => [zone, list(seat?.zones?.[zone])]));
    for (const zone of ['fixer', 'gig']) {
        if (Array.isArray(board?.dice?.[zone])) {
            zones[zone] = board.dice[zone];
        }
    }

    return {
        seat: seat?.seat ?? board?.seat ?? null,
        zones,
        counts: board?.counts ?? null,
        payable: board?.payable ?? null,
        readyLegends: Number.isInteger(board?.readyLegends) ? board.readyLegends : null,
        turnActions: { sold: seat?.soldThisTurn ?? null, called: seat?.calledThisTurn ?? null },
        gigs: board?.gigs ?? null,
        streetCred: board?.streetCred ?? null,
        eddies: eddiesOf(board?.eddies),
        bodies: bodiesById(board?.bodies),
        legendsAway: legendsAwayOf(board?.legendsAway),
    };
}

/** L'attaque en cours que l'état sert (9.3), ou `null` : attaquant, cible, étape ; les Gigs choisis, du plateau. */
function attackOf(attack, board) {
    if (!attack || typeof attack.attacker !== 'string' || attack.attacker === '') {
        return null;
    }

    return { attacker: attack.attacker, target: typeof attack.target === 'string' ? attack.target : null,
        step: attack.step ?? null, chosen: list(board?.chosen).filter((id) => typeof id === 'string'),
        toSteal: Number.isInteger(board?.toSteal) ? board.toSteal : null };
}

/**
 * Le bouton « Call a Legend » servi (`legendCall`, E9/5.6.1) : son libellé, son prix et, quand l'appel n'est pas offert,
 * sa raison `{cause, rule, text}` ; `null` s'il n'est pas servi. Rien n'y est recomposé.
 */
function legendCallOf(call) {
    if (!call || typeof call.label !== 'string' || call.label === '') {
        return null;
    }
    const reason = call.reason && typeof call.reason.text === 'string' && call.reason.text !== ''
        ? { cause: call.reason.cause ?? null, rule: call.reason.rule ?? null, text: call.reason.text } : null;

    return { label: call.label, cost: Number.isInteger(call.cost) ? call.cost : null, reason };
}

/** Le coût servi de chaque carte de la main (`costs`, E9/4.2), par identité ; une carte non servie n'y est pas. */
function costsOf(costs) {
    return Object.fromEntries(list(costs).filter((one) => typeof one?.id === 'string' && Number.isInteger(one.cost))
        .map((one) => [one.id, one.cost]));
}

/**
 * @param {object} data le `data` de la réponse de `/state`
 * @returns {object|null} le modèle du plateau, `null` sans projection (un jeu que le plugin ne sait pas projeter)
 */
export function readBoard(data) {
    const projection = data?.projection ?? null;
    if (!projection || !projection.state) {
        return null;
    }
    const state = projection.state;
    const boardSeats = list(projection.board?.seats);
    const seats = list(state.seats).map((seat) => readSeat(seat, boardSeats.find((b) => b.seat === seat.seat)));
    const viewer = Number.isInteger(projection.viewer) ? projection.viewer : null;
    const bottom = viewer ?? 0;

    return {
        sequence: projection.sequence ?? data.sequence ?? null,
        viewer,
        bottom,
        top: bottom === 0 ? 1 : 0,
        turn: projection.turn ?? null,
        phase: PHASES.includes(projection.phase) ? projection.phase : null,
        activeSeat: projection.activeSeat ?? null,
        awaiting: projection.awaiting ?? null,
        legalActions: list(projection.legalActions).filter((offer) => typeof offer?.id === 'string' && offer.id !== '')
            .map((offer) => ({ id: offer.id, kind: offer.kind ?? null, label: offer.label ?? null,
                rule: offer.rule ?? null, designates: list(offer.designates).filter((one) => typeof one === 'string'),
                // E9/5.42 : le nom servi de chaque désignation, dans l'ordre de `designates`.
                names: list(offer.names).map((one) => (typeof one === 'string' ? one : '')),
                cost: Number.isInteger(offer.cost) ? offer.cost : null,
                gain: Number.isInteger(offer.gain) ? offer.gain : null })),
        acts: projection.acts && typeof projection.acts === 'object' ? projection.acts : null,
        // E9/5.6.1 (ADR 0839) : le bouton « Call a Legend » du menu d'une Legend face cachée, servi au siège qui lit.
        legendCall: legendCallOf(projection.legendCall),
        costs: costsOf(projection.costs),
        cards: projection.cards && typeof projection.cards === 'object' ? projection.cards : {},
        step: projection.step ?? null,
        // E9/5.24.2 (ADR 0835) : les lignes des pas imposés jusqu'au rang lu, recopiées au journal (`board-log.js`).
        journalSteps: list(projection.journalSteps),
        // E9/5.26 : la file servie et l'effet en cours (`projection.effects`), lus par `board-queue.js`.
        effects: projection.effects && typeof projection.effects === 'object' ? projection.effects : null,
        overtime: state.overtime ?? null,
        attack: attackOf(state.attack, projection.board?.attack),
        result: projection.result ?? state.result ?? null,
        seats,
    };
}

/** Le côté d'un siège : `p1` en bas (le siège qui regarde), `p2` en haut — le vocabulaire de l'épreuve. */
export function sideOf(model, seat) {
    return seat === model.bottom ? 'p1' : 'p2';
}

/** Le siège d'un côté du plateau, ou `null` s'il n'est pas servi. */
export function seatAt(model, side) {
    const seat = side === 'p1' ? model.bottom : model.top;

    return model.seats.find((s) => s.seat === seat) ?? null;
}
