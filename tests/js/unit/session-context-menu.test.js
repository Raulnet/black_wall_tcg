/*
 * `public/js/session/context-menu.js` — LES ENTRÉES d'un menu contextuel, et rien de son rendu.
 *
 * Ce qui est éprouvé ici est la seule chose de ce module qui **décide** : à partir des `gestures`
 * servis, quelles entrées un joueur voit, laquelle est grisée, et quel identifiant part au clic.
 * Le reste — créer un `div`, le poser au pointeur, le refermer — est du DOM et se garde par l'e2e,
 * la répartition que le Makefile impose (« un module dont la logique n'est pas séparable de son
 * rendu se garde par l'e2e »).
 *
 * <a id="aucune-legalite"></a>
 * ## Ce que ces tests vérifient SURTOUT : que le menu n'en décide aucune
 *
 * Chaque assertion part de `gestures` — c'est-à-dire de ce que le serveur a servi — et vérifie que
 * l'écran le **recopie** au lieu de le juger. Il n'y a nulle part dans ce fichier une entrée qui
 * apparaisse ou disparaisse pour une raison que le payload ne porte pas, et c'est ce qu'on veut
 * pouvoir relire dans six mois.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    LABELS,
    actionIdFor,
    activateActionId,
    declaredCost,
    destinationLabel,
    entriesFor,
} from '../../../public/js/session/context-menu.js';

const INSTANCE = 'p0:ogn-257-298:0';

test('un geste offert donne une entrée ACTIVE, un geste refusé une entrée GRISÉE avec son motif', () => {
    // Les deux moitiés du ⚖️ n°2 : `unavailable: null` veut dire « le moteur l'offre », un objet
    // veut dire « refusé, et voici pourquoi ». Griser plutôt que retirer est ce qui distingue un
    // menu d'une liste — une liste ne dit jamais pourquoi quelque chose n'y figure pas.
    const entries = entriesFor(
        [
            { kind: 'activate', rule: '377', abilityIndex: 0, unavailable: null },
            {
                kind: 'play',
                rule: '353',
                unavailable: { layer: 'not_payable', reason: 'cost_not_payable', rule: '444', detail: null },
            },
        ],
        { instanceId: INSTANCE },
    );

    assert.equal(entries[0].disabled, false);
    assert.equal(entries[0].actionId, `activate:${INSTANCE}:0`);
    assert.equal(entries[0].reason, null);

    assert.equal(entries[1].disabled, true);
    // L'identifiant n'est PAS composé pour une entrée grisée : rien ne doit pouvoir partir d'elle,
    // même par accident.
    assert.equal(entries[1].actionId, null);
    // Le motif est l'identifiant du moteur, imprimé et jamais traduit — un joueur qui lit
    // `cost_not_payable` peut le chercher (`.agent/routing.md`).
    assert.equal(entries[1].reason, 'cost_not_payable (444)');
});

test('« Détail » est TOUJOURS là, en dernier, et n’envoie rien', () => {
    // C'est la seule entrée qui ne vienne pas du serveur, parce qu'elle n'est pas un geste de jeu.
    // Sa présence est ce qui fait qu'un clic droit ne tombe jamais sur un menu vide.
    const empty = entriesFor([], { instanceId: INSTANCE });

    assert.equal(empty.length, 1);
    assert.equal(empty[0].kind, 'info');
    assert.equal(empty[0].label, LABELS.info);
    assert.equal(empty[0].actionId, null, 'aucune Command : elle ouvre une modale');

    const withGesture = entriesFor([{ kind: 'unplay', rule: '444.2.a', unavailable: null }], {
        instanceId: INSTANCE,
    });

    assert.equal(withGesture.at(-1).kind, 'info', 'en dernier, jamais en tête');
});

test('l’ordre des entrées est celui de l’OFFRE — le menu ne trie rien', () => {
    // `RiftboundTurnActions` range les gestes de plateau avant ceux de la main, et cet ordre est
    // stable d'un état à l'autre. Un menu qui trierait ferait cliquer à côté au pas suivant.
    const entries = entriesFor(
        [
            { kind: 'exhaust', rule: '164.2.a', unavailable: null },
            { kind: 'recycle', rule: '164.2.b', unavailable: null },
        ],
        { instanceId: INSTANCE },
    );

    assert.deepEqual(
        entries.map((entry) => entry.kind),
        ['exhaust', 'recycle', 'info'],
    );
});

test('les quatre verbes de rune gardent leur nom et leur grammaire (164.2)', () => {
    // « Épuiser » et « Redresser » sont deux mots opposés, et leurs identifiants partagent quatre
    // caractères. Les confondre proposerait une action pour son contraire.
    assert.equal(actionIdFor({ kind: 'exhaust' }, INSTANCE), `add:exhaust:${INSTANCE}`);
    assert.equal(actionIdFor({ kind: 'ready' }, INSTANCE), `add:ready:${INSTANCE}`);
    assert.equal(actionIdFor({ kind: 'recycle' }, INSTANCE), `add:recycle:${INSTANCE}`);
    assert.equal(actionIdFor({ kind: 'takeback' }, INSTANCE), `add:takeback:${INSTANCE}`);

    assert.notEqual(LABELS.exhaust, LABELS.ready);
    assert.notEqual(LABELS.unplay, LABELS.takeback, '444.2.a et 164.2.b reprennent deux choses');
});

test('le menu compose EXACTEMENT les identifiants que les glissés composent', () => {
    // <a id="la-meme-porte"></a>
    // C'est la précision de Raulnet du 2026-08-25 vérifiée plutôt que promise : le menu est une
    // SECONDE porte vers le même geste, jamais un second vocabulaire. Les quatre fonctions
    // appelées ici sont celles de `drag.js`, `move.js`, `chain.js` et `discard.js` — ce fichier
    // n'écrit aucune chaîne à la main, donc les deux chemins ne PEUVENT pas diverger.
    assert.equal(actionIdFor({ kind: 'play' }, INSTANCE), `play:${INSTANCE}`);
    assert.equal(
        actionIdFor({ kind: 'play', destination: 'battlefield:1' }, INSTANCE),
        `play:${INSTANCE}:battlefield:1`,
    );
    assert.equal(
        actionIdFor({ kind: 'move', destination: 'base' }, INSTANCE),
        `move:${INSTANCE}:base`,
    );
    assert.equal(actionIdFor({ kind: 'unplay' }, INSTANCE), `unplay:${INSTANCE}`);
    assert.equal(actionIdFor({ kind: 'discard' }, INSTANCE, 2), `choice:2:${INSTANCE}`);
    assert.equal(actionIdFor({ kind: 'target', stepIndex: 0 }, INSTANCE), `target:0:${INSTANCE}`);
});

test('les DEUX formes d’un `[Accelerate]` se composent et se LISENT différemment (805)', () => {
    // <a id="deux-entrees-un-mot"></a>
    // C'est le seul cas de ce menu où deux entrées d'une même carte partagent `kind` ET
    // `destination` : sans le dernier mot, un joueur choisirait au hasard entre une pose à 1 Energy
    // et une pose à 2 Energy + 1 Power. Le suffixe est donc APRÈS la destination — l'entrée se lit
    // « Jouer *où*, *comment* ».
    const gestures = [
        { kind: 'play', rule: '353', unavailable: null, destination: 'base' },
        { kind: 'play', rule: '353', unavailable: null, destination: 'base', accelerate: true },
    ];
    const entries = entriesFor(gestures, { instanceId: INSTANCE });

    assert.equal(entries[0].actionId, `play:${INSTANCE}:base`);
    assert.equal(entries[1].actionId, `play:${INSTANCE}:base:accelerate`);

    assert.notEqual(entries[0].label, entries[1].label, '805.2 : deux coups légaux, deux libellés');
    assert.ok(entries[1].label.startsWith(entries[0].label), 'le même début, un mot de plus');
    assert.ok(entries[1].label.endsWith('[Accelerate]'), 'et le mot est celui de la carte');

    // La composition passe par la MÊME fonction que le glissé, comme les six autres verbes.
    assert.equal(
        actionIdFor({ kind: 'play', destination: 'battlefield:1', accelerate: true }, INSTANCE),
        `play:${INSTANCE}:battlefield:1:accelerate`,
    );
});

test('un `move:` sans destination ne compose RIEN — la 144.4 n’a pas de forme nue', () => {
    // La seule différence de grammaire avec `play:`, et elle vient du serveur : envoyer un `move:`
    // tronqué ferait un `422` que rien à l'écran n'expliquerait.
    assert.equal(actionIdFor({ kind: 'move' }, INSTANCE), null);
    assert.equal(actionIdFor({ kind: 'activate' }, INSTANCE), null, '377.1 — un rang est requis');
    assert.equal(actionIdFor({ kind: 'discard' }, INSTANCE, null), null, 'le rang vient de l’attente');
});

test('un `kind` que cet écran ne sait pas composer est BRUYANT', () => {
    // La stance d'`awaitingLine()` devant un `kind` inconnu, et celle des `match` qui lèvent côté
    // moteur : une entrée muette dans un menu se lirait « ce geste n'existe pas ».
    assert.throws(() => actionIdFor({ kind: 'banish' }, INSTANCE), TypeError);
});

test('le rang d’une capacité est celui de l’ARTEFACT, recopié et jamais renuméroté', () => {
    // `Poro Snax` porte sa capacité activée au rang 1 (le 0 est son Play Effect déclenché) : un
    // rang recalculé sur les seules activables changerait de valeur à chaque tranche du moteur.
    assert.equal(activateActionId(INSTANCE, 1), `activate:${INSTANCE}:1`);

    const entries = entriesFor(
        [
            { kind: 'activate', rule: '377', abilityIndex: 0, unavailable: null },
            { kind: 'activate', rule: '377', abilityIndex: 2, unavailable: null },
        ],
        { instanceId: INSTANCE },
    );

    assert.deepEqual(
        entries.filter((entry) => entry.kind === 'activate').map((entry) => entry.actionId),
        [`activate:${INSTANCE}:0`, `activate:${INSTANCE}:2`],
        '377.1 — une entrée par capacité, et la 378 laisse choisir',
    );
});

test('une destination est NOMMÉE par le serveur, et son rang reste écrit à côté', () => {
    // Troisième fois que cette discipline paie (`.agent/plateau.md`) : l'écran n'affiche que ce que
    // le serveur nomme. Le rang reste parce que c'est LUI que `move:` porte — un joueur qui lit un
    // refus doit pouvoir relier la phrase à l'identifiant.
    const names = new Map([[1, 'Ionia']]);

    assert.equal(destinationLabel('base', names), 'à la Base');
    assert.equal(destinationLabel('battlefield:1', names), 'vers Ionia (Battlefield 2)');

    // Une case dont le corpus ne connaît pas la carte garde son rang SEUL, plutôt qu'un identifiant
    // recopié en guise de nom.
    assert.equal(destinationLabel('battlefield:0', names), 'vers Battlefield 1');
});

test('le libellé porte la destination, donc deux Locations font deux entrées LISIBLES', () => {
    // Le défaut que `.agent/plateau.md` avait prévu pour `move:` et que la 5.2 a payé pour `play:` :
    // deux actions de même instance dont l'écran n'en montrerait qu'une, silencieusement.
    const entries = entriesFor(
        [
            { kind: 'play', rule: '353', destination: 'base', unavailable: null },
            { kind: 'play', rule: '353', destination: 'battlefield:1', unavailable: null },
        ],
        { instanceId: INSTANCE, names: new Map([[1, 'Ionia']]) },
    );

    assert.deepEqual(
        entries.slice(0, 2).map((entry) => entry.label),
        ['Jouer à la Base', 'Jouer vers Ionia (Battlefield 2)'],
    );
    assert.notEqual(entries[0].actionId, entries[1].actionId, 'deux gestes distincts');
});

test('la règle du GESTE est celle que le serveur sert, jamais une constante d’écran', () => {
    // La puce `.rb-ruleref` dit ce qui autorise ce clic ICI : un `play:` de Reaction cite `338.1.a`
    // et non `353`, et l'écran ne peut pas le savoir. Il recopie.
    const inWindow = entriesFor([{ kind: 'play', rule: '338.1.a', unavailable: null }], {
        instanceId: INSTANCE,
    });

    assert.equal(inWindow[0].rule, '338.1.a');
});

test('421 — « Cacher » compose `hide:` vers la destination servie (task-174)', () => {
    const entries = entriesFor(
        [{ kind: 'hide', rule: '421', unavailable: null, destination: 'battlefield:0' }],
        { instanceId: INSTANCE, names: new Map([[0, 'Bandle Tree']]) },
    );

    assert.equal(entries[0].actionId, `hide:${INSTANCE}:battlefield:0`);
    assert.equal(entries[0].label, 'Cacher vers Bandle Tree (Battlefield 1)');
    assert.equal(LABELS.hide, 'Cacher');
});

test('477.2 — une capacité EMPRUNTÉE se compose avec sa carte prêteuse, et se NOMME par elle', () => {
    const gestures = [
        { kind: 'activate', rule: '377', unavailable: null, abilityIndex: 0 },
        { kind: 'activate', rule: '377', unavailable: null, abilityIndex: 0, borrowedCardId: 'ogn-011-298' },
        { kind: 'activate', rule: '377', unavailable: null, abilityIndex: 0, borrowedCardId: 'sfd-001-221' },
    ];
    const entries = entriesFor(gestures, {
        instanceId: INSTANCE,
        cardNames: new Map([['ogn-011-298', 'Prêteuse Une']]),
    });

    assert.equal(entries[0].actionId, `activate:${INSTANCE}:0`, 'la capacité imprimée garde sa forme');
    assert.equal(entries[1].actionId, `activate:${INSTANCE}:borrowed:ogn-011-298:0`);
    assert.equal(entries[2].actionId, `activate:${INSTANCE}:borrowed:sfd-001-221:0`);
    assert.equal(entries[1].label, 'Activer — capacité de Prêteuse Une', 'le nom SERVI de la prêteuse');
    assert.equal(entries[2].label, 'Activer — capacité de sfd-001-221', 'sans nom décrit, l’identifiant, jamais un libellé');
    assert.equal(new Set(entries.slice(0, 3).map((entry) => entry.label)).size, 3, 'deux prêteurs de même rang, deux entrées');
    assert.equal(
        activateActionId(INSTANCE, 2, 'ogn-011-298'),
        `activate:${INSTANCE}:borrowed:ogn-011-298:2`,
        'la grammaire de `RiftboundTurnActions::activateActionId()`',
    );
});

test('chaque coût additionnel servi a son entrée — `[Repeat]` d’un sort n’a PAS de destination (820)', () => {
    const gestures = [
        { kind: 'play', rule: '353', unavailable: null },
        { kind: 'play', rule: '353', unavailable: null, repeat: true },
        { kind: 'play', rule: '353', unavailable: null, destination: 'base', additional: true },
        { kind: 'play', rule: '353', unavailable: null, destination: 'base', futur: true },
    ];
    const entries = entriesFor(gestures, { instanceId: INSTANCE });

    assert.equal(entries[0].actionId, `play:${INSTANCE}`);
    assert.equal(entries[1].actionId, `play:${INSTANCE}:repeat`, 'deux segments : un sort n’entre nulle part');
    assert.equal(entries[2].actionId, `play:${INSTANCE}:base:additional`, '356.2.b.1');
    assert.equal(entries[3].actionId, `play:${INSTANCE}:base:futur`, 'un quatrième coût se compose sans une ligne');
    assert.ok(entries[1].label.endsWith('[Repeat]'));
    assert.ok(entries[2].label.endsWith('en payant son coût additionnel'));
    assert.ok(entries[3].label.endsWith('« futur »'), 'un coût inconnu garde sa clef, jamais un silence');
    assert.equal(new Set(entries.slice(0, 4).map((entry) => entry.label)).size, 4, 'quatre formes, quatre libellés');
    assert.equal(declaredCost({ kind: 'play', unavailable: null, destination: 'base' }), null);
});

test('383.3.a / 419.3 — « Jouer — payer » compose `basecost:pay:` et dit le PRIX servi (task-178)', () => {
    // Le serveur ne sert `basecost` que sur la carte que payer fait JOUER (`Flame Chompers` au
    // Trash) : le mot « Jouer » est donc ce qu'il nomme, et le prix est recopié, jamais calculé.
    const chompers = 'p0:ogn-006-298:2';
    const [entry] = entriesFor(
        [{ kind: 'basecost', rule: '383.3.a', unavailable: null, cost: { energy: 0, power: { fury: 1 } } }],
        { instanceId: chompers },
    );

    assert.equal(entry.label, 'Jouer — payer 1 Fury');
    assert.equal(entry.actionId, `basecost:pay:${chompers}`);
    assert.equal(entry.rule, '383.3.a');
    assert.equal(entry.disabled, false);

    // Un prix à deux colonnes (`Immortal Phoenix`, [1][Fury]) se lit comme le panneau de paiement.
    const [phoenix] = entriesFor(
        [{ kind: 'basecost', rule: '383.3.a', unavailable: null, cost: { energy: 1, power: { fury: 1 } } }],
        { instanceId: 'p0:ogn-037-298:0' },
    );
    assert.equal(phoenix.label, 'Jouer — payer 1 Energy · 1 Fury');
});
