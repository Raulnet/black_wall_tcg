/*
 * CHOISIR UNE OPTION (cyberpunk E9/5.35, règle 10.31, ligne 6.8 ; ADR 0828, 0845 ; la séquence du « choose one » de
 * `cp-anim-scenes.js`, sous la fenêtre B15). Le point de test est `choose-one` de `cyberpunk-effects` (fiche E9/4.1) —
 * tour 1, Muamar Reyes vient d'être appelée et son {Call} se résout : la demande `choose_option` est posée au siège 0,
 * une offre par option (`o0`, `o1`), le texte de chacune servi dans `awaiting.options`. La fenêtre montre la source et
 * « Choose one effect », puis une entrée par option : la carte, le texte servi de l'option, le libellé servi. Le
 * scénario ne joue QUE la réponse que la partie enregistrée a jouée, `choose_option:o0` ; l'état suivant est celui que
 * la partie attend : l'option choisie liée dans l'effet en cours (`done`, `option: 0`), la demande close, puis la
 * fenêtre fermée quand le plateau avance les pas imposés.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.35-captures';
const CHOSEN = 'choose_option:o0';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

test('choose-one : une entrée par option, son texte servi, la réponse enregistrée close la demande', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'choose-one');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'choose_option', rule: '10.31',
        effect: { card: 'muamar-reyes-el-capita-n', text: 'Choose one effect' } });
    expect(before.legalActions.map((one) => one.id)).toEqual([CHOSEN, 'choose_option:o1']);
    expect(before.awaiting.options).toEqual([
        { option: 'o0', text: "A friendly Unit can't be defeated in a fight this turn." },
        { option: 'o1', text: 'Draw 1.' }]);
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

    // La fenêtre : le libellé servi, la source et le texte de l'instruction, une entrée par option dans l'ordre servi.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'choose_option');
    await expect(modal.locator('[data-trigger-q]')).toHaveText(before.awaiting.label);
    await expect(modal.locator('[data-trigger-source] b')).toHaveText(before.cards['muamar-reyes-el-capita-n'].name);
    await expect(modal.locator('[data-trigger-text]')).toHaveText('Choose one effect');
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action)))
        .toEqual(before.legalActions.map((one) => one.id));
    for (const one of before.awaiting.options) {
        const entry = modal.locator(`[data-action="choose_option:${one.option}"]`);
        await expect(entry.locator('b')).toHaveText(one.text);
        await expect(entry.locator('small')).toHaveText('Choisir cet effet');
        await expect(entry.locator('.cp-card')).toHaveCount(1);
    }
    await expect(modal.locator('[data-trigger-last]')).toHaveCount(0);
    await expect(modal.locator('.cp-card[data-id]:not([data-id=""])')).toHaveCount(0);
    await expect(entries.first()).toBeFocused();
    await capture(page, FOLDER, '01-choose-one');
    expect(sent).toHaveLength(0);

    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await modal.locator(`[data-action="${CHOSEN}"]`).click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: CHOSEN }]);
    await expect(page.locator('[data-refused]')).toBeHidden();

    // L'état suivant est celui que la partie enregistrée attend : l'option liée, la demande close.
    const chosen = await served(page, id, start.sequence + 1);
    expect(chosen.projection.awaiting).toBeNull();
    expect(chosen.projection.effects.resolving).toMatchObject({ effect: 1, card: 'muamar-reyes-el-capita-n' });
    expect(chosen.state.effects.resolving.done).toEqual([expect.objectContaining({ at: 'effects.0', option: 0 })]);

    // Le plateau avance les pas imposés : la fenêtre se ferme, aucune demande d'option ne revient.
    await expect(modal.locator('[data-trigger-box]')).toHaveCount(0, READ);
    const now = (await served(page, id)).projection;
    expect(now.awaiting?.kind).not.toBe('choose_option');
    await capture(page, FOLDER, '02-l-option-choisie');
    expect(sent).toHaveLength(1);
});
