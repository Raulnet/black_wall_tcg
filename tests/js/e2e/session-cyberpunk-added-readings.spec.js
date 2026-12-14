/*
 * LES LECTURES AJOUTÉES AU PLATEAU — cyberpunk E9/5.23 : sur les points déjà livrés de `cyberpunk-turn` (aucun point
 * nouveau), chaque lecture peinte comparée à ce que `/state` sert au même rang, jamais à un calcul.
 *
 *   - main-phase : la raison servie pour laquelle `s0-m01` ne peut pas attaquer, au survol (ADR 0736) ; le gain servi de
 *     la vente au menu de la carte vendable (ADR 0743) ; la définition et la règle servies d'un mot-clef dans « Info »
 *     (ADR 0788) ; EN JEU et le compte servi des Gigs sur 7 (ADR 0784) ; le rouge vif du bouton « Abandonner »
 *     (ADR 0795) ;
 *   - game-over : « Détail des dés » au clic et à `D`, qui montre la marque MAX servie (ADR 0744) ; EN JEU au gagnant.
 *
 * La pastille d'un coût qui diffère de l'imprimé (ADR 0745) a son assertion dans `session-cyberpunk-readings` (le coût
 * servi de chaque carte de la main) ; « Égalité · on relance » (ADR 0790) n'a pas de point dans la partie de test (ses
 * d20 ne sont jamais égaux) : son test est unitaire (`session-cyberpunk-added-readings.test.js`).
 *
 * Une capture par lecture (`CP_CAPTURES=1`), dans `docs/tasks/cyberpunk/E9-plateau/5.23-captures/`.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 15_000 };
const FOLDER = '5.23-captures';

async function open(page, point) {
    const id = await openPoint(page, 'cyberpunk-turn', point);
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);
    const projection = (await response.json()).data.projection;
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { projection, board };
}

test('main-phase : la raison servie au survol, le gain de la vente, le mot-clef et sa règle, EN JEU, le rouge vif', async ({ page }) => {
    const { projection, board } = await open(page, 'main-phase');
    const mine = projection.board.seats.find((seat) => seat.seat === 0);

    // ADR 0736, ADR 0830 — s0-m01 est servie `cannotAttack` : son emplacement dit au survol la raison servie en mots.
    const barred = mine.bodies.find((body) => body.id === 's0-m01');
    expect(barred.cannotAttack).toBe('2.6');
    expect(barred.cannotAttackReason).toEqual({ cause: 'prohibition', card: 'corpo-security',
        text: 'ne peut pas attaquer · Corpo Security' });
    const spot = board.locator('[data-k="p1-field"] .cp-card[data-id="s0-m01"]').locator('xpath=ancestor::*[contains(@class,"cp-spot")][1]');
    await expect(spot).toHaveAttribute('data-cannot-attack', barred.cannotAttack);
    await expect(spot).toHaveAttribute('title', barred.cannotAttackReason.text);
    const free = mine.bodies.filter((body) => body.cannotAttack === null).map((body) => body.id);
    for (const id of free) {
        await expect(board.locator(`.cp-spot:has(> .cp-card[data-id="${id}"])`)).not.toHaveAttribute('title', /.+/);
    }
    await board.locator('.cp-card[data-id="s0-m01"]').hover();
    await capture(page, FOLDER, '01-cannot-attack-hover');

    // ADR 0743 — la vente sert `gain: 1`, que le menu de la carte écrit « +1 €$ » (en vert, `is-gain`, comme le kit).
    const sell = projection.legalActions.find((offer) => offer.kind === 'sell_for_turn');
    expect(sell.cost).toBeNull();
    expect(sell.gain).toBe(1);
    await board.locator(`[data-k="p1-hand"] .cp-card[data-id="${sell.designates[0]}"]`).click({ button: 'right' });
    const cost = page.locator(`.cp-menu__item[data-act="${sell.id}"] .cp-menu__cost`);
    await expect(cost).toHaveText(`+${sell.gain} €$`);
    await expect(cost).toHaveClass(/is-gain/);
    await capture(page, FOLDER, '02-sell-gain');
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);

    // ADR 0788 — « Info » de s0-m01 : chaque mot-clef sous son nom, sa définition et sa règle servis.
    const slug = projection.state.seats[0].zones.field.find((card) => card.id === 's0-m01').card;
    const defined = projection.cards[slug].keywordDefinitions;
    expect(defined.length).toBeGreaterThan(0);
    await board.locator('[data-k="p1-field"] .cp-card[data-id="s0-m01"]').click({ button: 'right' });
    await page.locator('.cp-menu__item[data-act="#info"]').click();
    const kws = board.locator('[data-detail] [data-k="det-kws"] li');
    await expect(kws).toHaveCount(defined.length);
    for (const [i, one] of defined.entries()) {
        await expect(kws.nth(i).locator('.cp-kw')).toHaveText(one.name);
        await expect(kws.nth(i).locator('[data-kw-definition]')).toContainText(one.definition);
        await expect(kws.nth(i).locator('[data-kw-rule]')).toHaveText(`§ ${one.rule}`);
    }
    await capture(page, FOLDER, '03-keyword-definition');
    await page.keyboard.press('Escape');
    await expect(board).toHaveAttribute('data-modal', '');

    // ADR 0784 — EN JEU : le compte servi des Gigs du siège du tour, sur 7.
    expect(projection.activeSeat).toBe(0);
    const inplay = board.locator('[data-k="side"] [data-inplay]');
    await expect(inplay).toBeVisible();
    await expect(inplay.locator('.cp-side__head b')).toHaveText('EN JEU');
    await expect(inplay.locator('[data-inplay-count]')).toHaveText(`${mine.gigs} / 7`);
    await expect(inplay.locator('[data-k="inplay-text"]')).toHaveText(`${mine.gigs} / 7 : la partie continue.`);
    await capture(page, FOLDER, '04-inplay');

    // ADR 0795 — le bouton qui confirme la concession, au rouge vif `--cc-red`, l'encre sombre gardée.
    await board.locator('.cp-bd__tools [data-concede]').click();
    const confirm = board.locator('.cp-modal[data-modal="concede"] [data-concede-confirm]');
    await expect(confirm).toHaveCSS('background-color', 'rgb(237, 28, 42)');
    await expect(confirm).toHaveCSS('color', 'rgb(5, 6, 10)');
    await capture(page, FOLDER, '05-concede-red');
    await page.keyboard.press('Escape');
});

test('game-over : « Détail des dés » au clic et à D montre la marque MAX servie ; EN JEU au gagnant', async ({ page }) => {
    const { projection, board } = await open(page, 'game-over');
    const d20 = projection.board.seats[0].dice.gig.find((die) => die.id === 's0-d20');
    expect(d20.max).toBe(true);
    const tool = board.locator('[data-k="side"] [data-tool="dice"]');
    const mark = board.locator('[data-k="p1-gigs"] .cp-die[data-die="s0-d20"]').locator('xpath=..').locator('.cp-gig__cap b');
    // La bannière de fin reste posée ; elle se ferme d'un clic (ADR 0785) avant de lire le plateau.
    await board.locator('[data-end-close]').click();
    await expect(board).toHaveAttribute('data-dice', 'plain');
    await expect(tool).toHaveAttribute('aria-pressed', 'false');
    await expect(mark).toBeHidden();
    await tool.click();
    await expect(board).toHaveAttribute('data-dice', 'detail');
    await expect(tool).toHaveAttribute('aria-pressed', 'true');
    await expect(mark).toHaveText('MAX');
    await capture(page, FOLDER, '06-dice-detail');
    await page.keyboard.press('d');
    await expect(board).toHaveAttribute('data-dice', 'plain');
    await expect(mark).toBeHidden();
    await page.keyboard.press('D');
    await expect(board).toHaveAttribute('data-dice', 'detail');

    const winner = projection.board.seats.find((seat) => seat.seat === projection.result.winner);
    await expect(board.locator('[data-inplay] [data-k="inplay-text"]')).toHaveText(`${winner.gigs} / 7`);
    await capture(page, FOLDER, '07-inplay-over');
});
