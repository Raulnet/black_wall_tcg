/*
 * CONSULTER UNE CARTE (UX §14) — la touche `I`, et plus le clic.
 *
 * Correctif **transversal** de la tranche 4 (task-19), constaté en jouant par Raulnet le
 * 2026-08-16 : un clic gauche sur une rune la tapait **et** ouvrait la modale de détail par-dessus
 * le plateau. La cause n'était pas dans la tranche 4 mais dans la 1 — `cards.js` posait
 * `data-card-preview` sur chaque face, et `card-modal.js` délègue depuis `document`.
 *
 * Le parcours des runes l'a reproduit tout seul avant qu'on le corrige : il n'arrivait plus à
 * cliquer la seconde fois, la modale interceptant le pointeur. Ce fichier-ci est ce qui l'empêchera
 * de revenir, et il éprouve les deux moitiés de la décision — **le clic ne l'ouvre plus, `I`
 * l'ouvre**.
 *
 * Ce qui n'est PAS éprouvé ici, et qui ne doit pas l'être : le comportement de `card-modal.js` sur
 * les AUTRES écrans, où le clic reste la bonne porte. Il n'a pas changé d'une ligne — c'est la
 * fabrique de cartes du plateau qui a cessé de poser l'attribut.
 */

import { expect, test } from '@playwright/test';

import { openAndKeep, resumeUntilOwnMainPhase, settle, startGame } from './_game.js';

const MODAL = '#card-preview-modal';

test('sur le plateau, le clic JOUE et n’ouvre plus la modale ; `I` l’ouvre', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'preview key', seed: 4503, controllers: ['human', 'cpu'] });

    await openAndKeep(page, sessionId);
    await resumeUntilOwnMainPhase(page);

    const modal = page.locator(MODAL);
    const rune = page.locator('[data-runes="p1"] .rb-bd__face[data-instance-id]:not([data-floating])').first();
    await expect(rune).toBeVisible();
    const cardId = await rune.getAttribute('data-card-id');
    const cardName = await rune.getAttribute('data-card-name');

    /* ---- (a) aucune carte du plateau ne porte plus l’attribut de la modale ------------------- */

    // Le contrôle est structurel et non comportemental : tant qu'aucun nœud de cette page ne porte
    // `data-card-preview`, le clic délégué de `card-modal.js` ne peut rien trouver. C'est ce qui
    // permet de dire « la modale ne s'ouvre plus au clic » sans avoir à cliquer soixante cartes —
    // et la page ENTIÈRE, parce que les deux mains sont des overlays hors du cadre.
    await expect(page.locator('[data-card-preview]')).toHaveCount(0);

    /* ---- (b) le clic joue la 164.2, et rien ne s’ouvre par-dessus ---------------------------- */

    await rune.click();

    await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);
    await expect(modal).toBeHidden();
    await settle(page);

    /* ---- (c) le pointeur DÉSIGNE, la touche CONFIRME ------------------------------------------ */

    await rune.hover();
    await page.keyboard.press('KeyI');

    await expect(modal).toBeVisible();
    // La bonne carte, et pas « une » carte. Le plateau n'ouvre qu'avec l'identifiant de CORPUS — le
    // seul que le snapshot nomme —, donc c'est le FRAGMENT qui apporte le nom et le lien de la
    // fiche, et `card-modal.js` corrige son titre à l'arrivée. Comparer le titre au nom que le
    // plateau affiche est ce qui prouve que les deux parlent de la même carte.
    await expect(modal.locator('[data-card-preview-name]')).toHaveAttribute('data-card-preview-href', /\/cards\/\d+/);
    await expect(modal.locator('[data-card-preview-title]')).toHaveText(cardName);

    /* ---- (d) Échap referme — c’est Bootstrap, il n’y a rien d’écrit pour ça ------------------- */

    await page.keyboard.press('Escape');
    await expect(modal).toBeHidden();

    /* ---- (e) `I` referme aussi ce que `I` a ouvert -------------------------------------------- */

    await rune.hover();
    await page.keyboard.press('KeyI');
    await expect(modal).toBeVisible();

    // La modale ouverte couvre le plateau, donc le pointeur n'est plus sur aucune carte : c'est
    // pourquoi `toggle()` pose la question de la fermeture AVANT celle de la carte désignée. Dans
    // l'autre ordre, la touche n'aurait plus jamais rien fermé.
    await page.keyboard.press('KeyI');
    await expect(modal).toBeHidden();

    /* ---- (f) sans carte désignée, la touche ne fait rien -------------------------------------- */

    // Ouvrir « la dernière carte vue » montrerait une carte que personne ne regarde. Le repère est
    // le bandeau du haut, qui n'est pas une carte.
    await page.locator('[data-status]').hover();
    await page.keyboard.press('KeyI');
    await expect(modal).toBeHidden();

    expect(cardId, 'la rune n’a pas d’identifiant de corpus, donc rien ne pourrait la consulter').toBeTruthy();
});
