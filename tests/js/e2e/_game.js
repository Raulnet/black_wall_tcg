/*
 * LES REPÈRES PARTAGÉS DE L'E2E — monter une partie réelle, et résoudre un deck par son nom.
 *
 * Ce fichier avait été **vidé de ses trois quarts le 2026-08-16** avec la suppression du JS du
 * plateau : ses helpers conduisaient une interface qui n'existait plus, et les garder aurait fait
 * du code mort qui SEMBLE décrire l'écran courant. Ils reviennent **avec les interactions**, une à
 * la fois — c'est le principe de la reprise, et `startGame()` est le premier à revenir, avec la
 * tranche 1 de la task-19 (le squelette : charger, rendre, avancer).
 *
 * Ce qui n'est PAS revenu, et ne reviendra qu'avec le geste qu'il sert : `openAndKeep()` (le
 * Mulligan, tranche 2), `reachMainPhase()` et `graspableCard()` (le PLAY, tranche 5). Les
 * réécrire d'avance produirait exactement le code mort qu'on vient de retirer.
 *
 * Tout passe par les chemins que le projet possède déjà : `POST /api/sessions` pour monter,
 * `/sessions/{id}` pour regarder, et **rien d'autre**. Aucun raccourci de base de données, aucun
 * état fabriqué — un test qui monterait un plateau à la main éprouverait un plateau que personne
 * ne joue.
 *
 * <a id="etiquetage"></a>
 * ## Les parties restent, et se reconnaissent
 *
 * ⚖️ de la task-17, et il redevient effectif maintenant qu'on remonte des parties : elles sont
 * **gardées et étiquetées** (`e2e:` dans le `matchId` et dans le nom des sièges), jamais
 * supprimées — un `DELETE` dans un test est la ligne qu'on regrette le jour où elle vise une
 * partie qu'un humain a jouée, et supprimer des snapshots serait la première entorse à « ne rien
 * élaguer » (task-08).
 */

import { expect } from '@playwright/test';

/** Le préfixe qui rend une partie d'e2e reconnaissable — voir « [étiquetage](#etiquetage) ». */
export const TAG = 'e2e:';

/**
 * <a id="les-decks"></a>
 * Les deux listes des parcours de plateau.
 *
 * `Lux Proving Grounds` porte des cartes que le moteur sait exécuter, `Zed Champion Deck` n'en
 * porte **aucune** (`.agent/roadmap.md#duree-cpu`). C'est la paire dont la roadmap a mesuré les
 * parties les plus courtes — le Conquer n'est pas contesté, donc la partie finit par les points
 * plutôt que de s'étirer —, et une partie courte est ce qu'un parcours qui la déroule d'un bout à
 * l'autre demande. Les identifiants sont résolus par NOM à l'exécution : `{jeu}:decks:import`
 * réécrit les listes à chaque `make db`, donc un identifiant en dur pointerait un jour ailleurs.
 */
export const FAST_DECK = 'Lux Proving Grounds';
export const SLOW_DECK = 'Zed Champion Deck';

/**
 * Monte une partie et rend son identifiant.
 *
 * Le siège **0** est celui du bas du plateau, quel que soit celui qu'on tient (`sideOf()`), donc
 * c'est celui dont la main est `[data-hand="p1"]`. Un siège humain reçoit l'utilisateur de la
 * requête et n'est **jamais nommé dans le payload** (`.agent/routing.md`) — un joueur que le client
 * enverrait serait un joueur dont il pourrait mentir.
 *
 * **Zéro siège humain est valide** : c'est la partie de mesure, CPU contre CPU, et c'est
 * exactement ce qu'un parcours qui déroule une partie entière veut monter.
 *
 * @param {import('@playwright/test').Page} page
 * @param {{label: string, seed?: number, controllers?: Array<'human'|'cpu'>, decks?: Array<string>}} options
 * @returns {Promise<number>}
 */
export async function startGame(page, { label, seed, controllers = ['cpu', 'cpu'], decks = [FAST_DECK, SLOW_DECK] }) {
    const ids = await deckIds(page, decks);

    const response = await page.request.post('/api/sessions', {
        data: {
            // `seats` est ORDONNÉ : la position d'un siège dans le tableau est sa position dans
            // l'état de la partie (`.agent/routing.md`).
            seats: controllers.map((controller, index) => ({
                deck: ids[decks[index]],
                controller,
                name: `${TAG}${label} ${controller}${index}`,
            })),
            // Une graine fixée rend la partie rejouable à l'identique ; `undefined` laisse le Core
            // en tirer une. Le `behaviour` d'un siège CPU n'est pas envoyé : c'est une décision de
            // moteur et le plugin sert son défaut (`.agent/database.md`).
            seed,
            matchId: `${TAG}${label}`,
        },
    });

    expect(response.status(), await response.text()).toBe(201);

    return (await response.json()).data.sessionId;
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
