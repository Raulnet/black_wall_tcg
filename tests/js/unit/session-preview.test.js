/*
 * `public/js/session/preview.js` — l'adresse de l'aperçu d'une carte, composée depuis le gabarit
 * que le gabarit Twig sert.
 *
 * Correctif transversal de la tranche 4 (task-19, décision Raulnet du 2026-08-16) : la modale de
 * détail ne s'ouvre plus au clic sur le plateau — un clic y est un geste de JEU — mais à la touche
 * `I`, sur la carte que le pointeur ou le focus désigne.
 *
 * Ce qui est ici est ce qui n'a pas de DOM, c'est-à-dire une seule chose : **la route vient du
 * serveur et l'identifiant du snapshot**. La désignation elle-même (`cardIdUnder()`) est un
 * `closest()` et se garde par `make js-e2e` ; l'ouverture est celle de `card-modal.js`, qui n'a pas
 * bougé.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { ORIGIN_PLACEHOLDER, previewUrl } from '../../../public/js/session/preview.js';

/** Ce que `path('app_card_preview_by_origin', { originId: '__ORIGIN__' })` écrit. */
const TEMPLATE = `/cards/origin/${ORIGIN_PLACEHOLDER}/preview`;

test('l’identifiant de corpus prend la place de la marque, et rien d’autre ne bouge', () => {
    // La route est celle que `path()` a écrite : le navigateur n'en compose aucune
    // (`.agent/routing.md`), il substitue la seule chose qu'il apprend au survol.
    assert.equal(previewUrl(TEMPLATE, 'ogn-096-298'), '/cards/origin/ogn-096-298/preview');
});

test('un identifiant exotique est ÉCHAPPÉ plutôt que recopié dans le chemin', () => {
    // La route n'accepte que `[A-Za-z0-9_.-]+` et le corpus n'a jamais produit autre chose : c'est
    // précisément pourquoi l'échappement ne coûte rien — il ne change aucun identifiant réel, et il
    // empêche qu'un identifiant inattendu compose un chemin.
    assert.equal(previewUrl(TEMPLATE, 'a/b'), '/cards/origin/a%2Fb/preview');
});

test('un gabarit sans marque LÈVE plutôt que de rendre une URL qui ignore la carte', () => {
    // Ce ne peut être qu'un défaut de l'attribut servi. Rendre l'URL telle quelle produirait un
    // aperçu qui montre toujours la même carte — un défaut que personne ne relierait à sa cause.
    for (const broken of ['/cards/origin/preview', null, undefined, '']) {
        assert.throws(() => previewUrl(broken, 'ogn-096-298'), TypeError);
    }
});

test('la marque est celle que le gabarit Twig écrit', () => {
    // Recopiée nulle part : le test lit la constante du module, et le gabarit la lit dans le même
    // mot. Deux orthographes feraient une substitution qui n'a jamais lieu, donc une modale qui
    // ouvre toujours la carte `__ORIGIN__`.
    assert.equal(ORIGIN_PLACEHOLDER, '__ORIGIN__');
});
