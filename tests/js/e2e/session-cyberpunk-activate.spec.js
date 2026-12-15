/*
 * ACTIVER UN EFFET (cyberpunk E9/5.37, lignes 3.12 et 5.3 du document des actions). Le point de test est `activate` de
 * `cyberpunk-effects` — tour 5, la demande `main_phase` posée au siège 0, une seule offre `activate:s0-l1,l2` :
 * Muamar Reyes, Legend face visible du Legends area, « {Spend} Adjust a Gig by 1. », servie dans VOS GESTES
 * (« Effet {Spend} · Muamar Reyes ») et au menu de la carte (« Activer », 0 €$).
 *
 * Trois scénarios, chacun ne jouant QUE ce chemin :
 *   - le BOUTON « Effet » de VOS GESTES : l'offre servie part ; au pas de la réponse (`paid` = la source,
 *     `activated`), la carte s'illumine sous « Effet » puis se couche, son effet est l'effet en cours ; la demande que
 *     l'effet ouvre (`choose_targets`, puis `choose_number`) se répond dans la fenêtre de la 5.26 comme la partie
 *     enregistrée l'a répondue (`choose_targets:s0-d4`, `choose_number:n-1`), et la demande `main_phase` revient au
 *     siège 0, la Legend dépensée, le d4 à sa valeur moins un, la file vide ;
 *   - le MENU de la carte : l'entrée servie, son symbole de VOS GESTES, l'envoi, la fenêtre de l'effet ;
 *   - la touche `E`, qui presse le premier bouton d'effet (ADR 0837) : la même offre part.
 *
 * Une carte du field et un Gear équipé ne sont offerts à aucun point des parties de fixture : leur geste est éprouvé
 * par `tests/js/unit/session-cyberpunk-activate.test.js`.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.37-captures';
const SOURCE = 's0-l1';
const TARGET = 'choose_targets:s0-d4';
const NUMBER = 'choose_number:n-1';

async function served(page, id, sequence = null) {
    const response = await page.request.get(`/api/sessions/${id}/state${sequence === null ? '' : `?sequence=${sequence}`}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page) {
    const id = await openPoint(page, 'cyberpunk-effects', 'activate');
    const start = await served(page, id);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        window.cpSaid = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            new MutationObserver(() => {
                document.querySelectorAll('.ca-layer .ca-say').forEach((one) => window.cpSaid.push(one.textContent));
            }).observe(document.body, { childList: true, subtree: true });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

/** L'offre servie qui active l'effet de Muamar Reyes, et son entrée de `acts.effects`. */
function offerOf(projection) {
    expect(projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    const offers = projection.legalActions.filter((one) => one.kind === 'activate');
    expect(offers).toHaveLength(1);
    const [offer] = offers;
    expect(offer.designates[0]).toBe(SOURCE);
    const effect = projection.acts.effects.find((one) => one.id === offer.id);
    expect(effect).toMatchObject({ card: SOURCE, label: 'Effet {Spend} · Muamar Reyes', text: 'Adjust a Gig by 1.' });

    return { offer, effect };
}

/** Ce que le serveur sert au rang de la réponse : la source qui a payé, l'effet activé en cours. */
async function answered(page, id, start, offer) {
    const played = (await served(page, id, start.sequence + 1)).projection;
    expect(played.step).toMatchObject({ kind: 'answer', seat: 0, request: 'main_phase', rule: '10.18',
        actionId: offer.id, paid: [SOURCE], activated: { card: SOURCE, printed: 'muamar-reyes-el-capita-n', line: 2 } });
    expect(played.effects.resolving).toMatchObject({ source: SOURCE, card: 'muamar-reyes-el-capita-n', line: 2 });

    return played;
}

const legend = (board) => board.locator(`[data-k="p1-legends"] .cp-card[data-id="${SOURCE}"]`);

test('activate : le bouton « Effet » de VOS GESTES envoie l’offre, la carte s’illumine puis se dépense, l’effet se résout', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const { offer } = offerOf(start.projection);
    const d4 = start.projection.board.seats[0].dice.gig.find((one) => one.id === 's0-d4');
    await expect(legend(board).locator('xpath=ancestor::*[contains(@class,"cp-spot")][1]')).not.toHaveClass(/is-spent/);
    const button = board.locator(`[data-k="side"] [data-side-act="activate"][data-side-effect="${offer.id}"]`);
    await expect(button).toBeEnabled();
    await capture(page, FOLDER, '01-avant');
    await button.click();

    await expect.poll(() => sent.length, READ).toBe(1);
    expect(sent[0]).toEqual({ seq: start.sequence, actionId: offer.id });

    // L'effet ouvre une demande au siège 0 : la fenêtre de la 5.26, Muamar Reyes en source.
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator(`[data-action="${TARGET}"]`)).toBeVisible(READ);
    const played = await answered(page, id, start, offer);
    expect(played.state.seats[0].zones.legends.find((one) => one.id === SOURCE).state).toBe('spent');
    await expect(modal.locator('[data-trigger-source] b')).toHaveText(/Muamar Reyes/);
    await expect(legend(board).locator('xpath=ancestor::*[contains(@class,"cp-spot")][1]')).toHaveClass(/is-spent/);
    expect(await page.evaluate(() => window.cpGestures)).toContain('activate');
    expect(await page.evaluate(() => window.cpSaid)).toContain('Effet');
    await capture(page, FOLDER, '02-la-demande');

    // Répondue comme la partie enregistrée : le d4, puis -1 ; la demande `main_phase` revient au siège 0.
    await modal.locator(`[data-action="${TARGET}"]`).click();
    // E9/5.34 : le nombre se règle dans la fenêtre d'ajustement. « by 1 » : +1 et -1 servis, sans 0 — « Annuler » est
    // éteint, la première offre servie (+1) est montrée, « − » montre -1, « OK » envoie son offre.
    await expect(modal.locator('[data-adjust="s0-d4"]')).toBeVisible(READ);
    const asked = (await served(page, id)).projection;
    expect(asked.awaiting).toMatchObject({ seat: 0, kind: 'choose_number', effect: { dice: ['s0-d4'] } });
    expect(asked.legalActions.map((one) => one.id)).toEqual(['choose_number:n1', NUMBER]);
    await expect(modal.locator('[data-adjust-cancel]')).toBeDisabled();
    await expect(modal.locator('[data-adjust-ok]')).toHaveAttribute('data-action', 'choose_number:n1');
    // E9/5.34.1 : l'arrivée servie pour chaque offre — le d4 et le Street Cred du siège 0 —, écrite par la fenêtre.
    const arrival = asked.awaiting.effect.arrivals[NUMBER.slice('choose_number:'.length)];
    expect(arrival.value).toBe(d4.value - 1);
    expect(arrival.streetCred).toBe(start.projection.board.seats[0].streetCred - 1);
    await modal.locator('[data-adjust-step="-1"]').click();
    await expect(modal.locator('[data-adjust-ok]')).toHaveAttribute('data-action', NUMBER);
    await expect(modal.locator('[data-adjust-to]')).toHaveText(
        `${d4.value} → ${arrival.value} −1 · Street Cred ${arrival.streetCred}`);
    expect(sent.map((one) => one.actionId), '« − » n’envoie rien').toEqual([offer.id, TARGET]);
    await modal.locator('[data-adjust-ok]').click();
    await expect.poll(async () => (await served(page, id)).projection.awaiting?.kind ?? null, READ).toBe('main_phase');
    const after = (await served(page, id)).projection;
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    expect(after.awaiting.seat).toBe(0);
    expect(after.state.seats[0].zones.legends.find((one) => one.id === SOURCE).state).toBe('spent');
    expect(after.board.seats[0].dice.gig.find((one) => one.id === 's0-d4').value).toBe(d4.value - 1);
    expect(after.effects.queue).toEqual([]);
    expect(after.effects.resolving).toBeNull();
    expect(after.legalActions.some((one) => one.kind === 'activate'), 'Muamar dépensée n’offre plus son effet')
        .toBe(false);
    await expect(board.locator('[data-k="side"] [data-side-act="activate"]')).toHaveCount(0);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await capture(page, FOLDER, '03-apres');
    expect(sent.map((one) => one.actionId), 'trois réponses : l’effet, sa cible, son nombre')
        .toEqual([offer.id, TARGET, NUMBER]);
});

test('activate : le menu de la carte envoie la même offre, son symbole de VOS GESTES', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const { offer } = offerOf(start.projection);
    await legend(board).click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(item).toHaveCount(1);
    await expect(item.locator('.cp-menu__l')).toContainText(offer.label);
    await expect(item).toHaveClass(/cp-menu__item--act/);
    await expect(item.locator('svg')).toHaveCount(1);
    await capture(page, FOLDER, '04-menu');
    await item.click();

    await expect.poll(() => sent.length, READ).toBe(1);
    expect(sent[0]).toEqual({ seq: start.sequence, actionId: offer.id });
    await expect(board.locator(`[data-trigger] [data-action="${TARGET}"]`)).toBeVisible(READ);
    await answered(page, id, start, offer);
    expect(await page.evaluate(() => window.cpGestures)).toContain('activate');
});

test('activate : la touche E presse le premier bouton d’effet, la même offre part', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const { offer } = offerOf(start.projection);
    await page.keyboard.press('e');

    await expect.poll(() => sent.length, READ).toBe(1);
    expect(sent[0]).toEqual({ seq: start.sequence, actionId: offer.id });
    await expect(board.locator(`[data-trigger] [data-action="${TARGET}"]`)).toBeVisible(READ);
    await answered(page, id, start, offer);
});
