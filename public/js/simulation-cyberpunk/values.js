/*
 * LES VALUES À L'ÉCRAN (cyberpunk E16/5.1) : la courbe agrégée d'abord, les values nommées ensuite, le détail après.
 * Sur une campagne, le deck étudié et son adversaire, contre les mêmes références ; sur une comparaison, le même siège
 * des deux campagnes, contre leur moyenne commune.
 *
 * <a id="un-niveau-a-la-fois"></a>
 * **Un niveau se demande quand on le choisit**, et se garde ensuite : quatre niveaux d'un coup seraient quatre lectures
 * de toutes les campagnes stockées. Rien n'est calculé ici (`valuesread.js#rien-ne-se-calcule`) et rien n'est conclu :
 * aucun nom de comportement n'est décidé.
 */

import { ask } from '../simulation/api.js';
import { el, folded, note, picker, table, title } from '../simulation/dom.js';
import { number } from '../simulation/read.js';
import { legendKey, valueChart } from './valueschart.js';
import { amount, curves, hasAny, LEVELS, statistics, turnsOf, views, wholeAt } from './valuesread.js';

/** Hors du chemin générique des campagnes : une value n'a de sens que pour ce jeu. */
const API = '/api/cyberpunk/simulation-campaigns';

const SEATS = { deck: 'The studied decks', opponent: 'Their opponents' };

const counted = (count, one, many = `${one}s`) => `${number(count)} ${count === 1 ? one : many}`;

/** Les values d'une campagne : son deck, et l'adversaire à côté. */
export function campaignValues({ id }) {
    return section({
        prefix: 'values',
        async load(level) {
            const { reading } = await ask(`${API}/${id}/values?level=${level}`);
            if (reading === null) {
                return { missing: 'This campaign did not count its values: there is no curve to draw.' };
            }

            return {
                about: ofClass(reading.class),
                references: reading.references,
                views: views(reading, level).map(({ key, label, games, deck, opponent }) => ({
                    key, label: `${label} — ${counted(games, 'game')}`,
                    seats: () => [{ label: 'Deck', seat: deck }, { label: 'Opponent', seat: opponent }],
                })),
            };
        },
    });
}

/** Les values de deux campagnes, un siège à la fois. */
export function comparedValues(campaigns) {
    const ids = campaigns.map(({ id }) => id);

    return section({
        prefix: 'compared-values',
        seats: SEATS,
        async load(level) {
            const sides = (await ask(`${API}/values?campaigns=${ids.join(',')}&level=${level}`)).campaigns;
            const without = sides.filter(({ reading }) => reading === null).map(({ campaign }) => `#${campaign.id}`);
            if (without.length > 0) {
                return {
                    missing: `${without.join(' and ')} did not count ${without.length === 1 ? 'its' : 'their'} values: `
                        + 'there is nothing to put side by side.',
                };
            }
            const read = sides.map(({ campaign, reading }) => ({ id: campaign.id, views: views(reading, level) }));
            const labels = new Map(read.flatMap((side) => side.views.map(({ key, label }) => [key, label])));

            return {
                about: [note('100% of the Power is the mean of the studied decks of these two campaigns, each weighing the same: their '
                    + 'percentages here are not those of each campaign alone, which stands against every other one.')],
                references: sides[0].reading.references,
                views: [...labels].map(([key, label]) => {
                    const found = read.map((side) => side.views.find((view) => view.key === key) ?? null);

                    return {
                        key,
                        label: `${label} — ${found.map((view, rank) => `#${ids[rank]}: ${counted(view?.games ?? 0, 'game')}`).join(', ')}`,
                        seats: (seat) => found.map((view, rank) => ({
                            label: `#${ids[rank]}`, seat: view === null ? null : view[seat],
                        })),
                    };
                }),
            };
        },
    });
}

/** De quoi la classe est faite, ou ce que son absence retire. */
function ofClass({ campaigns, withoutValues }) {
    const left = withoutValues === 0 ? ''
        : ` ${counted(withoutValues, 'other campaign')} counted no values and ${withoutValues === 1 ? 'is' : 'are'} left out.`;
    if (campaigns === 0) {
        return [el('div', { class: 'alert alert-info', 'data-class': 0 },
            'There is no class: no other finished campaign of this game counted its values. The Power has no percentage '
            + `and is shown as read, and the aggregated curve, which needs it, is absent.${left}`)];
    }

    return [el('p', { class: 'text-body-secondary', 'data-class': campaigns },
        `The class is ${counted(campaigns, 'campaign')}, this one included: every finished campaign of this game that `
        + 'counted its values, whatever its deck, opponents, behaviours, seed or size, each weighing the same.'
        + `${left} Their mean is 100% of the Power, so the Power and the aggregated curve move when another campaign ends.`)];
}

function section({ prefix, seats = null, load }) {
    const kept = new Map();
    const about = el('div');
    const which = el('div', { class: 'col-12 col-md-5' });
    const body = el('div', { 'data-values-body': true });
    const state = { level: 'all', key: null, seat: 'deck', answer: null };
    const host = el('section', { 'data-values': true, 'aria-label': 'Values' },
        title('Values, turn by turn'),
        note('Each value is read at the end of the player’s own turn, and set against its reference: 100%. '
            + 'Turns count that player’s own turns.'),
        el('div', { class: 'row g-3 mb-3' },
            picker(`${prefix}-level`, 'Level', Object.entries(LEVELS), (level) => { state.level = level; change(); }),
            seats === null ? null : picker(`${prefix}-seat`, 'Seat', Object.entries(seats),
                (seat) => { state.seat = seat; draw(); }),
            which),
        about, body);

    const draw = () => {
        const view = state.answer.views.find(({ key }) => key === state.key);
        body.replaceChildren(...(view === undefined
            ? [note('Nothing was counted here.')]
            : ofView(view.seats(state.seat), state.answer.references)));
    };
    const change = async () => {
        const { level } = state;
        body.classList.add('rb-cp-values__waiting');
        body.setAttribute('aria-busy', 'true');
        let shown;
        try {
            if (!kept.has(level)) {
                kept.set(level, load(level));
            }
            const answer = await kept.get(level);
            shown = () => {
                about.replaceChildren(...(answer.about ?? []));
                which.replaceChildren();
                if (answer.missing !== undefined) {
                    body.replaceChildren(el('div', { class: 'alert alert-info', 'data-no-values': true }, answer.missing));

                    return;
                }
                state.answer = answer;
                state.key = answer.views[0]?.key ?? null;
                if (level !== 'all' && answer.views.length > 0) {
                    // `picker` rend sa propre colonne : seul son contenu entre dans celle-ci.
                    which.replaceChildren(...picker(`${prefix}-view`, 'Which', answer.views.map(({ key, label }) => [key, label]),
                        (key) => { state.key = key; draw(); }).children);
                }
                draw();
            };
        } catch (error) {
            kept.delete(level);
            shown = () => {
                about.replaceChildren();
                which.replaceChildren();
                body.replaceChildren(el('div', { class: 'alert alert-danger', role: 'alert' }, error.message));
            };
        }
        // Un autre niveau a été choisi entre-temps : cette réponse n'est plus attendue.
        if (state.level === level) {
            body.classList.remove('rb-cp-values__waiting');
            body.removeAttribute('aria-busy');
            shown();
        }
    };
    body.append(note('Loading…'));
    change();

    return host;
}

function ofView(seats, references) {
    const groups = curves(seats, references);
    const turns = turnsOf([...groups.aggregated, ...groups.named.flatMap(({ series }) => series)]);
    if (turns.length === 0) {
        return [note('No game was played here.')];
    }

    return [
        legend(seats),
        aggregated(groups, turns),
        el('h3', { class: 'rb-hud-title mt-4' }, 'The values behind it'),
        el('div', { class: 'rb-cp-angrid rb-cp-values__named mb-3' }, groups.named.map((curve) => valueBlock(curve, turns))),
        el('h3', { class: 'rb-hud-title mt-4' }, 'In detail, outside the aggregated curve'),
        el('div', { class: 'rb-cp-angrid mb-3' },
            groups.detail.map((curve) => valueBlock(curve, turns)),
            groups.ownTurnEnd.map((curve) => readingBlock(curve, 'As read at the end of the player’s own turn.'))),
        folded(`At the end of the rival turn that follows (${number(groups.rivalTurnEnd.length)})`, () => [
            note('What the other player left standing. No reference is declared for that moment, so these stay as read. '
                + 'The Power is 0 there: a Unit attacks during its own turn only.'),
            el('div', { class: 'rb-cp-angrid' },
                groups.rivalTurnEnd.map((curve) => readingBlock(curve, 'As read at the end of the rival turn.'))),
        ]),
    ];
}

function legend(seats) {
    return el('div', { class: 'rb-cp-key mb-3', 'data-values-legend': true },
        seats.map(({ label }, rank) => el('span', { class: 'rb-cp-key__item' }, legendKey(rank), label)),
        el('span', { class: 'rb-cp-key__item' }, 'Bar: the margin of error, 95%; an arrow, it goes beyond the chart'),
        el('span', { class: 'rb-cp-key__item' }, 'Smaller mark: fewer games'),
        el('span', { class: 'rb-cp-key__item' }, 'Hollow mark: no margin can be given'));
}

function block({ heading, key, texts, wide = false }, ...content) {
    return el('div', { class: `rb-cp-block${wide ? ' is-wide' : ''}`, 'data-curve': key },
        el('div', { class: 'rb-cp-block__head' },
            el('h4', { class: 'rb-cp-block__title' }, heading),
            el('span', { class: 'rb-cp-block__key' }, key)),
        texts.filter(Boolean).map((text) => el('p', { class: 'rb-cp-block__note' }, text)),
        ...content);
}

function aggregated({ aggregated: series, named }, turns) {
    const drawn = hasAny(series, 'percent');

    return block({
        heading: 'Aggregated curve',
        key: 'aggregated',
        wide: true,
        texts: [
            `The mean of ${named.map(({ title: name }) => name).join(', ')}, each weighing the same. Its margin and its `
                + 'spread are ceilings.',
            drawn ? 'Where the class has no Power that can attack, the Power counts as 0%; where it has little, its '
                + 'percentage jumps. Both pull this curve: read it with the Power below.' : null,
        ],
    }, ...(drawn ? [
        valueChart({ label: 'Aggregated curve, in percent', measure: 'percent', series, turns, line: 100, height: 240 }),
        numbers('Aggregated curve', series, ['percent'], null, turns),
    ] : [el('p', { class: 'rb-cp-mult__none', 'data-absent': true },
        'No aggregated curve: at least one of these values has no percentage at any turn.')]));
}

/** Une value mesurée contre la classe montre son relevé brut à côté du pourcentage, et la référence sous l'axe. */
function valueBlock({ id, title: heading, unit, measures, whole, reference, series }, turns) {
    const measured = reference?.kind === 'campaigns_mean';
    const percent = hasAny(series, 'percent');
    const at = (position) => (turn, wide) => {
        const row = wholeAt(reference, position, turn);
        if (row === null) {
            return '—';
        }

        return wide ? amount(row.amount, 'raw') : row.amount.toLocaleString('en', { maximumSignificantDigits: 2 });
    };
    const charts = [
        measured || !percent ? el('div', {},
            el('p', { class: 'rb-cp-mult__t' }, `As read, in ${unit}`),
            valueChart({ label: `${heading}, as read, in ${unit}`, measure: 'raw', series, turns })) : null,
        percent ? el('div', {},
            measured ? el('p', { class: 'rb-cp-mult__t' }, 'In percent of the class') : null,
            valueChart({
                label: `${heading}, in percent`, measure: 'percent', series, turns, line: 100,
                rows: measured ? [
                    { label: '100%, first', at: at('first') }, { label: '100%, second', at: at('second') },
                ] : [],
            })) : null,
    ].filter(Boolean);

    return block({
        heading,
        key: id,
        wide: charts.length > 1,
        texts: [
            measures,
            percent ? `100% is ${whole}.` : 'No percentage: its reference is missing.',
            measured && percent ? `Under the axis, what 100% is in ${unit} for the player going first and for the one going `
                + 'second. Where it is near 0, read the Power itself.' : null,
        ],
    }, charts.length > 1 ? el('div', { class: 'rb-cp-angrid' }, charts) : charts[0],
    numbers(heading, series, ['percent', 'raw'], reference, turns, unit));
}

function readingBlock({ id, title: heading, unit, series }, text) {
    const turns = turnsOf(series);

    return block({ heading, key: id, texts: [text] }, ...(turns.length === 0
        ? [el('p', { class: 'rb-cp-mult__none' }, 'No game reached this moment.')]
        : [
            valueChart({ label: `${heading}, as read, in ${unit}`, measure: 'raw', series, turns }),
            numbers(heading, series, ['raw'], null, turns, unit),
        ]));
}

/** Tous les nombres d'une courbe, tels que servis : ce que le dessin montre, et l'écart entre les parties. */
function numbers(heading, series, measures, reference, turns, unit = '') {
    const num = (text) => ({ text, num: true });
    const referenced = reference !== null && reference.first.length + reference.second.length > 0;
    const whole = (position, turn) => {
        const row = wholeAt(reference, position, turn);
        if (row === null) {
            return '—';
        }

        return amount(row.amount, 'raw') + (row.campaigns === null ? '' : ` (${counted(row.campaigns, 'campaign')})`);
    };

    return folded('Every number', () => [
        note('Mean ± margin of error (spread between the games).'),
        table(`${heading}, every number`, [
            'Turn',
            ...(referenced ? [num(`100%, going first, ${unit}`), num(`100%, going second, ${unit}`)] : []),
            ...series.flatMap(({ label }) => [
                num(`${label}: games`),
                ...measures.map((measure) => num(`${label}: ${measure === 'percent' ? '%' : unit}`)),
            ]),
        ], turns.map((turn) => [
            String(turn),
            ...(referenced ? [whole('first', turn), whole('second', turn)] : []),
            ...series.flatMap(({ points }) => {
                const point = points.find((other) => other.turn === turn);

                return [
                    number(point?.games ?? 0), ...measures.map((measure) => statistics(point?.[measure], measure)),
                ];
            }),
        ])),
    ]);
}
