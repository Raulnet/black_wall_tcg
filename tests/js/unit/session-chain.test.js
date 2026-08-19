/*
 * `public/js/session/chain.js` — la lecture PURE de la Chain, et la machine « armer puis
 * confirmer » de la reprise (444.2.a).
 *
 * Sous-tranche 5.3 de la task-19, **étendue par la 5.4** : l'hôte rend désormais aussi les items
 * **Finalized** — un sort qui *lingers* pendant sa fenêtre de Réactions (359.3, 359.3.c) —, parce
 * qu'un bandeau « vous pouvez réagir » sans montrer à quoi serait une question sans objet
 * (⚖️ Raulnet, 2026-08-20).
 *
 * Ce qui est ici est ce qui n'a pas de DOM : « quels items sont des cartes », « quel mot porte
 * chacun », « lequel se reprend », « quel identifiant compose une reprise », et l'armement — cinq
 * choses dont l'oubli produirait une faute silencieuse. Le reste — la face qui apparaît dans
 * l'hôte, deux cartes empilées, le clic droit qui part, le `422` qui s'affiche, la carte qui
 * revient en main — est du placement de nœuds et un aller-retour HTTP : ça se garde par
 * `make js-e2e`, sur une partie réelle.
 *
 * <a id="ce-quon-eprouve"></a>
 * Les cinq choses éprouvées, et pourquoi chacune :
 *
 *  - **une capacité n'est pas une carte.** Une capacité déclenchée peut se poser AU-DESSUS de la
 *    carte qui attend (5.1.5 `#au-dessus`, `Yordle Explorer` écoute le jeu d'une autre carte), et
 *    elle porte `card: null` : la dessiner ferait apparaître un dos de carte dans une zone que la
 *    328 pose face visible, et la marquer offrirait une reprise sur un item que la 358.5 ne défait
 *    pas séparément ;
 *  - **un item Finalized est RENDU et jamais MARQUÉ.** Il est sur la Chain sans être payable : le
 *    montrer est ce que la fenêtre de Réactions demande, le marquer promettrait une reprise que le
 *    moteur refuse (`nothing_to_withdraw`, 358.5) ;
 *  - **le mot suit le statut**, jamais la sorte : « EN ATTENTE » (444) et « FINALISÉ » (359.3).
 *    `item.rule` répond à une autre question — quelle règle met CETTE SORTE d'item sur la Chain ;
 *  - **la marque suit `viewerSeat`, le RENDU non.** La Chain est publique (108.1.b), donc filtrer
 *    avant de rendre cacherait à un spectateur ce que la règle lui montre — et une partie CPU contre
 *    CPU n'a aucun siège de spectateur, donc aucune marque ;
 *  - **le geste est délibéré et sans horloge.** Un premier clic droit arme, un second envoie, tout
 *    le reste désarme. Aucune constante de temps : ce serait le seul nombre CHOISI de ce dossier
 *    (`chain.js` `#armer-puis-confirmer`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    Arming,
    CARD_KINDS,
    Press,
    cardItems,
    stateOf,
    unplayActionId,
    withdrawable,
} from '../../../public/js/session/chain.js';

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

test('une carte est rendue dans les DEUX statuts — un sort comme un permanent', () => {
    for (const kind of ['spell', 'permanent']) {
        for (const status of ['pending', 'finalized']) {
            assert.equal(cardItems(projection([item({ kind, status })])).length, 1, `${kind}/${status} attendu`);
        }
    }
    // Le vocabulaire est fermé et miroite `ChainItemKind` : le `token` de la 328.1 n'y est pas,
    // parce que rien n'en produit.
    assert.deepEqual([...CARD_KINDS].sort(), ['permanent', 'spell']);
});

test('une CAPACITÉ n’est pas rendue — c’est la tranche 8', () => {
    // 5.1.5 `#au-dessus` : un déclenchement né de la pose peut attendre au-dessus de la carte. La
    // reprise l'emporte côté moteur (`detail.undone`) sans que le front ait à le savoir. Vrai dans
    // les deux statuts : une capacité finalisée n'a pas plus de carte à montrer.
    for (const status of ['pending', 'finalized']) {
        assert.deepEqual(cardItems(projection([item({ kind: 'ability', status })])), []);
    }
});

test('un statut inconnu n’est pas rendu — la table des statuts est fermée', () => {
    // Miroir de `ChainItemStatus` (329), qui n'a que deux valeurs. Une troisième servie un jour
    // serait un mot que cet écran n'a pas, et inventer « ??? » sous une carte serait pire que de
    // ne pas la dessiner : le mot est ce qui PORTE l'état (§17).
    assert.deepEqual(cardItems(projection([item({ status: 'resolving' })])), []);
});

test('le MOT et la PUCE suivent le statut, jamais la sorte de l’item', () => {
    // 354.2 retient un Pending sur son paiement (444) ; 359.3 retient un sort finalisé le temps de
    // la fenêtre. `item.rule` (`351.1` ici) dit la SORTE et répondrait à une autre question.
    assert.deepEqual(stateOf(item({ status: 'pending' })), { word: 'EN ATTENTE', rule: '444' });
    assert.deepEqual(stateOf(item({ status: 'finalized' })), { word: 'FINALISÉ', rule: '359.3' });
    assert.equal(stateOf(item({ status: 'resolving' })), null);
    assert.equal(stateOf(null), null);
});

test('un item FINALIZED ne porte AUCUNE marque de reprise, même pour son contrôleur', () => {
    // C'est le seul vrai piège de la 5.4 : le statut suffit à retirer le geste, et l'oublier
    // offrirait un `unplay:` que le moteur refuserait par `nothing_to_withdraw` (358.5) — un
    // refus que le joueur ne relierait pas à ce qu'il vient de faire.
    assert.equal(withdrawable(item({ status: 'finalized', controller: 0 }), 0), false);
    assert.equal(withdrawable(item({ status: 'pending', controller: 0 }), 0), true);
});

test('la marque suit le contrôleur, et un spectateur sans siège n’en a aucune', () => {
    // 312.1.b ne donne aucune parole à l'autre siège ; un compte sans siège (`viewerSeat` nul) voit
    // la carte et ne la reprend pas — c'est une partie CPU contre CPU regardée de l'extérieur.
    assert.equal(withdrawable(item({ controller: 1 }), 0), false);
    assert.equal(withdrawable(item({ controller: 0 }), null), false);
    assert.equal(withdrawable(null, 0), false);
});

test('la carte d’EN FACE est rendue : la Chain est publique (108.1.b)', () => {
    // Le défaut à ne pas écrire est de filtrer sur `viewerSeat` AVANT de rendre : 328 pose le carton
    // face visible, et masquer un item rendrait les Reactions injouables. Le siège décide de la
    // MARQUE, jamais du rendu.
    const items = cardItems(projection([item({ controller: 1 })], 0));

    assert.equal(items.length, 1);
    assert.equal(items[0].controller, 1);
});

test('une Chain vide, absente, ou une projection nulle ne rendent rien — et rien qui lève', () => {
    for (const empty of [null, undefined, {}, { chain: null }, { chain: { items: [] } }]) {
        assert.deepEqual(cardItems(empty), []);
    }
});

test('l’ordre servi est GARDÉ — le front ne trie pas la Chain', () => {
    // La 340.1 résout du plus récent, et c'est le serveur qui décide de l'ordre : un tri d'écran
    // serait une seconde définition de « la plus ancienne Pending » (337.1). Le cas réel de 5.4 est
    // celui-ci : un sort finalisé, puis la Reaction Pending qu'on vient de poser par-dessus
    // (338.1.a.4).
    const items = cardItems(projection([
        item({ instanceId: 'a', kind: 'spell', status: 'finalized' }),
        item({ instanceId: 'b', kind: 'spell', status: 'pending' }),
    ]));

    assert.deepEqual(items.map((entry) => entry.instanceId), ['a', 'b']);
    assert.deepEqual(items.map((entry) => stateOf(entry).word), ['FINALISÉ', 'EN ATTENTE']);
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
