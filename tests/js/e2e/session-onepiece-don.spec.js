/*
 * LES DON!! PAR EFFET, À L'ÉCRAN (one-piece E6/4.15) — un humain (siège 0) contre un CPU, sur les listes réelles du
 * dossier `Resources/Decks/`.
 *
 * Ce qui précède le rang se joue PAR LES ROUTES, par la politique de la 4.14 (`accept` : jouer la première carte
 * offerte, activer chaque effet offert une fois par tour, attaquer le Leader adverse, payer, accepter chaque effet),
 * rejouée à l'identique à graine égale ; la page ouverte au rang d'avant joue elle-même le rang nommé. Les rangs
 * viennent d'une sonde non suivie (fiche 4.15, mesures) :
 *
 *   - 5.3.1, une DON!! AJOUTÉE REDRESSÉE par un effet du joueur : Kaido contre Ace, graine 1, rang 21 ;
 *   - 5.3.1, une DON!! AJOUTÉE ÉPUISÉE par un effet du joueur : Kaido contre Ace, graine 1, rang 107 ;
 *   - 5.3.4, une DON!! épuisée DONNÉE à son Leader par un effet du joueur : Robin contre Ace, graine 3, rang 27 ;
 *   - 5.3.3, un `DON!! −1` du CPU, la DON!! repartie DEPUIS SA CARTE : Ace contre Kaido, graine 2, rang 25, puis
 *     DEPUIS SA ZONE de Coût au premier rang qui la sert après lui — TROUVÉ par son contenu sur une première partie de
 *     même graine (la méthode de `session-onepiece-values.spec.js`) : le rang 72 figé jusqu'ici a cessé de la servir à
 *     la E5/4.24.1, le CPU refusant de payer pendant les cartes d'un coût (fiche E6/4.18.2).
 *
 * Un observateur posé avant le chargement note ce que l'écran joue sur les DON!! : chaque DON!! qui entre dans une
 * zone de Coût (`op-anim-move`), chaque DON!! qui la quitte (`op-anim-leave`), chaque DON!! qui se couche ou se
 * redresse, chaque languette posée sur une carte, avec la moitié du plateau et l'état de la DON!!. Puis le plateau
 * posé est comparé au rendu direct du même rang (`?sequence=`) : le bilan de la zone de Coût et le compte du deck DON!!.
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, ADR 0492, 0508, `_fixture.js`) : il revient par retour
 * arrière au point de sa partie — la position où la conduite décrite plus haut ouvrait la page —, relevée sur la
 * partie à graine que ce fichier jouait (la provenance de chaque fixture nomme sa session et sa graine) ; la conduite
 * ne se rejoue plus, la page ouverte joue la suite, ses réponses du CPU déclarées.
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.15-captures';

const ADD_ACTIVE = { fixture: 'onepiece-don-add-active' };
const ADD_RESTED = { fixture: 'onepiece-don-add-rested' };
const GIVE_RESTED = { fixture: 'onepiece-don-give-rested' };
const BACK = { fixture: 'onepiece-don-back',
    // Le `DON!! −1` du CPU depuis sa zone de Coût : un seul `don`, de ses DON!! actives au deck DON!!.
    zone: (projection) => !(projection.step?.partial ?? false)
        && dons(projection).length === 1 && dons(projection).every((one) => one.from === 'active'
            && one.to === 'don_deck' && one.seat === 1) };

test.setTimeout(600_000);

function observe() {
    if (window.__observing) {
        return;
    }
    window.__observing = true;
    document.addEventListener('DOMContentLoaded', () => {
        const style = document.createElement('style');
        style.textContent = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
        document.head.appendChild(style);
    });
    window.__played = [];
    // Une mutation de classe peut en porter deux (`play()` retire puis remet la classe) : un genre par DON!! au plus.
    const seen = new WeakMap();
    const once = (node, kind) => {
        const kinds = seen.get(node) ?? new Set();
        seen.set(node, kinds);
        if (kinds.has(kind)) {
            return false;
        }
        kinds.add(kind);

        return true;
    };
    // Chaque entrée porte le rang POSÉ quand elle est jouée : celui d'avant le rang qui l'anime.
    const note = (...entry) => window.__played.push([...entry,
        Number(document.querySelector('[data-op-board]')?.dataset.sequence ?? -1)]);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const node = m.target;
            if (m.type !== 'attributes' || node.nodeType !== 1 || (m.oldValue ?? '') === node.className) {
                continue;
            }
            const half = node.closest('[data-half]')?.dataset.half ?? null;
            const had = (cls) => (m.oldValue ?? '').split(/\s+/).includes(cls);
            const has = (cls) => node.classList.contains(cls);
            if (node.matches('.op-don__card') && has('op-anim-move') && !had('op-anim-move')
                && once(node, 'enter')) {
                note('enter', half, has('is-rested'));
            } else if (node.matches('.op-don__card') && has('op-anim-leave') && !had('op-anim-leave')
                && once(node, 'leave')) {
                note('leave', half, has('is-rested'));
            } else if (node.matches('.op-don__card') && had('is-rested') !== has('is-rested') && once(node, 'turn')) {
                note('turn', half, has('is-rested'));
            } else if (node.matches('.op-card__don') && has('op-anim-badge-in') && !had('op-anim-badge-in')
                && once(node, 'badge')) {
                note('badge', node.closest('.op-card')?.dataset.id ?? null, node.textContent);
            } else if (node.matches('.op-card__don') && has('op-anim-badge-out') && !had('op-anim-badge-out')
                && once(node, 'unbadge')) {
                note('unbadge', node.closest('.op-card')?.dataset.id ?? null);
            }
        }
    }).observe(document, { subtree: true, attributes: true, attributeFilter: ['class'], attributeOldValue: true });
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

/** La page ouverte, ses erreurs de console relevées — les images refusées exceptées (4.5). */
async function open(page, id, errors, sequence = null) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}${sequence ? `?sequence=${sequence}` : ''}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const state = async (page, id, sequence) => (await api(page, 'get',
    `/api/sessions/${id}/state${sequence ? `?sequence=${sequence}` : ''}`)).projection;
/** Ce que l'écran a joué en animant le rang `rank` (posé sur `rank - 1`), réduit aux genres `kinds`. */
const played = async (page, rank, kinds) => (await page.evaluate(() => window.__played))
    .filter((entry) => entry[entry.length - 1] === rank - 1 && kinds.includes(entry[0]))
    .map((entry) => entry.slice(0, -1));
const dons = (served) => (served.step?.moves ?? []).filter((one) => one.kind === 'don');
const halfOf = (seat) => (seat === 0 ? 'bottom' : 'top');

/** Le rang d'après le point de la partie de fixture, joué par la page : sa projection servie, puis le plateau posé. */
async function playRank(page, scenario, label, errors) {
    const { id, from } = await backTo(page, scenario.fixture, label);
    const rank = from + 1;
    const board = await open(page, id, errors);
    await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 120_000 })
        .toBeGreaterThanOrEqual(rank);

    return { id, board, rank, served: await state(page, id, rank) };
}

/** Le bilan de la zone de Coût d'une moitié et le compte du deck DON!!, tels que le plateau les montre. */
async function tally(board, half) {
    const cost = board.locator(`[data-half="${half}"] [data-zone="cost"]`);

    return {
        sum: (await cost.locator('.op-don__sum').textContent()).replace(/\s+/g, ' ').trim(),
        active: await cost.locator('.op-don__card:not(.is-rested)').count(),
        rested: await cost.locator('.op-don__card.is-rested').count(),
        deck: (await board.locator(`[data-half="${half}"] [data-zone="dond"] .op-zone__n`).innerText()).trim(),
    };
}

/**
 * Le plateau posé au rang `served` — ce que la page a joué jusqu'à lui (relu au rendu direct du même rang, la page
 * ouverte ayant pu avancer au-delà) — égal à ce que l'état sert de la moitié `half`.
 */
async function settled(page, id, served, half, errors) {
    const again = await open(page, id, errors, served.sequence);
    await expect(again).toHaveAttribute('data-sequence', String(served.sequence), { timeout: 60_000 });
    const shown = await tally(again, half);
    const mine = served.state.seats[half === 'bottom' ? 0 : 1].don;
    const count = (what) => mine.filter((one) => one.state === what).length;
    expect([shown.active, shown.rested, shown.deck]).toEqual([count('active'), count('rested'), String(count('deck'))]);
    expect(shown.sum).toContain(`${count('given')} given · ${count('deck')} in deck`);

    return again;
}

/** Le seul `don` du rang servi : sa route et son siège. */
function onlyDon(served, from, to, seat) {
    expect(served.step.partial ?? false).toBe(false);
    const moves = dons(served);
    expect(moves.map((one) => [one.from, one.to, one.seat])).toEqual([[from, to, seat]]);

    return moves[0];
}

test('5.3.1 une DON!! ajoutée redressée par un effet : du deck DON!! vers la zone, le deck descend, la ligne', async ({
    page,
}) => {
    const errors = [];
    const { id, board, rank, served } = await playRank(page, ADD_ACTIVE, 'add-active', errors);
    const move = onlyDon(served, 'don_deck', 'active', 0);
    await expect.poll(async () => played(page, rank, ['enter']), { timeout: 60_000, intervals: [50] })
        .toEqual([['enter', 'bottom', false]]);
    expect(move.count).toBe(1);
    await expect(board.locator('.op-log')).toContainText(`add ${move.count} DON!!`);
    await shot(page, 'op-don-add-active');
    await settled(page, id, served, 'bottom', errors);
    expect(errors).toEqual([]);
});

test('5.3.1 une DON!! ajoutée épuisée par un effet : couchée d’emblée, à la fin de la zone', async ({ page }) => {
    test.setTimeout(900_000);
    const errors = [];
    const { id, board, rank, served } = await playRank(page, ADD_RESTED, 'add-rested', errors);
    onlyDon(served, 'don_deck', 'rested', 0);
    await expect.poll(async () => played(page, rank, ['enter']), { timeout: 60_000, intervals: [50] })
        .toEqual([['enter', 'bottom', true]]);
    // Aucune DON!! ne se couche en route : elle entre couchée.
    expect(await played(page, rank, ['turn'])).toEqual([]);
    await expect(board.locator('.op-log')).toContainText('add 1 DON!!');
    await shot(page, 'op-don-add-rested');
    const again = await settled(page, id, served, 'bottom', errors);
    await expect(again.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card').last()).toHaveClass(/is-rested/);
    expect(errors).toEqual([]);
});

test('5.3.4 une DON!! épuisée donnée à son Leader : elle quitte les épuisées, la languette, la puissance servie',
    async ({ page }) => {
        const errors = [];
        const { id, board, rank, served } = await playRank(page, GIVE_RESTED, 'give-rested', errors);
        const move = onlyDon(served, 'rested', 'given', 0);
        await expect.poll(async () => played(page, rank, ['leave', 'badge']),
            { timeout: 60_000, intervals: [50] }).toEqual([['leave', 'bottom', true],
            ['badge', move.card, `DON!! ×${served.derived[move.card].don}`]]);
        await expect(board.locator('.op-log')).toContainText('rested DON!! to');
        await shot(page, 'op-don-give-rested');
        const again = await settled(page, id, served, 'bottom', errors);
        const holder = again.locator(`.op-card[data-id="${move.card}"]`).first();
        await expect(holder.locator('.op-card__don b')).toHaveText(`×${served.derived[move.card].don}`);
        await expect(holder.locator('.op-card__pow')).toHaveText(String(served.derived[move.card].power));
        expect(errors).toEqual([]);
    });

test('5.3.3 le `DON!! −1` du CPU : depuis sa carte (la languette s’efface), puis depuis sa zone, le deck DON!! monte',
    async ({ page }) => {
        test.setTimeout(1_200_000);
        const errors = [];
        const { id, rank, served } = await playRank(page, BACK, 'back', errors);
        const fromCard = onlyDon(served, 'given', 'don_deck', 1);
        const left = served.derived[fromCard.card]?.don ?? 0;
        // Plus aucune DON!! sur la carte : sa languette s'efface ; sinon elle descend au nombre servi.
        await expect.poll(async () => played(page, rank, ['unbadge', 'leave']),
            { timeout: 60_000, intervals: [50] }).toEqual(left > 0 ? [] : [['unbadge', fromCard.card]]);
        await expect.poll(async () => Number(await page.locator('[data-op-board]').getAttribute('data-sequence')),
            { timeout: 60_000 }).toBeGreaterThanOrEqual(rank);
        await shot(page, 'op-don-back-card');
        await settled(page, id, served, 'top', errors);
        // Le même `DON!! −1` plus tard, depuis la zone de Coût : le second point de la même partie de fixture, une
        // session à lui (ADR 0508) ; la page rouverte au rang d'avant le joue.
        await page.goto('about:blank');
        const { id: again, from } = await backTo(page, BACK.fixture, 'back-zone');
        const zone = from + 1;
        const board = await open(page, again, errors);
        await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 120_000 })
            .toBeGreaterThanOrEqual(zone);
        const later = await state(page, again, zone);
        expect(BACK.zone(later), 'le rang d’après le point est le `DON!! −1` depuis la zone de Coût').toBe(true);
        onlyDon(later, 'active', 'don_deck', 1);
        await expect.poll(async () => played(page, zone, ['leave', 'unbadge']),
            { timeout: 60_000, intervals: [50] }).toEqual([['leave', halfOf(1), false]]);
        await shot(page, 'op-don-back-zone');
        await settled(page, again, later, 'top', errors);
        expect(errors).toEqual([]);
    });
