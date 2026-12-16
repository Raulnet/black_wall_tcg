/*
 * La mise en place à l'écran (cyberpunk E9/5.1, B1) : ce que la page lit de la projection pour répondre aux deux
 * questions de la mise en place et nommer le geste d'un pas, et ce qu'elle envoie. Les projections sont celles que
 * `/state` sert au compte `player` (`fixtures/cyberpunk-projections.json`) : les points de `cyberpunk-setup`, et les rangs
 * que la copie de `first-or-second` atteint par les routes (`steps`).
 *
 * On éprouve que l'offre est recopiée DANS SON ORDRE et sous son libellé servi, qu'aucune question n'est inventée hors
 * du siège interrogé, que le corps envoyé est `{seq, actionId}` et rien d'autre, et qu'un refus garde le message du
 * serveur.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { gestureOf, questionOf, rollsOf, waitOf } from '../../../public/js/session-cyberpunk/board-setup.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { mulliganHtml } from '../../../public/js/session-cyberpunk/board-mulligan.js';
import { actionBody, readAnswer, sendAction } from '../../../public/js/session-cyberpunk/board-act.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));

const at = (entry) => readBoard({ sequence: entry.sequence, projection: entry.projection });
const point = (name) => at(FIXTURE.points[`cyberpunk-setup/${name}`]);
const step = (name) => at(FIXTURE.steps[name]);

const T = { 'ask.first_or_second': 'Jouer premier ou second ?', 'ask.waiting': "En attente de l'adversaire · {label}" };
const CTX = { cards: {}, t: T };
const ids = (html, attr) => [...html.matchAll(new RegExp(`${attr}="([^"]+)"`, 'g'))].map((m) => m[1]);

test('readBoard recopie l\'offre dans l\'ordre servi, réduite à son identifiant, son genre, son libellé, sa règle et ce qu\'elle désigne', () => {
    assert.deepEqual(point('first-or-second').legalActions, [
        { id: 'go_first', kind: 'go_first', label: 'Jouer premier', rule: '7.5.2', designates: [], names: [],
            cost: null, gain: null },
        { id: 'go_second', kind: 'go_second', label: 'Jouer second', rule: '7.5.2', designates: [], names: [],
            cost: null, gain: null },
    ]);
    assert.deepEqual(point('mulligan').legalActions.map((a) => a.id), ['keep_hand', 'use_mulligan']);
    assert.deepEqual(point('first-turn').legalActions, [], 'aucune question, aucune offre');
    assert.equal(point('mulligan').step.kind, 'origin', 'la copie d\'un point ne garde pas le pas qui y menait');
});

test('questionOf : la question posée au siège qui regarde, et elle seule', () => {
    assert.deepEqual(questionOf(point('first-or-second')), {
        kind: 'first_or_second', rule: '7.5.2', actions: point('first-or-second').legalActions,
    });
    assert.equal(questionOf(point('mulligan')).kind, 'mulligan');
    assert.equal(questionOf(point('first-turn')), null);
    const theirs = step('answer:0:keep_hand');
    assert.equal(theirs.awaiting.seat, 1);
    assert.equal(questionOf(theirs), null, 'le mulligan de l\'adversaire n\'est pas une question pour ce siège');
    assert.deepEqual(waitOf(theirs), { kind: 'mulligan', label: 'Mulligan ou garder' });
    assert.equal(waitOf(point('mulligan')), null, 'sa propre question n\'est pas une attente');
    const blind = { ...point('mulligan'), viewer: null };
    assert.equal(questionOf(blind), null, 'sans siège, aucune question');
});

test('gestureOf : le pas servi nomme le geste de B1, un rang copié n\'en nomme aucun', () => {
    assert.equal(gestureOf(point('first-or-second').step), null);
    assert.equal(gestureOf({ kind: 'rollback' }), null);
    assert.equal(gestureOf(null), null);
    assert.deepEqual(['answer:0:go_first', 'shuffle_and_draw', 'answer:0:keep_hand', 'answer:1:keep_hand',
        'spend_legends', 'begin_first_turn'].map((name) => gestureOf(step(name).step)?.name),
    ['chosen', 'deal', 'kept', 'kept', 'spend', 'begin']);
    assert.equal(gestureOf(step('spend_legends').step).seat, 0);
    assert.equal(gestureOf({ kind: 'imposed', step: 'check_seven_gigs', seat: 0 }), null, 'un pas du tour : 5.2');
    assert.equal(gestureOf({ kind: 'imposed', step: 'roll_for_chooser', seat: null }).name, 'roll');
    assert.equal(gestureOf({ kind: 'answer', seat: 0, actionId: 'use_mulligan' }).name, 'returned');
});

test('rollsOf lit les deux d20 servis et qui choisit, `null` sur une égalité', () => {
    assert.deepEqual(rollsOf({ revealed: { rolls: [14, 9], chooser: 0 } }), { rolls: [14, 9], chooser: 0 });
    assert.deepEqual(rollsOf({ revealed: { rolls: [6, 6], chooser: null } }), { rolls: [6, 6], chooser: null });
    assert.deepEqual(rollsOf({ revealed: [] }), { rolls: [], chooser: null });
});

test('askHtml : « premier ou second » porte un bouton par offre, dans l\'ordre et sous le libellé servis', () => {
    const html = askHtml(point('first-or-second'), T);
    assert.deepEqual(ids(html, 'data-action'), ['go_first', 'go_second']);
    assert.match(html, /cp-ask__btn cp-ask__btn--primary" data-action="go_first">Jouer premier</);
    assert.match(html, /data-action="go_second">Jouer second</);
    assert.match(html, /data-ask-kind="first_or_second"/);
    assert.deepEqual(ids(askHtml(point('mulligan'), T), 'data-action'), [], 'les boutons du mulligan sont dans sa fenêtre');
    assert.deepEqual(ids(askHtml(point('first-turn'), T), 'data-action'), []);
});

test('askHtml : la demande posée à l\'adversaire se lit « En attente de l\'adversaire · » et son nom servi', () => {
    const html = askHtml(step('answer:0:keep_hand'), T);
    assert.match(html, /class="ca-wait" role="status" data-wait="mulligan"/);
    assert.match(html, /En attente de l&#39;adversaire · Mulligan ou garder/);
    assert.deepEqual(ids(html, 'data-action'), []);
});

test('mulliganHtml : la main servie en grand, dans son ordre, et les deux offres ; rien hors de la question', () => {
    const model = point('mulligan');
    const html = mulliganHtml(model, CTX);
    const hand = model.seats.find((s) => s.seat === 0).zones.hand.map((card) => card.id);
    assert.equal(hand.length, 6);
    assert.deepEqual(ids(html, 'data-id'), hand);
    assert.equal(html.split('cp-card cp-card--l').length - 1, 6);
    assert.deepEqual(ids(html, 'data-action'), ['keep_hand', 'use_mulligan']);
    assert.match(html, /cp-btn cp-btn--primary" data-action="keep_hand">Garder sa main</);
    assert.match(html, /cp-modal__rule">7\.9\.2</);
    assert.doesNotMatch(html, /s1-/, 'aucune carte de l\'adversaire');
    assert.equal(mulliganHtml(point('first-or-second'), CTX), '');
    assert.equal(mulliganHtml(step('answer:0:keep_hand'), CTX), '');
});

test('actionBody : `{seq, actionId}` et rien d\'autre', () => {
    assert.equal(actionBody(3, 'keep_hand'), '{"seq":3,"actionId":"keep_hand"}');
});

test('readAnswer : un refus garde le message du serveur tel quel', () => {
    assert.deepEqual(readAnswer(200, { success: true, data: {} }), { ok: true });
    assert.deepEqual(readAnswer(409, { success: false, error: { code: 'STALE_SEQUENCE',
        message: 'This game is at sequence 0, not 5.' } }),
    { ok: false, message: 'This game is at sequence 0, not 5.', code: 'STALE_SEQUENCE', rule: null });
    const rule = readAnswer(422, { success: false, error: { code: 'not_offered', rule: '7.5.2',
        message: '"keep_hand" is not a legal action of the `first_or_second` request.' } });
    assert.equal(rule.message, '"keep_hand" is not a legal action of the `first_or_second` request.');
    assert.equal(rule.rule, '7.5.2');
    assert.equal(readAnswer(500, null).message, 'HTTP 500', 'sans corps lisible, le statut seul');
});

test('sendAction poste le corps exact à l\'adresse servie', async () => {
    const calls = [];
    const fake = async (url, init) => {
        calls.push({ url, init });

        return { status: 200, json: async () => ({ success: true, data: {} }) };
    };
    assert.deepEqual(await sendAction('/api/sessions/7/action', 1, 'go_first', fake), { ok: true });
    assert.equal(calls[0].url, '/api/sessions/7/action');
    assert.equal(calls[0].init.method, 'POST');
    assert.equal(calls[0].init.body, '{"seq":1,"actionId":"go_first"}');
});
