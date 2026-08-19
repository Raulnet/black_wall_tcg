/*
 * `public/js/session/runes.js` — la composition PURE des quatre gestes de la 164.2, et la lecture
 * des compteurs qui les rendent visibles.
 *
 * Tranche 4 de la task-19. Ce qui est ici est ce qui n'a pas de DOM : « geste + état de la rune →
 * identifiant », « domaine → flottante », et les deux nombres de la case des compteurs. Le reste —
 * le clic qui part, le `422` qui s'affiche, la rune qui se couche à l'écran — est un aller-retour
 * HTTP et du placement de nœuds : ça se garde par `make js-e2e`, sur une partie réelle.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la grammaire pour elle-même mais les quatre choses dont l'oubli
 * produirait une faute :
 *
 *  - **l'état de la rune décide du verbe, et l'état est SERVI.** `exhaust` et `ready` ne sont
 *    jamais ouverts ensemble — une rune est prête ou couchée —, donc le clic gauche est unique et
 *    le navigateur ne choisit pas : il lit `exhausted` tel que la projection le sert ;
 *  - **le clic droit recycle, quel que soit cet état.** 164.2.b coûte la carte elle-même et non son
 *    épuisement, donc une rune déjà couchée se recycle aussi — c'est même la séquence que les
 *    joueurs jouent (`AddAbilities` `#exhausted`), et l'exclure ferait de la plus courante des
 *    suites la seule qu'aucun clic ne puisse défaire ;
 *  - **l'icône d'un domaine sans flottante n'envoie RIEN.** Elle reste un compteur. C'est la seule
 *    chose de ce module qui ressemble à une décision, et c'en est une d'affichage : un bouton dont
 *    le serveur n'a servi aucune cible n'a pas de cible à nommer ;
 *  - **une flottante compte des deux côtés de la barre** (`runes.js` `#les-flottantes-comptent`).
 *    C'est le défaut relevé en jouant le 2026-08-14 : recycler une rune DÉJÀ épuisée retirait son
 *    exemplaire des deux termes, et le compteur retombait à zéro alors que son Energy était encore
 *    dans le pool.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { ADD, Gesture, runeAction, runeActionId, runeTally, takebackAction } from '../../../public/js/session/runes.js';
import { UNPLAY, unplayActionId } from '../../../public/js/session/chain.js';

/** Une rune telle que `RiftboundBaseView::describe()` la sert. */
function rune({ instanceId = 'p0:rune-3:0', exhausted = false, domain = 'fury' } = {}) {
    return { instanceId, cardId: 'ogn-001-298', exhausted, domains: [domain], types: ['rune'] };
}

test('la grammaire est celle du moteur — `add:{verbe}:{instance}`', () => {
    // `RiftboundTurnActions::actionId()`. Elle est COMPOSÉE et non cherchée dans `legalActions` —
    // pas une ligne du dossier ne nomme ce champ — mais elle reste celle du serveur : un humain doit
    // écrire dans `session_decisions` exactement ce qu'une politique CPU y écrit.
    assert.equal(runeActionId('exhaust', 'p0:rune-3:0'), 'add:exhaust:p0:rune-3:0');
    // Un identifiant d'instance contient lui-même des deux-points, et l'identifiant d'action ne les
    // découpe jamais par la gauche côté serveur (`RiftboundTurnActions` `#decoupe`). Rien à faire
    // ici, donc, sinon ne pas les échapper : ce test est ce qui empêchera d'ajouter un jour un
    // `encodeURIComponent` bien intentionné.
    assert.ok(runeActionId('recycle', 'p1:rune-12:2').endsWith('p1:rune-12:2'));
});

test('clic gauche sur une rune PRÊTE : elle s’épuise (164.2.a)', () => {
    assert.equal(runeAction(Gesture.Tap, rune()), 'add:exhaust:p0:rune-3:0');
});

test('clic gauche sur une rune COUCHÉE : l’épuisement s’annule', () => {
    // Ce n'est pas une règle — aucune ne redresse une rune à la demande, 315.1.b le fait à l'Awaken
    // Phase (`runes.js` `#les-annulations`). Le moteur borne l'annulation à son Energy encore
    // intacte ; le front, lui, envoie et laisse dire.
    assert.equal(runeAction(Gesture.Tap, rune({ exhausted: true })), 'add:ready:p0:rune-3:0');
});

test('clic droit : elle se recycle, prête ou couchée', () => {
    // 164.2.b coûte la CARTE (« Recycle this ») et non son épuisement, donc l'état ne change rien.
    for (const exhausted of [false, true]) {
        assert.equal(
            runeAction(Gesture.Recycle, rune({ exhausted })),
            'add:recycle:p0:rune-3:0',
            `recycle refusé sur une rune exhausted=${exhausted}`,
        );
    }
});

test('le clic droit d’une rune reste un RECYCLE — la reprise de 5.3 n’en prend pas la place', () => {
    // Deux écoutes `contextmenu` cohabitent depuis la sous-tranche 5.3 : celle des runes (164.2.b)
    // et celle de la carte Pending (444.2.a). Elles ne peuvent pas se marcher dessus, et c'est
    // STRUCTUREL et non un ordre d'enregistrement — chacune a sa propre marque (`data-rune-gesture`
    // contre `data-unplay`), et une rune n'en porte jamais deux. Ce que ce test tient est l'autre
    // moitié : les deux GRAMMAIRES sont disjointes, donc un geste ne peut pas composer l'action de
    // l'autre. La cohabitation dans un vrai DOM se garde par `make js-e2e`.
    const recycled = runeAction(Gesture.Recycle, rune());

    assert.ok(recycled.startsWith(`${ADD}:`), `« ${recycled} » n’est plus une capacité [Add]`);
    assert.ok(!recycled.startsWith(`${UNPLAY}:`));
    assert.ok(!unplayActionId('p0:rune-3:0').startsWith(`${ADD}:`));
});

test('sans rune, aucun identifiant — et rien qui lève', () => {
    // Le cas ne peut pas venir de l'écran (la marque et la table des runes sont posées par la même
    // passe), et il ne doit pas casser un gestionnaire de clic s'il venait d'ailleurs.
    for (const empty of [null, undefined, {}, { exhausted: true }]) {
        assert.equal(runeAction(Gesture.Tap, empty), null);
    }
});

test('un geste hors du vocabulaire LÈVE plutôt que d’en inventer un', () => {
    // Même stance que `declaredId()` devant une position non entière : ce ne peut être qu'un défaut
    // de ce fichier, et composer `add:undefined:` l'enverrait au serveur sous la forme d'un refus
    // dont personne ne saurait qu'il vient d'ici.
    assert.throws(() => runeAction('tapp', rune()), TypeError);
});

test('l’icône d’un domaine reprend la PREMIÈRE flottante de ce domaine', () => {
    const floating = [
        rune({ instanceId: 'p0:rune-1:0', domain: 'calm' }),
        rune({ instanceId: 'p0:rune-2:0', domain: 'fury' }),
        rune({ instanceId: 'p0:rune-9:0', domain: 'fury' }),
    ];

    // L'ordre est celui du SERVEUR, et il n'y a rien à choisir : deux flottantes d'un même domaine
    // rendent le même Power et sont interchangeables — reprendre l'une ou l'autre remet la même
    // rune sous le même Rune Deck. Ce n'est donc pas une décision de règle.
    assert.equal(takebackAction(floating, 'fury'), 'add:takeback:p0:rune-2:0');
    assert.equal(takebackAction(floating, 'calm'), 'add:takeback:p0:rune-1:0');
});

test('sans flottante de ce domaine, l’icône reste un COMPTEUR', () => {
    const floating = [rune({ instanceId: 'p0:rune-1:0', domain: 'calm' })];

    assert.equal(takebackAction(floating, 'fury'), null);
    assert.equal(takebackAction([], 'calm'), null);
    assert.equal(takebackAction(undefined, 'calm'), null);
});

test('une carte dont le corpus ne dit pas le domaine ne répond à AUCUNE icône', () => {
    // Une rune n'a qu'un domaine (163.2.a) ; `domains: []` veut dire « je ne sais pas », et faire
    // répondre cette rune-là à la première icône venue lui ferait rendre un Power d'une couleur
    // qu'elle n'a pas — le même refus que `RiftboundAddAbilityAction::domain()` côté serveur.
    const floating = [{ instanceId: 'p0:rune-1:0', domains: [] }];

    assert.equal(takebackAction(floating, 'fury'), null);
    assert.equal(takebackAction(floating, ''), null);
    assert.equal(takebackAction(floating, null), null);
});

test('les compteurs lisent la projection : couchées sur TOTAL', () => {
    const seat = {
        index: 0,
        runes: [rune({ instanceId: 'a' }), rune({ instanceId: 'b', exhausted: true })],
        floating: [],
    };

    assert.deepEqual(runeTally(seat), { exhausted: 1, total: 2 });
});

test('une flottante compte des DEUX côtés de la barre', () => {
    // Le défaut relevé en jouant (Raulnet, 2026-08-14) : recycler une rune déjà épuisée la retirait
    // du numérateur ET du dénominateur, donc le compteur retombait à 0/1 alors que l'Energy qu'elle
    // avait produite était toujours dans le pool. Une flottante porte l'état dans lequel elle a
    // QUITTÉ le plateau (`RiftboundBaseView::describeFloating()`), donc recycler ne déplace plus ce
    // compteur, ni dans un sens ni dans l'autre.
    const before = { runes: [rune({ instanceId: 'a' }), rune({ instanceId: 'b', exhausted: true })], floating: [] };
    const after = { runes: [rune({ instanceId: 'a' })], floating: [rune({ instanceId: 'b', exhausted: true })] };

    assert.deepEqual(runeTally(before), runeTally(after));
    assert.deepEqual(runeTally(after), { exhausted: 1, total: 2 });
});

test('un siège sans rune, ou pas servi du tout, compte zéro sur zéro', () => {
    for (const empty of [null, undefined, {}, { runes: [], floating: [] }]) {
        assert.deepEqual(runeTally(empty), { exhausted: 0, total: 0 });
    }
});

test('`exhausted` se lit STRICTEMENT — `null` n’est pas `false`, et rien d’autre n’est `true`', () => {
    // La doctrine de `boardState()` appliquée ici : le jour où un champ redeviendrait `null` faute
    // de producteur, il doit se lire « je ne modélise pas la question ». Une véracité lâche
    // compterait `1` ou `'0'` comme des états.
    const seat = { runes: [{ instanceId: 'a', exhausted: null }, { instanceId: 'b', exhausted: 1 }] };

    assert.deepEqual(runeTally(seat), { exhausted: 0, total: 2 });
    // Et le verbe suit la même lecture : une rune dont l'état n'est pas SERVI `true` s'épuise.
    assert.equal(runeAction(Gesture.Tap, { instanceId: 'a', exhausted: null }), 'add:exhaust:a');
});
