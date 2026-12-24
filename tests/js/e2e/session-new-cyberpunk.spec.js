/*
 * CRÉER UNE PARTIE CYBERPUNK À L'ÉCRAN (cyberpunk E9/3.2) — humain contre CPU, puis arriver sur sa page.
 *
 * Le parcours passe par l'ÉCRAN : le jeu choisi sur sa fiche, « New game », le siège 0 humain et le siège 1 CPU sans
 * autre choix, le comportement du plugin présélectionné (`baseline`), deux listes importées par `make db-e2e` dont les
 * trois Legends se lisent sous le champ, puis `POST /api/sessions` et la redirection. La page de partie est celle du
 * plugin (E9/3.1) : elle lit `/state`, fait avancer la partie un pas à la fois tant que rien n'est demandé au siège 0,
 * et s'arrête sur sa PREMIÈRE demande — jouer premier ou second, ou la main de départ si le CPU a choisi.
 *
 * Écrit pour Cyberpunk et n'importe rien des parcours d'un autre jeu (ADR 0064). Le jeu courant est mis en SESSION en
 * ouvrant la fiche ; le `finally` le vide (`?game=0`), pour qu'un parcours joué après ne reçoive pas Cyberpunk par
 * défaut. Une capture de l'écran rempli et de la page ouverte, sur demande (`CP_CAPTURES=1`).
 */

import { expect, test } from '@playwright/test';

import { capture } from './_cyberpunk-fixture.js';
import { TAG } from './_game.js';

const GAME = 'Cyberpunk TCG';
const MINE = 'gig control GGY';
const THEIRS = 'Hanako Control BBG';
/** Le lecteur traverse les gestes de la mise en place (le deal seul dure ~3,6 s) : une attente large. */
const READ = { timeout: 30000 };

test('créer une partie Cyberpunk humain contre CPU et arriver sur sa première demande', async ({ page }) => {
    try {
        await page.goto('/games');
        const game = await page.locator('a[href^="/games/"]', { hasText: GAME }).first().getAttribute('href');
        await page.goto(String(game));
        await page.locator('main a', { hasText: 'New game' }).first().click();
        await expect(page).toHaveURL(/\/games\/\d+\/sessions\/new$/);
        await expect(page.locator('#session-form')).not.toContainText('One Piece');
        await expect(page.locator('#session-form')).not.toContainText('Leader');

        // Humain contre CPU, et rien d'autre à choisir ; le comportement par défaut du plugin.
        await expect(page.locator('[data-seat="0"] [data-controller]')).toHaveCount(1);
        await expect(page.locator('[data-seat="0"] [data-controller]')).toHaveValue('human');
        await expect(page.locator('[data-seat="1"] [data-controller]')).toHaveValue('cpu');
        await expect(page.locator('[data-seat="0"] [data-behaviour-field]')).toBeHidden();
        await expect(page.locator('#behaviour-1')).toHaveValue('baseline');
        await expect(page.locator('#behaviour-1 option:checked')).toContainText('(default)');

        // Les trois Legends du deck choisi, recopiées de l'option servie.
        await page.locator('#deck-0').selectOption({ label: MINE });
        const mine = page.locator('[data-seat="0"] [data-deck-preview-text]');
        await expect(mine).toHaveText(/^Legends — /);
        for (const legend of ['Hanako Arasaka', 'Kerry Eurodyne', 'Padre']) {
            await expect(mine).toContainText(legend);
        }
        await expect(mine).toHaveText(
            String(await page.locator('#deck-0 option:checked').getAttribute('data-preview-text')),
        );
        await page.locator('#deck-1').selectOption({ label: THEIRS });
        await expect(page.locator('[data-seat="1"] [data-deck-preview-text]')).toContainText('Alt Cunningham');

        await page.locator('#name-0').fill(`${TAG}cyberpunk human`);
        await page.locator('#seed').fill('3232');
        await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
        await capture(page, '3.2-captures', 'creation-screen');

        const [request] = await Promise.all([
            page.waitForRequest((sent) => sent.url().endsWith('/api/sessions') && sent.method() === 'POST'),
            page.locator('[data-submit]').click(),
        ]);
        const seats = request.postDataJSON().seats;
        expect(seats.map((seat) => [seat.controller, seat.behaviour ?? null]))
            .toEqual([['human', null], ['cpu', 'baseline']]);

        // La page de partie du plugin (E9/3.1), arrêtée sur la première demande posée au siège 0.
        await page.waitForURL(/\/sessions\/\d+$/);
        const id = Number(new URL(page.url()).pathname.split('/').pop());
        const board = page.locator('[data-cyberpunk-board]');
        await expect(board).toHaveAttribute('data-painted', 'true', READ);
        await expect(page.locator('[data-state-error]')).toBeHidden();
        await expect(page.locator('script[src="/js/session/main.js"]')).toHaveCount(0);

        await expect(async () => {
            const served = (await (await page.request.get(`/api/sessions/${id}/state`)).json()).data;
            expect(served.projection.awaiting?.seat, 'une demande posée au siège 0').toBe(0);
            await expect(board).toHaveAttribute('data-sequence', String(served.sequence), { timeout: 1000 });
            await expect(board.locator('[data-ask-kind]'))
                .toHaveAttribute('data-ask-kind', served.projection.awaiting.kind, { timeout: 1000 });
        }).toPass(READ);
        await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
        await capture(page, '3.2-captures', 'first-request');
    } finally {
        await page.goto('/sessions?game=0');
    }
});
