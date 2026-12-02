/*
 * LES REMPLACEMENTS À L'ÉCRAN (one-piece E6/4.21) — humain (siège 0) contre CPU, sur une partie réelle.
 *
 * Ce qui précède la demande se joue PAR LES ROUTES, avec la politique fixe de `session-onepiece-request.spec.js`
 * (E6/4.16) — jouer la première carte offerte, attaquer le Leader adverse une fois par attaquant et par tour, payer,
 * désigner la première cible, refuser toute autre question —, rejouée à l'identique à graine égale. La graine est
 * celle que la 4.16 nomme pour la demande de remplacement : la liste Koala contre Ace, graine 1 — Rakuyo (`OP17-016`)
 * K.O. Roronoa Zoro, la demande est posée au rang 60 ; appliquée, le rang 61 sert `[{kind: replace, seat: 0, card:
 * s0-c27, effect: t1, instead: ko}]` seul (le remplacement qui demande encore, « place … in any order », E5/4.27).
 *
 * Appliqué, le rang servi porte `replace` et l'écran le joue — le fait remplacé part à mi-course et revient
 * (`Element.animate`, relevé par un script d'init) — sans erreur ni `unknown_move` ; refusé, aucun `replace`. Aucune
 * partie du protocole ne fait jouer de protection (`prevent`, fiche E5/4.27) : elle est tenue par
 * `tests/js/unit/session-onepiece-replace.test.js`.
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, ADR 0492, 0508, `_fixture.js`) : il revient par retour
 * arrière au point de sa partie — la position où la conduite décrite plus haut ouvrait la page —, relevée sur la
 * partie à graine que ce fichier jouait (la provenance de chaque fixture nomme sa session et sa graine) ; la conduite
 * ne se rejoue plus, la page ouverte joue la suite, ses réponses du CPU déclarées.
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';
import { TAG } from './_game.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.21-captures';
const CPU = `${TAG}op-replace cpu`;

test.setTimeout(600_000);

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

const replacing = (projection) => projection.awaiting?.seat === 0 && projection.awaiting.kind === 'choice'
    && projection.legalActions.some((one) => one.kind === 'apply_replacement');

/** Le point de la partie de fixture, servi : la position que la conduite par les routes cherchait (`until`). */
async function reached(page, id, until = () => true) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(until(projection), `le point de la session ${id} n’est plus la position cherchée`).toBe(true);

    return projection;
}

/** La page ouverte, ses erreurs de console, ses envois `/action`, et chaque demi-trajet joué (`Element.animate`). */
async function open(page, id, errors, sent) {
    await page.addInitScript(() => {
        window.__halfTrips = [];
        const animate = Element.prototype.animate;
        Element.prototype.animate = function halfTrip(frames, options) {
            if (Array.isArray(frames) && frames.length === 3 && frames[1]?.offset === 0.5) {
                window.__halfTrips.push(this.dataset?.id ?? null);
            }

            return animate.call(this, frames, options);
        };
    });
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST' && /\/action$/.test(request.url())) {
            sent.push(request.postDataJSON().actionId);
        }
    });
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const rankOf = async (board) => Number(await board.getAttribute('data-sequence'));
const stepAt = async (page, id, sequence) => (await api(page, 'get', `/api/sessions/${id}/state?sequence=${sequence}`))
    .projection.step;

test('5.2.18 appliquer un remplacement (Koala contre Ace, graine 1) : `replace` servi, le fait remplacé à mi-course', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const { id } = await backTo(page, 'onepiece-replace-apply', 'apply');
    const asked = await reached(page, id, replacing);
    const board = await open(page, id, errors, sent);
    const choice = ask(board, 'choice');
    await expect(choice.locator('.op-side__q')).toHaveText('Apply a replacement?', { timeout: 90_000 });
    const apply = asked.legalActions.find((one) => one.kind === 'apply_replacement');
    await choice.locator(`[data-answer="${apply.id}"]`).click();
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(asked.sequence);
    const step = await stepAt(page, id, asked.sequence + 1);
    const replace = step.moves.find((one) => one.kind === 'replace');
    expect(replace, JSON.stringify(step.moves)).toBeTruthy();
    expect(step.partial ?? false).toBe(false);
    await expect.poll(() => page.evaluate(() => window.__halfTrips.length), { timeout: 30_000 }).toBeGreaterThan(0);
    await expect(board.locator('[data-log]')).toContainText('instead', { timeout: 30_000 });
    await shot(page, 'op-replace-applied');
    expect(sent).toEqual([apply.id]);
    expect(errors).toEqual([]);
});

test('6.8 refuser un remplacement (la même partie) : aucun `replace` servi ni joué', async ({ page }) => {
    const errors = [];
    const sent = [];
    const { id } = await backTo(page, 'onepiece-replace-decline', 'decline');
    const asked = await reached(page, id, replacing);
    const board = await open(page, id, errors, sent);
    await expect(ask(board, 'choice').locator('.op-side__q')).toHaveText('Apply a replacement?', { timeout: 90_000 });
    await page.keyboard.press('Escape');
    await expect.poll(() => rankOf(board), { timeout: 60_000 }).toBeGreaterThan(asked.sequence);
    const step = await stepAt(page, id, asked.sequence + 1);
    expect(step.moves.some((one) => one.kind === 'replace')).toBe(false);
    expect(await page.evaluate(() => window.__halfTrips.length)).toBe(0);
    await shot(page, 'op-replace-declined');
    expect(sent).toEqual(['decline_replacement']);
    expect(errors).toEqual([]);
});
