/*
 * CE QU'UNE CAMPAGNE CYBERPUNK DIT, sans DOM (`tests/js/unit/simulation-cyberpunk.test.js`) : sa configuration, sa
 * synthèse (`document/engine/synthesis.md`), et la comparaison de deux.
 *
 * Tout se lit du deck étudié. Rien n'est écarté parce que son échantillon est petit.
 */

const HANDS = { keep: 'keeps', mulligan: 'mulligans' };
const FIRST = { deck: 'deck first', opponent: 'opponent first' };

export const POSITIONS = { first: 'Played first', second: 'Played second' };

/** Les clefs de `measures`, et ce qu'elles additionnent. */
export const MEASURES = {
    powerPlayed: 'Power played',
    eddiesSpent: 'Eddies spent',
    rivalPowerDefeated: 'Rival power defeated',
    gigsStolen: 'Gigs stolen',
};

/** Ce que `notCompared` peut nommer (`synthesis.md#cote-a-cote`). */
const PARTS = {
    actions: 'the choices',
    measures: 'the four measures',
    openingHand: 'the opening hands',
    variants: 'the variants of one seed',
    values: 'the values of both seats',
    'search.deck': 'the searches of the studied deck',
    'search.opponent': 'the searches of the opponent',
    'openingHand.hands': 'the exact hands',
    combos: 'the combos',
};

/** Les huit variantes imposées : chaque main gardée ou changée, chaque joueur premier. */
export function isImposed({ deckHand, opponentHand, first }) {
    return deckHand !== null && opponentHand !== null && first !== null;
}

/** `deck keeps · opponent mulligans · deck first` */
export function variantLabel({ deckHand, opponentHand, first }) {
    return [
        `deck ${HANDS[deckHand] ?? 'decides'}`,
        `opponent ${HANDS[opponentHand] ?? 'decides'}`,
        FIRST[first] ?? 'first player decided',
    ].join(' · ');
}

/** La même, avec la position que la graine lui a donnée quand la variante ne l'impose pas. */
export function seatedLabel(variant) {
    return variantLabel(variant) + (variant.first === null ? ` · ${POSITIONS[variant.position].toLowerCase()}` : '');
}

const counted = (count, one, many) => `${count.toLocaleString('en')} ${count === 1 ? one : many}`;

/** Une configuration en deux lignes : qui contre qui, puis combien et par qui. */
export function describe({ deck, opponents, behaviours, seeds, variants }, names) {
    const named = (list) => names.lists[list] ?? list;
    const lists = opponents.lists ?? null;

    return {
        title: `${named(deck)} vs ${lists === null ? `every ${opponents.signature} list` : lists.map(named).join(', ')}`,
        detail: [
            counted(seeds, 'seed', 'seeds'),
            variants.length === 1 ? variantLabel(variants[0]) : counted(variants.length, 'variant', 'variants'),
            `${behaviours.deck} vs ${behaviours.opponent}`,
        ].join(' · '),
    };
}

/** Le JSON de la configuration, depuis ce que les champs disent (`campaign.md#clefs`). */
export function composed({ deck, by, lists, signature, behaviours, seeds, variants, synthesis, threads }) {
    return {
        format: '1.0',
        deck,
        opponents: by === 'signature' ? { signature } : { lists },
        behaviours,
        seeds,
        variants,
        synthesis,
        threads,
    };
}

/** Les victoires, les égalités et les défaites : `games − wins − draws`. */
export function losses({ games, wins, draws }) {
    return games - wins - draws;
}

/**
 * <a id="garder-changer"></a>
 * Combien de parties gardées une main distribuée par UNE graine donne à cette position, ou `null` quand la campagne ne
 * joue pas chaque départ des deux façons : l'écart entre garder et changer ne se lit qu'alors
 * (`synthesis.md#garder-changer`).
 */
export function gamesPerDeal({ variants }, position, lists) {
    const key = ({ deckHand, opponentHand, first }) => `${deckHand}/${opponentHand}/${first}`;
    const keys = new Set(variants.map(key));
    const paired = variants.every((variant) => isImposed(variant)
        && keys.has(key({ ...variant, deckHand: variant.deckHand === 'keep' ? 'mulligan' : 'keep' })));
    const first = position === 'first' ? 'deck' : 'opponent';
    const kept = variants.filter((variant) => variant.deckHand === 'keep' && variant.first === first).length;

    return paired && kept > 0 ? kept * lists : null;
}

/**
 * Une ligne d'un des trois grains : les mains JOUÉES (gardées ou reçues), et, sur une campagne qui apparie ses
 * départs, l'écart entre changer et garder, avec le nombre de mains distribuées derrière lui.
 */
export function handRow({ kept, mulliganed, received }, perDeal) {
    return {
        kept,
        mulliganed,
        received,
        played: { games: kept.games + received.games, wins: kept.wins + received.wins },
        gap: perDeal === null || kept.games === 0 ? null : {
            wins: mulliganed.wins - kept.wins, games: kept.games, deals: kept.games / perDeal,
        },
    };
}

/** Les lignes les plus fréquentes d'abord ; l'ordre de la synthèse départage. */
export function byGames(rows) {
    const games = ({ kept, mulliganed, received }) => kept.games + mulliganed.games + received.games;

    return [...rows].sort((one, other) => games(other) - games(one));
}

/** `3 Units · 1 Gear · 2 Programs` */
export function shapeLabel({ units, gears, programs }) {
    return [
        counted(units, 'Unit', 'Units'), counted(gears, 'Gear', 'Gears'), counted(programs, 'Program', 'Programs'),
    ].join(' · ');
}

/** Une main exacte : `2× Secondhand Bombus · Sketchy Ripper` */
export function handLabel(hand, names) {
    const copies = new Map();
    for (const card of hand) {
        copies.set(card, (copies.get(card) ?? 0) + 1);
    }

    return [...copies].map(([card, count]) => `${count > 1 ? `${count}× ` : ''}${names.cards[card] ?? card}`).join(' · ');
}

/** `roll_gig` → `roll gig` : l'identifiant du moteur, lisible. */
export function kindLabel(kind) {
    return kind.replaceAll('_', ' ');
}

/** Les deux sièges de `search`, dans l'ordre de l'écran. */
export const SEARCHERS = { deck: 'the studied deck', opponent: 'the opponent' };

/**
 * L'estimation moyenne d'une action, avec ses décisions et ses tirages (`synthesis.md#recherche`) ; `—` quand aucune
 * décision ne l'a essayée, ce qui n'est pas 0 %.
 */
export function estimate({ decisions, playouts, estimates }) {
    return decisions === 0 ? '—' : `${(estimates / decisions / 100).toFixed(1)}% · `
        + `${counted(decisions, 'decision', 'decisions')} · ${counted(playouts, 'playout', 'playouts')}`;
}

/** Les choix cherchés, tour par tour : `[[0, […]], [1, […]]]`, dans l'ordre de la synthèse. */
export function byTurn(choices) {
    const turns = new Map();
    for (const choice of choices) {
        turns.set(choice.turn, [...(turns.get(choice.turn) ?? []), choice]);
    }

    return [...turns];
}

/* ---- Les combos (`document/engine/combos.md`). ---- */

/** Une suite, dans l'ordre où ses cartes ont été jouées ; c'est aussi ce qui la nomme d'une campagne à l'autre. */
export function suiteLabel(cards, names) {
    return cards.map((card) => names.cards[card] ?? card).join(' → ');
}

/** Ce qu'une carte a fait à une autre, par la forme de leur lien (`combos.md#lien`). */
const ACTS = {
    equipped: 'equipped to', played: 'played by', targeted: 'targeted by', triggered: 'triggered by',
};

/**
 * Les liens d'une chaîne, dans son ordre : `Zetatech Faceplate (2) equipped to River Ward (1)`. Le rang d'une carte la distingue de son double.
 * Seul un Gear posé se dit de celui qui agit ; les autres, de la carte qui a été jouée, touchée ou déclenchée.
 */
export function linkLabels({ cards, links }, names) {
    const card = (rank) => `${names.cards[cards[rank]] ?? cards[rank]} (${rank + 1})`;

    return links.map(({ from, to, form }) => (form === 'equipped'
        ? `${card(from)} ${ACTS[form]} ${card(to)}`
        : `${card(to)} ${ACTS[form]} ${card(from)}`));
}

/** Une façon, tour par tour ; un tour sauté se dit. */
export function wayLabel(turns, names) {
    return turns.map((cards) => (cards.length === 0 ? 'nothing' : handLabel(cards, names))).join(' | ');
}

/** Un play nommé que personne n'a joué n'a pas de moyenne : il se range après toutes les autres. */
const mean = (key) => (row) => (row.games === 0 ? -Number.MAX_VALUE : row[key].total / row.games);

/** Ce par quoi une table de suites se range, toujours le plus grand d'abord. */
export const SUITE_ORDERS = {
    value: { label: 'Total value', by: (row) => row.value.total },
    mean: { label: 'Mean value', by: mean('value') },
    games: { label: 'Games', by: (row) => row.games },
    gap: { label: 'Mean gap', by: mean('gap') },
};

/** Les suites d'une longueur (`0` : toutes), rangées ; à égalité, l'ordre de la synthèse. */
export function suitesBy(suites, order, length = 0) {
    const { by } = SUITE_ORDERS[order];

    return suites.filter(({ cards }) => length === 0 || cards.length === length)
        .sort((one, other) => by(other) - by(one));
}

/**
 * Les suites que les deux campagnes écrivent, par paires, et combien une seule écrit : celles-là ne sont pas à zéro
 * dans l'autre, leur compte y est inconnu (`combos.md#additionner`).
 */
export function suitesOfBoth(ones, others) {
    const key = ({ cards, links = [] }) => [
        cards.join('/'), ...links.map(({ from, to, form }) => `${from}>${to}:${form}`),
    ].join(' ');
    const against = new Map(others.map((row) => [key(row), row]));
    const pairs = ones.filter((row) => against.has(key(row))).map((row) => [row, against.get(key(row))]);

    return { pairs, alone: [ones.length - pairs.length, others.length - pairs.length] };
}

/* ---- La comparaison : des paires de comptes, chacune sous le chemin qui la nomme. ---- */

/** Les deux comptes d'un chemin ; une ligne absente des deux compte zéro (`synthesis.md#comparer`). */
export function pair(counts, path) {
    return counts[path] ?? [0, 0];
}

/** Ce qui nomme les lignes d'une liste, dans l'une ou dans l'autre : `rowNames(counts, 'opponents')` → `['bbg', …]`. */
export function rowNames(counts, list) {
    const names = new Set();
    for (const path of Object.keys(counts)) {
        if (path.startsWith(`${list}[`)) {
            names.add(path.slice(list.length + 1, path.indexOf(']', list.length)));
        }
    }

    return [...names];
}

/** Une forme ou une variante depuis son nom dans un chemin : `3/1/2`, `keep/null/deck/first`. */
export function namedShape(name) {
    const [units, gears, programs] = name.split('/').map(Number);

    return { units, gears, programs };
}

export function namedVariant(name) {
    const [deckHand, opponentHand, first, position] = name.split('/').map((part) => (part === 'null' ? null : part));

    return { deckHand, opponentHand, first, position };
}

/** Ce que la comparaison laisse de côté, et pourquoi. */
export function leftOut(notCompared) {
    const why = {
        'openingHand.hands': 'almost all of them are in one campaign only, read them in each',
        combos: 'only one of the two campaigns counted them, their values are not in the same points, or one counted linked cards and the other chains',
    };

    return notCompared.map((part) => (
        `${PARTS[part] ?? part}: ${why[part] ?? 'only one of the two campaigns counted them'}`));
}
