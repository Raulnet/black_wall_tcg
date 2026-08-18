/*
 * `public/js/session/toast.js` — les DÉCISIONS d'une pile de toasts, sans un nœud du DOM.
 *
 * Correctif transversal de la task-19 (§14.2, section 31 du thème). Ce qui est ici est ce qui n'a
 * pas de DOM : le vocabulaire fermé des niveaux, la fusion, le plafond, et le passage d'un résultat
 * d'API à un toast. Le reste — le balisage, le minuteur suspendu au survol, le clic sur la croix —
 * est du placement de nœuds et un aller-retour HTTP : ça se garde par `make js-e2e`, sur une partie
 * réelle.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la langue mais les cinq choses dont l'oubli produirait une faute :
 *
 *  - **le vocabulaire est FERMÉ** — un niveau inconnu lève, il ne retombe pas sur `info`. Même
 *    principe que le `awaiting.kind` de §12.12 : un repli silencieux masquerait le défaut au lieu
 *    de le montrer ;
 *  - **ce qui demande une action ne part pas tout seul** (WCAG 2.2.1) : `error` et `warning` n'ont
 *    aucune durée et sont `alert` ; `success` et `info` durent 5 s et sont `status`. C'est la
 *    différence que la barre de décompte rend visible, donc elle se lit dans la donnée ;
 *  - **la fusion est sur NIVEAU + TEXTE**, jamais sur le seul texte ni sur le code : deux règles
 *    différentes sont deux lignes, et un joueur qui bute trois fois sur la même voit `×3` ;
 *  - **le plafond retire le plus ANCIEN** — jamais le plus récent, que personne n'a encore eu le
 *    temps de lire ;
 *  - **un `409` ne produit RIEN.** L'écran était en retard, l'état qu'il voit est le bon : lui
 *    signaler un problème est ce qui apprend à ignorer les toasts.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { Outcome } from '../../../public/js/session/api.js';
import { ICONS, LEVELS, MAX_STACKED, ToastStack, levelSpec, toastFor } from '../../../public/js/session/toast.js';

test('le vocabulaire est fermé — un niveau inconnu LÈVE', () => {
    assert.deepEqual(Object.keys(LEVELS), ['error', 'warning', 'success', 'info']);

    assert.throws(() => levelSpec('danger'), /niveau de toast inconnu : danger/);
    // Pas de repli sur `info` : un cinquième niveau doit se voir, pas se deviner.
    assert.throws(() => levelSpec(null), /niveau de toast inconnu/);
    // `Object.hasOwn` et pas un simple accès — sans lui, un niveau nommé `constructor` ou
    // `toString` trouverait une valeur héritée d'`Object.prototype` et la table cesserait d'être
    // fermée pour de bon. Le même garde qu'`api.js` pose sur sa table de refus.
    assert.throws(() => levelSpec('constructor'), /niveau de toast inconnu/);
});

test('les quatre signes sont quatre silhouettes, une par niveau', () => {
    // §14.2 : « quatre silhouettes franchement différentes — croix, triangle, coche, I capital ».
    // Le premier jet de l'épreuve donnait le même triangle à l'erreur et à l'avertissement, ce qui
    // annulait exactement le service que le signe rend — et le couple rouge/orange est celui qui
    // fusionne en deutéranopie.
    assert.deepEqual(Object.keys(ICONS), Object.keys(LEVELS));
    assert.equal(new Set(Object.values(ICONS)).size, 4);
});

test('ce qui demande une action ne part pas tout seul (WCAG 2.2.1)', () => {
    for (const level of ['error', 'warning']) {
        assert.equal(levelSpec(level).delay, 0, `${level} ne doit pas avoir de durée`);
        assert.equal(levelSpec(level).role, 'alert');
        assert.equal(levelSpec(level).live, 'assertive');
    }

    for (const level of ['success', 'info']) {
        assert.equal(levelSpec(level).delay, 5000, `${level} doit durer 5 s`);
        assert.equal(levelSpec(level).role, 'status');
        // §12.9 : une partie produit beaucoup d'événements, donc jamais `assertive` pour ce qui
        // n'est pas une interruption légitime.
        assert.equal(levelSpec(level).live, 'polite');
    }
});

test('chaque niveau porte un MOT en plus de sa couleur (§17)', () => {
    // La couleur ne porte jamais le niveau seule : un mot ET un signe.
    for (const level of Object.keys(LEVELS)) {
        assert.ok(levelSpec(level).word.length > 0, `${level} n’a pas de mot`);
    }
});

test('deux fois le même refus font UN toast et un compteur', () => {
    const stack = new ToastStack();

    const first = stack.push('error', 'Ce n’est pas à vous de décider.', '[not_your_seat] · 316.5.b');
    const second = stack.push('error', 'Ce n’est pas à vous de décider.', '[not_your_seat] · 316.5.b');

    assert.equal(first.merged, false);
    assert.equal(second.merged, true);
    assert.equal(second.entry, first.entry);
    assert.equal(stack.entries.length, 1);
    assert.equal(stack.entries[0].count, 2);
});

test('la fusion est sur niveau + texte, jamais sur le seul texte', () => {
    const stack = new ToastStack();

    stack.push('error', 'Même phrase.', null);
    // Même texte, autre niveau : deux lignes. Et deux règles différentes disent deux phrases
    // différentes, donc deux lignes aussi — le compteur ne fusionne jamais des refus distincts.
    const other = stack.push('warning', 'Même phrase.', null);
    stack.push('error', 'Une autre phrase.', null);

    assert.equal(other.merged, false);
    assert.equal(stack.entries.length, 3);
    assert.deepEqual(stack.entries.map((entry) => entry.count), [1, 1, 1]);
});

test('le plafond fait sortir le PLUS ANCIEN, jamais le plus récent', () => {
    const stack = new ToastStack();

    assert.equal(MAX_STACKED, 3);

    const oldest = stack.push('error', 'un', null).entry;
    stack.push('error', 'deux', null);
    stack.push('error', 'trois', null);
    const fourth = stack.push('error', 'quatre', null);

    assert.deepEqual(fourth.evicted, [oldest]);
    assert.deepEqual(stack.entries.map((entry) => entry.msg), ['deux', 'trois', 'quatre']);
});

test('une fusion ne fait rien sortir — elle n’ajoute aucune ligne', () => {
    const stack = new ToastStack();

    stack.push('error', 'un', null);
    stack.push('error', 'deux', null);
    stack.push('error', 'trois', null);
    const again = stack.push('error', 'un', null);

    assert.equal(again.merged, true);
    assert.deepEqual(again.evicted, []);
    assert.equal(stack.entries.length, 3);
});

test('on retire un toast par son entrée, et le plafond repart de là', () => {
    const stack = new ToastStack();

    const entry = stack.push('error', 'un', null).entry;
    stack.push('error', 'deux', null);

    assert.equal(stack.remove(entry), true);
    assert.deepEqual(stack.entries.map((one) => one.msg), ['deux']);
    // Deux fois n'en retire pas un second : le clic sur la croix et le minuteur peuvent tomber
    // ensemble, et le second ne doit pas emporter le voisin.
    assert.equal(stack.remove(entry), false);
    assert.equal(stack.entries.length, 1);
});

test('un `422` donne un `error`, avec le code fermé ET la règle en meta', () => {
    const toast = toastFor({
        outcome: Outcome.Refused,
        code: 'not_in_hand',
        rule: '419.1.a',
        message: 'Cette carte n’est ni dans votre main ni dans votre Champion Zone.',
    });

    assert.equal(toast.level, 'error');
    // La phrase vient d'`api.js` et de nulle part ailleurs : le toast ne traduit rien et n'ajoute
    // aucun mot à ce que le serveur a dit.
    assert.equal(toast.msg, 'Cette carte n’est ni dans votre main ni dans votre Champion Zone.');
    // Le code est ce qu'on cherche (dans `RefusalCode`, dans la roadmap, dans
    // `riftbound:effects:coverage`), la règle est ce qui a refusé. Les deux, jamais l'un à la
    // place de l'autre.
    assert.equal(toast.meta, '[not_in_hand] · 419.1.a');
});

test('un `409` ne produit AUCUN toast', () => {
    // `Outcome.Stale` : l'écran était en retard d'un état, l'état qu'il voit est déjà le bon. Lui
    // afficher une erreur, c'est lui signaler un problème qui n'existe pas — et c'est ainsi qu'on
    // apprend à ignorer les toasts, après quoi celui qui comptait passera inaperçu (§14.2).
    assert.equal(toastFor({ outcome: Outcome.Stale, latestSequence: 42 }), null);
});

test('un succès et un envoi retenu ne produisent rien non plus', () => {
    // Un état relu n'est pas un événement : c'est le plateau qui le rend.
    assert.equal(toastFor({ outcome: Outcome.Accepted, data: {}, meta: {} }), null);
    // `dropped` n'est pas une réponse du serveur mais le garde du double envoi : rien n'a été
    // tenté, donc il n'y a rien à dire.
    assert.equal(toastFor({ outcome: Outcome.Dropped }), null);
});

test('une panne de transport est une erreur, même sans code ni règle', () => {
    const toast = toastFor({ outcome: Outcome.Failed, code: null, rule: null, message: 'Failed to fetch' });

    // Le niveau vient de la NATURE du résultat — refus, transport —, jamais du `RefusalCode` : le
    // front ne juge aucune règle.
    assert.equal(toast.level, 'error');
    assert.equal(toast.msg, 'Failed to fetch');
    // Pas de meta inventée : `[null] · null` serait pire que rien.
    assert.equal(toast.meta, null);
});

test('un refus de transport nommé porte son code seul', () => {
    const toast = toastFor({
        outcome: Outcome.Failed,
        code: 'NOT_A_PLAYER',
        rule: null,
        message: 'Vous ne tenez aucun siège dans cette partie.',
    });

    assert.equal(toast.level, 'error');
    // Les codes du transport sont en MAJUSCULES et n'ont pas de règle : la meta ne porte donc que
    // le code, sans séparateur orphelin.
    assert.equal(toast.meta, '[NOT_A_PLAYER]');
});

test('un résultat sans `outcome` connu LÈVE plutôt que de se taire', () => {
    // Le vocabulaire d'`api.js` est fermé lui aussi. Un sixième `outcome` qui passerait ici sans
    // conduite ferait disparaître un refus en silence, ce qui est le seul défaut que ce composant
    // ne doit jamais avoir.
    assert.throws(() => toastFor({ outcome: 'queued' }), /outcome inconnu : queued/);
});
