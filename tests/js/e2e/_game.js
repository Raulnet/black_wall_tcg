/*
 * MONTER UNE PARTIE RÉELLE, ET LA CONDUIRE JUSQU'À LA MAIN PHASE.
 *
 * Tout ce qui est ici passe par les chemins que le projet possède déjà : `POST /api/sessions` pour
 * monter, `/sessions/{id}` pour regarder, et **rien d'autre**. Aucun raccourci de base de données,
 * aucun état fabriqué — un test qui monterait un plateau à la main éprouverait un plateau que
 * personne ne joue.
 *
 * <a id="etiquetage"></a>
 * ## Les parties restent, et se reconnaissent
 *
 * ⚖️ de la task-17 : les parties d'e2e sont **gardées et étiquetées**. Chaque partie porte `e2e:`
 * dans son `matchId` et dans le nom de ses deux sièges, ce qui la rend reconnaissable dans
 * `/sessions` sans rien supprimer. Ce n'est pas de la propreté remise à plus tard : supprimer des
 * snapshots serait la première entorse à « ne rien élaguer » (task-08), et un `DELETE` dans un test
 * est la ligne qu'on regrette le jour où elle vise une partie qu'un humain a jouée.
 *
 * <a id="les-decks"></a>
 * ## Pourquoi CES deux decks
 *
 * `Lux Proving Grounds` porte des cartes que le moteur sait exécuter ; `Zed Champion Deck` n'en
 * porte **aucune** (`.agent/roadmap.md#duree-cpu`), donc une partie qui l'assoirait au siège humain
 * n'offrirait jamais de carte à glisser et le test échouerait pour une raison qui n'est pas la
 * sienne. Les identifiants sont résolus par NOM à l'exécution : `{jeu}:decks:import` réécrit les
 * listes à chaque `make db`, donc un identifiant en dur pointerait un jour ailleurs.
 */

import { expect } from '@playwright/test';

/** Le préfixe qui rend une partie d'e2e reconnaissable — voir « [étiquetage](#etiquetage) ». */
export const TAG = 'e2e:';

/** Le deck du siège humain : il porte des cartes exécutables — voir « [les decks](#les-decks) ». */
export const HUMAN_DECK = 'Lux Proving Grounds';

/** Celui d'en face. Il en porte aussi, donc les deux camps agissent. */
export const CPU_DECK = 'Garen Proving Grounds';

/**
 * Monte une partie et rend son identifiant.
 *
 * Le siège **0** est l'humain, et ce n'est pas indifférent : `render()` range le siège 0 en bas du
 * plateau quel que soit celui qu'on tient, donc le siège 0 est celui dont la main est `[data-hand="p1"]`
 * — la moitié interactive. Le siège humain reçoit l'utilisateur de la requête et n'est jamais nommé
 * dans le payload (`.agent/routing.md`).
 *
 * @param {import('@playwright/test').Page} page
 * @param {{label: string, seed?: number}} options
 * @returns {Promise<number>}
 */
export async function startGame(page, { label, seed }) {
    const decks = await deckIds(page, [HUMAN_DECK, CPU_DECK]);

    const response = await page.request.post('/api/sessions', {
        data: {
            seats: [
                { deck: decks[HUMAN_DECK], controller: 'human', name: `${TAG}${label} player` },
                { deck: decks[CPU_DECK], controller: 'cpu', name: `${TAG}${label} cpu` },
            ],
            // Une graine fixée rend la partie rejouable à l'identique — ce que la modale du
            // mulligan affiche, et ce dont ce dossier se sert pour que deux passages voient la même
            // main. `undefined` laisse le Core en tirer une.
            seed,
            matchId: `${TAG}${label}`,
        },
    });

    expect(response.status(), await response.text()).toBe(201);

    const body = await response.json();

    return body.data.sessionId;
}

/**
 * Les identifiants des decks nommés, lus dans la page `/decks`.
 *
 * Par le HTML et non par une requête SQL : ce dossier n'a aucun accès à la base, et c'est très
 * bien — un test d'interface qui interrogerait Postgres pourrait passer sur des données qu'aucun
 * écran ne montre.
 *
 * @param {import('@playwright/test').Page} page
 * @param {Array<string>} names
 * @returns {Promise<Record<string, number>>}
 */
async function deckIds(page, names) {
    const found = {};
    for (const name of names) {
        found[name] = await deckId(page, name);
    }

    return found;
}

/**
 * L'identifiant d'un deck, résolu par son NOM.
 *
 * `{jeu}:decks:import` réécrit les listes à chaque `make db`, donc un identifiant en dur pointerait
 * un jour une autre liste — sans rien casser, ce qui est le pire des deux.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 * @returns {Promise<number>}
 */
export async function deckId(page, name) {
    // `game=0` vide explicitement le contexte de jeu (`.agent/routing.md`) : sans lui, un jeu
    // mémorisé en session filtrerait la liste et ferait échouer la recherche pour une raison qui
    // n'a rien à voir avec le test. `q=` est le critère de recherche que le filtre valide.
    await page.goto(`/decks?game=0&q=${encodeURIComponent(name)}`);

    const href = await page
        .locator('a[href^="/decks/"]', { hasText: name })
        .first()
        .getAttribute('href');

    const id = Number.parseInt(String(href).replace(/\D+/g, ''), 10);
    expect(
        Number.isNaN(id),
        `deck introuvable dans /decks : « ${name} » — la base de dev a-t-elle ses listes ? (make decks-import)`,
    ).toBe(false);

    return id;
}

/**
 * Ouvre la vue de partie et franchit le Mulligan du siège humain (117).
 *
 * `Garder cette main` plutôt qu'un mulligan : le geste éprouvé ici n'est pas la 117 — c'est le
 * chemin qui mène à la Main Phase. Le mulligan a sa propre spécification.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} sessionId
 */
export async function openAndKeep(page, sessionId) {
    await page.goto(`/sessions/${sessionId}`);

    // Le repère est `.rb-setup` et non l'hôte `[data-mulligan]`, et la nuance a coûté un passage :
    // le gabarit sert un `<div>` NU, dont le seul enfant peint est `position: fixed` (section 30.5
    // du thème). L'hôte a donc une boîte de hauteur zéro même quand la modale couvre l'écran, et
    // Playwright le tient — à juste titre — pour invisible.
    const modal = page.locator('[data-mulligan] .rb-setup');
    await expect(modal).toBeVisible({ timeout: 60_000 });
    await modal.getByRole('button', { name: 'Garder cette main' }).click();
    await expect(modal).toBeHidden();
}

/**
 * Conduit la partie jusqu'à la Main Phase du joueur (410.1), en relançant les tours d'en face.
 *
 * **La boucle de pas s'arrête à CHAQUE fin de tour, pas seulement aux nôtres** (317.3), et c'est
 * ce qui rend cette fonction nécessaire : un tour CPU se déroule entièrement tout seul et se
 * termine sur le bouton `Tour suivant`, jamais sur `End Turn`. Un test qui attendrait `End Turn`
 * après avoir fini son tour resterait donc bloqué sur la fin du tour adverse — c'est le premier
 * défaut que ce dossier a trouvé, et il est dans le test, pas dans l'écran.
 *
 * Les deux repères sont attendus ENSEMBLE plutôt que l'un après l'autre : lequel des deux apparaît
 * est exactement la question, et les séquencer en supposerait la réponse.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} resumes le nombre de fins de tour qu'on accepte de relancer
 */
export async function reachMainPhase(page, resumes = 12) {
    for (let attempt = 0; attempt < resumes; attempt++) {
        await expect(endTurnButton(page).or(resumeButton(page))).toBeVisible({ timeout: 90_000 });

        if (await endTurnButton(page).isVisible()) {
            return;
        }

        // **Le clic est court et son échec n'en est pas un**, et c'est le troisième défaut que ce
        // dossier a trouvé dans lui-même : `[data-turn-actions]` est REPEINT par la boucle de pas
        // toutes les 700 ms, donc le bouton lu à la ligne précédente peut avoir disparu — parce
        // qu'un clic antérieur a porté, précisément. Le laisser attendre son retour bloquerait
        // jusqu'au bout du test sur un écran qui, lui, a avancé. On relit à la place.
        await resumeButton(page).click({ timeout: 10_000 }).catch(() => {});
    }

    throw new Error(`La Main Phase du joueur n'est pas revenue en ${resumes} fins de tour.`);
}

/**
 * Le bouton `End Turn` **encore cliquable** (305).
 *
 * `:not([disabled])` n'est pas une précaution, c'est la moitié du repère : `freeze()` désactive les
 * boutons du panneau dès qu'une Command part (l'état `waiting_server` de UX §95), et le panneau
 * désactivé reste à l'écran pendant tout le tour d'en face. Un locator qui l'accepterait dirait
 * « la Main Phase est revenue » sur le tour qu'on vient de finir — c'est le second défaut que ce
 * dossier a trouvé, et il est encore dans le test.
 *
 * Ciblé par `data-action-id="pass"` et non par son libellé : l'identifiant vient de `legalActions`,
 * le libellé est une décision d'écran (`LABELS`) qui peut changer sans que la 305 bouge.
 *
 * @param {import('@playwright/test').Page} page
 */
export function endTurnButton(page) {
    return page.locator('[data-turn-actions] button[data-action-id="pass"]:not([disabled])');
}

/** Le bouton que `renderResume()` pose à la fin d'un tour (317.3). */
function resumeButton(page) {
    return page.locator('[data-turn-actions] button').filter({ hasText: 'Tour suivant' });
}

/**
 * Rend la première carte SAISISSABLE de la main du joueur, en finissant des tours s'il le faut.
 *
 * **Une boucle bornée plutôt qu'une graine choisie** : quelle carte est jouable au premier tour
 * dépend du tirage ET du plateau (`.agent/roadmap.md#liste-jouable-plateau` — la 355.8 fait qu'un
 * sort ciblé est injouable sur un plateau vide), donc chercher une graine qui donne une unité
 * jouable au tour 1 produirait un test qui se croit déterministe et qui casserait au prochain
 * producteur. Finir un tour et regarder à nouveau est ce qu'un joueur fait, et ça converge : une
 * unité est jouable dès qu'une rune est channelée, ce que la 315.3.b fait tous les tours.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} turns le nombre de tours qu'on accepte de traverser
 * @returns {Promise<import('@playwright/test').Locator>}
 */
export async function graspableCard(page, turns = 6) {
    const graspable = page.locator('[data-hand="p1"] [data-instance-id][draggable="true"]');

    for (let turn = 0; turn < turns; turn++) {
        await reachMainPhase(page);

        if (await graspable.count() > 0) {
            return graspable.first();
        }

        await endTurnButton(page).click();
    }

    throw new Error(
        `Aucune carte saisissable en ${turns} tours. La 355.2 n'offre de destination qu'aux unités `
        + '(`RiftboundTurnActions` #deux-formes) : le deck du siège humain en porte-t-il ?',
    );
}
