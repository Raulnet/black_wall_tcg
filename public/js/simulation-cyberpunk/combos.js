/*
 * LES CHAÎNES À L'ÉCRAN (cyberpunk E15/3.3, E17/2.8, `document/engine/combos.md`) : ce que chaque siège a joué, la value totale
 * la plus grande d'abord, avec ce qui en lie les cartes. Une synthèse d'un format d'avant montre ses combos, liées sur le papier,
 * et à part les suites que rien ne lie.
 *
 * Une position en porte des centaines de lignes : elle se demande quand on la choisit, et se garde ensuite.
 */

import { ask } from '../simulation/api.js';
import { el, folded, note, pagedTable, picker, table, title } from '../simulation/dom.js';
import { average, number, share, signed } from '../simulation/read.js';
import {
    linkLabels, MEASURES, POSITIONS, SEARCHERS, SUITE_ORDERS, suiteLabel, suitesBy, suitesOfBoth, wayLabel,
} from './read.js';

const API = '/api/cyberpunk/simulation-campaigns';
const FAMILIES = { chains: 'Chains: cards that acted on one another', graph: 'Combos: linked cards', outside: 'Suites without any link' };
const LENGTHS = [['0', 'Any length'], ['2', '2 cards'], ['3', '3 cards'], ['4', '4 cards']];

const num = (text) => ({ text, num: true });
const kept = new Map();

function load(id, signature, position) {
    const url = `${API}/${id}/combos?${new URLSearchParams({ opponent: signature, position })}`;
    if (!kept.has(url)) {
        const asked = ask(url);
        kept.set(url, asked);
        asked.catch(() => kept.delete(url));
    }

    return kept.get(url);
}

/** Un bloc qui s'emplit quand sa réponse arrive ; un refus s'y lit mot pour mot. */
function awaited(attributes, promise, draw) {
    const host = el('section', { ...attributes, 'aria-busy': 'true' }, note('Loading…'));
    promise.then((answer) => host.replaceChildren(...draw(answer)))
        .catch((error) => host.replaceChildren(el('div', { class: 'alert alert-danger', role: 'alert' }, error.message)))
        .finally(() => host.removeAttribute('aria-busy'));

    return host;
}

/** Les deux sièges d'une campagne, à une position du deck étudié. */
export function campaignCombos({ id, format }, opponent, position, names) {
    const { games } = opponent[position];
    const where = `${POSITIONS[position].toLowerCase()} against ${opponent.signature}`;

    return awaited({ 'data-combos': true, 'aria-label': 'Combos' }, load(id, opponent.signature, position), ({ combos }) => (
        combos === null ? [] : [
            title(`The combos, ${where}`),
            ...(combos.deck.chains === undefined ? explained(combos, format) : explainedChains(combos)),
            ...Object.entries(SEARCHERS).map(([seat, who]) => el('div', { 'data-combos-seat': seat },
                title(`The combos of ${who}, ${where}`),
                combos[seat].chains === undefined
                    ? sorted(`${seat}-graph`, combos[seat].graph, 'Combos', games, names)
                    : sorted(`${seat}-chains`, combos[seat].chains, 'Chains', games, names),
                combos[seat].outside === undefined ? null : folded(`${FAMILIES.outside} (${number(combos[seat].outside.suites.length)} written)`, () => [
                    note('Candidates, not combos: no card of these is linked to another by the interaction index. One that digs as '
                        + 'much as a combo may be a link the index does not read, or two cards that are simply played early.'),
                    sorted(`${seat}-outside`, combos[seat].outside, 'Suites without any link', games, names),
                ]))),
        ]));
}

function explainedChains({ limit, points, deck }) {
    const asked = deck.chains.suites.filter(({ named: byName }) => byName).length;

    return [
        note('A chain is 2 to 4 cards that really acted on one another in the game, in the order they were played, the last one at most '
            + 'three turns after the first: one was equipped to another, played by it, targeted by it, or triggered it. The same cards linked '
            + 'otherwise are another chain.'),
        ...worth(points),
        ...written(`the ${number(limit)} largest total values, all lengths together, never a zero or a negative one`, 'chain'),
        ...(asked === 0 ? [] : [note(`This campaign also names ${number(asked)} ${asked === 1 ? 'play' : 'plays'} of the studied deck, written with `
            + 'their starts whatever their value: 0 games means nobody played it.')]),
    ];
}

/** Le format 1.3 gardait `limit` suites de chaque longueur ; les suivants, toutes longueurs confondues et aucune sans value. */
function explained({ limit, points }, format) {
    const kept = format === '1.3'
        ? `the ${number(limit)} largest total values of each length`
        : `the ${number(limit)} largest total values, all lengths together, never a zero or a negative one`;

    return [
        note('A combo is 2 to 4 linked cards, in the order they were played, the last one at most three turns after the first. '
            + 'They are linked on paper: one may serve the other, whether it did or not.'),
        ...worth(points),
        ...written(kept, 'combo'),
    ];
}

function worth(points) {
    return [note('Its value is what its player gained over those turns minus what the other player gained, in points: '
        + `${points.eddies} per eddie, ${points.cards} per card and ${points.gigs} per Gig above what the rules give, `
        + `${points.power} per Power. It is the value of the turns, not of the cards alone.`)];
}

function written(kept, what) {
    return [note(`Written: ${kept}, and the start of each of them. A ${what} counts once `
        + 'per game, where it dug the most. The gap is the number of turns between its first and last card. Wins are those of '
        + 'the player who played it.')];
}

/** Une famille d'un siège, rangée et filtrée. */
function sorted(id, { suites, others }, caption, games, names) {
    const state = { order: 'value', length: 0 };
    const rows = el('div');
    const draw = () => rows.replaceChildren(pagedTable(caption, [
        'Cards, in the order played', num('Total value'), num('Value / games'), num('Games / games'), num('Wins / games with it'),
        num('Gap / games'), num('First turn / games'),
    ], suitesBy(suites, state.order, state.length), (row) => [
        named(row, names), signed(row.value.total), average(row.value.total, row.games), share(row.games, games),
        share(row.wins, row.games), average(row.gap.total, row.games), average(row.startTurn.total, row.games),
    ]));
    draw();

    return el('div', {},
        el('div', { class: 'row g-3 mb-3' },
            picker(`combos-${id}-order`, 'Largest first', Object.entries(SUITE_ORDERS).map(([key, { label }]) => [key, label]),
                (order) => { state.order = order; draw(); }),
            picker(`combos-${id}-length`, 'Length', LENGTHS, (length) => { state.length = Number(length); draw(); })),
        rows,
        others.every(({ distinct }) => distinct === 0) ? null : folded('Played, not written', () => (
            table('What was played and is not written', ['Length', num('Different suites'), num('Sum of their games'), num('Sum of their values')],
                others.map(({ length, distinct, plays, value }) => [
                    `${length} cards`, number(distinct), number(plays), signed(value),
                ])))));
}

/** Le nom d'une suite, et repliés ses mesures, ses façons et les parties qui la montrent. */
function named(row, names) {
    const turns = row.gap.total + row.games;

    return el('div', {}, suiteLabel(row.cards, names), row.named ? el('span', { class: 'badge text-bg-secondary ms-2' }, 'Named') : null,
        linked(row, names), row.games === 0 ? null : folded('Measures and games', () => [
        table('Its measures, per turn', ['Measure', num('Sum / turns')], Object.entries(MEASURES).map(([key, label]) => [
            label, average(row[key].total, turns),
        ])),
        ...(row.ways === undefined ? [] : [
            note(`Everything played over its turns, a bar between two turns: ${number(row.ways.distinct)} different ways, the most played first.`),
            table('Its ways', ['Way', num('Games / games with it'), num('Wins / games')], row.ways.most.map((way) => [
                wayLabel(way.turns, names), share(way.games, row.games), share(way.wins, way.games),
            ])),
        ]),
        ...(row.opens === undefined || row.opens.length === 0 ? [] : [
            table('What it brought to hand, then played as the first card of other chains', [
                'Card', num('Games / games with it'), num('Wins / games'),
            ], row.opens.map(({ card, games, wins }) => [
                names.cards[card] ?? card, share(games, row.games), share(wins, games),
            ])),
        ]),
        note(`Against ${number(row.opponentLists)} ${row.opponentLists === 1 ? 'list' : 'lists'}. First games, by rank: `
            + `${row.examples.join(', ')}. One is replayed with `, el('code', {}, 'make cyberpunk-campaign-game'), '.'),
    ]));
}

/** Ce qui lie les cartes d'une chaîne ; une combo d'un format d'avant ne le dit pas. */
function linked(row, names) {
    return row.links === undefined ? null : el('ul', { class: 'small mb-1', 'data-links': true },
        ...linkLabels(row, names).map((label) => el('li', {}, label)));
}

/** Les suites que deux campagnes écrivent, à une position : leurs comptes côte à côte, jamais leur somme. */
export function comparedCombos(campaigns, signature, position, sides, names) {
    const where = `${POSITIONS[position].toLowerCase()} against ${signature}`;
    const loads = campaigns.map(({ id }) => load(id, signature, position));

    return awaited({ 'data-combos': true, 'aria-label': 'Combos' }, Promise.all(loads), (answers) => {
        const [one, other] = answers.map(({ combos }) => combos);
        // Une famille que l'une des deux n'a pas demandée ne s'y compare pas : elle y est inconnue, pas vide.
        const families = Object.entries(FAMILIES)
            .filter(([family]) => [one, other].every((combos) => combos.deck[family] !== undefined));
        const state = { seat: 'deck', family: families[0][0] };
        const rows = el('div');
        const draw = () => {
            const { pairs, alone } = suitesOfBoth(one[state.seat][state.family].suites, other[state.seat][state.family].suites);
            const order = suitesBy(pairs.map(([row]) => row), 'value');
            const against = new Map(pairs);
            const both = (write) => (row) => [row, against.get(row)].map(write);
            rows.replaceChildren(
                note(`${number(pairs.length)} are written by both campaigns, in the order of #${campaigns[0].id}. `
                    + `${number(alone[0])} are written by #${campaigns[0].id} only and ${number(alone[1])} by #${campaigns[1].id} only: `
                    + 'the other campaign may have played them without keeping them, so they are not zero there.'),
                pagedTable('Played in the two campaigns', [
                    'Cards, in the order played', ...sides('value / games'), ...sides('wins / games with it'), ...sides('gap / games'),
                ], order, (row) => [
                    el('div', {}, suiteLabel(row.cards, names), linked(row, names)),
                    ...both(({ value, games }) => average(value.total, games))(row),
                    ...both(({ wins, games }) => share(wins, games))(row),
                    ...both(({ gap, games }) => average(gap.total, games))(row),
                ]));
        };
        draw();

        return [
            title(`The combos, ${where}`),
            el('div', { class: 'row g-3 mb-3' },
                picker('compared-combos-seat', 'Played by', Object.entries(SEARCHERS), (seat) => { state.seat = seat; draw(); }),
                picker('compared-combos-family', 'Family', families, (family) => { state.family = family; draw(); })),
            rows,
        ];
    });
}
