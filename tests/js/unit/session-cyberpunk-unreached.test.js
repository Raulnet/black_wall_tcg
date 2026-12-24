/*
 * L'envoi qui n'aboutit pas (cyberpunk E9/5.20) : un `POST /action` ou un `POST /advance` dont le `fetch` lève — réseau
 * coupé, requête avortée — n'est ni une réponse ni un refus servi. On éprouve qu'il se rend comme une issue à part
 * (`unreached`), que le lecteur de pas s'arrête sur le dernier état peint sans redemander de pas, que la ligne dit la
 * panne par le texte du gabarit (sans règle, échappé), avec « Reprendre » seulement quand une lecture est arrêtée, et
 * que la page rallume ce que l'envoi avait éteint, et rien d'autre.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { UNREACHED, engineDown, readAnswer, sendAction } from '../../../public/js/session-cyberpunk/board-act.js';
import { requestStep, stepReader } from '../../../public/js/session-cyberpunk/board-advance.js';
import { disarm, engineHtml, lineRole, rearm, sayEngine, sayLine, sayUnreached, unreachedHtml } from '../../../public/js/session-cyberpunk/board-unreached.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const at = (entry) => readBoard({ sequence: entry.sequence, projection: entry.projection });
const T = { 'board.engine': 'Le moteur n\'a pas servi.', 'board.unreached': 'Le serveur n\'a pas répondu <b>.', 'board.resume': 'Reprendre' };

const offline = async () => {
    throw new TypeError('Failed to fetch');
};
const aborted = async () => {
    throw new DOMException('The operation was aborted.', 'AbortError');
};

test('sendAction : réseau coupé ou requête avortée rendent la même issue, sans rien de servi', async () => {
    for (const impl of [offline, aborted]) {
        assert.deepEqual(await sendAction('/api/sessions/7/action', 0, 'pass_turn', impl), UNREACHED);
    }
    assert.equal(Object.isFrozen(UNREACHED), true);
});

test('requestStep : un pas sans réponse n\'est pas un refus, il n\'a pas de message', async () => {
    assert.deepEqual(await requestStep('/api/sessions/7/advance', 3, offline), { ok: false, unreached: true });
});

test('le lecteur s\'arrête sur le dernier état peint quand un pas n\'a pas de réponse, sans redemander', async () => {
    // Le Keep du siège 0, puis celui du CPU : un pas servi, après lequel le lecteur en redemande un.
    const start = at(FIXTURE.steps['answer:0:keep_hand']);
    const next = structuredClone(FIXTURE.steps['answer:1:keep_hand'].projection);
    let calls = 0;
    const impl = async () => {
        calls += 1;
        if (calls === 1) {
            return { status: 200, json: async () => ({ success: true, data: { step: { kind: 'imposed' },
                projection: next } }) };
        }
        throw new TypeError('Failed to fetch');
    };
    const shown = [];
    const reader = stepReader({ url: '/api/sessions/7/advance', fetchImpl: impl,
        show: async (model) => { shown.push(model.sequence); } });
    const issue = await reader.run(start);
    assert.equal(calls, 2, 'aucun pas redemandé après la panne');
    assert.equal(issue.unreached, true);
    assert.equal(issue.error, undefined, 'pas de message : le serveur n\'a rien écrit');
    assert.deepEqual(shown, [next.sequence]);
    assert.equal(issue.model.sequence, next.sequence, 'le dernier état peint');
    assert.equal(issue.steps, 1);
    assert.equal(reader.busy(), false, 'aucun jeton de pas laissé ouvert');
});

test('le lecteur arrêté dès le premier pas garde l\'état de départ', async () => {
    const start = at(FIXTURE.steps['answer:0:go_first']);
    const reader = stepReader({ url: '/api/sessions/7/advance', fetchImpl: offline, show: async () => {
        assert.fail('rien n\'est peint');
    } });
    const issue = await reader.run(start);
    assert.deepEqual(issue, { model: start, unreached: true, steps: 0 });
});

test('unreachedHtml : le texte du gabarit échappé, sans règle ; « Reprendre » seulement pour une lecture', () => {
    assert.equal(unreachedHtml(T, false), 'Le serveur n&#39;a pas répondu &lt;b&gt;.');
    assert.equal(unreachedHtml(T, true), 'Le serveur n&#39;a pas répondu &lt;b&gt;.'
        + ' <button type="button" class="cp-board-resume" data-resume>Reprendre</button>');
    assert.doesNotMatch(unreachedHtml(T, true), /pf-rule|data-action/);
    assert.equal(unreachedHtml({}, false), 'board.unreached', 'une clef absente se lit telle quelle');
});

/** Un plateau de test : ses boutons de réponse et sa ligne du refus. */
function fakeRoot(buttons) {
    const line = { innerHTML: '', hidden: true, dataset: {}, attrs: {},
        setAttribute(name, value) { this.attrs[name] = value; },
        removeAttribute(name) { delete this.attrs[name]; } };

    return {
        line,
        querySelectorAll: (selector) => (selector === '[data-action]' ? buttons : []),
        querySelector: (selector) => (selector === '[data-refused]' ? line : null),
    };
}

test('disarm / rearm : seuls les boutons allumés s\'éteignent puis se rallument, s\'ils sont encore peints', () => {
    const lit = { disabled: false, isConnected: true };
    const off = { disabled: true, isConnected: true };
    const gone = { disabled: false, isConnected: false };
    const kept = disarm(fakeRoot([lit, off, gone]));
    assert.deepEqual([lit.disabled, off.disabled, gone.disabled], [true, true, true]);
    rearm(kept);
    assert.equal(lit.disabled, false);
    assert.equal(off.disabled, true, 'un bouton que le serveur servait éteint le reste');
    assert.equal(gone.disabled, true, 'un bouton repeint entre-temps n\'est pas touché');
});

test('sayUnreached : la ligne du refus, marquée, montrée', () => {
    const root = fakeRoot([]);
    sayUnreached(root, T, true);
    assert.equal(root.line.hidden, false);
    assert.equal(root.line.dataset.unreached, 'true');
    assert.match(root.line.innerHTML, /data-resume/);
    assert.equal(root.line.attrs.role, 'alert', 'aucune bulle ne dit la panne : la ligne est annoncée');
});

test('E9/5.22 — un refus annoncé une fois : la ligne se tait quand la bulle du kit le dit', () => {
    assert.equal(lineRole(true), null);
    assert.equal(lineRole(false), 'alert');
    const root = fakeRoot([]);
    root.line.attrs.role = 'alert';
    root.line.dataset.unreached = 'true';
    sayLine(root, 'Refusé <span class="pf-rule">8.1</span>', { bubbled: true });
    assert.equal(root.line.hidden, false, 'la ligne reste montrée jusqu\'au prochain envoi');
    assert.equal(root.line.attrs.role, undefined, 'la bulle annonce, la ligne ne redit rien');
    assert.equal(root.line.dataset.unreached, undefined);
    sayLine(root, 'Refusé', { bubbled: false });
    assert.equal(root.line.attrs.role, 'alert', 'sans bulle, la ligne est seule à le dire');
});

const DOWN = { success: false, error: { code: 'ENGINE_UNAVAILABLE', message: 'Démarrez <engine>.' } };
const FAILED = { success: false, error: { code: 'ENGINE_FAILED', message: 'invalid_state' } };

test('E12/5.1 — le moteur qui ne sert pas : un 502 ou un 503 à son code, et rien d\'autre', () => {
    assert.equal(engineDown(503, DOWN), true);
    assert.equal(engineDown(502, FAILED), true);
    assert.equal(engineDown(503, null), false, 'un 503 du serveur lui-même, sans enveloppe');
    assert.equal(engineDown(422, { error: { code: 'not_offered' } }), false);
    assert.equal(readAnswer(503, DOWN).engine, true);
    assert.equal('engine' in readAnswer(422, { error: { code: 'not_offered', message: 'non' } }), false);
});

test('E12/5.1 — le lecteur s\'arrête sur un moteur qui ne sert pas, rend son message et ne redemande rien', async () => {
    const start = at(FIXTURE.steps['answer:0:go_first']);
    let calls = 0;
    const reader = stepReader({ url: '/api/sessions/7/advance', show: async () => assert.fail('rien n\'est peint'),
        fetchImpl: async () => {
            calls += 1;

            return { status: 502, json: async () => FAILED };
        } });
    assert.deepEqual(await reader.run(start), { model: start, engine: 'invalid_state', steps: 0 });
    assert.equal(calls, 1);
});

test('E12/5.1 — la ligne : le texte du gabarit, le message servi échappé, « Reprendre »', () => {
    assert.equal(engineHtml(T, 'Démarrez <engine>.'), 'Le moteur n&#39;a pas servi. Démarrez &lt;engine&gt;.'
        + ' <button type="button" class="cp-board-resume" data-resume>Reprendre</button>');
    const root = fakeRoot([]);
    sayEngine(root, T, 'x');
    assert.equal(root.line.hidden, false);
    assert.equal(root.line.dataset.unreached, 'true');
    assert.equal(root.line.attrs.role, 'alert');
});
