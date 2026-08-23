/*
 * `public/js/session/discard.js` — la composition PURE d'une défausse (422.1.a) : « ce que l'attente
 * sert + la carte désignée → identifiant ».
 *
 * Tranche 7b de la task-19. Ce qui est ici est ce qui n'a pas de DOM. Le reste — la carte de main
 * qui s'allume, le glissé vers la défausse, la porte du PLAY qui lui est retirée — est un vrai geste
 * de navigateur et se garde par `make js-e2e`.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la grammaire pour elle-même mais quatre choses dont l'oubli produirait
 * une faute :
 *
 *  - **le rang vient de l'attente et de nulle part ailleurs**, comme pour une cible : un rang
 *    d'instruction n'est pas devinable ;
 *  - **le rang vient EN PREMIER** — `explode(':', $id, 3)` côté serveur, un `instanceId` portant
 *    lui-même des deux-points ;
 *  - **un `detail` ABSENT ne compose rien.** C'est la moitié du ⚖️ n°1 vue du navigateur : la
 *    projection omet le champ pour le siège qui n'est pas attendu, donc l'écran de l'adversaire
 *    n'a physiquement pas de quoi répondre — et il ne doit pas inventer un rang par défaut ;
 *  - **la ligne d'attente dit COMBIEN il en reste** (422.5), ce qu'une ligne de ciblage n'a pas à
 *    dire : « Discard 2 » pose deux questions successives.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { CHOICE, candidateIds, choiceAction, choiceActionId } from '../../../public/js/session/discard.js';
import { discardLine } from '../../../public/js/session/translate.js';

/** Ce que l'attente sert sous `kind: choice` — quatre clefs, `RiftboundSessionProjection` `#detail-de-defausse`. */
const DETAIL = {
    stepIndex: 0,
    remaining: 1,
    source: { instanceId: 'p0:ogn-003-298:0', cardId: 'ogn-003-298', name: 'Chemtech Enforcer' },
    candidates: [
        { instanceId: 'p0:ogn-175-298:0', cardId: 'ogn-175-298', name: 'Shipyard Skulker' },
        { instanceId: 'p0:ogn-049-298:0', cardId: 'ogn-049-298', name: 'Playful Phantom' },
    ],
};

test('la grammaire est celle du moteur — `choice:{stepIndex}:{instance}`', () => {
    // `RiftboundChoiceActions::actionId()`, mot pour mot. Le verbe nomme l'ATTENTE et non le geste :
    // la défausse est ce que la 422.1 fait de la réponse.
    assert.equal(CHOICE, 'choice');
    assert.equal(choiceActionId(0, 'p0:ogn-175-298:0'), 'choice:0:p0:ogn-175-298:0');
    assert.equal(choiceActionId(3, 'p0:main-3:0'), 'choice:3:p0:main-3:0');
});

test('le rang vient du DÉTAIL, et sans lui rien ne se compose', () => {
    assert.equal(choiceAction(DETAIL, 'p0:ogn-049-298:0'), 'choice:0:p0:ogn-049-298:0');

    // `null` — c'est exactement ce que le siège d'en face reçoit : le champ est ABSENT de sa
    // réponse (⚖️ n°1), donc son écran n'a rien à composer et n'invente pas un rang par défaut.
    assert.equal(choiceAction(null, 'p0:ogn-049-298:0'), null);
    assert.equal(choiceAction(undefined, 'p0:ogn-049-298:0'), null);
    assert.equal(choiceAction({}, 'p0:ogn-049-298:0'), null);
});

test('un rang non entier ou négatif ne compose rien', () => {
    // Un serveur qui servirait autre chose qu'un entier est un défaut, et composer
    // `choice:undefined:…` l'enverrait sous la forme d'un refus dont personne ne saurait l'origine.
    assert.equal(choiceAction({ stepIndex: '0' }, 'p0:a:0'), null);
    assert.equal(choiceAction({ stepIndex: -1 }, 'p0:a:0'), null);
    assert.equal(choiceAction({ stepIndex: 1.5 }, 'p0:a:0'), null);
});

test('aucune instance, aucun identifiant', () => {
    assert.equal(choiceAction(DETAIL, null), null);
    assert.equal(choiceAction(DETAIL, ''), null);
});

test('les candidates se lisent, et rien ne les filtre', () => {
    const ids = candidateIds(DETAIL);

    assert.equal(ids.size, 2);
    assert.ok(ids.has('p0:ogn-175-298:0'));
    assert.ok(ids.has('p0:ogn-049-298:0'));

    // Un détail absent — le cas du spectateur d'en face — n'offre rien plutôt que de lever.
    assert.equal(candidateIds(null).size, 0);
    assert.equal(candidateIds({ candidates: 'nope' }).size, 0);
});

test('la ligne d’attente dit qui demande, l’instruction, et COMBIEN il en reste', () => {
    const line = discardLine(DETAIL);

    // Le +1 est un choix d'affichage, comme pour un Battlefield et comme pour une cible.
    assert.equal(line.text, '« Chemtech Enforcer » défausse — instruction 1, 1 carte à désigner');
    assert.equal(line.remaining, 1);
    assert.equal(line.step, 0);
});

test('« Discard 2 » se lit au pluriel, et c’est la 422.5 qui l’impose', () => {
    // Ce que `targetLine()` n'a pas à dire : une attente `target` pose UNE question par instruction,
    // une défausse en pose X. Sans ce nombre, l'écran ferait croire à la dernière à chaque fois.
    const line = discardLine({ ...DETAIL, stepIndex: 2, remaining: 2 });

    assert.equal(line.text, '« Chemtech Enforcer » défausse — instruction 3, 2 cartes à désigner');
    assert.equal(line.remaining, 2);
});

test('un détail vide se dit quand même, plutôt que de disparaître', () => {
    // Même stance que `remainingCostLine()` : un état que le moteur ne sert pas doit rester
    // visible: une ligne muette se lirait comme un rendu qui a échoué.
    const line = discardLine({});

    assert.equal(line.text, '« la carte qui demande » défausse');
    assert.equal(line.remaining, 0);
    assert.equal(line.step, null);
});
