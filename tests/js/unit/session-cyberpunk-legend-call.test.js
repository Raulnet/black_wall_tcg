/*
 * Le bouton « Call a Legend » du menu d'une Legend face cachée (cyberpunk E9/5.6.1, ADR 0839), éprouvé sans navigateur
 * sur la projection que `/state` sert au point `main-phase` de `cyberpunk-turn`
 * (`fixtures/cyberpunk-projections.json`), `legendCall` posé comme le serveur le sert (la fixture précède la clef).
 *
 * On éprouve que le menu du dos d'une Legend du siège qui regarde porte TOUJOURS le bouton : l'entrée de l'offre quand
 * l'appel est offert, une entrée éteinte avec le libellé, le prix et la raison servis sinon ; que le dos adverse, une
 * page qui ne joue pas, une partie finie et une projection sans `legendCall` n'en ont pas ; que rien n'y est composé.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { BARRED_CALL, menuOf } from '../../../public/js/session-cyberpunk/board-menu.js';
import { actIconHtml } from '../../../public/js/session-cyberpunk/board-acts.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const ENTRY = FIXTURE.points['cyberpunk-turn/main-phase'];
const CTX = { cards: {}, t: { 'menu.info': 'Info', 'card.facedown': 'Carte cachée' } };
const OFFERED = { label: 'Call a Legend', cost: 1, reason: null };
const CALLED = { label: 'Call a Legend', cost: 1,
    reason: { cause: 'called', rule: '11.14.2', text: 'une Legend a déjà été appelée ce tour' } };

/** La projection du point, `legendCall` posé, et sans offre d'appel quand `offered` est faux. */
function model(legendCall, offered = true) {
    const projection = { ...ENTRY.projection, legendCall,
        legalActions: ENTRY.projection.legalActions.filter((offer) => offered || offer.kind !== 'call_legend') };

    return readBoard({ sequence: ENTRY.sequence, projection });
}

const back = (key) => ({ kind: 'zone', key });

test('readBoard recopie `legendCall` tel que servi, `null` sans libellé', () => {
    assert.deepEqual(model(CALLED).legendCall, CALLED);
    assert.deepEqual(model(OFFERED).legendCall, OFFERED);
    assert.equal(model(undefined).legendCall, null);
    assert.equal(model({ cost: 1 }).legendCall, null);
});

test('offert : l’entrée de l’offre qui désigne ce dos, son prix servi, marquée du geste « call »', () => {
    const menu = menuOf(model(OFFERED), back('s0-legends-01'), CTX);
    assert.deepEqual(menu.actions, [{ key: 'call_legend:s0-legends-01', label: 'Call a Legend', cost: 1, ok: true,
        rule: '11.14.2.1', gesture: 'call' }]);
});

test('non offert : l’entrée éteinte, son libellé, son prix et sa raison servis, sur chacun des trois dos', () => {
    for (const place of ['s0-legends-00', 's0-legends-01', 's0-legends-02']) {
        assert.deepEqual(menuOf(model(CALLED, false), back(place), CTX).actions, [{ key: BARRED_CALL,
            label: 'Call a Legend', cost: 1, ok: 'une Legend a déjà été appelée ce tour', rule: '11.14.2',
            gesture: 'call' }]);
    }
});

test('le dos adverse, une page qui ne joue pas, une partie finie, sans `legendCall` : aucun bouton', () => {
    assert.deepEqual(menuOf(model(CALLED, false), back('s1-legends-00'), CTX).actions, []);
    assert.deepEqual(menuOf(model(CALLED, false), back('s0-legends-00'), CTX, false).actions, []);
    assert.deepEqual(menuOf({ ...model(CALLED, false), result: { winner: 1 } }, back('s0-legends-00'), CTX).actions,
        []);
    assert.deepEqual(menuOf(model(null, false), back('s0-legends-00'), CTX).actions, []);
    assert.equal(menuOf(model(CALLED, false), back('s1-gig'), CTX).actions.some((one) => one.key === BARRED_CALL),
        false, 'une autre zone');
});

test('une demande posée à l’autre siège : l’appel éteint reste, la raison est celle du serveur', () => {
    const pending = { label: 'Call a Legend', cost: 1,
        reason: { cause: 'pending', rule: '10.11.1', text: 'une demande est en cours' } };
    const theirs = { ...model(pending, false), awaiting: { ...ENTRY.projection.awaiting, seat: 1 } };
    const [entry] = menuOf(theirs, back('s0-legends-02'), CTX).actions;
    assert.equal(entry.key, BARRED_CALL);
    assert.equal(entry.ok, 'une demande est en cours');
});

test('le symbole du geste est celui du bouton de VOS GESTES ; un nom inconnu n’en a pas', () => {
    assert.match(actIconHtml('call'), /^<svg aria-hidden="true"[^>]*><rect x="5" y="3" width="14" height="18"/);
    assert.equal(actIconHtml('nope'), '');
});
