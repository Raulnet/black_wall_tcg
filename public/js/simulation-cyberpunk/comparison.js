/*
 * DEUX SYNTHÈSES CÔTE À CÔTE (`document/engine/synthesis.md#cote-a-cote`) : chaque compte des deux campagnes à côté de
 * ce qui le divise dans la sienne. Aucun écart n'est calculé : les deux ne jouent pas forcément autant de parties.
 */

import { el, folded, note, pagedTable, picker, table, title } from '../simulation/dom.js';
import { average, number, share } from '../simulation/read.js';
import { comparedCombos } from './combos.js';
import {
    leftOut, MEASURES, namedShape, namedVariant, pair, POSITIONS, rowNames, seatedLabel, shapeLabel,
} from './read.js';
import { comparedValues } from './values.js';

export function showComparison(host, { one, other, comparison }, names) {
    const { counts, notCompared } = comparison;
    const sides = (label) => [one, other].map(({ id }) => ({ text: `#${id} — ${label}`, num: true }));
    /** Les deux cellules d'un compte sur ce qui le divise, une par campagne. */
    const both = (write, count, of) => {
        const [counted, dividers] = [pair(counts, count), pair(counts, of)];

        return [0, 1].map((rank) => write(counted[rank], dividers[rank]));
    };
    const signatures = rowNames(counts, 'opponents');
    const context = { counts, sides, both };
    const detail = el('div', { 'data-detail': true });
    let signature = signatures[0];
    let position = 'first';
    const combined = !notCompared.includes('combos')
        && [one, other].every(({ configuration }) => configuration.synthesis.includes('combos'));
    const draw = () => detail.replaceChildren(
        ...ofOpponent(context, signature, position),
        ...(combined && !pair(counts, `opponents[${signature}].${position}.games`).includes(0)
            ? [comparedCombos([one, other], signature, position, sides, names)]
            : []),
    );

    host.replaceChildren(
        notCompared.length === 0 ? '' : el('div', { class: 'alert alert-info', 'data-not-compared': true },
            el('strong', {}, 'Not compared'),
            el('ul', { class: 'mb-0' }, leftOut(notCompared).map((line) => el('li', {}, line)))),
        title('By opponent and position'),
        note('0 / 0: that campaign played no such game.'),
        table('Results of the two campaigns', ['Opponent', 'Position', ...sides('wins / games'), ...sides('draws / games')],
            signatures.flatMap((name) => Object.entries(POSITIONS).map(([key, label]) => {
                const at = `opponents[${name}].${key}`;

                return [
                    name, label, ...both(share, `${at}.wins`, `${at}.games`), ...both(share, `${at}.draws`, `${at}.games`),
                ];
            }))),
        comparedValues([one, other]),
        title('One opponent, one position'),
        el('div', { class: 'row g-3 mb-3' },
            picker('comparison-opponent', 'Opponent', signatures.map((name) => [name, name]),
                (value) => { signature = value; draw(); }),
            picker('comparison-position', 'Position', Object.entries(POSITIONS),
                (value) => { position = value; draw(); })),
        detail,
        title('Every count'),
        everyCount(counts, [one, other]),
    );
    draw();
}

function ofOpponent({ counts, sides, both }, signature, position) {
    const opponent = `opponents[${signature}]`;
    const at = `${opponent}.${position}`;
    const where = `${POSITIONS[position].toLowerCase()} against ${signature}`;
    const variants = rowNames(counts, `${opponent}.variants.results`);
    const shapes = rowNames(counts, `${at}.openingHand.shapes`);
    const measured = `${at}.measures.powerPlayed.total` in counts;

    return [
        ...(variants.length === 0 ? [] : [
            title(`Variants against ${signature}`),
            table('Variants of the two campaigns', ['Variant', ...sides('wins / games')], variants.map((name) => {
                const row = `${opponent}.variants.results[${name}]`;

                return [
                    seatedLabel(namedVariant(name)),
                    ...both(share, `${row}.wins`, `${row}.games`),
                ];
            })),
        ]),
        ...(measured ? [
            title(`The four measures, ${where}`),
            table('Measures of the two campaigns', ['Measure', ...sides('sum / games'), ...sides('in wins / wins')],
                Object.entries(MEASURES).map(([key, label]) => [
                    label,
                    ...both(average, `${at}.measures.${key}.total`, `${at}.games`),
                    ...both(average, `${at}.measures.${key}.inWins`, `${at}.wins`),
                ])),
        ] : []),
        ...(shapes.length === 0 ? [] : [
            title(`The opening hand, ${where}`),
            ...Object.entries({ kept: 'kept', mulliganed: 'changed', received: 'received' }).map(([fate, label]) => (
                folded(`Shapes ${label}`, () => table(`Shapes ${label}`, ['Shape', ...sides('wins / games')],
                    shapes.map((name) => {
                        const row = `${at}.openingHand.shapes[${name}].${fate}`;

                        return [shapeLabel(namedShape(name)), ...both(share, `${row}.wins`, `${row}.games`)];
                    })))
            )),
        ]),
    ];
}

/** Tout le reste — les choix, les cartes présentes, les écarts — sous son chemin, cherché et paginé. */
function everyCount(counts, campaigns) {
    const paths = Object.keys(counts);
    const rows = el('div');
    const search = el('input', { type: 'search', class: 'form-control mb-3', id: 'count-search' });
    const draw = () => {
        const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
        rows.replaceChildren(pagedTable(
            'Every count of the two campaigns',
            ['Path', ...campaigns.map(({ id }) => ({ text: `#${id}`, num: true }))],
            paths.filter((path) => words.every((word) => path.toLowerCase().includes(word))),
            (path) => [el('code', {}, path), ...counts[path].map(number)],
        ));
    };
    search.addEventListener('input', draw);

    return folded(`${number(paths.length)} counts, by path`, () => {
        draw();

        return [
            el('label', { class: 'form-label', for: 'count-search' }, 'Search the paths, for example “presence” or a card'),
            search,
            rows,
        ];
    });
}
