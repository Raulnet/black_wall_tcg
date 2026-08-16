/*
 * `public/js/session/turn.js` — la lecture PURE de la 305 : le bouton est-il offert, et sinon, que
 * dit-il ?
 *
 * Tranche 3 de la task-19. Ce qui est ici est ce qui n'a pas de DOM : la condition d'offre, le
 * titre du bouton éteint, et l'identifiant envoyé. Le reste — l'envoi, le refus affiché, le bandeau
 * qui se réécrit autour du bouton — est un aller-retour HTTP et du placement de nœuds : ça se garde
 * par `make js-e2e`, sur une partie réelle.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la langue mais les trois choses dont l'oubli produirait une faute :
 *
 *  - **le bouton n'est offert que quand le serveur dit qu'il attend CE siège** — le `kind` dit quoi,
 *    `awaiting.seat` dit à qui, `viewerSeat` dit qui regarde. L'éteindre n'est pas décider d'une
 *    légalité (`turn.js` `#eteindre-nest-pas-decider`) : c'est rendre `awaiting`, comme la ligne
 *    d'attente le fait déjà en toutes lettres ;
 *  - **une attente `reaction` ou `showdown` l'éteint** : ce sont deux AUTRES passes (339, 347.2), et
 *    les confondre serait une faute de règle — une passe de Priority pendant un Showdown ne ferme
 *    pas le Showdown. Ce test est ce qui empêchera de brancher ce bouton dessus « en passant » ;
 *  - **l'identifiant est celui du moteur**, `pass` sans suffixe (`RiftboundTurnEngine::PASS`), pour
 *    qu'un humain produise la même trace qu'une machine dans `session_decisions`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { END_TURN, endTurnControl } from '../../../public/js/session/turn.js';

/** Le titre du bouton OFFERT — écrit une fois ici, comme dans le module, et comparé mot pour mot. */
const OFFERED = '305 — passer : ne rien faire, et finir la phase. C’est la dernière décision du tour.';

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

test('l’identifiant envoyé est `pass`, celui du moteur, sans suffixe', () => {
    // `RiftboundTurnEngine::PASS`. Il est COMPOSÉ et non cherché dans `legalActions` — pas une ligne
    // de ce dossier ne nomme ce champ — mais la grammaire reste celle du moteur : un humain doit
    // écrire dans le journal exactement ce qu'une politique CPU y écrit.
    assert.equal(END_TURN, 'pass');
    // Ni `main:pass`, ni `end_turn` : 305 termine « the current phase or step of the turn », donc
    // l'identifiant n'est pas clefé sur une phase.
    assert.ok(!END_TURN.includes(':'));
});

test('il est OFFERT quand la Main Phase attend ce siège-ci (410.1)', () => {
    const control = endTurnControl(projection());

    assert.equal(control.enabled, true);
    // Il cite sa règle au survol, jamais dans une puce : « quand ai-je le droit de finir mon tour ? »
    // est une question que le libellé ferme (décision Raulnet reprise de l'ancien bandeau).
    assert.equal(control.title, OFFERED);
});

test('il est ÉTEINT quand le moteur attend l’AUTRE siège, et son titre dit lequel', () => {
    const control = endTurnControl(projection({ kind: 'mulligan', seat: 1, rule: '117' }));

    assert.equal(control.enabled, false);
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

    assert.equal(endTurnControl(anonymous).title, 'attend siège 1 — mulligan (117)');
});

test('même en Main Phase, il reste éteint si c’est le tour d’en face', () => {
    // `viewerSeat` est SERVI et non deviné : la Priority passe au joueur suivant dès qu'une Chain
    // existe (312.2.d), donc « le joueur du tour » serait une déduction fausse au premier sort joué.
    const control = endTurnControl(projection({ seat: 1, viewerSeat: 0 }));

    assert.equal(control.enabled, false);
    assert.equal(control.title, 'attend CPU — discretionary (410.1)');
});

test('`reaction` et `showdown` l’éteignent — ce sont deux AUTRES passes', () => {
    // 339 et 347.2. Les confondre ferait qu'une passe de Priority pendant un Showdown le fermerait ;
    // leurs gestes viendront avec les tranches 5 et 6, et ce bouton n'en portera aucun.
    for (const [kind, rule] of [['reaction', '338.1'], ['showdown', '347']]) {
        const control = endTurnControl(projection({ kind, rule }));

        assert.equal(control.enabled, false, `offert sur ${kind}`);
        assert.equal(control.title, `attend Joueur — ${kind} (${rule})`);
    }
});

test('aucune autre attente ne l’offre, `pay` et `target` comprises', () => {
    for (const kind of ['mulligan', 'pay', 'target', 'order_triggers', 'choice']) {
        assert.equal(endTurnControl(projection({ kind })).enabled, false, `offert sur ${kind}`);
    }
});

test('`none` l’éteint, et son titre n’invente aucun siège', () => {
    // `none` n'a ni siège ni règle, et c'est la forme de son aveu : tour adverse, moteur qui a une
    // tâche, ou partie finie. « attend le siège null » serait une phrase fausse pour une donnée juste.
    const nobody = { seq: 3, viewerSeat: 0, awaiting: { kind: 'none', seat: null, rule: null }, seats: [] };
    const control = endTurnControl(nobody);

    assert.equal(control.enabled, false);
    assert.equal(control.title, 'n’attend personne — none');
});

test('une projection absente n’offre rien plutôt que de lever', () => {
    // La boucle de pas rend `null` quand la lecture d'état a échoué : la boîte d'erreur porte déjà le
    // pourquoi, et le bouton doit simplement ne rien promettre.
    for (const empty of [null, undefined, {}]) {
        assert.equal(endTurnControl(empty).enabled, false);
    }
});
