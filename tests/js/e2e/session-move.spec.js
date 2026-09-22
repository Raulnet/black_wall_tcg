/*
 * DÉPLACER UNE UNITÉ, ET PASSER LE FOCUS — la tranche 6 de la task-19 dans un vrai navigateur.
 *
 * <a id="il-reprend"></a>
 * ## Il ne joue AUCUNE mise en place — c'est le premier parcours qui consomme la task-22
 *
 * Les trois états dont ces gestes ont besoin — une unité prête sur le Board, une unité qui peut
 * bouger, un Showdown dont le Focus est au siège tenu — coûtent une partie entière à atteindre :
 * un Mulligan, quatre tours, sept runes tapées, une unité posée, un tour rendu, une passe de Focus.
 * `make db-e2e` les joue **une fois pour tout le monde** (`tests/js/e2e/scenarios/move-et-showdown.json`,
 * 140 pas, mesurés à ~1 s), et chaque test d'ici les **reprend** par `resumeStaged()`.
 *
 * Ce que ça change de discipline, et c'est la raison d'être du parcours témoin de la task-22 :
 * **rien n'est compté en dur**. Un plateau pré-monté sert plusieurs passages, donc le premier laisse
 * la partie plus loin que l'état nommé et le suivant y **revient** — deux passages sans
 * reconstruction doivent être verts tous les deux. Chaque test reprend son état pour lui seul, ce
 * qui les rend indépendants dans les deux sens : l'ordre ne compte pas, et un test rouge n'en fait
 * pas tomber un second.
 *
 * <a id="ce-quon-eprouve"></a>
 * ## Ce que le navigateur seul peut dire
 *
 * La composition des identifiants est éprouvée sans lui (`make js-test`, `session-move.test.js`).
 * Ce qui n'a de sens qu'ici est ce qui touche au DOM et au serveur en même temps :
 *
 *  - **une unité du plateau est saisissable**, ce qui n'est pas une ligne de code mais un attribut
 *    posé à chaque état sur les cartes que le plateau dessine du côté du spectateur ;
 *  - **les Locations s'allument, et l'AIRE non** — c'est la seule différence de grammaire avec le
 *    PLAY (`move.js` `#la-regle`), et elle se voit ;
 *  - **le chemin sans souris existe et il est complet** : armer, choisir, désarmer. Trois marques du
 *    thème et zéro ligne de CSS neuve ;
 *  - **le troisième verbe du bouton unique** (347.2) — le même nœud, un autre mot, un autre
 *    identifiant, et une ligne de journal qui le prouve ;
 *  - **et depuis la task-24, la fenêtre qu'un joueur ne voit JAMAIS** : un Showdown auquel sa main
 *    n'a rien à répondre est passé par le moteur (§45-46), donc l'écran ne l'affiche pas et le
 *    journal ne porte pas sa passe. C'est une absence, et le seul endroit d'où elle se constate est
 *    une partie réelle rejouée jusque-là.
 *
 * <a id="pas-de-vrai-glisse-partout"></a>
 * ## Le glissé est dispatché pour observer, et RÉEL pour agir
 *
 * Même partage qu'à la sous-tranche 5.2 : on dispatche `dragstart` / `dragover` / `dragend` avec un
 * `DataTransfer` réel pour regarder les marques se poser et retomber, et on emploie un vrai
 * `dragTo()` pour le geste qui compte — c'est la seule façon d'éprouver que Chromium veut bien
 * **démarrer** le glissé, ce que trois événements dispatchés ne montrent jamais (`drag.js`
 * `#marques-differees` : le défaut du 2026-08-18 était invisible aux quatre parcours dispatchés).
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

/** Les TROIS états que `tests/js/e2e/scenarios/move-et-showdown.json` nomme. */
const MOVE_STATE = 'move-offert';
const FOCUS_STATE = 'showdown-focus';
const CLOSED_SHOWDOWN_STATE = 'showdown-referme';

/**
 * Les quatre cibles de dépôt du plateau (`drag.js`), dont **trois** sont des Locations.
 *
 * La quatrième est l'aire, et c'est tout ce que la 144 dit de moins que la 355.2 : un `move:` sans
 * destination n'existe pas.
 */
const DROPS = 4;
const LOCATIONS = 3;

test('144 — une unité du plateau se GLISSE vers une Location, et l’aire n’en est pas une', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, MOVE_STATE);
    const unit = await ownUnit(page, sessionId);
    const card = baseCard(page, unit.instanceId);

    // La marque est posée à chaque ÉTAT, sur ce que le plateau dessine du côté du spectateur — pas
    // sur ce que le moteur offre (`move.js` `#ses-unites`).
    await expect(card).toHaveAttribute('draggable', 'true');
    await expect(card).toHaveAttribute('role', 'button');
    await expect(page.locator('#board [data-drop]')).toHaveCount(DROPS);
    // Rien n'est allumé au repos : `.fx-drop` est la marque de RFT-UX-004, et elle suit le geste.
    await expect(page.locator('#board .fx-drop')).toHaveCount(0);

    const transfer = await page.evaluateHandle(() => new DataTransfer());
    await card.dispatchEvent('dragstart', { dataTransfer: transfer });

    // TROIS et non quatre : la Base et les deux Battlefields s'allument, l'aire non. C'est ce qui
    // distingue ce glissé de celui de la main, et c'est une règle (144.4) rendue par une absence.
    await expect(page.locator('#board .fx-drop')).toHaveCount(LOCATIONS);
    await expect(page.locator('.rb-bd__play.fx-drop')).toHaveCount(0);
    // « La source qui demande » — la marque du thème (section 30.4, UX §94), employée telle quelle.
    await expect(card).toHaveClass(/fx-source/);

    await page.locator('#board [data-battlefield="0"]').dispatchEvent('dragover', { dataTransfer: transfer });
    await expect(page.locator('#board .is-over')).toHaveCount(1);
    await expect(page.locator('#board [data-battlefield="0"]')).toHaveClass(/is-over/);

    await card.dispatchEvent('dragend', { dataTransfer: transfer });
    await expect(page.locator('#board .fx-drop')).toHaveCount(0);
    await expect(page.locator('#board .is-over')).toHaveCount(0);
    await expect(card).not.toHaveClass(/fx-source/);

    // Le vrai geste (`#pas-de-vrai-glisse-partout`). L'unité quitte la Base et rejoint la garnison
    // du Battlefield 0 — c'est le seul état que ce test affirme, et c'est celui que la 144.4 décrit.
    await card.dragTo(page.locator('#board [data-battlefield="0"]'), { timeout: 15_000 });
    await expect(card).toHaveCount(0, { timeout: 30_000 });
    await expect(garrison(page, 0, unit.instanceId)).toHaveCount(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('144 — le chemin sans souris : ARMER, choisir la destination, ou renoncer', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, MOVE_STATE);
    const unit = await ownUnit(page, sessionId);
    const card = baseCard(page, unit.instanceId);

    await card.focus();
    await expect(card).toBeFocused();
    await card.press('Enter');

    // UNE COMMANDE PAR DESTINATION, et aucune pré-choisie : c'est ce que le cadrage demandait sous
    // le nom de « panneau de sélection », rendu par les Locations elles-mêmes (`move.js`
    // `#le-clavier`).
    await expect(card).toHaveClass(/fx-source/);
    await expect(page.locator('#board [data-move-target]')).toHaveCount(LOCATIONS);
    await expect(page.locator('.rb-bd__play[data-move-target]')).toHaveCount(0);
    await expect(page.locator('#board [data-move-target]').first()).toBeFocused();
    // La destination est celle que `PlayLocation` écrit, portée par la case elle-même.
    await expect(page.locator('#board [data-battlefield="0"]')).toHaveAttribute('data-move-target', 'battlefield:0');
    await expect(page.locator(`[data-base="p1"]`).locator('xpath=ancestor::*[contains(@class,"rb-bd__slot")][1]'))
        .toHaveAttribute('data-move-target', 'base');

    // Échap RENONCE : aucune Command ne part, et le focus revient là où on l'avait pris.
    await page.keyboard.press('Escape');
    await expect(page.locator('#board [data-move-target]')).toHaveCount(0);
    await expect(page.locator('#board .fx-drop')).toHaveCount(0);
    await expect(card).toBeFocused();
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);

    // On rearme, et on choisit — l'unité part vers la destination ACTIVÉE, jamais vers la première.
    await card.press('Enter');
    const target = page.locator('#board [data-battlefield="1"]');
    await target.focus();
    await expect(target).toBeFocused();
    await target.press('Enter');

    await expect(card).toHaveCount(0, { timeout: 30_000 });
    await expect(garrison(page, 1, unit.instanceId)).toHaveCount(1);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('347.2 — le bouton unique porte son TROISIÈME verbe, et passer le Focus se consigne', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, FOCUS_STATE);

    // 310 — le plateau porte l'état du Showdown, servi et jamais dérivé (`translate.js`).
    await expect(page.locator('#board')).toHaveAttribute('data-state', /^showdown /);

    const button = page.locator('[data-end-turn]');
    await expect(button).toBeEnabled();
    // Le MÊME nœud que la 305 et la 339 — UX §41 : l'action qui permet de continuer est toujours au
    // même endroit, donc c'est le verbe qui suit `awaiting`, jamais le nombre de contrôles.
    await expect(button).toHaveText('Passer le Focus');
    await expect(button).toHaveAttribute('title', /^347\.2 —/);
    // AUCUN bandeau : `.rb-bd-turn__alert` annonce la fenêtre de Réactions (309.1.a), pas celle-ci.
    await expect(page.locator('[data-reaction-alert]')).toHaveCount(0);

    // Le compte AVANT, jamais une valeur en dur : le scénario a lui-même passé un Focus plus tôt
    // dans la partie, et un passage précédent a pu en ajouter d'autres (`#il-reprend`).
    const before = await passedFocus(page, sessionId);

    await button.click();
    await settle(page);

    // La preuve que le geste a EU LIEU se lit dans le journal et pas à l'écran — un toast survit au
    // geste suivant (§14.2), donc l'écran ne distingue pas « refusé » de « jamais parti »
    // (`_game.js`, la leçon de la sous-tranche 5.2).
    expect(await passedFocus(page, sessionId)).toBeGreaterThan(before);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);

    /* ET LA BOUCLE CONTINUE JUSQU'À LA FERMETURE (348.2) — assertion ajoutée le 2026-08-24, sur un
       défaut trouvé en partie réelle par Raulnet. Passer le Focus n'est pas la fin de la fenêtre :
       le siège CPU passe à son tour (347.2.a), puis le moteur ferme le Showdown et établit le
       contrôle. Les trois pas sont des pas du MOTEUR, donc l'écran ne les demande que si
       `projection.advance` le dit — et il valait `false`, parce que `advanceable()` recopiait la
       liste des sondes de `advance()` sans celle du Combat. Le parcours s'arrêtait sur un Showdown
       que les deux sièges venaient de passer, et rien ne le disait : il ne regardait que le
       journal.

       On l'affirme sur `data-state`, qui est `projection.state` rendu (`translate.js`) et la seule
       chose de cet écran qui dise « le Showdown est fini » — le bandeau, lui, décrit une attente. */
    await expect(page.locator('#board')).toHaveAttribute('data-state', /^neutral /, { timeout: 60_000 });
});

/**
 * <a id="le-smart-pass-a-perdu-son-plateau"></a>
 * **CE PLATEAU NE MONTRE PLUS LE SMART PASS, et c'est une MESURE de la task-128.** L'état s'appelait
 * `showdown-smart-pass` et prouvait une **absence** : la fenêtre de la 347 s'était ouverte, le siège
 * CPU y avait passé son Focus, et le siège tenu n'avait jamais été interrogé — donc le journal n'en
 * portait qu'UNE passe.
 *
 * Ce n'est plus vrai, et la règle le dit : le Smart Pass ne referme une fenêtre que si l'offre du
 * siège humain **ne porte que la passe** (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#le-smart-pass`), or `Lux Proving
 * Grounds` tient désormais deux `Stupefy` jouables en Showdown (347.1). Le siège EST interrogé, le
 * scénario répond `showdown:pass_focus`, et le journal porte **deux** passes.
 *
 * L'état a donc été renommé pour ce qu'il montre — un Showdown **refermé** —, et ce que ce parcours
 * n'éprouve plus est nommé plutôt que retiré en silence
 * (`src/Plugin/Riftbound/.agent/plateau.md#la-pile-a-perdu-son-plateau`). Ce qui le rendrait est un plateau pré-monté
 * dont la main du siège tenu n'a **rien** à jouer dans la fenêtre — un scénario, pas un producteur.
 */
test('347.2.a — le Showdown s’est refermé sur DEUX passes, et le tour est rendu au joueur', async ({ page }) => {
    const staged = await resumeStaged(page, CLOSED_SHOWDOWN_STATE);

    /* Le plateau est en Neutral Open et le bouton dit « Finir le tour » : la fenêtre de la 347 a
       bien existé et elle est CLOSE — les deux sièges ont passé leur Focus (347.2.a), le moteur a
       fermé le Showdown, et ce qui reste au siège tenu est sa Main Phase (305). */
    const { sessionId } = staged;
    await expect(page.locator('#board')).toHaveAttribute('data-state', /^neutral /);

    const button = page.locator('[data-end-turn]');
    await expect(button).toBeEnabled();
    await expect(button).toHaveText('Fin de tour');
    await expect(button).toHaveAttribute('title', /^305 —/);

    /* CE QUE LE JOURNAL PORTE, et c'est le seul endroit où « ce siège a choisi » se distingue de
       « le moteur a fait ». Le Showdown que la partie a traversé s'est refermé sur DEUX passes
       (347.2.a), et les DEUX sont consignées : celle du siège CPU, sous sa politique nommée, et
       celle du siège tenu, `decidedBy` NUL parce qu'un humain a répondu lui-même
       (`.agent/database.md`). La seconde est ce que le Smart Pass épargnait avant la task-128
       (`#le-smart-pass-a-perdu-son-plateau`).

       ON NE LIT QUE CE QUE LE SCÉNARIO A JOUÉ, et c'est `#il-reprend` appliqué au journal : un
       plateau pré-monté sert plusieurs passages et le test du 347.2 ci-dessus consigne, lui, de
       vraies passes humaines — plus loin dans la partie. Le rang du checkpoint les borne : une
       reprise n'efface rien et écrit au-dessus (task-08), donc tout ce qu'un passage ajoute porte
       un rang plus grand que l'état nommé. */
    const passes = (await journalOf(page, sessionId)).filter(
        (decision) => decision.actionId === 'showdown:pass_focus' && decision.sequence <= staged.sequence,
    );

    expect(passes, 'le Showdown traversé s’est refermé sur DEUX passes consignées').toHaveLength(2);

    const cpu = passes.find((decision) => decision.seat !== staged.seatIndex);
    const seat = passes.find((decision) => decision.seat === staged.seatIndex);

    expect(cpu, 'le siège CPU a passé').toBeDefined();
    expect(cpu.decidedBy, 'une fenêtre sans alternative ne nomme AUCUNE politique (task-115)').toBe(
        'only_legal_action',
    );
    expect(seat, 'et le siège tenu aussi, parce qu’il avait une réponse à jouer').toBeDefined();
    expect(seat.decidedBy, 'un humain a répondu lui-même, donc rien ne l’a décidé pour lui').toBeNull();
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/* ---- Repères -------------------------------------------------------------- */

/**
 * La première unité que le spectateur contrôle à sa Base, telle que la projection la DÉCRIT.
 *
 * Lue et jamais codée en dur : le checkpoint du scénario affirme déjà **quelle** carte c'est à la
 * production (`seats.0.permanents.0.instanceId`), donc un moteur qui déplacerait la partie ferait
 * rougir `make db-e2e` plutôt que ce parcours — ce qui est l'ordre dans lequel on veut l'apprendre.
 */
async function ownUnit(page, sessionId) {
    const projection = await projectionOf(page, sessionId);
    const seat = projection.seats.find((row) => row.index === projection.viewerSeat);
    const unit = (seat?.permanents ?? [])[0] ?? null;

    expect(unit, 'l’état « move-offert » doit porter une unité à la Base du siège tenu').not.toBeNull();

    return unit;
}

/** La carte à la Base du spectateur — le siège 0 est en bas, quel que soit celui qu'on tient. */
function baseCard(page, instanceId) {
    return page.locator(`[data-base="p1"] [data-instance-id="${instanceId}"]`);
}

/** La garnison du spectateur à un Battlefield — `[data-strip]`, posé par `board.js`. */
function garrison(page, index, instanceId) {
    return page.locator(
        `#board [data-battlefield="${index}"] [data-strip="p1"] [data-instance-id="${instanceId}"]`,
    );
}

/**
 * Combien de passes de Focus le journal de cette partie porte.
 *
 * <a id="il-ne-compte-plus-tout"></a>
 * **Il ne compte que les passes DÉCIDÉES depuis la task-24**, et c'est le contrat plutôt qu'une
 * limite : le Smart Pass du Showdown (§45-46) n'écrit aucune ligne, donc une fenêtre que le moteur
 * a refermée pour un siège est invisible ici. C'est ce qui rend le test ci-dessus possible — il
 * mesure exactement cette absence — et ce qui garde l'assertion du 347.2 juste : le clic d'un
 * joueur, lui, se consigne toujours.
 */
async function passedFocus(page, sessionId) {
    const journal = await journalOf(page, sessionId);

    return journal.filter((decision) => decision.actionId === 'showdown:pass_focus').length;
}
