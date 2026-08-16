/*
 * LA 117 DANS UN NAVIGATEUR — la seule décision du Setup Process.
 *
 * Trois choses qu'aucune lecture de source ne pouvait prouver, et qui sont chacune une décision
 * écrite dans `session-mulligan.js` :
 *
 *  - **aucune carte de la 117 n'est saisissable** — la seconde moitié du correctif `8793647`. La
 *    fabrique d'images de cette modale-ci est distincte de celle du plateau, donc elle a son propre
 *    `image.draggable = false`, et il faut son propre garde ;
 *  - **le plafond de deux est appliqué à la SÉLECTION** (117.1), sans message : une troisième carte
 *    ne fait rien, ce qui est plus clair qu'une alerte à écarter ;
 *  - **le bouton porte l'action réelle** — « Garder cette main » à zéro, « Mulligan de n » sinon —
 *    et jamais « Valider », qui ne dirait pas ce qui va se passer.
 *
 * Le montage est une partie neuve et rien d'autre : la modale est ouverte au premier état, donc ce
 * fichier ne traverse aucun tour et coûte quelques secondes.
 */

import { expect, test } from '@playwright/test';

import { startGame } from './_game.js';

test.describe.configure({ mode: 'serial' });

test.describe('117 — le Mulligan', () => {
    /** @type {import('@playwright/test').Page} */
    let page;
    /** @type {import('@playwright/test').Locator} */
    let modal;

    test.beforeAll(async ({ browser }) => {
        page = await browser.newPage();

        const sessionId = await startGame(page, { label: 'mulligan', seed: 1717 });
        await page.goto(`/sessions/${sessionId}`);

        // `.rb-setup` et non l'hôte `[data-mulligan]` : le gabarit sert un `<div>` nu dont le seul
        // enfant peint est `position: fixed`, donc l'hôte a une boîte de hauteur zéro même quand la
        // modale couvre l'écran.
        modal = page.locator('[data-mulligan] .rb-setup');
        await expect(modal).toBeVisible({ timeout: 60_000 });
    });

    test.afterAll(async () => {
        await page?.close();
    });

    test('aucune carte de la 117 n’est saisissable — la 117 se joue au clic', async () => {
        const images = modal.locator('img');
        await expect(images.first()).toBeVisible();

        const draggable = await images.evaluateAll(
            (nodes) => nodes.filter((node) => node.draggable).map((node) => node.alt),
        );

        expect(
            draggable,
            'une `<img>` est nativement glissable : ici AUCUNE carte ne l’est, donc chacune de '
            + 'celles-ci démarrerait un fantôme que personne n’écoute (commit 8793647)',
        ).toEqual([]);
    });

    test('la modale dit ce qui arrive aux cartes écartées — Recyclées, jamais défaussées', async () => {
        // 117.1 dit *set aside* et 117.3 *Recycle* : les cartes reviennent au fond du deck. Un
        // libellé « défaussées » ferait croire à une perte et changerait la décision.
        await expect(modal).toContainText('Recyclées');
        await expect(modal).toContainText('pas défaussées');
    });

    test('le bouton porte l’action réelle, et le plafond de deux est appliqué en silence', async () => {
        const cards = modal.locator('.rb-hand__card');
        const commit = modal.locator('.rb-setup__foot button');

        await expect(commit).toHaveText('Garder cette main');

        await cards.nth(0).click();
        await expect(cards.nth(0)).toHaveAttribute('aria-pressed', 'true');
        await expect(commit).toHaveText('Mulligan de 1');

        await cards.nth(1).click();
        await expect(commit).toHaveText('Mulligan de 2');

        // La troisième ne fait RIEN : `legalActions` ne contient aucun triplet, donc contourner
        // cette ligne ne produirait de toute façon aucune action à envoyer.
        await cards.nth(2).click();
        await expect(cards.nth(2)).toHaveAttribute('aria-pressed', 'false');
        await expect(commit).toHaveText('Mulligan de 2');

        // Et une carte se dé-sélectionne : le geste est réversible tant que rien n'est parti.
        await cards.nth(1).click();
        await expect(commit).toHaveText('Mulligan de 1');
    });

    test('la graine est affichée — la promesse de déterminisme, montrée et non affirmée', async () => {
        await expect(modal.locator('.rb-seed')).toContainText('1717');
    });

    test('garder la main referme la modale et laisse la partie avancer', async () => {
        await modal.locator('.rb-setup__foot button').click();

        await expect(modal).toBeHidden();
        // Le repère de la suite : la partie n'est plus au montage.
        await expect(page.locator('[data-status]')).toHaveText('in_progress', { timeout: 60_000 });
    });
});
