/*
 * LE JOURNAL À L'ÉCRAN (cyberpunk E9/5.24, ADR 0730, ADR 0823). Point de test : `end-of-turn` de `cyberpunk-turn` (la fin
 * du tour 1), vue du siège 0. La page lit les pas du CPU jusqu'au roll in du siège 0 au tour 3 ; le journal est alors
 * celui que `GET /api/sessions/{id}/journal` sert au siège 0, jusqu'au rang peint.
 *
 * On éprouve : chaque ligne recopie la phrase servie, dans l'ordre servi, sans en composer une ; la colonne du joueur
 * suit le siège servi (« Vous » le siège 0, « Adv. » le siège 1) ; le tour est le `turn` servi (« T2 »), vide pendant la
 * mise en place ; la dernière ligne est visible ; aucune carte de la main ou du deck du siège 1 n'est nommée, ni par son
 * nom (quand aucune carte publique ne le porte), ni par son identité.
 *
 * E9/5.24.1 (ADR 0832, les spécifications du journal de One Piece) : le trait de nouveau tour sur la première ligne d'un
 * tour neuf ; la section ne dépasse pas le quart de la barre ; remontée, la liste ne bouge pas quand une ligne arrive,
 * le bouton « ↓ N nouveau(x) » la compte et ramène en bas ; `Début` et `Fin` ; le fondu du haut. Et, pour la question
 * posée à Raulnet, le refus du siège qui regarde tel que le journal le montre (le journal de One Piece n'en montre
 * aucun).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.24-captures';
const SPEC = '5.24.1-captures';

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
    // E9/5.24.1 (ADR 0832) : « — » sans tour, comme le journal de One Piece.
    await expect(rows.locator('span:nth-child(1)'))
        .toHaveText(journal.map((line) => (line.turn > 0 ? `T${line.turn}` : '—')));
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
    // Le trait de nouveau tour : une ligne dont le tour écrit diffère de la ligne d'avant, jamais la première.
    const all = log.locator('li');
    const turns = await all.locator('span:nth-child(1)').allTextContents();
    const fresh = await all.evaluateAll((items) => items.map((li) => li.classList.contains('cp-log__newturn')));
    expect(fresh).toEqual(turns.map((turn, i) => i > 0 && turn !== turns[i - 1]));
    expect(fresh.some(Boolean), 'au moins un tour neuf au point de test').toBe(true);

    // La section ne prend jamais plus du quart de la barre.
    const [section, side] = await page.evaluate(() => [document.querySelector('[data-log-section]'),
        document.querySelector('.cp-side')].map((el) => el.getBoundingClientRect().height));
    expect(section).toBeLessThanOrEqual(side / 4 + 1);
    await capture(page, FOLDER, 'end-of-turn');
    await capture(page, SPEC, 'end-of-turn');
});

test('end-of-turn : remonté, le journal ne bouge pas, le bouton compte la ligne neuve et ramène en bas', async ({ page }) => {
    // Une barre plus basse, pour que les lignes du point de test débordent du quart qui leur revient.
    await page.setViewportSize({ width: 1600, height: 620 });
    const id = await openPoint(page, 'cyberpunk-turn', 'end-of-turn');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board).toHaveAttribute('data-reading', 'false', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    const log = board.locator('[data-k="log"]');
    const jump = board.locator('[data-log-jump]');
    await expect(log.locator('li:not([data-imposed])').first()).toBeVisible(READ);
    await expect.poll(() => log.evaluate((el) => el.scrollHeight - el.clientHeight), READ).toBeGreaterThan(20);
    const metrics = () => log.evaluate((el) => ({ top: el.scrollTop, gap: el.scrollHeight - el.scrollTop
        - el.clientHeight, scrolled: el.classList.contains('is-scrolled') }));
    await expect.poll(async () => (await metrics()).gap, READ).toBeLessThan(8);
    expect((await metrics()).scrolled, 'des lignes au-dessus : le fondu').toBe(true);
    await expect(jump).toBeHidden();

    // Début : en haut, sans fondu ; la liste a le focus.
    await log.focus();
    await page.keyboard.press('Home');
    await expect.poll(async () => (await metrics()).top).toBe(0);
    expect((await metrics()).scrolled).toBe(false);
    const count = await log.locator('li').count();

    // Le roll in du siège 0 écrit une décision : elle arrive pendant que le joueur est remonté.
    const offer = board.locator('[data-k="p1-fixer"] [data-roll]').first();
    const actionId = await offer.getAttribute('data-roll');
    await offer.click();
    await board.locator(`[data-ask] [data-action="${actionId}"]`).click();
    await expect(log.locator('li')).toHaveCount(count + 1, READ);
    await expect(log.locator('li').last()).toHaveClass(/cp-log__new/);
    expect((await metrics()).top, 'remonté, le journal n\'a pas bougé').toBe(0);
    await expect(jump).toBeVisible();
    await expect(jump).toHaveText('↓ 1 nouveau');
    await capture(page, SPEC, 'log-jump');

    // Un clic ramène en bas et cache le bouton ; Fin aussi.
    await jump.click();
    await expect.poll(async () => (await metrics()).gap, READ).toBeLessThan(8);
    await expect(jump).toBeHidden();
    await expect(log).toBeFocused();
    await page.keyboard.press('Home');
    await expect.poll(async () => (await metrics()).top).toBe(0);
    await page.keyboard.press('End');
    await expect.poll(async () => (await metrics()).gap, READ).toBeLessThan(8);
});

test('refused : le refus du siège qui regarde, tel que son journal le montre (question posée à Raulnet)', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-board', 'refused');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.route(`**/api/sessions/${id}/action`, async (route) => {
        const sent = route.request().postDataJSON();
        await route.continue({ postData: JSON.stringify({ seq: sent.seq, actionId: 'play_unit:s0-m04' }) });
    }, { times: 1 });
    // Un retour arrière n'efface aucune décision (ADR 0088) : les refus d'un passage précédent sur ce point restent
    // servis (n° 21 du relevé de la fiche 5.24.1) ; on compte celui que ce passage ajoute.
    const refused = board.locator('[data-k="log"] li[data-outcome="refused"]');
    await expect(board).toHaveAttribute('data-reading', 'false', READ);
    const before = await refused.count();
    await board.locator('[data-ask] [data-action="pass_turn"]').click();
    await expect(refused).toHaveCount(before + 1, READ);
    const served = (await (await page.request.get(`/api/sessions/${id}/journal`)).json()).data
        .filter((line) => line.outcome === 'refused');
    await expect(refused.last().locator('span:nth-child(3)')).toHaveText(served.at(-1).text);
    await expect(page.locator('.ca-bubble')).toHaveCount(0, { timeout: 10000 });
    await capture(page, SPEC, 'refused');
});
