/*
 * LE D&D DE LA 355.2, DANS UN VRAI NAVIGATEUR — et le test de non-régression du 2026-08-16.
 *
 * C'est le scénario qui a décidé la task-17. Le drag-and-drop avait été livré « validé par
 * lecture », et le premier passage en navigateur a trouvé en dix minutes qu'une `<img>` est
 * **nativement glissable** : saisir une carte que le moteur n'offre pas démarrait le drag natif de
 * l'illustration — fantôme sous la souris, curseur d'interdiction — sans qu'aucun gestionnaire de
 * `session-drag.js` ne tourne, puisqu'il n'écoute que `[data-instance-id][draggable="true"]`.
 * Correctif : `draggable = false` sur les DEUX fabriques d'images de l'écran (`session-play.js`,
 * `session-mulligan.js`), commit `8793647`.
 *
 * **Aucune assertion de source ne pouvait attraper ça**, et c'est le point : `draggable` par défaut
 * n'est pas une ligne de code, c'est une ligne ABSENTE. On ne cherche pas une chaîne dans un
 * fichier pour prouver qu'un navigateur ne fait pas quelque chose.
 *
 * <a id="pourquoi-pas-dragto"></a>
 * ## Pourquoi le glissé est DISPATCHÉ et non synthétisé — mesuré, pas préféré
 *
 * `locator.dragTo()` est la voie normale, et elle marche : éprouvée dans ce même conteneur sur une
 * page synthétique (un `<div draggable>` vers un autre), elle produit bien `dragstart` / `dragover`
 * / `drop`. **Sur la vue de partie, elle NE REND JAMAIS LA MAIN** — ni avec `sourcePosition`, ni
 * avec `force: true`, ni avec un `timeout` explicite, qui n'est pas honoré : le blocage est dans
 * l'interception de glissé du protocole, pas dans la boucle d'actionnabilité de Playwright. Trois
 * passages l'ont constaté, chacun tué par une minuterie externe.
 *
 * On dispatche donc les trois événements avec un `DataTransfer` réel et partagé. Ce que ça éprouve
 * reste l'essentiel — les gestionnaires du module, le vrai DOM, les `closest()`, le marquage des
 * cases, l'identifiant rejoué et la Command envoyée. Ce que ça n'éprouve pas est nommé : que
 * Chromium veuille bien DÉMARRER le glissé. Et c'est précisément la moitié que le premier test de
 * ce fichier garde autrement, par l'attribut `draggable` lui-même.
 *
 * <a id="une-seule-partie"></a>
 * ## Une seule partie pour les trois, et en série
 *
 * Chaque montage traverse un vrai Setup Process puis plusieurs tours de moteur : trois parties
 * coûteraient trois fois ce prix pour éprouver trois moments du MÊME écran. Le fichier est donc en
 * `serial` sur une page partagée, et la carte trouvée est gardée d'un test à l'autre — la chercher
 * deux fois traverserait deux fois les mêmes tours.
 */

import { expect, test } from '@playwright/test';

import { graspableCard, openAndKeep, reachMainPhase, startGame } from './_game.js';

test.describe.configure({ mode: 'serial' });

test.describe('355.2 — poser une carte', () => {
    /** @type {import('@playwright/test').Page} */
    let page;
    /** L'instance trouvée par le second test, posée par le troisième. */
    let graspableId = null;

    test.beforeAll(async ({ browser }) => {
        page = await browser.newPage();

        const sessionId = await startGame(page, { label: 'drag', seed: 4242 });
        await openAndKeep(page, sessionId);
        await reachMainPhase(page);
    });

    test.afterAll(async () => {
        // La page se ferme, la partie reste : elle porte `e2e:` et se retrouve dans `/sessions`.
        await page?.close();
    });

    /**
     * **La non-régression du 2026-08-16.** Deux moitiés, et il faut les deux :
     *
     * - AUCUNE illustration du plateau ni des mains n'est glissable. C'est le correctif de
     *   `8793647` : remettre `node.draggable = false` à son défaut dans la fabrique `image()` de
     *   `session-play.js` fait rougir cette assertion ;
     * - la marque de prise n'est jamais posée sur une image. C'est l'autre bout du même défaut :
     *   le fantôme n'était visible que sur une carte NON offerte, puisqu'une carte jouable a une
     *   face glissable qui reprend le geste (le drag source est l'ancêtre glissable le plus proche).
     */
    test('aucune illustration n’est jamais une source de glissé', async () => {
        const images = page.locator('#board img.rb-bd__img');
        await expect(images.first()).toBeVisible();

        const draggableImages = await images.evaluateAll(
            (nodes) => nodes.filter((node) => node.draggable).map((node) => node.alt),
        );

        expect(
            draggableImages,
            'une `<img>` est nativement glissable : celles-ci démarreraient le drag NATIF de leur '
            + 'illustration, un geste que personne n’écoute (commit 8793647)',
        ).toEqual([]);

        const marked = await page.locator('#board [draggable="true"], [data-hand] [draggable="true"]')
            .evaluateAll((nodes) => nodes.map((node) => node.tagName.toLowerCase()));

        expect(marked.filter((tag) => tag === 'img')).toEqual([]);
    });

    /**
     * **Le chemin sans souris reste entier** (a11y), et c'est l'exigence que la task-11 avait payée
     * une fois : tout ce qu'un glissé peut poser, un clic doit pouvoir le nommer. Un bouton par
     * Location offerte — `Play` seul quand il n'y en a qu'une, `Play — Base` / `Play — Battlefield n`
     * dès qu'il y en a deux (355.2.a).
     */
    test('une carte saisissable est aussi jouable au clic, une offre par Location', async () => {
        const card = await graspableCard(page);
        graspableId = await card.getAttribute('data-instance-id');

        await card.click();

        const actions = page.locator('[data-turn-actions] button');
        await expect(actions.filter({ hasText: /^Play/ }).first()).toBeVisible();

        // Et la carte est désignée sans rien envoyer : c'est le SELECT de UX §95, dont le COMMIT
        // est ce bouton. Le `Cancel` qui l'accompagne le dit — il n'existe que s'il y a quelque
        // chose à annuler (RFT-UX-014).
        await expect(actions.filter({ hasText: 'Cancel' })).toBeVisible();
        await actions.filter({ hasText: 'Cancel' }).click();
    });

    /**
     * **Une carte NON offerte n'ouvre aucune case**, et c'est l'autre bout du même contrat : le
     * geste est gardé par la marque, jamais par une légalité que le module dériverait.
     *
     * Le `dragstart` est dispatché sur une carte que le serveur n'offre pas ; `session-drag.js`
     * n'écoute que `[data-instance-id][draggable="true"]`, donc son gestionnaire sort avant
     * d'allumer quoi que ce soit. Si la marque venait à être posée trop largement, cette assertion
     * tombe — là où la précédente ne parle que des images.
     */
    test('une carte que le moteur n’offre pas n’allume aucune case', async () => {
        const unplayable = page
            .locator('[data-hand="p1"] [data-instance-id]:not([draggable="true"])')
            .first();
        test.skip(await unplayable.count() === 0, 'toute la main est jouable : rien à refuser ici');

        const transfer = await page.evaluateHandle(() => new DataTransfer());
        await unplayable.dispatchEvent('dragstart', { dataTransfer: transfer });

        await expect(page.locator('#board .fx-drop')).toHaveCount(0);
    });

    test('poser la carte sur sa Base la joue, et les marques retombent', async () => {
        expect(graspableId, 'le test précédent doit avoir trouvé une carte saisissable').not.toBeNull();

        const card = page.locator(`[data-hand="p1"] [data-instance-id="${graspableId}"]`);
        await expect(card).toHaveAttribute('draggable', 'true');

        // La Base du siège qui regarde — 355.2.a, « *the controller's Base* ». Le module la
        // retrouve par `data-viewer-side`, jamais par la position de la moitié du plateau : la
        // moitié basse est celle du siège 0 et non celle du joueur.
        const side = await page.locator('#board').getAttribute('data-viewer-side');
        const base = page
            .locator(`[data-base="${side}"]`)
            .locator('xpath=ancestor::*[contains(@class,"rb-bd__slot")][1]');

        // Rien n'est allumé avant le geste : `.fx-drop` est la marque de RFT-UX-004, et elle ne se
        // pose que pendant un glissé.
        await expect(page.locator('#board .fx-drop')).toHaveCount(0);

        const transfer = await page.evaluateHandle(() => new DataTransfer());

        await card.dispatchEvent('dragstart', { dataTransfer: transfer });
        // Les cases valides s'allument à la SAISIE et pas au survol : sans ça, le joueur doit
        // promener la carte au hasard pour découvrir où elle peut aller.
        await expect(base).toHaveClass(/fx-drop/);

        await base.dispatchEvent('dragover', { dataTransfer: transfer });
        // `.is-over` dit « c'est ICI que ça tombera », et elle est seule : la marque forte ne vaut
        // que pour la case survolée.
        await expect(page.locator('#board .is-over')).toHaveCount(1);

        await base.dispatchEvent('drop', { dataTransfer: transfer });

        // Le lâcher rejoue l'identifiant que le serveur a servi, donc la carte QUITTE la main.
        // C'est la seule conséquence que ce test affirme : ce qui suit dépend de la carte (une
        // unité entre sur le Board, un coût composé ouvrirait la 444), et l'affirmer ici ferait de
        // ce test une seconde description du Process of Play.
        await expect(card).toHaveCount(0, { timeout: 30_000 });

        // Et les deux marques sont retombées : un `.fx-drop` qui survivrait au geste promettrait un
        // lâcher que plus rien n'accepte.
        await expect(page.locator('#board .fx-drop')).toHaveCount(0);
        await expect(page.locator('#board .is-over')).toHaveCount(0);
    });
});
