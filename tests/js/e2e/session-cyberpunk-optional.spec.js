/*
 * L'EFFET FACULTATIF (cyberpunk E9/5.31, règle 2.1.1, lignes 6.6 et 6.7 ; ADR 0828, 0840, 0845 ; la séquence B15b de
 * `cp-anim-kit.html`). Le point de test est `may` de `cyberpunk-effects` (fiche E9/4.1) — tour 5, Hanako Arasaka: In a
 * Gilded Cage vient d'être jouée et son {Play} se résout : la demande `optional_effect` est posée au siège 0 sur
 * « Reveal any number of cards … », deux offres, `apply_effect` puis `decline_effect`, sans prix. La fenêtre montre la
 * source et sa ligne servie, puis « Appliquer » avec la carte et l'instruction servie, et « Ne pas appliquer » en
 * dernier, sur Entrée. Le scénario ne joue QUE la réponse que la partie enregistrée a jouée, `apply_effect` ; l'état
 * suivant est celui que la partie attend : le « may » pris (une liaison à `effects.1.modality`), la demande close, puis
 * la fenêtre qui revient pour le choix des cartes révélées (`choose_targets`, le point `search-reveal`).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.31-captures';
const HANAKO = 'hanako-arasaka-in-a-gilded-cage';
const REVEAL = 'Reveal any number of cards with cost equal to any friendly Gig values';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

test('may : la source et sa ligne, appliquer ou non, la réponse enregistrée prend le « may »', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'may');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'optional_effect', rule: '2.1.1',
        effect: { card: HANAKO, line: 0, at: 'effects.1.modality', text: REVEAL } });
    expect(before.legalActions.map((one) => [one.id, one.cost])).toEqual([['apply_effect', null],
        ['decline_effect', null]]);
    const line = before.effects.resolving.text;
    expect(line).toContain(REVEAL);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    // La fenêtre : le libellé servi, la source et sa ligne, « Appliquer » avec la carte, « Ne pas appliquer » sur Entrée.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'optional_effect');
    await expect(modal.locator('[data-trigger-q]')).toHaveText(before.awaiting.label);
    await expect(modal.locator('[data-trigger-source] b')).toHaveText(before.cards[HANAKO].name);
    await expect(modal.locator('[data-trigger-line]')).toHaveText(line);
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action)))
        .toEqual(['apply_effect', 'decline_effect']);
    const apply = modal.locator('[data-action="apply_effect"]');
    await expect(apply.locator('b')).toHaveText(before.legalActions[0].label);
    await expect(apply.locator('small')).toHaveText(REVEAL);
    await expect(apply.locator('.cp-card')).toHaveCount(1);
    const decline = modal.locator('[data-trigger-last]');
    await expect(decline).toHaveAttribute('data-action', 'decline_effect');
    await expect(decline.locator('b')).toHaveText(before.legalActions[1].label);
    await expect(decline.locator('kbd')).toHaveText('Entrée');
    await expect(decline).toBeFocused();
    await expect(modal.locator('.cp-card[data-id]:not([data-id=""])')).toHaveCount(0);
    await capture(page, FOLDER, '01-may');
    expect(sent).toHaveLength(0);

    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await apply.click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: 'apply_effect' }]);
    await expect(page.locator('[data-refused]')).toBeHidden();

    // L'état suivant est celui que la partie enregistrée attend : le « may » pris, la demande close.
    const taken = await served(page, id, start.sequence + 1);
    expect(taken.projection.awaiting?.kind).not.toBe('optional_effect');
    expect(taken.state.effects.resolving.done).toEqual(expect.arrayContaining([
        expect.objectContaining({ at: 'effects.1.modality' })]));

    // Le plateau avance les pas imposés : la fenêtre revient pour la demande suivante, le choix des cartes révélées.
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'choose_targets', READ);
    const now = (await served(page, id)).projection;
    expect(now.awaiting).toMatchObject({ seat: 0, kind: 'choose_targets' });
    await capture(page, FOLDER, '02-la-fenetre-revient');
    expect(sent).toHaveLength(1);
});
