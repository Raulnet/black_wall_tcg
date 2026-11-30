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
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const KOALA = 'koala_hand_cream_11_10_2026';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.21-captures';
const HUMAN = `${TAG}op-replace human`;
const CPU = `${TAG}op-replace cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first', 'discard_character', 'choose_option'];

test.setTimeout(600_000);

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function create(page, seed, label) {
    const ids = [await deckId(page, KOALA), await deckId(page, ACE)];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: ids[0], controller: 'human', name: HUMAN }, { deck: ids[1], controller: 'cpu', name: CPU }],
        seed,
        matchId: `${TAG}op-replace ${label}`,
    });

    return created.sessionId;
}

/** La politique de la sonde (E6/4.16). */
function answerOf(projection, attacked) {
    const { awaiting: asked, legalActions: acts, arrangements: arranged } = projection;
    if (asked.kind === 'main') {
        const play = acts.find((one) => one.kind === 'play_card');
        const attack = acts.find((one) => one.kind === 'declare_attack' && !attacked.has(one.designates[0]));
        if (play) {
            return play.id;
        }
        if (attack) {
            attacked.add(attack.designates[0]);

            return attack.id;
        }

        return acts.find((one) => one.kind === 'end_main_phase').id;
    }
    if (asked.kind === 'attack_target') {
        const leader = projection.state.seats[1].zones.leader[0].id;

        return (acts.find((one) => one.designates?.[0] === leader) ?? acts[0]).id;
    }
    if (asked.kind === 'pay') {
        return 'pay_cost';
    }
    if (asked.kind === 'target') {
        const pick = acts.find((one) => one.kind === 'choose_target');
        const many = arranged.find((one) => one.kind === 'choose_target');
        if (pick) {
            return pick.id;
        }
        if (many) {
            return `choose_target:${many.candidates.slice(0, many.sizes[0]).join(',')}`;
        }
    }
    const declined = DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean);
    if (declined || acts[0]) {
        return (declined ?? acts[0]).id;
    }
    const ranged = arranged.find((one) => one.kind === 'place_in_order');

    return `place_in_order:${ranged.candidates.slice(0, ranged.sizes[0]).join(',')}${ranged.sides ? '=0' : ''}`;
}

const replacing = (projection) => projection.awaiting?.seat === 0 && projection.awaiting.kind === 'choice'
    && projection.legalActions.some((one) => one.kind === 'apply_replacement');

async function drive(page, id) {
    let attacked = new Set();
    let turn = null;
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        if (replacing(projection)) {
            return projection;
        }
        if (projection.state.turn !== turn) {
            attacked = new Set();
            turn = projection.state.turn;
        }
        if (projection.awaiting?.seat !== 0) {
            expect(projection.advance).toBe(true);
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence,
            actionId: answerOf(projection, attacked) });
    }
    throw new Error('the replacement was never asked');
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
    const id = await create(page, 1, 'apply');
    const asked = await drive(page, id);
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
    const id = await create(page, 1, 'decline');
    const asked = await drive(page, id);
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
