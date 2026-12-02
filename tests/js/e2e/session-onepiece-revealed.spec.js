/*
 * LA CARTE RÉVÉLÉE PART DE SA ZONE ET VA DU PANNEAU À LA MAIN (one-piece E6/4.13.1, ADR 0457 points 2 et 3) — un humain
 * (siège 0) contre un CPU, sur les listes réelles du dossier `Resources/Decks/`.
 *
 * Ce qui précède le rang se joue PAR LES ROUTES, avec la politique fixe de `session-onepiece-moved.spec.js` (jouer la
 * première carte offerte, attaquer le Leader adverse avec chaque attaquant offert une fois par tour, payer, refuser
 * chaque question), rejouée à l'identique à graine égale. Les rangs viennent d'une sonde non suivie qui a joué cette
 * politique sur les graines 1 à 6 de huit paires de listes (fiche 4.13.1, mesures) :
 *
 *   - le CPU CHERCHE : Barbe Noire contre Koala, graine 5, rang 54 — `OP17-080` révélée du deck du CPU, servie au
 *     joueur sous la place de main `s1-hand-02` dans le `reveal` ET dans le `move` caché qui suit ;
 *   - le JOUEUR CHERCHE : écrit si la sonde en trouve un (fiche 4.13.1, écarts) — sinon tenu par les tests unitaires
 *     (`session-onepiece-revealed.test.js`).
 *
 * Un observateur posé avant le chargement note ce que l'écran joue : le panneau « Revealed », chaque carte qui arrive
 * dans une main ou une zone pendant le pas (de face ou de dos), et chaque carte d'une main qui se retourne.
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, ADR 0492, 0508, `_fixture.js`) : il revient par retour
 * arrière au point de sa partie — la position où la conduite décrite plus haut ouvrait la page —, relevée sur la
 * partie à graine que ce fichier jouait (la provenance de chaque fixture nomme sa session et sa graine) ; la conduite
 * ne se rejoue plus, la page ouverte joue la suite, ses réponses du CPU déclarées.
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.13.1-captures';

const CPU_SEARCH = { fixture: 'onepiece-revealed-cpu-search' };

test.setTimeout(600_000);

function observe() {
    document.addEventListener('DOMContentLoaded', () => {
        const style = document.createElement('style');
        style.textContent = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
        document.head.appendChild(style);
    });
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            if (m.type === 'attributes') {
                const turned = target.classList.contains('is-facedown') && !/\bis-facedown\b/.test(m.oldValue ?? '');
                if (turned && target.classList.contains('op-card') && target.closest('[data-hand]')) {
                    note('facedown', target.dataset.id ?? null, target.closest('[data-hand]').dataset.hand);
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1 || !target) {
                    return;
                }
                if (node.classList.contains('op-side__head')) {
                    note('panel', node.querySelector('.op-side__hint')?.textContent ?? null);
                } else if (node.classList.contains('op-card') && node.classList.contains('op-anim-move')) {
                    // une carte qui ARRIVE pendant le pas : sa zone d'arrivée (le panneau : `null`), sa face
                    note('born', target.closest('[data-hand]')?.dataset.hand ?? target.closest('[data-zone]')?.dataset.zone
                        ?? null, node.classList.contains('is-facedown') ? null : node.dataset.card ?? null,
                    node.dataset.id ?? null);
                }
            });
        }
    }).observe(document, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'],
        attributeOldValue: true });
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function open(page, id, errors) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const played = (page) => page.evaluate(() => window.__played);
const state = async (page, id, sequence) => (await api(page, 'get',
    `/api/sessions/${id}/state${sequence ? `?sequence=${sequence}` : ''}`)).projection;

async function playRank(page, scenario, label, errors) {
    const { id, from } = await backTo(page, scenario.fixture, label);
    const rank = from + 1;
    const board = await open(page, id, errors);
    await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 120_000 })
        .toBeGreaterThanOrEqual(rank);
    const served = await state(page, id, rank);
    expect(served.step.partial ?? false, 'un rang servi en entier').toBe(false);

    return { id, board, rank, served };
}

async function settled(page, board, id) {
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.awaiting?.seat === 0 && Number(await board.getAttribute('data-sequence')) === served.sequence;
    }, { timeout: 120_000 }).toBe(true);
}

test('5.1.8 le CPU cherche : la carte révélée part de son deck, va du panneau à sa main et s’y retourne', async ({
    page,
}) => {
    const errors = [];
    const { id, board, served } = await playRank(page, CPU_SEARCH, 'cpu-search', errors);
    const shown = served.step.moves.find((one) => one.kind === 'reveal');
    const move = served.step.moves.find((one) => one.kind === 'move');
    // Le contrat servi (E5/4.20.1) : la zone de départ, et le MÊME nom de carte dans le `reveal` et le `move` caché.
    expect(shown.from).toEqual({ seat: 1, zone: 'deck' });
    expect([move.card, move.hidden, move.from.zone, move.to.zone]).toEqual([shown.cards[0].card, true, 'deck', 'hand']);
    const { card: name, number } = shown.cards[0];
    // La carte tenue au panneau « Revealed » : la capture part dès que le panneau est réécrit.
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'panel' && entry[1] === 'Revealed'),
        { timeout: 60_000, intervals: [20] }).toBe(true);
    await shot(page, 'op-revealed-cpu-panel');
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'facedown' && entry[1] === name),
        { timeout: 60_000, intervals: [50] }).toBe(true);
    await shot(page, 'op-revealed-cpu-search');
    const seen = await played(page);
    expect(seen.some((entry) => entry[0] === 'panel' && entry[1] === 'Revealed')).toBe(true);
    const born = seen.filter((entry) => entry[0] === 'born');
    // Née sur le deck, montrée au panneau (zone `null`), puis la MÊME carte, de face, entrée dans la main du CPU :
    // aucune carte née de dos depuis le deck, donc aucune pioche d'une carte rendue au deck.
    expect(born.filter((entry) => entry[3] === name).map((entry) => [entry[1], entry[2]]))
        .toEqual([[null, number], ['top', number]]);
    expect(born.some((entry) => entry[1] === 'top' && entry[2] === null), 'aucune pioche de dos').toBe(false);
    await settled(page, board, id);
    const posed = await state(page, id);
    await expect(board.locator('[data-handbar="top"]')).toContainText(String(posed.state.seats[1].zones.hand.length));
    await expect(board.locator(`[data-hand="top"] .op-card[data-card="${number}"]`)).toHaveCount(0);
    expect(errors).toEqual([]);
});
