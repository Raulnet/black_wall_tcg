/*
 * DÉSIGNER PARTOUT (task-173) — une candidate servie est une candidate cliquable, où qu'elle soit,
 * jouée par un siège HUMAIN dans un vrai navigateur.
 *
 * Chaque plateau naît d'une suite de gestes qu'une partie réelle produit (`StagedScenario`
 * `#rien-nest-fabrique`) : une liste du corpus, une graine, et les décisions du siège 0 d'une partie
 * CPU contre CPU rejouées une à une. Une ligne du tableau du dossier par parcours :
 *
 *  - une unité du Board sous `choice` (`Cull the Weak`, « *each player kills one of their units* ») ;
 *  - le carton d'un Battlefield sous `target` (`Stormbringer`), au clavier ;
 *  - une carte du Trash sous `choice` (`Dr. Mundo, Expert`, « *recycle 3 from your trash* ») — le
 *    tiroir s'ouvre, se redessine d'une question à l'autre, et se referme ;
 *  - le dessus d'un deck, un lot regardé (`Promising Future`) — des FACES au panneau ;
 *  - la main d'en face, révélée (`Mindsplitter`) — des FACES au panneau ;
 *  - l'objet d'une question qui n'est pas une candidate (371.2.a) — marqué, jamais cliquable.
 *
 * Ce que le navigateur seul peut dire : la marque est posée là où la carte est DESSINÉE, l'ordre du
 * panneau est l'ordre SERVI, et l'identifiant composé est accepté — le journal porte la ligne.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged } from './_game.js';

const PANEL = '[data-turn-actions] [data-answers]';

/** Un nœud par son instance — un `instanceId` porte des deux-points, donc entre guillemets. */
const at = (page, scope, instanceId) => page.locator(`${scope} [data-instance-id="${instanceId}"]`);

async function humanRows(page, sessionId, since, actionId) {
    const journal = await journalOf(page, sessionId);

    return journal.filter((row) => row.controller === 'human' && row.sequence >= since && row.actionId === actionId);
}

async function answered(page, sessionId, asking) {
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).seq, { timeout: 30_000 })
        .toBeGreaterThan(asking.seq);
}

test('un sort qui fait tuer — une unité du Board se désigne au clic sous `choice`', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'tuer-une-unite');

    const asking = await projectionOf(page, sessionId);
    const { detail } = asking.awaiting;
    expect(asking.awaiting.kind).toBe('choice');
    expect(detail.source.name).toBe('Cull the Weak');
    expect(detail.candidates.length).toBeGreaterThan(1);

    for (const candidate of detail.candidates) {
        const card = at(page, '#board', candidate.instanceId);
        await expect(card).toHaveClass(/fx-target/);
        await expect(card).toHaveAttribute('role', 'button');
        await expect(card).toHaveAttribute('title', /^Désigner .* \(423\.1\.a\)$/);
        // La question ouverte gagne le nœud : la porte du Move est retirée.
        await expect(card).not.toHaveAttribute('data-move-gesture', /.*/);
    }
    // Toutes dessinées : le panneau ne porte aucune face.
    await expect(page.locator(`${PANEL} [data-answer-face]`)).toHaveCount(0);

    // La SECONDE, jamais la première : c'est celle qu'un siège CPU aurait prise.
    const chosen = detail.candidates[1].instanceId;
    await at(page, '#board', chosen).click();
    await answered(page, sessionId, asking);

    expect(await humanRows(page, sessionId, asking.seq, `choice:${detail.stepIndex}:${chosen}`)).toHaveLength(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('« choose a battlefield » — le carton du lieu se désigne, au clavier', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'designer-un-battlefield');

    const asking = await projectionOf(page, sessionId);
    const { detail } = asking.awaiting;
    expect(asking.awaiting.kind).toBe('target');
    expect(detail.source.name).toBe('Stormbringer');
    expect(detail.candidates.map((row) => row.location)).toEqual(['battlefield:0', 'battlefield:1']);

    const cartons = page.locator('#board .rb-bd__bfcard[data-designation]');
    await expect(cartons).toHaveCount(2);

    const chosen = detail.candidates[1];
    const carton = at(page, '#board', chosen.instanceId);
    await expect(carton).toHaveAttribute('title', `Viser ${chosen.name} (355.8)`);

    await carton.focus();
    await page.keyboard.press('Enter');
    await answered(page, sessionId, asking);

    expect(await humanRows(page, sessionId, asking.seq, `target:${detail.stepIndex}:${chosen.instanceId}`)).toHaveLength(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('« recycle 3 from your trash » — le tiroir s’ouvre, suit les trois questions, et se referme', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'recycler-du-trash');

    let asking = await projectionOf(page, sessionId);
    expect(asking.awaiting.kind).toBe('choice');
    expect(asking.awaiting.detail.source.name).toBe('Dr. Mundo, Expert');
    expect(asking.awaiting.detail.remaining).toBe(3);

    const drawer = page.locator('#trash');
    await expect(drawer).toHaveClass(/show/);

    for (let question = 0; question < 3; question += 1) {
        const { detail } = asking.awaiting;
        const rows = page.locator('#trash [data-trash] [data-designation]');
        await expect(rows).toHaveCount(detail.candidates.length);

        // La DERNIÈRE servie : aucun ordre n'est supposé par l'écran.
        const chosen = detail.candidates.at(-1).instanceId;
        await at(page, '#trash [data-trash]', chosen).click();
        await answered(page, sessionId, asking);
        expect(await humanRows(page, sessionId, asking.seq, `choice:${detail.stepIndex}:${chosen}`)).toHaveLength(1);

        // Le tiroir ouvert suit le Trash SERVI : la carte recyclée en est sortie.
        await expect(at(page, '#trash [data-trash]', chosen)).toHaveCount(0);
        asking = await projectionOf(page, sessionId);
    }

    // La question qui l'avait ouvert est tranchée : le tiroir se referme.
    await expect(drawer).not.toHaveClass(/show/, { timeout: 30_000 });
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('un lot regardé n’a aucune case — ses cartes sont des FACES du panneau, dans l’ordre servi', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'lot-regarde');

    const asking = await projectionOf(page, sessionId);
    const { detail } = asking.awaiting;
    expect(asking.awaiting.kind).toBe('choice');
    expect(detail.source.name).toBe('Promising Future');

    const faces = page.locator(`${PANEL} [data-answer-face]`);
    await expect(faces).toHaveText(detail.candidates.map((row) => row.name));
    await expect(page.locator('#board [data-designation]')).toHaveCount(0);
    await expect(faces.locator('button:focus')).toHaveCount(0);

    const chosen = detail.candidates.at(-1).instanceId;
    await page.locator(`${PANEL} [data-answer="choice:${detail.stepIndex}:${chosen}"]`).click();
    await answered(page, sessionId, asking);

    expect(await humanRows(page, sessionId, asking.seq, `choice:${detail.stepIndex}:${chosen}`)).toHaveLength(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('la main d’en face, révélée — ses candidates sont des FACES du panneau', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'main-adverse-revelee');

    const asking = await projectionOf(page, sessionId);
    const { detail } = asking.awaiting;
    expect(asking.awaiting.kind).toBe('target');
    expect(detail.source.name).toBe('Mindsplitter');
    expect(new Set(detail.candidates.map((row) => row.location))).toEqual(new Set(['hand:1']));

    const faces = page.locator(`${PANEL} [data-answer-face]`);
    await expect(faces).toHaveText(detail.candidates.map((row) => row.name));
    await expect(page.locator(`${PANEL} [data-answers-source]`)).toHaveText('« Mindsplitter »');

    const chosen = detail.candidates[2].instanceId;
    await page.locator(`${PANEL} [data-answer="target:${detail.stepIndex}:${chosen}"]`).click();
    await answered(page, sessionId, asking);

    expect(await humanRows(page, sessionId, asking.seq, `target:${detail.stepIndex}:${chosen}`)).toHaveLength(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('371.2.a — l’unité EN SUSPENS est marquée pendant que le panneau pose la question', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'remplacement-optionnel');

    const asking = await projectionOf(page, sessionId);
    const doomed = asking.awaiting.detail.replacement.instanceId;

    const unit = at(page, '#board', doomed);
    await expect(unit).toHaveClass(/fx-select/);
    // Un objet, pas une réponse : aucune activation n'est promise.
    await expect(unit).not.toHaveAttribute('data-designation', /.*/);
    await expect(page.locator('[data-designation-subject]')).toHaveCount(1);

    await page.locator(`${PANEL} [data-answer="replace:decline:${doomed}"]`).click();
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).awaiting.rule, { timeout: 30_000 })
        .not.toBe('371.2.a');
    await expect(page.locator('[data-designation-subject]')).toHaveCount(0);
});
