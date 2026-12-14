/*
 * CHAQUE ACTION DU MENU PREND LA FORME D'UN BOUTON DE VOS GESTES (cyberpunk E9/5.4.1, ADR 0842). Ce que la 5.6.1 a
 * donné à « Call a Legend », toutes les actions de jeu du menu le prennent : le symbole du geste de VOS GESTES de leur
 * genre servi, le libellé servi, le prix servi à droite ; éteinte, la raison servie en sous-texte. « Info » garde sa
 * forme ; un genre sans geste (« Passer le tour », « Bloquer », …) aussi.
 *
 * Les points de test sont ceux des fiches de chaque action : `play-unit`, `sell`, `play-gear`, `call-legend`,
 * `attack-unit` de `cyberpunk-board`, `activate` de `cyberpunk-effects` ; à chacun le menu s'ouvre sur la carte que
 * l'offre désigne, l'entrée a son symbole (le SVG du bouton de VOS GESTES), son libellé et son prix servis, et le clic
 * ou `Entrée` envoie l'action servie. L'attaque éteinte (`main-phase` de `cyberpunk-turn`) et les genres sans geste
 * que le menu peint encore (`pass_turn`, `steal_gig`, `go_solo`) sont relevés sans rien envoyer. Les genres servis sous
 * une demande `react` ou une demande d'effet ne sont plus peints par aucun menu d'une page qui joue (E9/5.26) : ils se
 * répondent dans la fenêtre des déclenchements, sous laquelle aucun menu ne s'ouvre.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
const FOLDER = '5.4.1-captures';

/** Les gestes de VOS GESTES, par genre servi (`board-acts.js`, `ACTS`). */
const GESTURES = { play_unit: 'play', play_gear: 'play', play_program: 'play', play_legend: 'play',
    sell_for_turn: 'sell', call_legend: 'call', react_call_legend: 'call', attack: 'attack', activate: 'activate' };

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, slug, point) {
    const id = await openPoint(page, slug, point);
    const start = await served(page, id);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

/** L'élément du plateau que la clef servie nomme : une carte, une place (le dos d'une Legend, un Gig area), un Gig par
 * son dé ; sans clef, le bandeau du tour. */
function targetOf(board, key) {
    if (key === undefined) {
        return board.locator('[data-k="turnbar"]');
    }

    return board.locator(`.cp-card[data-id="${key}"], [data-place="${key}"], .cp-gig:has(.cp-die[data-die="${key}"])`)
        .first();
}

/** Le symbole du geste, tel que la section VOS GESTES le peint à côté (le dessin de son SVG). */
async function iconOf(page, gesture) {
    return page.locator(`.cp-act[data-side-act="${gesture}"] > svg`).first().evaluate((svg) => svg.innerHTML);
}

/** L'entrée de l'offre au menu ouvert : son symbole, son libellé et son prix servis. */
async function expectButton(page, offer) {
    const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(item).toBeVisible(READ);
    await expect(item).toHaveClass(/cp-menu__item--act/);
    await expect(item).not.toHaveAttribute('aria-disabled', /.*/);
    await expect(item.locator('> svg')).toHaveCount(1);
    const icon = await iconOf(page, GESTURES[offer.kind]);
    expect(icon).not.toBe('');
    expect(await item.locator('> svg').evaluate((svg) => svg.innerHTML)).toBe(icon);
    await expect(item.locator('.cp-menu__l')).toContainText(offer.label);
    const cost = item.locator('.cp-menu__cost');
    if (Number.isInteger(offer.cost)) {
        await expect(cost).toHaveText(`${offer.cost} €$`);
    } else if (Number.isInteger(offer.gain) && offer.gain > 0) {
        await expect(cost).toHaveText(`+${offer.gain} €$`);
    } else {
        await expect(cost).toHaveCount(0);
    }
    // « Info » garde sa forme : ni symbole, ni classe.
    await expect(page.locator('.cp-menu__item[data-act="#info"]:not(.cp-menu__item--act)'))
        .toHaveCount(await page.locator('.cp-menu__item[data-act="#info"]').count());

    return item;
}

/** Les actions des fiches : le point, le genre, et comment l'entrée est choisie. */
const ACTIONS = [
    { slug: 'cyberpunk-board', point: 'play-unit', kind: 'play_unit', via: 'click', shot: '01-play-unit' },
    { slug: 'cyberpunk-board', point: 'sell', kind: 'sell_for_turn', via: 'enter', shot: '02-sell' },
    { slug: 'cyberpunk-board', point: 'play-gear', kind: 'play_gear', via: 'click', shot: '03-play-gear' },
    { slug: 'cyberpunk-board', point: 'call-legend', kind: 'call_legend', via: 'enter', shot: '04-call-legend' },
    { slug: 'cyberpunk-board', point: 'attack-unit', kind: 'attack', via: 'click', shot: '05-attack' },
    { slug: 'cyberpunk-effects', point: 'activate', kind: 'activate', via: 'enter', shot: '06-activate' },
];

for (const action of ACTIONS) {
    test(`${action.point} : ${action.kind} au menu, son symbole, son libellé, son prix ; ${action.via} l’envoie`,
        async ({ page }) => {
            const { start, sent, board } = await open(page, action.slug, action.point);
            const projection = start.projection;
            expect(projection.awaiting).toMatchObject({ seat: 0 });
            const offer = projection.legalActions.find((one) => one.kind === action.kind);
            expect(offer, `${action.kind} servi au point ${action.point}`).toBeTruthy();
            const target = targetOf(board, offer.designates[0]);
            await expect(target).toBeVisible(READ);
            if (action.via === 'enter') {
                await target.focus();
                await page.keyboard.press('Enter');
            } else {
                await target.click({ button: 'right' });
            }
            const item = await expectButton(page, offer);
            await capture(page, FOLDER, action.shot);
            expect(sent).toEqual([]);
            if (action.via === 'enter') {
                await item.focus();
                await page.keyboard.press('Enter');
            } else {
                await item.click();
            }
            await expect.poll(() => sent.length, READ).toBe(1);
            expect(sent[0]).toEqual({ seq: start.sequence, actionId: offer.id });
            await expect(page.locator('.cp-menu')).toHaveCount(0);
        });
}

test('main-phase : l’attaque éteinte porte le symbole de l’attaque, grisé, et la raison servie ; rien ne part',
    async ({ page }) => {
        const { start, sent, board } = await open(page, 'cyberpunk-turn', 'main-phase');
        const body = start.projection.board.seats[0].bodies.find((one) => one.id === 's0-m01');
        expect(body.cannotAttack).toBe('2.6');
        const reason = body.cannotAttackReason.text;
        expect(reason).toBe('ne peut pas attaquer · Corpo Security');
        await board.locator('.cp-card[data-id="s0-m01"]').click({ button: 'right' });
        const barred = page.locator('.cp-menu__item[data-act="#cannot-attack"]');
        await expect(barred).toHaveAttribute('aria-disabled', 'true');
        await expect(barred).toHaveClass(/cp-menu__item--act/);
        await expect(barred.locator('> svg')).toHaveCount(1);
        await expect(barred.locator('.cp-menu__l small')).toHaveText(reason);
        await expect(barred.locator('.cp-menu__cost')).toHaveCount(0);
        const info = page.locator('.cp-menu__item[data-act="#info"]');
        await expect(info).not.toHaveClass(/cp-menu__item--act/);
        await expect(info.locator('svg')).toHaveCount(0);
        await capture(page, FOLDER, '07-attaque-eteinte-et-info');
        await barred.click({ force: true });
        await barred.focus();
        await page.keyboard.press('Enter');
        await expect(page.locator('.cp-menu')).toHaveCount(1);
        expect(sent).toEqual([]);
    });

/** Des genres que le menu sert sans geste de VOS GESTES : relevés, leur forme inchangée (5.4). */
const UNGESTURED = [
    { slug: 'cyberpunk-board', point: 'pass', kind: 'pass_turn', shot: '08-passer-le-tour' },
    { slug: 'cyberpunk-turn', point: 'steal', kind: 'steal_gig', shot: '11-voler' },
    { slug: 'cyberpunk-effects', point: 'go-solo', kind: 'go_solo', shot: '12-go-solo' },
];

for (const one of UNGESTURED) {
    test(`${one.point} : ${one.kind} n’a pas de geste, son entrée garde la forme de la 5.4`, async ({ page }) => {
        const { start, sent, board } = await open(page, one.slug, one.point);
        const offer = start.projection.legalActions.find((served) => served.kind === one.kind);
        expect(offer, `${one.kind} servi au point ${one.point}`).toBeTruthy();
        expect(GESTURES[one.kind]).toBeUndefined();
        await targetOf(board, offer.designates[0]).click({ button: 'right' });
        const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
        await expect(item).toBeVisible(READ);
        await expect(item).not.toHaveClass(/cp-menu__item--act/);
        await expect(item.locator('svg')).toHaveCount(0);
        // E9/5.4.2 (ADR 0844) : la place du symbole est réservée, vide.
        await expect(item.locator('> .cp-menu__slot')).toHaveCount(1);
        await expect(item.locator('.cp-menu__l')).toContainText(offer.label);
        await capture(page, FOLDER, one.shot);
        await page.keyboard.press('Escape');
        await expect(page.locator('.cp-menu')).toHaveCount(0);
        expect(sent).toEqual([]);
    });
}

/*
 * LES ENTRÉES DU MENU SANS SYMBOLE RÉSERVENT SA PLACE (cyberpunk E9/5.4.2, ADR 0844). Une entrée sans geste — « Go Solo »,
 * « Info » — garde à gauche un emplacement vide de la largeur du symbole : le bord gauche des libellés d'un même menu,
 * mesuré (`getBoundingClientRect`), est le même pour toutes ses entrées, et le menu élargi reste dans la fenêtre.
 * Points de test : `go-solo` de `cyberpunk-effects` (« Go Solo » au-dessus de « Équiper », la capture `12-go-solo` de la
 * 5.4.1 refaite) et le menu d'une carte de la main (`play-unit` de `cyberpunk-board`, « Jouer sur le field » et « Info »).
 */
const ALIGNED = [
    { slug: 'cyberpunk-effects', point: 'go-solo', kind: 'go_solo', shot: '01-go-solo' },
    { slug: 'cyberpunk-board', point: 'play-unit', kind: 'play_unit', shot: '02-main' },
];

for (const one of ALIGNED) {
    test(`${one.point} : les libellés du menu ont le même bord gauche, symbole ou non`, async ({ page }) => {
        const { start, sent, board } = await open(page, one.slug, one.point);
        const offer = start.projection.legalActions.find((served) => served.kind === one.kind);
        expect(offer, `${one.kind} servi au point ${one.point}`).toBeTruthy();
        await targetOf(board, offer.designates[0]).click({ button: 'right' });
        const menu = page.locator('.cp-menu');
        await expect(menu.locator(`.cp-menu__item[data-act="${offer.id}"]`)).toBeVisible(READ);
        const items = menu.locator('.cp-menu__item');
        await expect(items.locator('> svg, > .cp-menu__slot')).toHaveCount(await items.count());
        // L'entrée « Info » et au moins une entrée avec symbole : le menu mêle les deux formes.
        await expect(menu.locator('.cp-menu__item--slot[data-act="#info"]')).toHaveCount(1);
        expect(await menu.locator('.cp-menu__item--act').count()).toBeGreaterThan(0);
        const lefts = await menu.locator('.cp-menu__l').evaluateAll(
            (labels) => labels.map((label) => Math.round(label.getBoundingClientRect().left * 10) / 10));
        expect(lefts.length).toBe(await items.count());
        expect(new Set(lefts).size, `bords gauches : ${lefts.join(', ')}`).toBe(1);
        const box = await menu.evaluate((el) => {
            const r = el.getBoundingClientRect();

            return { left: r.left, right: r.right, top: r.top, bottom: r.bottom,
                width: window.innerWidth, height: window.innerHeight };
        });
        expect(box.left).toBeGreaterThanOrEqual(0);
        expect(box.top).toBeGreaterThanOrEqual(0);
        expect(box.right).toBeLessThanOrEqual(box.width);
        expect(box.bottom).toBeLessThanOrEqual(box.height);
        await capture(page, '5.4.2-captures', one.shot);
        await page.keyboard.press('Escape');
        await expect(page.locator('.cp-menu')).toHaveCount(0);
        expect(sent).toEqual([]);
    });
}
