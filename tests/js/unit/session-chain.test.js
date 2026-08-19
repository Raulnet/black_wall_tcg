/*
 * `public/js/session/chain.js` — la lecture PURE de la Chain, et la machine « armer puis
 * confirmer » de la reprise (444.2.a).
 *
 * Sous-tranche 5.3 de la task-19. Ce qui est ici est ce qui n'a pas de DOM : « quels items sont des
 * cartes en attente », « quel identifiant compose une reprise », et l'armement — trois choses dont
 * l'oubli produirait une faute silencieuse. Le reste — la face qui apparaît dans l'hôte, le clic
 * droit qui part, le `422` qui s'affiche, la carte qui revient en main — est un aller-retour HTTP et
 * du placement de nœuds : ça se garde par `make js-e2e`, sur une partie réelle.
 *
 * <a id="ce-quon-eprouve"></a>
 * Les quatre choses éprouvées, et pourquoi chacune :
 *
 *  - **une capacité n'est pas une carte.** Une capacité déclenchée peut se poser AU-DESSUS de la
 *    carte qui attend (5.1.5 `#au-dessus`, `Yordle Explorer` écoute le jeu d'une autre carte), et
 *    elle porte `card: null` : la dessiner ferait apparaître un dos de carte dans une zone que la
 *    328 pose face visible, et la marquer offrirait une reprise sur un item que la 358.5 ne défait
 *    pas séparément ;
 *  - **un item Finalized n'est pas Pending.** Un sort dans sa fenêtre de Reactions (359.3.c) est sur
 *    la Chain sans être payable : le marquer promettrait une reprise que le moteur refuse
 *    (`nothing_to_withdraw`) ;
 *  - **la marque suit `viewerSeat`, le RENDU non.** La Chain est publique (108.1.b), donc filtrer
 *    avant de rendre cacherait à un spectateur ce que la règle lui montre — et une partie CPU contre
 *    CPU n'a aucun siège de spectateur, donc aucune marque ;
 *  - **le geste est délibéré et sans horloge.** Un premier clic droit arme, un second envoie, tout
 *    le reste désarme. Aucune constante de temps : ce serait le seul nombre CHOISI de ce dossier
 *    (`chain.js` `#armer-puis-confirmer`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { Arming, CARD_KINDS, Press, pendingCards, unplayActionId } from '../../../public/js/session/chain.js';

/** Un item de Chain tel que `RiftboundChainView::item()` le sert. */
function item({ instanceId = 'p0:main-3:0', kind = 'permanent', status = 'pending', controller = 0 } = {}) {
    return {
        instanceId,
        controller,
        kind,
        status,
        rule: '351.1',
        choices: { location: 'base' },
        card: { cardId: 'ogn-101-298', instanceId, name: 'Vanguard Sergeant' },
    };
}

/** Une projection réduite à ce que ce module lit. */
function projection(items, viewerSeat = 0) {
    return { viewerSeat, seq: 12, chain: { closed: true, passes: 0, items } };
}

test('la grammaire est celle du moteur — `unplay:{instance}`', () => {
    // `RiftboundTurnActions::unplayActionId()`. Elle est COMPOSÉE et non cherchée dans
    // `legalActions` — pas une ligne du dossier ne nomme ce champ — mais elle reste celle du
    // serveur : un humain doit écrire dans `session_decisions` exactement ce qu'un autre chemin y
    // écrirait.
    assert.equal(unplayActionId('p0:main-3:0'), 'unplay:p0:main-3:0');
});

test('les deux-points de l’instance ne sont JAMAIS échappés', () => {
    // Le serveur ne découpe rien après le préfixe : tout ce qui suit est l'instance, points compris
    // (`RiftboundTurnActions::parseUnplay()`). Ce test est ce qui empêchera d'ajouter un jour un
    // `encodeURIComponent` bien intentionné, qui rendrait l'identifiant introuvable.
    assert.ok(unplayActionId('p1:champion-0:2').endsWith('p1:champion-0:2'));
    assert.equal(unplayActionId('p1:champion-0:2').split(':').length, 4);
});

test('une carte Pending est rendue — un sort comme un permanent', () => {
    for (const kind of ['spell', 'permanent']) {
        assert.equal(pendingCards(projection([item({ kind })])).length, 1, `${kind} attendu`);
    }
    // Le vocabulaire est fermé et miroite `ChainItemKind` : le `token` de la 328.1 n'y est pas,
    // parce que rien n'en produit.
    assert.deepEqual([...CARD_KINDS].sort(), ['permanent', 'spell']);
});

test('une CAPACITÉ Pending n’est pas rendue — c’est la tranche 8', () => {
    // 5.1.5 `#au-dessus` : un déclenchement né de la pose peut attendre au-dessus de la carte. La
    // reprise l'emporte côté moteur (`detail.undone`) sans que le front ait à le savoir.
    assert.deepEqual(pendingCards(projection([item({ kind: 'ability' })])), []);
});

test('un item FINALIZED n’est pas rendu — il n’attend aucun paiement', () => {
    assert.deepEqual(pendingCards(projection([item({ status: 'finalized' })])), []);
});

test('la carte Pending d’EN FACE est rendue : la Chain est publique (108.1.b)', () => {
    // Le défaut à ne pas écrire est de filtrer sur `viewerSeat` AVANT de rendre : 328 pose le carton
    // face visible, et masquer un item rendrait les Reactions injouables. Le siège décide de la
    // MARQUE, jamais du rendu.
    const items = pendingCards(projection([item({ controller: 1 })], 0));

    assert.equal(items.length, 1);
    assert.equal(items[0].controller, 1);
});

test('une Chain vide, absente, ou une projection nulle ne rendent rien — et rien qui lève', () => {
    for (const empty of [null, undefined, {}, { chain: null }, { chain: { items: [] } }]) {
        assert.deepEqual(pendingCards(empty), []);
    }
});

test('l’ordre servi est GARDÉ — le front ne trie pas la Chain', () => {
    // La 340.1 résout du plus récent, et c'est le serveur qui décide de l'ordre : un tri d'écran
    // serait une seconde définition de « la plus ancienne Pending » (337.1).
    const items = pendingCards(projection([
        item({ instanceId: 'a' }),
        item({ instanceId: 'b' }),
    ]));

    assert.deepEqual(items.map((entry) => entry.instanceId), ['a', 'b']);
});

test('le premier geste ARME, le second ENVOIE', () => {
    const arming = new Arming();

    assert.equal(arming.press('p0:main-3:0'), Press.Arm);
    assert.ok(arming.armed('p0:main-3:0'));
    assert.equal(arming.press('p0:main-3:0'), Press.Send);
});

test('l’armement TOMBE avec l’envoi — un troisième geste réarme, il ne renvoie pas', () => {
    // Sans ça, un pavé tactile bavard enverrait deux reprises dont la seconde serait refusée pour
    // une raison que personne ne relierait à son geste.
    const arming = new Arming();

    arming.press('p0:main-3:0');
    arming.press('p0:main-3:0');

    assert.ok(!arming.armed('p0:main-3:0'));
    assert.equal(arming.press('p0:main-3:0'), Press.Arm);
});

test('tout autre geste DÉSARME — un clic gauche, `Échap`, ou un état neuf', () => {
    const arming = new Arming();

    arming.press('p0:main-3:0');
    arming.disarm();

    assert.ok(!arming.armed('p0:main-3:0'));
    // Le geste suivant recommence : la question n'est plus la même, donc l'armement ne traverse pas.
    assert.equal(arming.press('p0:main-3:0'), Press.Arm);
});

test('armer une AUTRE carte désarme la première — un seul armement à la fois', () => {
    const arming = new Arming();

    arming.press('p0:main-3:0');

    assert.equal(arming.press('p0:main-7:0'), Press.Arm);
    assert.ok(!arming.armed('p0:main-3:0'));
    assert.ok(arming.armed('p0:main-7:0'));
});

test('rien n’est armé au départ, et `null` n’est pas un exemplaire', () => {
    const arming = new Arming();

    assert.ok(!arming.armed(null));
    assert.ok(!arming.armed(undefined));
    assert.ok(!arming.armed('p0:main-3:0'));
});
