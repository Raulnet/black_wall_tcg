/*
 * LA GARNISON VIENT DE `projection.battlefields` (task-23, tranche 0, ⚖️ n°3).
 *
 * <a id="ce-quil-prouve"></a>
 * **Ce qu'il prouve, et qu'aucun test PHP ne peut prouver** : `board.js` a cessé de lire le
 * snapshot BRUT. `GameSessionBattlefieldsTest` tient la forme du champ servi ; celui-ci tient
 * qu'un vrai navigateur dessine la garnison **depuis ce champ** — donc que la reprise du
 * 2026-08-16 (« le JS rend et envoie, il ne décide rien ») a fini de payer sa dernière lecture de
 * `state`.
 *
 * La preuve est indirecte par construction, et c'est le seul angle honnête : la clef du snapshot
 * ne s'appelle pas comme celle de la projection (`units.cards[].controllerIndex` d'un côté,
 * `units[].controller` de l'autre), donc un module resté sur `state` rendrait des bandes **vides**.
 * Une unité visible à sa case est donc la signature du champ neuf, et pas seulement du fait qu'un
 * plateau existe.
 *
 * **Il ne dessine aucun marqueur de blessure**, et c'est la remontée au design de la tranche : le
 * thème n'a pas de composant pour ça. Ce qu'on constate est la **donnée** portée sur le nœud —
 * `data-might`, la Might COURANTE du `LayersResolver` (142.4.b) —, ce que `board.js` `#la-garnison`
 * justifie comme `data-instance-id` l'a été avant elle.
 *
 * **La tranche 3 y ajoute `buffed` (426, 704), et il vaut `false`** : aucune carte du corpus ne
 * compile encore une instruction `buff`, donc aucun plateau pré-monté ne peut en porter un. Les
 * deux assertions ne tiennent donc pas une valeur mais une **forme** — la clef est servie, et
 * l'attribut est posé par présence.
 *
 * **Le 2026-08-29 il gagne un troisième parcours — la HiddingZone (107.3), et c'est un HÔTE** : la
 * bande se restructure en « Garnison | BF + HiddingZone », et la case de la Facedown Zone est
 * servie VIDE parce que rien ne peut la remplir (`board.js` `#la-hz-na-aucun-producteur`). Ce qu'il
 * tient est donc la FORME, exactement comme les deux assertions ci-dessus le font pour `buffed` et
 * `attachments` — à ceci près qu'il s'agit d'un nœud et non d'un attribut.
 *
 * L'état repris est `showdown-focus` (task-22), le seul plateau pré-monté dont une unité soit
 * réellement **à** un Battlefield : le scénario y joue `move:p0:ogn-088-298:0:battlefield:0`.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, resumeStaged, stagedState } from './_game.js';

/** L'état que `tests/js/e2e/scenarios/move-et-showdown.json` nomme après le Move. */
const STATE = 'showdown-focus';

/** L'unité que ce scénario déplace — `Vanguard Sergeant`, garnison du siège 0 au Battlefield 0. */
const UNIT = 'p0:ogn-088-298:0';

test('la projection DÉCRIT les battlefields, garnison comprise', async ({ page }) => {
    const state = await stagedState(page, STATE);

    const battlefields = state.projection.battlefields;
    expect(Array.isArray(battlefields), 'le champ est servi, et c’est une liste').toBe(true);
    expect(battlefields.length).toBeGreaterThan(0);

    // 141.1.a.1 — l'unité déplacée est À ce Battlefield, décrite par le serveur (nom compris : le
    // navigateur n'a pas le corpus) et jamais par une convention de position.
    const units = battlefields.flatMap((battlefield) => battlefield.units ?? []);
    const moved = units.find((unit) => unit.instanceId === UNIT);

    expect(moved, `la garnison porte ${UNIT}`).toBeTruthy();
    expect(moved.controller).toBe(0);
    expect(typeof moved.name).toBe('string');
    // 143.1 / 142.4.b — les deux chiffres que la task rend lisibles. `might` vient du résolveur,
    // et vaut la Might imprimée tant que la couche 0 est la seule écrite.
    expect(typeof moved.damage).toBe('number');
    expect(typeof moved.might).toBe('number');
    // 426 / 704 — le compteur de Buff (task-23, tranche 3). Il vaut `false` ici et il ne peut PAS
    // valoir autre chose sur un plateau pré-monté : aucune carte du corpus ne compile encore une
    // instruction `buff` (`.agent/mesures.md#buff-sans-carte`). Ce que l'assertion tient est donc la
    // PRÉSENCE de la clef — un champ qui cesserait d'être servi rendrait `undefined`, pas `false`.
    expect(moved.buffed).toBe(false);
    // 718 / 719 — les cartes ATTACHÉES (task-30, tranche 1). `[]` ici, et il ne peut PAS valoir
    // autre chose sur un plateau pré-monté : un Gear n'est pas jouable depuis une main (351.1),
    // donc aucune suite de gestes réels n'en pose un sur le Board. Ce que l'assertion tient est la
    // PRÉSENCE de la clef, pas une valeur — la même stance que `buffed` juste au-dessus.
    expect(moved.attachments).toEqual([]);
});

test('l’écran dessine cette garnison, et porte sa Might courante', async ({ page }) => {
    await resumeStaged(page, STATE);

    // 107.1.d — la case et son occupant. Le sélecteur est celui de `session-move.spec.js` :
    // `[data-strip]` posé par `board.js`, et l'instance servie par la projection.
    const unit = page.locator(`#board [data-battlefield="0"] [data-strip="p1"] [data-instance-id="${UNIT}"]`);

    await expect(unit).toBeVisible();

    // `#ce-quil-prouve` — un module resté sur `state.battlefields` rendrait une bande vide, donc
    // cette assertion seule suffirait ; celle qui suit dit en plus que la Might SERVIE est arrivée
    // jusqu'au nœud, ce qui est ce que la task-23 ajoute au champ.
    await expect(unit).toHaveAttribute('data-might', /^\d+$/);
    await expect(unit).toHaveAttribute('data-damage', /^\d+$/);

    // 426 — l'attribut est posé par PRÉSENCE (`board.js` `#la-garnison`), donc son ABSENCE est ce
    // qui dit « aucun compteur ». `data-buffed="false"` sur chaque unité serait un fait écrit là
    // où il n'y a rien, et c'est exactement ce que cette assertion interdit de réintroduire.
    expect(await unit.getAttribute('data-buffed')).toBeNull();

    // 718 / 719 — même forme, même raison (task-32, tranche 2) : l'attribut est posé par PRÉSENCE
    // (`cards.js` `#la-troisieme-marque`), donc son ABSENCE dit « rien n'est attaché ». Il porte le
    // NOMBRE quand il y en a — la 434.1.b.1 n'en borne pas le compte, là où la 702.3 borne un
    // compteur de Buff à un —, et **aucun pixel ne le dessine** : c'est le quatrième état de la
    // remontée `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`.
    //
    // Aucun plateau pré-monté ne peut le porter aujourd'hui, et la raison est nommée plutôt que
    // subie : un Gear n'est pas jouable depuis une main (351.1). Ce qui le débloquerait est une
    // classification, pas une ligne de JS.
    expect(await unit.getAttribute('data-attachments')).toBeNull();

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('chaque bande porte sa HiddingZone, et elle est VIDE', async ({ page }) => {
    await resumeStaged(page, STATE);

    // 107.3.a — une Facedown Zone par Battlefield, donc autant de cases que de bandes. Le compte
    // est lu sur le DOM des DEUX côtés plutôt qu'écrit en dur : le Duel n'en pose que deux
    // (485.4), et un mode qui en poserait trois ne doit pas faire rougir cette ligne-là.
    const bands = page.locator('#board [data-battlefield]');
    const zones = page.locator('#board [data-battlefield] .rb-bd__hz');

    await expect(zones).toHaveCount(await bands.count());
    await expect(zones.first()).toBeVisible();

    // 107.3.b — occupation maximale de UN, donc une case et jamais un flux. Ce qu'on tient est la
    // FORME et non une valeur : la case est là, elle est vide, et elle ne peut PAS être autre
    // chose sur un plateau pré-monté — rien ne peuple une Facedown Zone (la 811.1.c, le Hide, n'a
    // aucun handler) et la projection n'en sert aucun champ. C'est la stance de `data-attachments`
    // ci-dessus, un cran plus loin : là c'était un attribut sans producteur, ici c'est un HÔTE.
    await expect(zones.first().locator('.rb-bd__face')).toHaveCount(0);

    // Une case vide se VOIT vide, et c'est ce que son étiquette dit — le vocabulaire du thème pour
    // une pioche à zéro (`.rb-bd__slot.is-empty`), repris parce qu'une zone ne disparaît pas parce
    // qu'elle n'a rien.
    await expect(zones.first().locator('.rb-bd__tag')).toHaveText('Hidden');

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});
