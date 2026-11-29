/*
 * LES CARTES DÉPLACÉES PAR UN EFFET, À L'ÉCRAN — one-piece E6/4.13, sa moitié PURE (lignes 5.1.1 à 5.1.12, 5.2.1 à
 * 5.2.9, 5.3.9 et 5.4.1 à 5.4.7 de l'épreuve, démos B13, B15, B16). Éprouvé par
 * `tests/js/unit/session-onepiece-moved.test.js`, sans DOM ; `board-moved-anim.js` en joue les appels.
 *
 * Un rang imposé où un effet travaille sert ses cartes dans l'ordre d'`EffectCards` (E5/4.20, `state.md#effet`) :
 * `reveal`, puis chaque carte — `ko`, le `don` des DON!! qu'elle portait, son `move` —, puis les cartes reposées dans
 * leur deck, puis `flip`, puis `shuffle`. Ce module traduit les trois genres neufs et regroupe ce que l'épreuve joue
 * ENSEMBLE ; le trajet d'un `move` reste celui de `board-step.js`, qui lit ici ses compléments :
 *
 *   - `ko`, puis le `don` et le `move` de LA carte → `ko` : le tampon et la secousse, puis le Trash ; ses DON!!
 *     reviennent épuisées EN MÊME TEMPS (B13, 5.3.9) ;
 *   - `reveal {seat, from, cards}` → `reveal` : chaque carte montrée au panneau « En jeu », née de la zone servie dans
 *     `from` (E5/4.20.1, ADR 0457 point 2), puis rendue (5.1.9) ;
 *   - `reveal`, puis le `move` du MÊME nom de carte de cette zone vers une main → `reveal` dont la carte porte sa
 *     destination (`to`) : montrée au panneau, elle va de là à la main sans repasser par sa zone, retournée en entrant
 *     dans une main que le lecteur ne voit pas (5.1.8, ADR 0457 point 3) ; le `move` est absorbé ;
 *   - `flip {card, faceUp}` → `flip` : la carte se retourne sur place (5.4.5) ;
 *   - `move` du deck au Trash → `mill` : née de dos sur le deck, retournée en route, au Trash (5.1.4) ;
 *   - `don {given → rested}` puis le départ du terrain de sa carte, dans un rang imposé → `returning` sur le départ :
 *     les DON!! reviennent pendant que la carte part (5.3.9).
 *
 * Un `ko` n'est plus deviné du `clash` du rang (E6/4.9) : le serveur le sert, au combat comme par un effet
 * (E5/4.16, E5/4.20). Un Personnage qui part au Trash sans `ko` est un simple départ (5.2.6), sans tampon.
 *
 * Il ne DÉCIDE rien : chaque identité, chaque numéro, `position`, `rested` et `faceUp` sont servis et recopiés ; le
 * regroupement suit l'ordre servi (le `don` et le `move` qui suivent le `ko` de LA MÊME carte), il ne réordonne rien.
 */

/** Les genres de mouvement que cette task fait jouer (E5/4.20). */
export const KO = 'ko';
export const REVEAL = 'reveal';
export const FLIP = 'flip';

/** Les zones du terrain : une carte qui les quitte rend ses DON!! données (5.3.9). */
export const FIELD = ['character', 'stage', 'leader'];

const isReturn = (move, id) => move.kind === 'don' && move.card === id && move.from.zone === 'given'
    && move.to.zone === 'rested';
const isDeparture = (move, id) => move.kind === 'move' && move.card === id && FIELD.includes(move.from.zone);
const samePlace = (a, b) => a.seat === b.seat && a.zone === b.zone;

/**
 * Le `move` qu'un `reveal` relie (E5/4.20.1, `state.md#recherche-revelee`) : le premier `move` qui le suit et porte
 * le MÊME nom de carte — l'identité pour son propriétaire, la place de main pour l'autre siège, l'écran ne compare que
 * deux noms servis —, parti de la zone servie dans `from` et arrivé dans une main. Sans `from`, ou quand ce premier
 * `move` va ailleurs, aucun lien : le geste reste celui de la 4.13 (montrée, puis rendue).
 */
function linkOf(moves, at, name, absorbed) {
    const from = moves[at].from;
    if (from.zone === null) {
        return -1;
    }
    const next = moves.findIndex((one, i) => i > at && !absorbed.has(i) && one.kind === 'move' && one.card === name);

    return next >= 0 && samePlace(moves[next].from, from) && moves[next].to.zone === 'hand' ? next : -1;
}

/** Chaque `reveal` et les `move` que ses cartes montrées relient (`linkOf`), absorbés. */
function linked(moves, absorbed, groups) {
    moves.forEach((move, at) => {
        if (move.kind !== REVEAL) {
            return;
        }
        const links = new Map();
        move.shown.filter((one) => one.number !== null).forEach((one) => {
            const next = linkOf(moves, at, one.card, absorbed);
            if (next >= 0) {
                absorbed.add(next);
                links.set(one.card, moves[next]);
            }
        });
        if (links.size > 0) {
            groups.set(at, { links });
        }
    });
}

/**
 * Ce que les mouvements servis regroupent : pour chaque `ko`, le `don` qui rend les DON!! de sa carte et le `move` qui
 * la porte au Trash ; pour chaque `reveal`, le `move` que chacune de ses cartes montrées relie (`links`, nom →
 * `move`) ; dans un rang imposé (`imposed`), pour chaque `don {given → rested}` d'une carte, le départ du terrain de
 * cette carte qui le suit. Rend, par rang servi, ce qu'il absorbe (`absorbed`, les rangs sautés) et ce
 * qu'il porte (`groups`, rang du `ko` ou du départ → `{don, move}`, rang du `reveal` → `{links}`).
 *
 * @param {Array<object>} moves les mouvements lus par `readStep()`
 * @param {?string} kind le genre du pas
 */
export function groupsOf(moves, kind = null) {
    const absorbed = new Set();
    const groups = new Map();
    moves.forEach((move, at) => {
        if (move.kind !== KO || absorbed.has(at)) {
            return;
        }
        const don = moves.findIndex((one, i) => i > at && !absorbed.has(i) && isReturn(one, move.card));
        const departs = moves.findIndex((one, i) => i > at && !absorbed.has(i) && isDeparture(one, move.card));
        [don, departs].filter((i) => i >= 0).forEach((i) => absorbed.add(i));
        groups.set(at, { don: don >= 0 ? moves[don] : null, move: departs >= 0 ? moves[departs] : null });
    });
    linked(moves, absorbed, groups);
    if (kind !== 'imposed') {
        return { absorbed, groups };
    }
    moves.forEach((move, at) => {
        if (!isReturn(move, move.card) || absorbed.has(at)) {
            return;
        }
        const departs = moves.findIndex((one, i) => i > at && !absorbed.has(i) && isDeparture(one, move.card));
        if (departs >= 0) {
            absorbed.add(at);
            groups.set(departs, { don: move, move: moves[departs] });
        }
    });

    return { absorbed, groups };
}

/** Le `don` qui rend les DON!! d'une carte, en appel du lecteur de pas (`donCall` de `board-step.js`). */
export function returningOf(don) {
    return don === null ? null : { op: 'don', seat: don.seat, count: don.count ?? 0, from: 'given', to: 'rested',
        card: don.card };
}

/**
 * Le K.O. (5.2.1, B13 ; 4.13, B6) : la carte par son identité, le trajet de son `move` servi, ses DON!! rendues ;
 * `null` quand le rang ne sert pas son départ (la pose la montre).
 */
export function koCall(move, group) {
    if (!group?.move) {
        return null;
    }

    return { op: KO, card: { id: move.card }, from: group.move.from, to: group.move.to,
        returning: returningOf(group.don) };
}

/**
 * Les cartes révélées (5.1.9) : leur nom et leur numéro SERVIS — le serveur les montre à tous ; une carte sans numéro
 * servi n'est pas montrée. `from` est la zone servie d'où elles partent (`null` : non servie, le deck de leur siège).
 * Une carte que le `reveal` relie à son `move` (`group.links`) porte sa destination (`to`) et sa face à l'arrivée
 * (`faceDown` : une main que le lecteur ne voit pas, ou le `move` caché ou face cachée) — recopiées, jamais déduites.
 */
export function revealCall(move, group = null, viewer = null) {
    const linked = (one) => {
        const next = group?.links?.get(one.card) ?? null;

        return next === null ? {} : { to: next.to,
            faceDown: next.hidden || next.faceDown || next.to.seat !== viewer };
    };
    const cards = move.shown.filter((one) => one.number !== null)
        .map((one) => ({ id: one.card, number: one.number, ...linked(one) }));

    return cards.length === 0 ? null : { op: REVEAL, seat: move.seat,
        from: move.from.zone === null ? null : move.from, cards };
}

/** Une carte retournée sur place (5.4.5) : sa face servie, son numéro lu dans l'état reçu quand elle se montre. */
export function flipCall(move, number) {
    return move.card === null || move.faceUp === null ? null
        : { op: FLIP, card: { id: move.card, number: move.faceUp ? number : null }, faceUp: move.faceUp };
}

/** Une carte du dessus du deck au Trash (5.1.4) : née de dos, retournée à son numéro servi au Trash. */
export function millCall(move, number) {
    return { op: 'mill', card: { id: move.card, number: move.hidden ? null : number }, from: move.from, to: move.to };
}

/**
 * Les compléments d'arrivée d'un appel de carte (5.2.9, 5.1.7, 5.1.11, 5.4.1) : posée épuisée (`rested`), à sa
 * position dans un deck ou une Vie (`position`) — recopiés, jamais déduits.
 */
export function landed(call, move) {
    const out = { ...call };
    if (move.rested) {
        out.rested = true;
    }
    if (move.position !== null && ['deck', 'life'].includes(move.to.zone)) {
        out.position = move.position;
    }

    return out;
}
