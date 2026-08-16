/*
 * LES REPÈRES PARTAGÉS DE L'E2E — ce qui reste après la suppression du JS du plateau.
 *
 * **Ce fichier a été VIDÉ DE SES TROIS QUARTS le 2026-08-16** (décision Raulnet : « on supprime
 * tout le JS du boardgame et on reprend étape par étape »). Il portait de quoi monter une partie
 * réelle et la conduire jusqu'à la Main Phase — `startGame()`, `openAndKeep()`, `reachMainPhase()`,
 * `endTurnButton()`, `graspableCard()` — au service des trois spécifications du plateau (le
 * glisser-déposer de la 355.2, le Mulligan de la 117, le retour arrière), parties avec les modules
 * qu'elles éprouvaient. Ces helpers conduisaient une interface qui n'existe plus : les garder aurait fait du
 * code mort qui SEMBLE décrire l'écran courant, ce qui est le pire des deux.
 *
 * Ils reviendront **avec les interactions**, une à la fois, plutôt que d'attendre en bloc — le
 * principe même de la reprise : le JS rend et envoie un geste, il ne décide rien, et chaque geste
 * arrive avec la spécification qui le constate. `git show` sur ce fichier rend l'ancienne version
 * entière, avec les trois défauts qu'elle avait trouvés dans elle-même (task-17).
 *
 * Reste ce qui n'a jamais parlé du plateau : résoudre un deck par son NOM, ce dont
 * `deck-graph.spec.js` se sert.
 *
 * <a id="etiquetage"></a>
 * ## Les parties restent, et se reconnaissent
 *
 * ⚖️ de la task-17, écrit ici pour le jour où l'e2e remontera des parties : elles sont **gardées et
 * étiquetées** (`e2e:` dans le `matchId` et dans le nom des sièges), jamais supprimées — un `DELETE`
 * dans un test est la ligne qu'on regrette le jour où elle vise une partie qu'un humain a jouée. Le
 * préfixe n'est plus une constante tant que rien ne monte de partie : une constante que personne
 * n'emploie se lit comme un mécanisme en place.
 */

import { expect } from '@playwright/test';

/**
 * L'identifiant d'un deck, résolu par son NOM.
 *
 * `{jeu}:decks:import` réécrit les listes à chaque `make db`, donc un identifiant en dur pointerait
 * un jour une autre liste — sans rien casser, ce qui est le pire des deux.
 *
 * Par le HTML et non par une requête SQL : ce dossier n'a aucun accès à la base, et c'est très
 * bien — un test d'interface qui interrogerait Postgres pourrait passer sur des données qu'aucun
 * écran ne montre.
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
