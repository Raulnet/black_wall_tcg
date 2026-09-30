/*
 * JOUER UNE REACTION PENDANT UN SHOWDOWN (task-178, entrée 2) — la session 303, rang 123 : le CPU
 * monte `Daring Poro` sur le Battlefield 0, le siège 0 a le Focus et `Gust` en main (« *Return a
 * unit at a battlefield with 3 [M] or less to its owner's hand* »). La 303 refusait les deux taps
 * (« *is not a legal action during a Showdown* ») puis le dépôt de Gust sur le Battlefield, que
 * l'écran composait `play:…:battlefield:0`.
 *
 * Le plateau `reaction-en-showdown` EST la partie 303 : même graine, mêmes listes, les décisions
 * du siège 0 rejouées une à une (sans la branche que Raulnet a reprise), jusqu'au Showdown. Ce que
 * le navigateur seul peut dire :
 *
 *  - **les deux runes se tapent au clic** pendant le Showdown (164.2.a, 429.3), et le Focus reste ;
 *  - **Gust glissé sur le Battlefield part SANS destination** (`drag.js` `#un-sort-na-pas-de-case`) :
 *    la case n'est pas une Location pour un sort, et le ciblage (355.8) vient par la question ;
 *  - **la cible se désigne au clic**, et `Daring Poro` quitte le Battlefield.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

const GUST = 'p0:ogn-169-298:1';
const DARING_PORO = 'p1:ogn-210-298:1';
const RUNES = ['p0:ven-r05:4', 'p0:ven-r01:1'];

function unitsAt(projection, index) {
    return (projection.battlefields[index]?.units ?? []).map((unit) => unit.instanceId);
}

test('347.1 / 429.3 — taper deux runes, glisser Gust sur le Battlefield, viser Daring Poro', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'reaction-en-showdown');

    const opening = await projectionOf(page, sessionId);
    expect(opening.awaiting.kind).toBe('showdown');
    expect(opening.awaiting.seat).toBe(0);
    expect(unitsAt(opening, 0)).toContain(DARING_PORO);
    const since = opening.seq;

    // 164.2.a — les taps que la 303 refusait. Le Focus ne passe pas (429.2.a).
    for (const rune of RUNES) {
        await page.locator(`[data-runes="p1"] [data-instance-id="${rune}"]`).first().click();
        await expect
            .poll(async () => (await journalOf(page, sessionId))
                .some((row) => row.sequence >= since && row.actionId === `add:exhaust:${rune}`
                    && row.outcome === 'accepted'), { timeout: 30_000 })
            .toBe(true);
        await settle(page);
    }
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).awaiting.kind, { timeout: 30_000 })
        .toBe('showdown');

    // 355.2 — un sort n'a pas de Location : la case désignée ne compose aucune destination.
    await page.locator(`[data-hand] [data-instance-id="${GUST}"]`).dragTo(
        page.locator('#board [data-battlefield="0"]'),
        { timeout: 15_000 },
    );
    await settle(page);
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).awaiting.kind, { timeout: 30_000 })
        .toBe('target');

    // 355.8 — la cible se désigne au clic sur la candidate servie.
    const poro = page.locator(`#board [data-instance-id="${DARING_PORO}"]`);
    await expect(poro).toHaveClass(/fx-target/, { timeout: 30_000 });
    await poro.click();
    await settle(page);

    await expect
        .poll(async () => unitsAt(await projectionOf(page, sessionId), 0), { timeout: 60_000 })
        .not.toContain(DARING_PORO);

    const played = (await journalOf(page, sessionId))
        .filter((row) => row.controller === 'human' && row.sequence >= since && row.outcome === 'accepted')
        .map((row) => row.actionId);
    expect(played).toEqual(expect.arrayContaining([
        ...RUNES.map((rune) => `add:exhaust:${rune}`),
        `play:${GUST}`,
    ]));
    const refused = (await journalOf(page, sessionId))
        .filter((row) => row.sequence >= since && row.outcome === 'refused');
    expect(refused, 'un geste composé juste n’est jamais refusé').toEqual([]);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});
