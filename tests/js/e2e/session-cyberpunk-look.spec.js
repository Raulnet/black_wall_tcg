/*
 * LA FENÊTRE DE CONSULTATION (cyberpunk E9/5.36, lignes 5.1.9, 5.1.10, 6.15, 6.19 ; la séquence B12 et `ca-look` de
 * `cp-anim-kit.html` ; ADR 0845, 0846, 0847, 0848). Le point de test est `search-reveal` de `cyberpunk-effects` (fiche
 * E9/4.1) — tour 5, le {Play} de Hanako Arasaka: In a Gilded Cage a cherché les quatre cartes du dessus du deck du
 * siège 0 (`effects.sights`, vues de lui seul) ; la demande `choose_targets` lui est posée, « jusqu'à 3 » parmi les
 * trois qui ont le bon coût : sept sélections, puis `choose_no_target`. La fenêtre montre les quatre cartes consultées,
 * puis une entrée par combinaison servie. Le scénario ne joue QUE la réponse que la partie enregistrée a jouée (les
 * trois cartes) ; l'état suivant est celui que la partie attend — les trois révélées aux deux sièges, ajoutées à la
 * main, la quatrième sous le deck —, puis deux rangs passés relus montrent la fenêtre posée sur la table, sans demande.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.36-captures';
const ALL = 'choose_targets:s0-m01,s0-m22,s0-m05';
const SEARCHED = ['s0-m01', 's0-m22', 's0-m05', 's0-m19'];

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

const names = (projection, ids) => ids.map((one) => projection.cards[projection.effects.sights
    .find((seen) => seen.card === one).printed].name);

test('search-reveal : les cartes consultées, une entrée par combinaison, la réponse enregistrée', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'search-reveal');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'choose_targets',
        effect: { card: 'hanako-arasaka-in-a-gilded-cage', min: 0, max: 3 } });
    expect(before.effects.sights.map((one) => [one.card, one.zone, one.seats])).toEqual(
        SEARCHED.map((one) => [one, 'deck', [0]]));
    const offered = before.legalActions.map((one) => one.id);
    expect(offered).toHaveLength(8);
    expect(offered[0]).toBe(ALL);
    expect(offered[7]).toBe('choose_no_target');
    const sent = [];
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    // La fenêtre : la source, les quatre cartes consultées (vues du siège seul), le compte, une entrée par offre.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'choose_targets');
    const looked = modal.locator('[data-look-in] [data-look-card]');
    expect(await looked.evaluateAll((all) => all.map((one) => one.dataset.lookCard))).toEqual(SEARCHED);
    expect(await looked.evaluateAll((all) => all.map((one) => one.dataset.lookShown))).toEqual(
        ['self', 'self', 'self', 'self']);
    await expect(modal.locator('[data-look-title]')).toHaveText('Cartes consultées · 4 · seul vous les voyez');
    await expect(looked.first().locator('figcaption')).toHaveText('Votre Deck');
    await expect(modal.locator('[data-target-count]')).toHaveText("Choisissez jusqu'à 3 cartes : zéro est permis.");
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action))).toEqual(offered);
    const all = modal.locator(`[data-action="${ALL}"]`);
    await expect(all.locator('b')).toHaveText(names(before, ['s0-m01', 's0-m22', 's0-m05']).join(' + '));
    await expect(all.locator('small')).toHaveText('3 cartes ensemble');
    await expect(all.locator('.ca-look__art .cp-card')).toHaveCount(3);
    const one = modal.locator('[data-action="choose_targets:s0-m22"]');
    await expect(one.locator('b')).toHaveText(names(before, ['s0-m22'])[0]);
    await expect(one.locator('small')).toHaveText('Votre Deck');
    await expect(one.locator('.cp-card')).toHaveCount(1);
    const none = modal.locator('[data-action="choose_no_target"]');
    await expect(none.locator('b')).toHaveText(before.legalActions[7].label);
    await expect(none.locator('kbd')).toHaveCount(0);
    await expect(modal.locator(`[data-action="${ALL}"]`)).toBeFocused();
    await expect(modal.locator('.cp-card[data-id]:not([data-id=""])')).toHaveCount(0);
    await expect(board.locator('[data-look-window]')).toHaveCount(0);
    await capture(page, FOLDER, '01-search-reveal');
    expect(sent).toHaveLength(0);

    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await all.click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: ALL }]);
    await expect(page.locator('[data-refused]')).toBeHidden();

    // L'état suivant est celui que la partie enregistrée attend : la sélection prise, la demande close.
    const taken = (await served(page, id, start.sequence + 1)).projection;
    expect(taken.step).toMatchObject({ kind: 'answer', actionId: ALL, chosen: ['s0-m01', 's0-m22', 's0-m05'] });
    expect(taken.awaiting).toBeNull();

    // Le lecteur fait les pas : révélées aux deux sièges, ajoutées à la main, la quatrième sous le deck, l'effet fini.
    await expect(board).not.toHaveAttribute('data-modal', 'react', READ);
    await expect(board.locator('[data-ask] [data-action="pass_turn"]')).toBeVisible(READ);
    await expect(board.locator('[data-look-window]')).toHaveCount(0);
    const hand = board.locator('[data-k="p1-hand"]');
    for (const card of ['s0-m01', 's0-m22', 's0-m05']) {
        await expect(hand.locator(`.cp-card[data-id="${card}"]`)).toHaveCount(1);
    }
    const now = (await served(page, id)).projection;
    expect(now.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(now.effects.sights).toEqual([]);
    const shown = (await served(page, id, start.sequence + 2)).projection;
    expect(shown.step.revealed).toMatchObject({ verb: 'reveal', shown: { cards: ['s0-m01', 's0-m22', 's0-m05'],
        seats: [0, 1] } });
    const added = (await served(page, id, start.sequence + 3)).projection;
    expect(added.step.revealed.moved.map((move) => [move.card, move.from, move.to])).toEqual(
        [['s0-m01', 'deck', 'hand'], ['s0-m22', 'deck', 'hand'], ['s0-m05', 'deck', 'hand']]);
    const bottom = (await served(page, id, start.sequence + 4)).projection;
    expect(bottom.step.revealed).toMatchObject({ verb: 'bottom_deck' });
    expect(bottom.step.revealed.moved).toHaveLength(1);
    expect(sent).toHaveLength(1);
    await expect(board.locator('[data-state-error]')).toBeHidden();
    expect(errors).toEqual([]);

    // Le rang de la révélation, relu : la fenêtre sur la table, sans bouton — trois révélées, une vue du siège seul.
    await page.goto(`/sessions/${id}?sequence=${start.sequence + 2}`);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const window = board.locator('[data-look-window]');
    await expect(window).toBeVisible();
    expect(await window.locator('[data-look-card]').evaluateAll((list) => list.map((each) =>
        [each.dataset.lookCard, each.dataset.lookShown]))).toEqual([['s0-m01', 'both'], ['s0-m22', 'both'],
        ['s0-m05', 'both'], ['s0-m19', 'self']]);
    await expect(window.locator('[data-look-title]')).toHaveText(
        'Cartes consultées · 4 · les révélées sont vues des deux joueurs');
    await expect(window.locator('[data-look-card="s0-m01"] figcaption')).toHaveText('Votre Deck · Révélée');
    await expect(window.locator('button')).toHaveCount(0);
    await capture(page, FOLDER, '02-revelee');

    // Le rang d'après l'ajout : seule la carte restée au deck, que l'effet envoie ensuite dessous.
    await page.goto(`/sessions/${id}?sequence=${start.sequence + 3}`);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    expect(await window.locator('[data-look-card]').evaluateAll((list) => list.map((each) => each.dataset.lookCard)))
        .toEqual(['s0-m19']);
    await expect(window.locator('[data-look-title]')).toHaveText('Cartes consultées · 1 · seul vous les voyez');
    await capture(page, FOLDER, '03-la-carte-restee');
});

test('may : l\'effet facultatif qui a cherché montre déjà les cartes consultées, sans rien envoyer', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'may');
    const before = (await served(page, id)).projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'optional_effect' });
    expect(before.effects.sights.map((one) => one.card)).toEqual(SEARCHED);
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'optional_effect', READ);
    expect(await modal.locator('[data-look-in] [data-look-card]').evaluateAll((all) => all.map((one) =>
        one.dataset.lookCard))).toEqual(SEARCHED);
    await expect(modal.locator('[data-trigger-last]')).toHaveAttribute('data-action', 'decline_effect');
    await expect(board.locator('[data-look-window]')).toHaveCount(0);
    await capture(page, FOLDER, '04-may');
});
