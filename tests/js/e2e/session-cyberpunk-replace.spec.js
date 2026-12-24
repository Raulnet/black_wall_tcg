/*
 * LES REMPLACEMENTS (cyberpunk E9/5.39, règles 10.24 à 10.29, ligne 6.13 ; ADR 0828, 0840, 0845, 0861). Les points de
 * test sont ceux de `cyberpunk-replacements` (ADR 0861) — humain `OLA RRG Jackie` contre CPU `gig control GGY` :
 *
 * - `replace-order` — tour 8, la MaxTac AV du CPU attaque, Meredith Stout (deux Deadman Transmitter) bloque et perd le
 *   Fight, 8 contre 7 : deux remplacements pour la même défaite, la demande `order_replacements` (10.28.1) posée au
 *   siège 0, une offre `apply_replacement:r{i}` par remplacement servi dans `effects.replaced`. La partie enregistrée
 *   répond `apply_replacement:r1` (le second Deadman) ;
 * - `replace-may` — tour 9, l'autre Meredith attaque la MaxTac AV dépensée et perd, 6 contre 8 : Jackie Welles: Mama's
 *   Favorite propose de payer 1 €$ pour être vaincue à sa place (10.26), la demande `optional_effect` et son prix servi
 *   (`cost: 1`, E9/5.31). La partie enregistrée répond `apply_effect`.
 *
 * Chaque scénario ne joue QUE la réponse enregistrée. Le pas qui règle le Fight après le remplacement est un second
 * `fight` sans Power : le plateau n'y rejoue aucun choc. Aucun effet suspendu n'est atteint (fiche 5.39, § Mesures).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.39-captures';
const SLUG = 'cyberpunk-replacements';
const DEADMAN = 'deadman-transmitter';
const JACKIE = 'jackie-welles-mama-s-favorite';
const MEREDITH = 'meredith-stout-stone-cold-corpo';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Compte, à partir de maintenant, les chocs que le plateau pose (`.ca-clash`). */
async function countClashes(page) {
    await page.evaluate(() => {
        window.cpClashes = 0;
        new MutationObserver((records) => {
            for (const record of records) {
                for (const node of record.addedNodes) {
                    if (node.nodeType === 1 && (node.matches('.ca-clash') || node.querySelector('.ca-clash'))) {
                        window.cpClashes += 1;
                    }
                }
            }
        }).observe(document.body, { childList: true, subtree: true });
    });
}

async function open(page, id) {
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { board, sent };
}

test('replace-order : une entrée par remplacement, l\'action remplacée écrite, le Fight réglé sans second choc', async ({ page }) => {
    const id = await openPoint(page, SLUG, 'replace-order');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'order_replacements', rule: '10.28.1', effect: null });
    expect(before.effects.replaced.map((one) => [one.card, one.printed, one.verb, one.cards, one.applied]))
        .toEqual([['s0-m18', DEADMAN, 'defeat', ['s0-m02'], null], ['s0-m19', DEADMAN, 'defeat', ['s0-m02'], null]]);
    expect(before.legalActions.map((one) => one.id)).toEqual(['apply_replacement:r0', 'apply_replacement:r1']);
    const { board, sent } = await open(page, id);

    // La fenêtre : le libellé servi, l'action remplacée écrite, le nombre de remplacements, une entrée par offre.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'order_replacements');
    await expect(modal.locator('[data-trigger-q]')).toHaveText(before.awaiting.label);
    await expect(modal.locator('[data-replace-action]'))
        .toHaveText(`Au lieu de la défaite de ${before.cards[MEREDITH].name}`);
    const sub = modal.locator('#cp-trigger-sub');
    await expect(sub).toContainText("2 remplacements pour la même action : choisissez celui qui s'applique.");
    await expect(sub.locator('.cp-modal__rule')).toHaveText('10.28.1');
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action)))
        .toEqual(['apply_replacement:r0', 'apply_replacement:r1']);
    for (const mark of before.effects.replaced) {
        const index = before.effects.replaced.indexOf(mark);
        const entry = modal.locator(`[data-action="apply_replacement:r${index}"]`);
        await expect(entry.locator('b')).toHaveText(before.cards[DEADMAN].name);
        await expect(entry.locator('small')).toHaveText(mark.text);
        await expect(entry.locator('.cp-card')).toHaveCount(1);
    }
    await expect(modal.locator('[data-trigger-last]')).toHaveCount(0);
    await capture(page, FOLDER, '01-replace-order');
    expect(sent).toHaveLength(0);

    await countClashes(page);
    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await modal.locator('[data-action="apply_replacement:r1"]').click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: 'apply_replacement:r1' }]);
    await expect(page.locator('[data-refused]')).toBeHidden();

    // L'état suivant : le second Deadman remplace, et le pas qui règle le Fight ne sert aucune Power.
    await expect.poll(async () => (await served(page, id)).projection.awaiting?.kind, READ).toBe('roll_in');
    const settled = await served(page, id);
    const steps = [];
    for (let sequence = start.sequence + 1; sequence <= settled.sequence; sequence += 1) {
        steps.push((await served(page, id, sequence)).projection.step);
    }
    const opened = steps.filter((one) => one?.step === 'open_replacement');
    expect(opened).toHaveLength(1);
    expect(opened[0].revealed).toMatchObject({ card: 's0-m19', optional: false, suspended: false });
    const fights = steps.filter((one) => one?.step === 'fight');
    expect(fights).toHaveLength(1);
    expect(fights[0].revealed).toEqual({ defeated: [],
        replaced: [{ verb: 'defeat', seat: 0, cards: ['s0-m02'], dice: [] }] });
    expect(fights[0].revealed.powers).toBeUndefined();
    const trash = settled.state.seats[0].zones.trash.map((one) => one.id);
    expect(trash).toContain('s0-m19');
    expect(settled.state.seats[0].zones.field.map((one) => one.id)).toEqual(expect.arrayContaining(['s0-m02', 's0-m18']));

    // Le plateau a peint le pas du Fight réglé sans rejouer le choc.
    await expect(board).toHaveAttribute('data-modal', /.*/, READ);
    await expect(page.locator('.ca-layer .ca-clash')).toHaveCount(0, READ);
    expect(await page.evaluate(() => window.cpClashes)).toBe(0);
    await capture(page, FOLDER, '02-regle-sans-choc');
    expect(sent).toHaveLength(1);
});

test('replace-may : Jackie et son prix servi, l\'action remplacée écrite, la file la marque, appliquer', async ({ page }) => {
    const id = await openPoint(page, SLUG, 'replace-may');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'optional_effect', rule: '2.1.1',
        effect: { card: JACKIE, source: 's0-l1', line: 1, at: 'effects.0.modality', rule: '10.26' } });
    expect(before.legalActions.map((one) => [one.id, one.cost])).toEqual([['apply_effect', 1],
        ['decline_effect', null]]);
    expect(before.effects.replaced.map((one) => [one.card, one.printed, one.cards, one.applied]))
        .toEqual([['s0-l1', JACKIE, ['s0-m03'], null]]);
    const { board, sent } = await open(page, id);

    // La fenêtre : la source et sa ligne, l'action remplacée, « Appliquer · 1 €$ », « Ne pas appliquer » sur Entrée.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'optional_effect');
    await expect(modal.locator('[data-trigger-source] b')).toHaveText(before.cards[JACKIE].name);
    await expect(modal.locator('[data-trigger-line]')).toHaveText(before.effects.resolving.text);
    const action = `Au lieu de la défaite de ${before.cards[MEREDITH].name}`;
    await expect(modal.locator('[data-replace-action]')).toHaveText(action);
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action)))
        .toEqual(['apply_effect', 'decline_effect']);
    const apply = modal.locator('[data-action="apply_effect"]');
    await expect(apply.locator('b')).toHaveText(`${before.legalActions[0].label} · 1 €$`);
    await expect(apply.locator('small')).toHaveText(before.awaiting.effect.text);
    await expect(apply.locator('.cp-card')).toHaveCount(1);
    const decline = modal.locator('[data-trigger-last]');
    await expect(decline).toHaveAttribute('data-action', 'decline_effect');
    await expect(decline.locator('kbd')).toHaveText('Entrée');
    await expect(decline).toBeFocused();

    // La file : l'effet de Jackie en cours, marqué de l'action qu'il remplace.
    await expect(board.locator('[data-queue] .is-now [data-queue-replace]')).toHaveText(action);
    await capture(page, FOLDER, '03-replace-may');
    expect(sent).toHaveLength(0);

    await countClashes(page);
    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await apply.click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: 'apply_effect' }]);
    await expect(page.locator('[data-refused]')).toBeHidden();

    // La partie enregistrée attend : 1 €$ payé, Jackie retirée du jeu à la place de Meredith, la main rendue au siège.
    await expect.poll(async () => (await served(page, id)).projection.awaiting?.kind, READ).toBe('main_phase');
    const after = await served(page, id);
    const seat = after.state.seats[0];
    expect(seat.zones.removed.map((one) => one.id)).toContain('s0-l1');
    expect(seat.zones.field.map((one) => one.id)).toContain('s0-m03');
    expect(after.projection.effects.replaced).toEqual([]);
    await expect(board.locator('[data-trigger-box]')).toHaveCount(0, READ);
    await expect(page.locator('.ca-layer .ca-clash')).toHaveCount(0, READ);
    expect(await page.evaluate(() => window.cpClashes)).toBe(0);
    await capture(page, FOLDER, '04-jackie-retiree');
    expect(sent).toHaveLength(1);
});
