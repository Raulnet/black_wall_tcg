/*
 * `public/js/session/turn.js` — la lecture PURE de la zone d'action principale : le bouton est-il
 * offert, quel VERBE porte-t-il, et sinon, que dit-il ?
 *
 * Tranche 3 de la task-19, **étendue par la sous-tranche 5.4 puis par la tranche 6** : le même
 * bouton porte désormais TROIS gestes — la 305 (« Fin de tour »), la passe de Priority de la
 * fenêtre de Réactions (338.1.b, 339, « Passer ») et la passe de Focus d'un Showdown (347.2,
 * « Passer le Focus »). Ce fichier a suivi le module plutôt que d'être recopié à côté, comme les
 * deux cadrages le demandaient : ce qui était vrai de la 305 l'est toujours, avec une colonne de
 * plus à chaque fois.
 *
 * Ce qui est ici est ce qui n'a pas de DOM : la condition d'offre, le verbe retenu, le titre du
 * bouton éteint, et les identifiants envoyés. Le reste — l'envoi, le refus affiché, le bandeau
 * d'alerte posé dans le flux, le bandeau qui se réécrit autour du bouton — est un aller-retour HTTP
 * et du placement de nœuds : ça se garde par `make js-e2e`, sur une partie réelle.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la langue mais les quatre choses dont l'oubli produirait une faute :
 *
 *  - **le bouton n'est offert que quand le serveur dit qu'il attend CE siège** — le `kind` dit quoi,
 *    `awaiting.seat` dit à qui, `viewerSeat` dit qui regarde. L'éteindre n'est pas décider d'une
 *    légalité (`turn.js` `#eteindre-nest-pas-decider`) : c'est rendre `awaiting`, comme la ligne
 *    d'attente le fait déjà en toutes lettres ;
 *  - **les TROIS passes restent trois identifiants** : `pass` finit une phase (305),
 *    `chain:pass_priority` rend la parole sur la Chain (339), `showdown:pass_focus` fait tourner le
 *    Focus (347.2). Les confondre serait une faute de règle — une passe de Priority pendant un
 *    Showdown ne le ferme pas, et la 347.2.a ne compte que les passes de Focus ;
 *  - **le verbe suit l'attente et rien d'autre** : le libellé, le titre et l'identifiant changent
 *    ensemble, parce que c'est un seul contrôle (UX §41, `turn.js` `#un-seul-bouton`) ;
 *  - **le bandeau d'alerte n'est posé que pour le siège attendu**, et sa règle vient du SERVEUR :
 *    l'écran ne compose pas le numéro d'un moment qu'il n'a pas décidé.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { ALERT, END_TURN, PASS_FOCUS, PASS_PRIORITY, turnAction } from '../../../public/js/session/turn.js';

/** Le titre du bouton OFFERT, par verbe — écrits une fois ici, et comparés mot pour mot. */
const TITLES = {
    pass: '305 — passer : ne rien faire, et finir la phase. C’est la dernière décision du tour.',
    reaction: '339 — passer Priority : rendre la parole sans rien jouer. Quand tous ont passé, la Chain résout.',
    showdown: '347.2 — passer le Focus : le rendre sans rien jouer. Quand tous l’ont passé, le Showdown se ferme.',
};

/**
 * Une projection telle que `RiftboundSessionProjection` la sert : le `kind` attendu, le siège
 * attendu, et le siège du spectateur.
 */
function projection({ kind = 'discretionary', seat = 0, viewerSeat = 0, rule = '410.1' } = {}) {
    return {
        seq: 12,
        viewerSeat,
        awaiting: { kind, seat, rule },
        seats: [
            { index: 0, name: 'Joueur' },
            { index: 1, name: 'CPU' },
        ],
    };
}

test('les identifiants sont ceux du moteur, et ce sont TROIS identifiants distincts', () => {
    // `RiftboundTurnEngine::PASS`, `ChainProcess::PASS_PRIORITY` et
    // `RiftboundTurnActions::PASS_FOCUS`. Ils sont COMPOSÉS et non cherchés dans `legalActions` —
    // pas une ligne de ce dossier ne nomme ce champ — mais la grammaire reste celle du moteur : un
    // humain doit écrire dans le journal exactement ce qu'une politique CPU y écrit
    // (`pass_always` pour la deuxième, `pass_focus_always` pour la troisième).
    assert.equal(END_TURN, 'pass');
    assert.equal(PASS_PRIORITY, 'chain:pass_priority');
    assert.equal(PASS_FOCUS, 'showdown:pass_focus');
    assert.equal(new Set([END_TURN, PASS_PRIORITY, PASS_FOCUS]).size, 3);
    // Ni `main:pass`, ni `end_turn` : 305 termine « the current phase or step of the turn », donc
    // l'identifiant n'est pas clefé sur une phase.
    assert.ok(!END_TURN.includes(':'));
});

test('chaque attente sort SON identifiant, et jamais celui d’une autre passe', () => {
    // Le défaut à ne pas écrire est de brancher deux fenêtres sur le même identifiant : la 347.2
    // ferme le Showdown, la 339 non, et la 305 finit une phase. Une seule table les tient, donc ce
    // test la lit dans le sens qui compte — genre par genre.
    const kinds = ['discretionary', 'reaction', 'showdown', 'mulligan', 'pay', 'target', 'none'];
    const produced = Object.fromEntries(kinds.map((kind) => [kind, turnAction(projection({ kind })).actionId]));

    assert.deepEqual(produced, {
        discretionary: END_TURN,
        reaction: PASS_PRIORITY,
        showdown: PASS_FOCUS,
        mulligan: null,
        pay: null,
        target: null,
        none: null,
    });
});

test('il est OFFERT quand la Main Phase attend ce siège-ci (410.1) — « Fin de tour »', () => {
    const control = turnAction(projection());

    assert.equal(control.enabled, true);
    assert.equal(control.actionId, END_TURN);
    assert.equal(control.label, 'Fin de tour');
    // Il cite sa règle au survol, jamais dans une puce : « quand ai-je le droit de finir mon tour ? »
    // est une question que le libellé ferme (décision Raulnet reprise de l'ancien bandeau).
    assert.equal(control.title, TITLES.pass);
    // Aucun bandeau hors de la fenêtre : il annonce un MOMENT, et celui-ci n'en est pas un.
    assert.equal(control.alert, null);
});

test('il est OFFERT quand la fenêtre de Réactions attend ce siège-ci (309.1.a) — « Passer »', () => {
    const control = turnAction(projection({ kind: 'reaction', rule: '309.1.a' }));

    assert.equal(control.enabled, true);
    // 339 et pas 305 : le MÊME nœud, un autre geste (`turn.js` `#un-seul-bouton`).
    assert.equal(control.actionId, PASS_PRIORITY);
    assert.equal(control.label, 'Passer');
    assert.equal(control.title, TITLES.reaction);
});

test('le bandeau d’alerte accompagne la fenêtre, et sa règle vient du SERVEUR', () => {
    // UX §39 / RFT-UX-008 : « impossible à rater ». Le numéro n'est pas une constante de l'écran —
    // c'est `awaiting.rule`, donc ce que le moteur dit du moment qu'il ouvre.
    const control = turnAction(projection({ kind: 'reaction', rule: '309.1.a' }));

    assert.deepEqual(control.alert, { text: ALERT, rule: '309.1.a' });
    assert.equal(ALERT, 'Vous pouvez réagir');
});

test('le bandeau n’est PAS posé pour l’adversaire de la fenêtre', () => {
    // Son information à lui est « qui a Priority », et la ligne d'attente la porte déjà. Lui
    // annoncer qu'il peut réagir serait faux : la 312.1 ne lui donne aucune parole.
    const control = turnAction(projection({ kind: 'reaction', seat: 1, viewerSeat: 0, rule: '309.1.a' }));

    assert.equal(control.enabled, false);
    assert.equal(control.alert, null);
    assert.equal(control.title, 'attend CPU — reaction (309.1.a)');
});

test('une fenêtre sans règle servie garde son bandeau, sans puce', () => {
    // La puce est une citation : pas de numéro, pas de citation. Taire le bandeau entier ferait
    // disparaître l'information principale pour l'absence de l'accessoire.
    const control = turnAction(projection({ kind: 'reaction', rule: null }));

    assert.deepEqual(control.alert, { text: ALERT, rule: null });
});

test('il est ÉTEINT quand le moteur attend l’AUTRE siège, et son titre dit lequel', () => {
    const control = turnAction(projection({ kind: 'mulligan', seat: 1, rule: '117' }));

    assert.equal(control.enabled, false);
    assert.equal(control.actionId, null);
    // Le libellé de repli est celui de la 305 : c'est ce que le bouton redeviendra le plus souvent,
    // et un bouton éteint sans mot ne dirait pas de quoi il parle.
    assert.equal(control.label, 'Fin de tour');
    // La ligne d'attente elle-même, avec sa règle : deux formulations du même fait finiraient par se
    // contredire, et un joueur qui survole un bouton mort mérite la phrase exacte que l'écran
    // affiche déjà juste à côté.
    assert.equal(control.title, 'attend CPU — mulligan (117)');
});

test('un siège que la projection ne nomme pas reste DÉSIGNABLE', () => {
    // Le repli de `seatName()` est l'index et non un tiret : la ligne d'attente doit pouvoir dire
    // qui l'on attend même quand la projection ne sert pas son nom.
    const anonymous = projection({ kind: 'mulligan', seat: 1, rule: '117' });
    anonymous.seats = [];

    assert.equal(turnAction(anonymous).title, 'attend siège 1 — mulligan (117)');
});

test('même en Main Phase, il reste éteint si c’est le tour d’en face', () => {
    // `viewerSeat` est SERVI et non deviné : la Priority passe au joueur suivant dès qu'une Chain
    // existe (312.2.d), donc « le joueur du tour » serait une déduction fausse au premier sort joué.
    const control = turnAction(projection({ seat: 1, viewerSeat: 0 }));

    assert.equal(control.enabled, false);
    assert.equal(control.title, 'attend CPU — discretionary (410.1)');
});

test('il est OFFERT quand un Showdown attend ce siège-ci (308.1.a) — « Passer le Focus »', () => {
    // 347.2, la TROISIÈME passe (tranche 6). Le libellé nomme le Focus plutôt que de dire
    // « Passer » tout court : c'est le mot de la règle, et c'est ce qui distingue ce geste de celui
    // de la fenêtre de Réactions pour un joueur qui vient de le voir.
    const control = turnAction(projection({ kind: 'showdown', rule: '347' }));

    assert.equal(control.enabled, true);
    assert.equal(control.actionId, PASS_FOCUS);
    assert.equal(control.label, 'Passer le Focus');
    assert.equal(control.title, TITLES.showdown);
    // AUCUN bandeau : `.rb-bd-turn__alert` annonce « tu as une réponse » (309.1.a), et le Showdown
    // a déjà ses deux repères servis — `data-state` sur le plateau, la bande du bandeau.
    assert.equal(control.alert, null);
});

test('le Showdown d’en face l’éteint, et son titre dit qui l’on attend', () => {
    // Le Focus est un droit exclusif (347) : le siège qui ne l'a pas ne passe rien. C'est la même
    // condition que partout ici — `awaiting.seat` contre `viewerSeat` —, et l'éteindre n'est pas
    // décider d'une légalité (`turn.js` `#eteindre-nest-pas-decider`).
    const control = turnAction(projection({ kind: 'showdown', seat: 1, viewerSeat: 0, rule: '347' }));

    assert.equal(control.enabled, false);
    assert.equal(control.actionId, null);
    assert.equal(control.title, 'attend CPU — showdown (347)');
});

test('aucune autre attente ne l’offre, `pay` et `target` comprises', () => {
    for (const kind of ['mulligan', 'pay', 'target', 'order_triggers', 'choice']) {
        const control = turnAction(projection({ kind }));

        assert.equal(control.enabled, false, `offert sur ${kind}`);
        assert.equal(control.alert, null, `alerte sur ${kind}`);
    }
});

test('`none` l’éteint, et son titre n’invente aucun siège', () => {
    // `none` n'a ni siège ni règle, et c'est la forme de son aveu : tour adverse, moteur qui a une
    // tâche, ou partie finie. « attend le siège null » serait une phrase fausse pour une donnée juste.
    const nobody = { seq: 3, viewerSeat: 0, awaiting: { kind: 'none', seat: null, rule: null }, seats: [] };
    const control = turnAction(nobody);

    assert.equal(control.enabled, false);
    assert.equal(control.title, 'n’attend personne — none');
});

test('une projection absente n’offre rien plutôt que de lever', () => {
    // La boucle de pas rend `null` quand la lecture d'état a échoué : le toast porte déjà le
    // pourquoi, et le bouton doit simplement ne rien promettre.
    for (const empty of [null, undefined, {}]) {
        const control = turnAction(empty);

        assert.equal(control.enabled, false);
        assert.equal(control.actionId, null);
        assert.equal(control.alert, null);
    }
});
