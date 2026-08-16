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

import { openAndKeep, resumeUntilOwnMainPhase, settle, startGame } from './_game.js';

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

    /* ---- (c) clic droit : elle est recyclée, et elle reste VISIBLE ---------------------------- */

    await rune.click({ button: 'right' });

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
    // joueur apprend pourquoi. Le code est fermé (`RefusalCode`), donc il se cherche.
    const box = page.locator('[data-board-error]');
    await expect(box).toBeVisible();
    await expect(box).toContainText(/\[(not_your_seat|nobody_is_awaited)\]/);
    // Plateau intact : rien n'a bougé, ni la rune ni le compteur.
    await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);
    await expect(page.locator(EXHAUSTED)).toHaveText(`1/${runes}`);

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
    expect(rows.find((row) => row.actionId.startsWith('add:exhaust:')).rule).toBe('429.2');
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
    // lettre choisie pour sa mnémonique (`runes.js` `#le-clavier`).
    await page.keyboard.press('ContextMenu');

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
