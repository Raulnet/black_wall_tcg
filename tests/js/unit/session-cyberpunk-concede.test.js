/*
 * La concession (cyberpunk E9/5.16) : le bouton « Abandonner », sa fenêtre de confirmation, l'envoi, et le lecteur de
 * pas retenu pendant que la fenêtre est ouverte — éprouvés sans navigateur, sur les projections que `/state` sert au
 * compte `player` (`fixtures/cyberpunk-projections.json`) et un faux `fetch`.
 *
 * On éprouve que le bouton n'est offert qu'en direct, au siège qui joue, tant que la partie n'est pas finie — pendant
 * la mise en place comme pendant une demande posée à l'autre siège (la route juge, l'écran ne filtre pas) ; que la
 * fenêtre est un dialogue dont « Annuler » vient d'abord ; que l'envoi part sans corps ni `seq` et que ses trois
 * issues (acceptée, refus servi avec sa règle, sans réponse) se lisent comme celles de `/action` ; que le focus reste
 * dans la fenêtre ; et que le lecteur retenu ne demande pas de pas, puis reprend, ou s'arrête sur `halted`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { concedeDialogHtml, concedeOffered, concedeToolHtml, sendConcession, trapTarget }
    from '../../../public/js/session-cyberpunk/board-concede.js';
import { UNREACHED, refusalHtml } from '../../../public/js/session-cyberpunk/board-act.js';
import { stepReader } from '../../../public/js/session-cyberpunk/board-advance.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const at = (entry) => readBoard({ sequence: entry.sequence, projection: entry.projection });
const point = (name) => at(FIXTURE.points[name]);
const T = {
    'concede.tool': 'Abandonner <la partie>',
    'concede.title': 'Abandonner ?',
    'concede.sub': 'L\'adversaire gagne.',
    'concede.cancel': 'Annuler',
    'concede.confirm': 'Abandonner',
};
const URL_ = '/api/sessions/7/concede';

/** Un faux `fetch` qui rend une réponse et garde la requête. */
function fakeFetch(status, body) {
    const calls = [];
    const impl = async (url, init) => {
        calls.push({ url, init });

        return { status, json: async () => body };
    };

    return { impl, calls };
}

test('concedeOffered : en direct, au siège qui joue, tant que la partie n\'est pas finie', () => {
    for (const name of ['cyberpunk-setup/first-or-second', 'cyberpunk-setup/mulligan', 'cyberpunk-turn/main-phase',
        'cyberpunk-turn/react', 'cyberpunk-turn/seven-gigs', 'cyberpunk-overtime/overtime-steal']) {
        assert.equal(concedeOffered(point(name), true), true, name);
    }
    assert.equal(concedeOffered(point('cyberpunk-turn/main-phase'), false), false, 'une lecture d\'un rang passé');
    assert.equal(concedeOffered(point('cyberpunk-turn/game-over'), true), false, 'une partie finie');
    assert.equal(concedeOffered(point('cyberpunk-overtime/overtime-won'), true), false, 'une partie finie en overtime');
    const seatless = readBoard({ sequence: 3, projection: { ...FIXTURE.points['cyberpunk-turn/main-phase'].projection,
        viewer: null } });
    assert.equal(concedeOffered(seatless, true), false, 'sans siège qui regarde');
    assert.equal(concedeOffered(null, true), false);
});

test('concedeToolHtml : le bouton d\'outil, son libellé du gabarit échappé, ou rien', () => {
    const html = concedeToolHtml(point('cyberpunk-turn/main-phase'), { t: T, live: true });
    assert.match(html, /^<button type="button" class="cp-bd__tool cp-concede-tool"/);
    assert.match(html, /aria-label="Abandonner &lt;la partie&gt;"/);
    assert.match(html, /aria-haspopup="dialog" data-concede>/);
    assert.doesNotMatch(html, /disabled|data-action/);
    assert.equal(concedeToolHtml(point('cyberpunk-turn/game-over'), { t: T, live: true }), '');
    assert.equal(concedeToolHtml(point('cyberpunk-turn/main-phase'), { t: T, live: false }), '');
});

test('concedeDialogHtml : un dialogue modal, « Annuler » d\'abord, « Abandonner » en principal, aucune règle', () => {
    const html = concedeDialogHtml(T);
    assert.match(html, /role="dialog" aria-modal="true" aria-labelledby="cp-concede-title"/);
    assert.match(html, /<h2 id="cp-concede-title">Abandonner \?<\/h2>/);
    const cancel = html.indexOf('data-concede-cancel');
    const confirm = html.indexOf('data-concede-confirm');
    assert.ok(cancel > 0 && confirm > cancel, '« Annuler » précède « Abandonner »');
    // E9/5.22 (ADR 0747) : le bouton qui confirme est rouge d'alerte.
    assert.match(html, /class="cp-btn cp-btn--primary cp-btn--alert" data-concede-confirm>Abandonner<\/button>/);
    assert.doesNotMatch(html, /data-action|cp-modal__rule/);
});

test('sendConcession : POST sans corps ni seq ; acceptée, la lecture de /action', async () => {
    const { impl, calls } = fakeFetch(200, { success: true, data: { sequence: 9 } });
    assert.deepEqual(await sendConcession(URL_, impl), { ok: true });
    assert.equal(calls.length, 1);
    assert.equal(calls[0].url, URL_);
    assert.equal(calls[0].init.method, 'POST');
    assert.equal(calls[0].init.body, undefined);
});

test('sendConcession : un refus servi garde son message, son code et sa règle (pendant la mise en place)', async () => {
    const message = 'The game has not begun: the first turn starts after the setup (8.2.1), seat 0 cannot concede yet.';
    const { impl } = fakeFetch(422, { success: false, error: { code: 'game_not_started', message, rule: '8.2.1' } });
    const answer = await sendConcession(URL_, impl);
    assert.deepEqual(answer, { ok: false, message, code: 'game_not_started', rule: '8.2.1' });
    assert.equal(refusalHtml(answer), `${message} <span class="pf-rule">8.2.1</span>`);
});

test('sendConcession : une partie finie, un siège non joueur, tels que servis', async () => {
    const over = await sendConcession(URL_, fakeFetch(422, { success: false, error: { code: 'game_over',
        message: 'The game is over (concession, seat 1 won): seat 0 has nothing to concede (1.16).', rule: '1.16' } })
        .impl);
    assert.equal(over.code, 'game_over');
    assert.equal(over.rule, '1.16');
    const seatless = await sendConcession(URL_, fakeFetch(403, { success: false, error: { code: 'NOT_A_PLAYER',
        message: 'You hold no seat in this game.' } }).impl);
    assert.deepEqual(seatless, { ok: false, message: 'You hold no seat in this game.', code: 'NOT_A_PLAYER',
        rule: null });
    assert.equal(refusalHtml(seatless), 'You hold no seat in this game.');
    const unreadable = await sendConcession(URL_, async () => ({ status: 502, json: async () => {
        throw new SyntaxError('html');
    } }));
    assert.equal(unreadable.message, 'HTTP 502');
});

test('sendConcession : sans réponse, l\'issue UNREACHED de la 5.20', async () => {
    const answer = await sendConcession(URL_, async () => {
        throw new TypeError('Failed to fetch');
    });
    assert.equal(answer, UNREACHED);
});

test('trapTarget : Tab et Maj + Tab bouclent sur les boutons de la fenêtre', () => {
    const [a, b] = [{ n: 'cancel' }, { n: 'confirm' }];
    assert.equal(trapTarget([a, b], a, false), b);
    assert.equal(trapTarget([a, b], b, false), a);
    assert.equal(trapTarget([a, b], a, true), b);
    assert.equal(trapTarget([a, b], b, true), a);
    assert.equal(trapTarget([a, b], { n: 'ailleurs' }, false), a);
    assert.equal(trapTarget([a, b], { n: 'ailleurs' }, true), b);
    assert.equal(trapTarget([], a, false), null);
});

/** Un lecteur sur un faux `/advance` qui rend des pas sans fin au rang suivant ; ses requêtes comptées. */
function endlessReader() {
    const start = point('cyberpunk-turn/seven-gigs');
    const projection = FIXTURE.points['cyberpunk-turn/seven-gigs'].projection;
    const calls = [];
    let sequence = start.sequence;
    const fetchImpl = async (url, init) => {
        calls.push(JSON.parse(init.body));
        sequence += 1;

        return { status: 200, json: async () => ({ success: true, data: { step: { kind: 'imposed' },
            projection: { ...projection, sequence } } }) };
    };
    const shown = [];
    const reader = stepReader({ url: '/api/sessions/7/advance', show: async (model) => { shown.push(model.sequence); },
        fetchImpl, limit: 50 });

    return { start, reader, calls, shown };
}

test('stepReader.hold : retenu, le lecteur ne demande pas de pas ; relâché, il reprend', async () => {
    const { start, reader, calls } = endlessReader();
    reader.hold();
    const running = reader.run(start);
    await new Promise((resolve) => { setTimeout(resolve, 20); });
    assert.equal(calls.length, 0, 'aucun pas demandé tant que la fenêtre est ouverte');
    reader.hold();
    reader.release(false);
    const issue = await running;
    assert.equal(issue.halted, undefined);
    assert.equal(issue.stalled, true, 'il a repris jusqu\'à sa borne');
    assert.equal(calls.length, 50);
});

test('stepReader.release(true) : la lecture en cours s\'arrête sur halted, sans autre pas', async () => {
    const { start, reader, calls, shown } = endlessReader();
    reader.hold();
    const running = reader.run(start);
    await new Promise((resolve) => { setTimeout(resolve, 20); });
    reader.release(true);
    const issue = await running;
    assert.equal(issue.halted, true);
    assert.equal(issue.model, start);
    assert.equal(issue.steps, 0);
    assert.deepEqual(calls, []);
    assert.deepEqual(shown, []);

    reader.release(false);
    const again = await reader.run(start);
    assert.equal(again.halted, undefined, 'relâché, une lecture suivante n\'est plus arrêtée');
    assert.equal(calls.length, 50);
});
