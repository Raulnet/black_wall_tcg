/*
 * `public/js/session/journal.js` — la lecture PURE du journal des décisions (tranche 8, task-19).
 *
 * Ce qui est ici est ce qui n'a pas de DOM, et c'est presque tout ce que ce module décide : **la
 * dérive du plan**, la table des plans courants, et l'aplatissement d'un `detail`. Le reste — le
 * tiroir qui s'ouvre, la requête qui part, les lignes qui apparaissent — est du placement de nœuds
 * et un aller-retour HTTP : ça se garde par `make js-e2e`, sur une partie réelle.
 *
 * <a id="pourquoi-la-derive"></a>
 * **La dérive du plan est le temps 3 du cycle du plan**, et c'est la première fois qu'un écran le
 * rend. `.agent/plan-de-deck.md` l'écrit depuis la task-15 : une ligne de mulligan doit pouvoir lire
 * « a écarté 2, sous le plan *X* version *V* » — **et signaler une version qui n'est plus celle du
 * fichier ». Les deux moitiés sont SERVIES (`detail.plan` par la décision, `seats[i].plan` par la
 * projection depuis le ⚖️ n°1 de la tranche 8), et le tiroir compare **deux chaînes**. Rien n'est
 * dérivé ici, ce qui est exactement ce que ce test verrouille : il n'y a pas de `.playbook.json` à
 * lire, pas d'empreinte à recalculer, et aucun jugement sur laquelle des deux versions est la bonne.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { Drift, driftOf, plansOf, summarise } from '../../../public/js/session/journal.js';

test('deux chaînes identiques : ce plan est encore celui du dépôt', () => {
    assert.equal(
        driftOf({ slug: 'zed_lex_1', version: 'abc' }, { slug: 'zed_lex_1', version: 'abc' }),
        Drift.Aligned,
    );
});

test('deux versions du MÊME plan qui diffèrent : la dérivation a bougé sous la partie', () => {
    // C'est le cas que la task-15 a rendu détectable : `decided_by` nomme le critère, jamais le
    // fichier ni sa version — or un critère se compare au playbook COURANT, ce qui cesse d'être
    // juste dès la première re-dérivation.
    assert.equal(
        driftOf({ slug: 'zed_lex_1', version: 'abc' }, { slug: 'zed_lex_1', version: 'def' }),
        Drift.Drifted,
    );
});

test('le siège ne suit PLUS aucun plan : c’est une dérive, pas une absence de question', () => {
    // Arrivé au corpus, et mesuré : le bornage du ⚖️ n°1 de la task-14 a fait perdre leur chaîne à
    // QUATRE decks sous des listes inchangées. Une décision qui cite un plan que le dépôt ne dérive
    // plus est précisément l'écart que le temps 3 cherche.
    assert.equal(driftOf({ slug: 'zed_lex_1', version: 'abc' }, null), Drift.Drifted);
    assert.equal(driftOf({ slug: 'zed_lex_1', version: 'abc' }, undefined), Drift.Drifted);
});

test('deux plans DIFFÉRENTS : la dérive se lit sur le slug, sans regarder les versions', () => {
    // Ce n'est plus le même plan : comparer les empreintes de deux fichiers distincts ne répondrait
    // à aucune question.
    assert.equal(
        driftOf({ slug: 'zed_lex_1', version: 'abc' }, { slug: 'lux_infinite_combo', version: 'abc' }),
        Drift.Drifted,
    );
});

test('une version qui manque n’est pas une dérive — elle est INCOMPARABLE', () => {
    // Un playbook antérieur à la task-15 n'a pas d'empreinte (`derivedFrom.contentFingerprint`), et
    // `RiftboundSeatPlanView` sert alors `version: null` tel quel. Affirmer un écart entre une
    // absence et une chaîne serait inventer une mesure ; le dire est la seule conduite honnête.
    assert.equal(driftOf({ slug: 'a', version: null }, { slug: 'a', version: 'abc' }), Drift.Unknown);
    assert.equal(driftOf({ slug: 'a', version: 'abc' }, { slug: 'a', version: null }), Drift.Unknown);
    assert.equal(driftOf({ slug: 'a', version: null }, { slug: 'a', version: null }), Drift.Unknown);
});

test('les plans courants se lisent par SIÈGE, et un siège sans plan n’entre pas dans la table', () => {
    // La clef est ABSENTE quand le siège ne suit aucun plan (⚖️ n°1) — un humain, un `behaviour`
    // nommé, un deck sans playbook. La table le reproduit : `has()` répond non, et le tiroir tombe
    // sur `Drifted` s'il avait une décision à comparer.
    const plans = plansOf({
        seats: [
            { index: 0, plan: { slug: 'zed_lex_1', version: 'abc' } },
            { index: 1 },
        ],
    });

    assert.deepEqual(plans.get(0), { slug: 'zed_lex_1', version: 'abc' });
    assert.equal(plans.has(1), false);
});

test('une projection absente ou sans sièges donne une table vide, jamais une levée', () => {
    for (const nothing of [null, undefined, {}, { seats: [] }]) {
        assert.equal(plansOf(nothing).size, 0);
    }
});

test('le `detail` d’un mulligan se lit — les cartes écartées et les repiochées', () => {
    // Ce que `session_decisions.detail` porte depuis `2dfd3d3` : le `MulliganOutcome` complet, que
    // le snapshot ne porte PAS (il ne dit que `mulliganedSeats`). Chercher l'un à la place de
    // l'autre a déjà fait conclure trois textes à un trou qui n'existait pas.
    assert.equal(
        summarise({ setAside: ['ogn-101-298'], drawn: ['ogn-007-298', 'ogn-008-298'] }),
        'écartées : ogn-101-298 · repiochées : ogn-007-298, ogn-008-298',
    );
});

test('le `plan` n’est PAS une valeur de plus — il porte sa propre marque de dérive', () => {
    // Le rendre ici en ferait une chaîne parmi d'autres, et la comparaison de versions n'aurait plus
    // d'endroit où s'accrocher.
    assert.equal(summarise({ plan: { slug: 'zed_lex_1', version: 'abc' } }), '');
});

test('une clef INCONNUE n’est pas jetée — elle s’imprime brute', () => {
    // C'est la seule conduite acceptable pour un outil de mise au point : un `detail` qui gagnerait
    // un champ apparaîtrait à l'écran au lieu de disparaître. La table `DETAIL_LABELS` nomme ce
    // qu'elle connaît, elle ne filtre pas.
    assert.equal(summarise({ quelqueChoseDeNeuf: 7 }), 'quelqueChoseDeNeuf : 7');
});

test('la reprise de la 444.2.a se lit en entier — d’où, quelles runes, et ce qui est parti avec', () => {
    // L'état d'après une reprise est exactement l'état d'avant la pose : sans cette ligne, rien ne
    // dirait qu'une carte a été posée puis reprise (`.agent/database.md`).
    assert.equal(
        summarise({
            origin: 'hand',
            returned: { readied: ['p0:rune:0'], takenBack: [] },
            undone: ['p0:trigger:0'],
        }),
        'revenue de : hand · runes rendues : readied=p0:rune:0 takenBack=— · défait : p0:trigger:0',
    );
});

test('un `detail` vide, nul, ou non-objet ne dit rien plutôt que d’inventer', () => {
    for (const nothing of [null, undefined, {}, 'texte', 7]) {
        assert.equal(summarise(nothing), '');
    }
});
