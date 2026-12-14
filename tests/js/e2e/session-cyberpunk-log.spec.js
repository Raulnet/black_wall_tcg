/*
 * LE JOURNAL À L'ÉCRAN (cyberpunk E9/5.24, ADR 0730, ADR 0823). Point de test : `end-of-turn` de `cyberpunk-turn` (la fin
 * du tour 1), vue du siège 0. La page lit les pas du CPU jusqu'au roll in du siège 0 au tour 3 ; le journal est alors
 * celui que `GET /api/sessions/{id}/journal` sert au siège 0, jusqu'au rang peint.
 *
 * On éprouve : chaque ligne recopie la phrase servie, dans l'ordre servi, sans en composer une ; la colonne du joueur
 * suit le siège servi (« Vous » le siège 0, « Adv. » le siège 1) ; le tour est le `turn` servi (« T2 »), vide pendant la
 * mise en place ; la dernière ligne est visible ; aucune carte de la main ou du deck du siège 1 n'est nommée, ni par son
 * nom (quand aucune carte publique ne le porte), ni par son identité.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.24-captures';

async function served(page, id, what) {
    const response = await page.request.get(`/api/sessions/${id}/${what}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Les noms et identités des cartes que le siège 0 ne voit pas : la main et le deck du siège 1 (l'état brut servi). */
function hiddenOf(state, catalogue) {
    const seen = new Set();
    for (const seat of state.seats) {
        for (const [zone, cards] of Object.entries(seat.zones)) {
            const hidden = seat.seat === 1 && (zone === 'hand' || zone === 'deck');
            const faceDown = zone === 'legends';
            if (!hidden && !faceDown && Array.isArray(cards)) {
                cards.forEach((card) => seen.add(catalogue[card.card]?.name));
            }
        }
    }
    const theirs = [...state.seats[1].zones.hand, ...state.seats[1].zones.deck];

    return { ids: theirs.map((card) => card.id),
        names: [...new Set(theirs.map((card) => catalogue[card.card]?.name))].filter((name) => name && !seen.has(name)) };
}

test('end-of-turn : le journal servi au siège 0, tour · joueur · phrase, la dernière ligne visible', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'end-of-turn');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board).toHaveAttribute('data-reading', 'false', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    const now = await served(page, id, 'state');
    expect(now.projection.awaiting).toMatchObject({ seat: 0, kind: 'roll_in' });
    const journal = (await served(page, id, 'journal')).filter((line) => line.sequence <= now.sequence);
    expect(journal.length).toBeGreaterThan(0);
    expect(journal.some((line) => line.seat === 1 && line.turn === 2), 'une ligne du CPU au tour 2').toBe(true);

    const log = board.locator('[data-k="log"]');
    // E9/5.25.1 (ADR 0823) : les pioches que la page a vues passer s'ajoutent entre ces lignes, marquées `data-imposed`.
    const rows = log.locator('li:not([data-imposed])');
    await expect(rows).toHaveCount(journal.length, READ);
    await expect(log.locator('li[data-imposed]').first()).toHaveText(/Pioche \d+/);
    await expect(rows.locator('span:nth-child(3)')).toHaveText(journal.map((line) => line.text));
    await expect(rows.locator('span:nth-child(1)'))
        .toHaveText(journal.map((line) => (line.turn > 0 ? `T${line.turn}` : '')));
    await expect(rows.locator('span:nth-child(2)'))
        .toHaveText(journal.map((line) => (line.seat === 0 ? 'Vous' : 'Adv.')));
    for (const [index, line] of journal.entries()) {
        await expect(rows.nth(index).locator('span:nth-child(2)'))
            .toHaveAttribute('data-seat', line.seat === 0 ? 'p1' : 'p2');
    }
    await expect(rows.last()).toBeInViewport();

    // Rien de la main ni du deck du siège 1 : le masque est celui du serveur, l'écran n'y ajoute rien.
    const catalogue = JSON.parse(await board.getAttribute('data-cards'));
    const hidden = hiddenOf(now.state, catalogue);
    const text = await log.innerText();
    for (const name of hidden.names) {
        expect(text, name).not.toContain(name);
    }
    for (const card of hidden.ids) {
        expect(text, card).not.toMatch(new RegExp(`\\b${card}\\b`));
    }
    await capture(page, FOLDER, 'end-of-turn');
});
