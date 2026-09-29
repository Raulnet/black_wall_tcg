/*
 * LA CAPACITÉ EMPRUNTÉE (477.2, task-174) — `Heimerdinger, Inventor` active une capacité que la
 * Legend imprime, jouée par un siège HUMAIN depuis le menu contextuel.
 *
 * Le plateau `capacite-empruntee` est la méthode de la task-173 : une partie CPU contre CPU de
 * `Viktor Champion Deck` (graine 17491) où la politique de Main Phase a joué
 * `activate:{Heimerdinger}:borrowed:ogn-265-298:0`, et les décisions ACCEPTÉES du siège 0 qui la
 * précèdent rejouées une à une par un siège humain — sans les passes `only_legal_action`.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

const HEIMERDINGER = 'p0:ogn-111-298:0';
const BORROWED = `activate:${HEIMERDINGER}:borrowed:ogn-265-298:0`;

test('477.2 — le menu nomme la carte PRÊTEUSE, et l’identifiant composé est accepté', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'capacite-empruntee');
    const since = (await projectionOf(page, sessionId)).seq;

    const projection = await projectionOf(page, sessionId);
    const heimerdinger = projection.seats[0].permanents.find((card) => card.instanceId === HEIMERDINGER);
    expect(heimerdinger.gestures).toContainEqual({
        kind: 'activate',
        rule: '377',
        unavailable: null,
        abilityIndex: 0,
        borrowedCardId: 'ogn-265-298',
    });

    await page.locator(`[data-instance-id="${HEIMERDINGER}"]`).first().click({ button: 'right' });
    const entry = page.locator('[data-context-menu] [data-menu-kind="activate"]');
    // Le NOM servi de la Legend qui imprime la capacité (`seats[0].legend.name`), jamais un libellé
    // inventé : c'est ce qui distingue deux capacités de même rang empruntées à deux cartes.
    await expect(entry).toHaveText('Activer — capacité de Herald of the Arcane');
    await entry.focus();
    await page.keyboard.press('Enter');
    await settle(page);

    await expect
        .poll(async () => (await journalOf(page, sessionId))
            .filter((row) => row.controller === 'human' && row.sequence >= since
                && row.actionId === BORROWED && row.outcome === 'accepted')
            .length, { timeout: 30_000 })
        .toBe(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});
