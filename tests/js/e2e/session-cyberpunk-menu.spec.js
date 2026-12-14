/*
 * LE MENU D'ACTIONS (cyberpunk E9/5.4, le menu M de `cp-board-kit.html`). Le point de test est `main-phase` de
 * `cyberpunk-turn` — le tour 5, la demande `main_phase` posée au siège 0 — : le clic droit sur une carte de la main, sur
 * une Unit du field, sur le Gig area rival et sur le bandeau du tour ouvre le menu de ce que le serveur y offre
 * (`legalActions`, dans l'ordre et sous le libellé servis), plus « Info » pour une carte ; une carte sans action n'offre
 * que « Info ». Échap et un clic dehors ferment, le clavier ouvre et parcourt.
 *
 * Le spec n'envoie qu'UNE action, `pass_turn`, choisie dans le menu du tour : elle part par `POST /action
 * {seq, actionId}`, puis le lecteur de pas reprend : la fin du tour, le début du tour du CPU (voir le scénario pour ce
 * que la partie de fixture laisse lire au-delà).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
const FOLDER = '5.4-captures';
const INFO = '#info';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page) {
    const id = await openPoint(page, 'cyberpunk-turn', 'main-phase');
    const start = await served(page, id);
    const sent = { actions: [], advanced: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.actions.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/advance`)) {
            sent.advanced.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });

    return { id, start, sent, board };
}

/** Les offres servies qui désignent une clef (`null` : celles qui ne désignent rien), dans l'ordre servi. */
function offersOf(projection, key) {
    return projection.legalActions.filter((offer) => (key === null ? offer.designates.length === 0
        : offer.designates.includes(key)));
}

/** Le menu ouvert porte ces entrées, dans cet ordre. */
async function expectMenu(page, entries) {
    const menu = page.locator('.cp-menu');
    await expect(menu).toBeVisible();
    await expect(menu.locator('.cp-menu__item')).toHaveCount(entries.length);
    for (const [i, entry] of entries.entries()) {
        const item = menu.locator('.cp-menu__item').nth(i);
        await expect(item).toHaveAttribute('data-act', entry.key);
        await expect(item.locator('.cp-menu__l')).toHaveText(entry.label);
        await expect(item).not.toHaveAttribute('aria-disabled', /.*/);
    }

    return menu;
}

test('main-phase : le menu d’une carte de la main, puis d’une Unit du field, liste les offres servies et « Info »', async ({ page }) => {
    const { start, sent, board } = await open(page);
    const projection = start.projection;

    const program = board.locator('[data-k="p1-hand"] .cp-card[data-id="s0-m38"]');
    await program.click({ button: 'right' });
    await expectMenu(page, [...offersOf(projection, 's0-m38').map((o) => ({ key: o.id, label: o.label })),
        { key: INFO, label: 'Info' }]);
    await expect(program.locator('xpath=..')).toHaveClass(/is-menu/);
    // E9/5.19 : le prix servi de chaque offre au menu (`legalActions[].cost`), « Info » sans ; E9/5.23 (ADR 0743) :
    // la vente, sans prix, porte son gain servi (`legalActions[].gain`), « +1 €$ ».
    for (const offer of offersOf(projection, 's0-m38')) {
        const cost = page.locator(`.cp-menu__item[data-act="${offer.id}"] .cp-menu__cost`);
        await expect(cost).toHaveCount(offer.cost === null && offer.gain === null ? 0 : 1);
        if (offer.cost !== null) {
            await expect(cost).toHaveText(`${offer.cost} €$`);
        } else if (offer.gain !== null) {
            await expect(cost).toHaveText(`+${offer.gain} €$`);
        }
    }
    await expect(page.locator(`.cp-menu__item[data-act="${INFO}"] .cp-menu__cost`)).toHaveCount(0);
    await capture(page, FOLDER, 'hand-menu');
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);
    await expect(program).toBeFocused();

    const attacker = board.locator('[data-k="p1-field"] .cp-card[data-id="s0-m04"]');
    await attacker.click({ button: 'right' });
    const attack = offersOf(projection, 's0-m04');
    expect(attack.map((o) => o.id)).toEqual(['attack:s0-m04,s1-gig']);
    await expectMenu(page, [{ key: attack[0].id, label: `${attack[0].label} · Rival Gigs` },
        { key: INFO, label: 'Info' }]);
    await expect(attacker).toHaveClass(/is-menu/);
    await capture(page, FOLDER, 'field-menu');

    // Un clic dehors ferme ; une carte sans action, la sienne comme celle d'en face, n'offre que « Info ».
    await board.locator('[data-k="turnbar"] .cp-phases').click();
    await expect(page.locator('.cp-menu')).toHaveCount(0);
    for (const id of ['s0-m01', 's1-m01']) {
        expect(offersOf(projection, id)).toEqual([]);
        await board.locator(`.cp-card[data-id="${id}"]`).click({ button: 'right' });
        if (id === 's0-m01') {
            // E9/5.19 : s0-m01 est servie `cannotAttack: 2.6` ; l'attaque éteinte, sa règle dite, avant « Info ».
            const body = projection.board.seats[0].bodies.find((one) => one.id === id);
            expect(body.cannotAttack).toBe('2.6');
            const menu = page.locator('.cp-menu');
            await expect(menu.locator('.cp-menu__item')).toHaveCount(2);
            const barred = menu.locator('.cp-menu__item').nth(0);
            await expect(barred).toHaveAttribute('aria-disabled', 'true');
            await expect(barred.locator('.cp-menu__l')).toContainText('Attaquer');
            // E9/5.4.1 (ADR 0842) : le sous-texte est la raison servie (`cannotAttackReason`, E9/5.25.1).
            expect(body.cannotAttackReason.text).toBe('ne peut pas attaquer · Corpo Security');
            await expect(barred.locator('.cp-menu__l small')).toHaveText(body.cannotAttackReason.text);
            await expect(menu.locator('.cp-menu__item').nth(1)).toHaveAttribute('data-act', INFO);
            await capture(page, '5.19-captures', '06-cannot-attack');
            await barred.click({ force: true }); // `aria-disabled` : Playwright ne le clique que forcé
            await expect(page.locator('.cp-menu')).toHaveCount(1); // éteinte : elle se secoue, rien ne part
        } else {
            await expectMenu(page, [{ key: INFO, label: 'Info' }]);
        }
        await page.keyboard.press('Escape');
        await expect(page.locator('.cp-menu')).toHaveCount(0);
    }

    // Le Gig area rival, cible de l'attaque : l'offre, nommant l'attaquant.
    await board.locator('[data-place="s1-gig"]').click({ button: 'right' });
    await expectMenu(page, [{ key: attack[0].id, label: `${attack[0].label} · Augmented Negotiators` }]);
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);
    expect(sent.actions, 'ouvrir un menu n’envoie rien').toEqual([]);
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
});

test('main-phase : « Info » ouvre la carte en grand, Échap la ferme et rend le focus', async ({ page }) => {
    const { start, sent, board } = await open(page);
    const unit = board.locator('[data-k="p1-field"] .cp-card[data-id="s0-m04"]');
    const name = await unit.getAttribute('data-card');
    await unit.click({ button: 'right' });
    await page.locator(`.cp-menu__item[data-act="${INFO}"]`).click();
    await expect(board).toHaveAttribute('data-modal', 'detail');
    const detail = board.locator('[data-detail] [data-k="detail"]');
    await expect(detail).toBeVisible();
    await expect(detail.locator('[data-k="det-name"]')).toHaveText(name);
    await expect(detail.locator('.cp-card--xl[data-id="s0-m04"]')).toBeVisible();
    const power = start.projection.board.seats[0].bodies.find((body) => body.id === 's0-m04').power;
    await expect(detail.locator('.cp-stat').nth(1).locator('b')).toHaveText(String(power));
    // E9/5.19 : le texte, les mots-clefs et la RAM que la projection sert (`cards`), lus par « Info ».
    const slug = start.projection.state.seats[0].zones.field.find((card) => card.id === 's0-m04').card;
    const served = start.projection.cards[slug];
    expect(served, 'la carte du field est nommée dans `cards`').toBeTruthy();
    await expect(detail.locator('[data-k="det-text"]')).toHaveText(served.text.join(''));
    // E9/5.23 : chaque mot-clef sous le nom servi par `keywordDefinitions` (sa définition, `added-readings`).
    await expect(detail.locator('[data-k="det-kws"] .cp-kw'))
        .toHaveText(served.keywordDefinitions.map((one) => one.name));
    await expect(detail.locator('.cp-stat').nth(2).locator('small')).toHaveText('RAM');
    await expect(detail.locator('.cp-stat').nth(2).locator('b')).toHaveText(String(served.ram.amount));
    await capture(page, FOLDER, 'info');
    await capture(page, '5.19-captures', '09-info');
    await page.keyboard.press('Escape');
    await expect(board).toHaveAttribute('data-modal', '');
    await expect(unit).toBeFocused();
    expect(sent.actions).toEqual([]);
});

test('main-phase au clavier : Maj + F10 ouvre le menu de la carte, ↓ parcourt, Échap ferme', async ({ page }) => {
    const { start, sent, board } = await open(page);
    const card = board.locator('[data-k="p1-hand"] .cp-card[data-id="s0-m38"]');
    await card.focus();
    await page.keyboard.press('Shift+F10');
    const menu = await expectMenu(page, [...offersOf(start.projection, 's0-m38')
        .map((o) => ({ key: o.id, label: o.label })), { key: INFO, label: 'Info' }]);
    await expect(menu.locator('.cp-menu__item').first()).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(menu.locator('.cp-menu__item').nth(1)).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);
    await expect(card).toBeFocused();

    const unit = board.locator('[data-k="p1-field"] .cp-card[data-id="s0-m04"]');
    await unit.focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('.cp-menu .cp-menu__item').first()).toHaveAttribute('data-act', 'attack:s0-m04,s1-gig');
    await page.keyboard.press('Escape');
    expect(sent.actions).toEqual([]);
});

test('main-phase : « Passer le tour », choisi dans le menu du tour, part par /action, puis le lecteur reprend', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const turn = offersOf(start.projection, null);
    expect(turn.map((o) => o.id)).toEqual(['pass_turn']);
    await board.locator('[data-k="turnbar"]').click({ button: 'right' });
    await expectMenu(page, turn.map((o) => ({ key: o.id, label: o.label })));
    await capture(page, FOLDER, 'turn-menu');

    await page.locator('.cp-menu__item[data-act="pass_turn"]').click();
    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: 'pass_turn' }]);
    await expect.poll(() => sent.advanced.length, READ).toBeGreaterThan(0);
    // Le lecteur lit la fin du tour puis le début du tour du CPU, jusqu'à son arrêt. La partie de fixture DÉCLARE les
    // réponses du CPU (`acts`), relevées sur une partie où le siège 0 attaquait à ce rang : passer le tour l'en écarte,
    // et le serveur refuse la réponse déclarée du CPU au roll in (fiche 5.4, « Ce que le serveur ne sert pas »). Ce
    // que ce scénario éprouve est la reprise du lecteur après l'envoi : le tour est passé, le rang peint est le rang servi.
    await expect.poll(async () => (await served(page, id)).projection.turn, READ).toBe(start.projection.turn + 1);
    await expect(board).toHaveAttribute('data-reading', 'false', READ);
    const now = await served(page, id);
    expect(now.sequence).toBeGreaterThan(start.sequence);
    expect(now.projection.activeSeat).toBe(1);
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence), READ);
    await expect(board.locator('.cp-turnbar__who')).toHaveAttribute('data-seat', 'p2');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
    await capture(page, FOLDER, 'turn-passed');
});
