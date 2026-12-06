/*
 * `public/js/deckbuilder-cyberpunk/interactions*.js` — the « Interactions » tab of the Cyberpunk TCG builder's analysis
 * drawer (cyberpunk E5/5.4), without a node of DOM (`make js-test`).
 *
 * What is held is « the JS groups for the eye, it decides no edge and counts nothing »: a folded group carries the
 * served `providers.cards`, never a count of its own; every served edge is still drawn or stands behind a group; the
 * threshold folds above it and not at it; unfolding gives back the served edges; the order is the served one whatever
 * is unfolded; the columns and the neighbourhood are read on the drawn edges; the list keeps every card. The drawing
 * itself is held by `tests/js/e2e/deck-build-cyberpunk-interactions.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { ANALYSIS_TABS, tabSections, tabsOf } from '../../../public/js/deckbuilder-cyberpunk/analysistabs.js';
import { createApi } from '../../../public/js/deckbuilder-cyberpunk/api.js';
import {
    FOLD_THRESHOLD, GIG_GROUP, foldGraph, groupsOf, keyTitle,
} from '../../../public/js/deckbuilder-cyberpunk/interactionsfold.js';
import { layout, neighbourhood } from '../../../public/js/deckbuilder-cyberpunk/interactionslayout.js';
import { asideView, listView } from '../../../public/js/deckbuilder-cyberpunk/interactionslist.js';
import { shortLabel } from '../../../public/js/deckbuilder-cyberpunk/interactionssvg.js';
import { installPreviewEscape, markPreview, previewOpen } from '../../../public/js/deckbuilder-cyberpunk/preview.js';

const key = (id, family, providers, demanders, extra = {}) => ({
    id: `key:${id}`, kind: 'key', key: id, family, label: id, rival: false, unfed: false,
    providers: { cards: providers, copies: providers * 2 }, demanders: { cards: demanders, copies: demanders * 3 },
    rules: [], ...extra,
});
const card = (n) => ({ id: `card:c${n}`, kind: 'card', card_id: `c${n}`, name: `Card ${n}`, copies: 2, type: 'Unit',
    path: `/cards/${n}`, preview: `/cards/${n}/preview` });
const provides = (from, to, origins = ['text']) => ({ from, to: `key:${to}`, role: 'provides', origins, sides: [],
    forms: [] });
const demands = (from, to) => ({ from: `key:${from}`, to, role: 'demands', origins: [], sides: ['own'], forms: [] });

/**
 * Twelve cards: c1–c8 provide `color:blue` (8 > 6), c1 and c9 change a Gig (two sub-keys), c10 demands blue, c11 reads
 * a Gig, c12 demands against the opponent; rule 8.6.5 feeds the Gig keys.
 */
function graph(blueProviders = 8) {
    const cards = Array.from({ length: 12 }, (_, i) => card(i + 1));
    const edges = [];
    for (let i = 1; i <= blueProviders; i += 1) {
        edges.push(provides(`card:c${i}`, 'color:blue', ['printed']));
    }
    edges.push(provides('card:c1', 'gig:street_cred'), provides('card:c1', 'gig:value_pair'),
        provides('card:c9', 'gig:street_cred'), provides('card:c9', 'gig:value_pair'),
        provides('rule:8.6.5', 'gig:street_cred', ['rule']), provides('rule:8.6.5', 'gig:value_pair', ['rule']),
        demands('color:blue', 'card:c10'), demands('gig:street_cred', 'card:c11'), demands('gig:value_pair', 'card:c11'),
        demands('rival:keyword:go_solo', 'card:c12'));

    return {
        keys: [key('color:blue', 'characteristic', blueProviders, 1), key('gig:street_cred', 'gig', 2, 1),
            key('gig:value_pair', 'gig', 2, 1),
            key('rival:keyword:go_solo', 'rival', 0, 1, { rival: true, label: "Rival's Go Solo" })],
        cards,
        rules: [{ id: 'rule:8.6.5', kind: 'rule', rule: '8.6.5', label: 'A Gig is rolled in each turn',
            path: '/rules/8.6.5?game=2' }],
        edges,
        self_contained: [{ card: 'c3', name: 'Card 3', key: 'event:discard', printed: 'the discarded card' }],
        unread: [{ card: 'c4', name: 'Card 4', reason: 'unresolved_reference', key: 'tag:AI', printed: 'that Unit',
            need: 'the compiler resolves the reference' }],
    };
}

test('the threshold is six, and folds a key ABOVE it, never at it', () => {
    assert.equal(FOLD_THRESHOLD, 6);
    assert.deepEqual(groupsOf(graph(8)).map((group) => group.id), [GIG_GROUP, 'group:providers:color:blue']);
    assert.deepEqual(groupsOf(graph(6)).map((group) => group.id), [GIG_GROUP], 'six providers are drawn one by one');
    assert.deepEqual(groupsOf(graph(7)).map((group) => group.id), [GIG_GROUP, 'group:providers:color:blue']);
    assert.deepEqual(groupsOf(graph(8), 10).map((group) => group.id), [GIG_GROUP], 'the threshold is a parameter');
});

test('a folded group carries the SERVED count, not a count of its members', () => {
    const served = graph(8);
    served.keys[0].providers.cards = 99;
    const blue = groupsOf(served).find((group) => group.kind === 'providers');
    assert.equal(blue.label, '99 cards');
    assert.equal(blue.members.length, 8, 'the members are the providers of the served edges');
    const gig = groupsOf(served).find((group) => group.id === GIG_GROUP);
    assert.equal(gig.label, 'changes a Gig (2)');
    assert.deepEqual(gig.members, ['card:c1', 'card:c9']);
    assert.deepEqual(gig.keys, ['key:gig:street_cred', 'key:gig:value_pair']);
    assert.match(keyTitle(served.keys[0]), /provided by 99 card\(s\), 16 copies; demanded by 1 card\(s\), 3 copies/);
});

test('folded: the group replaces its cards\' edges; a card linked elsewhere stays, the rule is never folded', () => {
    const model = foldGraph(graph(8));
    const ids = model.nodes.map((node) => node.id);
    assert.ok(!ids.includes('card:c1'), 'c1 changes a Gig AND provides blue: both edges stand behind a group');
    assert.ok(!ids.includes('card:c2'), 'a card whose every edge is folded is inside its group');
    assert.ok(foldGraph(graph(8), new Set([GIG_GROUP])).nodes.some((node) => node.id === 'card:c1'),
        'the Gig unfolded, c1 comes back with its Gig edges, its blue one still folded');
    assert.ok(ids.includes('card:c10') && ids.includes('card:c12'), 'demanders are never folded');
    const toGig = model.edges.filter((edge) => edge.to === 'key:gig:street_cred');
    assert.deepEqual(toGig.map((edge) => edge.from), [GIG_GROUP, 'rule:8.6.5']);
    assert.ok(toGig[0].folded && !toGig[1].folded);
    assert.equal(model.edges.filter((edge) => edge.from === 'group:providers:color:blue').length, 1);
    assert.equal(model.edges.find((edge) => edge.to === 'card:c12').rival, true, 'ADR 0601: its own colour');
});

test('unfolding gives back the served edges, and the order stays the served one', () => {
    const served = graph(8);
    const open = foldGraph(served, new Set([GIG_GROUP, 'group:providers:color:blue']));
    assert.deepEqual(open.edges.map((edge) => `${edge.from}>${edge.to}`),
        served.edges.map((edge) => `${edge.from}>${edge.to}`), 'every served edge, in the served order');
    assert.ok(open.nodes.find((node) => node.id === GIG_GROUP).expanded, 'the unfolded group stays as its handle');
    const closed = foldGraph(served);
    const order = (model) => model.nodes.filter((node) => node.kind !== 'group').map((node) => node.id);
    const cardsOrder = (model) => order(model).filter((id) => id.startsWith('card:'));
    assert.deepEqual(cardsOrder(closed), cardsOrder(open).filter((id) => cardsOrder(closed).includes(id)));
    assert.deepEqual(foldGraph(served), foldGraph(served), 'two folds of the same graph are equal');
});

test('three columns: providers left, keys middle in the served order, demanders only right; the same each time', () => {
    const model = foldGraph(graph(8));
    const placed = layout(model);
    assert.deepEqual(placed.columns.key, ['key:color:blue', 'key:gig:street_cred', 'key:gig:value_pair',
        'key:rival:keyword:go_solo']);
    assert.deepEqual(placed.columns.left, ['rule:8.6.5', 'group:providers:color:blue', GIG_GROUP]);
    assert.deepEqual(placed.columns.right, ['card:c10', 'card:c11', 'card:c12'],
        'each demander follows the first key it is linked to');
    assert.deepEqual(layout(model), placed);
    const first = placed.places.get('key:color:blue');
    assert.ok(first.y < placed.places.get('key:gig:street_cred').y);
    assert.ok(placed.places.get('rule:8.6.5').x < first.x && first.x < placed.places.get('card:c10').x);
});

test('a right-click isolates the paths through the node: two steps from a card, one from a key', () => {
    const model = foldGraph(graph(8), new Set([GIG_GROUP]));
    const fromCard = neighbourhood(model, 'card:c11');
    assert.deepEqual([...fromCard.nodes].sort(), ['card:c1', 'card:c11', 'card:c9', 'key:gig:street_cred',
        'key:gig:value_pair', 'rule:8.6.5'].sort());
    const fromKey = neighbourhood(model, 'key:color:blue');
    assert.deepEqual([...fromKey.nodes].sort(), ['card:c10', 'group:providers:color:blue', 'key:color:blue']);
    assert.ok(!fromKey.nodes.has('key:gig:street_cred'), 'a key does not open the other keys of its cards');
    assert.equal(neighbourhood(model, 'nowhere'), null);
});

test('the list keeps every card of every key, unfolded, with the served counts and marks', () => {
    const list = listView(graph(8));
    assert.deepEqual(list.map((entry) => entry.id), graph(8).keys.map((entry) => entry.id));
    assert.equal(list[0].providers.length, 8);
    assert.deepEqual(list[0].providers[0], { id: 'card:c1', kind: 'card', name: 'Card 1', path: '/cards/1',
        preview: '/cards/1/preview', copies: 2 });
    assert.equal(list[0].counts, 'provided by 8 cards (16 copies) · demanded by 1 card (3 copies)');
    assert.deepEqual(list[1].providers.map((entry) => entry.name), ['Card 1', 'Card 9', 'rule 8.6.5']);
    assert.equal(list[1].providers[2].path, '/rules/8.6.5?game=2');
    assert.deepEqual(list[3].marks, ['against the opponent']);
    assert.deepEqual(list[3].providers, []);
    const aside = asideView(graph(8));
    assert.deepEqual(aside.selfContained, [{ name: 'Card 3', key: 'event:discard', printed: 'the discarded card' }]);
    assert.equal(aside.unread[0].reason, 'a reference the compiler does not resolve');
    assert.equal(asideView({ unread: [{ card: 'x', reason: 'brand_new', key: 'k', printed: 'p' }] }).unread[0].reason,
        'brand_new', 'an unknown reason is shown as served');
});

test('the tab is one registry entry, in the bar without an analysis; the graph is read without a write header',
    async () => {
        const tab = ANALYSIS_TABS.find((entry) => entry.id === 'interactions');
        assert.deepEqual([tab.label, tab.mount, tab.standalone], ['Interactions', 'interactions', true]);
        assert.deepEqual(tabSections(tab, null, 'first', ''), []);
        assert.deepEqual(tabsOf(null).filter((entry) => entry.standalone).map((entry) => entry.id), ['interactions']);
        assert.equal(shortLabel('Johnny Silverhand: Never Stop Fighting', 'card'), 'Johnny Silverhand: Never Stop…');
        const calls = [];
        const api = createApi('/api/cyberpunk/decks/7', async (url, init) => {
            calls.push({ url, init });

            return { ok: true, status: 200, json: async () => ({ success: true, data: graph(1) }) };
        });
        assert.equal((await api.interactions()).keys.length, 4);
        assert.equal(calls[0].url, '/api/cyberpunk/decks/7/interactions');
        assert.equal(calls[0].init.method, 'GET');
        assert.equal(calls[0].init.headers['Idempotency-Key'], undefined);
    });

test('a card carries the preview the server names, a rule none; a card without one stays a plain link (5.7)', () => {
    const model = foldGraph(graph(4), new Set([GIG_GROUP]));
    const node = (id) => model.nodes.find((entry) => entry.id === id);
    assert.equal(node('card:c10').preview, '/cards/10/preview');
    assert.equal(node('rule:8.6.5').preview, undefined);
    const served = graph(4);
    served.cards[9] = { ...served.cards[9], preview: null };
    assert.equal(foldGraph(served, new Set()).nodes.find((entry) => entry.id === 'card:c10').preview, null);
    assert.equal(listView(graph(8))[0].demanders[0].preview, '/cards/10/preview');

    const link = { dataset: {} };
    assert.equal(markPreview(link, '/cards/10/preview', 'Card 10'), link);
    assert.deepEqual(link.dataset, { cardPreview: '/cards/10/preview', cardName: 'Card 10' });
    const plain = { dataset: {} };
    markPreview(plain, null, 'Card 10');
    assert.deepEqual(plain.dataset, {}, 'no preview served: the link stays a link');
});

test('the preview is open only when the platform modal says so: its Escape comes first (5.7)', () => {
    const saved = globalThis.rbCardPreview;
    try {
        delete globalThis.rbCardPreview;
        assert.equal(previewOpen(), false, 'no modal on the page');
        globalThis.rbCardPreview = { isOpen: () => true };
        assert.equal(previewOpen(), true);
        globalThis.rbCardPreview = { isOpen: () => false };
        assert.equal(previewOpen(), false);
    } finally {
        globalThis.rbCardPreview = saved;
    }
});

test('Escape closes an open preview and stops there; closed, it lets the key go on (5.7)', () => {
    const saved = globalThis.rbCardPreview;
    const listeners = [];
    const target = { addEventListener: (type, listener, capture) => listeners.push({ type, listener, capture }) };
    installPreviewEscape(target);
    assert.equal(listeners.length, 1);
    assert.equal(listeners[0].type, 'keydown');
    assert.equal(listeners[0].capture, true, 'the capture phase, before the graph and the drawer');
    const press = (key) => {
        const event = { key, stopped: false, prevented: false };
        event.preventDefault = () => { event.prevented = true; };
        event.stopImmediatePropagation = () => { event.stopped = true; };
        listeners[0].listener(event);

        return event;
    };
    try {
        let open = true;
        let closed = 0;
        globalThis.rbCardPreview = { isOpen: () => open, close: () => { closed += 1; open = false; } };
        const first = press('Escape');
        assert.equal(closed, 1);
        assert.ok(first.stopped && first.prevented);
        const second = press('Escape');
        assert.equal(closed, 1, 'closed: the next Escape is the screen\'s');
        assert.ok(!second.stopped);
        open = true;
        assert.ok(!press('Enter').stopped);
    } finally {
        globalThis.rbCardPreview = saved;
    }
});
