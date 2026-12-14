/*
 * Ce que la projection sert, lu par l'écran (cyberpunk E9/5.19), sur les points des parties de fixture déjà livrés
 * (`cyberpunk-turn`), aucun point nouveau : chaque lecture visible peinte là où l'épreuve la montre, le nombre ou le
 * texte peint comparé à celui que `/state` sert au même rang — jamais à un calcul.
 *
 * Les lectures qui ne se voient qu'au geste d'une action ont leur assertion dans le scénario de cette action : le delta
 * du Gear (`session-cyberpunk-gear`), les combattants du Fight (`session-cyberpunk-attack`), « ATTAQUE · VOL n » de la
 * déclaration au vol (`session-cyberpunk-steal`), le prix au cartouche d'un dépôt (`session-cyberpunk-drag`), l'attaque
 * éteinte et « Info » (`session-cyberpunk-menu`), la règle de la fin (`session-cyberpunk-end`).
 *
 * Une capture par lecture visible (`CP_CAPTURES=1`), dans `docs/tasks/cyberpunk/E9-plateau/5.19-captures/`.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 15_000 };
const FOLDER = '5.19-captures';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data.projection;
}

async function open(page, point) {
    const id = await openPoint(page, 'cyberpunk-turn', point);
    const projection = await served(page, id);
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { projection, board };
}

test('main-phase : la Demande ne redit pas qui répond ; depuis E9/5.25.1 elle ne porte que « Terminer le tour »', async ({ page }) => {
    const { projection, board } = await open(page, 'main-phase');
    expect(projection.awaiting.label).toBe('Main Phase · à vous');
    const side = board.locator('[data-k="side"] [data-ask]');
    // ADR 0828 : le libellé servi de la demande n'est plus écrit dans la boîte (le bandeau du tour le garde).
    await expect(side.locator('[data-ask-kind="main_phase"]')).toHaveText('Terminer le tour Espace');
    await expect(side).not.toContainText('À vous de répondre');
    await expect(side).not.toContainText('L\'adversaire répond');
    await expect(side.locator(':scope > p'), 'aucune ligne de texte').toHaveCount(0);
    await capture(page, '5.22-captures', '02-label-alone');
});

test('main-phase : les Eddies prêts / total, la pastille du coût servi qui diffère, le prix au menu, le libellé servi', async ({ page }) => {
    const { projection, board } = await open(page, 'main-phase');
    const mine = projection.board.seats.find((seat) => seat.seat === 0);

    // 2 — la somme de l'Eddies area : « prêts / total » servis.
    const sum = board.locator('[data-k="p1-eddies"] .cp-eddies__sum');
    await expect(sum.locator('b')).toHaveText(String(mine.eddies.ready));
    await expect(sum.locator('small')).toHaveText(`/ ${mine.eddies.total}`);
    await capture(page, FOLDER, '02-eddies');

    // 5 — le coût en vigueur de chaque carte de la main (`costs`) n'a de pastille que s'il diffère de l'imprimé
    // (E9/5.23, ADR 0745) : la même règle pour une carte peinte par son image et pour sa fiche de repli, donc le
    // scénario ne dépend pas des images présentes. L'imprimé est celui du catalogue que le gabarit sert (`data-cards`).
    expect(projection.costs.length).toBeGreaterThan(0);
    const printed = JSON.parse(await board.getAttribute('data-cards'));
    const hand = projection.state.seats.find((seat) => seat.seat === 0).zones.hand;
    for (const { id, cost } of projection.costs) {
        const slug = hand.find((card) => card.id === id).card;
        const pastille = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${id}"] .cp-card__cost[data-cost-served]`);
        if (cost === (printed[slug].cost ?? null)) {
            await expect(pastille, `${id} : servi ${cost}, imprimé ${printed[slug].cost}`).toHaveCount(0);
        } else {
            await expect(pastille).toHaveText(String(cost));
        }
    }
    await capture(page, FOLDER, '05-hand-costs');

    // 14 — le libellé de la demande, tel que servi, dans le bandeau et dans la Demande.
    expect(projection.awaiting.label).toBe('Main Phase · à vous');
    await expect(board.locator('[data-k="turnbar"] .cp-turnbar__state')).toHaveText(projection.awaiting.label);
    await expect(board.locator('[data-ask] [data-ask-kind="main_phase"]')).not.toContainText(projection.awaiting.label);
    await capture(page, FOLDER, '14-label');

    // 8 — le prix d'une offre au menu : « Jouer sur le field » à son prix servi.
    const unit = projection.legalActions.find((one) => one.kind === 'play_unit');
    await board.locator(`[data-k="p1-hand"] .cp-card[data-id="${unit.designates[0]}"]`).click({ button: 'right' });
    await expect(page.locator(`.cp-menu__item[data-act="${unit.id}"] .cp-menu__cost`)).toHaveText(`${unit.cost} €$`);
    await capture(page, FOLDER, '08-menu-cost');
    await page.keyboard.press('Escape');
});

test('react : la question de la React Step est celle que le serveur sert', async ({ page }) => {
    const { projection, board } = await open(page, 'react');
    expect(projection.awaiting.question).toBe('Jacked-In Voodoo Boy attaque Augmented Negotiators. Réagir ?');
    // E9/5.26 : la question est le titre de la fenêtre des déclenchements.
    await expect(board.locator('[data-trigger] [data-trigger-q]')).toHaveText(projection.awaiting.question);
    await capture(page, FOLDER, '13-react-question');
});

test('steal : « ATTAQUE · VOL n » sur l\'attaquant, le nombre servi par le plateau', async ({ page }) => {
    const { projection, board } = await open(page, 'steal');
    expect(projection.board.attack.toSteal).toBe(1);
    await expect(board.locator('[data-k="p1-field"] [data-attack-mark="attacker"]')).toHaveText('ATTAQUE · VOL 1');
    await capture(page, FOLDER, '12-steal-mark');
});

test('game-over : la règle de la fin sous l\'écran de fin ; la marque MAX d\'un Gig dans le détail des dés', async ({ page }) => {
    const { projection, board } = await open(page, 'game-over');
    await expect(board.locator('[data-end] [data-end-rule]')).toHaveText(projection.result.rule);
    await capture(page, FOLDER, '16-end-rule');

    // 3 — le d20 servi `max` porte la marque, que le thème ne montre qu'en « Détail des dés » (`data-dice="detail"`,
    // posé ici directement ; l'interrupteur qui le pose a son scénario dans `session-cyberpunk-added-readings`).
    const d20 = projection.board.seats[0].dice.gig.find((die) => die.id === 's0-d20');
    expect(d20.max).toBe(true);
    const gig = board.locator('[data-k="p1-gigs"] .cp-die[data-die="s0-d20"]').locator('xpath=..');
    await expect(gig).toHaveAttribute('data-ext', 'max');
    await expect(gig.locator('.cp-gig__cap b')).toBeHidden();
    await board.evaluate((el) => { el.dataset.dice = 'detail'; });
    await expect(gig.locator('.cp-gig__cap b')).toHaveText('MAX');
    await capture(page, FOLDER, '03-gig-max');
});
