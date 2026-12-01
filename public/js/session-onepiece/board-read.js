/*
 * LA LECTURE DE `GET /api/sessions/{id}/state` POUR LE PLATEAU ONE PIECE — one-piece E6/4.2. Logique PURE, sans DOM,
 * éprouvée par `tests/js/unit/session-onepiece-board.test.js`.
 *
 * C'est le SEUL module qui connaît la forme de la réponse : il la réduit à un modèle de plateau (un siège, ses zones,
 * ses comptes), que `board-view.js` dessine sans jamais relire la réponse. La forme de la projection par siège est celle
 * de la E5/4.5 (`src/Plugin/OnePieceCardGame/document/engine/state.md#projection`) : une carte cachée `{id, hidden}`
 * renommée par sa place, les valeurs dérivées dans `projection.derived` par identité, le siège servi dans
 * `projection.forSeat` — et l'alignement se fait ICI, nulle part ailleurs.
 *
 * Ce qu'il fait, et rien de plus :
 *   - il préfère l'état de la PROJECTION (`data.projection.state`, ce que le siège a le droit de voir) à l'état brut
 *     (`data.state`), qui reste servi à côté pour le rejeu ;
 *   - il RECOPIE et COMPTE : une zone, ses cartes, les DON!! par état et par porteur. Aucune règle n'est rejouée,
 *     aucune puissance ni aucun coût n'est calculé : une valeur dérivée n'est lue que si le serveur la sert
 *     (`projection.derived[id]`, ou sur la carte : `power`, `cost`, `don`), sinon elle est `null` et le plateau ne
 *     l'écrit pas (ADR 0365) ;
 *   - il TOLÈRE une carte sans numéro (une carte cachée : elle se dessine de dos) et une zone servie par son seul
 *     compte (un nombre, ou `{count}`), la forme qu'une zone masquée peut prendre ;
 *   - une clef absente sort en `null` (« non servi »), jamais en `0` : absence n'est pas vide.
 */

import { readIdleTurns } from './board-idle.js';

export const PHASES = ['refresh', 'draw', 'don', 'main', 'end'];

/**
 * @param {object} data le `data` de la réponse de `/state`
 * @param {number|null} viewerHint le siège du joueur connecté, tel que la page le sait (`data-viewer`)
 */
export function readBoard(data, viewerHint = null) {
    const projection = data?.projection ?? null;
    const state = projection?.state ?? data?.state ?? {};
    const viewer = viewerOf(projection, data, viewerHint);
    const derived = projection?.derived ?? {};
    const seats = (state.seats ?? []).map((seat, position) => readSeat(seat, position, data?.seats ?? [], derived));

    return {
        sequence: data?.sequence ?? null,
        status: data?.status ?? null,
        turn: state.turn ?? null,
        phase: PHASES.includes(state.phase) ? state.phase : null,
        activeSeat: state.activeSeat ?? null,
        firstPlayer: state.firstPlayer ?? null,
        battle: readBattle(state.battle),
        // Les cartes hors de toute zone pendant leur `[Déclenchement]` activé (`resolution.outside`, 10.1.5.3, E6/4.20).
        outside: listOf(state.resolution?.outside).map((card) => readCard(card)),
        // Les effets en file, en cours et leurs issues (`resolution`, E5/4.19, E6/4.12) : la marque « en attente ».
        effects: readEffects(state.resolution),
        // Le K.O. ou le départ qui attend la réponse à un remplacement (`resolution.knockOut`, E5/4.27, E6/4.21).
        knockOut: readKnockOut(state.resolution?.knockOut),
        // Les effets en cours (`effects[]`, E5/4.21, E6/4.14) : les valeurs, les marques et leurs durées.
        values: readValues(state.effects),
        viewer,
        seats,
        awaiting: projection?.awaiting ?? null,
        advance: projection?.advance ?? null,
        actions: readActions(projection?.legalActions),
        // Les réponses vérifiées d'une demande (`arrangements`, ADR 0310, E6/4.16) : une désignation de N cartes.
        arrangements: readArrangements(projection?.arrangements),
        outcome: projection?.outcome ?? state.outcome ?? null,
        // Le compte des tours passés (`projection.idleTurns`, E5/4.36, E6/4.38), le même à tous les lecteurs.
        idleTurns: readIdleTurns(projection?.idleTurns),
        payment: readPayment(projection?.payment),
        journal: readJournal(data),
        // Le curseur de la page d'avant (E5/4.34), opaque : seul `board-log-pages.js` le lit (E6/4.32).
        journalBefore: readBefore(projection?.journalBefore),
    };
}

/**
 * LE PAIEMENT EN COURS (`projection.payment`, E5/4.11, `state.md#payment`) — one-piece E6/4.7. Recopié : le siège qui
 * paie, ce qu'il règle (`for.kind`, `for.card` — l'identité pour lui, un nom de place pour l'adversaire, ADR 0373), le
 * dû (`due.rest`) et les DON!! engagées dans l'ordre des gestes ; depuis la E6/4.18, le reste du dû d'un coût d'effet
 * (`due.return`, `due.cards`), les DON!! engagées au renvoi (`returning`) et les cartes prises (`chosen`). `null` quand
 * aucun paiement n'est servi ; aucun compte n'est fait ici, pas même celui des DON!! qui manquent.
 */
export function readPayment(payment) {
    if (payment === null || typeof payment !== 'object') {
        return null;
    }
    const ids = (list) => (Array.isArray(list) ? list.filter((id) => typeof id === 'string') : []);

    return {
        seat: Number.isInteger(payment.seat) ? payment.seat : null,
        kind: typeof payment.for?.kind === 'string' ? payment.for.kind : null,
        card: typeof payment.for?.card === 'string' ? payment.for.card : null,
        due: Number.isInteger(payment.due?.rest) ? payment.due.rest : null,
        engaged: ids(payment.engaged),
        // Le coût d'un effet (E5/4.24, E6/4.18) : les DON!! à renvoyer au deck DON!! (`DON!! −X`) et les cartes encore à
        // choisir, dues ; celles qui sont engagées au renvoi, et les cartes que le coût prend déjà.
        dueReturn: Number.isInteger(payment.due?.return) ? payment.due.return : 0,
        dueCards: Number.isInteger(payment.due?.cards) ? payment.due.cards : 0,
        returning: ids(payment.returning),
        chosen: ids(payment.chosen),
    };
}

/**
 * Les actions que le serveur offre au siège interrogé (`projection.legalActions`), réduites à leur identifiant, leur
 * genre (E6/4.5), ce qu'elles désignent et leur valeur (E6/4.6 : `give_don:s0-c00=2` désigne `s0-c00`, vaut 2) :
 * l'écran n'en pose une que si elle y est, et envoie l'identifiant servi tel quel. Recopiés, jamais composés.
 */
export function readActions(actions) {
    return (Array.isArray(actions) ? actions : [])
        .filter((action) => typeof action?.id === 'string' && typeof action?.kind === 'string')
        .map((action) => ({
            id: action.id,
            kind: action.kind,
            designates: Array.isArray(action.designates)
                ? action.designates.filter((id) => typeof id === 'string') : [],
            value: Number.isInteger(action.value) ? action.value : null,
            // Une action offerte mais sans effet (`idle`, E5/4.23, 6.13), servie seulement vraie (E6/4.12).
            ...(action.idle === true ? { idle: true } : {}),
            // Les cibles d'un attaquant, servies avec `declare_attack` seul (E5/4.13.1, E6/4.10) : absentes ailleurs.
            ...(Array.isArray(action.targets)
                ? { targets: action.targets.filter((id) => typeof id === 'string') } : {}),
        }));
}

/**
 * LES RÉPONSES VÉRIFIÉES (`projection.arrangements`, `Arrangement#ce-qu-elle-decrit`) — one-piece E6/4.16 : le genre de
 * la réponse, ses candidates, les tailles permises, les côtés d'un deck, les cartes imposées. Recopiées : l'écran
 * n'en énumère aucune permutation, il compose la réponse que la grammaire de l'arrangement écrit et le serveur la juge.
 */
export function readArrangements(arrangements) {
    const ids = (list) => listOf(list).filter((id) => typeof id === 'string');

    return listOf(arrangements).filter((one) => typeof one?.kind === 'string').map((one) => ({
        kind: one.kind,
        candidates: ids(one.candidates),
        sizes: listOf(one.sizes).filter((size) => Number.isInteger(size) && size > 0),
        sides: one.sides === true,
        required: ids(one.required),
    }));
}

/**
 * LES EFFETS DE LA RÉSOLUTION (`resolution`, `state.md#resolution`) — one-piece E6/4.12 : la carte et la fenêtre de
 * chaque effet en file (`queue`), celle de l'effet en cours (`current.effect`), la carte, l'effet et l'issue de chaque
 * effet ouvert depuis le dernier fait (`outcomes`). Recopiés : une entrée d'une carte cachée n'est pas servie.
 */
export function readEffects(resolution) {
    const entry = (one) => ({
        seat: Number.isInteger(one?.seat) ? one.seat : null,
        card: typeof one?.card === 'string' ? one.card : null,
        // Le numéro de sa carte, servi avec l'entrée (E5/4.19) : le panneau d'une page rechargée la dessine (E6/4.12.1).
        number: typeof one?.number === 'string' ? one.number : null,
        effect: typeof one?.effect === 'string' ? one.effect : null,
        window: typeof one?.window === 'string' ? one.window : null,
    });
    const current = resolution?.current?.effect ?? null;

    return {
        // Les `[Une fois par tour]` activés ce tour (`activated`, E5/4.21, E6/4.14) : la marque « 1×/turn · used ».
        activated: listOf(resolution?.activated).filter((one) => typeof one?.card === 'string')
            .map((one) => ({ card: one.card, effect: typeof one.effect === 'string' ? one.effect : null })),
        queue: listOf(resolution?.queue).map(entry),
        current: current !== null && typeof current === 'object' ? entry(current) : null,
        outcomes: listOf(resolution?.outcomes).map((one) => ({ ...entry(one),
            status: typeof one?.status === 'string' ? one.status : null })),
    };
}

/**
 * LES EFFETS EN COURS (`effects[]`, `state.md#effects`) — one-piece E6/4.14 : le siège de l'effet, ce qu'il modifie,
 * son nombre (`amount`, ou la base fixée d'un `base_*`, ou `null` pour un compte), le nom qu'il pose (le mot-clef, la
 * fenêtre, le verbe), ses cartes, sa durée, le joueur visé. Recopiés : rien n'est compté ni relu ici.
 */
export function readValues(effects) {
    const nameOf = (one) => [one?.keyword, one?.window, one?.verb].find((name) => typeof name === 'string') ?? null;

    return listOf(effects).filter((one) => typeof one?.modifies === 'string').map((one) => {
        const base = one.modifies === 'base_power' || one.modifies === 'base_cost';
        const amount = Number.isInteger(one.amount) ? one.amount : null;

        return {
            seat: Number.isInteger(one.seat) ? one.seat : null,
            modifies: one.modifies,
            amount: base ? null : amount,
            set: base ? amount : null,
            name: nameOf(one),
            cards: listOf(one.cards).filter((id) => typeof id === 'string'),
            until: typeof one.until === 'string' ? one.until : null,
            player: Number.isInteger(one.player) ? one.player : null,
        };
    });
}

/** Le siège mis en bas : celui que la projection dit servir, sinon celui que la page connaît, sinon 0. */
function viewerOf(projection, data, hint) {
    for (const candidate of [projection?.forSeat, projection?.seat, hint]) {
        if (Number.isInteger(candidate)) {
            return candidate;
        }
    }
    const human = (data?.seats ?? []).find((seat) => seat.controller === 'human');

    return Number.isInteger(human?.position) ? human.position : 0;
}

function readSeat(seat, position, servedSeats, derived = {}) {
    const zones = seat?.zones ?? {};
    const about = servedSeats.find((candidate) => candidate.position === position) ?? {};
    const given = givenTo(seat?.don);
    const card = (one) => readCard(one, given, derived);

    return {
        position,
        name: about.name ?? null,
        controller: about.controller ?? null,
        deckName: about.deck ?? null,
        leader: listOf(zones.leader).map(card)[0] ?? null,
        characters: listOf(zones.character).map(card),
        stage: listOf(zones.stage).map(card)[0] ?? null,
        hand: { count: countOf(zones.hand), cards: listOf(zones.hand).map(card) },
        // Les cartes du deck telles que servies : de dos, sauf celles qu'un effet du lecteur regarde
        // (`OnePieceHiddenCards#vues`) — la fenêtre de consultation les montre (E6/4.17).
        deck: { count: countOf(zones.deck), cards: listOf(zones.deck).map(card) },
        trash: { count: countOf(zones.trash), cards: listOf(zones.trash).map(card) },
        life: { count: countOf(zones.life), cards: listOf(zones.life).map(card) },
        don: donCounts(seat?.don),
        dons: donIds(seat?.don),
        // Les identités des DON!! du deck DON!!, telles que servies (`state: deck`) : une désignation peut en nommer une
        // (E6/4.17.2), que la zone ne dessine pas une à une.
        donDeck: (Array.isArray(seat?.don) ? seat.don : [])
            .filter((one) => one?.state === 'deck' && typeof one.id === 'string').map((one) => one.id),
    };
}

/**
 * Les identités des DON!! de la zone de Coût, redressées puis épuisées, dans l'ordre servi (E6/4.7) : la zone les
 * dessine dans cet ordre, et un geste du tampon de paiement en nomme une (`engage_don:s0-d02`). `null` sans DON!! servies.
 */
export function donIds(don) {
    if (!Array.isArray(don)) {
        return null;
    }
    const of = (state) => don.filter((one) => one?.state === state && typeof one.id === 'string').map((one) => one.id);

    return { active: of('active'), rested: of('rested') };
}

/**
 * Une carte servie, réduite à ce que le plateau dessine. `number` est `null` pour une carte cachée. Une valeur dérivée
 * vient de la carte si elle y est servie, sinon de `derived[id]` (la projection E5/4.5), sinon elle est `null`.
 * `arrived` est le tour où la carte est entrée dans sa zone (`3.7.4`), recopié : la marque « Played this turn » le
 * compare au tour servi (E6/4.7).
 */
export function readCard(card, given = {}, derived = {}) {
    if (card === null || typeof card !== 'object') {
        return { id: null, number: null, rested: false, faceUp: false, power: null, cost: null, don: 0,
            arrived: null };
    }
    const id = typeof card.id === 'string' ? card.id : null;
    const values = (id !== null && derived !== null && typeof derived[id] === 'object') ? derived[id] : {};
    const served = (key) => {
        if (Number.isInteger(card[key])) {
            return card[key];
        }

        return Number.isInteger(values[key]) ? values[key] : null;
    };

    return {
        id,
        number: typeof card.card === 'string' ? card.card : null,
        rested: card.state === 'rested',
        faceUp: card.faceUp === true,
        power: served('power'),
        cost: served('cost'),
        don: served('don') ?? (id !== null ? given[id] ?? 0 : 0),
        arrived: Number.isInteger(card.arrived) ? card.arrived : null,
    };
}

/** Les DON!! d'un siège par état (`deck`, `active`, `rested`, `given`) — `null` quand le siège ne les sert pas. */
export function donCounts(don) {
    if (!Array.isArray(don)) {
        return null;
    }
    const counts = { deck: 0, active: 0, rested: 0, given: 0 };
    for (const one of don) {
        if (Object.hasOwn(counts, one?.state)) {
            counts[one.state] += 1;
        }
    }

    return counts;
}

/** Le nombre de DON!! données sous chaque carte, par identité de porteur (`holder`). */
function givenTo(don) {
    const given = {};
    for (const one of Array.isArray(don) ? don : []) {
        if (one?.state === 'given' && typeof one.holder === 'string') {
            given[one.holder] = (given[one.holder] ?? 0) + 1;
        }
    }

    return given;
}

function readBattle(battle) {
    if (battle === null || typeof battle !== 'object') {
        return null;
    }

    // `damages` : les dégâts que le combat doit encore infliger, écrit seulement non nul (`state.md#battle`) — absent,
    // c'est 0 ; `replacement` : un remplacement de ce dégât demandé ou réglé, `null` sans (E6/4.20).
    return { step: battle.step ?? null, attacker: battle.attacker ?? null, target: battle.target ?? null,
        damages: Number.isInteger(battle.damages) ? battle.damages : 0,
        replacement: typeof battle.replacement === 'string' ? battle.replacement : null };
}

/**
 * LE K.O. QUI ATTEND SON REMPLACEMENT (`resolution.knockOut`, `state.md#resolution`, E5/4.27) — one-piece E6/4.21 : la
 * carte, son siège et sa destination (`to`, une valeur de `ZoneKind`, absente pour un K.O. qui va au Trash). Recopiés ;
 * `null` quand rien n'attend. Le plateau d'avant un rang de remplacement y lit le premier trajet, qui s'interrompt.
 */
export function readKnockOut(knockOut) {
    if (knockOut === null || typeof knockOut !== 'object' || typeof knockOut.card !== 'string') {
        return null;
    }

    return { card: knockOut.card, seat: Number.isInteger(knockOut.seat) ? knockOut.seat : null,
        to: typeof knockOut.to === 'string' ? knockOut.to : null };
}

/**
 * LE PAS QUI A ÉCRIT LE RANG LU (`projection.step`, E5/4.6, `state.md#step`) — one-piece E6/4.3. Recopié, jamais
 * complété : `moves` dans l'ordre servi, `partial` vrai seulement s'il est servi vrai. `null` quand rien n'est servi.
 */
export function readStep(data) {
    const step = data?.projection?.step;
    if (step === null || typeof step !== 'object') {
        return null;
    }

    return {
        sequence: Number.isInteger(step.sequence) ? step.sequence : null,
        kind: typeof step.kind === 'string' ? step.kind : null,
        seat: Number.isInteger(step.seat) ? step.seat : null,
        partial: step.partial === true,
        moves: Array.isArray(step.moves) ? step.moves.map(readMove) : [],
    };
}

/**
 * Un mouvement servi, ses champs recopiés ; un genre inconnu reste tel quel, c'est au lecteur de pas de le refuser.
 * Les places d'un `don` sont servies par leur seul nom (`don_deck`, `active`, `rested`, `given`, E5/4.8) : elles se
 * lisent comme une place sans siège, `{seat: null, zone}` ; `count` et `cards` (`ready`) sont recopiés, `revealed` —
 * le nom de place au départ d'une carte que le mouvement révèle (E5/4.12) — aussi, comme l'attaquant et la cible d'un
 * `attack` et l'écart d'un `power` (`amount`, E5/4.13 à 4.15) ; les deux puissances comparées d'un `clash` et son issue
 * (`attack`, `defense`, `won`, E5/4.16), recopiées : l'écran ne les compare pas.
 */
function readMove(move) {
    const place = (where) => (typeof where === 'string' ? { seat: null, zone: where } : {
        seat: Number.isInteger(where?.seat) ? where.seat : null,
        zone: typeof where?.zone === 'string' ? where.zone : null,
    });

    return {
        kind: typeof move?.kind === 'string' ? move.kind : null,
        card: typeof move?.card === 'string' ? move.card : null,
        hidden: move?.hidden === true,
        from: place(move?.from),
        to: place(move?.to),
        faceDown: move?.faceDown === true,
        seat: Number.isInteger(move?.seat) ? move.seat : null,
        zone: typeof move?.zone === 'string' ? move.zone : null,
        first: Number.isInteger(move?.first) ? move.first : null,
        turn: Number.isInteger(move?.turn) ? move.turn : null,
        phase: typeof move?.phase === 'string' ? move.phase : null,
        count: Number.isInteger(move?.count) ? move.count : null,
        // Les cartes d'un `mark` sont servies `{card, hidden?}` (E5/4.21) : leurs identités, comme celles d'un `ready`.
        cards: Array.isArray(move?.cards) ? move.cards.map((one) => (move?.kind === 'mark' ? one?.card : one))
            .filter((id) => typeof id === 'string') : [],
        // Les cartes d'un `choose` (E5/4.23, E6/4.16), dans l'ordre choisi : `{card, hidden}`, recopiées.
        chosen: move?.kind === 'choose' && Array.isArray(move?.cards) ? move.cards
            .filter((one) => typeof one?.card === 'string').map((one) => ({ card: one.card, hidden: one.hidden === true }))
            : [],
        revealed: typeof move?.revealed === 'string' ? move.revealed : null,
        attacker: typeof move?.attacker === 'string' ? move.attacker : null,
        target: typeof move?.target === 'string' ? move.target : null,
        amount: Number.isInteger(move?.amount) ? move.amount : null,
        // Les valeurs et les marques d'un effet (E5/4.21, E6/4.14) : la base fixée (`set`), ce que l'effet modifie,
        // le nom qu'il pose, sa durée, le joueur visé — recopiés.
        set: Number.isInteger(move?.set) ? move.set : null,
        modifies: typeof move?.modifies === 'string' ? move.modifies : null,
        name: typeof move?.name === 'string' ? move.name : null,
        until: typeof move?.until === 'string' ? move.until : null,
        player: Number.isInteger(move?.player) ? move.player : null,
        attack: Number.isInteger(move?.attack) ? move.attack : null,
        defense: Number.isInteger(move?.defense) ? move.defense : null,
        won: typeof move?.won === 'boolean' ? move.won : null,
        // La fin (`game_over`, E5/4.28, E6/4.22) : le résultat, le gagnant, une cause par siège, recopiés ; le tour
        // supplémentaire (`turn_start`, `extra: true`), servi seulement vrai.
        result: typeof move?.result === 'string' ? move.result : null,
        winner: Number.isInteger(move?.winner) ? move.winner : null,
        causes: Array.isArray(move?.causes) ? move.causes.map((cause) => (typeof cause === 'string' ? cause : null))
            : [],
        extra: move?.extra === true,
        // L'effet (E5/4.19, E6/4.12) : son identifiant, sa fenêtre et son issue, `null` tant qu'il attend son coût.
        effect: typeof move?.effect === 'string' ? move.effect : null,
        window: typeof move?.window === 'string' ? move.window : null,
        outcome: typeof move?.outcome === 'string' ? move.outcome : null,
        // Les cartes déplacées par un effet (E5/4.20, E6/4.13) : où une carte entre dans un deck ou une Vie
        // (`position`), posée épuisée (`rested`, servi seulement vrai), la face d'un `flip` (`faceUp`), et les cartes
        // d'un `reveal` avec leur numéro servi (`shown`) — `cards` n'y porte pas des identités.
        position: ['top', 'bottom'].includes(move?.position) ? move.position : null,
        rested: move?.rested === true,
        faceUp: typeof move?.faceUp === 'boolean' ? move.faceUp : null,
        shown: move?.kind === 'reveal' && Array.isArray(move?.cards)
            ? move.cards.filter((one) => typeof one?.card === 'string')
                .map((one) => ({ card: one.card, number: typeof one.number === 'string' ? one.number : null }))
            : [],
        // Un remplacement (`replace`, E5/4.27, E6/4.21) : le fait qu'il remplace ; une protection qui joue (`prevent`) :
        // l'effet en cours qui protège — recopiés.
        instead: typeof move?.instead === 'string' ? move.instead : null,
        by: typeof move?.by === 'string' ? move.by : null,
        // L'étape du combat atteinte (`battle_step`, E5/5.2.2, E6/4.39) ; l'étape quittée, `from`, se lit comme une place
        // sans siège (`{seat: null, zone: 'attack'}`) et l'écran ne s'en sert pas : la bande joue l'étape atteinte.
        step: typeof move?.step === 'string' ? move.step : null,
    };
}

/**
 * LE JOURNAL LÉGER (`projection.journal`, E5/4.7, `state.md#journal`) : au plus six lignes, la plus récente en
 * dernier. Chaque ligne reçoit sa clef d'écran, `sequence:position` — sa place parmi les lignes du même rang —, qui
 * dit à l'écran ce qu'il a déjà écrit. `text` est `null` pour un genre sans gabarit : l'écran imprime alors `key`.
 */
export function readJournal(data) {
    return readLines(data?.projection?.journal);
}

/**
 * UNE PAGE DU JOURNAL (`projection.journalPage`, E5/4.34, `state.md#journal-par-pages`) — one-piece E6/4.32 : ses
 * lignes, lues comme celles de `journal`, et le curseur de la page d'avant (`null` : il n'y a plus rien). `null` quand
 * la réponse n'en porte aucune, ou la sert `null` (un curseur faux) : aucune ligne n'est alors inventée.
 */
export function readPage(data) {
    const page = data?.projection?.journalPage;
    if (page === null || typeof page !== 'object' || !Array.isArray(page.lines)) {
        return null;
    }

    return { lines: readLines(page.lines), before: readBefore(page.before) };
}

/** Un curseur servi, recopié tel quel : un objet, ou `null` (la lecture a atteint l'origine). */
function readBefore(before) {
    return before !== null && typeof before === 'object' ? before : null;
}

function readLines(served) {
    const lines = Array.isArray(served) ? served : [];
    const positions = {};

    return lines.map((line) => {
        const sequence = Number.isInteger(line?.sequence) ? line.sequence : null;
        const position = positions[sequence] ?? 0;
        positions[sequence] = position + 1;

        return {
            id: `${sequence}:${position}`,
            sequence,
            turn: Number.isInteger(line?.turn) ? line.turn : null,
            seat: Number.isInteger(line?.seat) ? line.seat : null,
            key: typeof line?.key === 'string' ? line.key : '',
            text: typeof line?.text === 'string' ? line.text : null,
            // Les trous de la ligne (E6/4.12 : le numéro et la fenêtre d'un `effect.nothing`), recopiés.
            params: line?.params !== null && typeof line?.params === 'object' ? line.params : {},
        };
    });
}

/**
 * La réponse de `/advance` (`data.projection`) ou de `/action` (`data`) remise dans la forme de `/state` : la
 * projection et son rang remplacent ceux d'avant, les sièges servis par `/state` restent, le statut suit
 * `projection.lifecycle`. L'état brut d'avant est retiré : seul le rang neuf est vrai.
 */
export function withProjection(data, projection) {
    const { state: _stale, ...rest } = data ?? {};

    return {
        ...rest,
        sequence: projection?.sequence ?? null,
        status: projection?.lifecycle ?? data?.status ?? null,
        projection,
    };
}

/** Un refus servi (`{success: false, error}`) : son code et son message, mot pour mot. */
export function readRefusal(body) {
    return {
        code: typeof body?.error?.code === 'string' ? body.error.code : null,
        message: typeof body?.error?.message === 'string' ? body.error.message : null,
    };
}

/** Une zone servie en liste ; une zone servie par son seul compte n'a pas de cartes à dessiner. */
function listOf(zone) {
    return Array.isArray(zone) ? zone : [];
}

/** Le compte d'une zone : sa longueur, ou le nombre servi à sa place ; `null` si elle n'est pas servie. */
export function countOf(zone) {
    if (Array.isArray(zone)) {
        return zone.length;
    }
    if (Number.isInteger(zone)) {
        return zone;
    }
    if (Number.isInteger(zone?.count)) {
        return zone.count;
    }

    return null;
}
