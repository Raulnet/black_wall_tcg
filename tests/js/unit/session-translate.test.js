/*
 * `public/js/session/translate.js` — les traductions pures de la vue de partie.
 *
 * Elles sont dans un module à elles précisément pour être ici : ce sont des fonctions sans DOM,
 * donc éprouvables sans navigateur, et ce sont les seules décisions d'affichage de la tranche 1 de
 * la task-19. Tout le reste du dossier est du placement de nœuds, qui se garde par l'e2e.
 *
 * Ce qu'on éprouve n'est pas la langue (« attend » plutôt que « awaits » est une décision, pas une
 * propriété) mais les quatre choses dont l'oubli produirait une faute :
 *
 *  - **la frontière des initiales est LUE**, jamais recopiée : c'est le rang de `main` dans ce que
 *    le moteur sert, donc une phase insérée avant elle s'abrège toute seule, et une liste qui ne
 *    nommerait plus `main` se réécrit en toutes lettres plutôt qu'en lettres fausses ;
 *  - **un `kind` inconnu est bruyant ET visible** : le cacher ferait disparaître de l'écran la
 *    seule trace de ce que le moteur demandait ;
 *  - **`data-state` est deux mots**, parce que les deux sélecteurs du thème le lisent chacun par un
 *    bout (`[data-state$="closed"]`, `[data-state^="showdown"]`) ;
 *  - **`null` n'est pas `false`** : un champ que la projection ne sert pas ne doit pas se lire
 *    « c'est faux » — c'est la nuance qui a rendu l'arrivée du producteur de Showdown visible.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    AWAITING_KINDS,
    NOTHING_DUE,
    PAID_WITH_LABEL,
    REMAINING_LABEL,
    awaitingLine,
    boardState,
    phaseSegments,
    remainingCostLine,
    sideOf,
    stateBand,
} from '../../../public/js/session/translate.js';

/** La séquence que `Phase::cases()` sert réellement — six, et pas les sept de la maquette. */
const PHASES = ['awaken', 'beginning', 'channel', 'draw', 'main', 'ending'];

test('les quatre phases d’avant la Main s’écrivent par leur INITIALE, les deux autres en toutes lettres', () => {
    const segments = phaseSegments(PHASES, 'channel');

    assert.deepEqual(segments.map((segment) => segment.text), ['A', 'B', 'C', 'D', 'Main', 'Ending']);
    // Le nom complet ne disparaît pas : il reste au survol et pour le lecteur d'écran.
    assert.deepEqual(segments.map((segment) => segment.label), ['Awaken', 'Beginning', 'Channel', 'Draw', 'Main', 'Ending']);
});

test('la frontière est le rang de `main` — une phase insérée avant elle s’abrège sans qu’on y touche', () => {
    const segments = phaseSegments(['awaken', 'upkeep', 'beginning', 'channel', 'draw', 'main'], 'main');

    assert.deepEqual(segments.map((segment) => segment.text), ['A', 'U', 'B', 'C', 'D', 'Main']);
});

test('une séquence SANS `main` se réécrit en toutes lettres, jamais en lettres fausses', () => {
    const segments = phaseSegments(['alpha', 'beta'], 'alpha');

    assert.deepEqual(segments.map((segment) => segment.text), ['Alpha', 'Beta']);
});

test('la phase courante est marquée, celles d’avant sont faites, celles d’après ne sont ni l’un ni l’autre', () => {
    const segments = phaseSegments(PHASES, 'draw');

    assert.deepEqual(segments.map((segment) => segment.done), [true, true, true, false, false, false]);
    assert.deepEqual(segments.map((segment) => segment.current), [false, false, false, true, false, false]);
});

test('une phase que la liste ne porte pas n’allume rien plutôt que de tout marquer « fait »', () => {
    const segments = phaseSegments(PHASES, 'cleanup');

    assert.equal(segments.filter((segment) => segment.done).length, 0);
    assert.equal(segments.filter((segment) => segment.current).length, 0);
});

test('la ligne d’attente cite le siège, le `kind` du moteur et sa règle', () => {
    const line = awaitingLine({ kind: 'mulligan', seat: 0, rule: '117' }, () => 'Jinx Champion Deck');

    assert.equal(line.text, 'attend Jinx Champion Deck — mulligan');
    assert.equal(line.rule, '117');
    assert.equal(line.known, true);
});

test('le `kind` n’est PAS traduit : c’est un identifiant du moteur, donc quelque chose qu’on peut chercher', () => {
    // `.agent/routing.md` en pose la doctrine pour `unplayable` : « le client imprime
    // l'identifiant, il ne le traduit pas et n'en compose aucune phrase ».
    assert.match(awaitingLine({ kind: 'discretionary', seat: 1, rule: '410.1' }, () => 'CPU').text, /discretionary/);
});

test('`none` n’attend PERSONNE, et ne prétend pas attendre le siège `null`', () => {
    const line = awaitingLine({ kind: 'none', seat: null, rule: null }, () => 'jamais appelé');

    assert.equal(line.text, 'n’attend personne — none');
    assert.equal(line.rule, null);
    assert.equal(line.known, true);
});

test('un `kind` hors du vocabulaire fermé est SIGNALÉ et affiché quand même', () => {
    const warned = [];
    const line = awaitingLine({ kind: 'improvise', seat: 0, rule: '?' }, () => 'siège', { warn: (m) => warned.push(m) });

    assert.equal(line.known, false);
    assert.equal(warned.length, 1);
    assert.match(warned[0], /improvise/);
    // Affiché quand même : le cacher ferait disparaître la seule trace de ce que le moteur
    // demandait, et un repli silencieux sur « lecture seule » masquerait un blocage de partie.
    assert.match(line.text, /improvise/);
});

test('les neuf valeurs d’`AwaitingKind` sont connues, y compris les deux sans producteur', () => {
    for (const kind of ['mulligan', 'discretionary', 'reaction', 'showdown', 'target', 'pay', 'none']) {
        assert.equal(AWAITING_KINDS.has(kind), true, `producteur non reconnu : ${kind}`);
    }
    // 382 et 355.3 n'ont aucun producteur aujourd'hui. Les énumérer empêche d'en inventer une
    // dixième, et fait que le jour où l'une arrive l'écran ne la prend pas pour une faute.
    assert.equal(AWAITING_KINDS.has('order_triggers'), true);
    assert.equal(AWAITING_KINDS.has('choice'), true);
    assert.equal(AWAITING_KINDS.size, 9);
});

test('le reste à payer est LU, jamais recalculé — Energy seule', () => {
    // `awaiting.detail` sous `kind: pay` (5.1.3) : le Total Cost moins le pool, borné à 0. Rien ici
    // ne relit le coût imprimé de la carte, et c'est ce qui empêche l'écran d'avoir un second avis.
    const line = remainingCostLine({ energy: 2, power: {} });

    assert.deepEqual(line.parts.map((part) => part.text), ['2 Energy']);
    assert.equal(line.text, `${REMAINING_LABEL} : 2 Energy`);
});

test('un Power seul cite son DOMAINE — 163.2.a, un Power a une couleur', () => {
    const line = remainingCostLine({ energy: 0, power: { fury: 1 } });

    assert.deepEqual(line.parts.map((part) => part.text), ['1 Fury']);
    assert.equal(line.parts[0].domain, 'fury');
    assert.equal(line.parts[0].kind, 'power');
});

test('les deux ensemble : l’Energy d’abord, le Power ensuite', () => {
    // L'ordre est celui du coût (166.1 puis 163.2), et pas celui des clefs d'un objet JSON : c'est
    // la seule chose que cette fonction décide, et elle la décide une fois.
    const line = remainingCostLine({ energy: 2, power: { fury: 1 } });

    assert.equal(line.text, `${REMAINING_LABEL} : 2 Energy · 1 Fury`);
});

test('deux domaines s’écrivent tous les deux — le moteur ne les additionne pas', () => {
    const line = remainingCostLine({ energy: 0, power: { fury: 1, mind: 2 } });

    assert.deepEqual(line.parts.map((part) => part.text), ['1 Fury', '2 Mind']);
});

test('`{energy: 0, power: {}}` s’écrit « rien » et ne se CACHE pas', () => {
    // C'est un état que le moteur ne sert pas — quand le pool couvre, il paie sans insérer de pas —
    // donc le voir doit rester possible : une ligne muette se lirait comme un rendu qui a échoué.
    // Même raison que le `kind` inconnu qu'on affiche quand même.
    assert.deepEqual(remainingCostLine({ energy: 0, power: {} }).parts, []);
    assert.equal(remainingCostLine({ energy: 0, power: {} }).text, `${REMAINING_LABEL} : ${NOTHING_DUE}`);
});

test('un `detail` absent ou tordu ne met JAMAIS `NaN` dans une phrase', () => {
    // Même prudence que le `=== true` d'ailleurs : un champ que le serveur cesserait de servir vaut
    // « rien à payer de ce côté-là », pas un nombre qui n'en est pas un.
    for (const broken of [null, undefined, {}, { energy: null }, { energy: 'deux', power: { fury: null } }]) {
        const line = remainingCostLine(broken);

        assert.deepEqual(line.parts, []);
        assert.ok(!line.text.includes('NaN'), `NaN dans « ${line.text} »`);
    }
});

test('un domaine à zéro n’est pas écrit — le serveur ne le sert pas, et l’écran ne l’invente pas', () => {
    assert.deepEqual(remainingCostLine({ energy: 0, power: { fury: 0 } }).parts, []);
});

test('`data-state` porte les QUATRE valeurs de la 310, en deux mots', () => {
    assert.equal(boardState({ closed: false, showdown: false }), 'neutral open');
    assert.equal(boardState({ closed: true, showdown: false }), 'neutral closed');
    assert.equal(boardState({ closed: false, showdown: true }), 'showdown open');
    assert.equal(boardState({ closed: true, showdown: true }), 'showdown closed');
});

test('un état non servi ne pose AUCUN attribut — `null` n’est pas « neutral open »', () => {
    assert.equal(boardState(null), null);
    assert.equal(boardState(undefined), null);
});

test('un champ `null` se lit « je ne modélise pas la question », jamais « c’est faux »', () => {
    // `showdown` a valu `null` pendant toute une tranche, avant que la task-06 lui donne un
    // producteur. `=== true` est ce qui a rendu le changement de type visible au lieu de muet.
    assert.equal(boardState({ closed: false, showdown: null }), 'neutral open');
});

test('la bande d’état se tait en Neutral Open, et le plus restrictif l’emporte', () => {
    assert.equal(stateBand({ closed: false, showdown: false }), '');
    assert.equal(stateBand({ closed: false, showdown: true }), 'showdown');
    // 309.1.a : en Closed State, seules les Reactions sont ouvertes.
    assert.equal(stateBand({ closed: true, showdown: true }), 'reaction seulement');
    assert.equal(stateBand(null), '');
});

test('le siège 0 est EN BAS, quel que soit celui qu’on tient', () => {
    // Ce qui dépend du spectateur, c'est ce qu'on a le droit de VOIR, et la projection s'en charge
    // en ne décrivant que sa main (108.7, 128). Confondre les deux est le défaut qu'une convention
    // de position avait produit : un humain assis en 1 voyait sa propre main en dos.
    assert.equal(sideOf(0), 'p1');
    assert.equal(sideOf(1), 'p2');
});


/*
 * 357.2 — `paidWith`, la troisième clef de l'attente `pay` (task-29 tranche 2, rendue par la
 * task-32). Le docblock de `remainingCostLine()` l'annonçait depuis la 5.1.3 : « *la 357.2 posera
 * un jour un `discard` ou un `kill` à côté de ces deux clefs* ». Ces quatre tests sont ce jour-là.
 */

test('357.2 — ce que la SOURCE paie s’écrit à côté de ce qui reste DÛ, jamais mêlé', () => {
    // Les mêler ferait chercher une rune pour un coût qu'aucune rune ne paie : `exhaust` vise la
    // source (414), pas le Rune Pool.
    const line = remainingCostLine({ energy: 1, power: {}, paidWith: ['exhaust'] });

    assert.deepEqual(line.paidWith, ['exhaust']);
    assert.equal(line.text, `${REMAINING_LABEL} : 1 Energy · ${PAID_WITH_LABEL} : exhaust`);

    // Et il reste HORS de `parts` : `chrome.js` y dessine des symboles de domaine, et un `exhaust`
    // n'en a aucun.
    assert.deepEqual(line.parts.map((part) => part.kind), ['energy']);
});

test('357.2 — les identifiants sont IMPRIMÉS, jamais traduits', () => {
    // La doctrine de tout ce fichier : `exhaust` est le mot du moteur, celui que
    // `riftbound:effects:coverage` compte et qu'un joueur peut chercher. Un synonyme d'écran
    // romprait le seul lien entre ce qu'il lit et ce que le dépôt mesure.
    const line = remainingCostLine({ energy: 0, power: {}, paidWith: ['exhaust', 'kill', 'spend_buff'] });

    assert.equal(line.text, `${REMAINING_LABEL} : ${NOTHING_DUE} · ${PAID_WITH_LABEL} : exhaust · kill · spend_buff`);
});

test('la clef ABSENTE n’écrit rien — un coût de carte n’en a aucun', () => {
    // Elle est absente et jamais `[]` côté serveur (`.agent/routing.md`), donc son absence est la
    // réponse : la question ne se pose pas pour une carte, dont le coût n'a que des ressources.
    const line = remainingCostLine({ energy: 1, power: {} });

    assert.deepEqual(line.paidWith, []);
    assert.equal(line.text, `${REMAINING_LABEL} : 1 Energy`);
    assert.ok(!line.text.includes(PAID_WITH_LABEL));
});

test('un `paidWith` que le serveur cesserait de servir ne casse pas la phrase', () => {
    // Même prudence que le `toCount()` d'à côté : un champ mal formé vaut « rien de ce côté-là » et
    // non `undefined` dans une ligne qu'un lecteur d'écran annonce.
    for (const broken of [{ paidWith: null }, { paidWith: 'exhaust' }, {}]) {
        assert.deepEqual(remainingCostLine(broken).paidWith, []);
    }
});
