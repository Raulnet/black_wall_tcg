/*
 * Le lecteur de pas (cyberpunk E9/5.2) : la boucle de `board-advance.js`, éprouvée sans navigateur — un faux `fetch`
 * qui rend des réponses de `/advance` bâties sur les projections que `/state` sert au compte `player`
 * (`fixtures/cyberpunk-projections.json` : les rangs que la copie de `first-or-second` atteint par les routes), et un
 * faux jeton de pas.
 *
 * On éprouve que le lecteur demande un pas tant qu'aucune demande n'est posée au siège qui regarde, au rang peint et
 * sous la forme `{seq}` seule ; qu'il peint chaque pas sous un jeton ouvert puis refermé, le suivant n'étant demandé
 * qu'une fois le précédent peint ; qu'il s'arrête sur une demande au siège, une partie finie, un refus (son message
 * tel quel) et un rang rendu deux fois sans demande ni fin ; et qu'il ne lit jamais `/state`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { mayAdvance, readAdvance, stepReader } from '../../../public/js/session-cyberpunk/board-advance.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));

const at = (entry) => readBoard({ sequence: entry.sequence, projection: entry.projection });
const point = (name) => at(FIXTURE.points[name]);
const URL_ = '/api/sessions/7/advance';

/** Une réponse de `/advance` : le pas (non nul) et la projection de l'état qu'il a écrit. */
const stepped = (projection, step = { kind: 'imposed' }) => ({ status: 200, body: { success: true,
    data: { step, projection } } });

/** Un faux `fetch` qui rend les réponses dans l'ordre et garde chaque requête. */
function fakeFetch(answers) {
    const calls = [];
    const impl = async (url, init) => {
        calls.push({ url, method: init?.method, body: init?.body });
        const answer = answers.shift();
        assert.ok(answer, `une requête de trop : ${url}`);

        return { status: answer.status, json: async () => answer.body };
    };

    return { impl, calls };
}

/** Une projection de fixture dont on change le rang, la demande ou le résultat. */
function projection(name, patch = {}) {
    const entry = FIXTURE.points[name] ?? FIXTURE.steps[name];
    const copy = structuredClone(entry.projection);
    copy.sequence = patch.sequence ?? copy.sequence;
    if ('awaiting' in patch) {
        copy.awaiting = patch.awaiting;
    }
    if ('result' in patch) {
        copy.state.result = patch.result;
    }

    return copy;
}

function fakeToken() {
    const log = [];

    return { log, token: () => ({ skip: () => log.push('skip'), end: () => log.push('end') }) };
}

test('mayAdvance : une demande au siège qui regarde arrête, une demande à l\'autre siège et aucune demande avancent', () => {
    assert.equal(mayAdvance(point('cyberpunk-setup/first-or-second')), false, 'la question est au siège 0');
    assert.equal(mayAdvance(point('cyberpunk-setup/first-turn')), true, 'aucune demande');
    assert.equal(mayAdvance(point('cyberpunk-turn/end-of-turn')), true, 'aucune demande');
    assert.equal(mayAdvance(at(FIXTURE.steps['answer:0:keep_hand'])), true, 'le mulligan du CPU se résout par un pas');
    assert.equal(mayAdvance(point('cyberpunk-turn/game-over')), false, 'la partie est finie');
    assert.equal(mayAdvance({ ...point('cyberpunk-setup/first-turn'), viewer: null }), false, 'sans siège, rien');
});

test('readAdvance : la projection d\'après, ou le refus avec le message du serveur tel quel', () => {
    const ok = readAdvance(200, stepped(projection('shuffle_and_draw')).body);
    assert.equal(ok.ok, true);
    assert.equal(ok.stepped, true);
    assert.equal(ok.model.step.step, 'shuffle_and_draw');
    const idle = readAdvance(200, { success: true, data: { step: null, projection: projection('shuffle_and_draw') } });
    assert.equal(idle.stepped, false);
    assert.deepEqual(readAdvance(409, { success: false, error: { code: 'STALE_SEQUENCE',
        message: 'This game is at sequence 4, not 3.' } }), { ok: false, message: 'This game is at sequence 4, not 3.' });
    assert.deepEqual(readAdvance(500, null), { ok: false, message: 'HTTP 500' });
});

test('le lecteur avance un pas à la fois, au rang peint, jusqu\'à la demande posée au siège qui regarde', async () => {
    const start = at(FIXTURE.steps['answer:0:go_first']);
    const { impl, calls } = fakeFetch([stepped(projection('shuffle_and_draw'))]);
    const shown = [];
    const { log, token } = fakeToken();
    const reader = stepReader({ url: URL_, fetchImpl: impl, token, show: async (model) => {
        log.push(`show:${model.sequence}`);
        shown.push(model);
    } });
    const issue = await reader.run(start);

    assert.deepEqual(calls, [{ url: URL_, method: 'POST', body: JSON.stringify({ seq: start.sequence }) }]);
    assert.equal(shown.length, 1);
    assert.equal(issue.model.awaiting.kind, 'mulligan', 'arrêté sur la question du siège 0');
    assert.equal(issue.steps, 1);
    assert.equal(issue.error, undefined);
    assert.deepEqual(log, [`show:${shown[0].sequence}`, 'end'], 'chaque pas sous son jeton, refermé après son geste');
    assert.ok(calls.every((call) => !call.url.includes('/state')), 'aucune lecture de /state');
});

test('le pas suivant n\'est demandé qu\'une fois le précédent peint, et chacun au rang que le précédent a rendu', async () => {
    const start = at(FIXTURE.steps['answer:0:keep_hand']);
    const cpu = projection('answer:1:keep_hand');
    const spend = projection('spend_legends');
    const begin = projection('begin_first_turn', { awaiting: { seat: 0, kind: 'roll_in', label: 'Roll in' } });
    const { impl, calls } = fakeFetch([stepped(cpu), stepped(spend), stepped(begin)]);
    let painting = false;
    const reader = stepReader({ url: URL_, fetchImpl: impl, show: async () => {
        assert.equal(painting, false, 'deux pas peints à la fois');
        painting = true;
        await new Promise((resolve) => { setTimeout(resolve, 2); });
        painting = false;
    } });
    const issue = await reader.run(start);

    assert.deepEqual(calls.map((call) => JSON.parse(call.body).seq), [start.sequence, cpu.sequence, spend.sequence]);
    assert.equal(issue.steps, 3);
    assert.equal(issue.model.awaiting.kind, 'roll_in');
});

test('une partie finie arrête le lecteur, sans demander de pas', async () => {
    const { impl, calls } = fakeFetch([]);
    const issue = await stepReader({ url: URL_, fetchImpl: impl, show: async () => {} })
        .run(point('cyberpunk-turn/game-over'));
    assert.deepEqual(calls, []);
    assert.equal(issue.steps, 0);
});

test('un refus arrête le lecteur, son message tel que le serveur l\'a écrit, rien n\'est peint', async () => {
    const start = point('cyberpunk-setup/first-turn');
    const message = 'This game is at sequence 9, not 7.';
    const { impl } = fakeFetch([{ status: 409, body: { success: false, error: { code: 'STALE_SEQUENCE', message } } }]);
    let shown = 0;
    const issue = await stepReader({ url: URL_, fetchImpl: impl, show: async () => { shown += 1; } }).run(start);
    assert.equal(issue.error, message);
    assert.equal(issue.model, start);
    assert.equal(shown, 0);
});

test('le garde-fou : le même rang rendu sans demande ni fin arrête le lecteur, sans boucler', async () => {
    const start = point('cyberpunk-setup/first-turn');
    const same = projection('cyberpunk-setup/first-turn', { sequence: start.sequence });
    const { impl, calls } = fakeFetch([stepped(same), stepped(same)]);
    const issue = await stepReader({ url: URL_, fetchImpl: impl, show: async () => {} }).run(start);
    assert.equal(issue.stalled, true);
    assert.equal(calls.length, 1, 'une seule requête : le lecteur ne redemande pas');
});

test('step: null arrête le lecteur sur la demande que la projection pose ; sans demande ni fin, c\'est un blocage', async () => {
    const start = point('cyberpunk-setup/first-turn');
    const asked = projection('cyberpunk-setup/first-turn', { sequence: start.sequence,
        awaiting: { seat: 0, kind: 'roll_in' } });
    const idle = (p) => ({ status: 200, body: { success: true, data: { step: null, projection: p } } });
    const quiet = await stepReader({ url: URL_, fetchImpl: fakeFetch([idle(asked)]).impl, show: async () => {} })
        .run(start);
    assert.equal(quiet.stalled, undefined);
    assert.equal(quiet.model.awaiting.kind, 'roll_in');

    const blocked = await stepReader({ url: URL_, show: async () => {},
        fetchImpl: fakeFetch([idle(projection('cyberpunk-setup/first-turn'))]).impl }).run(start);
    assert.equal(blocked.stalled, true);
});

test('skip() fait filer le geste du pas en cours, et rien hors d\'un pas', async () => {
    const start = at(FIXTURE.steps['answer:0:go_first']);
    const { log, token } = fakeToken();
    const reader = stepReader({ url: URL_, token, fetchImpl: fakeFetch([stepped(projection('shuffle_and_draw'))]).impl,
        show: async () => {
            assert.equal(reader.busy(), true);
            reader.skip();
        } });
    reader.skip();
    assert.equal(reader.busy(), false);
    await reader.run(start);
    assert.deepEqual(log, ['skip', 'end']);
    assert.equal(reader.busy(), false);
});

test('sans couche d\'animation, le jeton est muet et le pas se peint quand même', async () => {
    let shown = 0;
    const reader = stepReader({ url: URL_, token: () => null, show: async () => { shown += 1; },
        fetchImpl: fakeFetch([stepped(projection('shuffle_and_draw'))]).impl });
    await reader.run(at(FIXTURE.steps['answer:0:go_first']));
    assert.equal(shown, 1);
});
