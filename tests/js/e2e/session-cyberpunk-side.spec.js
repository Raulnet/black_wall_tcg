/*
 * LA BARRE LATÉRALE EN TROIS ZONES ET SA BARRE D'OUTILS (cyberpunk E9/5.25, ADR 0825). Point de test : `main-phase` de
 * `cyberpunk-turn` (fiche E8/4.7) — tour 5, la demande `main_phase` au siège 0, vue du siège 0.
 *
 * On éprouve, sans jouer la partie : les quatre zones de l'épreuve dans son ordre (VUE, JOURNAL, VOS GESTES, la
 * Demande) ; chaque bouton de VOS GESTES offert quand `legalActions` porte une offre de son genre, éteint sinon ; les
 * compteurs recopiés du plateau servi ; le clic d'un geste qui entoure ce que ses offres désignent sans rien envoyer ;
 * « Noms des zones » qui bascule au clic et à sa touche `L` ; « Détail des dés » à son emplacement, éteint. Puis, la
 * vente de la carte servie faite par `POST /action`, la page rouverte : Sell for Turn éteint, « FAIT CE TOUR ».
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.25-captures';
const KINDS = {
    play: ['play_unit', 'play_gear', 'play_program', 'play_legend'],
    sell: ['sell_for_turn'],
    call: ['call_legend'],
    attack: ['attack'],
};

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, id, sent) {
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return board;
}

test('main-phase : les quatre zones, VOS GESTES fondés sur legalActions, les outils de la vue', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'main-phase');
    const data = await served(page, id);
    expect(data.projection.awaiting).toMatchObject({ kind: 'main_phase', seat: 0 });
    const sent = [];
    const board = await open(page, id, sent);
    const side = board.locator('[data-k="side"]');

    const zones = await side.evaluate((aside) => [...aside.children].map((child) => (child.matches('.cp-side__view')
        ? 'view' : child.matches('[data-log-section]') ? 'log' : child.matches('[data-acts]') ? 'acts'
            : child.matches('[data-queue]') ? 'queue'
                : child.matches('[data-inplay]') ? 'inplay' : child.matches('[data-ask-section]') ? 'ask' : child.tagName)));
    // E9/5.23 (ADR 0784) : EN JEU entre VOS GESTES et la Demande (son scénario : `session-cyberpunk-added-readings`).
    // E9/5.26 : la file des effets entre VOS GESTES et EN JEU, cachée sans effet (son scénario : `…-trigger`).
    expect(zones).toEqual(['view', 'log', 'acts', 'queue', 'inplay', 'ask']);
    await expect(side.locator('[data-queue]')).toBeHidden();
    await expect(side.locator('[data-acts]')).toBeVisible();
    // E9/5.24 : la liste porte le journal servi (son scénario : `session-cyberpunk-log`).
    await expect(side.locator('[data-log-section] .cp-log')).toBeAttached();
    await expect(side.locator('[data-ask] [data-pass]')).toBeVisible();

    const kinds = new Set(data.projection.legalActions.map((offer) => offer.kind));
    for (const [name, list] of Object.entries(KINDS)) {
        const button = side.locator(`[data-side-act="${name}"]`);
        if (list.some((kind) => kinds.has(kind))) {
            await expect(button, name).toBeEnabled();
        } else {
            await expect(button, name).toBeDisabled();
        }
    }
    await expect(side.locator('[data-side-act="activate"]'), 'aucun effet servi : aucun bouton (ADR 0827)').toHaveCount(0);
    await expect(side.locator('.cp-act__used')).toHaveCount(0);

    const mine = data.projection.board.seats.find((seat) => seat.seat === 0);
    await expect(side.locator('[data-pay-cell="pay.eddies"] b')).toHaveText(String(mine.eddies.ready));
    await expect(side.locator('[data-pay-cell="pay.legends"] b')).toHaveText(String(mine.readyLegends));
    await expect(side.locator('[data-pay-cell="pay.payable"] b')).toHaveText(String(mine.payable));
    // E9/5.25.1 (ADR 0826) : chaque sous-texte est la phrase servie (`projection.acts`), recopiée.
    for (const name of ['play', 'sell', 'call', 'attack']) {
        await expect(side.locator(`[data-side-act="${name}"] small`), name).toHaveText(data.projection.acts[name].text);
    }
    await expect(side.locator('[data-side-act="attack"] small')).toHaveText('1 prête sans Lag : Augmented Negotiators');
    await capture(page, FOLDER, 'main-phase');

    // Le clic d'un geste entoure ce que ses offres désignent en premier, sans rien envoyer.
    await side.locator('[data-side-act="attack"]').click();
    await expect(side.locator('[data-side-act="attack"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(board.locator('.cp-card[data-id="s0-m04"]')).toHaveClass(/ca-offer/);
    await capture(page, FOLDER, 'attaquer-designe');
    await page.keyboard.press('c');
    await expect(board.locator('.ca-offer')).toHaveCount(3);
    await expect(board.locator('.cp-card[data-id="s0-m04"]')).not.toHaveClass(/ca-offer/);
    await page.keyboard.press('c');
    await expect(board.locator('.ca-offer')).toHaveCount(0);
    expect(sent).toEqual([]);

    // VUE : « Noms des zones » au clic et à `L` ; « Détail des dés » allumé depuis la 5.23 (son scénario y est).
    const labels = side.locator('[data-tool="labels"]');
    await expect(labels).toHaveAttribute('aria-pressed', 'true');
    await expect(board.locator('.cp-tag').first()).toBeVisible();
    await labels.click();
    await expect(board).toHaveAttribute('data-labels', 'hidden');
    await expect(labels).toHaveAttribute('aria-pressed', 'false');
    await expect(board.locator('.cp-tag').first()).toBeHidden();
    await page.keyboard.press('l');
    await expect(board).toHaveAttribute('data-labels', 'shown');
    await expect(labels).toHaveAttribute('aria-pressed', 'true');
    await expect(side.locator('[data-tool="dice"]')).toBeEnabled();
});

test('main-phase, la carte vendue : Sell for Turn éteint, « FAIT CE TOUR »', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'main-phase');
    const data = await served(page, id);
    const sell = data.projection.legalActions.find((offer) => offer.kind === 'sell_for_turn');
    const response = await page.request.post(`/api/sessions/${id}/action`,
        { data: { seq: data.sequence, actionId: sell.id } });
    expect(response.status()).toBe(200);
    const after = await served(page, id);
    expect(after.projection.awaiting).toMatchObject({ kind: 'main_phase', seat: 0 });
    expect(after.projection.state.seats[0].soldThisTurn).toBeTruthy();

    const board = await open(page, id, []);
    const sold = board.locator('[data-k="side"] [data-side-act="sell"]');
    await expect(sold).toBeDisabled();
    await expect(sold.locator('.cp-act__used')).toHaveText('FAIT CE TOUR');
    await expect(sold.locator('kbd')).toHaveCount(0);
    await capture(page, FOLDER, 'fait-ce-tour');
});
