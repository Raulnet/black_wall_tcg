/*
 * LES TROIS LEGENDS D'UN DECK EN VIGNETTES (cyberpunk E9/3.3, ADR 0791) — l'écran de création d'une partie Cyberpunk.
 *
 * Le deck choisi à un siège montre sous son champ les images de ses trois Legends, dans l'ordre que l'option SERVIE
 * porte (`data-preview-images`), le texte qui les nomme restant dessous ; changer de deck remplace les trois, et
 * « Random » n'en montre aucune. Le JS recopie, il ne compose rien : chaque vignette a la source et le nom que le
 * serveur a écrits, et l'image est réellement chargée (`naturalWidth`).
 *
 * Le composant est partagé : les specs de création de One Piece et de Riftbound gardent que leur aperçu ne change
 * pas. Le jeu courant est mis en SESSION en ouvrant la fiche ; le `finally` le vide (`?game=0`). Une capture sur
 * demande (`CP_CAPTURES=1`).
 */

import { expect, test } from '@playwright/test';

import { capture } from './_cyberpunk-fixture.js';

const GAME = 'Cyberpunk TCG';
const MINE = 'gig control GGY';
const THEIRS = 'Hanako Control BBG';

/** Les vignettes d'un siège, lues à l'écran : source, nom, et l'image chargée. */
async function vignettes(page, seat) {
    return page.locator(`[data-seat="${seat}"] [data-deck-preview-images] img`).evaluateAll((images) =>
        images.map((image) => ({ src: image.getAttribute('src'), alt: image.alt, loaded: image.naturalWidth > 0 })));
}

/** Ce que l'option sélectionnée d'un siège sert. */
async function served(page, seat) {
    return JSON.parse(String(await page.locator(`#deck-${seat} option:checked`).getAttribute('data-preview-images')));
}

test('le deck choisi montre ses trois Legends en vignettes, dans l\'ordre servi', async ({ page }) => {
    try {
        await page.goto('/games');
        const game = await page.locator('a[href^="/games/"]', { hasText: GAME }).first().getAttribute('href');
        await page.goto(String(game));
        await page.locator('main a', { hasText: 'New game' }).first().click();
        await expect(page).toHaveURL(/\/games\/\d+\/sessions\/new$/);

        await page.locator('#deck-0').selectOption({ label: MINE });
        const strip = page.locator('[data-seat="0"] [data-deck-preview-images]');
        await expect(strip).toBeVisible();
        await expect(strip.locator('img')).toHaveCount(3);
        const mine = await served(page, 0);
        expect(mine.map((image) => image.alt)).toEqual([
            'Hanako Arasaka: Daughter of the Emperor',
            'Kerry Eurodyne: Axe, Attitude, Audience',
            'Padre: Man of the Cross',
        ]);
        await expect.poll(() => vignettes(page, 0))
            .toEqual(mine.map(({ src, alt }) => ({ src, alt, loaded: true })));
        await expect(page.locator('[data-seat="0"] [data-deck-preview-text]')).toHaveText(/^Legends — /);

        // Un autre deck remplace les trois vignettes, il ne les ajoute pas.
        await page.locator('#deck-1').selectOption({ label: THEIRS });
        await page.locator('#deck-0').selectOption({ label: THEIRS });
        await expect(strip.locator('img')).toHaveCount(3);
        await expect.poll(() => vignettes(page, 0))
            .toEqual((await served(page, 0)).map(({ src, alt }) => ({ src, alt, loaded: true })));
        await expect(strip.locator('img').first()).toHaveAttribute('alt', /^Alt Cunningham/);

        await page.locator('#deck-0').selectOption({ label: MINE });
        await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
        await capture(page, '3.3-captures', 'three-legends');

        // « Random » ne sert aucune Legend : l'aperçu se cache, vignettes comprises.
        await page.locator('#deck-0').selectOption('random');
        await expect(page.locator('[data-seat="0"] [data-deck-preview]')).toBeHidden();
        await expect(strip.locator('img')).toHaveCount(0);
    } finally {
        await page.goto('/sessions?game=0');
    }
});
