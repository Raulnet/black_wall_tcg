/*
 * `public/js/session/order-triggers.js` — la composition PURE d'un ordre de déclenchements
 * (382, 383.3.d) : « ce que l'attente sert + l'ordre que le joueur a rangé → identifiant ».
 *
 * Mini-tranche de plateau de la task-40. Ce qui est ici est ce qui n'a pas de DOM. Le reste — le
 * panneau qui s'ouvre, les deux boutons qui déplacent une ligne, le focus qui suit l'entrée
 * déplacée — est un vrai geste de navigateur et se garde par `make js-e2e`.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la grammaire pour elle-même mais les quatre choses dont l'oubli
 * produirait une faute, et deux d'entre elles sont propres à ce geste-ci :
 *
 *  - **la permutation est ENTIÈRE, ou il n'y a rien à envoyer.** Les deux autres Decision Requests
 *    qui énumèrent demandent *lequel* et se composent depuis un seul objet ; celle-ci demande *dans
 *    quel ordre*, donc un identifiant partiel désignerait un lot amputé — `order:0` sur un lot de
 *    deux ferait partir une capacité et en perdrait une autre, exactement le silence que la garde
 *    d'appartenance du moteur existe pour empêcher (`RiftboundOrderTriggersActions`
 *    `#une-seule-action`) ;
 *  - **l'identifiant est l'INVERSE de ce que la liste montre.** La 383.3.d fait choisir un ordre de
 *    POSE, la 340.1 résout du plus récent, donc « en haut, ce qui résout en premier » veut dire
 *    « posé en dernier ». C'est la seule conversion de tout le module, et elle est éprouvée dans
 *    les deux sens plutôt que promise en prose (`order-triggers.js`
 *    `#le-numero-est-l-ordre-de-resolution`) ;
 *  - **les rangs viennent de l'attente et de nulle part ailleurs** — jamais d'une position de DOM.
 *    Deux entrées peuvent porter la même carte, et même la même instance (808.2.a, deux Deathknell
 *    d'un même permanent), donc rien d'autre qu'un rang servi ne les distingue ;
 *  - **rien n'est trié, rien n'est dédoublonné.** `declaredId()` fait les deux parce que la 117
 *    n'énumère que des positions croissantes ; ici l'ordre EST la réponse.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    ORDER,
    orderActionId,
    orderTarget,
    triggerLabel,
} from '../../../public/js/session/order-triggers.js';

/**
 * Ce que l'attente sert sous `kind: order_triggers` — une clef, `RiftboundSessionProjection`
 * `#detail-d-ordre`. Les deux entrées portent la MÊME carte, ce qui est le cas courant d'un lot
 * (deux exemplaires de `Glorious Executioner` dans le test d'API de la tranche 2b).
 */
const TRIGGERS = [
    {
        rank: 0,
        event: 'combat_won',
        abilityIndex: 0,
        section: 'rules_text',
        source: {
            instanceId: 'p0:sfd-185-221:0',
            cardId: 'sfd-185-221',
            name: 'Glorious Executioner',
            location: 'battlefield:1',
        },
    },
    {
        rank: 1,
        event: 'combat_won',
        abilityIndex: 0,
        section: 'rules_text',
        source: {
            instanceId: 'p0:sfd-242-221:0',
            cardId: 'sfd-242-221',
            name: 'Glorious Executioner',
            location: 'battlefield:1',
        },
    },
];

/** Une projection servie au siège qui doit ordonner. */
function projection(overrides = {}) {
    return {
        seq: 12,
        viewerSeat: 0,
        awaiting: { kind: 'order_triggers', seat: 0, rule: '382', detail: { triggers: TRIGGERS } },
        ...overrides,
    };
}

test('la grammaire est celle du moteur — `order:{rangs}`, celle de `declared:` et non de `target:`', () => {
    // `RiftboundOrderTriggersActions::actionId()`, mot pour mot : une liste de rangs séparés par
    // des virgules. Elle est COMPOSÉE et non cherchée dans une liste servie — aucune entrée de
    // `detail.triggers` ne porte d'`id`.
    assert.equal(ORDER, 'order');
    // L'ARGUMENT est l'ordre de résolution, la SORTIE l'ordre de pose : `[0, 1]` se lit « 0 résout
    // en premier », donc 0 est posé en dernier.
    assert.equal(orderActionId([0, 1]), 'order:1,0');
    assert.equal(orderActionId([1, 0]), 'order:0,1');
    assert.equal(orderActionId([0, 1, 2]), 'order:2,1,0');
});

test('l’inversion de la 340.1 est une INVOLUTION — la relire rend l’ordre de départ', () => {
    // Le garde le plus court contre une inversion posée à moitié : composer depuis un ordre, relire
    // le résultat, recomposer, et retomber sur l'identifiant de départ. Un `reverse()` oublié d'un
    // côté ferait diverger les deux, et le joueur recevrait l'ordre contraire de celui qu'il lit.
    const ranks = [2, 0, 1];
    const placement = orderActionId(ranks).slice(ORDER.length + 1).split(',').map(Number);

    assert.deepEqual(placement, [1, 0, 2]);
    assert.equal(orderActionId([...placement].reverse()), orderActionId(ranks));
});

test('l’ordre d’OUVERTURE est celui du serveur, et il envoie l’aveu à l’envers', () => {
    // `collect()` produit `[0, 1]` et c'est l'ordre que le moteur prenait seul
    // (`#l-ordre-de-l-offre-est-l-aveu`). Affiché comme un ordre de RÉSOLUTION, il compose
    // `order:1,0` — et c'est exact plutôt que surprenant : `OfferOrderPolicy` `#pire-cas` dit qu'une
    // machine « ordonne à l'envers aussi souvent qu'à l'endroit », donc l'aveu du moteur n'est pas
    // l'aveu de l'écran, et aucun des deux ne prétend être le bon coup.
    const target = orderTarget(projection());

    assert.deepEqual(target.triggers.map((trigger) => trigger.rank), [0, 1]);
    assert.equal(orderActionId(target.triggers.map((trigger) => trigger.rank)), 'order:1,0');
});

test('rien n’est TRIÉ et rien n’est dédoublonné — l’ordre EST la réponse', () => {
    // La différence exacte avec `declaredId()` (117.1), qui fait les deux : là-bas `declared:3,1`
    // désignerait la même main sans figurer dans l'énumération, ici `order:1,0` et `order:0,1` sont
    // deux réponses opposées.
    assert.notEqual(orderActionId([0, 1]), orderActionId([1, 0]));
    // Un rang répété n'est pas corrigé en silence : `order:0,0` est refusé par le moteur avec son
    // code fermé et sa règle, ce qui vaut mieux qu'une permutation fabriquée ici.
    assert.equal(orderActionId([0, 0]), 'order:0,0');
});

test('un rang qui n’est pas un rang LÈVE, plutôt que de composer `order:NaN`', () => {
    // Ce n'est pas la 383.3.d appliquée par la petite porte : « un rang est un entier positif » est
    // la grammaire de l'identifiant, pas une borne du jeu. Une valeur non entière ne peut venir que
    // d'un défaut de ce fichier — jamais d'un joueur.
    assert.throws(() => orderActionId([0, '1']), TypeError);
    assert.throws(() => orderActionId([0, -1]), TypeError);
    assert.throws(() => orderActionId([0, 1.5]), TypeError);
    assert.throws(() => orderActionId([0, null]), TypeError);
});

test('la question ne s’ouvre que pour le siège qu’elle interroge', () => {
    // `detail` est servi aux DEUX sièges (328 — ce qui a déclenché est public), donc l'adversaire
    // LIT la question dans la ligne d'attente. Ce qu'il ne doit pas avoir est le panneau : on ne
    // répond pas à la place d'un autre siège, et le moteur refuserait de toute façon (337.1).
    assert.notEqual(orderTarget(projection()), null);
    assert.equal(orderTarget(projection({ viewerSeat: 1 })), null);
});

test('un autre genre d’attente n’ouvre rien', () => {
    assert.equal(orderTarget(null), null);
    assert.equal(orderTarget({}), null);
    assert.equal(orderTarget(projection({ awaiting: { kind: 'target', seat: 0, detail: {} } })), null);
    assert.equal(orderTarget(projection({ awaiting: { kind: 'order_triggers', seat: null } })), null);
});

test('un lot de MOINS DE DEUX n’ouvre rien — un ordre d’un élément n’en est pas un', () => {
    // 383.3.d dit « *multiple Abilities* », et `forBatch()` rend `[]` sous deux : le voir ici serait
    // un défaut de payload. Même arbitrage que la 355.10.d.2 sur une cible unique et que la 444
    // quand le pool couvre — le moteur ne demande pas ce qui n'est pas un choix.
    const one = { awaiting: { kind: 'order_triggers', seat: 0, detail: { triggers: [TRIGGERS[0]] } } };

    assert.equal(orderTarget(projection(one)), null);
    assert.equal(orderTarget(projection({ awaiting: { kind: 'order_triggers', seat: 0, detail: { triggers: [] } } })), null);
    assert.equal(orderTarget(projection({ awaiting: { kind: 'order_triggers', seat: 0, detail: {} } })), null);
});

test('l’étiquette imprime les identifiants du moteur, et jamais `abilityIndex` seul', () => {
    // `combat_won` est le mot de `GameEvent`, celui que `riftbound:effects:coverage` compte et
    // qu'un joueur peut chercher — lui inventer un synonyme d'écran romprait ce fil
    // (`translate.js`, la doctrine de tout ce fichier-là).
    assert.equal(triggerLabel(TRIGGERS[0]), 'combat_won · rules_text[0]');
    // 136 — l'artefact porte DEUX listes depuis le schéma CardAst 2.151, donc un rang seul a cessé
    // d'être une adresse (`ChainItem::$sourceAbilitySection`, schéma 1.22). La section vient avec.
    assert.equal(
        triggerLabel({ event: 'permanent_killed', abilityIndex: 0, section: 'effect_text' }),
        'permanent_killed · effect_text[0]',
    );
    // Un champ absent ne fabrique pas de phrase : une adresse à moitié serait pire qu'aucune.
    assert.equal(triggerLabel({ event: 'combat_won' }), 'combat_won');
    assert.equal(triggerLabel({ abilityIndex: 0, section: 'rules_text' }), 'rules_text[0]');
    assert.equal(triggerLabel(null), '');
});

test('`order_triggers` est bien du vocabulaire fermé que l’écran reconnaît', async () => {
    // Il y figurait AVANT d'avoir un producteur (`translate.js` : « les énumérer est ce qui empêche
    // d'en inventer une dixième, et le jour où l'une arrive l'écran ne doit pas la prendre pour une
    // faute »). Ce jour est arrivé, et ce test est ce qui relie les deux fichiers.
    const { AWAITING_KINDS } = await import('../../../public/js/session/translate.js');

    assert.ok(AWAITING_KINDS.has('order_triggers'));
});
