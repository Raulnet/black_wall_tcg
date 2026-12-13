/*
 * Le refus à l'écran (cyberpunk E9/5.13, B9) : ce que la page lit d'une réponse refusée de `POST /action` et ce qu'elle
 * en affiche. Les corps sont ceux que `GameSessionActionController` écrit, relevés tels quels : le `422` du point
 * `refused` de `cyberpunk-board` (fiche E9/4.1, règle 11.1.2), le `409 STALE_SEQUENCE` d'un rang périmé, le `403` d'un
 * compte sans siège, le `400` d'un corps illisible, et une réponse sans corps JSON.
 *
 * On éprouve que le message affiché est celui du serveur, mot pour mot, que la règle n'est écrite que si elle est
 * servie, que tout est échappé, et qu'une erreur réseau n'est pas déguisée en refus : `sendAction()` la rend comme une
 * issue à part, sans message ni règle (E9/5.20, `session-cyberpunk-unreached.test.js`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { readAnswer, refusalHtml, sendAction } from '../../../public/js/session-cyberpunk/board-act.js';

const NOT_OFFERED = {
    success: false,
    error: { code: 'not_offered', rule: '11.1.2',
        message: 'Missing 3 €$: Augmented Negotiators costs 3, seat 0 has 0 €$ payable. A cost is paid in full.' },
};

const fetchOf = (status, body) => async () => ({
    status,
    json: async () => {
        if (body === undefined) {
            throw new SyntaxError('Unexpected token < in JSON');
        }

        return body;
    },
});

test('le 422 du point `refused` : message, code et règle servis, rien d\'autre', () => {
    assert.deepEqual(readAnswer(422, NOT_OFFERED), {
        ok: false,
        message: 'Missing 3 €$: Augmented Negotiators costs 3, seat 0 has 0 €$ payable. A cost is paid in full.',
        code: 'not_offered',
        rule: '11.1.2',
    });
});

test('refusalHtml : le message mot pour mot, puis la règle servie dans le `pf-rule` de l\'épreuve', () => {
    assert.equal(refusalHtml(readAnswer(422, NOT_OFFERED)),
        'Missing 3 €$: Augmented Negotiators costs 3, seat 0 has 0 €$ payable. A cost is paid in full.'
        + ' <span class="pf-rule">11.1.2</span>');
});

test('un 409 STALE_SEQUENCE : le message seul, aucune règle inventée', () => {
    const stale = readAnswer(409, { success: false, error: { code: 'STALE_SEQUENCE',
        message: 'This game is at sequence 16, not 15.' } });
    assert.deepEqual(stale, { ok: false, message: 'This game is at sequence 16, not 15.', code: 'STALE_SEQUENCE',
        rule: null });
    assert.equal(refusalHtml(stale), 'This game is at sequence 16, not 15.');
});

test('les refus sans règle du contrôleur (403, 400) et une réponse sans corps lisible', () => {
    const seatless = readAnswer(403, { success: false, error: { code: 'NOT_A_PLAYER',
        message: 'You hold no seat in this game.' } });
    assert.equal(refusalHtml(seatless), 'You hold no seat in this game.');
    const payload = readAnswer(400, { success: false, error: { code: 'INVALID_PAYLOAD',
        message: 'Expected a JSON object with "seq" and "actionId".' } });
    assert.equal(refusalHtml(payload), 'Expected a JSON object with &quot;seq&quot; and &quot;actionId&quot;.');
    assert.equal(refusalHtml(readAnswer(502, null)), 'HTTP 502', 'sans corps lisible, le statut seul');
});

test('refusalHtml échappe ce qui est servi, message et règle', () => {
    assert.equal(refusalHtml({ message: '<b>x</b> & y', rule: '<i>1</i>' }),
        '&lt;b&gt;x&lt;/b&gt; &amp; y <span class="pf-rule">&lt;i&gt;1&lt;/i&gt;</span>');
    assert.equal(refusalHtml({ message: 'm', rule: '' }), 'm', 'une règle vide n\'est pas une règle');
});

test('sendAction : un 422 se lit comme un refus, une page HTML d\'erreur comme son statut', async () => {
    assert.deepEqual(await sendAction('/api/sessions/7/action', 15, 'play_unit:s0-m04', fetchOf(422, NOT_OFFERED)),
        readAnswer(422, NOT_OFFERED));
    assert.deepEqual(await sendAction('/api/sessions/7/action', 15, 'pass_turn', fetchOf(500, undefined)),
        { ok: false, message: 'HTTP 500', code: null, rule: null });
});

test('sendAction : une erreur réseau n\'est pas une réponse, ni un refus servi : aucun message, aucune règle', async () => {
    const offline = async () => {
        throw new TypeError('Failed to fetch');
    };
    assert.deepEqual(await sendAction('/api/sessions/7/action', 15, 'pass_turn', offline),
        { ok: false, unreached: true, message: null, code: null, rule: null });
});
