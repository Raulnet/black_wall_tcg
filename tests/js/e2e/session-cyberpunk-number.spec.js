/*
 * CHOISIR UN NOMBRE (cyberpunk E9/5.34, lignes 6.5 et 6.10, séquences B11 et B15 ; ADR 0828, 0841, 0843, 0845). Le
 * point de test est `gig-adjust` de `cyberpunk-effects` — tour 4, Zetatech Faceplate en cours (« adjust a Gig by up to
 * 1 »), le d4 du siège 0 choisi à 2 : la demande `choose_number` est posée au siège 0, trois offres `n1`, `n-1`, `n0`,
 * et `awaiting.effect.dice` nomme le d4. La fenêtre d'ajustement montre le Gig, un nombre offert à la fois entre « − »
 * et « + », « Annuler » et « OK » ; elle se joue au clavier (Tab, Entrée sur le bouton focalisé), rien ne part avant
 * « OK ». Le scénario ne joue QUE la réponse que la partie enregistrée a jouée, `choose_number:n1` ; puis le d4 passe à
 * 3 sur la table par son geste et le Street Cred du siège 0 suit (5 → 6), tels que servis.
 *
 * E9/5.34.1 (ADR 0853) : la ligne « Valeur » écrit l'arrivée servie avec chaque offre (`awaiting.effect.arrivals`) —
 * « 2 → 3 », l'écart et le Street Cred obtenu —, et ce qu'elle annonce pour +1 est ce que la table montre au rang
 * d'après.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.34-captures';
const ARRIVAL = '5.34.1-captures';
const CHOSEN = 'choose_number:n1';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

test('gig-adjust : la fenêtre d\'ajustement, « − » et « + » au clavier, OK envoie +1, le d4 passe à 3', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'gig-adjust');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'choose_number', rule: '10.31.3',
        effect: { card: 'zetatech-faceplate', line: 1, min: -1, max: 1, dice: ['s0-d4'], arrivals: {
            n1: { value: 3, streetCred: 6 }, 'n-1': { value: 1, streetCred: 4 }, n0: { value: 2, streetCred: 5 } } } });
    expect(before.legalActions.map((one) => one.id)).toEqual(['choose_number:n1', 'choose_number:n-1',
        'choose_number:n0']);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        new MutationObserver(() => {
            const named = document.querySelector('[data-cyberpunk-board]')?.dataset.gesture;
            if (named) {
                window.cpGestures.push(named);
            }
        }).observe(document, { subtree: true, attributes: true, attributeFilter: ['data-gesture'] });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    // La fenêtre : la source et son texte servi, le Gig tel que le plateau le peint, 0 montré, OK focalisé.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'choose_number');
    await expect(modal.locator('[data-trigger-source] b')).toHaveText('Zetatech Faceplate');
    await expect(modal.locator('[data-trigger-text]')).toHaveText(before.awaiting.effect.text);
    const adjust = modal.locator('[data-adjust="s0-d4"]');
    await expect(adjust.locator('.cp-gig')).toHaveAttribute('data-owner', 'p1');
    await expect(adjust.locator('.cp-die')).toHaveAttribute('data-d', '4');
    await expect(adjust.locator('.cp-die__v')).toHaveText('2');
    await expect(adjust).toContainText('d4 · Votre Gig area · départ 2');
    await expect(modal.locator('[data-adjust-offer]')).toHaveText('+1, −1, 0');
    const to = modal.locator('[data-adjust-to]');
    const minus = modal.locator('[data-adjust-step="-1"]');
    const plus = modal.locator('[data-adjust-step="1"]');
    const ok = modal.locator('[data-adjust-ok]');
    await expect(to).toHaveText('2 → 2 0 · Street Cred 5');
    await expect(modal.locator('[data-adjust-cancel]')).toHaveAttribute('data-action', 'choose_number:n0');
    await expect(modal.locator('[data-adjust-cancel]')).toBeEnabled();
    await expect(ok).toHaveAttribute('data-action', 'choose_number:n0');
    await expect(ok).toBeFocused();
    await expect(modal.locator('[data-die]')).toHaveCount(0);
    await capture(page, FOLDER, '01-la-fenetre-s-ouvre');
    await capture(page, ARRIVAL, '01-l-arrivee-au-depart');

    // Au clavier : Tab mène à « − » (la fenêtre garde le focus), Entrée montre −1 et l'éteint, le focus passe à OK.
    await page.keyboard.press('Tab');
    await expect(minus).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(to).toHaveText('2 → 1 −1 · Street Cred 4');
    await expect(minus).toBeDisabled();
    await expect(ok).toHaveAttribute('data-action', 'choose_number:n-1');
    await expect(ok).toBeFocused();
    // Tab, depuis OK, revient au premier bouton allumé : « + » ; Entrée deux fois montre 0 puis +1, « + » s'éteint.
    await page.keyboard.press('Tab');
    await expect(plus).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(to).toHaveText('2 → 2 0 · Street Cred 5');
    await expect(plus).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(to).toHaveText('2 → 3 +1 · Street Cred 6');
    await expect(plus).toBeDisabled();
    await expect(minus).toBeEnabled();
    await expect(ok).toHaveAttribute('data-action', CHOSEN);
    await expect(ok).toBeFocused();
    await capture(page, FOLDER, '02-plus-un-au-clavier');
    await capture(page, ARRIVAL, '02-l-arrivee-pour-plus-un');
    expect(sent).toHaveLength(0);

    // Entrée sur OK : la réponse enregistrée part, seule.
    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await page.keyboard.press('Enter');
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: CHOSEN }]);
    await expect(page.locator('[data-refused]')).toBeHidden();

    // L'effet résolu : le d4 passe à 3 sur la table par son geste, le Street Cred du siège 0 suit, tels que servis.
    const table = board.locator('[data-k="p1-gigs"] .cp-die[data-die="s0-d4"] .cp-die__v');
    await expect(table).toHaveText('3', READ);
    await expect(board.locator('.cp-cred__row[data-seat="p1"] .cp-cred__v')).toContainText('6', READ);
    await expect.poll(() => page.evaluate(() => window.cpGestures.includes('adjust')), READ).toBe(true);
    const after = (await served(page, id)).projection;
    const d4 = after.board.seats[0].dice.gig.find((one) => one.id === 's0-d4');
    expect(d4.value).toBe(3);
    expect(after.board.seats[0].streetCred).toBe(6);
    expect(d4.value).toBe(before.awaiting.effect.arrivals.n1.value);
    expect(after.board.seats[0].streetCred).toBe(before.awaiting.effect.arrivals.n1.streetCred);
    await capture(page, FOLDER, '03-le-d4-passe-a-3');
});
