/*
 * CRÉER UNE PARTIE ONE PIECE À L'ÉCRAN (one-piece E6/4.1) — humain contre CPU, puis arriver sur sa page.
 *
 * Le parcours passe par l'ÉCRAN : le jeu choisi sur sa fiche, « New game », le siège 0 humain et le siège 1 CPU sans
 * autre choix, le comportement du plugin présélectionné, deux listes de démonstration (importées par `make db-e2e`)
 * dont le Leader se lit sous le champ, puis `POST /api/sessions` et la redirection. La page de partie est celle du
 * plugin, en lecture seule : les deux Leaders et la taille de chaque zone lus depuis `/state`, sans le plateau
 * Riftbound.
 *
 * Le jeu courant est mis en SESSION en ouvrant la fiche ; le `finally` le vide (`?game=0`), comme
 * `deck-build-onepiece.spec.js`, pour qu'un parcours Riftbound joué après ne reçoive pas One Piece par défaut.
 */

import { expect, test } from '@playwright/test';

import { TAG } from './_game.js';

const GAME = 'One Piece Card Game';
const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';

test('créer une partie One Piece humain contre CPU et arriver sur sa page', async ({ page }) => {
    try {
        await page.goto('/games');
        const game = await page.locator('a[href^="/games/"]', { hasText: GAME }).first().getAttribute('href');
        await page.goto(String(game));
        await page.locator('main a', { hasText: 'New game' }).first().click();
        await expect(page).toHaveURL(/\/games\/\d+\/sessions\/new$/);

        // Humain contre CPU, et rien d'autre à choisir.
        await expect(page.locator('[data-seat="0"] [data-controller]')).toHaveCount(1);
        await expect(page.locator('[data-seat="0"] [data-controller]')).toHaveValue('human');
        await expect(page.locator('[data-seat="1"] [data-controller]')).toHaveValue('cpu');
        await expect(page.locator('[data-seat="0"] [data-behaviour-field]')).toBeHidden();
        await expect(page.locator('#behaviour-1')).toHaveValue('random_legal:kind');
        await expect(page.locator('#behaviour-1 option:checked')).toContainText('(default)');

        // Le Leader du deck choisi, recopié de l'option servie.
        await page.locator('#deck-0').selectOption({ label: `${ACE} — Portgas D. Ace` });
        await expect(page.locator('[data-seat="0"] [data-deck-preview-text]'))
            .toHaveText('Leader — Portgas D. Ace · OP16-001');
        await page.locator('#deck-1').selectOption({ label: `${LUFFY} — Monkey D. Luffy` });
        await expect(page.locator('[data-seat="1"] [data-deck-preview-text]')).toContainText('OP16-022');

        await page.locator('#name-0').fill(`${TAG}onepiece human`);
        await page.locator('#seed').fill('4141');

        const [request] = await Promise.all([
            page.waitForRequest((sent) => sent.url().endsWith('/api/sessions') && sent.method() === 'POST'),
            page.locator('[data-submit]').click(),
        ]);
        const seats = request.postDataJSON().seats;
        expect(seats.map((seat) => [seat.controller, seat.behaviour ?? null]))
            .toEqual([['human', null], ['cpu', 'random_legal:kind']]);

        await page.waitForURL(/\/sessions\/\d+$/);

        // La page du plugin, en lecture seule : l'état 0 lu depuis `/state`.
        await expect(page.locator('#op-state-zero')).toBeVisible();
        await expect(page.locator('[data-setup-to-come]')).toContainText('Setup to come');
        await expect(page.locator('[data-seats] section')).toHaveCount(2);
        const seat0 = page.locator('[data-seats] section[data-seat="0"]');
        await expect(seat0.locator('[data-leader-name]')).toHaveText('Portgas D. Ace');
        await expect(seat0.locator('[data-zone="deck"]')).toHaveText('50');
        await expect(seat0.locator('[data-zone="hand"]')).toHaveText('0');
        await expect(page.locator('[data-seats] section[data-seat="1"] [data-leader-name]'))
            .toHaveText('Monkey D. Luffy');
        await expect(page.locator('[data-status]')).toHaveText('setup');
        await expect(page.locator('script[src="/js/session/main.js"]')).toHaveCount(0);
    } finally {
        await page.goto('/sessions?game=0');
    }
});
