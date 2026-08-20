/*
 * REPRENDRE UN PLATEAU PRÉ-MONTÉ (task-22) — le parcours témoin.
 *
 * Ce fichier n'éprouve pas un geste de plus : il éprouve le **mécanisme** que les tranches 6 à 8
 * de la task-19 vont consommer. Les trois autres parcours de runes montent leur partie, franchissent
 * le Mulligan et déroulent des tours avant leur premier assert — 28 à 36 s chacun, mesurés. Celui-ci
 * fait la même chose en reprenant un état que `make db-e2e` a joué une fois pour tout le monde.
 *
 * <a id="ce-quil-prouve"></a>
 * **Ce qu'il prouve, et qui est le point de la task** : il repasse au vert à un **second** passage
 * sans reconstruction. C'est ce que le retour arrière achète — le premier passage laisse la partie
 * plus loin que l'état nommé, et `resumeStaged()` y revient (`_game.js` `#agir-depuis-un-etat`).
 * Un parcours qui ne le ferait pas serait vert une fois, puis rouge pour toujours, et le défaut se
 * lirait comme une régression du geste plutôt que comme un état déplacé.
 *
 * Le geste choisi est le plus petit qui touche à l'état : taper une rune (164.2.a). Il existe déjà
 * et il est éprouvé de bout en bout par `session-runes.spec.js`, qui reste la référence de CE
 * geste — celui-ci ne le ré-éprouve pas, il s'en sert comme d'un témoin que la partie reprise est
 * bien jouable.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, resumeStaged, settle, stagedState } from './_game.js';

/** L'état que `tests/js/e2e/scenarios/main-phase-runes.json` nomme. */
const STATE = 'main-phase-runes';

/** Les runes de la Base du siège 0 — le même repère que le parcours des runes. */
const ON_BOARD = '[data-runes="p1"] .rb-bd__face[data-instance-id]:not([data-floating])';

/** Le compteur « couchées sur total » de la case (164.2.a, 415.1.a). */
const EXHAUSTED = '[data-runes-exhausted="p1"] .rb-runes__n';

test('un état nommé se LIT sans rien écrire', async ({ page }) => {
    const state = await stagedState(page, STATE);

    // La lecture porte sur le RANG nommé, et elle affirme ce que le checkpoint du scénario a
    // affirmé à la production : le siège 0 est attendu en Main Phase (410.1). Les deux se
    // rejoignent, et c'est ce qui rend l'état nommé fiable — l'un l'a vérifié en le produisant,
    // l'autre le vérifie en le relisant.
    expect(state.projection.viewerSeat).toBe(state.seatIndex);
    expect(state.projection.awaiting.seat).toBe(state.seatIndex);
    expect(state.projection.awaiting.kind).toBe('discretionary');
    expect(state.projection.seq).toBe(state.sequence);

    // L'écran, lui, montre l'état COURANT et non le rang nommé (`_game.js`
    // `#lecture-a-deux-etages`) : ce qu'on constate ici est qu'il RENDU, pas qu'il rende celui-là.
    await expect(page.locator('#board')).toBeVisible();

    // Rien n'a été demandé au moteur en ouvrant : la lecture est une lecture.
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('un état nommé se REPREND, et le geste part depuis lui', async ({ page }) => {
    await resumeStaged(page, STATE);

    // L'état nommé est une Main Phase du siège tenu : le bouton de fin de tour est offert, ce qui
    // est `awaiting` rendu sous forme d'affordance (`turn.js` `#eteindre-nest-pas-decider`). C'est
    // ce que le checkpoint du scénario a AFFIRMÉ à la production ; on le constate ici à l'écran,
    // et les deux doivent se rejoindre.
    await expect(page.locator('[data-end-turn]')).toBeEnabled();

    const onBoard = page.locator(ON_BOARD);
    await expect(onBoard.first()).toBeVisible();

    const before = await page.locator(EXHAUSTED).textContent();
    const total = Number.parseInt(String(before).split('/')[1], 10);
    expect(total, 'un état de Main Phase a des runes en Base (315.3.b)').toBeGreaterThan(0);

    // **Le compte de départ n'est pas supposé à zéro**, et c'est ce qui rend ce parcours rejouable :
    // au premier passage la partie sort de la production, aux suivants d'un retour arrière vers le
    // MÊME état — donc le même compte, quel qu'il soit. L'écrire en dur ferait passer le parcours
    // une fois et le ferait mentir ensuite.
    const exhausted = Number.parseInt(String(before).split('/')[0], 10);

    const id = await onBoard.first().getAttribute('data-instance-id');
    const rune = page.locator(`[data-runes="p1"] [data-instance-id="${id}"]`);

    await rune.click();

    // 415.1.a — couchée à l'écran, et le compteur le dit. Les deux viennent de l'ÉTAT relu, jamais
    // du clic : la partie reprise est une partie, pas une image.
    await expect(rune).toHaveClass(/rb-bd__rune--exhausted/);
    await expect(page.locator(EXHAUSTED)).toHaveText(`${exhausted + 1}/${total}`);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
    await settle(page);
});
