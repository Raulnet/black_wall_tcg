/*
 * LE PANNEAU DES RÉPONSES (task-172) — une question sans carte à désigner, répondue par un siège
 * HUMAIN dans un vrai navigateur.
 *
 * Chaque plateau naît d'une suite de gestes qu'une partie réelle produit (`StagedScenario`
 * `#rien-nest-fabrique`) : une liste du corpus, une graine, et les décisions du siège 0 rejouées une
 * à une. Ce que le navigateur seul peut dire :
 *
 *  - **le verbe est SERVI** (`awaiting.detail.answers`, ADR 0101) et le bouton n'existe que parce
 *    qu'il l'est — aucun n'est dessiné en dur ;
 *  - **l'identifiant se COMPOSE** à l'écran et `POST /action` l'accepte : le journal porte la ligne ;
 *  - **aucune réponse n'est choisie d'avance** : aucun bouton n'a le focus quand la question arrive.
 *
 * La quatrième famille jouée par un humain est dans `session-equip.spec.js`
 * `#la-question-de-la-legend-a-ses-boutons` (383.3.a, `basecost:`).
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged } from './_game.js';

const PANEL = '[data-turn-actions] [data-answers]';

test('355.13 — « jusqu’à N » se referme au bouton « Arrêter là »', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'reponse-arreter');

    const asking = await projectionOf(page, sessionId);
    expect(asking.awaiting.kind).toBe('target');
    expect(asking.awaiting.detail.answers, 'le verbe offert, et lui seul').toEqual(['done']);

    const panel = page.locator(PANEL);
    await expect(panel.locator('button')).toHaveText(['Arrêter là']);
    await expect(panel.locator('button:focus'), 'aucune réponse n’a le focus d’office').toHaveCount(0);
    await expect(panel.locator('[data-answers-source]')).toHaveText('« Singularity »');

    // `Échap` ne répond pas : décliner, garder, s'arrêter sont des gestes POSITIFS.
    await page.keyboard.press('Escape');
    expect((await projectionOf(page, sessionId)).seq, 'Échap n’envoie rien').toBe(asking.seq);

    const done = `target:${asking.awaiting.detail.stepIndex}:done`;
    await panel.locator(`[data-answer="${done}"]`).click();

    await expect
        .poll(async () => (await projectionOf(page, sessionId)).awaiting.kind, { timeout: 30_000 })
        .not.toBe('target');

    const journal = await journalOf(page, sessionId);
    expect(
        journal.filter((row) => row.controller === 'human' && row.sequence >= asking.seq && row.actionId === done),
        'la réponse composée est au journal',
    ).toHaveLength(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('449.1 — une case se nomme au bouton, la Base comprise', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'case-nommee');

    const asking = await projectionOf(page, sessionId);
    expect(asking.awaiting.detail.locations.map((location) => location.id)).toEqual(['base', 'battlefield:0']);
    expect(asking.awaiting.detail.answers, '449.1 — la liste EST l’offre, aucun verbe').toBeUndefined();

    const panel = page.locator(PANEL);
    // 141.1 — la Base n'imprime aucun nom (`name: null`) : « Base » est l'étiquette de l'écran.
    await expect(panel.locator('button')).toHaveText(['Base', 'Altar to Unity']);

    const step = asking.awaiting.detail.stepIndex;
    await panel.locator(`[data-answer="location:${step}:battlefield:0"]`).click();

    await expect
        .poll(async () => (await projectionOf(page, sessionId)).seq, { timeout: 30_000 })
        .toBeGreaterThan(asking.seq);

    const journal = await journalOf(page, sessionId);
    expect(
        journal.filter((row) => row.controller === 'human' && row.sequence >= asking.seq && row.actionId === `location:${step}:battlefield:0`),
        'la case désignée est au journal',
    ).toHaveLength(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('371.2.a — un Replacement optionnel se décline au bouton, et « Accepter » n’est pas dessiné', async ({
    page,
}) => {
    const { sessionId } = await resumeStaged(page, 'remplacement-optionnel');

    const asking = await projectionOf(page, sessionId);
    const doomed = asking.awaiting.detail.replacement.instanceId;
    // Le pool ne couvre pas le coût : `accept` n'est pas offert, donc pas servi, donc pas dessiné.
    expect(asking.awaiting.detail.answers).toEqual(['decline']);

    const panel = page.locator(PANEL);
    await expect(panel.locator('button')).toHaveText(['Décliner']);

    await panel.locator(`[data-answer="replace:decline:${doomed}"]`).click();

    await expect
        .poll(async () => (await projectionOf(page, sessionId)).awaiting.rule, { timeout: 30_000 })
        .not.toBe('371.2.a');

    const journal = await journalOf(page, sessionId);
    expect(
        journal.filter((row) => row.controller === 'human' && row.sequence >= asking.seq && row.actionId === `replace:decline:${doomed}`),
    ).toHaveLength(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});
