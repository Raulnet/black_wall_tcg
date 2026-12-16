/*
 * LE JOURNAL À L'ÉCRAN (cyberpunk E9/5.24, ADR 0730 ; E9/5.24.2, ADR 0834, 0835, 0836). Point de test :
 * `end-of-turn` de `cyberpunk-turn` (la fin du tour 1), vue du siège 0. La page lit les pas du CPU jusqu'au roll in du siège 0 au tour 3 ; le journal est alors
 * celui que `GET /api/sessions/{id}/journal` sert au siège 0, jusqu'au rang peint.
 *
 * On éprouve : chaque ligne recopie la phrase servie, dans l'ordre servi, sans en composer une ; la colonne du joueur
 * recopie le nom servi du siège (E9/5.24.2, ADR 0836), son côté suivant le siège servi ; le tour est le `turn` servi
 * (« T2 »), « — » pendant la mise en place ; la dernière ligne est visible ; aucune carte de la main ou du deck du siège 1 n'est nommée, ni par son
 * nom (quand aucune carte publique ne le porte), ni par son identité.
 *
 * E9/5.24.1 (ADR 0832, les spécifications du journal de One Piece) : le trait de nouveau tour sur la première ligne d'un
 * tour neuf ; la section ne dépasse pas le quart de la barre ; remontée, la liste ne bouge pas quand une ligne arrive,
 * le bouton « ↓ N nouveau(x) » la compte et ramène en bas ; `Début` et `Fin` ; le fondu du haut. Et, pour la question
 * posée à Raulnet, le refus du siège qui regarde tel que le journal le montre (le journal de One Piece n'en montre
 * aucun).
 *
 * E9/5.24.2 : le refus n'écrit plus aucune ligne au journal (ADR 0834) ; les pas imposés sont les lignes que la
 * projection sert (`journalSteps`, ADR 0835), les mêmes après un rechargement ; un compte qui n'est aucun siège
 * (`admin`) lit les mêmes lignes, noms compris.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
/*
 * La lecture du point `end-of-turn` (E9/5.17.1) : vingt pas, la fin du tour 1 puis le tour 2 du CPU jusqu'à la
 * demande posée au siège 0, dont ≈ 12,8 s joués par construction (les gestes, deux tenues de 900 ms) et vingt
 * `/advance` servis un à un. Mesurée de `goto` à `data-painted` : 16,5 s au repos, 22 s sous la suite entière, 39 s
 * sous la suite et douze processus PHP saturés (charge médiane 37). Trente secondes ne couvraient pas la charge ;
 * 90 s, plus du double de la pire.
 */
const TURN = { timeout: 90_000 };
const FOLDER = '5.24-captures';
const SPEC = '5.24.1-captures';
const NEXT = '5.24.2-captures';

/** Les trois colonnes de chaque ligne du journal peint. */
function columns(log) {
    return log.locator('li').evaluateAll((items) => items.map((li) => [...li.children].map((span) => span.textContent)));
}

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
    await expect(board).toHaveAttribute('data-painted', 'true', TURN);
    await expect(board).toHaveAttribute('data-reading', 'false', TURN);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    const now = await served(page, id, 'state');
    expect(now.projection.awaiting).toMatchObject({ seat: 0, kind: 'roll_in' });
    const journal = (await served(page, id, 'journal'))
        .filter((line) => line.sequence <= now.sequence && line.outcome === 'accepted');
    expect(journal.length).toBeGreaterThan(0);
    expect(journal.some((line) => line.seat === 1 && line.turn === 2), 'une ligne du CPU au tour 2').toBe(true);
    const steps = now.projection.journalSteps;
    expect(steps.some((line) => line.text === 'Pioche 1' && line.seat === 1), 'la pioche du CPU servie').toBe(true);

    const log = board.locator('[data-k="log"]');
    // E9/5.24.2 (ADR 0835) : les pas imposés sont les lignes servies par la projection, marquées `data-imposed`.
    const rows = log.locator('li:not([data-imposed])');
    await expect(rows).toHaveCount(journal.length, READ);
    const imposed = log.locator('li[data-imposed]');
    await expect(imposed).toHaveCount(steps.length);
    await expect(imposed.locator('span:nth-child(3)')).toHaveText(steps.map((line) => line.text));
    await expect(imposed.locator('span:nth-child(2)')).toHaveText(steps.map((line) => line.name ?? ''));
    await expect(rows.locator('span:nth-child(3)')).toHaveText(journal.map((line) => line.text));
    // E9/5.24.1 (ADR 0832) : « — » sans tour, comme le journal de One Piece.
    await expect(rows.locator('span:nth-child(1)'))
        .toHaveText(journal.map((line) => (line.turn > 0 ? `T${line.turn}` : '—')));
    // E9/5.24.2 (ADR 0836) : le nom servi du siège, jamais « Vous » / « Adv. ».
    await expect(rows.locator('span:nth-child(2)')).toHaveText(journal.map((line) => line.name));
    expect(journal.map((line) => line.name)).toContain('e2e:cp-turn cpu');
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
    await capture(page, NEXT, 'end-of-turn-seat-0');

    // E9/5.24.2 : rechargée, la page montre les mêmes lignes, pas imposés compris.
    const shown = await columns(log);
    await page.reload();
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board).toHaveAttribute('data-reading', 'false', READ);
    await expect(log.locator('li:not([data-imposed])')).toHaveCount(journal.length, READ);
    expect(await columns(log)).toEqual(shown);
    const reloaded = await log.innerText();
    for (const card of [...hidden.names, ...hidden.ids]) {
        expect(reloaded, card).not.toContain(card);
    }
});

test('end-of-turn : un compte qui n\'est aucun siège lit les mêmes lignes, noms compris', async ({ page, browser }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'end-of-turn');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', TURN);
    await expect(board).toHaveAttribute('data-reading', 'false', TURN);
    const log = board.locator('[data-k="log"]');
    await expect(log.locator('li[data-imposed]').first()).toBeVisible(READ);
    const seat0 = await columns(log);

    const context = await browser.newContext({ storageState: { cookies: [], origins: [] } });
    const other = await context.newPage();
    await other.goto('/login');
    await other.fill('#username', 'admin@blackwall.local');
    await other.fill('#password', 'admin');
    await other.click('form.rb-form button[type="submit"]');
    await expect(other).not.toHaveURL(/\/login/);
    await other.goto(`/sessions/${id}`);
    const watched = other.locator('[data-cyberpunk-board]');
    await expect(watched).toHaveAttribute('data-painted', 'true', READ);
    await expect(watched).toHaveAttribute('data-reading', 'false', READ);
    const spectator = watched.locator('[data-k="log"]');
    await expect(spectator.locator('li')).toHaveCount(seat0.length, READ);
    expect(await columns(spectator)).toEqual(seat0);
    await other.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await capture(other, NEXT, 'end-of-turn-spectator');
    await context.close();
});

test('end-of-turn : remonté, le journal ne bouge pas, le bouton compte la ligne neuve et ramène en bas', async ({ page }) => {
    // Une barre plus basse, pour que les lignes du point de test débordent du quart qui leur revient.
    await page.setViewportSize({ width: 1600, height: 620 });
    const id = await openPoint(page, 'cyberpunk-turn', 'end-of-turn');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', TURN);
    await expect(board).toHaveAttribute('data-reading', 'false', TURN);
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

test('refused : le refus du siège qui regarde n\'écrit aucune ligne au journal (ADR 0834)', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-board', 'refused');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.route(`**/api/sessions/${id}/action`, async (route) => {
        const sent = route.request().postDataJSON();
        await route.continue({ postData: JSON.stringify({ seq: sent.seq, actionId: 'play_unit:s0-m04' }) });
    }, { times: 1 });
    // E9/5.24.2 (ADR 0834) : la route sert le refus au siège refusé (ADR 0822), le journal à l'écran n'en écrit aucune
    // ligne ; un retour arrière n'efface aucune décision (ADR 0088), on compte ce que ce passage ajoute.
    const log = board.locator('[data-k="log"]');
    const refusals = async () => (await served(page, id, 'journal'))
        .filter((line) => line.outcome === 'refused').length;
    await expect(board).toHaveAttribute('data-reading', 'false', READ);
    const before = await refusals();
    const lines = await log.locator('li').count();
    await board.locator('[data-ask] [data-action="pass_turn"]').click();
    await expect.poll(refusals, READ).toBe(before + 1);
    await expect(page.locator('.ca-bubble')).toHaveCount(0, { timeout: 10000 });
    await expect(log.locator('li[data-outcome="refused"]')).toHaveCount(0);
    await expect(log.locator('li')).toHaveCount(lines);
    await expect(log).not.toContainText('Refusé');
    await capture(page, NEXT, 'refused');
});
