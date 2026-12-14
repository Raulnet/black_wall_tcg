/*
 * CHOISIR UN GIG (cyberpunk E9/5.33, ligne 6.4, séquence B11 ; ADR 0828, 0845, 0846, 0847). Le point de test est
 * `gig-target` de `cyberpunk-effects` — tour 4, le CPU attaque, Augmented Negotiators a bloqué : Zetatech Faceplate se
 * résout (« adjust a Gig by up to 1 ») et la demande `choose_targets` est posée au siège 0 : un Gig, quatre dés
 * offerts, une offre par dé. La fenêtre montre chaque dé offert tel que le plateau le dessine (sa forme, sa valeur, la
 * couleur de son propriétaire), sa forme et sa valeur en mots, son Gig area, et le compte demandé ; le plateau reste
 * sous le voile. Le scénario ne joue QUE la réponse que la partie enregistrée a jouée, `choose_targets:s0-d4`, et
 * l'état suivant est celui que la partie attend : le point `gig-adjust`, la demande `choose_number` sur le même effet.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.33-captures';
const CHOSEN = 'choose_targets:s0-d4';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

test('gig-target : les Gigs offerts dans la fenêtre, le compte, la réponse enregistrée', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'gig-target');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'choose_targets', rule: '10.31.2',
        effect: { card: 'zetatech-faceplate', line: 1, min: 1, max: 1 } });
    const offered = before.legalActions.map((one) => one.id);
    expect(offered).toEqual(['choose_targets:s0-d4', 'choose_targets:s0-d6', 'choose_targets:s1-d4',
        'choose_targets:s1-d6']);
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

    // La fenêtre : la source et son texte servi, le compte demandé, une entrée par Gig offert dans l'ordre servi.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'choose_targets');
    await expect(modal.locator('[data-trigger-source] b')).toHaveText('Zetatech Faceplate');
    await expect(modal.locator('[data-trigger-text]')).toHaveText(before.awaiting.effect.text);
    await expect(modal.locator('[data-target-count]')).toHaveText('Choisissez 1 Gig.');
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action))).toEqual(offered);
    const dice = before.board.seats.flatMap((seat) => seat.dice.gig.map((die) => ({ ...die, area: seat.seat })));
    for (const die of dice) {
        const entry = modal.locator(`[data-action="choose_targets:${die.id}"]`);
        const n = die.shape.replace(/^d/, '');
        // Le dé du plateau : sa forme, sa valeur servie, la couleur de son propriétaire, sans identité.
        await expect(entry.locator('.cp-gig')).toHaveAttribute('data-owner', die.owner === 0 ? 'p1' : 'p2');
        await expect(entry.locator('.cp-die')).toHaveAttribute('data-d', n);
        await expect(entry.locator('.cp-die__v')).toHaveText(String(die.value));
        await expect(entry.locator('b')).toHaveText(`${die.shape}, valeur ${die.value}`);
        await expect(entry.locator('small')).toContainText(die.area === 0 ? 'Votre Gig area' : 'Gig area adverse');
    }
    await expect(modal.locator('[data-die]')).toHaveCount(0);
    await expect(entries.first()).toBeFocused();
    await capture(page, FOLDER, '01-gig-target');
    expect(sent).toHaveLength(0);

    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await modal.locator(`[data-action="${CHOSEN}"]`).click();
    expect((await answered).status()).toBe(200);

    // L'état suivant est celui que la partie enregistrée attend (`gig-adjust`) : la fenêtre revient pour choose_number.
    expect(sent).toEqual([{ seq: start.sequence, actionId: CHOSEN }]);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(board.locator('[data-trigger] [data-trigger-box]'))
        .toHaveAttribute('data-trigger-kind', 'choose_number', READ);
    const after = (await served(page, id)).projection;
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'choose_number' });
    expect(after.awaiting.effect).toMatchObject({ card: 'zetatech-faceplate', line: 1 });
    await capture(page, FOLDER, '02-le-nombre-suit');
});
