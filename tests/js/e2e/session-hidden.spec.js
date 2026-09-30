/*
 * LA FACEDOWN ZONE (task-174) — un siège HUMAIN cache une carte, passe le tour, puis la joue depuis
 * sa case ; la même case en fenêtre ; et ce que le siège d'en face n'en voit PAS.
 *
 * <a id="le-plateau-de-cache"></a>
 * **Aucun siège CPU ne cache** (ADR 0065) : aucune partie CPU contre CPU ne produit une Facedown Zone
 * occupée, donc la méthode des plateaux de la task-173 — les décisions du siège 0 d'une partie
 * mesurée — ne donne pas celui-ci. Les deux scénarios (`cacher-et-jouer`, `cache-en-fenetre`) sont
 * une suite de GESTES que le siège 0 humain envoie lui-même depuis l'état initial : garder sa main,
 * poser une unité, la déplacer sur `Bandle Tree` et le conquérir, préparer deux runes, puis envoyer
 * `hide:{instance}:battlefield:0` dès que l'offre le porte. Le format n'avait rien à apprendre : un
 * `act` est déjà un geste que l'offre doit contenir, et rien n'y est fabriqué.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, resumeUntilOwnMainPhase, settle } from './_game.js';

const SPRITE = 'p0:ogn-094-298:2';
const BREACH = 'p0:ven-066-166:1';
const ZONE = '[data-hz="0"]';
const BACK = '/images/game/riftbound/back-blue.png';

/**
 * Le coin haut-gauche d'une face : sous `Bandle Tree` la seconde carte recouvre le centre de la
 * première (`rb-bd-hz.css`), donc on vise ce qui reste d'elle à l'écran — ce qu'un joueur viserait.
 */
const CORNER = { position: { x: 4, y: 4 } };

/** Une face de la case par son instance — un `instanceId` porte des deux-points. */
const hidden = (page, instanceId) => page.locator(`${ZONE} [data-instance-id="${instanceId}"]`);

/**
 * Le geste a-t-il été ACCEPTÉ depuis la reprise ? Le journal garde les lignes du montage et des
 * passages précédents (un retour arrière n'efface rien), d'où la borne `since` — le rang repris.
 */
async function accepted(page, sessionId, since, actionId) {
    await expect
        .poll(async () => (await journalOf(page, sessionId))
            .filter((row) => row.controller === 'human' && row.sequence >= since
                && row.actionId === actionId && row.outcome === 'accepted')
            .length, { timeout: 30_000 })
        .toBe(1);
}

/** Reprendre un plateau et rendre le rang d'où la reprise part. */
async function resume(page, name) {
    const { sessionId } = await resumeStaged(page, name);

    return { sessionId, since: (await projectionOf(page, sessionId)).seq };
}

/** Le glissé de la main vers la case, dispatché avec un vrai `DataTransfer` (`session-reaction.spec.js`). */
async function dropOnZone(page, instanceId) {
    const transfer = await page.evaluateHandle(() => new DataTransfer());
    const card = page.locator(`[data-hand="p1"] [data-instance-id="${instanceId}"]`);
    const zone = page.locator(ZONE);

    await card.dispatchEvent('dragstart', { dataTransfer: transfer });
    // La case ne devient une cible qu'au glissé d'une carte CACHABLE là (`drag.js`
    // `#la-case-hidden-est-un-second-verbe`).
    await expect(zone).toHaveAttribute('data-drop', 'hide');
    await zone.dispatchEvent('dragover', { dataTransfer: transfer });
    await zone.dispatchEvent('drop', { dataTransfer: transfer });
}

/**
 * Le menu contextuel ouvert au CLAVIER (`Maj+F10` sur la carte focalisée) : l'éventail de la main
 * fait chevaucher les cartes, et le chemin sans souris est de toute façon celui qu'un geste au
 * glissé doit avoir.
 */
async function hideByMenu(page, instanceId) {
    await page.locator(`[data-hand="p1"] [data-instance-id="${instanceId}"]`).focus();
    await page.keyboard.press('Shift+F10');
    const entry = page.locator('[data-context-menu] [data-menu-kind="hide"]');
    await expect(entry).toHaveText('Cacher vers Bandle Tree (Battlefield 1)');
    await expect(entry).toHaveAttribute('title', 'Règle 421');
    await entry.focus();
    await page.keyboard.press('Enter');
}

test.describe.configure({ mode: 'serial' });

test('421 — cacher au GLISSÉ vers la case, et au MENU : un dos officiel par carte', async ({ page }) => {
    const { sessionId, since } = await resume(page, 'cacher-offert');

    await expect(page.locator(`${ZONE} .rb-bd__face`)).toHaveCount(0);

    await dropOnZone(page, SPRITE);
    await accepted(page, sessionId, since, `hide:${SPRITE}:battlefield:0`);
    await settle(page);

    // Le geste au glissé a son alternative : le menu contextuel compose le MÊME verbe.
    await hideByMenu(page, BREACH);
    await accepted(page, sessionId, since, `hide:${BREACH}:battlefield:0`);
    await settle(page);

    // 107.3.b.1 — deux cartes sous `Bandle Tree`, donc deux dos, chacun l'image officielle.
    const faces = page.locator(`${ZONE} .rb-bd__face--hidden`);
    await expect(faces).toHaveCount(2);
    await expect(page.locator(ZONE)).toHaveAttribute('data-count', '2');
    for (const back of await page.locator(`${ZONE} .rb-bd__face--hidden > img:first-child`).all()) {
        await expect(back).toHaveAttribute('src', BACK);
    }
    // Cachées CE tour-ci (811.1.b) : aucun geste n'est offert, donc aucune promesse n'est dessinée.
    await expect(hidden(page, SPRITE)).not.toHaveAttribute('role', 'button');
    await expect(hidden(page, SPRITE)).not.toHaveAttribute('data-playable', /.*/);

    const projection = await projectionOf(page, sessionId);
    expect(projection.battlefields[0].facedown.count).toBe(2);
    expect(projection.battlefields[0].facedown.cards.map((card) => card.instanceId)).toEqual([SPRITE, BREACH]);

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('⚖️ n°1 — le contrôleur relit sa carte : l’art au survol, et `I` sur la face', async ({ page }) => {
    await resume(page, 'deux-cartes-cachees');

    const face = hidden(page, SPRITE);
    await expect(face).toHaveAttribute('data-card-id', 'ogn-094-298');
    const peek = face.locator('.rb-bd__hz-peek');

    await expect(peek).toHaveCSS('opacity', '0');
    await face.hover(CORNER);
    await expect(peek).toHaveCSS('opacity', '1');

    await page.keyboard.press('KeyI');
    await expect(page.locator('#card-preview-modal')).toBeVisible();
    await page.keyboard.press('KeyI');
    await expect(page.locator('#card-preview-modal')).toBeHidden();
});

test('811.1.b — cacher, passer le tour, puis JOUER depuis la case, sans choisir de destination', async ({ page }) => {
    const { sessionId, since } = await resume(page, 'cacher-offert');

    await hideByMenu(page, SPRITE);
    await accepted(page, sessionId, since, `hide:${SPRITE}:battlefield:0`);
    await settle(page);
    await hideByMenu(page, BREACH);
    await accepted(page, sessionId, since, `hide:${BREACH}:battlefield:0`);
    await settle(page);

    // Le tour d'en face n'ouvre aucune fenêtre sur ce plateau (`Zed Champion Deck`, graine 17401) :
    // la boucle de pas s'arrête à la frontière du tour, et « Tour suivant » la relance.
    await page.locator('[data-end-turn]').click();
    await expect(page.locator('[data-resume]')).toBeVisible({ timeout: 120_000 });
    await settle(page);
    await resumeUntilOwnMainPhase(page);

    const turn = await projectionOf(page, sessionId);
    expect(turn.turn.n).toBe(5);
    expect(turn.battlefields[0].facedown.count).toBe(2);

    // La case devient un bouton parce que `gestures` porte le `play:` — et c'est tout ce qu'elle lit.
    const face = hidden(page, SPRITE);
    await expect(face).toHaveAttribute('role', 'button');
    await expect(face).toHaveAttribute('data-playable', '');
    await expect(face).toHaveAttribute('title', 'Jouer la carte cachée, sans son coût de base (811.1.b)');

    await face.click(CORNER);
    // 811.1.d.1 — la destination est celle que l'offre sert, jamais un choix de l'écran.
    await accepted(page, sessionId, since, `play:${SPRITE}:battlefield:0`);
    await settle(page);

    const after = await projectionOf(page, sessionId);
    expect(after.battlefields[0].facedown.count).toBe(1);

    // 811.1.d.3 (task-175) — le token de Sprite Call naît au Battlefield où la carte était cachée : la
    // résolution ne pose AUCUNE question de case (`PlayCard` `#au-battlefield-cache`).
    const mine = (projection) => projection.battlefields[0].units.filter((unit) => unit.controller === 0).length;
    const before = mine(after);
    for (let pass = 0; pass < 6; pass += 1) {
        const projection = await projectionOf(page, sessionId);
        expect(projection.awaiting?.detail?.locations ?? []).toEqual([]);
        if ((projection.chain?.items ?? []).length === 0) {
            break;
        }

        if (projection.awaiting?.seat === projection.viewerSeat && projection.awaiting.kind === 'reaction') {
            await page.locator('[data-end-turn]').click();
        }

        await settle(page);
    }

    const resolved = await projectionOf(page, sessionId);
    expect(resolved.chain.items).toHaveLength(0);
    expect(mine(resolved)).toBe(before + 1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('deux cartes cachées, deux portes : la seconde se joue au CLAVIER', async ({ page }) => {
    const { sessionId, since } = await resume(page, 'deux-cartes-cachees');

    await expect(page.locator(`${ZONE} .rb-bd__face--hidden`)).toHaveCount(2);
    for (const instanceId of [SPRITE, BREACH]) {
        await expect(hidden(page, instanceId)).toHaveAttribute('role', 'button');
    }

    // Le menu de la case est la seconde porte : il nomme le même geste, et « Info ».
    await hidden(page, BREACH).click({ button: 'right' });
    const menu = page.locator('[data-context-menu]');
    await expect(menu.locator('[data-menu-kind="play"]')).toHaveText('Jouer vers Bandle Tree (Battlefield 1)');
    await expect(menu.locator('[data-menu-kind="info"]')).toHaveCount(1);
    await page.keyboard.press('Escape');

    await hidden(page, BREACH).focus();
    await page.keyboard.press('Enter');
    await accepted(page, sessionId, since, `play:${BREACH}:battlefield:0`);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('107.3.f — le siège qui ne contrôle pas le lieu voit DEUX DOS, et rien de la carte', async ({ page, browser }) => {
    const { sessionId, since } = await resume(page, 'deux-cartes-cachees');

    // Un compte qui n'a AUCUN siège ici : la projection lui sert le même `facedown` qu'à l'adversaire
    // (`RiftboundBattlefieldView` `#decrire-la-facedown-zone` — `cards` n'est posée que pour le
    // contrôleur du lieu). Un contexte neuf, sans la session du joueur.
    const context = await browser.newContext({ storageState: { cookies: [], origins: [] } });
    const other = await context.newPage();
    await other.goto('/login');
    await other.fill('#username', 'admin@blackwall.local');
    await other.fill('#password', 'admin');
    await other.click('form.rb-form button[type="submit"]');
    await expect(other).not.toHaveURL(/\/login/);

    const served = (await (await other.request.get(`/api/sessions/${sessionId}/state`)).json()).data.projection;
    expect(served.viewerSeat).toBeNull();
    expect(served.battlefields[0].facedown).toEqual({ count: 2 });

    await other.goto(`/sessions/${sessionId}`);
    await settle(other);

    const zone = other.locator(ZONE);
    await expect(zone.locator('.rb-bd__face--hidden')).toHaveCount(2);
    for (const back of await zone.locator('img').all()) {
        await expect(back).toHaveAttribute('src', BACK);
        await expect(back).toHaveAttribute('alt', 'Carte face cachée');
    }
    // Aucune instance, aucun identifiant de corpus, aucun art, aucune promesse de geste.
    await expect(zone.locator('[data-instance-id], [data-card-id], .rb-hz-peek, .rb-bd__hz-peek')).toHaveCount(0);
    await expect(zone.locator('[role="button"], [tabindex]')).toHaveCount(0);

    // Et rien ne fuit ailleurs dans le document — ni un attribut, ni un texte alternatif.
    const html = await other.content();
    for (const secret of [SPRITE, BREACH, 'ogn-094-298', 'ven-066-166', 'Sprite Call', 'Temporal Breach']) {
        expect(html.includes(secret), `« ${secret} » atteint le DOM du siège d’en face`).toBe(false);
    }

    await context.close();
});

test('811.6 — en FENÊTRE, la case reste atteignable quand le plateau s’atténue', async ({ page }) => {
    const { sessionId, since } = await resume(page, 'cache-en-fenetre');

    const asking = await projectionOf(page, sessionId);
    expect(asking.awaiting.kind).toBe('reaction');
    expect(asking.state.closed).toBe(true);

    await expect(page.locator('#board')).toHaveAttribute('data-state', /closed$/);
    const face = hidden(page, SPRITE);
    // La marque `data-playable` suit l'offre : c'est elle qui soustrait la face à l'atténuation du
    // thème (`:not([data-playable])`, `.42`).
    await expect(face).toHaveAttribute('data-playable', '');
    await expect(face).toHaveCSS('opacity', '1');

    await face.click(CORNER);
    await accepted(page, sessionId, since, `play:${SPRITE}:battlefield:0`);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});
