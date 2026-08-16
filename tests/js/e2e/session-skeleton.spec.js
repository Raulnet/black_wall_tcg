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
 *     est face visible, celle d'en face en dos, et **rien n'est cliquable** — la tranche 1 n'offre
 *     aucun geste, et un bouton qui apparaîtrait serait une décision qui a fui dans le navigateur.
 *
 * Ce qu'elles ne regardent PAS, et pour cause : le mulligan (tranche 2), le journal, le Trash, le
 * retour arrière et la Chain (tranche 8). Leurs hôtes sont servis vides et le restent.
 */

import { expect, test } from '@playwright/test';

import { startGame } from './_game.js';

/**
 * La boucle de pas est-elle au repos ?
 *
 * `[data-driving]` est posé par la vue tant qu'elle demande des pas au moteur (`session/main.js`).
 * L'attendre plutôt qu'un délai est ce qui rend ce parcours mesurable : cliquer entre deux pas
 * ferait tomber le geste dans le garde du double envoi, et un `waitForTimeout` mesurerait le
 * timeout au lieu de la partie.
 */
async function settle(page) {
    await expect(page.locator('[data-turn-actions]:not([data-driving])')).toBeVisible({ timeout: 120_000 });
}

/**
 * Ce parcours-ci est LONG, et son coût est mesuré plutôt que subi.
 *
 * Mesuré le 2026-08-16 : **45 relances, jusqu'à T46, en 423 secondes** — soit une partie entière,
 * ~600 pas, à ~0,7 s le pas. L'essentiel est le serveur (un `POST /advance` écrit un snapshot et
 * fait tourner le moteur, un `GET /state` relit tout), pas le navigateur : la boucle demande DEUX
 * requêtes par pas, et c'est le prix de l'invariant « `GET /state` est le seul chemin par lequel un
 * état atteint l'écran » — la réponse d'`advance` ne porte pas les Battlefields, et s'en servir
 * donnerait deux sérialisations du même plateau dont une seule serait éprouvée.
 *
 * Le plafond est posé à quinze minutes, soit un peu plus du double du mesuré : assez pour qu'une
 * partie plus longue passe (la roadmap en mesure jusqu'à 78 demi-tours), assez serré pour qu'une
 * boucle qui ne s'arrête plus échoue au lieu de tourner. Le défaut de `playwright.config.js` (cinq
 * minutes) est gardé pour tout le reste.
 */
test('une partie CPU contre CPU se rend, puis se déroule d’un tour à la fois jusqu’à sa fin', async ({ page }) => {
    test.setTimeout(900_000);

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

    // Et la ligne d'attente le dit avec le mot du moteur : `none`, qui n'a ni siège ni règle.
    await expect(page.locator('[data-awaiting]')).toContainText('none');
    await expect(page.locator('[data-awaiting] .rb-ruleref')).toHaveCount(0);

    // Aucune erreur en chemin : la boîte du gabarit est restée cachée.
    await expect(page.locator('[data-board-error]')).toBeHidden();
});

test('un siège humain voit sa main, lit ce qu’on attend de lui, et n’a rien à cliquer', async ({ page }) => {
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

    /* ---- RIEN N'EST CLIQUABLE ---------------------------------------------------------------- */

    // Aucune marque « jouable » : le thème ne la connaît que sous sa forme négative, et la poser
    // demanderait de lire `legalActions` — ce que ce dossier ne fait nulle part.
    await expect(page.locator('[data-playable]')).toHaveCount(0);
    // Aucun bouton d'action de jeu : la tranche 1 n'en offre aucun, et le seul bouton du bandeau
    // (« Tour suivant ») est du rythme, pas une Command.
    await expect(page.locator('[data-action-id]')).toHaveCount(0);
    // Les hôtes des tranches suivantes sont servis vides et le restent.
    await expect(page.locator('[data-mulligan]')).toBeHidden();
    await expect(page.locator('[data-chain]')).toBeHidden();
    await expect(page.locator('[data-journal]')).toBeEmpty();
    await expect(page.locator('[data-rollback-open]')).toBeDisabled();
    // Une carte reste CONSULTABLE, ce qui n'est pas un geste de jeu (UX §14) : c'est le seul
    // attribut d'interaction que la tranche 1 pose, et il ouvre la fiche, pas la partie.
    await expect(page.locator('[data-hand="p1"] [data-card-preview]').first()).toBeVisible();
});
