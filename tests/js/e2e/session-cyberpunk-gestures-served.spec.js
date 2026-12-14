/*
 * LES GESTES SERVIS, ET LA DEMANDE RÉDUITE À « TERMINER LE TOUR » (cyberpunk E9/5.25.1, ADR 0826, 0827, 0828, 0830,
 * 0823). Points de test : `main-phase` de `cyberpunk-turn` (tour 5, la demande `main_phase` au siège 0) et, pour le
 * bouton d'effet, `activate` de `cyberpunk-effects`, vus du siège 0.
 *
 * On éprouve, chaque texte comparé à la clef que `/state` sert : les sous-textes de VOS GESTES (`acts.*.text`) ; un
 * bouton par effet activable (`acts.effects[]`, son libellé, son texte, son offre envoyée au clic — E9/5.37) ; la
 * boîte du bas qui ne porte que « Terminer le tour » et Espace, sans en-tête ; la raison au survol
 * (`cannotAttackReason.text`) ;
 * Espace sans effet quand une fenêtre est ouverte ou qu'un bouton a le focus, puis Espace qui termine le tour ; et les
 * pas de pioche que la page a vus passer, ajoutés au journal entre ses lignes (`step.label`).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 60000 };
const FOLDER = '5.25.1-captures';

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

test('main-phase : les phrases servies, la boîte du bas, la raison au survol, Espace sans effet sur un bouton ou une fenêtre', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'main-phase');
    const data = await served(page, id);
    const { acts } = data.projection;
    expect(acts.play.text).toBe('6 jouables dans votre main');
    const sent = [];
    const board = await open(page, id, sent);
    const side = board.locator('[data-k="side"]');

    // ADR 0826 : chaque sous-texte est la phrase servie, recopiée.
    for (const name of ['play', 'sell', 'call', 'attack']) {
        await expect(side.locator(`[data-side-act="${name}"] small`), name).toHaveText(acts[name].text);
    }
    await expect(side.locator('[data-side-act="activate"]')).toHaveCount(0);

    // ADR 0828 : la boîte du bas, sans en-tête, ne porte que « Terminer le tour » et sa touche.
    const ask = side.locator('[data-ask-section]');
    await expect(ask.locator('.cp-side__head')).toHaveCount(0);
    await expect(ask).not.toContainText('DEMANDE');
    await expect(ask).not.toContainText('lecture seule');
    await expect(ask.locator('[data-action]')).toHaveCount(1);
    await expect(ask.locator('[data-pass]')).toHaveText('Terminer le tour Espace');
    await expect(ask.locator('[data-pass] kbd')).toHaveText('Espace');
    await capture(page, FOLDER, '01-gestes-et-terminer-le-tour');

    // ADR 0830 : la raison servie, au survol.
    const reason = data.projection.board.seats[0].bodies.find((body) => body.id === 's0-m01').cannotAttackReason;
    expect(reason).toEqual({ cause: 'prohibition', card: 'corpo-security',
        text: 'ne peut pas attaquer · Corpo Security' });
    const spot = board.locator('.cp-spot:has(> .cp-card[data-id="s0-m01"])');
    await expect(spot).toHaveAttribute('title', reason.text);
    await board.locator('.cp-card[data-id="s0-m01"]').hover();
    await capture(page, FOLDER, '02-raison-au-survol');

    // Espace ne termine rien quand un bouton a le focus (il presse ce bouton), ni quand une fenêtre est ouverte.
    await side.locator('[data-side-act="attack"]').focus();
    await page.keyboard.press('Space');
    await expect(side.locator('[data-side-act="attack"]')).toHaveAttribute('aria-pressed', 'true');
    await board.locator('.cp-card[data-id="s0-m04"]').click({ button: 'right' });
    await page.locator('.cp-menu__item', { hasText: 'Info' }).first().click();
    await expect(board).toHaveAttribute('data-modal', 'detail');
    await page.keyboard.press('Space');
    await page.keyboard.press('Escape');
    await expect(board).toHaveAttribute('data-modal', '');
    expect(sent).toEqual([]);

    await capture(page, FOLDER, '02b-espace-sans-effet');
});

test('pass : Espace termine le tour, puis les pioches vues passer s\'ajoutent au journal entre ses lignes', async ({ page }) => {
    // Le point `pass` de `cyberpunk-board` (le tour du CPU sans demande au siège 0, celui de la 5.21), en mouvement
    // réduit pour que rien ne tienne.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const id = await openPoint(page, 'cyberpunk-board', 'pass');
    const data = await served(page, id);
    expect(data.projection.awaiting).toMatchObject({ kind: 'main_phase', seat: 0 });
    const sent = [];
    const board = await open(page, id, sent);
    const side = board.locator('[data-k="side"]');
    await expect(side.locator('[data-pass]')).toHaveText('Terminer le tour Espace');

    await page.locator('body').click({ position: { x: 2, y: 2 } });
    await page.keyboard.press('Space');

    // ADR 0835 (E9/5.24.2, qui remplace l'ADR 0823) : la pioche du tour adverse, puis la sienne, chacune une ligne
    // servie par la projection (`journalSteps`) au rang de son pas, du côté qui pioche.
    const drawn = side.locator('.cp-log li[data-imposed]').filter({ hasText: 'Pioche 1' });
    const after = (seat) => drawn.locator(`[data-seat="${seat}"]`).locator('xpath=..')
        .evaluateAll((items, from) => items.filter((item) => Number(item.dataset.sequence) > from).length,
            data.sequence);
    await expect.poll(() => after('p2'), READ).toBe(1);
    await expect.poll(() => after('p1'), READ).toBe(1);
    expect(sent).toEqual([{ seq: data.sequence, actionId: 'pass_turn' }]);
    const sequences = await side.locator('.cp-log li').evaluateAll((items) => items
        .map((item) => Number(item.dataset.sequence)));
    expect(sequences).toEqual([...sequences].sort((a, b) => a - b));
    await capture(page, FOLDER, '03-pioches-au-journal');
});

test('activate : un bouton par effet servi, son libellé et son texte, son offre envoyée au clic', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'activate');
    const data = await served(page, id);
    const [effect] = data.projection.acts.effects;
    expect(effect).toEqual({ id: 'activate:s0-l1,l2', card: 's0-l1', line: 2, label: 'Effet {Spend} · Muamar Reyes',
        text: 'Adjust a Gig by 1.' });
    const sent = [];
    const board = await open(page, id, sent);
    const side = board.locator('[data-k="side"]');

    const button = side.locator(`[data-side-act="activate"][data-side-effect="${effect.id}"]`);
    await expect(side.locator('[data-side-act="activate"]')).toHaveCount(data.projection.acts.effects.length);
    await expect(button.locator('b')).toHaveText(effect.label);
    await expect(button.locator('small')).toHaveText(effect.text);
    await expect(button.locator('kbd')).toHaveText('E');
    await capture(page, FOLDER, '04-effet-spend');
    // E9/5.37 : le bouton d'un effet envoie SON offre servie (le geste et ce qui suit sont éprouvés par
    // `session-cyberpunk-activate.spec.js`).
    await button.click();
    await expect.poll(() => sent, READ).toEqual([{ seq: data.sequence, actionId: effect.id }]);
});
