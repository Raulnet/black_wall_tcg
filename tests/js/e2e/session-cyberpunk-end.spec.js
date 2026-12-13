/*
 * LA FIN DE PARTIE (cyberpunk E9/5.14, séquence B14 de `cp-anim-kit.html`). Le point de test est `seven-gigs` de
 * `cyberpunk-turn` — le début du tour 13 du siège 0, aucune demande, la partie pas encore finie — : le lecteur de pas
 * fait UN pas, le contrôle des sept Gigs, qui écrit la fin (`step.ended`) ; la page joue son geste (les Gigs entourés,
 * puis la bannière qui reste), peint l'écran de fin — le vainqueur et la cause que `state.result` sert — et n'avance
 * plus rien. Le second scénario ouvre `game-over`, la même partie déjà finie : le même écran, sans geste ni pas.
 *
 * La défaite du siège humain, la défaite par deck vide et l'égalité n'ont aucun point de fixture : elles ne sont pas
 * forgées au navigateur (leur rendu est éprouvé par `tests/js/unit/session-cyberpunk-end.test.js`).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
const FOLDER = '5.14-captures';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Ouvre la page sur la copie du point, les gestes relevés dès le premier pas peint ; rend les envois de la page. */
async function open(page, point) {
    const id = await openPoint(page, 'cyberpunk-turn', point);
    const start = await served(page, id);
    const sent = { actions: [], advanced: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.actions.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/advance`)) {
            sent.advanced.push(request.postDataJSON());
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

/** L'écran de fin : la bannière qui reste, son vainqueur et sa cause servis, et rien à répondre. */
async function expectEnd(board, result) {
    const end = board.locator('[data-end] .cp-end');
    await expect(end).toHaveCount(1);
    await expect(end).toBeVisible();
    await expect(end).not.toHaveClass(/cp-landing/);
    await expect(end).toHaveAttribute('data-end', 'win');
    await expect(end).toHaveAttribute('data-winner', String(result.winner));
    await expect(end).toHaveAttribute('data-cause', result.cause);
    await expect(end.locator('b')).toHaveText('Victoire');
    await expect(end.locator('span')).toHaveText('7 Gigs au début de votre tour');
    // E9/5.19 : la règle de la fin, telle que la projection la sert (`result.rule`), sous la cause.
    expect(result.rule).toBe('1.10');
    await expect(end.locator('[data-end-rule]')).toHaveText(result.rule);
    await expect(board.locator('[data-k="play"] .ca-banner')).toHaveCount(1);
    await expect(board.locator('[data-k="turnbar"]')).toContainText('VOUS GAGNEZ');
    await expect(board.locator('[data-ask] [data-action], [data-roll], [data-ask-kind]')).toHaveCount(0);
    const back = board.locator('[data-end-back]');
    await expect(back).toBeVisible();
    await expect(back).toHaveAttribute('href', '/sessions');
    await expect(back).toHaveText('Retour aux parties');
}

/** La bannière fermée : plus de bannière, les Gigs se lisent, le résultat reste écrit dans le bandeau et la Demande. */
async function expectClosed(board) {
    await expect(board.locator('[data-end] .cp-end, [data-k="play"] .ca-banner')).toHaveCount(0);
    await expect(board.locator('[data-gigs-band]')).toBeVisible();
    await expect(board.locator('[data-k="turnbar"]')).toContainText('VOUS GAGNEZ');
    await expect(board.locator('[data-k="side"] [data-ask]')).toContainText('VOUS GAGNEZ');
    await expect(board.locator('[data-end-back]')).toBeVisible();
}

test('seven-gigs : le contrôle des sept Gigs écrit la fin, la page peint l\'écran de fin et n\'avance plus', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'seven-gigs');
    expect(start.projection.state.result).toBeNull();
    expect(start.projection.awaiting).toBeNull();
    await expect(board).toHaveAttribute('data-reading', 'false', READ);

    const now = await served(page, id);
    expect(now.projection.state.result).toEqual({ winner: 0, cause: 'seven_gigs' });
    expect(now.projection.step).toMatchObject({ kind: 'imposed', step: 'check_seven_gigs', seat: 0,
        ended: { winner: 0, cause: 'seven_gigs' } });
    expect(now.sequence).toBe(start.sequence + 1);
    expect(sent.advanced, 'un seul pas, puis plus rien').toEqual([{ seq: start.sequence }]);
    expect(sent.actions).toEqual([]);
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence));
    await expectEnd(board, now.projection.result);
    expect(await page.evaluate(() => window.cpGestures)).toContain('end');
    // E9/5.22 (ADR 0785) : Échap, l'alternative au clic, ferme aussi la bannière.
    await page.keyboard.press('Escape');
    await expectClosed(board);

    // Les Gigs peints sont ceux que l'état fige, le dé volé compris, chez le siège qui l'a gagné (1.7.3.2 : son retour
    // n'est pas servi, nommé dans la fiche).
    const gigs = now.projection.state.seats[0].zones.gig;
    await expect(board.locator('[data-k="p1-gigs"] .cp-gig')).toHaveCount(gigs.length);
    for (const gig of gigs.filter((one) => one.owner !== 0)) {
        await expect(board.locator(`[data-k="p1-gigs"] .cp-die[data-die="s${gig.owner}-${gig.shape}"]`)
            .locator('xpath=..')).toHaveAttribute('data-owner', 'p2');
    }
    await capture(page, FOLDER, 'seven-gigs-won');
});

test('game-over : la partie ouverte déjà finie montre le même écran de fin, sans geste ni pas', async ({ page }) => {
    const { start, sent, board } = await open(page, 'game-over');
    expect(start.projection.state.result).toEqual({ winner: 0, cause: 'seven_gigs' });
    await expectEnd(board, start.projection.result);
    expect(sent.advanced, 'une partie finie ne fait plus avancer').toEqual([]);
    expect(sent.actions).toEqual([]);
    expect(await page.evaluate(() => window.cpGestures)).not.toContain('end');
    await capture(page, FOLDER, 'game-over-opened');
    await capture(page, '5.22-captures', '03-end-banner');

    // E9/5.22 (ADR 0785) : un clic sur la bannière la retire ; le plateau figé se lit, le panneau garde le résultat.
    await board.locator('[data-end] .cp-end').click();
    await expectClosed(board);
    expect(sent.actions, 'fermer la bannière n\'envoie rien').toEqual([]);
    expect(sent.advanced).toEqual([]);
    await capture(page, '5.22-captures', '03-end-closed');

    await board.locator('[data-end-back]').click();
    await expect(page).toHaveURL(/\/sessions$/);
});
