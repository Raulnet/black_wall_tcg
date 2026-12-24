/*
 * LA PARTIE JOUÉE EN ENTIER (cyberpunk E9/5.18, clôture du palier B ; ADR 0665, 0725, 0869). La seule partie Cyberpunk
 * qui ne part d'aucun point : elle naît sur l'écran de création (`/games/{id}/sessions/new`), humain contre le CPU
 * `baseline`, et se joue À L'ÉCRAN jusqu'à l'écran de fin. Rien n'est envoyé hors de l'interface : le scénario ne fait
 * que LIRE `/api/sessions/{id}/state` ; chaque réponse du siège 0 part par le geste que l'écran offre pour sa demande,
 * le tour du CPU et les pas imposés sont avancés par la page.
 *
 * LA POLITIQUE DU JOUEUR est celle de `baseline`, écrite ici sur l'offre servie (`legalActions`) — déterministe, sans
 * score : premier joueur, main gardée ; au roll in le plus petit dé (puis le siège) ; à la Main Phase, dans cet ordre,
 * vendre, appeler une Legend, jouer une carte, activer, attaquer (un Gig area avant une Unit), passer, chaque genre
 * départagé par l'ordre des octets de ses désignations (l'index de la ligne pour une activation) ; à la React Step
 * « ne pas réagir » ; au Steal le premier Gig dans l'ordre des dés ; un effet facultatif appliqué ; le plus grand
 * nombre ; pour toute autre demande d'effet, la première offre servie.
 *
 * LES DECKS ET LA GRAINE (`Hanako Control BBG` contre `Relic Smasher YYY`, graine 16) donnent une partie courte : neuf
 * tours, gagnée par le siège 0 à sept Gigs quand les deux sièges jouent `baseline`. C'était la plus courte des 81
 * parties de `cyberpunk:game:measure` avant que l'ordre des listes change leurs graines (cyberpunk E12/5.0) ; elle n'en
 * est plus une. La partie à l'écran est la même, le siège 0 décidant comme `baseline`.
 *
 * `@long` dans le titre : `make js-e2e` l'exclut, `make js-e2e-full` et `make js-e2e-cyberpunk` le jouent (ADR 0869).
 * Aucune attente sur l'horloge : chaque attente porte sur un état servi ou peint (`data-sequence`, `data-painted`,
 * `data-modal`), sous une marge nommée ; un clic n'est donné qu'à l'état peint (ADR 0868). Les captures du palier pour
 * Raulnet, sur demande (`CP_CAPTURES=1`) : la création, un tour, une demande d'effet, l'écran de fin.
 *
 * LE DÉLAI D'UN PAS À L'ÉCRAN (E12/5.1) : la page note, pour chaque `POST /advance`, le temps jusqu'à la réponse et jusqu'au
 * rang peint (`data-sequence`) ; la ligne finale en imprime les médianes et les neuvièmes déciles par tranche de rangs.
 * Aucun seuil : une mesure, jamais un verdict.
 */

import { expect, test } from '@playwright/test';

import { capture } from './_cyberpunk-fixture.js';
import { TAG } from './_game.js';

const GAME = 'Cyberpunk TCG';
const MINE = 'Hanako Control BBG';
const THEIRS = 'Relic Smasher YYY';
const SEED = '16';
const FOLDER = '5.18-captures';
/** La marge d'un geste à l'écran et de sa peinture (celle des scénarios du palier C). */
const READ = { timeout: 30_000 };
/** La marge d'une attente qui traverse le tour du CPU lu par la page — `TURN` de la fiche 5.17.1. */
const TURN = { timeout: 90_000 };
/** Les demandes d'effet (`RequestKind::isEffect()`), répondues dans la fenêtre des déclenchements. */
const EFFECTS = ['optional_effect', 'choose_targets', 'choose_option', 'choose_number', 'order_effects',
    'order_replacements'];
/** L'ordre écrit de la Main Phase de `baseline` (`policy/sell_call_play_activate_attack_pass.rs`). */
const MAIN = { sell_for_turn: 1, call_legend: 2, play_unit: 3, play_gear: 3, play_program: 3, play_legend: 3,
    activate: 4, attack: 5, pass_turn: 7 };
const SIDES = { d4: 4, d6: 6, d8: 8, d10: 10, d12: 12, d20: 20 };

async function served(page, id) {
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
function choose(projection) {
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
async function answer(page, board, kind, offer) {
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
async function settled(page, id, board, after) {
    let now = null;
    await expect.poll(async () => {
        now = await served(page, id);

        return now.sequence > after && (now.projection.state.result !== null || now.projection.awaiting?.seat === 0);
    }, { message: `une demande au siège 0 ou la fin, après le rang ${after}`, ...TURN }).toBe(true);
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence), TURN);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);

    return now;
}

/** La création à l'écran : le jeu, « New game », les deux listes, la graine ; rend la session ouverte. */
async function create(page) {
    await page.goto('/games');
    const game = await page.locator('a[href^="/games/"]', { hasText: GAME }).first().getAttribute('href');
    await page.goto(String(game));
    await page.locator('main a', { hasText: 'New game' }).first().click();
    await expect(page).toHaveURL(/\/games\/\d+\/sessions\/new$/);
    await expect(page.locator('[data-seat="0"] [data-controller]')).toHaveValue('human');
    await expect(page.locator('[data-seat="1"] [data-controller]')).toHaveValue('cpu');
    await expect(page.locator('#behaviour-1')).toHaveValue('baseline');
    await page.locator('#deck-0').selectOption({ label: MINE });
    await page.locator('#deck-1').selectOption({ label: THEIRS });
    await page.locator('#name-0').fill(`${TAG}cyberpunk full game`);
    await page.locator('#seed').fill(SEED);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await capture(page, FOLDER, '01-creation');

    const [request] = await Promise.all([
        page.waitForRequest((sent) => sent.url().endsWith('/api/sessions') && sent.method() === 'POST'),
        page.locator('[data-submit]').click(),
    ]);
    expect(request.postDataJSON().seats.map((seat) => [seat.controller, seat.behaviour ?? null]))
        .toEqual([['human', null], ['cpu', 'baseline']]);
    expect(String(request.postDataJSON().seed)).toBe(SEED);
    await page.waitForURL(/\/sessions\/\d+$/);

    return Number(new URL(page.url()).pathname.split('/').pop());
}

/** Note dans la page (`window.cpSteps`) chaque pas demandé : son rang de départ, sa réponse lue, le rang d'après peint. */
function timeSteps() {
    window.cpSteps = [];
    const plain = window.fetch;
    let open = null;
    window.fetch = async (url, init) => {
        if (!String(url).endsWith('/advance')) {
            return plain(url, init);
        }
        const step = { seq: JSON.parse(init.body).seq, from: performance.now() };
        const response = await plain(url, init);
        await response.clone().text();
        step.served = performance.now() - step.from;
        open = step;

        return response;
    };
    new MutationObserver((changes) => {
        if (open && changes.some((one) => one.target.matches('[data-cyberpunk-board]'))) {
            window.cpSteps.push({ seq: open.seq, served: open.served, painted: performance.now() - open.from });
            open = null;
        }
    }).observe(document, { subtree: true, attributes: true, attributeFilter: ['data-sequence'] });
}

/** La médiane et le neuvième décile, en ms, par tranche de cent rangs. */
function delays(steps) {
    const at = (values, part) => Math.round([...values].sort((a, b) => a - b)[Math.floor((values.length - 1) * part)]);

    return Object.entries(Object.groupBy(steps, (one) => String(Math.floor(one.seq / 100) * 100)))
        .map(([rank, of]) => `${rank}+ (${of.length} pas) ` + ['served', 'painted'].map((what) => `${what} `
            + `${at(of.map((one) => one[what]), 0.5)}/${at(of.map((one) => one[what]), 0.9)}`).join(', ')).join(' ; ');
}

/** L'écran de fin : la bannière, son issue vue du siège 0, son vainqueur et sa cause servis, rien à répondre. */
async function expectEnd(board, result) {
    const end = board.locator('[data-end] .cp-end');
    await expect(end).toBeVisible(READ);
    await expect(end).toHaveAttribute('data-end', result.winner === 0 ? 'win' : 'loss');
    await expect(end).toHaveAttribute('data-winner', String(result.winner));
    await expect(end).toHaveAttribute('data-cause', result.cause);
    await expect(board.locator('[data-ask] [data-action], [data-roll], [data-ask-kind]')).toHaveCount(0);
    await expect(board.locator('[data-end-back]')).toBeVisible();
}

test('@long la partie jouée en entier : de l\'écran de création à l\'écran de fin, humain contre baseline', async ({ page }) => {
    test.setTimeout(1_800_000);
    const errors = [];
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.addInitScript(timeSteps);
    try {
        const id = await create(page);
        const sent = [];
        page.on('request', (request) => {
            if (request.url().includes(`/api/sessions/${id}/action`)) {
                sent.push(request.postDataJSON());
            }
        });
        const board = page.locator('[data-cyberpunk-board]');
        await expect(board).toHaveAttribute('data-painted', 'true', READ);
        await expect(page.locator('[data-state-error]')).toBeHidden();
        await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

        const kinds = {};
        const shot = { turn: false, effect: false };
        let now = await settled(page, id, board, -1);
        while (now.projection.state.result === null) {
            const kind = now.projection.awaiting.kind;
            const offer = choose(now.projection);
            expect(offer, `une offre choisie pour ${kind} au rang ${now.sequence}`).not.toBeNull();
            const act = `${kind}:${offer.id.split(':')[0]}`;
            kinds[act] = (kinds[act] ?? 0) + 1;
            if (!shot.turn && kind === 'main_phase' && now.projection.turn >= 3) {
                shot.turn = true;
                await capture(page, FOLDER, '02-tour');
            }
            if (!shot.effect && EFFECTS.includes(kind)) {
                await expect(board).toHaveAttribute('data-modal', 'react', READ);
                shot.effect = true;
                await capture(page, FOLDER, '03-demande-effet');
            }

            const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`),
                READ);
            await answer(page, board, kind, offer);
            const response = await answered;
            expect(response.status(), `${offer.id} au rang ${now.sequence}`).toBe(200);
            expect(sent.at(-1)).toEqual({ seq: now.sequence, actionId: offer.id });
            await expect(page.locator('[data-refused]')).toBeHidden();
            now = await settled(page, id, board, now.sequence);
        }

        // La fin servie, peinte : l'écran de fin, la page arrêtée, la console sans erreur.
        const result = now.projection.state.result;
        expect(result.winner === 0 || result.winner === 1, `un vainqueur servi : ${JSON.stringify(result)}`).toBe(true);
        await expectEnd(board, result);
        await capture(page, FOLDER, '04-fin');
        expect(errors, 'la console de la page').toEqual([]);
        console.log(`partie entière ${MINE} contre ${THEIRS}, graine ${SEED} : ${sent.length} gestes, tour `
            + `${now.projection.turn}, rang ${now.sequence}, fin ${JSON.stringify(result)}, par demande `
            + `${JSON.stringify(kinds)}`);
        console.log(`délai d'un pas, médiane/9e décile en ms : ${delays(await page.evaluate(() => window.cpSteps))}`);
    } finally {
        await page.goto('/sessions?game=0');
    }
});
