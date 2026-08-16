/*
 * FINIR SON TOUR (305) — le premier geste de JEU que ce front envoie, sur une partie réelle.
 *
 * Tranche 3 de la task-19. La tranche 2 avait posé une Command sur le fil, mais c'était une
 * décision de MISE EN PLACE : la partie ne bougeait pas encore. Celle-ci fait tourner le tour, donc
 * c'est ici qu'on vérifie ce qu'aucun test unitaire ne peut voir — que le geste part, que le moteur
 * déroule ce qui suit tout seul (l'Ending Phase, puis le tour d'en face), et qu'on revient à une
 * Main Phase qui nous appartient un tour plus loin.
 *
 * **Le principe se vérifie ici sous sa forme la plus tentante** : un bouton éteint ressemble à une
 * légalité calculée à l'écran. Ce parcours constate l'inverse — il est éteint exactement quand le
 * serveur dit qu'il attend quelqu'un d'autre, et son `title` est la ligne d'attente **elle-même**,
 * mot pour mot, avec sa règle. Rien n'est déduit du plateau, du coût ni de la phase.
 *
 * Ce qui n'est PAS éprouvé ici, faute d'objet : les deux autres passes — `chain:pass_priority` (339)
 * et `showdown:pass_focus` (347.2) —, qui sont d'autres gestes et d'autres tranches (5 et 6). Ce
 * bouton n'en porte aucune, et le test unitaire est ce qui empêchera de l'y brancher en passant.
 */

import { expect, test } from '@playwright/test';

import { openAndKeep, settle, startGame } from './_game.js';

/**
 * Relance la partie jusqu'à ce que la Main Phase du siège 0 s'ouvre.
 *
 * Il en faut un parce que **le premier joueur est tiré au sort** (115) : le siège humain ouvre la
 * partie une fois sur deux, et l'autre fois il faut d'abord laisser le tour d'en face se dérouler.
 * Le repère est le bouton lui-même — « il est offert » est exactement l'état qu'on cherche, et
 * l'attendre plutôt qu'un numéro de tour garde ce parcours indépendant de la graine.
 *
 * La borne existe pour que ce parcours échoue au lieu de tourner : deux ou trois relances suffisent,
 * vingt sont très au-dessus de ce qu'une ouverture peut demander.
 *
 * @param {import('@playwright/test').Page} page
 * @returns {Promise<number>} le nombre de relances qu'il a fallu
 */
async function resumeUntilOwnMainPhase(page) {
    const endTurn = page.locator('[data-end-turn]');
    const resume = page.locator('[data-resume]');
    let relaunches = 0;

    while (!(await endTurn.isEnabled()) && relaunches < 20) {
        if (await resume.count() === 0) {
            break;
        }

        await resume.click();
        relaunches++;
        await settle(page);
    }

    await expect(endTurn).toBeEnabled();

    return relaunches;
}

/** Le numéro de tour affiché par le bandeau (`T4` → `4`). */
async function turnNumber(page) {
    return Number.parseInt((await page.locator('[data-turn]').textContent()).replace(/\D+/g, ''), 10);
}

test('le bouton de fin de tour est offert en Main Phase, l’envoie, et le tour tourne', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'turn pass', seed: 4401, controllers: ['human', 'cpu'] });

    await openAndKeep(page, sessionId);

    /* ---- (a) il devient offert quand la 410.1 attend ce siège -------------------------------- */

    const endTurn = page.locator('[data-end-turn]');

    // Il est TOUJOURS présent, y compris avant d'être offert (UX §41 : l'action qui permet de
    // continuer est toujours au même endroit). Un bouton qui apparaîtrait ferait chercher où il est
    // passé ; un bouton éteint dit POURQUOI il ne peut rien, dans son `title`.
    await expect(endTurn).toBeAttached();

    await resumeUntilOwnMainPhase(page);

    // La ligne d'attente et le bouton disent la MÊME chose au même moment — l'une en toutes lettres,
    // l'autre sous la forme d'une affordance. C'est le contrat de la tranche : le bouton REND
    // `awaiting`, il ne calcule rien.
    await expect(page.locator('[data-awaiting]')).toContainText('discretionary');
    await expect(page.locator('[data-awaiting] .rb-ruleref')).toHaveText('410.1');
    await expect(endTurn).toBeEnabled();
    // Offert, il cite sa règle au survol et non dans une puce : le libellé ferme la question du
    // moment, et un `§305` accolé n'ajouterait qu'un chiffre à écarter du regard.
    expect(await endTurn.getAttribute('title')).toContain('305');
    await expect(endTurn.locator('.rb-ruleref')).toHaveCount(0);

    const before = await turnNumber(page);

    /* ---- (b) le clic part, et le moteur déroule ce qui suit ---------------------------------- */

    await endTurn.click();

    // La partie a repris toute seule : l'Ending Phase, puis la main qui change (316.5). La boucle
    // s'arrête à la frontière du tour (317.3), donc « Tour suivant » réapparaît — c'est le RYTHME que
    // le navigateur demande, jamais une décision.
    await expect(page.locator('[data-resume]')).toBeVisible();
    await settle(page);

    /* ---- (c) pendant le tour d’en face, il est ÉTEINT ---------------------------------------- */

    // Et son titre est la ligne d'attente elle-même : les deux sont lus dans le même `awaiting`, donc
    // ils ne peuvent pas se contredire. On compare le TITRE au texte affiché plutôt qu'à une phrase
    // écrite ici — c'est l'invariant, et il reste vrai quelle que soit l'attente du moment.
    await expect(endTurn).toBeDisabled();

    // La ligne rend sa règle dans une puce (« attend CPU — none 410.1 »), le titre entre parenthèses
    // (« attend CPU — none (410.1) ») : ôter les parenthèses rend les deux textuellement identiques,
    // et c'est l'invariant — un seul `awaiting`, deux rendus, aucune paraphrase.
    const line = (await page.locator('[data-awaiting]').textContent()).replace(/\s+/g, ' ').trim();
    const title = (await endTurn.getAttribute('title')).replace(/[()]/g, '');
    expect(title).toBe(line);
    expect(title).not.toContain('305');

    /* ---- (d) on relance, et on revient à une Main Phase à nous, un tour plus loin ------------- */

    await resumeUntilOwnMainPhase(page);

    const after = await turnNumber(page);
    expect(after, `le tour n’a pas avancé (${before} → ${after})`).toBeGreaterThan(before);
    await expect(endTurn).toBeEnabled();

    // Aucune erreur en chemin : le geste a été accepté, donc la boîte du gabarit est restée cachée.
    await expect(page.locator('[data-board-error]')).toBeHidden();

    /* ---- (e) le journal porte la décision, et il dit qu’un HUMAIN l’a prise -------------------- */

    const response = await page.request.get(`/api/sessions/${sessionId}/journal`);
    expect(response.status(), await response.text()).toBe(200);

    const rows = (await response.json()).data
        .filter((row) => row.kind === 'discretionary' && row.seat === 0);

    // L'identifiant CANONIQUE du moteur — `pass` sans suffixe, le même qu'une politique CPU écrirait.
    // C'est tout l'intérêt de composer plutôt que de chercher : une partie mesurée doit pouvoir se
    // comparer à une autre, et un `end_turn` inventé par l'écran aurait rendu les deux incomparables.
    expect(rows.map((row) => row.actionId)).toContain('pass');

    const passed = rows.find((row) => row.actionId === 'pass');
    expect(passed.outcome).toBe('accepted');
    expect(passed.rule).toBe('305');
    expect(passed.controller).toBe('human');
    // `decidedBy` est nul pour un humain : l'absence de stratégie n'est pas une stratégie manquante,
    // c'est quelqu'un qui a décidé lui-même.
    expect(passed.decidedBy).toBeNull();
});

/**
 * Le geste reste atteignable SANS SOURIS.
 *
 * C'est un `<button>`, donc Entrée et Espace l'activent déjà — et c'est précisément pourquoi le
 * module n'écrit aucun `keydown` : un gestionnaire par-dessus ferait partir le geste **deux fois**
 * sur Entrée. Ce parcours est ce qui vérifie que rien n'a été ajouté « pour faire bien », et que le
 * bouton est réellement focusable (un `disabled` oublié, ou un `div` déguisé, le rendrait muet au
 * clavier sans qu'aucune assertion de souris ne le voie).
 */
test('la 305 se joue au clavier — un `<button>`, et rien par-dessus', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'turn keyboard', seed: 4402, controllers: ['human', 'cpu'] });

    await openAndKeep(page, sessionId);
    await resumeUntilOwnMainPhase(page);

    const endTurn = page.locator('[data-end-turn]');
    await endTurn.focus();
    await expect(endTurn).toBeFocused();

    await page.keyboard.press('Enter');

    // UNE fois et une seule : la partie est passée à la suite du tour, pas à celle d'après. Le
    // repère est le journal, seul endroit qui compte les gestes plutôt que leurs conséquences.
    await expect(page.locator('[data-resume]')).toBeVisible();
    await settle(page);

    const response = await page.request.get(`/api/sessions/${sessionId}/journal`);
    const passes = (await response.json()).data
        .filter((row) => row.seat === 0 && row.actionId === 'pass');

    expect(passes, 'la touche Entrée a fait partir le geste deux fois').toHaveLength(1);
});
