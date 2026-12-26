/*
 * LES COURBES DE VALUES D'UNE CAMPAGNE (cyberpunk E16/5.1) : deux petites campagnes jouées, puis leurs courbes lues sur
 * la page de l'une et côte à côte. Ce que le navigateur montre est comparé à ce que l'API sert.
 *
 * Les deux campagnes sont créées par l'API, le formulaire ayant son propre parcours (`simulations-cyberpunk.spec.js`) ;
 * elles demandent le même consommateur, que `make js-e2e` démarre. 32 et 16 parties. Les deux états qu'une base déjà remplie ne montre
 * plus — aucun pool, values non comptées — sont des réponses interceptées.
 *
 * `CP_CAPTURES=1` dans le conteneur `node` écrit en plus les captures sous `var/`, jamais dans un dossier suivi :
 * `make e2e-campaign-worker`, puis
 * `make js-e2e-cyberpunk E2E_CYBERPUNK_FILES=simulations-cyberpunk-values WORKERS=1 CP_CAPTURES=1`.
 */

import { expect, test } from '@playwright/test';

const CAMPAIGNS = '/api/cyberpunk_tcg/simulation-campaigns';
const VALUES = '/api/cyberpunk/simulation-campaigns';
const VARIANTS = ['keep', 'mulligan'].flatMap((deckHand) => ['keep', 'mulligan'].flatMap((opponentHand) => (
    ['deck', 'opponent'].map((first) => ({ deckHand, opponentHand, first })))));

let ids = [];
let game = '';
/** Neuf à chaque passage : une base déjà remplie ajouterait ses campagnes à celui-ci. */
const scenario = `e2e ${Date.now()}`;

/** Une campagne créée, lancée, attendue ; son numéro. */
async function played(page, deck, lists, seed, scenario = null) {
    const created = await page.request.post(CAMPAIGNS, { data: {
        configuration: {
            format: '1.0', deck, opponents: { lists }, behaviours: { deck: 'baseline', opponent: 'baseline' }, seeds: 2,
            variants: VARIANTS, synthesis: ['values'], threads: 1,
        },
        seed,
        scenario,
    } });
    expect(created.status(), await created.text()).toBe(201);
    const { id } = (await created.json()).data;
    expect((await page.request.post(`${CAMPAIGNS}/${id}/launch`)).status()).toBe(202);
    await expect.poll(async () => (await (await page.request.get(`${CAMPAIGNS}/${id}`)).json()).data.status, {
        message: '`make e2e-campaign-worker` tourne-t-il ?', timeout: 60_000,
    }).toBe('finished');

    return id;
}

async function served(page, id, level) {
    return (await (await page.request.get(`${VALUES}/${id}/values?level=${level}`)).json()).data.reading;
}

const section = (page) => page.locator('[data-values]');
const curve = (page, key) => section(page).locator(`[data-curve="${key}"]`);
const drawnPoints = (page, key, rank) => curve(page, key).locator(`[data-point^="${rank}/"]`);
const open = (page, id) => page.goto(`${game}/simulations/${id}`);

async function capture(page, name) {
    if (process.env.CP_CAPTURES) {
        // La barre collante et celle du profileur passeraient devant la section, plus haute que la fenêtre.
        await page.addStyleTag({ content: '.navbar, .sf-toolbar { display: none !important; }' });
        await section(page).screenshot({ path: `/app/var/e2e-values/${name}.png` });
    }
}

test.describe.configure({ mode: 'serial' });

test.beforeAll(async ({ browser }, { project }) => {
    test.setTimeout(150_000);
    const page = await browser.newPage(project.use);
    await page.goto('/games');
    game = String(await page.locator('a[href^="/games/"]', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href'));
    ids = [
        await played(page, 'yyr_river', ['hanako_control_bbg', 'gig_control_ggy'], 11),
        await played(page, 'hanako_control_bbg', ['yyr_river'], 12, scenario),
    ];
    await page.close();
});

test.afterEach(async ({ page }) => { await page.goto('/sessions?game=0'); });

test('la courbe agrégée d\'abord, les values nommées ensuite, l\'adversaire à côté', async ({ page }) => {
    const faults = [];
    const asked = [];
    page.on('pageerror', (error) => faults.push(String(error)));
    page.on('request', (request) => asked.push(request.url()));
    await open(page, ids[0]);
    await expect(curve(page, 'aggregated').locator('svg.rb-cp-lines')).toBeVisible();
    const reading = await served(page, ids[0], 'all');
    const { deck, opponent } = reading.levels.all;

    // L'ordre, et ce dont le pool est fait.
    const keys = await section(page).locator('[data-curve]').evaluateAll((all) => all.map(({ dataset }) => dataset.curve));
    expect(keys).toEqual([
        'aggregated', 'value_resource', 'value_card', 'value_power', 'value_gig', 'value_gig_share', 'value_gig_victory',
        'handSize', 'gigsInPlay',
    ]);
    expect(reading.pool).toMatchObject({ kind: 'deck_and_opponents', members: 3, campaigns: 1 });
    await expect(section(page).locator('[data-pool="3"]')).toContainText('This campaign is its own scenario');
    await expect(section(page).locator('[data-pool="3"]')).toContainText('2 opponents');

    // Un point par tour servi, aux deux sièges ; un pourcentage absent n'en a pas.
    for (const [rank, seat] of [deck, opponent].entries()) {
        await expect(drawnPoints(page, 'aggregated', rank))
            .toHaveCount(seat.aggregated.filter(({ percent }) => percent !== null).length);
    }

    // Un tour lu au clavier, puis dans la table : les nombres servis, avec leurs parties.
    const chart = curve(page, 'aggregated').locator('[data-chart]');
    await chart.focus();
    for (let turn = 0; turn < 4; turn += 1) {
        await chart.press('ArrowRight');
    }
    const point = deck.aggregated[3];
    await expect(chart.locator('[data-readout]')).toContainText(`Turn ${point.turn}`);
    await expect(chart.locator('[data-readout]')).toContainText(`${point.percent.mean.toFixed(1)}%`);
    await expect(chart.locator('[data-readout]')).toContainText(`${point.games} games`);
    await curve(page, 'aggregated').locator('summary').click();
    await expect(curve(page, 'aggregated').locator('tbody tr').nth(3)).toContainText(`${point.percent.mean.toFixed(1)}% ± `);

    // La Power : son relevé brut à côté du pourcentage, et la référence sous l'axe.
    await expect(curve(page, 'value_power').locator('[data-chart]')).toHaveCount(2);
    await expect(curve(page, 'value_power')).toContainText('100%, first');

    // Un seul niveau demandé ; aucun nom de comportement, hors des noms de decks que la phrase du pool cite (« … Control … »).
    expect(asked.filter((url) => url.includes('/values?'))).toHaveLength(1);
    const said = await section(page).evaluate((host) => {
        const copy = host.cloneNode(true);
        copy.querySelector('[data-pool]').remove();
        return copy.textContent;
    });
    expect(said).not.toMatch(/aggro|midrange|\blate\b|\bcontrol\b/i);
    await capture(page, 'campaign');
    expect(faults).toEqual([]);
});

test('un niveau se demande quand on le choisit, une seule fois', async ({ page }) => {
    const levels = [];
    page.on('request', (request) => {
        if (request.url().includes('/values?')) {
            levels.push(new URL(request.url()).searchParams.get('level'));
        }
    });
    await open(page, ids[0]);
    await expect(section(page).locator('[data-curve="aggregated"]')).toBeVisible();
    await page.locator('#values-level').selectOption('byOpponent');
    await expect(page.locator('#values-view option')).toHaveText([/^Against bbg — 16 games$/, /^Against ggy — 16 games$/]);
    await page.locator('#values-view').selectOption('ggy');
    const ggy = (await served(page, ids[0], 'byOpponent')).levels.byOpponent.find(({ signature }) => signature === 'ggy');
    await curve(page, 'value_card').locator('summary').click();
    await expect(curve(page, 'value_card').locator('tbody tr').first())
        .toContainText(ggy.deck.values.find(({ value }) => value === 'value_card').points[0].raw.mean.toFixed(2));

    await page.locator('#values-level').selectOption('byPosition');
    await expect(page.locator('#values-view option')).toHaveText([/^Played first/, /^Played second/]);
    await page.locator('#values-level').selectOption('byVariant');
    await expect(page.locator('#values-view option')).toHaveCount(8);
    await page.locator('#values-level').selectOption('all');
    await expect(page.locator('#values-view')).toHaveCount(0);
    expect(levels).toEqual(['all', 'byOpponent', 'byPosition', 'byVariant']);
});

test('sans pool, la Power reste brute et l\'agrégée est absente ; un trou n\'est pas un zéro', async ({ page }) => {
    const reading = await served(page, ids[0], 'all');
    const alone = structuredClone(reading);
    alone.pool = { ...alone.pool, members: 0, campaigns: 0, sharedSignatures: ['rrg'] };
    for (const seat of [alone.levels.all.deck, alone.levels.all.opponent]) {
        seat.aggregated.forEach((point) => { point.percent = null; });
        seat.values.find(({ value }) => value === 'value_power').points.forEach((point) => { point.percent = null; });
        seat.values.find(({ value }) => value === 'value_card').points[2].percent = null;
    }
    let answer = alone;
    await page.route('**/values?level=*', (route) => route.fulfill({ json: { success: true, data: {
        campaign: {}, level: 'all', reading: answer,
        scenario: { name: null, decks: ['yyr_river', 'ola_rrg', 'ola_rrg_jackie'], withoutSynthesis: 0 },
    } } }));
    await open(page, ids[0]);
    await expect(section(page).locator('[data-pool="0"]')).toContainText('share the signature rrg');
    await expect(curve(page, 'aggregated').locator('[data-absent]')).toBeVisible();
    await expect(curve(page, 'aggregated').locator('svg')).toHaveCount(0);
    await expect(curve(page, 'value_power').locator('[data-chart]')).toHaveCount(1);
    await expect(curve(page, 'value_power')).toContainText('No percentage');
    await expect(curve(page, 'value_card').locator('[data-point="0/3"]')).toHaveCount(0);
    await expect(curve(page, 'value_card').locator('[data-line="0"]')).toHaveCount(2);

    answer = null;
    await page.reload();
    await expect(section(page).locator('[data-no-values]')).toContainText('did not count its values');
    await expect(section(page).locator('[data-curve]')).toHaveCount(0);
});

test('une campagne nommée dit son scénario', async ({ page }) => {
    await open(page, ids[1]);
    await expect(section(page).locator('[data-pool="2"]')).toContainText(`Scenario “${scenario}”`);
    await expect(section(page).locator('[data-pool="2"]')).toContainText('1 opponent');
});

test('deux campagnes montrent le même siège côte à côte', async ({ page }) => {
    await page.goto(`${game}/simulations/comparison?one=${ids[0]}&other=${ids[1]}`);
    const both = (await (await page.request.get(`${VALUES}/values?campaigns=${ids.join(',')}&level=all`)).json()).data;
    await expect(section(page).locator('[data-values-legend]')).toContainText(`#${ids[0]}#${ids[1]}`);
    for (const [rank, { reading }] of both.campaigns.entries()) {
        await expect(drawnPoints(page, 'aggregated', rank))
            .toHaveCount(reading.levels.all.deck.aggregated.filter(({ percent }) => percent !== null).length);
    }
    // Les deux campagnes n'ont pas les mêmes adversaires : celle qui n'en a pas le dit.
    await page.locator('#compared-values-level').selectOption('byOpponent');
    await expect(page.locator('#compared-values-view option')).toHaveCount(3);
    await expect(page.locator('#compared-values-view option').first()).toContainText(`#${ids[1]}: 0 games`);
    await page.locator('#compared-values-level').selectOption('all');
    await page.locator('#compared-values-seat').selectOption('opponent');
    await capture(page, 'comparison');
});

test('sur un téléphone, les courbes tiennent dans la page', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await open(page, ids[0]);
    await expect(curve(page, 'aggregated').locator('svg.rb-cp-lines')).toBeVisible();
    const outer = await section(page).boundingBox();
    for (const block of await section(page).locator('[data-curve]').all()) {
        const box = await block.boundingBox();
        expect(box.x + box.width).toBeLessThanOrEqual(outer.x + outer.width + 1);
    }
    await capture(page, 'phone');
});
