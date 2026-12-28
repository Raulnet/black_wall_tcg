/*
 * LA SYNTHÈSE D'UNE CAMPAGNE, dessinée (`document/engine/synthesis.md`) : tous les adversaires d'un coup d'œil, les
 * courbes de values (`values.js`), puis un adversaire et une position choisis. Chaque taux est à côté de ses deux comptes.
 */

import { el, folded, note, pagedTable, picker, table, title } from '../simulation/dom.js';
import { average, number, share, signed } from '../simulation/read.js';
import { campaignCombos } from './combos.js';
import {
    byGames, byTurn, estimate, gamesPerDeal, handLabel, handRow, kindLabel, losses, MEASURES, POSITIONS, SEARCHERS, seatedLabel,
    shapeLabel,
} from './read.js';
import { campaignValues } from './values.js';

const num = (text) => ({ text, num: true });

export function showSynthesis(host, campaign, names) {
    const { synthesis, configuration } = campaign;
    const { opponents, games } = synthesis;
    const detail = el('div', { 'data-detail': true });
    let signature = opponents[0].signature;
    let position = 'first';
    const draw = () => {
        const opponent = opponents.find((other) => other.signature === signature);
        detail.replaceChildren(
            ...ofVariants(opponent, configuration),
            ...ofPosition(opponent, position, configuration, names),
            ...(opponent[position].combos === undefined || opponent[position].games === 0
                ? []
                : [campaignCombos({ id: campaign.id, format: synthesis.format }, opponent, position, names)]),
        );
    };
    host.replaceChildren(
        title('By opponent and position'),
        note('Everything is read from the studied deck. A draw is not a win.'),
        table('Results by opponent signature and position', [
            'Opponent', 'Lists', 'Position', num('Games'), num('Wins / games'), num('Draws / games'), num('Losses / games'),
        ], opponents.flatMap((opponent) => Object.entries(POSITIONS).map(([key, label]) => {
            const of = opponent[key];

            return [
                opponent.signature,
                `${opponent.lists.length}: ${opponent.lists.map((list) => names.lists[list] ?? list).join(', ')}`,
                label, share(of.games, games), share(of.wins, of.games), share(of.draws, of.games),
                share(losses(of), of.games),
            ];
        }))),
        campaignValues(campaign, names),
        title('One opponent, one position'),
        el('div', { class: 'row g-3 mb-3' },
            picker('synthesis-opponent', 'Opponent', opponents.map((opponent) => [opponent.signature, opponent.signature]),
                (value) => { signature = value; draw(); }),
            picker('synthesis-position', 'Position', Object.entries(POSITIONS),
                (value) => { position = value; draw(); })),
        detail,
    );
    draw();
}

function ofVariants({ signature, lists, variants }, { seeds }) {
    if (variants === null) {
        return [];
    }
    const starts = lists.length * seeds;

    return [
        title(`Variants against ${signature}`),
        note(`${number(starts)} starts (a seed against a list), each played once in every variant. Both positions.`),
        table('Results by variant', [
            'Variant', num('Games / starts'), num('Wins / games'), num('Draws / games'),
        ], variants.results.map(({ variant, games, wins, draws }) => [
            seatedLabel(variant), share(games, starts), share(wins, games), share(draws, games),
        ])),
        folded(`Gaps between two variants (${number(variants.gaps.length)})`, () => [
            note('The same start played both ways: “only” counts the starts one variant wins and the other does not.'),
            table('Gaps between two variants', [
                'From → to', num('Won in both / starts'), num('Only “from”'), num('Only “to”'), num('In neither'),
                num('“To” − “from”'),
            ], variants.gaps.map(({ from, to, pairs, bothWon, fromOnly, toOnly, neitherWon }) => [
                `${seatedLabel(from)} → ${seatedLabel(to)}`, share(bothWon, pairs), share(fromOnly, pairs), share(toOnly, pairs),
                share(neitherWon, pairs), `${signed(toOnly - fromOnly)} / ${number(pairs)}`,
            ])),
        ]),
    ];
}

function ofPosition(opponent, position, configuration, names) {
    const of = opponent[position];
    const where = `${POSITIONS[position].toLowerCase()} against ${opponent.signature}`;
    if (of.games === 0) {
        return [title(POSITIONS[position]), note(`No game was ${where}.`)];
    }

    return [
        ...(of.measures === null ? [] : ofMeasures(of, where)),
        ...(of.openingHand === null ? [] : ofHands(opponent, position, configuration, names, where)),
        ...(of.actions === null ? [] : ofActions(of, names, where)),
        ...Object.entries(SEARCHERS).filter(([seat]) => (of.search?.[seat] ?? null) !== null).map(([seat, who]) => (
            ofSearch(of.search[seat], names, `${who}, ${where}`, seat)
        )),
    ];
}

/** Ce qu'un siège a cherché (`synthesis.md#recherche`) ; `where` est toujours la position du deck étudié. */
function ofSearch({ requests, choices, optionalEffects }, names, where, seat) {
    const card = (slug) => (slug === null ? '—' : names.cards[slug] ?? slug);
    const sides = ({ chosen, rejected }) => [estimate(chosen), estimate(rejected)];

    return el('div', { 'data-search': seat },
        title(`The searches of ${where}`),
        note('An estimate is the share of its playouts an action won when the decision was taken, a draw counting half, '
            + 'averaged over the decisions. It is a reading of the search at this budget, not a win rate. “Best rejected” is '
            + 'the other action tried most in the same decisions; — means no other action was tried.'),
        table('Searches by request', ['Request', num('Decisions'), num('Playouts / decisions'), num('Unfinished / playouts')],
            requests.map(({ request, decisions, playouts, unfinished }) => [
                kindLabel(request), number(decisions), average(playouts, decisions), share(unfinished, playouts),
            ])),
        optionalEffects.length === 0 ? null : folded(`Optional effects, by card (${number(optionalEffects.length)})`, () => (
            pagedTable('Optional effects by card', [
                'Card', num('Applied / decisions'), num('Applied: its estimate'), num('Applied: estimate of the rejected'),
                num('Declined: its estimate'), num('Declined: estimate of the rejected'),
            ], optionalEffects, ({ card: slug, applied, declined }) => [
                card(slug),
                share(applied.chosen.decisions, applied.chosen.decisions + declined.chosen.decisions),
                ...sides(applied), ...sides(declined),
            ]))),
        ...byTurn(choices).map(([turn, rows]) => folded(`Searched choices of turn ${turn} (${number(rows.length)})`, () => (
            pagedTable(`Searched choices of turn ${turn}`, [
                'Choice', 'Card', num('Estimate of the chosen'), num('Estimate of the best rejected'),
            ], rows, (row) => [kindLabel(row.kind), card(row.card), ...sides(row)])))),
    );
}

function ofMeasures({ measures, games, wins }, where) {
    return [
        title(`The four measures, ${where}`),
        table('The four measures', ['Measure', num('Sum / games'), num('In the games won: sum / wins')],
            Object.entries(MEASURES).map(([key, label]) => [
                label, average(measures[key].total, games), average(measures[key].inWins, wins),
            ])),
    ];
}

function ofHands(opponent, position, configuration, names, where) {
    const { shapes, presence, hands } = opponent[position].openingHand;
    const perDeal = gamesPerDeal(configuration, position, opponent.lists.length);
    const head = (first) => [
        first, num('Played with it: wins / games'), num('Kept: wins / games'), num('Changed: wins / games'),
        num('Received: wins / games'), ...(perDeal === null ? [] : [num('Changing − keeping'), num('Hands dealt')]),
    ];
    const cells = (label) => (row) => {
        const { kept, mulliganed, received, played, gap } = handRow(row, perDeal);
        const wins = (fate) => share(fate.wins, fate.games);

        return [
            label(row), wins(played), wins(kept), wins(mulliganed), wins(received),
            ...(perDeal === null ? [] : [
                gap === null ? '—' : `${signed(gap.wins)} / ${number(gap.games)}`,
                gap === null ? '—' : number(gap.deals),
            ]),
        ];
    };

    return [
        title(`The opening hand, ${where}`),
        note('“Changed” counts the games of the hand that replaced it; “received” is a hand that came by the mulligan. '
            + '“Played with it” is kept and received together.'),
        note(perDeal === null
            ? 'Keeping and changing are not compared: this campaign does not play every start both ways, so the two '
                + 'samples do not come from the same starts.'
            : '“Changing − keeping” is the wins of the changed hand minus those of the kept one, over the same starts: '
                + 'positive, changing won more often. “Hands dealt” is how many deals are behind it: each one is played '
                + `${number(perDeal)} times. How many starts flip each way is not known hand by hand; the gaps between `
                + 'variants say it, all hands together.'),
        table('Opening hands by shape', head('Shape'), byGames(shapes).map(cells(shapeLabel))),
        folded(`By card present (${number(presence.length)})`, () => [
            note('A hand is counted once under each of its cards: these rows do not add up.'),
            pagedTable('Opening hands by card present', head('Card'), byGames(presence),
                cells(({ card }) => names.cards[card] ?? card)),
        ]),
        folded(`Exact hands (${number(hands.length)})`, () => (
            pagedTable('Exact opening hands', head('Hand'), byGames(hands), cells(({ hand }) => handLabel(hand, names)))
        )),
    ];
}

function ofActions({ actions, games }, names, where) {
    const head = (first, turnGames) => [
        first, num('Chosen / offered'), num(`Chosen / ${number(turnGames)} games`), num('Wins / games with it'),
    ];
    const cells = (turn, label, { offered, chosen, games: with_, wins }) => [
        label, share(chosen, offered), average(chosen, turn.games), share(wins, with_),
    ];

    return [
        title(`The choices, ${where}`),
        note('An answer of the studied deck to a request of the engine; one answer offered alone counts too. Turn 0 is '
            + 'the setup, and turns count both players.'),
        ...actions.map((turn) => folded(
            `Turn ${turn.turn} — reached by ${share(turn.games, games)} games, won ${share(turn.wins, turn.games)}`,
            () => [
                table(`Choices of turn ${turn.turn}`, head('Choice', turn.games),
                    turn.kinds.map((kind) => cells(turn, kindLabel(kind.kind), kind))),
                ...turn.kinds.filter(({ cards }) => cards.length > 0).map((kind) => folded(
                    `${kindLabel(kind.kind)}, by card (${number(kind.cards.length)})`,
                    () => pagedTable(`${kindLabel(kind.kind)} by card`, head('Card', turn.games), kind.cards,
                        (card) => cells(turn, names.cards[card.card] ?? card.card, card)),
                )),
            ],
        )),
    ];
}
