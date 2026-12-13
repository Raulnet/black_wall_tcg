/*
 * LA PAGE DE PARTIE CYBERPUNK, OUVERTE SUR CHAQUE POINT DES PARTIES DE FIXTURE (cyberpunk E9/3.1, ADR 0708, 0665).
 *
 * La page PEINT et n'envoie rien : chaque scénario revient au point de sa copie (`_cyberpunk-fixture.js`), ouvre
 * `/sessions/{id}` au compte `player` (le siège 0, humain) et compare ce que l'écran dessine à ce que `/state` sert au
 * même rang — la PROJECTION de ce siège : le tour, la phase allumée, le siège actif, les comptes de chaque zone, les
 * corps du field, les dés des deux Gig areas et du Fixer area, le Street Cred. La main adverse n'est JAMAIS dans le
 * DOM : un éventail de dos sans attribut, autant que le compte servi, et aucune identité de carte de la main adverse
 * (relue dans l'état brut que le Core sert à côté, ADR 0012 — le seul usage de `data.state` du parcours, pour
 * prouver que la page ne le peint pas).
 *
 * La page s'ouvre AU RANG du point (`?sequence=N`, E9/5.2) : une page ouverte à un rang est une lecture, le lecteur de
 * pas n'y avance rien — sans quoi un point sans demande au siège 0 (`first-turn`, `end-of-turn`, `overtime-begins`)
 * serait peint au rang où la partie s'arrête, pas au sien.
 *
 * Une capture par point (`CP_CAPTURES=1`), déposée dans `docs/tasks/cyberpunk/E9-plateau/3.1-captures/`, pour être comparée à l'épreuve
 * `cp-board-kit.html`. Les images des cartes ne sont pas en base d'e2e (le corpus s'importe sans elles) : les cartes
 * se dessinent en fiche de repli de l'épreuve.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const POINTS = [
    ['cyberpunk-setup', 'first-or-second'], ['cyberpunk-setup', 'mulligan'], ['cyberpunk-setup', 'first-turn'],
    ['cyberpunk-turn', 'roll-in'], ['cyberpunk-turn', 'end-of-turn'], ['cyberpunk-turn', 'main-phase'],
    ['cyberpunk-turn', 'steal'], ['cyberpunk-turn', 'react'], ['cyberpunk-turn', 'seven-gigs'],
    ['cyberpunk-turn', 'game-over'], ['cyberpunk-overtime', 'overtime-begins'],
    ['cyberpunk-overtime', 'overtime-steal'], ['cyberpunk-overtime', 'overtime-won'],
];

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

for (const [slug, point] of POINTS) {
    test(`${slug} · ${point} : la page peint la projection du siège, jamais la main adverse`, async ({ page }) => {
        const id = await openPoint(page, slug, point);
        const data = await served(page, id);
        const { projection } = data;
        expect(projection.viewer, 'le compte player tient le siège 0').toBe(0);
        expect(projection.masked).toBe(true);

        const advanced = [];
        page.on('request', (request) => {
            if (request.url().includes('/advance')) {
                advanced.push(request.url());
            }
        });
        await page.goto(`/sessions/${id}?sequence=${data.sequence}`);
        const board = page.locator('[data-cyberpunk-board]');
        await expect(board).toHaveAttribute('data-painted', 'true');
        await expect(page.locator('[data-state-error]')).toBeHidden();

        // La barre du tour : la phase servie allumée, et elle seule.
        const lit = board.locator('.cp-phase.is-lit');
        if (projection.phase) {
            await expect(lit).toHaveCount(1);
            await expect(lit).toHaveAttribute('data-phase', projection.phase);
        } else {
            await expect(lit).toHaveCount(0);
        }
        if (projection.turn > 0) {
            await expect(board.locator('.cp-turnbar__n')).toHaveText(`TOUR ${projection.turn}`);
        }
        if (projection.awaiting) {
            await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', projection.awaiting.kind);
        }

        for (const [side, seat] of [['p1', 0], ['p2', 1]]) {
            const counts = projection.board.seats[seat].counts;
            const zones = projection.state.seats[seat].zones;
            await expect(board.locator(`[data-k="${side}-deck"] .cp-count`)).toHaveText(String(counts.deck));
            await expect(board.locator(`[data-k="${side}-trash"] .cp-count`)).toHaveText(String(counts.trash));
            await expect(board.locator(`[data-k="${side}-eddies"] .cp-eddies__stack > .cp-spot`))
                .toHaveCount(counts.eddies);
            await expect(board.locator(`[data-k="${side}-legends"] .cp-legend-slot`)).toHaveCount(counts.legends);
            await expect(board.locator(`[data-k="${side}-fixer"] .cp-die:not(.is-gone)`)).toHaveCount(zones.fixer.length);
            await expect(board.locator(`[data-k="${side}-gigs"] .cp-gig`)).toHaveCount(zones.gig.length);
            await expect(board.locator(`[data-removed="${side}"]`)).toHaveAttribute('aria-label',
                new RegExp(`\\(${counts.removed}\\)`));
            for (const body of projection.board.seats[seat].bodies) {
                const spot = board.locator(`[data-k="${side}-${body.zone}"] .cp-spot`, {
                    has: page.locator(`.cp-card[data-id="${body.id}"]:not([data-gear])`),
                });
                await expect(spot).toHaveCount(1);
                await expect(spot).toHaveClass(body.state === 'spent' ? /is-spent/ : /^cp-spot$/);
                await expect(spot.locator('.cp-mark--lag')).toHaveCount(body.lag ? 1 : 0);
            }
        }
        await expect(board.locator('.cp-hand > .cp-hcard > .cp-card'))
            .toHaveCount(projection.board.seats[0].counts.hand);

        // La main adverse : des dos sans rien dessus, autant que le compte servi ; aucune de ses identités dans le DOM.
        const theirs = projection.board.seats[1].counts.hand;
        await expect(board.locator('.cp-hand-top > .cp-back')).toHaveCount(theirs);
        await expect(board.locator('.cp-hand-top [data-id], .cp-hand-top [data-card]')).toHaveCount(0);
        const hidden = data.state.seats[1].zones.hand.map((card) => card.id);
        const painted = await page.locator('[data-id]').evaluateAll((nodes) => nodes.map((n) => n.dataset.id));
        expect(painted.filter((one) => hidden.includes(one) || one.startsWith('s1-hand'))).toEqual([]);
        expect(await page.content()).not.toContain('s1-hand-');
        // Seule la mise à l'échelle (`board-fit.js`) pose une mesure en JS ; aucune autre propriété en ligne.
        await expect(page.locator('.cp-stage [style]:not(.cp-fit):not(.cp-main):not(.cp-game)')).toHaveCount(0);

        // La barre de débogage du serveur `dev` de l'e2e n'appartient pas à l'écran.
        await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
        await capture(page, '3.1-captures', `${slug}-${point}`);
        expect(advanced, 'une page ouverte à un rang n\'avance rien').toEqual([]);
    });
}
