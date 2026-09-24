/*
 * ACTIVER UNE CAPACITÉ (377, 399, 401-406) — le geste que le moteur offrait depuis la task-29 et
 * que personne ne pouvait faire.
 *
 * <a id="personne-ne-lavait-vu"></a>
 * ## Le fait qui ouvre la task-32
 *
 * Sept rapports sur huit du plan précédent finissent sur la même phrase — « *personne ne l'a vu
 * dans un navigateur* ». Celle-ci est la plus nette : la task-29 a écrit le Process of Play d'une
 * capacité activée en trois tranches, `POST /action` accepte `activate:{instance}:{index}` depuis
 * le 2026-08-25, et **aucun pixel de l'écran ne permettait de l'envoyer**. Ce parcours est la
 * preuve que ce n'est plus vrai.
 *
 * <a id="par-la-legend"></a>
 * ## Il passe par un CHAMPION LEGEND, et c'est mesuré plutôt que choisi
 *
 * Les huit cartes qu'`exhaust:self` a ouvertes sont **deux Legends et deux Gear** (plus leurs
 * tirages) : un Gear n'est pas encore jouable depuis une main (351.1), donc la seule activation
 * qu'une partie réelle atteigne aujourd'hui est celle d'un Legend, que le montage pose (104) et que
 * rien n'en sort (107.4.d).
 *
 * **C'est ce qui a fait décrire `legend`** (task-32) : la projection y servait un identifiant de
 * corpus nu, donc `cards.js face()` ne posait aucun `data-instance-id` sur ce nœud et aucun geste
 * ne pouvait s'y accrocher. Les capacités d'un Legend n'étaient pas en retard, elles étaient
 * **inatteignables pour toujours** — le défaut exact que la task-29 avait trouvé côté offre, à
 * l'autre bout de la même chaîne.
 *
 * `Lee Sin, Blind Monk` (ogn-257-298) porte « *[1 Energy], épuiser : Buff a friendly unit* ». Elle
 * donne donc le cycle entier en un geste : activer, payer un coût **non standard** (357.2), la
 * fenêtre, la résolution.
 *
 * <a id="ce-quon-eprouve"></a>
 * ## Ce que le navigateur seul peut dire
 *
 * La composition de l'identifiant et le contenu des entrées sont éprouvés sans lui (`make js-test`,
 * `session-context-menu.test.js`). Ce qui n'a de sens qu'ici :
 *
 *  - **le clic droit ouvre un menu sur une carte du Board**, et ses entrées viennent de `gestures` —
 *    donc d'une donnée servie, jamais d'une légalité calculée à l'écran ;
 *  - **l'entrée envoie `activate:`**, et le journal le prouve : l'écran seul ne distingue pas
 *    « refusé » de « jamais parti » ;
 *  - **l'attente `pay` dit avec quoi on paie** — `paidWith: ['exhaust']` (357.2), la troisième clef
 *    de la 444, rendue en français par `translate.js` ;
 *  - **la surimpression de la Chain nomme la source** (400) : un item de sorte `ability` porte
 *    `card: null`, et c'est `source` qui lui donne son nom.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

/** L'état que `tests/js/e2e/scenarios/capacite-offerte.json` nomme. */
const STATE = 'capacite-offerte';

/** Un plateau dont la main porte une carte REFUSÉE par le moteur (`#pourquoi-pas-jouable`). */
const REFUSED_STATE = 'equipement-offert';

/** `Lee Sin, Blind Monk` — le Champion Legend du siège 0, et sa capacité au rang 0. */
const LEGEND = 'p0:ogn-257-298:0';

/**
 * <a id="la-precondition"></a>
 * **Les unités que le siège 0 contrôle — la PRÉCONDITION de tout ce fichier, affirmée avant les
 * assertions qui en dépendent** (task-68).
 *
 * La capacité de `Lee Sin` est « *[1], exhaust : Buff a friendly unit* », donc elle **cible**, et la
 * 402.3 (« *If legal options are not available for an Activated Ability, it is not legal to activate
 * it* ») interdit de l'offrir tant qu'aucune unité amie n'est sur le Board. Cette garde a reçu son
 * producteur le 2026-08-30 (`RiftboundTargetChoice::satisfiableAbility()`), et le scénario de ce
 * fichier — qui laissait alors le Board vide — est devenu **périmé** le jour même : `gestures`
 * rendait `[]`, et les deux parcours qui en dépendent rougissaient sans nommer la cause. Trois
 * tasks ont relayé ce rouge sans l'instruire.
 *
 * Elle est donc lue **à part et la première** : un scénario qui redeviendrait périmé rougit ici, sur
 * une phrase qui dit ce qui manque, au lieu de rendre un tableau vide qu'il faut deviner. Ce n'est
 * pas une précaution — c'est la discipline du `checkpoint` d'un scénario (« *confrontable avant
 * d'être juste* ») appliquée du côté du parcours, qui est le seul à savoir **pourquoi** il a besoin
 * de cet état.
 *
 * Les deux zones sont lues parce qu'une unité amie compte des **deux** côtés : la Base du siège
 * (107.2) et les Battlefields qu'il occupe (107.1.d). Le scénario en pose une en Base, mais
 * l'assertion ne doit pas dépendre de **où** — c'est la règle qui dit « *friendly unit* », pas
 * « *unit in your base* ».
 *
 * @param {object} projection
 * @returns {Array<object>}
 */
function friendlyUnits(projection) {
    const seat = projection.seats[0];
    const inBase = seat.permanents ?? seat.base ?? [];
    const atBattlefields = projection.battlefields
        .flatMap((battlefield) => battlefield.units)
        .filter((unit) => unit.controller === 0);

    return [...inBase, ...atBattlefields];
}

test('377 — le clic droit ouvre le menu d’un Legend, et « Activer » y est offert', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, STATE);

    // La donnée d'abord : c'est elle qui décide, et l'écran ne fait que la dessiner.
    const projection = await projectionOf(page, sessionId);
    const legend = projection.seats[0].legend;

    expect(legend, '107.4 — la Legend est une carte DÉCRITE depuis la task-32').toBeTruthy();
    expect(legend.instanceId).toBe(LEGEND);

    // `#la-precondition` — AVANT l'assertion qui en dépend : sans unité amie, la 402.3 interdit
    // d'offrir cette capacité, et `gestures` rend `[]` sans que rien ne dise pourquoi.
    expect(
        friendlyUnits(projection).length,
        '402.3 — « Buff a friendly unit » n’est offerte que si le siège 0 contrôle une unité : '
        + 'le scénario `capacite-offerte` est-il encore celui que ce parcours demande ?',
    ).toBeGreaterThan(0);

    expect(legend.gestures).toContainEqual({
        kind: 'activate',
        rule: '377',
        unavailable: null,
        abilityIndex: 0,
    });

    // Puis l'écran : le nœud existe et porte l'instance, ce qu'un identifiant de corpus nu ne
    // permettait pas.
    const node = page.locator(`[data-instance-id="${LEGEND}"]`).first();
    await expect(node).toBeVisible();

    await node.click({ button: 'right' });

    const menu = page.locator('[data-context-menu]');
    await expect(menu).toBeVisible();
    await expect(menu.locator('[data-menu-kind="activate"]')).toHaveText('Activer');
    // La règle du geste, à côté de lui — comme la puce `.rb-ruleref` du bouton unique.
    await expect(menu.locator('[data-menu-kind="activate"]')).toHaveAttribute('title', 'Règle 377');
    // Toujours présente, et en dernier : c'est la seule entrée qui ne soit pas un geste de jeu.
    await expect(menu.locator('[data-menu-kind="info"]')).toHaveCount(1);

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('377 → 444 → 309.1.a — le cycle entier, et le journal le consigne', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, STATE);

    // `#la-precondition` — la même, et d'abord : ce parcours ne peut pas commencer si l'activation
    // n'est pas offerte, et son `locator.click` attendrait cinq minutes sans nommer la cause.
    expect(
        friendlyUnits(await projectionOf(page, sessionId)).length,
        '402.3 — le siège 0 doit contrôler une unité pour que « Buff a friendly unit » soit offerte',
    ).toBeGreaterThan(0);

    await page.locator(`[data-instance-id="${LEGEND}"]`).first().click({ button: 'right' });
    await page.locator('[data-menu-kind="activate"]').click();
    await settle(page);

    // 404 → 357 : une activation pose la MÊME attente `pay` qu'une carte, et son `detail` porte en
    // plus les coûts non standard que la source paie d'elle-même (357.2).
    const paying = await projectionOf(page, sessionId);
    expect(paying.awaiting.kind).toBe('pay');
    expect(paying.awaiting.detail.paidWith).toEqual(['exhaust']);
    expect(paying.awaiting.detail.energy).toBe(1);

    // Et l'écran le DIT — la ligne d'attente rend le reste-à-payer et ce qui l'accompagne.
    await expect(page.locator('[data-awaiting]')).toContainText('exhaust');

    // 444.2.c — le contrôleur tape une rune pour finir de payer. Le clic gauche de la tranche 4,
    // inchangé : le menu ne le remplace pas.
    const rune = paying.seats[0].runes.find((candidate) => candidate.exhausted === false);

    // `session-equip.spec.js#f9-sert-enfin-a-quelque-chose` — la rangée de runes du siège du bas est
    // SOUS l'éventail de la main, et le plateau de ce scénario en tient neuf depuis la task-68.
    // `.rb-bd-hand` est à `pointer-events: none` au repos et ce sont les cartes qui le remettent à
    // `auto` : une main pleine masque donc réellement la rune que le coût réclame, et F9 est la
    // réponse écrite (`src/Plugin/Riftbound/.agent/plateau.md#touches`).
    await page.keyboard.press('F9');
    await expect(page.locator('[data-hand="p1"].is-hidden')).toHaveCount(1);

    await page.locator(`[data-runes="p1"] [data-instance-id="${rune.instanceId}"]`).click();

    // On rend la main : la suite du parcours lit l'écran, et la laisser rangée ferait passer une
    // assertion pour une autre.
    await page.keyboard.press('F9');
    await expect(page.locator('[data-hand="p1"].is-hidden')).toHaveCount(0);

    await settle(page);

    // 359.3.c — la capacité est finalisée et la fenêtre s'ouvre. L'item est de sorte `ability`,
    // donc sa carte est `null` (400) et c'est `source` qui le nomme.
    const finalized = await projectionOf(page, sessionId);
    expect(finalized.chain.items).toHaveLength(1);
    expect(finalized.chain.items[0].kind).toBe('ability');
    expect(finalized.chain.items[0].card).toBeNull();
    expect(finalized.chain.items[0].source.instanceId).toBe(LEGEND);
    await expect(page.locator('[data-chain] .rb-chain__name')).toContainText('Blind Monk');

    // Le journal distingue « parti » de « refusé », ce que l'écran seul ne dit pas.
    const journal = await journalOf(page, sessionId);
    const activation = journal.find((row) => row.actionId === `activate:${LEGEND}:0`);

    expect(activation, 'la décision est consignée').toBeTruthy();
    expect(activation.outcome).toBe('accepted');

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('164.2.b — le recyclage a quitté le clic droit implicite pour devenir une ENTRÉE', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, STATE);

    const projection = await projectionOf(page, sessionId);
    const rune = projection.seats[0].runes.find((candidate) => candidate.exhausted === false);

    // Les deux capacités de la 164.2 sur la même rune : jusqu'au 2026-08-25 le clic droit envoyait
    // la seconde SANS RIEN ANNONCER, et la première n'avait que le clic gauche. Le menu les nomme
    // toutes les deux, avec leur règle.
    // La main recouvre la rangée de runes, et c'est le geste écrit pour l'atteindre — voir le
    // parcours du cycle plus haut, et `src/Plugin/Riftbound/.agent/plateau.md#touches`.
    await page.keyboard.press('F9');
    await expect(page.locator('[data-hand="p1"].is-hidden')).toHaveCount(1);

    await page
        .locator(`[data-runes="p1"] [data-instance-id="${rune.instanceId}"]`)
        .click({ button: 'right' });

    const menu = page.locator('[data-context-menu]');
    await expect(menu.locator('[data-menu-kind="exhaust"]')).toHaveText('Épuiser');
    await expect(menu.locator('[data-menu-kind="recycle"]')).toHaveText('Recycler');
    await expect(menu.locator('[data-menu-kind="recycle"]')).toHaveAttribute('title', 'Règle 164.2.b');

    await menu.locator('[data-menu-kind="recycle"]').click();

    await page.keyboard.press('F9');
    await expect(page.locator('[data-hand="p1"].is-hidden')).toHaveCount(0);

    await settle(page);

    const journal = await journalOf(page, sessionId);
    const recycle = journal.find((row) => row.actionId === `add:recycle:${rune.instanceId}`);

    expect(recycle, 'le geste implicite d’hier part par le menu aujourd’hui').toBeTruthy();
    expect(recycle.outcome).toBe('accepted');

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('une carte REFUSÉE garde son entrée, grisée, avec le motif du moteur', async ({ page }) => {
    // task-151 — `capacite-offerte` tenait sa carte refusée par `Wildclaw Shaman`, qui est entrée :
    // toute sa main est jouable. `equipement-offert` porte quatre cartes que le moteur refuse
    // encore (SFD), sur la même attente `discretionary` du siège 0.
    const { sessionId } = await resumeStaged(page, REFUSED_STATE);

    // C'est la moitié qui justifie `gestures` : une liste ne dit jamais pourquoi quelque chose n'y
    // figure pas (`src/Plugin/Riftbound/.agent/plateau.md#pourquoi-pas-jouable`), un menu si. Le motif servi est
    // l'identifiant fermé du moteur, imprimé et jamais traduit — un joueur qui le lit peut le
    // chercher, et c'est le mot exact de `riftbound:effects:coverage`.
    const projection = await projectionOf(page, sessionId);
    const blocked = projection.seats[0].hand.find((card) => card.unplayable !== null);

    expect(blocked, 'ce plateau tient une main dont rien n’est jouable').toBeTruthy();

    await page.locator(`[data-hand="p1"] [data-instance-id="${blocked.instanceId}"]`)
        .first()
        .click({ button: 'right' });

    const entry = page.locator('[data-context-menu] [data-menu-kind="play"]');

    await expect(entry).toBeDisabled();
    await expect(entry).toHaveAttribute('title', new RegExp(blocked.unplayable.reason));

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('Échap referme le menu, et un état neuf aussi', async ({ page }) => {
    await resumeStaged(page, STATE);

    const node = page.locator(`[data-instance-id="${LEGEND}"]`).first();
    const menu = page.locator('[data-context-menu]');

    await node.click({ button: 'right' });
    await expect(menu).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(menu).toHaveCount(0);

    // Un état neuf referme aussi : le `seq` a bougé, donc la question n'est peut-être plus la même
    // — la raison qui désarmait la reprise avant que le menu ne la remplace.
    await node.click({ button: 'right' });
    await expect(menu).toBeVisible();

    await page.locator('[data-turn-actions] button').first().click();
    await settle(page);

    await expect(menu).toHaveCount(0);
});
