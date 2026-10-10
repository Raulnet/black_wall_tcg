/*
 * TAPER UNE RUNE (164.2) — sur une partie réelle.
 *
 * Tranche 4 de la task-19. La 305 faisait tourner le tour ; celle-ci est le premier geste qui
 * change ce qu'un siège **possède**, et c'est ici qu'on vérifie ce qu'aucun test unitaire ne peut
 * voir : que la rune se couche à l'écran, que les deux compteurs de la case suivent, qu'une rune
 * recyclée est **dessinée** là où elle est encore reprenable, et que les deux annulations la
 * ramènent dans l'état où elle est partie.
 *
 * **Le principe s'y vérifie par le refus** : rien à l'écran n'empêche de taper une rune hors de son
 * tour, et c'est voulu — le geste part, le moteur le refuse en nommant sa règle, et la boîte du
 * plateau l'affiche. Un front qui aurait éteint le geste aurait appliqué la 316.5.b dans le
 * navigateur et le joueur n'aurait jamais su pourquoi.
 *
 * Ce qui n'est PAS éprouvé ici, faute d'objet : les permanents à `[Add]` (`Seal of Discord` et les
 * 27 cartes de sa forme), qui portent la même règle et la même grammaire et n'ont pas encore de
 * geste — `runes.js` `#hors-tranche` dit pourquoi.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, openAndKeep, resumeUntilOwnMainPhase, settle, startGame } from './_game.js';

/** Les runes du siège 0 — celles de la Base, puis les flottantes, que le second sélecteur écarte. */
const RUNES = '[data-runes="p1"] .rb-bd__face[data-instance-id]';
const ON_BOARD = `${RUNES}:not([data-floating])`;

/** Le compteur « couchées sur total » de la case (164.2.a, 415.1.a). */
const EXHAUSTED = '[data-runes-exhausted="p1"] .rb-runes__n';

/** La somme des compteurs de recyclées, tous domaines confondus (416). */
async function recycled(page) {
    const counts = await page.locator('[data-runes-recycled="p1"] .rb-runes__dom .rb-runes__n').allTextContents();

    return counts.reduce((sum, count) => sum + Number.parseInt(count, 10), 0);
}

/** Le dénominateur du compteur : combien de runes ce siège a, flottantes comprises. */
async function total(page) {
    const text = await page.locator(EXHAUSTED).textContent();

    return Number.parseInt(text.split('/')[1], 10);
}

/** Les lignes de journal qu'un siège a produites sur une capacité `[Add]`. */
async function addRows(page, sessionId) {
    const response = await page.request.get(`/api/sessions/${sessionId}/journal`);
    expect(response.status(), await response.text()).toBe(200);

    return (await response.json()).data
        .filter((row) => row.seat === 0 && String(row.actionId ?? '').startsWith('add:'));
}

test('les deux capacités de la 164.2 se jouent au pointeur, et leurs deux annulations aussi', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'runes tap', seed: 4501, controllers: ['human', 'cpu'] });

    await openAndKeep(page, sessionId);
    await resumeUntilOwnMainPhase(page);

    const onBoard = page.locator(ON_BOARD);
    await expect(onBoard.first()).toBeVisible();

    const runes = await total(page);
    // 315.3.b channelle deux runes par tour : le siège en a au moins une, et rien n'est encore
    // couché — c'est l'Awaken Phase qui vient de tout redresser (315.1.b).
    expect(runes).toBeGreaterThan(0);
    await expect(page.locator(EXHAUSTED)).toHaveText(`0/${runes}`);
    expect(await recycled(page)).toBe(0);

    // L'instance, et pas le rang : le plateau se redessine à chaque état, et un « la première
    // carte » suivrait la place plutôt que la carte dès qu'une rune quitte la rangée.
    const id = await onBoard.first().getAttribute('data-instance-id');
    const rune = page.locator(`[data-runes="p1"] [data-instance-id="${id}"]`);

    /* ---- (a) clic gauche sur une rune prête : elle se couche (164.2.a) ------------------------ */

    await rune.click();

    // 415.1.a — couchée à l'écran, et le compteur le dit. Les deux viennent de l'ÉTAT relu, jamais
    // du clic : `GET /state` est le seul chemin par lequel un plateau atteint cet écran.
    await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);
    await expect(page.locator(EXHAUSTED)).toHaveText(`1/${runes}`);
    await settle(page);

    /* ---- (b) clic gauche sur la même, couchée : l’épuisement s’annule ------------------------- */

    await rune.click();

    await expect(rune).not.toHaveClass(/rb-bd__rune--exhausted/);
    await expect(page.locator(EXHAUSTED)).toHaveText(`0/${runes}`);
    await settle(page);

    /* ---- (c) le MENU : elle est recyclée, et elle reste VISIBLE ------------------------------- */

    // **Le clic droit envoyait un `add:recycle:` IMPLICITE jusqu'au 2026-08-25** — un geste réel
    // que rien à l'écran n'annonçait, et le seul des quatre verbes de la 164.2 à ne pas avoir de
    // porte visible. Le ⚖️ n°1 de la task-32 en fait une ENTRÉE nommée, avec sa règle : le clic
    // droit ouvre le menu, et c'est l'entrée qui recycle. Le geste et son identifiant sont les
    // mêmes ; ce qui change est qu'on le lit avant de le faire.
    await rune.click({ button: 'right' });
    await page.locator('[data-context-menu] [data-menu-kind="recycle"]').click();

    // Elle quitte la Base (416.1.b la met au fond du Rune Deck) et se dessine à sa place, atténuée :
    // elle compte encore dans le dénominateur, donc ne pas la montrer laisserait un nombre que rien
    // n'explique (`runes.js` `#les-flottantes-comptent`).
    await expect(page.locator(`[data-runes="p1"] [data-instance-id="${id}"][data-floating]`)).toBeVisible();
    await expect(page.locator(ON_BOARD)).toHaveCount(runes - 1);
    await expect(page.locator(EXHAUSTED)).toHaveText(`0/${runes}`);
    await expect.poll(() => recycled(page)).toBe(1);

    // Et l'icône du domaine est devenue le bouton de sa reprise, en portant SON identifiant : la
    // traduction « domaine → instance » a lieu une fois par état, dans une fonction pure.
    const chip = page.locator(`[data-runes-recycled="p1"] [data-takeback="add:takeback:${id}"]`);
    await expect(chip).toBeVisible();
    await settle(page);

    /* ---- (d) clic gauche sur l’icône de domaine : la rune revient ----------------------------- */

    await chip.click();

    await expect(page.locator(`[data-runes="p1"] [data-instance-id="${id}"][data-floating]`)).toHaveCount(0);
    await expect(page.locator(ON_BOARD)).toHaveCount(runes);
    await expect.poll(() => recycled(page)).toBe(0);
    // Plus de flottante dans ce domaine : l'icône redevient un pur compteur, ce qu'elle DOIT faire —
    // un bouton dont le serveur n'a servi aucune cible n'a pas de cible à nommer.
    await expect(page.locator('[data-runes-recycled="p1"] [data-takeback]')).toHaveCount(0);
    await settle(page);

    /* ---- (f) hors de son tour, le geste part et le MOTEUR le refuse --------------------------- */

    // On couche une rune d'abord : elle doit rester couchée jusqu'à l'Awaken suivante, et c'est ce
    // qui rend (e) observable.
    await rune.click();
    await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);
    await settle(page);

    await page.locator('[data-end-turn]').click();
    await expect(page.locator('[data-resume]')).toBeVisible();
    await settle(page);

    await rune.click();

    // Le refus est LU, jamais anticipé : rien à l'écran n'a éteint ce geste, et c'est ici que le
    // joueur apprend pourquoi. Depuis le 2026-08-19 il s'affiche dans un TOAST (§14.2) et non plus
    // dans une boîte posée sous le bandeau, qu'on confondait avec la barre de navigation.
    const toast = page.locator(ERROR_TOAST);
    await expect(toast).toBeVisible();
    // La phrase et le détail sont deux nœuds : la première vient de la table d'`api.js`, le second
    // porte le code fermé (`RefusalCode`, donc il se cherche) et la règle qui a refusé.
    await expect(toast.locator('.rb-toast__msg')).not.toBeEmpty();
    await expect(toast.locator('.rb-toast__meta')).toContainText(/\[(not_your_seat|nobody_is_awaited)\]/);
    // Le mot en plus du signe et de la couleur (§17) : la couleur ne porte jamais le niveau seule.
    await expect(toast.locator('.rb-toast__title')).toHaveText('Erreur');
    // Pas de barre de décompte : une erreur ne part pas toute seule (WCAG 2.2.1). C'est la seule
    // chose à retenir du composant, et elle se lit à l'œil — donc ici aussi.
    await expect(toast.locator('.rb-toast__timer')).toHaveCount(0);
    // Plateau intact : rien n'a bougé, ni la rune ni le compteur.
    await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);
    await expect(page.locator(EXHAUSTED)).toHaveText(`1/${runes}`);

    // Et il se ferme à la main, puisque rien d'autre ne le fermera. C'est le seul parcours qui
    // exerce la croix ; les trois autres constatent une pile vide ou un toast qui reste.
    await toast.locator('.rb-toast__close').click();
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);

    /* ---- (e) au tour suivant, l’Awaken Phase les redresse (315.1.b) --------------------------- */

    await resumeUntilOwnMainPhase(page);

    await expect(rune).not.toHaveClass(/rb-bd__rune--exhausted/);
    // Le dénominateur a grandi — 315.3.b channelle deux runes de plus —, donc c'est le numérateur
    // qu'on regarde : plus rien n'est couché.
    await expect(page.locator(EXHAUSTED)).toHaveText(/^0\//);

    /* ---- (g) le journal porte les quatre gestes, refus compris -------------------------------- */

    const rows = await addRows(page, sessionId);
    const verbs = rows.map((row) => row.actionId.split(':')[1]);

    // Les identifiants CANONIQUES du moteur : un humain écrit exactement ce qu'une politique CPU
    // écrirait, ce qui est tout l'intérêt de composer plutôt que de chercher.
    for (const verb of ['exhaust', 'ready', 'recycle', 'takeback']) {
        expect(verbs, `aucun \`add:${verb}:\` dans le journal du siège 0`).toContain(verb);
    }

    // La règle citée n'est pas la même des deux côtés, et c'est le serveur qui la nomme : la 429.2
    // pour l'épuisement d'une capacité `[Add]`, la 164.2.b pour le Recycle.
    expect(rows.find((row) => row.actionId.startsWith('add:exhaust:')).rule).toBe('430.2');
    expect(rows.find((row) => row.actionId.startsWith('add:recycle:')).rule).toBe('164.2.b');

    // Un refus est une ligne comme une autre : le journal raconte ce qui a échoué, pas seulement ce
    // qui a réussi.
    const refused = rows.filter((row) => row.outcome === 'refused');
    expect(refused.length, 'le geste hors tour n’a laissé aucune trace').toBeGreaterThan(0);
    expect(refused[0].controller).toBe('human');
});

/**
 * Les deux gestes restent atteignables SANS SOURIS.
 *
 * Une carte de plateau est un `<div>` : contrairement aux `<button>` des tranches 2 et 3, elle n'est
 * ni focusable ni activable toute seule, donc `runes.js` écrit le `keydown` que `role="button"`
 * promet. Ce parcours est ce qui vérifie que la promesse est tenue — et, au passage, la seule chose
 * que la réconciliation du flux a été écrite pour sauver : **le focus survit au geste**, parce que le
 * nœud de la rune n'est pas recréé par l'état qui suit.
 */
test('la 164.2 se joue au clavier, et le focus survit au geste', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'runes keyboard', seed: 4502, controllers: ['human', 'cpu'] });

    await openAndKeep(page, sessionId);
    await resumeUntilOwnMainPhase(page);

    const first = page.locator(ON_BOARD).first();
    await expect(first).toBeVisible();
    const id = await first.getAttribute('data-instance-id');
    const rune = page.locator(`[data-runes="p1"] [data-instance-id="${id}"]`);

    await rune.focus();
    await expect(rune).toBeFocused();

    await page.keyboard.press('Enter');

    await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);
    // Le nœud n'a pas été recréé par l'état qui a suivi : c'est ce que `BoardView.flow()`
    // `#flux-reconcilie` achète, et sans quoi on ne pourrait taper qu'une rune par tour au clavier.
    await expect(rune).toBeFocused();
    await settle(page);

    // La touche Menu contextuel est le nom que le clavier donne au clic droit — ce n'est pas une
    // lettre choisie pour sa mnémonique (`src/Plugin/Riftbound/.agent/plateau.md#touches`, point 3). Elle ouvre le MÊME
    // menu que la souris depuis la task-32 : les deux chemins atteignent un seul composant, ce qui
    // est la seule façon de garantir qu'aucun geste n'existe pour l'un et pas pour l'autre.
    await page.keyboard.press('ContextMenu');
    await page.locator('[data-context-menu] [data-menu-kind="recycle"]').click();

    await expect(page.locator(`[data-runes="p1"] [data-instance-id="${id}"][data-floating]`)).toBeVisible();
    await settle(page);

    // UNE fois et une seule, dans les deux cas : le navigateur peut dériver un `contextmenu` de
    // cette touche EN PLUS du `keydown`, et c'est le garde du canal — une seule Command en vol — qui
    // fait que les deux chemins ne produisent qu'un geste. Le repère est le journal, seul endroit
    // qui compte les gestes plutôt que leurs conséquences.
    const verbs = (await addRows(page, sessionId)).map((row) => row.actionId.split(':')[1]);

    expect(verbs.filter((verb) => verb === 'exhaust'), 'Entrée a fait partir le geste deux fois').toHaveLength(1);
    expect(verbs.filter((verb) => verb === 'recycle'), 'la touche Menu a fait partir le geste deux fois').toHaveLength(1);
});

/* ==================================================================================================
 * A1 — la rune TOURNE (demande de Raulnet, 2026-08-18)
 *
 * L'effet A1 du catalogue de design (`public/design/card-fx.html`) — « *Épuisée : rotation 90°
 * (415.1.a), pas un grisé* » — n'était rendu nulle part sur le plateau : le thème posait l'état
 * final d'un frame à l'autre. `rb-bd-runes.css` l'anime, et ce parcours est ce qui le prouve.
 *
 * <a id="a1-pourquoi-ici"></a>
 * **Il faut un navigateur, et rien d'autre ne peut le voir.** Une transition CSS n'existe pas dans
 * un `node --check` ni dans un `node:test` — il n'y a pas de DOM, donc pas de style calculé, donc
 * aucune transition. Et elle ne se prouve pas non plus par lecture du fichier : ce que ces
 * assertions constatent est justement ce que la lecture ne pouvait PAS dire — que la boîte peinte
 * ne change pas de taille entre les deux états, donc qu'il ne reste que la rotation à animer.
 * ================================================================================================== */

/** Le style calculé d'une illustration de rune, et l'angle que sa matrice porte. */
async function art(rune) {
    return rune.evaluate((node) => {
        const img = node.querySelector('img');
        const style = getComputedStyle(img);
        const rect = img.getBoundingClientRect();
        // `matrix(a, b, c, d, e, f)` — l'angle est `atan2(b, a)`, en degrés et arrondi : une
        // rotation de 90° donne `matrix(0, 1, -1, 0, …)` à un flottant près.
        const [a, b] = (style.transform.match(/-?[\d.]+/g) ?? [1, 0]).map(Number);

        return {
            angle: Math.round((Math.atan2(b, a) * 180) / Math.PI),
            width: style.width,
            height: style.height,
            box: [Math.round(rect.width), Math.round(rect.height)],
            // Chrome expose les transitions CSS en cours comme des animations : c'est le seul
            // repère qui distingue « ça a été rendu » de « ça a été ANIMÉ », et il ne dépend
            // d'aucun délai.
            running: img.getAnimations().length,
        };
    });
}

/** Écoute les fins de transition de l'illustration — posée AVANT le geste, et elle lui survit. */
async function watchTransitions(rune) {
    await rune.evaluate((node) => {
        window.__a1 = [];
        node.querySelector('img').addEventListener(
            'transitionend',
            (event) => window.__a1.push(event.propertyName),
        );
    });
}

test.describe('A1 — la rune tourne quand on la tape', () => {
    test('la rotation de la 415.1.a est ANIMÉE, dans les deux sens, et la boîte ne saute pas', async ({ page }) => {
        // <a id="a1-emulate"></a>
        // **Le mode d'animation est posé ICI, à la main, et c'est un CONSTAT désagréable.**
        // `playwright.config.js` annonce `use: { reducedMotion: 'reduce' }` pour toute la suite ;
        // mesuré le 2026-08-18 sur Playwright 1.62.1, cette option **n'a aucun effet** —
        // `matchMedia('(prefers-reduced-motion: reduce)')` répond `false` dans tous les parcours,
        // y compris ceux qui n'y touchent pas, et `test.use({ reducedMotion: … })` n'y change rien
        // non plus. Seul `page.emulateMedia()` bascule réellement le média.
        //
        // Ces deux parcours ne s'en remettent donc pas à la configuration : ils **disent** ce
        // qu'ils veulent, chacun de son côté, et ils resteront justes le jour où la configuration
        // sera réparée. Cette réparation est une autre affaire — elle éteindrait les animations de
        // toute la suite d'un coup, ce qui n'est pas un effet de bord à s'offrir en passant.
        await page.emulateMedia({ reducedMotion: 'no-preference' });

        const sessionId = await startGame(page, { label: 'runes a1', seed: 4503, controllers: ['human', 'cpu'] });

        await openAndKeep(page, sessionId);
        await resumeUntilOwnMainPhase(page);

        const onBoard = page.locator(ON_BOARD);
        await expect(onBoard.first()).toBeVisible();
        const id = await onBoard.first().getAttribute('data-instance-id');
        const rune = page.locator(`[data-runes="p1"] [data-instance-id="${id}"]`);

        // Le cadrage des captures : la rune et ses deux voisines, pour qu'on voie aussi ce que la
        // rangée fait pendant que la carte tourne.
        const box = await rune.boundingBox();
        const clip = { x: box.x - 40, y: box.y - 20, width: 280, height: box.height + 40 };

        const ready = await art(rune);
        expect(ready.angle, 'une rune prête est debout (415.1.a)').toBe(0);
        expect(ready.running, 'rien ne doit être en cours d’animation au repos').toBe(0);
        await page.screenshot({ path: 'test-results/a1-1-prete.png', clip });

        /* ---- (a) taper : la carte tourne, elle ne bascule pas --------------------------------- */

        await watchTransitions(rune);
        await rune.click();
        await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);

        // Une capture EN VOL, et elle n'affirme rien : la transition dure 160 ms et une capture en
        // met quelques dizaines, donc l'image tombe quelque part au milieu du quart de tour. C'est
        // pour l'œil — la preuve, elle, est dans les assertions qui suivent.
        await page.screenshot({ path: 'test-results/a1-2-pendant.png', clip });

        // **La transition va jusqu'au bout, et c'est `transform` qui la porte.** L'écouteur a été
        // posé avant le geste et il a survécu à l'état qui a suivi : la réconciliation du flux
        // garde le nœud (`board.js` `#flux-reconcilie`), donc l'animation n'est pas celle d'une
        // carte fraîchement créée — c'est la même carte qui tourne.
        await expect.poll(() => page.evaluate(() => window.__a1 ?? []), {
            message: 'aucune transition `transform` sur l’illustration de la rune tapée',
        }).toContain('transform');

        const exhausted = await art(rune);
        expect(exhausted.angle, '415.1.a — couchée, c’est tournée de 90°').toBe(90);

        // **Ce que la lecture ne pouvait pas dire** : la boîte PEINTE est la même des deux côtés,
        // donc il n'y a rien d'autre que l'angle qui change — pas de saut de taille au premier
        // frame, et une transition qui a quelque chose à interpoler.
        expect(exhausted.width, 'l’illustration a changé de largeur en tournant').toBe(ready.width);
        expect(exhausted.height, 'l’illustration a changé de hauteur en tournant').toBe(ready.height);
        // Et la carte tournée occupe bien la place transposée : la rangée s'élargit.
        expect(exhausted.box).toEqual([ready.box[1], ready.box[0]]);
        await page.screenshot({ path: 'test-results/a1-3-couchee.png', clip });
        await settle(page);

        /* ---- (b) annuler : elle se redresse, animée elle aussi -------------------------------- */

        await watchTransitions(rune);
        await rune.click();
        await expect(rune).not.toHaveClass(/rb-bd__rune--exhausted/);

        await expect.poll(() => page.evaluate(() => window.__a1 ?? []), {
            message: 'le redressement n’est pas animé',
        }).toContain('transform');
        expect((await art(rune)).angle).toBe(0);
        await settle(page);

        /* ---- (c) le rendu INITIAL n’anime rien ------------------------------------------------ */

        // On la couche, puis on recharge : le nœud arrive dans le DOM avec sa classe, donc il n'y a
        // pas de valeur de départ à interpoler. Une carte déjà couchée ne doit pas se mettre à
        // tourner parce qu'on a ouvert la page.
        await rune.click();
        await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);
        await settle(page);

        await page.reload();
        await settle(page);
        await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);

        const reloaded = await art(rune);
        expect(reloaded.angle, 'une rune couchée est couchée dès l’ouverture').toBe(90);
        expect(reloaded.running, 'le rendu initial a lancé une animation').toBe(0);
    });
});

/**
 * `prefers-reduced-motion: reduce` — l'état reste, la transition part (§17).
 *
 * Il pose son média lui-même, pour la raison mesurée plus haut (`#a1-emulate`) : l'option de la
 * configuration n'en pose aucun. C'est la vérification que la branche `@media` de
 * `rb-bd-runes.css` porte bien sur les DEUX transitions — l'illustration et sa case.
 */
test('sous `prefers-reduced-motion`, la rune se couche sans tourner', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });

    const sessionId = await startGame(page, { label: 'runes a1 reduce', seed: 4504, controllers: ['human', 'cpu'] });

    await openAndKeep(page, sessionId);
    await resumeUntilOwnMainPhase(page);

    const onBoard = page.locator(ON_BOARD);
    await expect(onBoard.first()).toBeVisible();
    const id = await onBoard.first().getAttribute('data-instance-id');
    const rune = page.locator(`[data-runes="p1"] [data-instance-id="${id}"]`);

    await watchTransitions(rune);
    await rune.click();
    await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);

    // L'ÉTAT est là — la rotation est l'état (415.1.a), elle ne se coupe jamais…
    const exhausted = await art(rune);
    expect(exhausted.angle).toBe(90);
    // …et rien n'a été animé pour y arriver.
    expect(exhausted.running, 'une transition tourne malgré `reduce`').toBe(0);
    expect(await page.evaluate(() => window.__a1 ?? []), 'une transition s’est terminée malgré `reduce`').toEqual([]);
});
