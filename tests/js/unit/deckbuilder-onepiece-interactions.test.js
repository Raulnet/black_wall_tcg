/*
 * `public/js/deckbuilder-onepiece/interactions*.js` — the « Interactions » tab of the One Piece builder's analysis
 * drawer (one-piece E8/5.2), without a node of DOM (`make js-test`).
 *
 * What is held: the edges are the served ends of each key and nothing else; the fold groups above the threshold and
 * not at it, never the Leader nor a rule, and unfolding gives every served edge back; the columns and the
 * neighbourhood are read on the drawn edges; the three states of a served graph; the legend says the opponent family
 * and the mark under the served words, only when the deck has them; the list keeps every card; the set-aside rows
 * keep the served reason. The drawing itself is held by `tests/js/e2e/deck-build-onepiece-interactions.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { createApi } from '../../../public/js/deckbuilder-onepiece/api.js';
import { MOUNTED_TABS } from '../../../public/js/deckbuilder-onepiece/analysis.js';
import {
    FOLD_THRESHOLD, edgesOf, foldGraph, groupsOf, keyTitle,
} from '../../../public/js/deckbuilder-onepiece/interactionsfold.js';
import { layout, neighbourhood } from '../../../public/js/deckbuilder-onepiece/interactionslayout.js';
import {
    asideView, graphState, legendView, listView,
} from '../../../public/js/deckbuilder-onepiece/interactionslist.js';
import { edgePath, nodeText, shortLabel } from '../../../public/js/deckbuilder-onepiece/interactionssvg.js';

const card = (n, extra = {}) => ({ number: `OP01-0${String(n).padStart(2, '0')}`, name: `Card ${n}`, copies: 4,
    leader: false, category: 'personnage', path: `/cards/${n}`, preview: `/cards/${n}/preview`, ...extra });
const num = (n) => `OP01-0${String(n).padStart(2, '0')}`;
const provider = (n, by = 'characteristic') => ({ node: num(n), by, sites: [] });
const demander = (n, printed) => ({ node: num(n), by: 'demand',
    sites: [{ effect: 't1', node: 't1.i1', printed }] });

/**
 * A Leader (card 0) and twelve cards: cards 0–8 provide the Straw Hat type (8 non-Leader cards > 6), card 9 demands it;
 * rule 3.5.1 feeds « Your opponent's Character K.O.'d », card 10 provides it, card 11 demands it; card 12 demands an
 * unsided Character with a cost of 12 or more, provided by card 10.
 */
function payload(typeProviders = 8) {
    const cards = [card(0, { leader: true, copies: 1, name: 'Luffy' }),
        ...Array.from({ length: 12 }, (_, i) => card(i + 1))];
    const types = [provider(0, 'characteristic'), ...Array.from({ length: typeProviders }, (_, i) => provider(i + 1))];
    return {
        status: 'measured', reason: null, leader: num(0), nodes: { keys: 3, cards: 13, rules: 1 }, edges: 15,
        families: [{ id: 'characteristic', label: 'Printed characteristics', opponent: false, keys: 2 },
            { id: 'opponent', label: 'Against the opponent', opponent: true, keys: 1 }],
        cards,
        keys: [
            { id: 'type:card|type:Straw Hat Crew@own', key: 'type:card|type:Straw Hat Crew', form: 'type',
                family: 'characteristic', side: 'own', label: '{Straw Hat Crew} type card', mark: null,
                providers: types, demanders: [demander(9, 'add up to 1 {Straw Hat Crew} type card')] },
            { id: 'bound:character|cost:or_more:12@unsided', key: 'bound:character|cost:or_more:12', form: 'bound',
                family: 'characteristic', side: 'unsided', label: 'Character with a cost of 12 or more',
                mark: 'Your opponent can also fill it', providers: [provider(10, 'text')],
                demanders: [demander(12, 'If there is a Character with a cost of 12 or more')] },
            { id: 'opponent_ko@opponent', key: 'opponent_ko', form: 'opponent_ko', family: 'opponent', side: 'opponent',
                label: "Your opponent's Character K.O.'d", mark: null,
                providers: [{ node: '3.5.1', by: 'rule', sites: [] }, provider(10, 'text')],
                demanders: [demander(11, "When your opponent's Character is K.O.'d")] },
        ],
        rules: [{ number: '3.5.1', label: "K.O.'d Characters", path: '/rules/3.5.1?game=4' }],
        aside: [
            { reason: 'leader_condition_not_met', number: num(9), form: 'leader_condition', detail: 'x', side: 'own',
                printed: 'If your Leader has the {Elbaph} type', effect: 't0', node: 't0.c',
                reasonLabel: 'The Leader does not meet this condition', label: 'Leader: {Elbaph} type' },
            { reason: 'no_provider', number: num(11), form: 'life_low', detail: 'life_low:1', side: 'own',
                printed: 'If you have 1 or less Life cards', effect: 't0', node: 't0.c',
                reasonLabel: 'No card of the deck and no rule provides it', label: '1 Life cards or less' },
            { reason: 'leader_condition_not_met', number: num(12), form: 'leader_condition', detail: 'y',
                side: 'own', printed: 'If your Leader is multicolored', effect: 't0', node: 't0.c',
                reasonLabel: 'The Leader does not meet this condition', label: 'Leader: multicolored' },
        ],
        outside: [{ number: num(5), state: 'partial' }],
    };
}

test('the edges are the served ends of each key: provider → key, key → demander, a rule as a rule node', () => {
    const edges = edgesOf(payload());
    const served = payload().keys.reduce((n, key) => n + key.providers.length + key.demanders.length, 0);
    assert.equal(edges.length, served);
    assert.ok(edges.some((edge) => edge.from === 'rule:3.5.1' && edge.to === 'key:opponent_ko@opponent'));
    assert.ok(edges.some((edge) => edge.from === 'key:opponent_ko@opponent' && edge.to === `card:${num(11)}`
        && edge.role === 'demands'));
    assert.ok(edges.filter((edge) => edge.to === 'key:opponent_ko@opponent').every((edge) => edge.opponent));
    assert.ok(edges.filter((edge) => edge.to.startsWith('key:type')).every((edge) => !edge.opponent));
});

test('the fold groups the providing cards above six, never at six, never the Leader nor a rule', () => {
    assert.equal(FOLD_THRESHOLD, 6);
    assert.deepEqual(groupsOf(payload(6)), []);
    const [group] = groupsOf(payload(7));
    assert.equal(group.count, 7);
    assert.equal(group.label, '7 cards');
    assert.ok(!group.members.includes(`card:${num(0)}`), 'the Leader keeps its node');
    assert.equal(groupsOf(payload(8))[0].count, 8);
});

test('folded, the group stands for its edges; unfolded, every served edge is drawn again', () => {
    const graph = payload();
    const folded = foldGraph(graph);
    const groupId = 'group:type:card|type:Straw Hat Crew@own';
    assert.ok(folded.edges.some((edge) => edge.from === groupId && edge.folded));
    assert.ok(folded.edges.some((edge) => edge.from === `card:${num(0)}`), 'the Leader still provides');
    assert.ok(!folded.nodes.some((node) => node.id === `card:${num(3)}`), 'a card with every edge folded is gone');
    assert.ok(folded.nodes.some((node) => node.id === `card:${num(10)}`));
    const open = foldGraph(graph, new Set([groupId]));
    assert.equal(open.edges.length, edgesOf(graph).length);
    const handle = open.nodes.find((node) => node.id === groupId);
    assert.equal(handle.expanded, true);
    assert.equal(handle.anchor, 'key:type:card|type:Straw Hat Crew@own');
    assert.deepEqual(foldGraph(graph).nodes.map((node) => node.id), folded.nodes.map((node) => node.id));
});

test('the nodes carry what the screen writes: Leader, copies, opponent family, mark, rule number', () => {
    const { nodes } = foldGraph(payload(), new Set(['group:type:card|type:Straw Hat Crew@own']));
    const leader = nodes.find((node) => node.id === `card:${num(0)}`);
    assert.equal(leader.leader, true);
    assert.equal(nodeText(leader), '◆ Luffy');
    assert.equal(nodeText(nodes.find((node) => node.id === `card:${num(1)}`)), 'Card 1 ×4');
    const opponent = nodes.find((node) => node.id === 'key:opponent_ko@opponent');
    assert.equal(opponent.opponent, true);
    assert.match(nodeText(opponent), /^⚔ /);
    const marked = nodes.find((node) => node.id === 'key:bound:character|cost:or_more:12@unsided');
    assert.equal(marked.mark, 'Your opponent can also fill it');
    assert.match(nodeText(marked), /^⇄ /);
    const rule = nodes.find((node) => node.id === 'rule:3.5.1');
    assert.equal(rule.label, 'rule 3.5.1');
    assert.equal(rule.path, '/rules/3.5.1?game=4');
    assert.match(keyTitle(payload().keys[1], payload()), /Your opponent can also fill it/);
    assert.equal(shortLabel('x'.repeat(40), 'card').length, 25);
});

test('three columns: providers left, keys in the served order, demanders only on the right', () => {
    const model = foldGraph(payload());
    const placed = layout(model);
    assert.deepEqual(placed.columns.key, payload().keys.map((key) => `key:${key.id}`));
    assert.equal(placed.columns.left[0], 'rule:3.5.1');
    assert.ok(placed.columns.left.includes(`card:${num(10)}`), 'a provider that also demands stays left');
    assert.ok(placed.columns.right.includes(`card:${num(9)}`));
    assert.ok(placed.columns.right.includes(`card:${num(12)}`));
    assert.deepEqual(layout(foldGraph(payload())).columns, placed.columns, 'the same deck draws the same way');
    assert.match(edgePath({ x: 0, y: 0, width: 10 }, { x: 100, y: 10, width: 10 }), /^M5,0 C/);
});

test('a right-click keeps the paths through a node: two steps from a card, one from a key', () => {
    const model = foldGraph(payload());
    const fromCard = neighbourhood(model, `card:${num(10)}`);
    assert.ok(fromCard.nodes.has('key:opponent_ko@opponent'));
    assert.ok(fromCard.nodes.has(`card:${num(11)}`));
    assert.ok(fromCard.nodes.has(`card:${num(12)}`));
    assert.ok(!fromCard.nodes.has(`card:${num(9)}`));
    const fromKey = neighbourhood(model, 'key:opponent_ko@opponent');
    assert.deepEqual([...fromKey.nodes].sort(), ['key:opponent_ko@opponent', 'rule:3.5.1', `card:${num(10)}`,
        `card:${num(11)}`].sort());
    assert.equal(neighbourhood(model, 'nothing'), null);
});

test('the states: the graph, measured without a key, not measured with the served reason', () => {
    assert.equal(graphState(payload()).state, 'ready');
    assert.equal(graphState({ ...payload(), keys: [] }).state, 'empty');
    const not = graphState({ status: 'not_measured', reason: 'artefacts absents', keys: [] });
    assert.equal(not.state, 'not-measured');
    assert.equal(not.text, 'Not measured — artefacts absents');
});

test('the legend names the opponent family and the mark in the served words, only when the deck has them', () => {
    const labels = legendView(payload()).map((item) => item.label);
    assert.ok(labels.includes('⚔ Key: Against the opponent'));
    assert.ok(labels.includes('⇄ Key: Your opponent can also fill it'));
    const plain = { ...payload(), families: [payload().families[0]], keys: [{ ...payload().keys[0] }] };
    const without = legendView(plain).map((item) => item.label);
    assert.ok(!without.some((label) => label.startsWith('⚔') || label.startsWith('⇄')));
});

test('the list keeps every card under its family, with copies and the printed demand', () => {
    const families = listView(payload());
    assert.deepEqual(families.map((family) => family.label), ['Printed characteristics', 'Against the opponent']);
    const type = families[0].keys[0];
    assert.equal(type.providers.length, 9, 'never folded');
    assert.equal(type.providers[0].copies, 'Leader');
    assert.equal(type.providers[1].copies, '×4');
    assert.deepEqual(type.demanders[0].printed, ['add up to 1 {Straw Hat Crew} type card']);
    assert.equal(families[1].keys[0].providers[0].name, 'rule 3.5.1');
    assert.equal(families[0].keys[1].mark, 'Your opponent can also fill it');
});

test('what is set aside keeps its served reason, grouped in the served order, and the numbers outside', () => {
    const view = asideView(payload());
    assert.deepEqual(view.reasons.map((group) => group.label), ['The Leader does not meet this condition',
        'No card of the deck and no rule provides it']);
    assert.equal(view.reasons[0].rows.length, 2);
    assert.equal(view.reasons[0].rows[0].label, 'Leader: {Elbaph} type');
    assert.equal(view.reasons[0].rows[0].name, 'Card 9');
    assert.deepEqual(view.outside, [{ number: num(5), name: 'Card 5', state: 'partial', path: '/cards/5',
        preview: '/cards/5/preview' }]);
});

test('the drawer mounts « Interactions » last, and the API reads its own route', async () => {
    assert.deepEqual(MOUNTED_TABS.map((tab) => [tab.id, tab.label]), [['interactions', 'Interactions']]);
    const calls = [];
    const saved = globalThis.fetch;
    globalThis.fetch = async (url, init) => {
        calls.push([url, init.method]);
        return { ok: true, status: 200, json: async () => ({ success: true, data: { status: 'measured' } }) };
    };
    try {
        const body = await createApi('/api/onepiece/decks/7').interactions();
        assert.equal(body.data.status, 'measured');
    } finally {
        globalThis.fetch = saved;
    }
    assert.deepEqual(calls, [['/api/onepiece/decks/7/interactions', 'GET']]);
});
