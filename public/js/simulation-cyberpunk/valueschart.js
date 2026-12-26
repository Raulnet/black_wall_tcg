/*
 * UNE COURBE DE VALUES EN SVG, sans bibliothèque : une série par siège, sa marge en barre sur chaque point, et sous
 * l'axe le nombre de parties derrière chacun. Les places viennent de `valuesread.js#places`, les couleurs de
 * `simulation-cp.css` (jetons du thème). Une série se reconnaît à son trait et à la forme de ses points, pas à sa seule
 * couleur ; aucune couleur ne juge.
 *
 * Le dessin est à l'échelle 1, refait quand sa largeur change : ses textes gardent leur taille. La souris ou les flèches
 * du clavier lisent un tour, écrit sous le dessin ; tous les nombres sont aussi dans la table de la courbe.
 */

import { el } from '../simulation/dom.js';
import { number } from '../simulation/read.js';
import { places, spoken } from './valuesread.js';

const NS = 'http://www.w3.org/2000/svg';
const MARGINS = { left: 98, right: 42, top: 14 };
const ROW = 17;
/** Un tour plus étroit mêlerait les nombres sous l'axe : le dessin défile alors dans son cadre. */
const NARROWEST = 27;
const compact = new Intl.NumberFormat('en', { notation: 'compact', maximumSignificantDigits: 2 });

function svg(tag, attributes = {}, text = null) {
    const node = document.createElementNS(NS, tag);
    Object.entries(attributes).forEach(([name, value]) => node.setAttribute(name, String(value)));
    if (text !== null) {
        node.textContent = text;
    }

    return node;
}

/** Le point d'une série : un rond, ou un losange ; creux quand la réponse n'a pas de marge à lui donner. */
function mark(rank, x, y, size, hollow = false) {
    // L'aire suit l'échantillon ; le plus petit reste visible.
    const r = Math.max(3.5, 6 * Math.sqrt(size));
    const half = r * 1.25;
    const attributes = { class: `rb-cp-values__dot rb-cp-values__dot--${rank + 1}${hollow ? ' is-hollow' : ''}` };

    return rank === 0
        ? svg('circle', { ...attributes, cx: x, cy: y, r })
        : svg('path', { ...attributes, d: `M${x},${y - half} l${half},${half} l${-half},${half} l${-half},${-half} z` });
}

/** Le trait et le point d'une série, pour la légende et pour ses lignes sous l'axe. */
function key(rank, x, y) {
    const group = svg('g');
    group.append(
        svg('path', { class: `rb-cp-lines__s rb-cp-lines__s--${rank + 1}`, d: `M${x},${y} h22` }),
        mark(rank, x + 11, y, 0.5),
    );

    return group;
}

export function legendKey(rank) {
    const root = svg('svg', { width: 22, height: 14, 'aria-hidden': 'true' });
    root.append(key(rank, 0, 7));

    return root;
}

/** Une marge : la barre et ses bouts ; une flèche quand elle dépasse le dessin. */
function bar(rank, { x, margin }) {
    const cap = margin.beyond ? `M${x - 3},${margin.high + 4} l3,-4 l3,4` : `M${x - 3},${margin.high} h6`;

    return svg('path', {
        class: `rb-cp-values__margin rb-cp-values__margin--${rank + 1}`,
        d: `M${x},${margin.high} V${margin.low} M${x - 3},${margin.low} h6 ${cap}`,
    });
}

/**
 * `rows` : des lignes de plus sous l'axe, `[{label, at(turn, wide)}]`, `wide` disant s'il y a la place d'un nombre entier. `line` : où passe la référence, `null` sans elle.
 */
function draw(width, { label, measure, series, turns, rows, line, height }) {
    const under = [
        { label: 'Turn', at: (turn) => String(turn) },
        ...series.map(({ label: name, points }, rank) => ({
            label: name,
            unit: 'games',
            rank,
            at: (turn, wide) => {
                const games = points.find((point) => point.turn === turn)?.games;

                return games === undefined ? '0' : (wide ? number(games) : compact.format(games));
            },
        })),
        ...rows,
    ];
    const box = {
        left: MARGINS.left, top: MARGINS.top, width: width - MARGINS.left - MARGINS.right, height,
    };
    const bottom = box.top + height;
    const right = box.left + box.width;
    const at = places(series, measure, turns, box, line);
    const total = bottom + 10 + under.length * ROW;
    const root = svg('svg', { class: 'rb-cp-lines', width, height: total, role: 'img', 'aria-label': label });
    const suffix = measure === 'percent' ? '%' : '';

    const cursor = svg('path', { class: 'rb-cp-values__cursor', d: '' });
    root.append(cursor);
    at.ticks.forEach(({ value, y }) => root.append(
        svg('path', { class: value === 0 ? 'rb-cp-lines__base' : 'rb-cp-lines__grid', d: `M${box.left},${y} H${right}` }),
        svg('text', { class: 'rb-cp-values__text', x: box.left - 8, y: y + 4, 'text-anchor': 'end' }, number(value) + suffix),
    ));
    if (at.line !== null) {
        root.append(
            svg('path', { class: 'rb-cp-values__whole', d: `M${box.left},${at.line} H${right}` }),
            svg('text', { class: 'rb-cp-values__text', x: right + 5, y: at.line + 4 }, '100%'),
        );
    }
    at.series.forEach(({ points }, rank) => points.forEach((point) => {
        if (point.margin !== null) {
            root.append(bar(rank, point));
        }
    }));
    at.series.forEach(({ points, lines }, rank) => {
        lines.filter((stretch) => stretch.length > 1).forEach((stretch) => root.append(svg('path', {
            class: `rb-cp-lines__s rb-cp-lines__s--${rank + 1}`,
            'data-line': rank,
            d: `M${stretch.map(({ x, y }) => `${x},${y}`).join(' L')}`,
        })));
        points.forEach(({ x, y, size, margin, turn }) => {
            const dot = mark(rank, x, y, size, margin === null);
            dot.dataset.point = `${rank}/${turn}`;
            root.append(dot);
        });
    });
    under.forEach((row, rank) => {
        const y = bottom + 10 + rank * ROW + 11;
        if (row.rank !== undefined) {
            root.append(key(row.rank, 0, y - 4));
        }
        root.append(
            svg('text', { class: 'rb-cp-values__text', x: row.rank === undefined ? 0 : 27, y }, row.label),
            ...at.turns.map(({ turn, x }) => svg(
                'text',
                { class: `rb-cp-values__text${rank === 0 ? ' is-turn' : ''}`, x, y, 'text-anchor': 'middle' },
                row.at(turn, at.step >= 46),
            )),
            svg('text', { class: 'rb-cp-values__text', x: right + 5, y }, row.unit ?? ''),
        );
    });

    return {
        root,
        nearest: (x) => at.turns.reduce((one, other) => (Math.abs(other.x - x) < Math.abs(one.x - x) ? other : one)).turn,
        point(turn) {
            const x = at.turns.find((other) => other.turn === turn)?.x;
            cursor.setAttribute('d', x === undefined ? '' : `M${x},${box.top} V${total}`);
        },
    };
}

export function valueChart({ rows = [], line = null, height = 170, ...options }) {
    const { label, measure, series, turns } = options;
    const hint = 'Point at a turn, or use the arrow keys, to read it.';
    const readout = el('p', { class: 'rb-cp-values__readout', 'aria-live': 'polite', 'data-readout': true }, hint);
    const canvas = el('div', { class: 'rb-cp-values__canvas' });
    const host = el('div', {
        class: 'rb-cp-values__chart', tabindex: 0, role: 'group', 'aria-label': `${label}. ${hint}`, 'data-chart': label,
    }, canvas, readout);
    let drawing = null;
    let current = null;
    const read = (turn) => {
        if (turn === current) {
            return;
        }
        current = turn;
        drawing?.point(turn);
        readout.replaceChildren(...(turn === null ? [hint] : [
            el('strong', {}, `Turn ${turn}`),
            ...spoken(series, measure, turn).map((text) => el('span', {}, text)),
        ]));
    };
    canvas.addEventListener('pointermove', ({ clientX }) => {
        if (drawing !== null) {
            read(drawing.nearest(clientX - canvas.getBoundingClientRect().left));
        }
    });
    host.addEventListener('keydown', (event) => {
        const way = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (way === undefined) {
            return;
        }
        event.preventDefault();
        const rank = current === null ? (way > 0 ? 0 : turns.length - 1) : turns.indexOf(current) + way;
        read(turns[Math.min(turns.length - 1, Math.max(0, rank))]);
    });
    let width = 0;
    new ResizeObserver(() => {
        const now = Math.floor(canvas.clientWidth);
        // Replié, il n'a pas de largeur : il se dessine à l'ouverture.
        if (now === 0 || now === width) {
            return;
        }
        width = now;
        drawing = draw(Math.max(now, MARGINS.left + MARGINS.right + turns.length * NARROWEST), { ...options, rows, line, height });
        drawing.point(current);
        canvas.replaceChildren(drawing.root);
    }).observe(canvas);

    return host;
}
