/*
 * Le détail d'une carte au panneau « En jeu » (one-piece E6/4.33, ligne 8.1 de l'épreuve) : le détail d'un numéro servi
 * est composé du SEUL catalogue (`data-cards`) ; une carte de dos — sans numéro servi — ou un numéro que le catalogue
 * ne porte pas n'en compose aucun ; le panneau rend ce qu'il portait quand le détail se retire, ce qu'on y a écrit
 * entre-temps compris. Le survol et la touche `I` sont tenus par l'e2e `session-onepiece-detail.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { detailHtml, hideDetail, isDetailKey, printedHtml, showDetail }
    from '../../../public/js/session-onepiece/board-detail.js';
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

// Le texte servi, balisé par le serveur depuis la E6/4.12.2 : ses mots-clefs en pastilles, le reste échappé.
const HARUTA = '<span class="op-kw">Opponent&apos;s Turn</span> This Character gains +3000 power.\n'
    + '<span class="op-kw">On Play</span> K.O. up to 1 of your opponent&apos;s Characters with 2000 base power or less.';
const CATALOGUE = {
    'OP17-009': { name: 'Haruta', image: null, category: 'personnage', cost: 3, power: 4000, counter: 1000,
        life: null, text: HARUTA },
    'OP16-001': { name: 'Portgas.D.Ace', image: null, category: 'leader', cost: null, power: 5000, counter: null,
        life: 5, text: null },
    'OP16-099': { name: 'Fire Fist <b>', image: '/img/x.png', category: 'evenement', cost: 2, power: null,
        counter: null, life: null, text: null },
};

test('le détail d’un Personnage : la carte, son nom, son numéro, ses caractéristiques imprimées, son texte entier', () => {
    const html = detailHtml('OP17-009', CATALOGUE, EN);

    assert.match(html, /<span class="op-side__tag">In play<\/span><span class="op-side__hint">hover<\/span>/);
    assert.match(html, /<div class="op-side__card" data-card-detail><div class="op-side__stack"><div class="op-card"/);
    assert.match(html, /data-card="OP17-009"/);
    assert.match(html, /<div class="op-side__name" data-card-detail><strong>Haruta<\/strong><span>OP17-009<\/span>/);
    assert.match(html, /<p class="op-side__calc" data-card-detail>Character · Cost 3 · <strong>4000<\/strong> power · Counter \+1000<\/p>/);
    // Le texte ENTIER, ses deux effets, recopié comme au panneau d'un effet (E6/4.12.1).
    assert.match(html, /<p class="op-side__text" data-card-detail><span data-card-text style="white-space: pre-line">/);
    assert.ok(html.includes(`${HARUTA}</span></p>`), 'posé tel que servi, ses pastilles comprises (E6/4.12.2)');
    // Chaque bloc porte la marque du détail : c'est elle que le panneau retire.
    assert.equal((html.match(/data-card-detail/g) ?? []).length, 5);
});

test('le détail se compose du SEUL catalogue : un état servi n’y entre pas, la langue de la page nomme', () => {
    const html = detailHtml('OP16-001', CATALOGUE, FR);

    assert.match(html, /Leader · <strong>5000<\/strong> de puissance · Vie 5/);
    // Un Leader n'imprime pas de coût, et une carte sans texte n'a pas de ligne vide.
    assert.doesNotMatch(html, /Coût/);
    assert.doesNotMatch(html, /op-side__text/);
    assert.match(html, /<span class="op-side__tag">En jeu<\/span><span class="op-side__hint">survol<\/span>/);
    // Le nom imprimé est échappé, l'image servie dessinée.
    const event = detailHtml('OP16-099', CATALOGUE, EN);
    assert.match(event, /<strong>Fire Fist &lt;b&gt;<\/strong>/);
    assert.match(event, /<img class="op-card__art" src="\/img\/x.png"/);
    assert.equal(printedHtml(CATALOGUE['OP16-099'], EN), 'Event · Cost 2');
});

test('une carte de dos, ou un numéro que le catalogue ne porte pas, ne compose aucun détail', () => {
    assert.equal(detailHtml(null, CATALOGUE, EN), null);
    assert.equal(detailHtml(undefined, CATALOGUE, EN), null);
    assert.equal(detailHtml('', CATALOGUE, EN), null);
    assert.equal(detailHtml('OP99-999', CATALOGUE, EN), null);
    assert.equal(detailHtml('OP17-009', {}, EN), null);
});

/** Un bloc du panneau, juste ce que `showDetail` et `hideDetail` touchent. */
function block(name, attributes = []) {
    const attrs = new Set(attributes);
    const node = {
        name, hidden: false, parent: null,
        hasAttribute: (key) => attrs.has(key),
        setAttribute: (key) => attrs.add(key),
        removeAttribute: (key) => attrs.delete(key),
        remove: () => node.parent.children.splice(node.parent.children.indexOf(node), 1),
    };

    return node;
}

function panel(...names) {
    const sec = {
        children: [],
        insertAdjacentHTML: (where, html) => {
            assert.equal(where, 'beforeend');
            const count = (html.match(/data-card-detail/g) ?? []).length;
            for (let i = 0; i < count; i += 1) {
                sec.add(block(`detail-${i}`, ['data-card-detail']));
            }
        },
        add: (node) => {
            node.parent = sec;
            sec.children.push(node);
        },
    };
    names.forEach((name) => sec.add(block(name)));

    return sec;
}

const seen = (sec) => sec.children.filter((node) => !node.hidden).map((node) => node.name);

test('le panneau rend ce qu’il portait : l’effet en cours masqué sous le détail, puis rendu tel quel', () => {
    const sec = panel('head', 'in-play');
    sec.children[1].hidden = false;

    showDetail(sec, detailHtml('OP17-009', CATALOGUE, EN));
    assert.deepEqual(seen(sec), ['detail-0', 'detail-1', 'detail-2', 'detail-3', 'detail-4']);
    // Un second survol remplace le détail, sans toucher à ce que le panneau portait.
    showDetail(sec, detailHtml('OP16-001', CATALOGUE, EN));
    assert.deepEqual(seen(sec), ['detail-0', 'detail-1', 'detail-2', 'detail-3']);
    assert.equal(sec.children.length, 6);

    assert.equal(hideDetail(sec), true);
    assert.deepEqual(seen(sec), ['head', 'in-play']);
    assert.equal(hideDetail(sec), false);
});

test('un bloc que le panneau tenait déjà caché le reste quand le détail se retire', () => {
    const sec = panel('head', 'in-play', 'drop-hint');
    sec.children[2].hidden = true;

    showDetail(sec, detailHtml('OP17-009', CATALOGUE, EN));
    hideDetail(sec);

    assert.deepEqual(seen(sec), ['head', 'in-play']);
    assert.equal(sec.children[2].hidden, true);
});

test('la touche du détail : `I`, sans modificateur, hors d’un champ de saisie', () => {
    const key = (props) => ({ key: 'i', altKey: false, ctrlKey: false, metaKey: false, repeat: false,
        target: { tagName: 'DIV' }, ...props });

    assert.equal(isDetailKey(key({})), true);
    assert.equal(isDetailKey(key({ key: 'I' })), true);
    assert.equal(isDetailKey(key({ ctrlKey: true })), false);
    assert.equal(isDetailKey(key({ repeat: true })), false);
    assert.equal(isDetailKey(key({ key: 'r' })), false);
    assert.equal(isDetailKey(key({ target: { tagName: 'INPUT' } })), false);
});
