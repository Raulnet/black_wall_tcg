/*
 * `session-journal.js` — le repli des gestes de rune (décision Raulnet, 2026-08-16).
 *
 * Converti de `SessionPlayPageTest::test_the_journal_folds_rune_gestures_without_swallowing_a_payment`,
 * qui lisait quatre chaînes dans la source. Trois des quatre disciplines qu'il gardait sont ici des
 * faits ; la quatrième — le résumé qui porte les rangs — vit dans `folded()`, qui construit un
 * `<details>` et reste donc en lecture de source.
 *
 * Deux `export` ont été ajoutés dans le module pour ce fichier (`foldable`, `runeGesture`), et rien
 * d'autre : les deux fonctions étaient déjà pures et au niveau module.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { foldable, runeGesture } from '../../../public/js/session-journal.js';

test('les quatre verbes de la 164.2 / 429.2 se replient', () => {
    for (const verb of ['exhaust', 'recycle', 'ready', 'takeback']) {
        assert.equal(runeGesture(`add:${verb}:p0:rune-3:0`), true, `verbe non replié : ${verb}`);
    }
});

test('un cinquième verbe reste AFFICHÉ plutôt que de disparaître dans un filtre trop large', () => {
    // La liste est fermée et recopiée de `RiftboundTurnActions` : mieux vaut une ligne de trop
    // qu'un geste inventé plus tard qui s'évaporerait sans que personne ne le voie.
    assert.equal(runeGesture('add:channel:p0:rune-3:0'), false);
});

test('rule 444 — le PAIEMENT n’est jamais replié, et ce n’est pas une exception écrite', () => {
    // `pay:{rang}` porte son propre préfixe. Le piège aurait été de filtrer sur le MODE consommé,
    // qui emploie exprès les mêmes verbes (`PaymentMode`) pour qu'un journal n'ait pas deux mots
    // par geste selon qu'il a été fait à la main ou en payant.
    assert.equal(runeGesture('pay:0'), false);
    assert.equal(runeGesture('exhaust:p0:rune-3:0'), false, 'le verbe seul n’est pas un geste `add:`');
});

test('l’identifiant d’instance garde ses deux-points — la découpe s’arrête au premier', () => {
    // `split(':', 3)` TRONQUE en JavaScript au lieu de garder le reste : c'est le piège que
    // `RiftboundTurnActions::parse()` documente côté serveur, et le module le contourne à la main.
    assert.equal(runeGesture('add:exhaust:p0:rune-3:0'), true);
    // Sans le contrôle « il reste quelque chose derrière », celui-ci passerait pour un geste.
    assert.equal(runeGesture('add:exhaust:'), false);
    assert.equal(runeGesture('add:exhaust'), false);
    assert.equal(runeGesture('add::p0:rune-3:0'), false);
});

test('runeGesture ne lève sur rien de ce que le journal peut servir', () => {
    assert.equal(runeGesture(null), false);
    assert.equal(runeGesture(undefined), false);
    assert.equal(runeGesture(42), false);
});

test('un geste REFUSÉ par une règle ne se replie jamais', () => {
    // Un siège qui butte trois fois sur la 415.1 est un défaut d'interface, et ce tiroir est le
    // seul endroit qui le montre. Le replier ferait passer le défaut pour du bruit.
    const accepted = { outcome: 'accepted', actionId: 'add:exhaust:p0:rune-3:0' };
    const refused = { outcome: 'refused', actionId: 'add:exhaust:p0:rune-3:0' };

    assert.equal(foldable(accepted), true);
    assert.equal(foldable(refused), false);
});

test('une décision réelle reste dépliée quelle que soit son issue', () => {
    assert.equal(foldable({ outcome: 'accepted', actionId: 'play:p0:hand-0:0:base' }), false);
    assert.equal(foldable({ outcome: 'accepted', actionId: 'declared:0,2' }), false);
});
