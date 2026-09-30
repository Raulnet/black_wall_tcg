/*
 * L'écran de création offre le comportement du CPU, et la partie joue celui qu'on a choisi
 * (task-178, entrée 3, ADR 0105).
 *
 * Le parcours passe par l'ÉCRAN et non par `startGame()` : ce qu'on éprouve est que le sélecteur
 * porte la liste servie, que la description suit le choix, que le payload part avec `behaviour` et
 * que la route le range sur le siège. Il avance ensuite la partie depuis la vue, une relance à la
 * fois, jusqu'au premier Move (144) du siège qui joue `plays_everything` — la preuve que le profil
 * choisi est celui qui décide, et pas un défaut posé en silence.
 *
 * Les deux sièges sont CPU : le siège humain n'apporterait qu'un Mulligan et des passes à
 * cliquer, dont aucun ne dit rien du comportement choisi.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, FAST_DECK, SLOW_DECK, TAG, journalOf, settle } from './_game.js';

test('le comportement plays_everything se choisit à la création, et c’est lui qui joue', async ({ page }) => {
    test.setTimeout(600_000);

    // Le jeu par son NOM, comme `deckId()` résout un deck : un identifiant en dur changerait avec la base.
    await page.goto('/games');
    const game = await page.locator('a[href^="/games/"]', { hasText: 'Riftbound' }).first().getAttribute('href');
    await page.goto(String(game));
    await page.locator('main a', { hasText: 'New game' }).first().click();
    await expect(page).toHaveURL(/\/games\/\d+\/sessions\/new$/);

    // Le sélecteur n'existe qu'au siège CPU ; le siège 1 l'est par défaut.
    const seat1 = page.locator('[data-seat="1"]');
    const select = seat1.locator('[data-behaviour]');
    await expect(select).toBeVisible();
    await expect(page.locator('[data-seat="0"] [data-behaviour-field]')).toBeHidden();

    // Le défaut du plugin est présélectionné et nommé, sa description sous le champ.
    await expect(select).toHaveValue('deck_plan');
    await expect(select.locator('option:checked')).toContainText('(default)');
    const help = seat1.locator('[data-behaviour-description]');
    await expect(help).toContainText('Suit le plan déclaré du deck');

    // Le second profil : la description suit le choix, recopiée de l'option servie.
    await select.selectOption('plays_everything');
    const described = await select.locator('option[value="plays_everything"]').getAttribute('data-description');
    await expect(help).toHaveText(String(described));

    // Le siège 0 passe à la machine : son sélecteur apparaît, au défaut.
    await page.locator('label[for="controller-0-cpu"]').click();
    await expect(page.locator('#behaviour-0')).toBeVisible();
    await expect(page.locator('#behaviour-0')).toHaveValue('deck_plan');

    await page.locator('#deck-0').selectOption({ label: FAST_DECK });
    await page.locator('#deck-1').selectOption({ label: SLOW_DECK });
    await page.locator('#name-0').fill(`${TAG}behaviour cpu0`);
    await page.locator('#name-1').fill(`${TAG}behaviour cpu1`);
    await page.locator('#seed').fill('4178');

    const [request] = await Promise.all([
        page.waitForRequest((sent) => sent.url().endsWith('/api/sessions') && sent.method() === 'POST'),
        page.locator('[data-submit]').click(),
    ]);

    // Ce que l'écran envoie : le défaut pour le siège 0, le choix pour le siège 1.
    expect(request.postDataJSON().seats.map((seat) => seat.behaviour)).toEqual(['deck_plan', 'plays_everything']);

    // La redirection vers la vue de jeu porte l'identifiant — le corps de la réponse, lui, est
    // perdu avec la navigation.
    await page.waitForURL(/\/sessions\/\d+$/);
    const sessionId = Number(new URL(page.url()).pathname.split('/').pop());

    // Ce que la route a rangé sur les sièges, lu là où un humain le lit : la liste des parties écrit
    // le LIBELLÉ servi, l'identifiant en titre.
    await page.goto('/sessions?game=0');
    const row = page.locator('table.rb-table tbody tr', { hasText: `#${sessionId}` });
    await expect(row.locator('.rb-keyword')).toHaveText(['Deck plan', 'Plays everything']);
    await expect(row.locator('.rb-keyword').nth(1)).toHaveAttribute('title', 'plays_everything');

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    // Une relance à la fois, jusqu'au premier Move du siège 1 — la borne fait échouer plutôt que
    // tourner.
    const firstMove = async () => (await journalOf(page, sessionId))
        .find((entry) => entry.seat === 1 && String(entry.actionId ?? '').startsWith('move:'));

    let relaunches = 0;
    while (!(await firstMove()) && relaunches < 60 && await page.locator('[data-resume]').count() > 0) {
        await page.locator('[data-resume]').click();
        relaunches++;
        await settle(page);
    }

    const move = await firstMove();
    expect(move, `aucun Move du siège 1 après ${relaunches} relances`).toBeTruthy();
    expect(move.controller).toBe('cpu');
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});
