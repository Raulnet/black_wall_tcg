/*
 * Les touches du plateau et leur liste (one-piece E6/4.28) : le registre des touches déclarées, la liste de l'outil
 * « ? » qui s'en construit, aucun conflit, et le parcours des cartes offertes. Le DOM (`board-keys-gesture.js`) est
 * tenu par l'e2e `session-onepiece-keys.spec.js`.
 */

import test, { describe } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { GROUPS, KEYS, MOMENTS, WINDOWS, browseStep, conflicts, keysHtml, nextOffered, opensKeys } from
    '../../../public/js/session-onepiece/board-keys.js';
import { boardText } from '../../../public/js/session-onepiece/board-text.js';
import { togglesHands } from '../../../public/js/session-onepiece/board-hands.js';
import { isDetailKey } from '../../../public/js/session-onepiece/board-detail.js';
import { opensRewind } from '../../../public/js/session-onepiece/board-rewind-gesture.js';

function messages(locale) {
    const file = new URL(`../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_board+intl-icu.${locale}`
        + '.yaml', import.meta.url);
    const out = {};
    for (const line of readFileSync(file, 'utf8').split('\n')) {
        const match = line.match(/^([a-z_.]+): "(.*)"$/);
        if (match) {
            out[match[1]] = match[2].replace(/\\(["\\])/g, '$1');
        }
    }

    return out;
}

const EN = boardText(messages('en'));
const FR = boardText(messages('fr'));

/** La liste rendue relue : `[groupe, [[touche affichée, libellé], …]]` dans l'ordre. */
function readList(html) {
    const out = [];
    const re = /<p class="op-keys__group">([^<]*)<\/p>|<div class="op-keys__row" data-key-id="([^"]*)"><dt><kbd>(.*?)<\/kbd><\/dt><dd>(.*?)<\/dd><\/div>/g;
    for (const match of html.matchAll(re)) {
        if (match[1] !== undefined) {
            out.push([match[1], []]);
        } else {
            out.at(-1)[1].push([match[2], match[3], match[4]]);
        }
    }

    return out;
}

const key = (k, more = {}) => ({ key: k, altKey: false, ctrlKey: false, metaKey: false, shiftKey: false,
    repeat: false, defaultPrevented: false, target: { tagName: 'DIV' }, ...more });

describe('le registre des touches', () => {
    test('chaque déclaration a ses champs, un groupe et des moments du vocabulaire fermé', () => {
        const ids = KEYS.map((entry) => entry.id);
        assert.equal(new Set(ids).size, ids.length, 'un identifiant par déclaration');
        for (const entry of KEYS) {
            assert.ok(GROUPS.includes(entry.group), entry.id);
            assert.ok(entry.keys.length > 0, entry.id);
            assert.ok(entry.moments.length > 0, entry.id);
            entry.moments.forEach((moment) => assert.ok(MOMENTS.includes(moment), `${entry.id}: ${moment}`));
            entry.keys.forEach((one) => assert.equal(one, one.toLowerCase(), `${entry.id}: ${one}`));
        }
    });

    test('aucune touche déclarée deux fois pour le même moment', () => {
        assert.deepEqual(conflicts(), []);
    });

    test('le garde des conflits mord : la même touche au même moment, ou au plateau et dans une demande', () => {
        const a = { id: 'a', keys: ['x'], moments: ['main'] };
        assert.deepEqual(conflicts([a, { id: 'b', keys: ['x'], moments: ['main'] }]),
            [{ key: 'x', moment: 'main', ids: ['a', 'b'] }]);
        assert.deepEqual(conflicts([a, { id: 'b', keys: ['x'], moments: ['board'] }]),
            [{ key: 'x', moment: 'main', ids: ['a', 'b'] }]);
        // Une fenêtre tient le clavier : la touche du plateau n'y est pas entendue (`R` reprendre, `R` repiocher).
        assert.deepEqual(conflicts([{ id: 'c', keys: ['x'], moments: ['mulligan'] },
            { id: 'b', keys: ['x'], moments: ['board'] }]), []);
        assert.deepEqual(conflicts([a, { id: 'b', keys: ['y'], moments: ['main'] }]), []);
        WINDOWS.forEach((one) => assert.ok(MOMENTS.includes(one)));
    });

    test('les huit lignes de l\'épreuve y sont, dans ses groupes : Espace, C, Échap, Entrée, I, Tab / flèches, ?, R', () => {
        const group = (id) => KEYS.find((entry) => entry.id === id)?.group;
        assert.deepEqual(['hands', 'counter', 'cancel', 'confirm', 'details', 'browse', 'list', 'rewind'].map(group),
            ['game', 'game', 'game', 'game', 'reading', 'reading', 'tools', 'tools']);
    });

    test('une touche déclarée est celle que son gestionnaire entend', () => {
        const of = (id) => KEYS.find((entry) => entry.id === id).keys;
        assert.deepEqual(of('hands'), ['space']);
        assert.ok(togglesHands({ code: 'Space', target: { tagName: 'DIV' } }));
        assert.ok(of('details').every((one) => isDetailKey(key(one.toUpperCase()))));
        assert.ok(of('rewind').every((one) => opensRewind(key(one))));
        assert.ok(of('list').every((one) => opensKeys(key(one, { shiftKey: true }))));
        assert.deepEqual(of('end_turn'), [EN.text('ask.key_end_turn').toLowerCase()]);
        assert.deepEqual(of('end_turn'), [FR.text('ask.key_end_turn').toLowerCase()]);
        assert.deepEqual(of('counter'), ['c']);
        assert.deepEqual(of('cancel'), ['escape']);
        assert.deepEqual(of('confirm'), ['enter']);
    });
});

describe('la liste de l\'outil « ? »', () => {
    for (const [locale, t] of [['en', EN], ['fr', FR]]) {
        test(`la liste rendue égale le registre (${locale}) : ses groupes dans l'ordre, une ligne par déclaration`, () => {
            const list = readList(keysHtml(t));
            assert.deepEqual(list.map(([title]) => title), GROUPS.map((group) => t.html(`keys.group_${group}`)));
            assert.deepEqual(list.flatMap(([, rows]) => rows),
                GROUPS.flatMap((group) => KEYS.filter((entry) => entry.group === group)
                    .map((entry) => [entry.id, t.html(entry.shown), t.html(entry.label)])));
        });
    }

    test('les lignes de l\'épreuve, mot pour mot en français', () => {
        const rows = Object.fromEntries(readList(keysHtml(FR)).flatMap(([, list]) => list)
            .map(([id, shown, label]) => [id, `${shown} — ${label}`]));
        assert.deepEqual(['hands', 'counter', 'cancel', 'confirm', 'details', 'browse', 'list', 'rewind']
            .map((id) => rows[id]), [
            'Espace — Afficher / masquer les mains',
            'C — Jouer un Contre (quand il est demandé)',
            'Échap — Ne pas contrer · annuler la carte en attente',
            'Entrée — Confirmer la cible choisie',
            'I — Détail de la carte survolée, dans le panneau',
            'Tab / flèches — Parcourir les cartes jouables',
            '? — Cette liste',
            'R — Reprendre au début d&#39;un tour',
        ]);
    });

    test('un geste ajouté au registre y apparaît sans autre travail', () => {
        const added = [...KEYS, { id: 'extra', keys: ['z'], shown: 'keys.key_list', label: 'keys.list', group: 'tools',
            moments: ['board'] }];
        const tools = readList(keysHtml(EN, added)).find(([title]) => title === EN.html('keys.group_tools'))[1];
        assert.deepEqual(tools.at(-1), ['extra', '?', 'This list']);
    });
});

describe('parcourir les cartes jouables', () => {
    test('Tab avance, Maj + Tab recule, les flèches aussi ; Alt + flèche (ranger) et les autres touches non', () => {
        assert.equal(browseStep(key('Tab')), 1);
        assert.equal(browseStep(key('Tab', { shiftKey: true })), -1);
        assert.equal(browseStep(key('ArrowRight')), 1);
        assert.equal(browseStep(key('ArrowDown')), 1);
        assert.equal(browseStep(key('ArrowLeft')), -1);
        assert.equal(browseStep(key('ArrowUp')), -1);
        assert.equal(browseStep(key('ArrowLeft', { altKey: true })), 0);
        assert.equal(browseStep(key('ArrowLeft', { shiftKey: true })), 0);
        assert.equal(browseStep(key('Enter')), 0);
    });

    test('la carte suivante : les flèches bouclent, Tab rend la main au navigateur au bout', () => {
        const cards = ['a', 'b', 'c'];
        assert.equal(nextOffered(cards, 'a', 1, true), 'b');
        assert.equal(nextOffered(cards, 'c', 1, true), 'a');
        assert.equal(nextOffered(cards, 'a', -1, true), 'c');
        assert.equal(nextOffered(cards, 'c', 1, false), null);
        assert.equal(nextOffered(cards, 'b', -1, false), 'a');
        assert.equal(nextOffered(cards, 'x', 1, true), null, 'une carte que l\'offre ne nomme pas ne se parcourt pas');
    });

    test('la touche « ? » ouvre la liste, hors d\'un champ et sans Ctrl', () => {
        assert.ok(opensKeys(key('?', { shiftKey: true })));
        assert.ok(!opensKeys(key('?', { ctrlKey: true })));
        assert.ok(!opensKeys(key('?', { target: { tagName: 'INPUT' } })));
        assert.ok(!opensKeys(key('/')));
    });
});
