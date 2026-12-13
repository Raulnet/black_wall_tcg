/*
 * Le tour de l'adversaire (cyberpunk E9/5.21, ADR 0739, 0782, 0789) : les lectures pures de `board-pace.js` sur les
 * projections que `/state` sert au compte `player` (`fixtures/cyberpunk-projections.json`), et la tenue du lecteur de
 * pas (`board-advance.js`) — tenue sous le jeton du pas, coupée par `skip()`, absente quand `rest()` rend 0.
 *
 * On éprouve que la barre « L'adversaire joue » est peinte pendant le tour SERVI de l'adversaire et là seulement : ni
 * pendant le tour du joueur, ni pendant la mise en place, ni sur une partie finie, ni sur une lecture, ni quand une
 * demande est posée au siège qui regarde (la React Step du tour adverse prime) ; que son texte est celui du gabarit ;
 * et qu'un pas tient seulement s'il est du tour adverse et qu'aucun geste n'a été nommé.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { opponentTurnOf, opponentWaitHtml, restOf } from '../../../public/js/session-cyberpunk/board-pace.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { stepReader } from '../../../public/js/session-cyberpunk/board-advance.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));

const point = (name) => readBoard({ sequence: FIXTURE.points[name].sequence,
    projection: FIXTURE.points[name].projection });
const T = { 'ask.opponent_turn': "L'adversaire joue", 'ask.none': 'Rien.', 'ask.waiting': 'Attente · {label}' };

/** Le tour adverse servi : `overtime-begins` (tour 14, siège actif 1, aucune demande). */
const cpuTurn = () => point('cyberpunk-overtime/overtime-begins');

test('opponentTurnOf : le tour servi de l\'adversaire, sans demande au siège qui regarde', () => {
    const cpu = cpuTurn();
    assert.equal(cpu.activeSeat, 1);
    assert.equal(cpu.viewer, 0);
    assert.equal(opponentTurnOf(cpu), true);
    assert.equal(opponentTurnOf({ ...cpu, awaiting: { seat: 1, kind: 'main_phase', label: 'Main Phase' } }), true,
        'une demande posée au CPU se résout par un pas : la barre reste');
});

test('opponentTurnOf : absente pendant le tour du joueur, la mise en place, une partie finie, une lecture', () => {
    assert.equal(opponentTurnOf(point('cyberpunk-turn/end-of-turn')), false, 'le tour du joueur');
    assert.equal(opponentTurnOf(point('cyberpunk-turn/main-phase')), false, 'le tour du joueur, sa demande');
    assert.equal(opponentTurnOf(point('cyberpunk-setup/mulligan')), false, 'la mise en place');
    assert.equal(opponentTurnOf({ ...point('cyberpunk-setup/mulligan'), activeSeat: 1,
        awaiting: { seat: 1, kind: 'mulligan', label: 'Mulligan' } }), false, 'sa propre barre d\'attente');
    assert.equal(opponentTurnOf({ ...cpuTurn(), result: { winner: 1, cause: 'gigs' } }), false, 'la partie finie');
    assert.equal(opponentTurnOf(cpuTurn(), false), false, 'une page ouverte à un rang passé');
    assert.equal(opponentTurnOf({ ...cpuTurn(), viewer: null }), false, 'sans siège');
    assert.equal(opponentTurnOf(null), false);
});

test('opponentTurnOf : la demande au joueur DANS le tour adverse prime (la React Step)', () => {
    const react = point('cyberpunk-turn/react');
    assert.equal(react.activeSeat, 1, 'le tour du CPU');
    assert.equal(react.awaiting.seat, 0, 'la demande au joueur');
    assert.equal(opponentTurnOf(react), false);
    const html = askHtml(react, T, null, {}, true);
    assert.doesNotMatch(html, /data-wait="opponent"/, 'la boîte de la React Step, sans la barre');
});

test('opponentWaitHtml : la barre du kit, son texte celui du gabarit ; la Demande la porte sans demande servie', () => {
    const html = opponentWaitHtml(cpuTurn(), T);
    assert.match(html, /^<div class="ca-wait" role="status" data-wait="opponent">/);
    assert.match(html, /<span class="ca-wait__t">L&#39;adversaire joue<\/span>/);
    assert.equal(opponentWaitHtml(point('cyberpunk-turn/end-of-turn'), T), '');
    assert.equal(opponentWaitHtml(cpuTurn(), T, false), '');
    const ask = askHtml(cpuTurn(), T, null, {}, true);
    assert.equal((ask.match(/class="ca-wait"/g) ?? []).length, 1, 'une seule barre');
    assert.match(ask, /data-wait="opponent"/);
    assert.doesNotMatch(askHtml(cpuTurn(), T, null, {}, false), /data-wait="opponent"/, 'une lecture');
});

test('restOf : un pas du tour adverse sans geste tient ; un geste dessiné ou le tour du joueur, non', () => {
    assert.equal(restOf(cpuTurn(), false), true);
    assert.equal(restOf(cpuTurn(), true), false, 'un geste nommé joue à 1,5 et ne tient pas en plus');
    assert.equal(restOf(point('cyberpunk-turn/end-of-turn'), false), false, 'le tour du joueur');
    assert.equal(restOf(point('cyberpunk-turn/react'), false), false, 'la demande au joueur');
    assert.equal(restOf(cpuTurn(), false, false), false, 'une lecture');
});

/** Deux réponses de `/advance` : un pas du CPU, puis la demande au siège qui regarde. */
function twoSteps() {
    const first = structuredClone(FIXTURE.points['cyberpunk-overtime/overtime-begins'].projection);
    const second = structuredClone(first);
    second.sequence = first.sequence + 1;
    second.awaiting = { seat: 0, kind: 'react', label: 'React Step' };
    const answers = [first, second].map((projection) => ({ status: 200,
        body: { success: true, data: { step: { kind: 'imposed' }, projection } } }));
    const impl = async () => {
        const answer = answers.shift();

        return { status: answer.status, json: async () => answer.body };
    };
    const start = readBoard({ projection: { ...first, sequence: first.sequence - 1 } });

    return { impl, start };
}

test('le lecteur tient un pas peint le temps que `rest()` rend, sous son jeton, puis demande le suivant', async () => {
    const { impl, start } = twoSteps();
    const log = [];
    const reader = stepReader({ url: '/a', fetchImpl: impl, show: async () => false,
        token: () => ({ skip: () => log.push('skip'), end: () => log.push('end') }),
        rest: (model, drawn) => { log.push(`rest:${model.awaiting?.kind ?? 'none'}:${drawn}`); return 30; } });
    const begin = Date.now();
    const issue = await reader.run(start);

    assert.equal(issue.steps, 2);
    assert.ok(Date.now() - begin >= 55, 'deux tenues de 30 ms');
    assert.deepEqual(log, ['rest:none:false', 'end', 'rest:react:false', 'end']);
});

test('skip() coupe la tenue en cours ; `rest()` à 0 ne tient rien', async () => {
    const { impl, start } = twoSteps();
    let reader = null;
    reader = stepReader({ url: '/a', fetchImpl: impl, show: async () => false,
        rest: () => 5000 });
    const run = reader.run(start);
    const begin = Date.now();
    for (let i = 0; i < 2; i += 1) {
        await new Promise((resolve) => { setTimeout(resolve, 20); });
        assert.equal(reader.busy(), true, 'la tenue se joue sous le jeton du pas');
        reader.skip();
    }
    const issue = await run;
    assert.equal(issue.steps, 2);
    assert.ok(Date.now() - begin < 1000, 'les deux tenues coupées');

    const again = twoSteps();
    let shown = 0;
    const none = await stepReader({ url: '/a', fetchImpl: again.impl, show: async () => { shown += 1; return false; },
        rest: () => 0 }).run(again.start);
    assert.equal(none.steps, 2);
    assert.equal(shown, 2);
});
