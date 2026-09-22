/*
 * LE SQUELETTE DE LA VUE DE PARTIE — voir la partie vivre, sans aucun geste de jeu.
 *
 * Tranche 1 de la task-19. Le JS du plateau a été supprimé en entier le 2026-08-16 (décision
 * Raulnet) et revient interaction par interaction, sur un principe unique : **le JS rend et envoie
 * un geste, il ne décide rien**. Cette spécification est ce qui constate la première moitié — il
 * rend — et surtout ce qui constate que la seconde n'a pas commencé sans qu'on le demande.
 *
 * Deux parcours, choisis pour se répondre :
 *
 *  a. **CPU contre CPU** (zéro siège humain — une partie valide, `.agent/routing.md`) : personne
 *     n'a rien à décider, donc la partie se déroule entièrement au bouton « Tour suivant ». C'est
 *     le seul parcours qui éprouve la boucle de bout en bout, et le seul qui mesure ce qu'un tour
 *     coûte ;
 *  b. **un humain au siège 0** : la partie s'arrête d'elle-même sur la 117, la main du spectateur
 *     est face visible, celle d'en face en dos, et **le PLATEAU n'offre rien** — aucun geste de jeu,
 *     et un bouton qui y apparaîtrait serait une décision qui a fui dans le navigateur.
 *
 * **Le second parcours a été AMENDÉ par la tranche 2**, et l'amendement est une mesure et non une
 * concession : il affirmait « rien n'est cliquable », ce qui a cessé d'être vrai le jour où la 117 a
 * eu sa modale. Ce qui reste vrai — et qui était l'énoncé réel — est que le **plateau** n'offre
 * aucun geste : pas de `[data-playable]`, pas d'action de jeu. La modale, elle, est éprouvée par
 * `session-mulligan.spec.js`, qui n'existait pas quand ces lignes ont été écrites.
 *
 * Ce qu'elles ne regardent PAS, et pour cause : le journal, le Trash, le retour arrière et la Chain
 * (tranche 8). Leurs hôtes sont servis vides et le restent.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, projectionOf, settle, startGame } from './_game.js';

/**
 * Ce parcours-ci est LONG, et son coût est mesuré plutôt que subi.
 *
 * Mesuré le 2026-08-16 : **45 relances, jusqu'à T46, en 423 secondes**. L'essentiel est le serveur
 * (un `POST /advance` écrit un snapshot et fait tourner le moteur, un `GET /state` relit tout), pas
 * le navigateur : la boucle demande DEUX requêtes par pas, et c'est le prix de l'invariant
 * « `GET /state` est le seul chemin par lequel un état atteint l'écran » — la réponse d'`advance`
 * ne porte pas les Battlefields, et s'en servir donnerait deux sérialisations du même plateau dont
 * une seule serait éprouvée.
 *
 * <a id="ce-chiffre-etait-faux"></a>
 * **⚠️ CE CHIFFRE-LÀ N'ÉTAIT PAS UNE PARTIE ENTIÈRE, et il a été publié comme telle pendant huit
 * jours** (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#long-etait-vert-sur-un-gel`). Les 45 relances étaient le **point de
 * gel** de cette partie et non sa fin : `projection.advance` mentait sur un Showdown que les deux
 * sièges venaient de passer, le bouton s'éteignait, et ce parcours concluait « finie » — la session
 * est en base `in_progress`, 474 snapshots, jamais conclue. C'est pour ça que ce fichier assère
 * désormais `lifecycle === 'finished'` : les trois assertions qui l'entourent sont satisfaites par
 * un gel, celle-là non.
 *
 * **Remesuré le 2026-08-24, correctif en place, même graine 4212 : 70 relances, jusqu'à T71, en
 * 1 106 secondes**, et la partie se **conclut**. Le plafond suit la mesure et garde son ratio —
 * quarante minutes, un peu plus du double : assez pour qu'une partie plus longue passe (la roadmap
 * en mesure jusqu'à 78 demi-tours), assez serré pour qu'une boucle qui ne s'arrête plus échoue au
 * lieu de tourner. Le défaut de `playwright.config.js` (cinq minutes) est gardé pour tout le reste.
 *
 * **Ce que ça coûte est nommé** : `make js-e2e-full` passe de ~15 min à ~27 min, et la totalité de
 * l'écart est ce parcours. `make js-e2e` n'est pas touché d'une seconde — il l'exclut.
 *
 * **`@long` le sort du geste quotidien depuis le 2026-08-21** (décision Raulnet, sur un coût
 * constaté — la suite entière venait de mesurer 13,7 min, dont 8,5 pour ce fichier) : `make
 * js-e2e` l'exclut par `--grep-invert`, et `make js-e2e-full` — le signal d'avant-merge — reste le
 * seul à le jouer. Le tag est dans le TITRE parce que c'est ce que le filtre lit ; le déplacer
 * casserait l'exclusion en silence, donc il ne se retire qu'avec la cible qui le nomme.
 */
test('@long une partie CPU contre CPU se rend, puis se déroule d’un tour à la fois jusqu’à sa fin', async ({ page }) => {
    test.setTimeout(2_400_000);

    const sessionId = await startGame(page, { label: 'skeleton cpu', seed: 4212, controllers: ['cpu', 'cpu'] });

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    /* ---- Ce que l'ouverture rend ------------------------------------------------------------ */

    // Les deux mains sont là, et **les deux sont en dos** : la projection ne décrit la main de
    // personne quand personne ne regarde depuis un siège (108.7, 128), donc les deux éventails sont
    // des comptes. C'est la donnée qui décide de ce qu'on voit, jamais la position.
    for (const side of ['p1', 'p2']) {
        const cards = page.locator(`[data-hand="${side}"] .rb-bd-hand__card`);
        await expect(cards.first()).toBeVisible();
        expect(await cards.count(), `la main ${side} est vide`).toBeGreaterThan(0);
        expect(await page.locator(`[data-hand="${side}"] .rb-bd__face--img`).count()).toBe(0);
    }

    // Le compteur de tour, la séquence de phases, et la case courante — le vocabulaire vient du
    // moteur (`turn.phases`), donc six segments et pas les sept de la maquette.
    await expect(page.locator('[data-turn]')).toHaveText(/^T\d+$/);
    await expect(page.locator('[data-phases] .rb-phase')).toHaveCount(6);
    await expect(page.locator('[data-phases] .rb-phase.is-current')).toHaveCount(1);
    // Les quatre premières par leur initiale, les deux dernières en toutes lettres (décision
    // d'affichage de Raulnet, 2026-08-16) — et le nom complet reste porté par `title`.
    await expect(page.locator('[data-phases] .rb-phase').first()).toHaveText('A');
    await expect(page.locator('[data-phases] .rb-phase').first()).toHaveAttribute('title', 'Awaken');
    await expect(page.locator('[data-phases] .rb-phase').nth(4)).toHaveText('Main');

    // Rule 310 — les quatre valeurs de la règle, en deux mots, dérivées de `projection.state`.
    await expect(page.locator('#board')).toHaveAttribute('data-state', /^(neutral|showdown) (open|closed)$/);

    // Les deux battlefields du Duel, avec leur illustration.
    await expect(page.locator('#board')).toHaveAttribute('data-battlefields', '2');
    await expect(page.locator('[data-battlefields-host] .rb-bd__bfcard img')).toHaveCount(2);

    // La piste de score : 194.3 pose le seuil à 8 et 194.3.a le laisse altérer, donc la longueur
    // vient de la partie — huit crans par siège plus la case de fin.
    await expect(page.locator('[data-rail] .rb-bd__goal')).toHaveCount(1);
    await expect(page.locator('[data-rail] .rb-bd__tick')).toHaveCount(16);

    // La Legend et le Chosen Champion de chaque siège, servis par la projection comme identifiants
    // de corpus — l'illustration vient donc du corpus et non d'une convention de nom côté écran.
    for (const side of ['p1', 'p2']) {
        await expect(page.locator(`[data-zone="legend"][data-side="${side}"] img`)).toHaveCount(1);
        await expect(page.locator(`[data-zone="champion"][data-side="${side}"] img`)).toHaveCount(1);
    }

    // Le premier tour a channelé ses runes (315.3.b), donc la zone des runes de CELUI QUI L'A JOUÉ
    // n'est plus vide. Le côté n'est pas asserté : le premier joueur est tiré au sort (115), et
    // nommer `p1` ferait dépendre ce parcours de la graine plutôt que du rendu. Le compteur de la
    // rangée est la SEULE lecture des ressources de l'écran depuis que le Rune Pool `.rb-bd__res` a
    // été retiré du gabarit (décision Raulnet, 2026-08-16).
    expect(await page.locator('[data-runes] .rb-bd__face').count()).toBeGreaterThan(0);
    await expect(page.locator('[data-runes-exhausted="p1"] .rb-runes__n')).toHaveText(/^\d+\/\d+$/);
    await expect(page.locator('[data-runes-recycled="p1"] [data-pair] .rb-runes__dom').first()).toBeVisible();
    // Le bloc supprimé ne revient par aucun chemin.
    await expect(page.locator('.rb-bd__res, [data-energy], [data-power]')).toHaveCount(0);

    /* ---- La boucle, un tour à la fois -------------------------------------------------------- */

    const started = Date.now();
    let turns = 0;

    // La borne existe pour que ce parcours échoue au lieu de tourner : la roadmap mesure 19 à 78
    // demi-tours par partie CPU contre CPU (`#duree-cpu-16`), donc 300 est très au-dessus de ce
    // qu'une partie peut demander et très en-dessous d'une boucle infinie.
    while (await page.locator('[data-resume]').count() > 0 && turns < 300) {
        await page.locator('[data-resume]').click();
        turns++;
        await settle(page);
    }

    const seconds = ((Date.now() - started) / 1000).toFixed(1);
    const lastTurn = await page.locator('[data-turn]').textContent();
    console.log(`partie CPU/CPU #${sessionId} : ${turns} relances, ${lastTurn}, ${seconds} s`);

    // Elle s'est réellement déroulée, et elle s'est réellement arrêtée : plus de bouton, donc plus
    // de pas — `projection.advance` est LU, jamais déduit, et une partie finie n'en offre pas.
    expect(turns).toBeGreaterThan(1);
    expect(turns).toBeLessThan(300);
    await expect(page.locator('[data-resume]')).toHaveCount(0);

    /* ELLE S'EST ARRÊTÉE PARCE QU'ELLE EST FINIE, ET NON PARCE QUE LE MOTEUR A PERDU LE FIL —
       assertion ajoutée le 2026-08-24, et c'est la seule de ce fichier qui ait déjà attrapé
       quelque chose de rétroactif (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#long-etait-vert-sur-un-gel`).

       Les trois assertions ci-dessus sont **satisfaites par un GEL** : un Showdown que les deux
       sièges ont passé ne laisse personne tenir le Focus, donc `awaitedSeat()` rend `null`, donc
       la ligne d'attente dit `none` sans règle et le bouton s'éteint — exactement ce que dit une
       partie gagnée. C'est arrivé, et pendant huit jours : le « 45 relances, jusqu'à T46 » que la
       task-17 a mesuré et que le `CLAUDE.md` publie était le POINT DE GEL de cette partie, pas sa
       fin — la session est en base `in_progress`, 474 snapshots, jamais conclue.

       `lifecycle` est le seul champ qui sépare les deux, et il vient du workflow (472, `conclude`)
       et non du plateau. On le lit sur la projection plutôt qu'à l'écran, pour la raison de
       `_game.js` : ce que le serveur sait et ce qui est peint sont deux étages, et le titre de ce
       parcours parle du premier. */
    expect((await projectionOf(page, sessionId)).lifecycle,
        'la partie doit être CONCLUE (472) et non arrêtée en chemin').toBe('finished');

    // Et la ligne d'attente le dit avec le mot du moteur : `none`, qui n'a ni siège ni règle.
    await expect(page.locator('[data-awaiting]')).toContainText('none');
    await expect(page.locator('[data-awaiting] .rb-ruleref')).toHaveCount(0);

    // Aucune erreur en chemin : la pile de toasts est restée vide, quarante-cinq relances durant.
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('un siège humain voit sa main, lit ce qu’on attend de lui, et le plateau ne lui offre rien', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'skeleton human', seed: 4213, controllers: ['human', 'cpu'] });

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    // La main du spectateur est FACE VISIBLE, celle d'en face en dos. Ce n'est pas la moitié basse
    // qui décide : c'est la projection, qui ne décrit que la main de celui qui regarde (108.7, 128).
    expect(await page.locator('[data-hand="p1"] .rb-bd__face--img').count()).toBeGreaterThan(0);
    expect(await page.locator('[data-hand="p2"] .rb-bd__face--img').count()).toBe(0);
    expect(await page.locator('[data-hand="p2"] .rb-bd-hand__card').count()).toBeGreaterThan(0);

    // La ligne d'attente, mot pour mot : le `kind` du moteur et sa règle. Elle n'est pas traduite —
    // `mulligan` est un identifiant qu'un joueur peut chercher dans `AwaitingKind` ou dans la
    // roadmap, et une phrase d'écran couperait ce fil.
    await expect(page.locator('[data-awaiting]')).toContainText('mulligan');
    await expect(page.locator('[data-awaiting] .rb-ruleref')).toHaveText('117');

    // La séquence de phases est ici AUSSI, et pas seulement dans le parcours long : c'est le repère
    // le moins cher à éprouver et le plus facile à casser en silence — une phase de moins, ou une
    // initiale qui déborde sur `Main`, ne lève rien et ne se voit qu'à l'écran.
    await expect(page.locator('[data-phases] .rb-phase')).toHaveCount(6);
    await expect(page.locator('[data-phases] .rb-phase').nth(4)).toHaveText('Main');
    await expect(page.locator('[data-phases] .rb-phase').nth(5)).toHaveText('Ending');

    // Le moteur n'a rien à faire seul : un siège humain est attendu, donc pas de « Tour suivant ».
    await expect(page.locator('[data-resume]')).toHaveCount(0);

    /* ---- LE PLATEAU N'OFFRE RIEN ------------------------------------------------------------- */

    // Aucune marque « jouable » : le thème ne la connaît que sous sa forme négative, et la poser
    // demanderait de lire `legalActions` — ce que ce dossier ne fait nulle part.
    await expect(page.locator('[data-playable]')).toHaveCount(0);
    // Aucun bouton d'action de jeu dans le CADRE : le seul bouton du bandeau (« Tour suivant ») est
    // du rythme, pas une Command, et la 117 se joue dans sa modale, hors du plateau.
    await expect(page.locator('#board [data-action-id]')).toHaveCount(0);
    // Les hôtes de la Chain et du journal sont servis vides et le restent : la Chain est vide (le
    // siège n'a rien joué) et le journal ne se lit qu'à l'OUVERTURE du tiroir (`journal.js`
    // `#a-louverture`), qui n'a pas eu lieu.
    await expect(page.locator('[data-chain]')).toBeHidden();
    await expect(page.locator('[data-journal]')).toBeEmpty();
    // **LE BOUTON DE REPRISE S'ALLUME DEPUIS LA TRANCHE 8**, et cette assertion a été RETOURNÉE le
    // 2026-08-24. Elle disait « il reste éteint », ce qui était vrai tant que rien ne l'allumait ;
    // il s'allume maintenant dès qu'un point de reprise existe, et c'est le cas ici — la partie a
    // franchi son Mulligan, donc son premier état n'est plus le courant
    // (`rollback.js` `#une-fois-allume`). Ce n'est PAS une offre de jeu : reprendre agit sur la
    // PARTIE et non sur le jeu, et c'est pour ça que la colonne d'outils est un composant à part.
    await expect(page.locator('[data-rollback-open]')).toBeEnabled();
    // Une carte reste CONSULTABLE, ce qui n'est pas un geste de jeu (UX §14) — mais **plus au
    // clic**, et cette assertion a dû être AMENDÉE par la tranche 4 (décision Raulnet) : sur le
    // plateau un clic est un geste de jeu, et `data-card-preview` faisait ouvrir la modale
    // par-dessus. Ce qui rend une carte consultable est désormais `data-card-id`, que la touche `I`
    // lit sur la carte survolée ou focalisée — les deux moitiés sont éprouvées par
    // `session-preview.spec.js`, ici on tient l'invariant du squelette : la carte est DÉSIGNABLE.
    await expect(page.locator('[data-hand="p1"] [data-card-id]').first()).toBeAttached();
    await expect(page.locator('[data-card-preview]')).toHaveCount(0);
});

/**
 * F10 range le bandeau — le seul raccourci de cet écran, et le SEUL geste du plateau qui ne parle
 * à personne : il bascule une classe sur `body`, et `--app-chrome` fait le reste.
 *
 * Il ne faisait plus rien depuis la suppression du 2026-08-16 (constaté par Raulnet) : la bascule
 * vivait dans `session-play.js`. Ce parcours est ce qui empêchera de le reperdre — et il éprouve
 * les DEUX moitiés à la fois, ce qui est le point de l'équilibre haut/bas posé le même jour : une
 * seule variable commande le bandeau du haut ET l'épaisseur qui l'équilibre en bas, donc replier
 * doit rendre au cadre les deux d'un seul coup.
 *
 * La hauteur est mesurée plutôt que la variable : `--bd-h` est un `min()` non résolu dans la
 * feuille, et son autre terme dépend de la LARGEUR — c'est d'ailleurs lui qui borne la croissance
 * ici (le cadre passe de 788 à 882 px en 1600×900, pas de 788 à 900). On éprouve donc « ça grandit
 * et le bandeau ne prend plus de place », jamais un nombre de pixels qui dépendrait du viewport.
 */
test('F10 replie le bandeau ET l’épaisseur qui l’équilibre, d’un seul geste', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'skeleton f10', seed: 4214, controllers: ['cpu', 'cpu'] });

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    const frame = () => page.locator('#board').boundingBox();
    const opened = await frame();

    // L'ÉQUILIBRE HAUT/BAS (décision d'affichage de Raulnet, 2026-08-16) : le cadre commence sous le
    // bandeau et il ne touche PLUS le bas de la fenêtre. L'assertion est une comparaison des deux
    // épaisseurs et pas un nombre de pixels — c'est l'énoncé lui-même, et ça reste vrai à tout
    // viewport. Mesuré en 1600×900 : 49 px au-dessus, 63 en dessous (le budget `--app-chrome` vaut
    // 56 et le bandeau se rend en 49, d'où les 7 px de mou qui tombent en bas).
    expect(opened.y).toBeGreaterThan(0);
    expect(page.viewportSize().height - (opened.y + opened.height)).toBeGreaterThanOrEqual(opened.y);

    await page.keyboard.press('F10');
    await expect(page.locator('body.is-chrome-hidden')).toHaveCount(1);
    // On attend la FIN du repli et non son début : le bandeau anime son `max-height`, donc lire la
    // géométrie dès que la classe est posée mesurerait le milieu de la transition. La position est
    // ce qu'on attend — elle a une valeur d'arrivée exacte (0), là où la hauteur du cadre est bornée
    // par la largeur et n'en a pas.
    await expect.poll(async () => Math.round((await frame()).y)).toBe(0);
    expect((await frame()).height).toBeGreaterThan(opened.height);

    await page.keyboard.press('F10');
    await expect(page.locator('body.is-chrome-hidden')).toHaveCount(0);
    await expect.poll(async () => Math.round((await frame()).y)).toBe(Math.round(opened.y));
    expect(Math.round((await frame()).height)).toBe(Math.round(opened.height));
});

/**
 * F9 RANGE CE QUI RECOUVRE LE PLATEAU — les deux mains et le panneau de tour (2026-08-25, demande
 * de Raulnet).
 *
 * Le voisin du parcours ci-dessus, et la deuxième moitié du même besoin : F10 replie le chrome
 * **autour** du cadre, F9 les overlays **posés dessus**, F11 passe en plein écran et n'est lié par
 * personne (`src/Plugin/Riftbound/.agent/plateau.md#touches`). Il est ici pour la raison qui y range déjà F10 — ce n'est
 * **aucun** geste de jeu : rien n'est envoyé, aucun état n'est lu, et la partie qu'on ouvre pourrait
 * être n'importe laquelle.
 *
 * Ce parcours est ce qui empêche de reperdre le geste **une seconde fois** : il a existé sur la
 * barre d'espace, il est parti avec tout le JS du plateau le 2026-08-16, et le CSS qui le dessine a
 * survécu neuf jours sans producteur. Personne ne l'a vu.
 *
 * **Trois choses, et la troisième est celle qui fait le test.** La classe se pose sur les trois
 * overlays, elle se retire au second appui, et **une main rangée ne reçoit plus rien** — sans quoi
 * on aurait un plateau « dégagé » sur lequel un glissé partirait encore d'une carte invisible. La
 * lecture est faite sur la CARTE et pas sur l'éventail : `.rb-bd-hand` est déjà à
 * `pointer-events: none` au repos (le cadre ne capte rien, c'est le plateau qu'on vise entre deux
 * cartes) et ce sont les cartes qui le remettent à `auto` — donc c'est là, et là seulement, que la
 * question se pose.
 */
test('F9 range les deux mains et le panneau de tour, et une main rangée ne reçoit plus rien', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'skeleton f9', seed: 4220, controllers: ['human', 'cpu'] });

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    const overlays = ['[data-hand="p1"]', '[data-hand="p2"]', '[data-turn-actions]'];

    // L'état de départ : les trois sont là, et aucun n'est rangé.
    for (const selector of overlays) {
        await expect(page.locator(selector)).toHaveCount(1);
        await expect(page.locator(`${selector}.is-hidden`)).toHaveCount(0);
    }

    await page.keyboard.press('F9');

    // Un seul geste pour les trois : la question du joueur est « montre-moi le plateau », pas
    // « montre-moi le plateau sauf ce coin ».
    for (const selector of overlays) {
        await expect(page.locator(`${selector}.is-hidden`)).toHaveCount(1);
    }

    // ET LA MAIN RANGÉE NE CAPTE PLUS RIEN. C'est mesuré sur la carte, seul nœud de l'éventail à
    // porter `pointer-events: auto` — un `none` posé sur le conteneur seul serait défait par elle.
    const captures = await page.evaluate(() => [...document.querySelectorAll('[data-hand="p1"] .rb-bd-hand__card')]
        .map((card) => getComputedStyle(card).pointerEvents));
    expect(captures.length, 'la main du spectateur est vide : le parcours ne mesure rien').toBeGreaterThan(0);
    expect([...new Set(captures)], 'une carte de main rangée reste saisissable').toEqual(['none']);

    // Un second appui rend tout — un appui range, un autre montre, jamais un maintien.
    await page.keyboard.press('F9');
    for (const selector of overlays) {
        await expect(page.locator(`${selector}.is-hidden`)).toHaveCount(0);
    }
    const restored = await page.evaluate(() => getComputedStyle(
        document.querySelector('[data-hand="p1"] .rb-bd-hand__card'),
    ).pointerEvents);
    expect(restored, 'la main rendue doit redevenir saisissable').toBe('auto');
});

/**
 * LA MAIN NE SE RECONSTRUIT PAS À CHAQUE PAS — correctif du 2026-08-16 (défaut constaté en
 * navigateur par Raulnet).
 *
 * À chaque changement d'état — donc cinq fois entre l'Awaken Phase et la Main Phase (315.1 à
 * 315.4) — l'éventail se **redéployait** : `PlayerHand.render()` vidait la main et recréait tous
 * ses nœuds, si bien qu'une carte présente depuis dix états était, à l'écran, une carte qui venait
 * d'arriver.
 *
 * **La preuve est l'IDENTITÉ du nœud, et pas l'absence d'animation.** Compter les transitions ne
 * dirait rien : l'éventail change bel et bien de forme quand une carte est piochée, et les cartes
 * gardées DOIVENT alors glisser vers leur nouvelle place. Ce qui doit être vrai est plus simple et
 * plus fort — le nœud est le même objet DOM. On le marque d'une propriété que rien ne sérialise
 * (donc qu'aucun rendu ne peut recopier par accident) et on le cherche après un tour entier.
 *
 * `#0` est la clef d'un dos (une partie CPU contre CPU ne décrit aucune main), et c'est le pire cas
 * pour ce test : le rang est la clef la plus facile à faire changer par mégarde.
 */
test('la main garde ses nœuds d’un pas à l’autre — l’éventail ne se redéploie plus', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'skeleton hand', seed: 4215, controllers: ['cpu', 'cpu'] });

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    const marked = await page.evaluate(() => {
        const card = document.querySelector('[data-hand="p1"] .rb-bd-hand__card');
        card.__probe = 'tranche-1';

        return document.querySelectorAll('[data-hand="p1"] .rb-bd-hand__card').length;
    });
    expect(marked).toBeGreaterThan(0);

    // Un tour entier, donc une dizaine d'états : readier, channeler, piocher, la Main Phase du
    // siège CPU, la fin du tour. La main GRANDIT en chemin (413.2.a), ce qui est exactement le cas
    // où un rendu naïf se croirait obligé de tout refaire.
    await page.locator('[data-resume]').click();
    await settle(page);

    const after = await page.evaluate(() => {
        const cards = [...document.querySelectorAll('[data-hand="p1"] .rb-bd-hand__card')];

        return { count: cards.length, survived: cards.some((card) => card.__probe === 'tranche-1') };
    });

    expect(after.count).toBeGreaterThan(0);
    expect(after.survived, 'le nœud de la première carte a été recréé : la main se reconstruit').toBe(true);
});

/**
 * L'AIDE — les touches du plateau, dans la seule modale de cet écran qui ne parle pas de la partie
 * (2026-08-24, demande de Raulnet).
 *
 * Elle est éprouvée ici plutôt que dans un fichier à elle pour la raison qui range déjà F10 dans ce
 * parcours : ce n'est **aucun** geste de jeu — rien n'est envoyé, aucun état n'est lu, et la partie
 * qu'on ouvre pourrait être n'importe laquelle. C'est du squelette, au sens exact où ce fichier
 * emploie le mot.
 *
 * Trois choses et pas une de plus, chacune parce qu'elle peut casser sans que rien d'autre ne le
 * dise : le bouton est **actif au chargement** (son voisin ↺ ne l'est pas, et confondre les deux
 * éteindrait une aide qui n'a aucune condition), la modale **s'ouvre** avec sa première ligne, et
 * **`Échap` la referme**. La dernière n'est pas gratuite : la modale partagée de l'aperçu a dû
 * retirer son `fade` sur cette page parce que Bootstrap n'y finissait jamais son ouverture, donc ni
 * `Échap` ni `hide()` ne la refermaient (`preview.js` `#louverture-doit-finir`). Celle-ci avait le
 * même défaut et s'écrit donc sans `fade` — et c'est cette assertion-là qui le vérifie. Celle du
 * retour arrière l'a reçue le 2026-08-25, dans son propre parcours (`session-read.spec.js`) : les
 * trois modales de cet écran sont contournées une à une, aucune ne l'est à la source.
 *
 * Ce qu'elle NE vérifie pas ici : que chaque touche annoncée existe. C'est un renvoi croisé entre le
 * gabarit et les modules, qu'aucune exécution ne peut voir —
 * `SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()` le tient.
 */
test('l’aide s’ouvre depuis la colonne d’outils, et Échap la referme', async ({ page }) => {
    const sessionId = await startGame(page, { label: 'skeleton help', seed: 4219, controllers: ['cpu', 'cpu'] });

    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    // Actif tout de suite : l'aide n'a aucune condition, là où ↺ attend qu'un tour ait été joué.
    const open = page.locator('[data-help-open]');
    await expect(open).toBeEnabled();

    const modal = page.locator('#help-modal');
    await expect(modal).toBeHidden();

    await open.click();

    await expect(modal).toBeVisible();
    // La ligne `I` — celle qui existe parce que la consultation a changé de porte le 2026-08-16.
    await expect(modal.locator('kbd', { hasText: /^I$/ }).first()).toBeVisible();
    await expect(modal).toContainText('détail de la carte survolée ou focalisée');

    await page.keyboard.press('Escape');
    await expect(modal).toBeHidden();
});
