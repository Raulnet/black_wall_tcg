/*
 * JOUER UNE CARTE DU TRASH EN PAYANT LE COÛT DE BASE DE SA CAPACITÉ (task-178, entrée 1) —
 * « *When you discard me, you may pay [Fury] to play me* » (`Flame Chompers`, 383.2.c.1, 383.3.a,
 * 419.3), la demande de Raulnet après la session 303 : un clic droit sur la carte du Trash offre
 * « Jouer — payer 1 Fury ».
 *
 * Le plateau `defausse-qui-joue` EST la partie 303 : même graine, mêmes listes, et les décisions du
 * siège 0 rejouées une à une jusqu'à la défausse de `Flame Chompers` (`StagedScenario`
 * `#rien-nest-fabrique`). Ce que le navigateur seul peut dire :
 *
 *  - **l'entrée n'existe que si le serveur la sert** : tant que le pool ne couvre pas, la carte du
 *    Trash n'a que « Détail » (une offre doit être vraie) ;
 *  - **le prix est SERVI** et écrit comme le panneau de paiement l'écrit ;
 *  - **l'identifiant se COMPOSE** (`basecost:pay:{instance}`) et la carte entre au Board, depuis la
 *    case du Trash comme depuis le tiroir ouvert.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

const CHOMPERS = 'p0:ogn-006-298:2';
const FURY_RUNE = 'p0:ven-r01:0';
const PAY = `basecost:pay:${CHOMPERS}`;
const MENU = '[data-context-menu]';

async function recycleTheFuryRune(page, sessionId) {
    const before = await projectionOf(page, sessionId);
    await page.locator(`[data-runes="p1"] [data-instance-id="${FURY_RUNE}"]`).first().click({ button: 'right' });
    await page.locator(`${MENU} [data-menu-kind="recycle"]`).click();
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).awaiting.detail?.answers ?? [], { timeout: 30_000 })
        .toEqual(['pay', 'decline']);
    await settle(page);

    return before;
}

async function playFromTheMenu(page, sessionId, since) {
    const entry = page.locator(`${MENU} [data-menu-kind="basecost"]`);
    await expect(entry).toHaveText('Jouer — payer 1 Fury');
    await entry.focus();
    await page.keyboard.press('Enter');
    await settle(page);

    await expect
        .poll(async () => (await journalOf(page, sessionId))
            .filter((row) => row.controller === 'human' && row.sequence >= since.seq
                && row.actionId === PAY && row.outcome === 'accepted')
            .length, { timeout: 30_000 })
        .toBe(1);
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).seats[0].permanents
            .some((card) => card.instanceId === CHOMPERS), { timeout: 60_000 })
        .toBe(true);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
}

test('383.3.a / 419.3 — la case du Trash offre « Jouer — payer 1 Fury » quand le pool couvre', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'defausse-qui-joue');

    const asking = await projectionOf(page, sessionId);
    expect(asking.awaiting.kind).toBe('pay');
    expect(asking.awaiting.detail.answers, 'le pool ne couvre pas : seul « Décliner »').toEqual(['decline']);

    const onTheCase = page.locator(`[data-pile="trash"][data-side="p1"] [data-instance-id="${CHOMPERS}"]`);
    await onTheCase.click({ button: 'right' });
    await expect(page.locator(`${MENU} [data-menu-kind="basecost"]`), 'aucune entrée promise').toHaveCount(0);
    await page.keyboard.press('Escape');

    const since = await recycleTheFuryRune(page, sessionId);

    await onTheCase.click({ button: 'right' });
    await playFromTheMenu(page, sessionId, since);
});

test('383.3.a / 419.3 — le tiroir ouvert offre la même entrée', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'defausse-qui-joue');

    const since = await recycleTheFuryRune(page, sessionId);

    await page.locator('[data-pile="trash"][data-side="p1"]').click();
    const drawer = page.locator('#trash');
    await expect(drawer).toHaveClass(/show/);

    await drawer.locator(`[data-instance-id="${CHOMPERS}"]`).first().click({ button: 'right' });
    await playFromTheMenu(page, sessionId, since);
});
