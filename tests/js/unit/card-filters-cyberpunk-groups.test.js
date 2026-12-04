/*
 * `card-filters-cyberpunk/groups.js` — the effect groups of the Cyberpunk TCG bar (cyberpunk E2/5.3, ADR 0550): the
 * same rule as the server's `CyberpunkCardFilter`, on sets.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { groupsAfterVerbs, verbsAfterGroups } from '../../../public/js/card-filters-cyberpunk/groups.js';

const members = new Map([
    ['hand', ['draw', 'add', 'return']],
    ['destruction', ['defeat']],
]);
const sorted = (set) => [...set].sort();

test('choosing a group chooses its verbs, and keeps those already chosen', () => {
    const verbs = verbsAfterGroups(new Set(), new Set(['hand']), members, new Set(['swap']));

    assert.deepEqual(sorted(verbs), ['add', 'draw', 'return', 'swap']);
});

test('deselecting a group takes its verbs away, and only them', () => {
    const verbs = verbsAfterGroups(
        new Set(['hand', 'destruction']),
        new Set(['destruction']),
        members,
        new Set(['draw', 'add', 'return', 'defeat', 'swap']),
    );

    assert.deepEqual(sorted(verbs), ['defeat', 'swap']);
});

test('a verb taken off by hand leaves the others, and the group is no longer chosen', () => {
    const groups = groupsAfterVerbs(new Set(['hand', 'destruction']), members, new Set(['draw', 'add', 'defeat']));

    assert.deepEqual(sorted(groups), ['destruction']);
});

test('an unknown group changes nothing', () => {
    assert.deepEqual(sorted(verbsAfterGroups(new Set(), new Set(['nope']), members, new Set(['draw']))), ['draw']);
});
