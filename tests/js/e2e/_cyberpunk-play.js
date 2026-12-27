/*
 * JOUER UN SIÈGE CYBERPUNK À L'ÉCRAN — les gestes de la partie entière (cyberpunk E9/5.18), partagés avec le parcours
 * contre `mcts` (E15/4.2) : ce que `/state` sert, l'offre que la politique du joueur choisit, le geste de l'écran qui
 * l'envoie, et l'attente de la demande suivante. La politique est décrite dans `session-cyberpunk-full-game.spec.js`.
 */

import { expect } from '@playwright/test';

/** La marge d'un geste à l'écran et de sa peinture (celle des scénarios du palier C). */
export const READ = { timeout: 30_000 };
/** La marge d'une attente qui traverse le tour du CPU lu par la page — `TURN` de la fiche 5.17.1. */
export const TURN = { timeout: 90_000 };
/** L'ordre écrit de la Main Phase de `baseline` (`policy/sell_call_play_activate_attack_pass.rs`). */
const MAIN = { sell_for_turn: 1, call_legend: 2, play_unit: 3, play_gear: 3, play_program: 3, play_legend: 3,
    activate: 4, attack: 5, pass_turn: 7 };
const SIDES = { d4: 4, d6: 6, d8: 8, d10: 10, d12: 12, d20: 20 };

export async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Deux clefs de rang comparées terme à terme : un nombre par sa valeur, une chaîne par ses octets. */
function compare(a, b) {
    for (let i = 0; i < Math.max(a.length, b.length); i += 1) {
        const [x, y] = [a[i] ?? '', b[i] ?? ''];
        if (x !== y) {
            return typeof x === 'number' && typeof y === 'number' ? x - y : (String(x) < String(y) ? -1 : 1);
        }
    }

    return 0;
}

/** La clef d'un dé désigné (`s1-d6`) : ses faces, puis son siège (`policy/first_die.rs`). */
function die(designation) {
    const [, seat, shape] = /^s(\d+)-(d\d+)$/.exec(designation ?? '') ?? [];

    return seat === undefined ? [Infinity, Infinity] : [SIDES[shape] ?? Infinity, Number(seat)];
}

/** La clef d'une offre de la Main Phase : son pas dans l'ordre écrit, puis ses désignations. */
function mainRank(offer) {
    const kind = offer.id.split(':')[0];
    if (kind === 'activate') {
        return [MAIN.activate, offer.designates[0] ?? '', Number(/^l(\d+)$/.exec(offer.designates[1] ?? '')?.[1] ?? 0)];
    }
    if (kind === 'attack') {
        return [/^s[01]-gig$/.test(offer.designates[1] ?? '') ? 5 : 6, ...offer.designates];
    }

    return [MAIN[kind] ?? Infinity, ...offer.designates];
}

function first(offers, key) {
    return [...offers].sort((a, b) => compare(key(a), key(b)))[0] ?? null;
}

/** L'offre servie que la politique du joueur choisit pour la demande servie. */
export function choose(projection) {
    const offers = projection.legalActions;
    const named = (id) => offers.find((one) => one.id === id) ?? null;
    const kind = projection.awaiting.kind;
    if (offers.length === 1) {
        return offers[0];
    }

    return {
        first_or_second: () => named('go_first'),
        mulligan: () => named('keep_hand'),
        roll_in: () => first(offers, (one) => die(one.designates[0])),
        main_phase: () => first(offers.filter((one) => one.id.split(':')[0] in MAIN), mainRank),
        react: () => named('end_react_step'),
        steal: () => first(offers, (one) => die(one.designates[0])),
        optional_effect: () => named('apply_effect'),
        choose_number: () => first(offers, (one) => [-Number(one.id.slice('choose_number:n'.length))]),
    }[kind]?.() ?? offers[0];
}

/** Le menu de la cible que l'offre désigne d'abord : une carte par son identité, une place par son nom. */
async function fromMenu(page, board, offer) {
    const key = offer.designates[0];
    await board.locator(`.cp-card[data-id="${key}"], [data-place="${key}"]`).first().click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(item).toHaveCount(1, READ);
    await item.click();
}

/** La fenêtre d'ajustement : « − » ou « + » jusqu'au nombre choisi, puis « OK ». */
async function adjust(board, act) {
    const modal = board.locator('[data-trigger]');
    const ok = modal.locator('[data-adjust-ok]');
    await expect(ok).toBeVisible(READ);
    const wanted = Number(act.slice('choose_number:n'.length));
    for (let i = 0; i < 12 && (await ok.getAttribute('data-action')) !== act; i += 1) {
        const now = Number((await ok.getAttribute('data-action')).slice('choose_number:n'.length));
        await modal.locator(`[data-adjust-step="${wanted > now ? 1 : -1}"]`).click();
    }
    await expect(ok).toHaveAttribute('data-action', act);
    await ok.click();
}

/** Le geste de l'écran qui envoie l'offre servie `offer` pour la demande servie `kind`. */
export async function answer(page, board, kind, offer) {
    const act = offer.id;
    if (kind === 'first_or_second' || (kind === 'main_phase' && act === 'pass_turn')) {
        await board.locator(`[data-ask] [data-action="${act}"]`).click();
    } else if (kind === 'mulligan') {
        await expect(board).toHaveAttribute('data-modal', 'mull', READ);
        await board.locator(`.cp-modal[data-modal="mull"] [data-action="${act}"]`).click();
    } else if (kind === 'main_phase') {
        await fromMenu(page, board, offer);
    } else if (kind === 'roll_in') {
        await board.locator(`[data-roll="${act}"]`).click();
        await board.locator(`[data-ask] [data-action="${act}"]`).click();
    } else if (kind === 'steal') {
        await board.locator(`[data-steal="${act}"]`).click();
        await board.locator(`[data-ask] [data-action="${act}"]`).click();
    } else if (kind === 'choose_number') {
        await expect(board).toHaveAttribute('data-modal', 'react', READ);
        await adjust(board, act);
    } else {
        await expect(board).toHaveAttribute('data-modal', 'react', READ);
        await board.locator(`[data-trigger] [data-action="${act}"]`).click();
    }
}

/**
 * L'état suivant que la page laisse au joueur, servi après le rang `after` et peint : une demande au siège 0, ou la fin.
 *
 * @returns {Promise<object>} l'état servi
 */
export async function settled(page, id, board, after) {
    let now = null;
    await expect.poll(async () => {
        now = await served(page, id);

        return now.sequence > after && (now.projection.state.result !== null || now.projection.awaiting?.seat === 0);
    }, { message: `une demande au siège 0 ou la fin, après le rang ${after}`, ...TURN }).toBe(true);
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence), TURN);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);

    return now;
}
