/*
 * `public/js/session-new-payload.js` — le siège tel que `POST /api/sessions` le reçoit (task-178,
 * entrée 3, ADR 0105).
 *
 * Ce qu'on éprouve est la frontière entre un siège CPU et un siège humain : le premier envoie le
 * comportement choisi parmi les options servies, le second n'en envoie AUCUN — la clef absente,
 * jamais `null`, parce que la route lit l'absence comme « le plugin décide » et un humain décide
 * lui-même. Le reste (le sélecteur, la description sous le champ, la partie qui démarre) est un
 * geste de navigateur et se garde par `make js-e2e` (`session-new-behaviour.spec.js`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { seatPayload } from '../../../public/js/session-new-payload.js';

test('a CPU seat sends the behaviour it was given', () => {
    assert.deepEqual(
        seatPayload({ deck: 7, controller: 'cpu', name: '', behaviour: 'plays_everything' }),
        { deck: 7, controller: 'cpu', name: null, behaviour: 'plays_everything' },
    );
});

test('a human seat sends no behaviour, even when the hidden field still holds one', () => {
    const payload = seatPayload({ deck: 7, controller: 'human', name: ' Raulnet ', behaviour: 'deck_plan' });

    assert.deepEqual(payload, { deck: 7, controller: 'human', name: 'Raulnet' });
    assert.equal('behaviour' in payload, false, 'la clef absente, jamais null');
});

test('a CPU seat with no option served sends no behaviour — the plugin default applies server-side', () => {
    assert.equal('behaviour' in seatPayload({ deck: 7, controller: 'cpu', name: '', behaviour: null }), false);
    assert.equal('behaviour' in seatPayload({ deck: 7, controller: 'cpu', name: '', behaviour: '' }), false);
});
