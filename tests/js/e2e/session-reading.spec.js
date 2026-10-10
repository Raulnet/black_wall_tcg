/*
 * CE QUE LA PARTIE SERVAIT SANS LE MONTRER — task-177, dans un vrai navigateur.
 *
 * Chaque parcours reprend un plateau PRÉ-MONTÉ (une suite de gestes réels, `app:e2e:stage`) où la
 * projection sert l'état qu'on veut voir, et vérifie que l'écran le REND — le nombre, le mot,
 * l'onglet, la ligne, le tiroir — à partir de ce que le serveur sert, jamais d'un calcul du navigateur.
 *
 * <a id="ce-quaucun-plateau-natteint"></a>
 * **Ce qu'aucun plateau n'atteint, nommé** (balayage des snapshots de la base e2e, T5) : aucune liste
 * pré-montée ne pose un compteur de Buff, un Stunned ni un tour supplémentaire. Leur rendu est tenu
 * par `tests/js/unit/session-reading.test.js` (les fonctions pures) et par
 * `RiftboundSessionProjectionReadingTest` (les champs servis), jamais par un parcours ici. L'équipement
 * (SFD) est vu par `session-equip.spec.js`, le seul plateau qui en pose un.
 */

import { expect, test } from '@playwright/test';

import { projectionOf, resumeStaged } from './_game.js';

/** La face d'une instance sur le PLATEAU — jamais la main, jamais la Chain. */
function onBoard(page, instanceId) {
    return page.locator(`#board .rb-bp [data-instance-id="${instanceId}"], #board .rb-bd__strip [data-instance-id="${instanceId}"]`).first();
}

/** Toutes les unités servies du plateau, garnisons et Bases. */
function units(projection) {
    return [
        ...(projection.battlefields ?? []).flatMap((field) => field.units ?? []),
        ...(projection.seats ?? []).flatMap((seat) => seat.permanents ?? []),
    ];
}

test('une unité blessée affiche « dégâts / Might » — les deux nombres SERVIS (143.1, ⚖️ n°2)', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'remplacement-optionnel');
    const hurt = units(await projectionOf(page, sessionId)).find((unit) => unit.damage > 0);
    expect(hurt, 'le plateau pose une unité blessée').toBeTruthy();

    const stat = onBoard(page, hurt.instanceId).locator('.rb-bd__stat');
    await expect(stat.locator('.rb-bd__stat-dmg')).toHaveText(String(hurt.damage));
    await expect(stat).toContainText(`/${hurt.might}`);
});

test('une unité Empowered porte le MOT, et son nombre est la Might servie (441.1.a, ⚖️ n°4)', async ({ page }) => {
    // `unite-empowered` et non plus `case-nommee` : l'unité Empowered de ce plateau était un Punching Poro du CPU
    // Zed Champion Deck, que `case-nommee` ne met plus en face (task-178, entrée 6).
    const { sessionId } = await resumeStaged(page, 'unite-empowered');
    const empowered = units(await projectionOf(page, sessionId)).find((unit) => unit.empowered === true);
    expect(empowered, 'le plateau pose une unité Empowered').toBeTruthy();

    const face = onBoard(page, empowered.instanceId);
    await expect(face.locator('.rb-bd__mark--emp')).toHaveText('empowered');
    await expect(face).toHaveAttribute('data-empowered', '');
    await expect(face.locator('.rb-bd__stat')).toContainText(String(empowered.might));
});

test('l’XP d’un joueur se lit avec ses ressources, aux deux sièges (729.2, ⚖️ n°5)', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'main-adverse-revelee');
    const projection = await projectionOf(page, sessionId);
    const [bottom, top] = [0, 1].map((index) => projection.seats.find((seat) => seat.index === index));
    expect(bottom.xp, 'le plateau pose de l’XP').toBeGreaterThan(0);

    await expect(page.locator('[data-xp="p1"] .rb-runes__n')).toHaveText(String(bottom.xp));
    await expect(page.locator('[data-xp="p2"] .rb-runes__n')).toHaveText(String(top.xp));
});

test('le Bannissement a son tiroir, et son compte est dans le bouton (108.6.e, ⚖️ n°10)', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'cacher-offert');
    const seats = (await projectionOf(page, sessionId)).seats;
    const banished = seats.flatMap((seat) => seat.banishment);
    expect(banished.length, 'le plateau bannit une carte').toBeGreaterThan(0);

    await expect(page.locator('[data-banishment-count]')).toHaveText(String(banished.length));
    await page.locator('[data-banishment-open]').click();
    await expect(page.locator('#banishment')).toHaveClass(/show/);
    await expect(page.locator('#banishment [data-banishment] .rb-trash__item')).toHaveCount(banished.length);
    await expect(page.locator('#banishment [data-banishment]')).toContainText(banished[0].name);
});

test('ce que le pas a révélé se montre en surimpression, puis se ferme (424.1, ⚖️ n°11)', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'revelation-montree');
    const { shown } = await projectionOf(page, sessionId);
    expect(shown.length, 'le pas repris a révélé (schéma 1.71)').toBeGreaterThan(0);

    const overlay = page.locator('[data-shown]');
    await expect(overlay).toBeVisible();
    await expect(overlay.locator('[data-shown-kind="reveal"] .rb-bd__face')).toHaveCount(shown[0].cards.length);
    await expect(overlay.locator('.rb-ruleref').first()).toHaveText('425.1');

    await overlay.locator('[data-shown-close]').click();
    await expect(overlay).toBeHidden();
});

test('une carte de la main que le moteur n’offre pas est grise ET dit sa couche (⚖️ n°9)', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'main-phase-runes');
    const projection = await projectionOf(page, sessionId);
    const hand = projection.seats.find((seat) => seat.index === projection.viewerSeat).hand;
    const refused = hand.filter((card) => card.unplayable !== null);
    expect(refused.length, 'le plateau a au moins une carte refusée en main').toBeGreaterThan(0);

    await expect(page.locator('[data-hand="p1"] .rb-bd-hand__card--unplayable')).toHaveCount(refused.length);
    const first = page.locator(`[data-hand="p1"] [data-instance-id="${refused[0].instanceId}"]`);
    await expect(first.locator('.rb-bd-hand__why')).toHaveClass(new RegExp(`rb-bd-hand__why--${refused[0].unplayable.layer}`));
});

test('la pile NOMME ce que chaque item a choisi, et le survol marque la cible au plateau (⚖️ n°12)', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'designer-un-battlefield');
    const { chain } = await projectionOf(page, sessionId);
    const item = chain.items.find((entry) => Object.keys(entry.choices ?? {}).some((key) => key.startsWith('target')));
    expect(item, 'un item de la pile a désigné').toBeTruthy();
    const target = Object.entries(item.choices).find(([key]) => key.startsWith('target'))[1];

    const row = page.locator('[data-chain] .rb-chain__item').filter({ has: page.locator('[data-choice^="target"]') }).first();
    await expect(row.locator('[data-choice="location"]')).toContainText('lieu');
    await expect(row.locator('[data-choice^="target"]')).toContainText('cible');

    await row.hover();
    await expect(page.locator(`#board [data-instance-id="${target}"].fx-chain-target`).first()).toBeVisible();
});

test('le Trash se parcourt en grille et se filtre par type (⚖️ n°12)', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, 'recycler-du-trash');
    const projection = await projectionOf(page, sessionId);
    const trash = projection.seats.find((seat) => seat.index === projection.viewerSeat).trash;

    const drawer = page.locator('#trash');
    await expect(drawer).toHaveClass(/show/);
    await expect(drawer.locator('[data-trash-ask]'), 'la question ouverte : « je choisis »').toBeVisible();
    await expect(drawer.locator('.rb-trash__grid .rb-trash__item')).toHaveCount(trash.length);

    const type = trash[0].types[0];
    await drawer.locator(`[data-trash-filter="${type}"]`).click();
    const kept = trash.filter((card) => card.types.includes(type)).length;
    await expect(drawer.locator('.rb-trash__grid .rb-trash__item:visible')).toHaveCount(kept);
});
