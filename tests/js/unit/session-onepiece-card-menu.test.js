/*
 * Le menu contextuel d'une carte et son détail en fenêtre (one-piece E6/4.37, ADR 0461) : une carte de face a ses
 * entrées, une carte de dos aucune ; la fenêtre montre le détail de la E6/4.33, son en-tête de panneau en moins ; les
 * touches du menu. Les gestes sont tenus par l'e2e `session-onepiece-card-menu.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { isMenuKey, menuEntries, menuHtml, menuKey } from '../../../public/js/session-onepiece/board-card-menu.js';
import { detailBlocksHtml, detailHtml } from '../../../public/js/session-onepiece/board-detail.js';
import { boardText } from '../../../public/js/session-onepiece/board-text.js';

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
const CATALOGUE = {
    'OP17-009': { name: 'Haruta', image: null, category: 'personnage', cost: 3, power: 4000, counter: 1000,
        life: null, text: '[On Play] K.O. up to 1 of your opponent\'s Characters with 2000 base power or less.' },
};

test('une carte de face a l’entrée « Details » ; une carte de dos, ou un numéro inconnu, aucune', () => {
    assert.deepEqual(menuEntries('OP17-009', CATALOGUE), [{ key: 'details' }]);
    assert.deepEqual(menuEntries(null, CATALOGUE), []);
    assert.deepEqual(menuEntries(undefined, CATALOGUE), []);
    assert.deepEqual(menuEntries('', CATALOGUE), []);
    assert.deepEqual(menuEntries('OP99-999', CATALOGUE), []);
    assert.deepEqual(menuEntries('OP17-009', {}), []);
});

test('le menu : une feuille du thème, une entrée par bouton, dans la langue de la page', () => {
    const en = menuHtml(menuEntries('OP17-009', CATALOGUE), EN);
    assert.match(en, /^<div class="op-modal op-menu" role="menu" tabindex="-1" aria-label="Card actions" data-card-menu>/);
    assert.match(en, /<button type="button" class="op-btn op-btn--ghost" role="menuitem" tabindex="-1" data-menu-entry="details">Details<\/button><\/div>$/);
    assert.match(menuHtml([{ key: 'details' }], FR), /aria-label="Actions de la carte".+>Détails<\/button>/);
});

test('la fenêtre montre le détail de la 4.33, sans l’en-tête « In play · hover » du panneau', () => {
    const blocks = detailBlocksHtml('OP17-009', CATALOGUE, EN);
    const panel = detailHtml('OP17-009', CATALOGUE, EN);

    assert.ok(panel.endsWith(blocks));
    assert.doesNotMatch(blocks, /op-side__head/);
    assert.match(blocks, /^<div class="op-side__card" data-card-detail>/);
    assert.match(blocks, /<strong>Haruta<\/strong><span>OP17-009<\/span>/);
    assert.equal(detailBlocksHtml(null, CATALOGUE, EN), null);
    assert.equal(detailBlocksHtml('OP99-999', CATALOGUE, EN), null);
});

test('les touches du menu : les flèches tournent, Début et Fin, Échap ferme, le reste garde son effet', () => {
    assert.equal(menuKey('ArrowDown', -1, 3), 0);
    assert.equal(menuKey('ArrowDown', 2, 3), 0);
    assert.equal(menuKey('ArrowUp', 0, 3), 2);
    assert.equal(menuKey('Home', 2, 3), 0);
    assert.equal(menuKey('End', 0, 3), 2);
    assert.equal(menuKey('Escape', 0, 1), 'close');
    assert.equal(menuKey('Enter', 0, 1), null);
    assert.equal(menuKey('i', 0, 1), null);
    assert.equal(menuKey('ArrowDown', -1, 0), null);
});

test('le menu au clavier : la touche du menu contextuel, ou Maj + F10', () => {
    assert.equal(isMenuKey({ key: 'ContextMenu', shiftKey: false }), true);
    assert.equal(isMenuKey({ key: 'F10', shiftKey: true }), true);
    assert.equal(isMenuKey({ key: 'F10', shiftKey: false }), false);
    assert.equal(isMenuKey({ key: 'i', shiftKey: false }), false);
});
