/*
 * LA PARTIE D'EFFETS JOUÉE EN ENTIER (cyberpunk E9/5.41, clôture du palier C ; ADR 0825, 0828). La partie de test
 * `cyberpunk-effects` (fiche E8/4.9) se joue À L'ÉCRAN depuis son premier point nommé jusqu'à son dernier rang
 * enregistré : chaque réponse du siège 0 est celle que la partie enregistrée a consignée (`acts`), envoyée par le geste
 * que l'écran offre pour sa demande — le menu d'une carte ou d'une place (la cible que l'offre désigne), la Demande du
 * bas (« Terminer le tour »), le dé du roll in puis son bouton, le Gig du Steal puis son bouton, l'entrée de la fenêtre
 * des déclenchements, la fenêtre d'ajustement et ses « − » / « + ». Rien n'est envoyé hors de l'interface : le seul
 * appel du scénario au serveur est la LECTURE de `/api/sessions/{id}/state`, et le retour au point par `openPoint()`
 * avant l'ouverture de la page. Le tour du CPU et les pas imposés, c'est la page qui les avance.
 *
 * Après chaque réponse, l'état servi est comparé à ce que la partie attend : la réponse acceptée au rang servi
 * (`{seq, actionId}`, `200`), le rang suivant ; puis la demande suivante posée au siège 0 OFFRE la réponse enregistrée
 * suivante, peinte (`data-sequence`, `data-painted`). Le rang de chaque demande est celui de la partie enregistrée,
 * décalé du point de départ : à chaque point nommé, ses attentes (`expect`, les chemins pointés de la projection que
 * l'enregistreur affirme) et l'ÉTAT ENTIER enregistré (`record.points[].state`) sont comparés à l'état servi. À la fin,
 * le dernier rang enregistré (`record.provenance.lastRank`) est atteint et rien n'est plus en attente d'un CPU.
 *
 * Le départ est `choose-one` (rang 17, tour 1), le premier point nommé : la partie de fixture n'en nomme aucun avant, et
 * une copie de point est son rang 0 (`E2eFixtureLoader#charger`). Les cinq réponses d'avant (premier joueur, main
 * gardée, roll in, vente, appel de Muamar Reyes) ne sont pas jouées ici — la mise en place à l'écran est celle du
 * palier A (`session-cyberpunk-setup.spec.js`, sur `cyberpunk-setup`).
 *
 * `@long` dans le titre : `make js-e2e` l'exclut (`--grep-invert "@long"`), `make js-e2e-full` le joue.
 * `make js-e2e-cyberpunk`, qui prend les fichiers par motif sans filtre, le joue aussi.
 * Aucune attente sur l'horloge : chaque attente porte sur un état servi ou peint, sous une marge nommée.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

import { openPoint } from './_cyberpunk-fixture.js';

const SLUG = 'cyberpunk-effects';
const START = 'choose-one';
const FIXTURE = JSON.parse(readFileSync(new URL(`./fixtures/${SLUG}.json`, import.meta.url), 'utf8'));
/** La marge d'un geste à l'écran et de sa peinture (celle des scénarios du palier C). */
const READ = { timeout: 30_000 };
/** La marge d'une attente qui traverse le tour du CPU lu par la page — `TURN` de la fiche 5.17.1. */
const TURN = { timeout: 90_000 };

/** Les réponses du siège 0 dans l'ordre enregistré. */
const ACTS = FIXTURE.acts.filter(([seat]) => seat === 0).map(([, id]) => id);
/** Les points nommés, par rang enregistré. */
const POINTS = new Map(FIXTURE.points.map((one) => [one.rank, one]));
const RECORDED = new Map(FIXTURE.record.points.map((one) => [one.rank, one.state]));
const FIRST = POINTS.get(FIXTURE.points.find((one) => one.name === START).rank);
const LAST_RANK = FIXTURE.record.provenance.lastRank;

/** Un chemin pointé lu dans la projection, comme l'enregistreur l'affirme (`E2eFixtureRecorder::affirm`). */
function at(payload, path) {
    return path.split('.').reduce((value, key) => (value !== null && typeof value === 'object' && key in value
        ? value[key] : null), payload);
}

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/**
 * L'offre servie au siège 0 qui porte la réponse enregistrée `act`. Le moteur consigne une pièce par son identité ; une
 * pièce que le siège ne voit pas (une Legend face cachée, 5.7.4.1) lui est offerte sous son nom de place
 * (`call_legend:s0-legends-02`, `CyberpunkSeatMask#offre`), que le serveur relit vers la même identité. Le nom est lu
 * à la même position dans l'état masqué de la projection que l'identité dans l'état servi : rien n'est composé.
 */
function offerOf(now, act) {
    const [kind, args = ''] = act.split(':');
    const named = args.split(',').map((piece) => {
        for (const [s, seat] of now.state.seats.entries()) {
            for (const [zone, cards] of Object.entries(seat.zones)) {
                const at = Array.isArray(cards) ? cards.findIndex((card) => card?.id === piece) : -1;
                if (at >= 0) {
                    return now.projection.state?.seats?.[s]?.zones?.[zone]?.[at]?.id ?? piece;
                }
            }
        }

        return piece;
    }).join(',');
    const id = args === '' ? kind : `${kind}:${named}`;

    return now.projection.legalActions.find((one) => one.id === act || one.id === id) ?? null;
}

/**
 * La demande suivante au siège 0, qui offre `act`, servie après le rang `after` et peinte par la page.
 *
 * @returns {Promise<object>} l'état servi
 */
async function askedFor(page, id, board, act, after) {
    let now = null;
    await expect.poll(async () => {
        now = await served(page, id);
        const asked = now.projection.awaiting;

        return now.sequence > after && asked?.seat === 0 && offerOf(now, act) !== null;
    }, { message: `la demande qui offre ${act}, après le rang ${after}`, ...TURN }).toBe(true);
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence), TURN);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);

    return now;
}

/** Le menu de la cible que l'offre désigne d'abord : une carte par son identité, une place par son nom. */
async function fromMenu(page, board, offer) {
    const key = offer.designates[0];
    const target = board.locator(`.cp-card[data-id="${key}"], [data-place="${key}"]`).first();
    await target.click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(item).toHaveCount(1, READ);
    await item.click();
}

/** La fenêtre d'ajustement : « − » ou « + » jusqu'au nombre enregistré, puis « OK ». */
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

/** Le geste de l'écran qui envoie l'offre servie `offer` pour la demande servie. */
async function answer(page, board, projection, offer) {
    const kind = projection.awaiting.kind;
    const act = offer.id;
    if (kind === 'main_phase' && act === 'pass_turn') {
        await board.locator('[data-ask] [data-action="pass_turn"]').click();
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

/** Au rang d'un point nommé : ses attentes sur la projection, puis l'état entier enregistré. */
async function affirmPoint(page, id, now, rank, checked) {
    const point = POINTS.get(rank);
    if (!point) {
        return;
    }
    for (const [path, value] of Object.entries(point.expect)) {
        expect(at(now.projection, path), `${point.name} : ${path}`).toEqual(value);
    }
    expect(now.state, `${point.name} : l'état enregistré au rang ${rank}`).toEqual(RECORDED.get(rank));
    checked.push(point.name);
}

test('@long cyberpunk-effects : la partie d\'effets jouée à l\'écran de choose-one à son dernier rang', async ({ page }) => {
    test.setTimeout(1_800_000);
    const id = await openPoint(page, SLUG, START);
    const start = await served(page, id);
    const offset = start.sequence - FIRST.rank;
    const first = ACTS.findIndex((act) => offerOf(start, act) !== null);
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: FIRST.expect['awaiting.kind'] });
    expect(first, 'la réponse enregistrée au point de départ est offerte').toBeGreaterThanOrEqual(0);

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

    const checked = [];
    const kinds = {};
    const named = [];
    let after = start.sequence - 1;
    for (const act of ACTS.slice(first)) {
        const now = await askedFor(page, id, board, act, after);
        await affirmPoint(page, id, now, now.sequence - offset, checked);
        const kind = now.projection.awaiting.kind;
        kinds[kind] = (kinds[kind] ?? 0) + 1;

        const offer = offerOf(now, act);
        const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`),
            READ);
        await answer(page, board, now.projection, offer);
        const response = await answered;
        expect(response.status(), `${act} au rang ${now.sequence}`).toBe(200);
        expect(sent.at(-1)).toEqual({ seq: now.sequence, actionId: offer.id });
        if (offer.id !== act) {
            named.push(`${act} → ${offer.id}`);
        }
        await expect(page.locator('[data-refused]')).toBeHidden();
        const next = await served(page, id, now.sequence + 1);
        expect(next.sequence).toBe(now.sequence + 1);
        after = now.sequence;
    }

    // La fin enregistrée : le dernier rang atteint, la page arrêtée, rien en attente d'un CPU.
    await expect(board).toHaveAttribute('data-sequence', String(LAST_RANK + offset), TURN);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const end = await served(page, id);
    expect(end.sequence).toBe(LAST_RANK + offset);
    expect(end.projection.awaiting?.seat ?? 0).toBe(0);
    expect(sent).toHaveLength(ACTS.length - first);
    expect(checked).toEqual(FIXTURE.points.map((one) => one.name));
    console.log(`cyberpunk-effects : ${sent.length} réponses jouées à l'écran, par demande ${JSON.stringify(kinds)}`
        + `, par nom de place ${JSON.stringify(named)}`);
});
