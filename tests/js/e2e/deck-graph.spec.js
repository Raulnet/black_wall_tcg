/*
 * LE MODE FOCUS DU GRAPHE (14.4) — clic droit, clic sur le fond, Échap.
 *
 * <a id="par-les-pixels"></a>
 * ## Pourquoi ce fichier regarde des PIXELS, ce qu'il ne fait nulle part ailleurs
 *
 * Le graphe est dessiné par Cytoscape sur un `<canvas>` : **un seul élément DOM pour tout le
 * dessin**, ce que `deck-graph.js` explique en tête de son `isolate()`. Il n'y a donc aucun nœud à
 * interroger, aucune classe à lire — les marques `focus` et `dim` vivent dans le modèle de
 * Cytoscape, que le module ne publie sur `window` ni ne doit publier (l'exposer serait une
 * modification de comportement pour l'agrément d'un test).
 *
 * Reste ce qu'un joueur voit : le dessin change, ou il ne change pas. On compare donc l'image de
 * l'aire de dessin avant et après le geste. Aucune image de référence n'est stockée — ce sont deux
 * captures du **même** passage, donc rien à régénérer, rien à faire dériver.
 *
 * <a id="ce-qui-nest-pas-eprouve"></a>
 * ## Ce que ce fichier n'éprouve PAS, dit avant ce qu'il éprouve
 *
 * **Le retour à l'image EXACTE d'avant le focus.** Mesuré : après un `Échap` ou un clic sur le
 * fond, le dessin change bien à nouveau, mais il n'est pas identique octet pour octet à l'image de
 * départ — le rendu de Cytoscape n'est pas reproductible au pixel après un redessin (cache de
 * textures). Affirmer l'égalité rendrait ce fichier rouge sans qu'aucun défaut existe. Ce qui est
 * tenu est donc « le geste fait quelque chose », pas « le geste rend exactement l'état initial ».
 *
 * **Quel nœud est visé.** Le clic droit tombe au centre de l'aire, où la disposition `concentric`
 * met le nœud de plus haut degré. Rien ici ne sait lequel c'est, et rien n'a à le savoir : le
 * contrat éprouvé est celui du geste.
 *
 * Le reste — que le voisinage soit le bon, que rien ne soit retiré, que le dessin ne bouge pas —
 * est gardé par `DeckAnalysePageTest::test_the_graph_isolates_a_neighbourhood_…`, qui lit la source.
 * Les deux se complètent : la discipline d'un côté, le geste de l'autre.
 */

import { expect, test } from '@playwright/test';

import { deckId } from './_game.js';

/** Un deck du corpus dont l'étude dérive des chaînes — sans elles, il n'y a pas de graphe. */
const DECK = 'Zed Lex 1';

test.describe.configure({ mode: 'serial' });

test.describe('14.4 — le graphe des chaînes', () => {
    /** @type {import('@playwright/test').Page} */
    let page;
    /** @type {import('@playwright/test').Locator} */
    let body;
    /** @type {{x: number, y: number, width: number, height: number}} */
    let box;

    test.beforeAll(async ({ browser }) => {
        page = await browser.newPage();

        await page.goto(`/decks/${await deckId(page, DECK)}/analyse`);
        // L'onglet, parce que le graphe n'est chargé qu'une fois VISIBLE (`whenVisible`) : une
        // bibliothèque de 425 Kio et un dessin ne se paient pas sur un onglet qu'on n'ouvre pas.
        await page.locator('#onglet-graphe').click();

        body = page.locator('[data-graph-body]');
        await expect(body.locator('canvas').first()).toBeVisible({ timeout: 30_000 });
        // Cytoscape dessine en plusieurs couches et sur plusieurs frames : on laisse le dessin se
        // poser avant de photographier quoi que ce soit.
        await page.waitForTimeout(3_000);

        box = await body.boundingBox();
    });

    test.afterAll(async () => {
        await page?.close();
    });

    test('la légende NOMME le geste — un bouton secondaire ne s’essaie pas au hasard', async () => {
        // Rendue et jamais mise en infobulle, comme celle du panneau Chaînes : les marques sont ce
        // qui empêche de mal lire un dessin, et derrière un survol elles deviendraient facultatives.
        await expect(body).toContainText('clic droit');
    });

    test('le clic droit sur un nœud isole son voisinage', async () => {
        const before = await parked(page, body, box);

        await page.mouse.click(box.x + box.width / 2, box.y + box.height / 2, { button: 'right' });

        const focused = await parked(page, body, box);
        expect(
            Buffer.compare(before, focused) !== 0,
            'le clic droit doit atténuer ce qui est hors du voisinage — le dessin n’a pas bougé',
        ).toBe(true);
    });

    test('Échap lève le focus', async () => {
        const focused = await parked(page, body, box);

        await page.keyboard.press('Escape');

        const cleared = await parked(page, body, box);
        expect(Buffer.compare(focused, cleared) !== 0, 'Échap doit rendre le dessin entier').toBe(true);
    });

    test('le clic gauche sur le fond lève le focus lui aussi', async () => {
        // Le retour à zéro a trois portes et pas une, parce qu'aucune n'est devinable seule : le
        // clic gauche sur le fond est celle qu'on essaie d'instinct.
        await page.mouse.click(box.x + box.width / 2, box.y + box.height / 2, { button: 'right' });
        const focused = await parked(page, body, box);

        await page.mouse.click(box.x + 20, box.y + box.height - 20);

        const cleared = await parked(page, body, box);
        expect(Buffer.compare(focused, cleared) !== 0, 'un clic sur le fond doit rendre le dessin entier').toBe(true);
    });
});

/**
 * Une capture de l'aire de dessin, curseur RANGÉ.
 *
 * Le rangement n'est pas une précaution : Cytoscape allume une infobulle et un liseré sous le
 * pointeur, donc photographier là où on vient de cliquer comparerait un survol à un focus.
 *
 * @param {import('@playwright/test').Page} page
 * @param {import('@playwright/test').Locator} body
 * @param {{x: number, y: number}} box
 * @returns {Promise<Buffer>}
 */
async function parked(page, body, box) {
    await page.mouse.move(box.x + 4, box.y + 4);
    await page.waitForTimeout(900);

    return body.screenshot();
}
