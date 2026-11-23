/*
 * `public/js/session-onepiece/state-zero-view.js` — ce que la vue d'attente d'une partie One Piece lit d'un siège de
 * l'état servi (one-piece E6/4.1) : des tailles de zone et le numéro du Leader, jamais le contenu d'une zone cachée,
 * et une clef absente lue `null`, jamais `0`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { seatSummary } from '../../../public/js/session-onepiece/state-zero-view.js';

const card = (id, number) => ({ id, card: number, arrived: 0 });

test('the snapshot 0 of a seat: its Leader, fifty cards in the deck, ten DON!!, nothing else', () => {
    const seat = {
        seat: 0,
        zones: {
            deck: Array.from({ length: 50 }, (_, i) => card(`c${i}`, 'OP16-002')),
            hand: [],
            trash: [],
            leader: [card('l0', 'OP16-001')],
            character: [],
            stage: [],
            life: [],
        },
        don: Array.from({ length: 10 }, (_, i) => ({ id: `d${i}` })),
    };

    assert.deepEqual(seatSummary(seat), {
        leader: 'OP16-001',
        counts: { deck: 50, hand: 0, life: 0, trash: 0, character: 0, stage: 0, don: 10 },
    });
});

test('an absent zone is not served, so it is null and never zero', () => {
    const summary = seatSummary({ seat: 1, zones: { deck: [] } });

    assert.equal(summary.leader, null);
    assert.equal(summary.counts.deck, 0);
    assert.equal(summary.counts.hand, null);
    assert.equal(summary.counts.don, null);
});
