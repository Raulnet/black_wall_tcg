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
    HEAD,
    chainItems,
    displayOrder,
    nameOf,
    suspendedOf,
    stateOf,
    unplayActionId,
    withdrawable,
} from '../../../public/js/session/chain.js';

/** Un item de Chain tel que `RiftboundChainView::item()` le sert. */
function item({
    instanceId = 'p0:main-3:0',
    kind = 'permanent',
    status = 'pending',
    controller = 0,
    card,
    source = null,
    suspended = null,
} = {}) {
    return {
        instanceId,
        controller,
        kind,
        status,
        rule: '351.1',
        choices: { location: 'base' },
        // 419.3 — la clef est TOUJOURS présente, `null` pour tous les items sauf celui qui résout.
        suspended,
        card: card === undefined
            ? { cardId: 'ogn-101-298', instanceId, name: 'Vanguard Sergeant' }
            : card,
        // 400 — la carte qui PORTE la capacité, `null` quand l'item EST une carte. La clef est là
        // dans les deux cas, comme `suspended` (`RiftboundChainView` `#source`).
        source,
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
            assert.equal(chainItems(projection([item({ kind, status })])).length, 1, `${kind}/${status} attendu`);
        }
    }
    // Le vocabulaire est fermé et miroite `ChainItemKind` : le `token` de la 328.1 n'y est pas,
    // parce que rien n'en produit.
    assert.deepEqual([...CARD_KINDS].sort(), ['permanent', 'spell']);
});

test('une CAPACITÉ est rendue depuis la tranche 8 — sans face, mais dans la pile', () => {
    // Elle ne l'était pas jusque-là, et c'était un mensonge sur la HAUTEUR de la pile : 5.1.5
    // `#au-dessus` montre qu'un déclenchement né de la pose peut attendre au-dessus de la carte
    // (`Yordle Explorer` écoute le jeu d'une autre carte), donc l'omettre affichait deux items pour
    // trois. Elle porte `card: null` — aucune carte ne quitte sa zone pour elle (400) — et c'est
    // `CARD_KINDS` qui décide, à l'affichage, qui a une FACE.
    for (const status of ['pending', 'finalized']) {
        const items = chainItems(projection([item({ kind: 'ability', status, card: null })]));

        assert.equal(items.length, 1, status);
        assert.equal(items[0].card, null);
        assert.ok(!CARD_KINDS.has(items[0].kind), 'elle n’a pas de face');
    }
});

test('une capacité est NOMMÉE par sa source depuis le 2026-08-25', () => {
    // Le défaut que ça referme : la tranche 8 écrivait la SORTE dans le `.rb-chain__name` que
    // §12.13 remplit d'un nom, faute d'un champ à lire. `items[].source` est ce champ
    // (`RiftboundChainView` `#source`), et le module ne fait que lire un nom de plus.
    const ability = item({
        kind: 'ability',
        card: null,
        source: {
            instanceId: 'p0:legend:0',
            cardId: 'ogs-021-024',
            name: 'Lady of Luminosity - Starter',
            location: 'legend_zone:0',
        },
    });

    assert.equal(nameOf(ability, 'Capacité'), 'Lady of Luminosity - Starter');
});

test('un item-carte se nomme par sa carte, et jamais par une source', () => {
    // Les deux champs ne sont JAMAIS posés ensemble — un item est une carte OU une capacité
    // (328, 400) —, donc « le premier des deux » n'est pas une préférence : c'est le seul servi.
    const carded = item();

    assert.equal(carded.source, null, 'le serveur met l’autre à `null`');
    assert.equal(nameOf(carded, 'Capacité'), 'Vanguard Sergeant');
});

test('le repli va au `cardId` avant la sorte — un identifiant se CHERCHE', () => {
    // Le même repli que sur une carte, et pour la même raison : `ogs-021-024` se colle dans une
    // barre de recherche, « Capacité » ne mène nulle part.
    const unnamed = item({ kind: 'ability', card: null, source: { cardId: 'ogs-021-024', name: null } });

    assert.equal(nameOf(unnamed, 'Capacité'), 'ogs-021-024');
});

test('quand rien n’est nommé, le repli est celui de la tranche 8', () => {
    // L'AVEU du serveur (`RiftboundCardLocator` `#aveu`) : une source introuvable rend trois `null`
    // et garde son instance. L'écran retombe alors sur ce qu'il affichait avant ce champ — la
    // sorte — plutôt que de laisser la ligne muette.
    const lost = item({
        kind: 'ability',
        card: null,
        source: { instanceId: 'p0:nowhere:0', cardId: null, name: null, location: null },
    });

    assert.equal(nameOf(lost, 'Capacité'), 'Capacité');
    // Et un item que rien ne décrit du tout se comporte pareil : la fonction ne suppose aucune clef.
    assert.equal(nameOf({ kind: 'ability' }, 'Capacité'), 'Capacité');
    assert.equal(nameOf(null), null);
});

test('un statut inconnu n’est pas rendu — la table des statuts est fermée', () => {
    // Miroir de `ChainItemStatus` (329), qui n'a que deux valeurs. Une troisième servie un jour
    // serait un mot que cet écran n'a pas, et inventer « ??? » sous une carte serait pire que de
    // ne pas la dessiner : le mot est ce qui PORTE l'état (§17).
    assert.deepEqual(chainItems(projection([item({ status: 'resolving' })])), []);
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
    const items = chainItems(projection([item({ controller: 1 })], 0));

    assert.equal(items.length, 1);
    assert.equal(items[0].controller, 1);
});

test('une Chain vide, absente, ou une projection nulle ne rendent rien — et rien qui lève', () => {
    for (const empty of [null, undefined, {}, { chain: null }, { chain: { items: [] } }]) {
        assert.deepEqual(chainItems(empty), []);
    }
});

test('l’ordre servi est GARDÉ — le front ne trie pas la Chain', () => {
    // La 340.1 résout du plus récent, et c'est le serveur qui décide de l'ordre : un tri d'écran
    // serait une seconde définition de « la plus ancienne Pending » (337.1). Le cas réel de 5.4 est
    // celui-ci : un sort finalisé, puis la Reaction Pending qu'on vient de poser par-dessus
    // (338.1.a.4).
    const items = chainItems(projection([
        item({ instanceId: 'a', kind: 'spell', status: 'finalized' }),
        item({ instanceId: 'b', kind: 'spell', status: 'pending' }),
    ]));

    assert.deepEqual(items.map((entry) => entry.instanceId), ['a', 'b']);
    assert.deepEqual(items.map((entry) => stateOf(entry).word), ['FINALISÉ', 'EN ATTENTE']);
});

test('l’AFFICHAGE inverse la pile — la 340.1 résout du plus récent', () => {
    // C'est le changement de la tranche 8, et il ne touche PAS `chainItems()` : l'ordre servi reste
    // celui de la Chain, et l'inversion est une étape à part. Le cas est celui de 5.4 — un sort
    // finalisé, puis la Reaction posée par-dessus (338.1.a.4) : c'est ELLE qui résoudra d'abord,
    // donc elle est en haut.
    const rows = displayOrder(chainItems(projection([
        item({ instanceId: 'a', kind: 'spell', status: 'finalized' }),
        item({ instanceId: 'b', kind: 'spell', status: 'pending' }),
    ])));

    assert.deepEqual(rows.map((row) => row.item.instanceId), ['b', 'a']);
});

test('l’ORDINAL suit l’ordre servi, jamais l’affichage', () => {
    // Le numéro dit où l'item est SUR LA CHAIN, pas où il est à l'écran : un joueur qui lit « 3 »
    // et un journal qui cite le troisième item doivent parler du même objet.
    const rows = displayOrder(chainItems(projection([
        item({ instanceId: 'a' }),
        item({ instanceId: 'b' }),
        item({ instanceId: 'c' }),
    ])));

    assert.deepEqual(rows.map((row) => [row.item.instanceId, row.ordinal]), [['c', 3], ['b', 2], ['a', 1]]);
});

test('le SOMMET est le plus récent — `is-next` va au premier affiché', () => {
    // Section 30.1 : « le sommet est le prochain à résoudre ». Avec l'inversion, c'est le PREMIER
    // rendu, et le poser sur le dernier dirait exactement le contraire de la 340.1.
    const rows = displayOrder(chainItems(projection([item({ instanceId: 'a' }), item({ instanceId: 'b' })])));

    assert.deepEqual(rows.map((row) => row.next), [true, false]);
});

test('une pile d’un seul item : il est le sommet, et son ordinal vaut 1', () => {
    assert.deepEqual(
        displayOrder(chainItems(projection([item({ instanceId: 'a' })]))).map((row) => [row.ordinal, row.next]),
        [[1, true]],
    );
});

test('la TÊTE écrit le sens de résolution en toutes lettres', () => {
    // §12.13 refuse la flèche seule : elle se lit aussi bien « A puis B » que « B nourrit A », et la
    // 340.1 n'a qu'une réponse. Le mot est donc du vocabulaire et pas de la décoration.
    assert.equal(HEAD.order, 'résout du haut');
});

test('l’item SUSPENDU dit combien il reste à désigner — et lui seul', () => {
    // 419.3 / 422.1.a : la résolution s'est arrêtée pour demander, et l'item reste FINALIZED (la 329
    // n'a que deux statuts). Le mot du statut ne suffit donc pas — sans cette seconde ligne, la
    // surimpression dirait « finalisé » d'un item qui attend quelqu'un.
    assert.deepEqual(
        suspendedOf(item({ status: 'finalized', suspended: { remaining: 2 } })),
        { word: 'EN RÉSOLUTION — 2 à désigner', rule: '419.3' },
    );

    // La règle citée est celle qui permet à une résolution de s'ARRÊTER, jamais celle de la
    // QUESTION (422.1.a) — celle-là vit dans `awaiting.rule`, servie au seul siège qui doit
    // répondre (⚖️ n°1 de la 7b).
    assert.notEqual(suspendedOf(item({ suspended: { remaining: 1 } })).rule, '422.1.a');
});

test('tous les autres items portent un `null` PRÉSENT — la question ne se pose pas', () => {
    // Deux formes et non trois : ici « il n'attend rien » et « la question ne se pose pas » sont la
    // même chose, à l'inverse du `detail` de la 422.1.a, qui se TAIT par siège parce que ses
    // candidates sont une main (108.7).
    assert.equal(suspendedOf(item()), null);
    assert.equal(suspendedOf(item({ suspended: { remaining: null } })), null);
    assert.equal(suspendedOf(null), null);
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
